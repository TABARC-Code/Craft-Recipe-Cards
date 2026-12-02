<?php
namespace CraftRecipeCards;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Archive-style grid of recipes, optionally limited to one craft type.
 * Shortcode: [craft_recipe_list craft="resin" limit="12" columns="3" orderby="date" order="DESC" image="1" paginate="1"]
 */
final class CRC_Listing {
	private const MAX_LIMIT     = 48;
	private const DEFAULT_LIMIT = 12;

	/** Query variable for the page number. */
	private const PAGE_VAR = 'crc_page';

	public function register(): void {
		add_shortcode( 'craft_recipe_list', array( $this, 'shortcode' ) );
	}

	/**
	 * Turns whatever was typed into settings that are safe to hand to WP_Query.
	 * Unknown craft types are kept as-is (and flagged) rather than quietly listing everything.
	 *
	 * @param mixed $atts Raw shortcode or block attributes.
	 * @return array{craft:string,valid:bool,limit:int,columns:int,orderby:string,order:string,image:bool,paginate:bool}
	 */
	public static function parse_args( $atts ): array {
		$atts = is_array( $atts ) ? $atts : array();
		$atts = array_merge(
			array(
				'craft'   => '',
				'limit'   => self::DEFAULT_LIMIT,
				'columns' => 3,
				'orderby' => 'date',
				'order'   => 'DESC',
				'image'   => 1,
				'paginate' => 0,
			),
			$atts
		);

		$craft = sanitize_key( (string) $atts['craft'] );
		if ( 'all' === $craft ) { $craft = ''; }
		$valid = '' === $craft || array_key_exists( $craft, CRC_Crafts::types() );

		$limit = (int) $atts['limit'];
		if ( $limit < 1 ) { $limit = self::DEFAULT_LIMIT; }
		$limit = min( $limit, self::MAX_LIMIT );

		$columns = max( 1, min( 4, (int) $atts['columns'] ) );

		$orderby = sanitize_key( (string) $atts['orderby'] );
		if ( ! in_array( $orderby, array( 'date', 'title', 'modified' ), true ) ) { $orderby = 'date'; }

		$order = 'ASC' === strtoupper( trim( (string) $atts['order'] ) ) ? 'ASC' : 'DESC';

		$image = $atts['image'];
		$image = ! ( 0 === $image || '0' === $image || false === $image || 'false' === $image || 'no' === $image );

		$paginate = $atts['paginate'];
		$paginate = in_array( $paginate, array( 1, '1', true, 'true', 'yes' ), true );

		return array(
			'craft'   => $craft,
			'valid'   => $valid,
			'limit'   => $limit,
			'columns' => $columns,
			'orderby' => $orderby,
			'order'   => $order,
			'image'   => $image,
			'paginate' => $paginate,
		);
	}

	/**
	 * The "other" type is also what a recipe with no stored type means, so it has to match a missing key too.
	 *
	 * @return array<int|string,mixed>
	 */
	public static function meta_query_for( string $craft ): array {
		if ( '' === $craft ) { return array(); }
		if ( CRC_Crafts::DEFAULT_TYPE === $craft ) {
			return array(
				'relation' => 'OR',
				array( 'key' => CRC_Meta::META_CRAFT, 'value' => $craft ),
				array( 'key' => CRC_Meta::META_CRAFT, 'compare' => 'NOT EXISTS' ),
				array( 'key' => CRC_Meta::META_CRAFT, 'value' => '' ),
			);
		}
		return array( array( 'key' => CRC_Meta::META_CRAFT, 'value' => $craft ) );
	}

	/**
	 * @param mixed $atts Shortcode attributes.
	 */
	public function shortcode( $atts = array() ): string {
		$atts = shortcode_atts(
			array( 'craft' => '', 'limit' => self::DEFAULT_LIMIT, 'columns' => 3, 'orderby' => 'date', 'order' => 'DESC', 'image' => 1, 'paginate' => 0 ),
			is_array( $atts ) ? $atts : array(),
			'craft_recipe_list'
		);
		return $this->render( self::parse_args( $atts ) );
	}

	/**
	 * @param array<string,mixed> $args Output of parse_args().
	 */
	public function render( array $args ): string {
		if ( empty( $args['valid'] ) ) { return $this->empty_notice(); }

		$query_args = array(
			'post_type'              => CRC_CPT::CPT,
			'post_status'            => 'publish',
			'posts_per_page'         => (int) $args['limit'],
			'orderby'                => (string) $args['orderby'],
			'order'                  => (string) $args['order'],
			'no_found_rows'          => empty( $args['paginate'] ),
			'ignore_sticky_posts'    => true,
			'update_post_term_cache' => false,
		);
		$page = 1;
		if ( ! empty( $args['paginate'] ) ) {
			// Read-only display setting, so no nonce: it only changes which page of results is shown.
			$page                = isset( $_GET[ self::PAGE_VAR ] ) ? max( 1, min( 1000, absint( wp_unslash( $_GET[ self::PAGE_VAR ] ) ) ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$query_args['paged'] = $page;
		}
		$meta_query = self::meta_query_for( (string) $args['craft'] );
		if ( ! empty( $meta_query ) ) { $query_args['meta_query'] = $meta_query; } // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query

		$query = new \WP_Query( $query_args );
		if ( ! $query->have_posts() ) {
			wp_reset_postdata();
			return $this->empty_notice();
		}

		$out = '<ul class="crc-grid crc-grid--cols-' . (int) $args['columns'] . '">';
		foreach ( $query->posts as $post ) {
			$out .= $this->render_item( $post, ! empty( $args['image'] ) );
		}
		$out .= '</ul>';
		if ( ! empty( $args['paginate'] ) ) { $out .= $this->pager( $page, (int) $query->max_num_pages ); }
		wp_reset_postdata();
		return $out;
	}

	/**
	 * Previous and next links. Plain links, so it works without JavaScript and in a cached page.
	 */
	private function pager( int $page, int $max ): string {
		if ( $max < 2 ) { return ''; }
		$out = '<nav class="crc-pager" aria-label="' . esc_attr__( 'Recipe pages', 'craft-recipe-cards' ) . '">';
		if ( $page > 1 ) {
			$out .= '<a class="crc-pager__prev" rel="prev" href="' . esc_url( add_query_arg( self::PAGE_VAR, $page - 1 ) ) . '">' . esc_html__( 'Previous', 'craft-recipe-cards' ) . '</a> ';
		}
		/* translators: 1: current page number, 2: total pages. */
		$out .= '<span class="crc-pager__status">' . esc_html( sprintf( __( 'Page %1$d of %2$d', 'craft-recipe-cards' ), $page, $max ) ) . '</span>';
		if ( $page < $max ) {
			$out .= ' <a class="crc-pager__next" rel="next" href="' . esc_url( add_query_arg( self::PAGE_VAR, $page + 1 ) ) . '">' . esc_html__( 'Next', 'craft-recipe-cards' ) . '</a>';
		}
		return $out . '</nav>';
	}

	private function render_item( \WP_Post $post, bool $show_image ): string {
		$locked = post_password_required( $post );
		$type   = CRC_Crafts::normalise_type( (string) get_post_meta( $post->ID, CRC_Meta::META_CRAFT, true ) );
		$cfg    = CRC_Crafts::type( $type );
		$label  = (string) ( $cfg['label'] ?? '' );
		$link   = esc_url( get_permalink( $post ) );

		$image = '';
		if ( $show_image && ! $locked ) {
			$image = get_the_post_thumbnail( $post, 'medium', array( 'class' => 'crc-grid__img', 'loading' => 'lazy' ) );
		}

		$html  = '<li class="crc-grid__item">';
		if ( '' !== $image ) {
			// Decorative: the title link beside it already names the recipe.
			$html .= '<div class="crc-grid__media" aria-hidden="true">' . $image . '</div>';
		}
		if ( '' !== $label ) {
			$html .= '<p class="crc-grid__eyebrow">' . esc_html( $label ) . '</p>';
		}
		$html .= '<h3 class="crc-grid__title"><a href="' . $link . '">' . esc_html( get_the_title( $post ) ) . '</a></h3>';
		$html .= '</li>';
		return $html;
	}

	private function empty_notice(): string {
		// Visitors get nothing for an empty list; editors get told why the page looks bare.
		if ( ! current_user_can( 'edit_posts' ) ) { return ''; }
		return '<p class="crc-block-placeholder">' . esc_html__( 'No matching craft recipes found.', 'craft-recipe-cards' ) . '</p>';
	}
}
