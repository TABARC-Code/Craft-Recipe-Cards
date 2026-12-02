<?php
namespace CraftRecipeCards;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Which library materials a logged-in user owns, and which recipes they can make with them.
 * Ownership is stored per user as a list of material library post IDs.
 */
final class CRC_Collection {
	public const USER_META = '_crc_owned_materials';

	private const MAX_OWNED   = 2000;
	private const MAX_RECIPES = 50;

	public function register(): void {
		add_action( 'rest_api_init', array( $this, 'register_rest' ) );
		add_shortcode( 'craft_recipes_ready', array( $this, 'ready_shortcode' ) );
		add_shortcode( 'craft_shopping_list', array( $this, 'shopping_shortcode' ) );
	}

	/**
	 * @return int[] Material library IDs the user owns.
	 */
	public static function get_owned( int $user_id ): array {
		$raw = get_user_meta( $user_id, self::USER_META, true );
		if ( ! is_array( $raw ) ) { return array(); }
		return array_values( array_unique( array_filter( array_map( 'absint', $raw ) ) ) );
	}

	public function register_rest(): void {
		register_rest_route( 'crc/v1', '/owned', array(
			'methods'             => 'POST',
			'permission_callback' => static fn() => is_user_logged_in(),
			'callback'            => array( $this, 'rest_set_owned' ),
			'args'                => array(
				'material_id' => array( 'type' => 'integer', 'required' => true, 'sanitize_callback' => 'absint' ),
				'owned'    => array( 'type' => 'boolean', 'required' => true ),
			),
		) );
	}

	/**
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function rest_set_owned( \WP_REST_Request $req ) {
		$user_id  = get_current_user_id();
		$material_id = absint( $req->get_param( 'material_id' ) );
		$owned    = rest_sanitize_boolean( $req->get_param( 'owned' ) );

		$material = $material_id > 0 ? get_post( $material_id ) : null;
		if ( ! $material || CRC_Material_Library::CPT !== $material->post_type || 'publish' !== $material->post_status ) {
			return new \WP_Error( 'crc_bad_material', __( 'That material does not exist.', 'craft-recipe-cards' ), array( 'status' => 404 ) );
		}

		$list = self::get_owned( $user_id );
		if ( $owned ) {
			$list[] = $material_id;
			$list   = array_values( array_unique( $list ) );
			if ( count( $list ) > self::MAX_OWNED ) {
				return new \WP_Error( 'crc_too_many', __( 'Your collection is full.', 'craft-recipe-cards' ), array( 'status' => 400 ) );
			}
		} else {
			$list = array_values( array_diff( $list, array( $material_id ) ) );
		}

		update_user_meta( $user_id, self::USER_META, $list );

		return new \WP_REST_Response( array( 'material_id' => $material_id, 'owned' => $owned ), 200 );
	}

	/**
	 * Library material IDs a recipe needs. Same rule as the card: the preferred-brand equivalent counts when one exists.
	 *
	 * @return int[]
	 */
	private function recipe_material_ids( int $post_id, int $pref, CRC_Equivalents $eq ): array {
		$materials = get_post_meta( $post_id, CRC_Meta::META_MATERIALS, true );
		if ( ! is_array( $materials ) ) { return array(); }

		$ids = array();
		foreach ( $materials as $material ) {
			$lib_id = is_array( $material ) ? absint( (string) ( $material['library_id'] ?? '' ) ) : 0;
			if ( $lib_id <= 0 ) { continue; }
			if ( $pref > 0 ) {
				$alt = $eq->resolve_preferred_equivalent( $lib_id, $pref );
				if ( $alt > 0 ) { $lib_id = $alt; }
			}
			$ids[] = $lib_id;
		}
		return array_values( array_unique( $ids ) );
	}

	/**
	 * [craft_shopping_list ids="12,15,19"]: linked materials the user does not own yet, across several recipes.
	 */
	public function shopping_shortcode( $atts = array() ): string {
		$atts = shortcode_atts( array( 'ids' => '' ), is_array( $atts ) ? $atts : array(), 'craft_shopping_list' );

		if ( ! is_user_logged_in() ) {
			return '<p class="crc-ready-note">' . esc_html__( 'Log in to build a shopping list from the materials you own.', 'craft-recipe-cards' ) . '</p>';
		}

		$recipe_ids = array_slice( array_values( array_unique( array_filter( array_map( 'absint', explode( ',', (string) $atts['ids'] ) ) ) ) ), 0, 20 );
		if ( empty( $recipe_ids ) ) { return ''; }

		$user_id = get_current_user_id();
		$owned   = self::get_owned( $user_id );
		$pref    = CRC_Material_Library::get_preferred_brand_term_id( $user_id );
		$eq      = new CRC_Equivalents();
		$uses    = array(); // material ID => number of listed recipes that use it.
		$mode    = CRC_Stock::normalise_mode( get_option( CRC_Stock::OPTION_MODE, CRC_Stock::MODE_SITE ) );
		$umap    = get_user_meta( $user_id, CRC_Stock::USER_META, true );
		$restock = array(); // material ID => stock status, for owned materials that are low or empty.

		foreach ( $recipe_ids as $recipe_id ) {
			$post = get_post( $recipe_id );
			if ( ! $post || CRC_CPT::CPT !== $post->post_type ) { continue; }
			if ( 'publish' !== $post->post_status && ! current_user_can( 'read_post', $recipe_id ) ) { continue; }
			if ( post_password_required( $post ) ) { continue; }

			foreach ( $this->recipe_material_ids( $recipe_id, $pref, $eq ) as $material_id ) {
				if ( ! in_array( $material_id, $owned, true ) ) {
					$uses[ $material_id ] = ( $uses[ $material_id ] ?? 0 ) + 1;
					continue;
				}
				// Owned, but running low or empty still means a trip to the shop.
				$status = CRC_Stock::effective( $mode, get_post_meta( $material_id, CRC_Stock::META, true ), $umap, (int) $material_id );
				if ( CRC_Stock::needs_restock( $status ) ) {
					$uses[ $material_id ]    = ( $uses[ $material_id ] ?? 0 ) + 1;
					$restock[ $material_id ] = $status;
				}
			}
		}

		if ( empty( $uses ) ) {
			return '<p class="crc-ready-note">' . esc_html__( 'Nothing to buy: you own every linked material in these recipes, and none are running low.', 'craft-recipe-cards' ) . '</p>';
		}

		arsort( $uses );
		$out = '<ul class="crc-shopping__list">';
		foreach ( $uses as $material_id => $count ) {
			$brands = wp_get_post_terms( $material_id, CRC_Taxonomies::TAX_BRAND, array( 'fields' => 'names' ) );
			$label  = trim( implode( ' ', array_filter( array( implode( ', ', (array) $brands ), get_the_title( $material_id ) ) ) ) );
			$out   .= '<li>' . esc_html( $label );
			if ( isset( $restock[ $material_id ] ) ) {
				$out .= ' <span class="crc-note">' . esc_html( '(' . strtolower( CRC_Stock::label( $restock[ $material_id ] ) ) . ')' ) . '</span>';
			}
			if ( $count > 1 ) {
				$out .= ' <span class="crc-note">' . esc_html( sprintf( __( 'used in %d recipes', 'craft-recipe-cards' ), $count ) ) . '</span>';
			}
			$out .= '</li>';
		}
		return $out . '</ul>';
	}

	public function ready_shortcode(): string {
		if ( ! is_user_logged_in() ) {
			return '<p class="crc-ready-note">' . esc_html__( 'Log in to see which recipes you can make with the materials you own.', 'craft-recipe-cards' ) . '</p>';
		}

		$user_id = get_current_user_id();
		$owned   = self::get_owned( $user_id );
		if ( empty( $owned ) ) {
			return '<p class="crc-ready-note">' . esc_html__( 'Tick "I own this" on a recipe card and your makeable recipes will show up here.', 'craft-recipe-cards' ) . '</p>';
		}

		$pref = CRC_Material_Library::get_preferred_brand_term_id( $user_id );
		$eq   = new CRC_Equivalents();
		$rows = array();

		$query = new \WP_Query( array(
			'post_type'      => CRC_CPT::CPT,
			'post_status'    => 'publish',
			'posts_per_page' => self::MAX_RECIPES,
			'no_found_rows'  => true,
		) );

		foreach ( $query->posts as $post ) {
			$needed = $this->recipe_material_ids( $post->ID, $pref, $eq );
			$total  = count( $needed );
			$have   = count( array_intersect( $needed, $owned ) );
			if ( $total > 0 ) {
				$rows[] = array( 'post' => $post, 'have' => $have, 'total' => $total );
			}
		}

		if ( empty( $rows ) ) {
			return '<p class="crc-ready-note">' . esc_html__( 'No recipes with linked library materials yet.', 'craft-recipe-cards' ) . '</p>';
		}

		// Fully covered recipes first, then by share of materials owned.
		usort( $rows, static function ( array $a, array $b ): int {
			$a_ready = $a['have'] === $a['total'];
			$b_ready = $b['have'] === $b['total'];
			if ( $a_ready !== $b_ready ) { return $a_ready ? -1 : 1; }
			return ( $b['have'] / $b['total'] ) <=> ( $a['have'] / $a['total'] );
		} );

		$out = '<ul class="crc-ready-list">';
		foreach ( $rows as $row ) {
			$ready = $row['have'] === $row['total'];
			$out  .= '<li><a href="' . esc_url( get_permalink( $row['post'] ) ) . '">' . esc_html( get_the_title( $row['post'] ) ) . '</a> &mdash; ';
			$out  .= $ready
				? esc_html__( 'ready to make', 'craft-recipe-cards' )
				: esc_html( sprintf( __( '%1$d of %2$d materials owned', 'craft-recipe-cards' ), $row['have'], $row['total'] ) );
			$out  .= '</li>';
		}
		return $out . '</ul>';
	}
}
