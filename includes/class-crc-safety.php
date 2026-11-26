<?php
namespace CraftRecipeCards;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Safety information: a structured block per project, plus a boilerplate page the plugin
 * creates as a draft so the site owner has to read it before it goes live.
 *
 * The plugin can show warnings. It cannot make a project safe, and it deliberately carries
 * no quantities, exposure limits or compatibility charts. The manufacturer's data sheet is
 * the authority.
 */
final class CRC_Safety {
	public const META_SAFETY       = '_crc_safety';
	public const OPTION_PAGE_ID    = 'crc_safety_page_id';
	public const OPTION_NOTICE_OFF = 'crc_safety_notice_off';
	public const PAGE_SLUG         = 'craft-safety-information';

	public function register(): void {
		add_shortcode( 'craft_safety', array( $this, 'shortcode' ) );
		add_action( 'admin_notices', array( $this, 'admin_notice' ) );
		add_action( 'admin_init', array( $this, 'maybe_dismiss_notice' ) );
		add_action( 'init', array( $this, 'register_meta_rest' ) );
	}

	/* ---------------------------------------------------------------- options */

	/** @return array<string,string> */
	public static function ppe_options(): array {
		return array(
			'gloves'      => __( 'Gloves suited to the materials', 'craft-recipe-cards' ),
			'eyes'        => __( 'Eye protection', 'craft-recipe-cards' ),
			'respirator'  => __( 'Respirator, as the data sheet specifies', 'craft-recipe-cards' ),
			'dust_mask'   => __( 'Dust mask', 'craft-recipe-cards' ),
			'apron'       => __( 'Apron or old clothes', 'craft-recipe-cards' ),
			'ears'        => __( 'Hearing protection', 'craft-recipe-cards' ),
		);
	}

	/** @return array<string,string> */
	public static function ventilation_options(): array {
		return array(
			''           => __( 'Not stated', 'craft-recipe-cards' ),
			'normal'     => __( 'Normal room ventilation', 'craft-recipe-cards' ),
			'good'       => __( 'Well ventilated room or open window', 'craft-recipe-cards' ),
			'outdoors'   => __( 'Outdoors only', 'craft-recipe-cards' ),
			'extraction' => __( 'Extraction or fume cupboard', 'craft-recipe-cards' ),
		);
	}

	/** @return array<string,string> */
	public static function flag_options(): array {
		return array(
			'chemicals'        => __( 'Uses chemicals: read each product data sheet first', 'craft-recipe-cards' ),
			'hot'              => __( 'Hot tools or surfaces', 'craft-recipe-cards' ),
			'flammable'        => __( 'Flammable materials or open flame', 'craft-recipe-cards' ),
			'sharp'            => __( 'Sharp tools', 'craft-recipe-cards' ),
			'dust'             => __( 'Creates dust', 'craft-recipe-cards' ),
			'not_food_safe'    => __( 'Not food safe', 'craft-recipe-cards' ),
			'not_for_children' => __( 'Not suitable for children', 'craft-recipe-cards' ),
		);
	}

	/* ------------------------------------------------------------- sanitising */

	/**
	 * @param mixed $raw
	 * @return array{ppe:string[],ventilation:string,flags:string[],notes:string}
	 */
	public static function sanitize( $raw ): array {
		$raw = is_array( $raw ) ? $raw : array();

		$ppe = array();
		foreach ( (array) ( $raw['ppe'] ?? array() ) as $key ) {
			$key = sanitize_key( (string) $key );
			if ( array_key_exists( $key, self::ppe_options() ) ) { $ppe[] = $key; }
		}

		$flags = array();
		foreach ( (array) ( $raw['flags'] ?? array() ) as $key ) {
			$key = sanitize_key( (string) $key );
			if ( array_key_exists( $key, self::flag_options() ) ) { $flags[] = $key; }
		}

		$vent = sanitize_key( (string) ( $raw['ventilation'] ?? '' ) );
		if ( ! array_key_exists( $vent, self::ventilation_options() ) ) { $vent = ''; }

		$notes = sanitize_textarea_field( (string) ( $raw['notes'] ?? '' ) );
		if ( function_exists( 'mb_substr' ) ) { $notes = (string) mb_substr( $notes, 0, 1500 ); } else { $notes = substr( $notes, 0, 1500 ); }

		return array(
			'ppe'         => array_values( array_unique( $ppe ) ),
			'ventilation' => $vent,
			'flags'       => array_values( array_unique( $flags ) ),
			'notes'       => $notes,
		);
	}

	public static function get_for_post( int $post_id ): array {
		$stored = get_post_meta( $post_id, self::META_SAFETY, true );
		return self::sanitize( $stored );
	}

	public static function is_empty( array $safety ): bool {
		return empty( $safety['ppe'] ) && empty( $safety['flags'] ) && '' === (string) ( $safety['ventilation'] ?? '' ) && '' === trim( (string) ( $safety['notes'] ?? '' ) );
	}

	public function register_meta_rest(): void {
		register_post_meta(
			CRC_CPT::CPT,
			self::META_SAFETY,
			array(
				'type'              => 'object',
				'single'            => true,
				'show_in_rest'      => array(
					'schema' => array(
						'type'                 => 'object',
						'additionalProperties' => true,
					),
				),
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'auth_callback'     => static function ( $allowed, $meta_key, $post_id ) { return current_user_can( 'edit_post', (int) $post_id ); },
			)
		);
	}

	/* -------------------------------------------------------------- rendering */

	public static function page_url(): string {
		$id = (int) get_option( self::OPTION_PAGE_ID, 0 );
		if ( $id <= 0 || 'publish' !== get_post_status( $id ) ) { return ''; }
		$url = get_permalink( $id );
		return $url ? (string) $url : '';
	}

	/**
	 * The per-project safety box. Returns an empty string when there is nothing honest to say.
	 */
	public static function render_box( array $safety, string $craft_type ): string {
		$needs_box = ! self::is_empty( $safety ) || (bool) ( CRC_Crafts::type( $craft_type )['safety'] ?? false );
		if ( ! $needs_box ) { return ''; }

		$page = self::page_url();
		ob_start();
		?>
		<aside class="crc-safety" role="note" aria-label="<?php esc_attr_e( 'Safety information', 'craft-recipe-cards' ); ?>">
			<h3 class="crc-safety__title"><?php esc_html_e( 'Safety', 'craft-recipe-cards' ); ?></h3>
			<?php if ( ! empty( $safety['flags'] ) ) : ?>
				<ul class="crc-safety__flags">
					<?php foreach ( $safety['flags'] as $flag ) : ?>
						<li><?php echo esc_html( self::flag_options()[ $flag ] ?? '' ); ?></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<?php if ( ! empty( $safety['ppe'] ) ) : ?>
				<p class="crc-safety__row"><strong><?php esc_html_e( 'Wear:', 'craft-recipe-cards' ); ?></strong>
					<?php echo esc_html( implode( ', ', array_map( static function ( $k ) { return strtolower( self::ppe_options()[ $k ] ?? '' ); }, $safety['ppe'] ) ) ); ?></p>
			<?php endif; ?>
			<?php if ( '' !== (string) $safety['ventilation'] ) : ?>
				<p class="crc-safety__row"><strong><?php esc_html_e( 'Ventilation:', 'craft-recipe-cards' ); ?></strong>
					<?php echo esc_html( self::ventilation_options()[ $safety['ventilation'] ] ?? '' ); ?></p>
			<?php endif; ?>
			<?php if ( '' !== trim( (string) $safety['notes'] ) ) : ?>
				<p class="crc-safety__notes"><?php echo nl2br( esc_html( (string) $safety['notes'] ) ); ?></p>
			<?php endif; ?>
			<p class="crc-safety__row crc-safety__standing"><?php esc_html_e( 'Follow the manufacturer’s instructions and safety data sheet for every product you use.', 'craft-recipe-cards' ); ?>
				<?php if ( '' !== $page ) : ?><a href="<?php echo esc_url( $page ); ?>"><?php esc_html_e( 'General craft safety information', 'craft-recipe-cards' ); ?></a><?php endif; ?></p>
		</aside>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * [craft_safety] gives a link to the safety page, so it can sit in a footer, a widget or a post.
	 */
	public function shortcode( $atts = array() ): string {
		$atts = shortcode_atts( array( 'text' => '' ), is_array( $atts ) ? $atts : array(), 'craft_safety' );
		$url  = self::page_url();
		if ( '' === $url ) { return ''; }
		$text = '' !== trim( (string) $atts['text'] ) ? sanitize_text_field( (string) $atts['text'] ) : __( 'Craft safety information', 'craft-recipe-cards' );
		return '<a class="crc-safety-link" href="' . esc_url( $url ) . '">' . esc_html( $text ) . '</a>';
	}

	/* ------------------------------------------------------------ the page */

	/**
	 * Creates the draft page once. Never overwrites an existing page, never publishes it.
	 *
	 * @return int Page ID, or 0 when it could not be created.
	 */
	public static function ensure_page(): int {
		$id = (int) get_option( self::OPTION_PAGE_ID, 0 );
		if ( $id > 0 ) {
			$existing = get_post( $id );
			if ( $existing && 'trash' !== $existing->post_status ) { return $id; }
		}

		$new_id = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'draft',
				'post_title'   => __( 'Craft Safety Information', 'craft-recipe-cards' ),
				'post_name'    => self::PAGE_SLUG,
				'post_content' => self::boilerplate_blocks(),
			),
			true
		);

		if ( is_wp_error( $new_id ) || (int) $new_id <= 0 ) { return 0; }
		update_option( self::OPTION_PAGE_ID, (int) $new_id, false );
		delete_option( self::OPTION_NOTICE_OFF );
		return (int) $new_id;
	}

	/**
	 * The boilerplate as block markup, so it opens as ordinary editable content.
	 */
	public static function boilerplate_blocks(): string {
		$sections = self::boilerplate_sections();
		$out      = '';

		foreach ( $sections as $section ) {
			if ( ! empty( $section['heading'] ) ) {
				$out .= '<!-- wp:heading -->' . "\n" . '<h2 class="wp-block-heading">' . esc_html( $section['heading'] ) . '</h2>' . "\n" . '<!-- /wp:heading -->' . "\n\n";
			}
			foreach ( (array) ( $section['paragraphs'] ?? array() ) as $p ) {
				$out .= '<!-- wp:paragraph -->' . "\n" . '<p>' . esc_html( $p ) . '</p>' . "\n" . '<!-- /wp:paragraph -->' . "\n\n";
			}
			if ( ! empty( $section['items'] ) ) {
				$out .= '<!-- wp:list -->' . "\n" . '<ul class="wp-block-list">';
				foreach ( $section['items'] as $item ) {
					$out .= '<!-- wp:list-item -->' . "\n" . '<li>' . esc_html( $item ) . '</li>' . "\n" . '<!-- /wp:list-item -->';
				}
				$out .= '</ul>' . "\n" . '<!-- /wp:list -->' . "\n\n";
			}
		}

		return $out;
	}

	/**
	 * General guidance only. No quantities, ratios, dilutions or exposure limits.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public static function boilerplate_sections(): array {
		$sections = array(
			array(
				'paragraphs' => array(
					__( 'This page gives general safety information for the crafts shown on this site. It is a starting point. It does not replace the manufacturer’s instructions, a product’s safety data sheet or advice from a qualified professional.', 'craft-recipe-cards' ),
				),
			),
			array(
				'heading' => __( 'Before you start', 'craft-recipe-cards' ),
				'items'   => array(
					__( 'Read the label and the safety data sheet for every product. If anything here disagrees with them, follow them.', 'craft-recipe-cards' ),
					__( 'If you are unsure whether something is safe, stop and find out before you carry on.', 'craft-recipe-cards' ),
					__( 'Try a new material or technique on a small scale first.', 'craft-recipe-cards' ),
				),
			),
			array(
				'heading' => __( 'Workspace and ventilation', 'craft-recipe-cards' ),
				'items'   => array(
					__( 'Work somewhere well ventilated, or outdoors when the instructions say so.', 'craft-recipe-cards' ),
					__( 'Keep the work area clear, stable and well lit, away from food and drink.', 'craft-recipe-cards' ),
					__( 'Do not eat, drink or smoke while you work, and wash your hands afterwards.', 'craft-recipe-cards' ),
				),
			),
			array(
				'heading' => __( 'Protective equipment', 'craft-recipe-cards' ),
				'items'   => array(
					__( 'Wear gloves of the type the product’s data sheet recommends, and eye protection whenever there is a risk of splashes or flying fragments.', 'craft-recipe-cards' ),
					__( 'Use a respirator only where the data sheet calls for one, and make sure it is the right type. A basic dust mask does not protect against vapours.', 'craft-recipe-cards' ),
					__( 'Wear an apron or old clothes, and hearing protection with noisy tools.', 'craft-recipe-cards' ),
				),
			),
			array(
				'heading' => __( 'Chemicals: resins, etchants, solvents, dyes and glazes', 'craft-recipe-cards' ),
				'items'   => array(
					__( 'Never mix products unless the manufacturer says it is safe, and measure exactly as their instructions say.', 'craft-recipe-cards' ),
					__( 'Keep products in their original labelled containers. Never use food or drink containers for craft materials.', 'craft-recipe-cards' ),
					__( 'Some etching solutions and acids are corrosive. Follow the manufacturer’s instructions for handling and clean-up.', 'craft-recipe-cards' ),
					__( 'Know where running water is before you begin.', 'craft-recipe-cards' ),
				),
			),
			array(
				'heading' => __( 'Heat, flame and powered tools', 'craft-recipe-cards' ),
				'items'   => array(
					__( 'Use a heat-proof surface, keep flammable materials away, and never leave heat sources unattended.', 'craft-recipe-cards' ),
					__( 'Let hot tools and finished pieces cool fully before handling or storing them.', 'craft-recipe-cards' ),
					__( 'Check the condition of leads and plugs on electrical tools before use.', 'craft-recipe-cards' ),
				),
			),
			array(
				'heading' => __( 'Dust and sanding', 'craft-recipe-cards' ),
				'items'   => array(
					__( 'Cured resin, wood, clay and glaze dust should not be breathed in. Use suitable extraction or protection, as the product instructions advise.', 'craft-recipe-cards' ),
					__( 'Clean up with a damp cloth or a vacuum with a suitable filter rather than dry sweeping.', 'craft-recipe-cards' ),
				),
			),
			array(
				'heading' => __( 'Food safety', 'craft-recipe-cards' ),
				'items'   => array(
					__( 'Craft materials and finished pieces are not food safe unless the maker or manufacturer says they are.', 'craft-recipe-cards' ),
					__( 'Do not use the same utensils, pans or surfaces for craft work and for food.', 'craft-recipe-cards' ),
					__( 'For cooking and baking, follow normal kitchen hygiene, cook food thoroughly and check ingredients for allergens.', 'craft-recipe-cards' ),
				),
			),
			array(
				'heading' => __( 'Children, pets and storage', 'craft-recipe-cards' ),
				'items'   => array(
					__( 'Store materials and tools out of reach of children and pets, in their original containers.', 'craft-recipe-cards' ),
					__( 'Keep children and pets out of the work area, and supervise young people closely. Some projects are not suitable for children at all.', 'craft-recipe-cards' ),
				),
			),
			array(
				'heading' => __( 'Disposal', 'craft-recipe-cards' ),
				'items'   => array(
					__( 'Follow the manufacturer’s disposal instructions. Do not pour chemicals down drains or put them in ordinary waste unless the instructions say that is acceptable.', 'craft-recipe-cards' ),
					__( 'Your local council can tell you how to dispose of hazardous household waste.', 'craft-recipe-cards' ),
				),
			),
			array(
				'heading' => __( 'If something goes wrong', 'craft-recipe-cards' ),
				'items'   => array(
					__( 'Follow the first aid instructions on the product label or data sheet, and keep the product to hand so you can show it to a medical professional.', 'craft-recipe-cards' ),
					__( 'In the UK, call 999 in an emergency. For non-emergency health advice, call NHS 111. Elsewhere, use your local emergency number.', 'craft-recipe-cards' ),
				),
			),
			array(
				'heading'    => __( 'Disclaimer', 'craft-recipe-cards' ),
				'paragraphs' => array(
					__( 'The information on this site is provided for general interest. We are not qualified to give you personal safety advice, and you take part in any craft at your own risk. Nothing on this site excludes or limits liability that cannot lawfully be excluded, including liability for death or personal injury caused by negligence.', 'craft-recipe-cards' ),
				),
			),
		);

		/**
		 * Filter the boilerplate before the safety page is created.
		 * Each section may carry heading, paragraphs and items.
		 */
		return (array) apply_filters( 'crc_safety_boilerplate_sections', $sections );
	}

	/* --------------------------------------------------------------- notices */

	public function admin_notice(): void {
		if ( ! current_user_can( 'edit_pages' ) ) { return; }
		if ( get_option( self::OPTION_NOTICE_OFF ) ) { return; }

		$id = (int) get_option( self::OPTION_PAGE_ID, 0 );
		if ( $id <= 0 ) { return; }
		$page = get_post( $id );
		if ( ! $page || 'trash' === $page->post_status || 'publish' === $page->post_status ) { return; }

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || ! in_array( $screen->id, array( 'dashboard', 'plugins', 'edit-' . CRC_CPT::CPT, CRC_CPT::CPT, CRC_CPT::CPT . '_page_crc-tools' ), true ) ) { return; }

		$edit    = get_edit_post_link( $id );
		$dismiss = wp_nonce_url( add_query_arg( 'crc_dismiss_safety', '1' ), 'crc_dismiss_safety' );
		?>
		<div class="notice notice-warning">
			<p>
				<?php esc_html_e( 'Craft Recipe Cards created a draft safety information page. Please read it, edit it to suit your site, then publish it so recipe cards can link to it.', 'craft-recipe-cards' ); ?>
				<?php if ( $edit ) : ?><a href="<?php echo esc_url( $edit ); ?>"><?php esc_html_e( 'Edit the page', 'craft-recipe-cards' ); ?></a> | <?php endif; ?>
				<a href="<?php echo esc_url( $dismiss ); ?>"><?php esc_html_e( 'Dismiss', 'craft-recipe-cards' ); ?></a>
			</p>
		</div>
		<?php
	}

	public function maybe_dismiss_notice(): void {
		if ( ! isset( $_GET['crc_dismiss_safety'], $_GET['_wpnonce'] ) ) { return; }
		if ( ! current_user_can( 'edit_pages' ) ) { return; }
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( (string) $_GET['_wpnonce'] ) ), 'crc_dismiss_safety' ) ) { return; }
		update_option( self::OPTION_NOTICE_OFF, 1, false );
	}
}
