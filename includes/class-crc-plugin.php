<?php
namespace CraftRecipeCards;

if ( ! defined( 'ABSPATH' ) ) { exit; }

final class CRC_Plugin {
	private static $instance = null;

	/**
	 * Option names, stored data version and cache group.
	 */
	private const OPTION_DB_VERSION = 'crc_db_version';
	private const OPTION_CACHE_SALT = 'crc_cache_salt';

	// Increment when you change stored data shape.
	private const DB_VERSION = 2;

	// Object cache group.
	private const CACHE_GROUP = 'crc';

	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		$this->hooks();
		$this->bootstrap_safety();
	}

	private function hooks(): void {
		add_action( 'init', array( $this, 'init' ) );

		add_action( 'admin_enqueue_scripts', array( $this, 'admin_assets' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'front_assets' ) );
		add_action( 'enqueue_block_editor_assets', array( $this, 'block_editor_assets' ) );

		add_action( 'admin_menu', array( $this, 'admin_menu' ) );
		add_action( 'admin_init', array( $this, 'maybe_export_json' ) );
		add_action( 'template_redirect', array( $this, 'maybe_print_view' ) );

		// Cache invalidation hooks.
		add_action( 'save_post', array( $this, 'maybe_purge_cache_on_save' ), 20, 2 );
		add_action( 'deleted_post', array( $this, 'purge_cache_for_post' ), 10, 1 );
	}

	private function bootstrap_safety(): void {
		add_action( 'plugins_loaded', array( $this, 'maybe_run_migrations' ), 2 );
	}

	public function init(): void {
		( new CRC_CPT() )->register();
		( new CRC_Taxonomies() )->register();
		( new CRC_Material_Library() )->register();
		( new CRC_Equivalents() )->register();
		( new CRC_Collection() )->register();
		( new CRC_Meta() )->register();
		( new CRC_Safety() )->register();
		( new CRC_Renderer() )->register();
		( new CRC_Listing() )->register();
		( new CRC_Block() )->register();

		/**
		 * Extension hook. If you later split “equivalents mapping” into an add-on,
		 * you want a stable hook point that fires when core is ready.
		 */
		do_action( 'crc_init' );
	}

	/**
	 * Activation handler. Registered from the main plugin file, because activation
	 * hooks never fire if they are added from inside plugins_loaded.
	 */
	public static function activate(): void {
		( new CRC_CPT() )->register();
		( new CRC_Taxonomies() )->register();
		( new CRC_Material_Library() )->register();
		( new CRC_Equivalents() )->register();
		( new CRC_Equivalents() )->maybe_create_table();

		if ( ! get_option( self::OPTION_DB_VERSION ) ) {
			update_option( self::OPTION_DB_VERSION, self::DB_VERSION, false );
		}
		if ( ! get_option( self::OPTION_CACHE_SALT ) ) {
			update_option( self::OPTION_CACHE_SALT, wp_generate_uuid4(), false );
		}

		CRC_Safety::ensure_page();

		flush_rewrite_rules();
	}

	public static function deactivate(): void {
		flush_rewrite_rules();
	}

	public function maybe_run_migrations(): void {
		$stored = (int) get_option( self::OPTION_DB_VERSION, 0 );

		if ( $stored >= self::DB_VERSION ) {
			return;
		}

		/**
		 * Migration scaffold.
		 * When you evolve meta shape, add migrations here and bump DB_VERSION.
		 */

		// v2: make sure the equivalents table exists even if the plugin was updated without being reactivated.
		if ( $stored < 2 ) {
			( new CRC_Equivalents() )->maybe_create_table();
		}

		update_option( self::OPTION_DB_VERSION, self::DB_VERSION, false );
		$this->purge_all_cache();
	}

	/**
	 * Unit list for the admin repeater, grouped as [ group => [ key => label ] ].
	 */
	private function units_for_js(): array {
		$out = array();
		foreach ( CRC_Crafts::units() as $key => $cfg ) {
			$out[ (string) $cfg['group'] ][ (string) $key ] = (string) $cfg['label'];
		}
		return $out;
	}

	public function admin_assets( string $hook ): void {
		$is_post_screen  = ( 'post.php' === $hook || 'post-new.php' === $hook );
		$is_tools_screen = ( 'crc_recipe_page_crc-tools' === $hook );

		if ( ! $is_post_screen && ! $is_tools_screen ) {
			return;
		}

		if ( $is_post_screen ) {
			// Only load on our own post types, not every edit screen on the site.
			$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
			if ( ! $screen || ! in_array( $screen->post_type, array( CRC_CPT::CPT, CRC_Material_Library::CPT ), true ) ) {
				return;
			}
		}

		wp_enqueue_style( 'crc-admin', CRC_URL . 'assets/css/admin.css', array(), CRC_VERSION );

		if ( $is_post_screen && CRC_CPT::CPT !== $screen->post_type ) {
			return;
		}

		if ( $is_post_screen ) {
			// Media modal for per-step images.
			wp_enqueue_media();
		}

		wp_enqueue_script( 'crc-admin', CRC_URL . 'assets/js/admin.js', array( 'jquery' ), CRC_VERSION, true );

		wp_localize_script(
			'crc-admin',
			'crcAdmin',
			array(
				'nonce'   => wp_create_nonce( 'crc_admin_nonce' ),
				'restUrl' => esc_url_raw( rest_url() ),
				'materialsUrl' => esc_url_raw( rest_url( 'crc/v1/materials' ) ),
				'restNonce' => wp_create_nonce( 'wp_rest' ),
				'units'   => $this->units_for_js(),
				'strings' => array(
					'remove'    => __( 'Remove', 'craft-recipe-cards' ),
					'add_material' => __( 'Add material', 'craft-recipe-cards' ),
					'add_step'  => __( 'Add step', 'craft-recipe-cards' ),
					'select_image' => __( 'Select image', 'craft-recipe-cards' ),
					'remove_image' => __( 'Remove image', 'craft-recipe-cards' ),
					'search_materials' => __( 'Search the material library…', 'craft-recipe-cards' ),
					'no_materials' => __( 'No materials found.', 'craft-recipe-cards' ),
					'search_failed' => __( 'Material search failed.', 'craft-recipe-cards' ),
				),
			)
		);
	}

	public function front_assets(): void {
		wp_enqueue_style( 'crc-card', CRC_URL . 'assets/css/card.css', array(), CRC_VERSION );
	}

	public function block_editor_assets(): void {
		wp_enqueue_script(
			'crc-block',
			CRC_URL . 'assets/js/block.js',
			array( 'wp-blocks', 'wp-i18n', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-server-side-render', 'wp-api-fetch' ),
			CRC_VERSION,
			true
		);

		$craft_options = array();
		foreach ( CRC_Crafts::types() as $key => $cfg ) {
			$craft_options[] = array( 'value' => (string) $key, 'label' => (string) ( $cfg['label'] ?? $key ) );
		}
		wp_localize_script( 'crc-block', 'crcBlock', array( 'crafts' => $craft_options ) );
	}

	public function admin_menu(): void {
		add_submenu_page(
			'edit.php?post_type=' . CRC_CPT::CPT,
			__( 'Tools', 'craft-recipe-cards' ),
			__( 'Tools', 'craft-recipe-cards' ),
			'manage_options',
			'crc-tools',
			array( $this, 'render_tools_page' )
		);
	}

	public function render_tools_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$action = isset( $_POST['crc_action'] ) ? sanitize_key( wp_unslash( (string) $_POST['crc_action'] ) ) : '';
		$msg    = '';
		$err    = '';

		if ( $action && check_admin_referer( 'crc_tools', 'crc_tools_nonce' ) ) {
			if ( 'purge_cache' === $action ) {
				$this->purge_all_cache();
				$msg = __( 'Cache purged.', 'craft-recipe-cards' );
			} elseif ( 'recreate_safety' === $action ) {
				$page_id = CRC_Safety::ensure_page();
				$msg     = $page_id > 0 ? __( 'Safety information page is in place. It is a draft until you review and publish it.', 'craft-recipe-cards' ) : __( 'Could not create the safety page.', 'craft-recipe-cards' );
			} elseif ( 'save_uninstall' === $action ) {
				update_option( 'crc_delete_on_uninstall', empty( $_POST['crc_delete_on_uninstall'] ) ? 0 : 1, false );
				$msg = __( 'Uninstall setting saved.', 'craft-recipe-cards' );
			} elseif ( 'import_json' === $action ) {
				$result = $this->tools_import_json();
				if ( is_wp_error( $result ) ) {
					$err = $result->get_error_message();
				} else {
					$msg = sprintf(
						__( 'Imported %d recipe(s).', 'craft-recipe-cards' ),
						(int) $result
					);
				}
			}
		}

		?>
		<div class="wrap crc-tools">
			<h1><?php esc_html_e( 'Craft Recipes Tools', 'craft-recipe-cards' ); ?></h1>

			<?php if ( $msg ) : ?>
				<div class="notice notice-success"><p><?php echo esc_html( $msg ); ?></p></div>
			<?php endif; ?>

			<?php if ( $err ) : ?>
				<div class="notice notice-error"><p><?php echo esc_html( $err ); ?></p></div>
			<?php endif; ?>

			<p class="description">
				<?php esc_html_e( 'Export or import recipes as JSON, and purge the cache.', 'craft-recipe-cards' ); ?>
			</p>

			<form method="post">
				<?php wp_nonce_field( 'crc_tools', 'crc_tools_nonce' ); ?>

				<p>
					<button class="button button-primary" name="crc_action" value="export_json" type="submit">
						<?php esc_html_e( 'Export JSON', 'craft-recipe-cards' ); ?>
					</button>

					<button class="button" name="crc_action" value="purge_cache" type="submit">
						<?php esc_html_e( 'Purge Cache', 'craft-recipe-cards' ); ?>
					</button>

					<button class="button" name="crc_action" value="recreate_safety" type="submit">
						<?php esc_html_e( 'Create safety page if missing', 'craft-recipe-cards' ); ?>
					</button>
				</p>

				<hr />

				<h2><?php esc_html_e( 'When the plugin is deleted', 'craft-recipe-cards' ); ?></h2>
				<p>
					<label><input type="checkbox" name="crc_delete_on_uninstall" value="1" <?php checked( (bool) get_option( 'crc_delete_on_uninstall' ) ); ?> /> <?php esc_html_e( 'Delete all recipes, library materials, equivalents, terms and per-user data when the plugin is deleted.', 'craft-recipe-cards' ); ?></label><br />
					<span class="description"><?php esc_html_e( 'Off by default, so deleting the plugin leaves your recipes where they are. Export JSON first if you are in any doubt.', 'craft-recipe-cards' ); ?></span>
				</p>
				<p><button class="button" name="crc_action" value="save_uninstall" type="submit"><?php esc_html_e( 'Save', 'craft-recipe-cards' ); ?></button></p>

				<hr />

				<h2><?php esc_html_e( 'Import JSON', 'craft-recipe-cards' ); ?></h2>
				<p class="description">
					<?php esc_html_e( 'Paste JSON exported by this plugin. Anything else is rejected.', 'craft-recipe-cards' ); ?>
				</p>

				<textarea name="crc_import_json" rows="12" class="large-text code" placeholder='[{"title":"...","status":"draft","craft_type":"resin","subject":"...","size":"...","yield_label":"coasters","materials":[...],"steps":[...]}]'></textarea>

				<p>
					<button class="button button-primary" name="crc_action" value="import_json" type="submit">
						<?php esc_html_e( 'Import', 'craft-recipe-cards' ); ?>
					</button>
				</p>
			</form>
		</div>
		<?php
	}

	/**
	 * Send the JSON export before any admin output so the download headers still work.
	 */
	public function maybe_export_json(): void {
		if ( ! isset( $_GET['page'], $_POST['crc_action'] ) ) { return; }
		if ( 'crc-tools' !== sanitize_key( wp_unslash( (string) $_GET['page'] ) ) ) { return; }
		if ( 'export_json' !== sanitize_key( wp_unslash( (string) $_POST['crc_action'] ) ) ) { return; }
		if ( ! current_user_can( 'manage_options' ) ) { return; }
		check_admin_referer( 'crc_tools', 'crc_tools_nonce' );

		$this->tools_export_json();
	}

	public function maybe_print_view(): void {
		if ( ! is_singular( CRC_CPT::CPT ) ) { return; }
		if ( ! isset( $_GET['crc_print'] ) ) { return; }

		$post_id = (int) get_the_ID();
		if ( $post_id <= 0 ) { return; }

		$post = get_post( $post_id );
		if ( ! $post || CRC_CPT::CPT !== $post->post_type ) {
			return;
		}
		if ( 'publish' !== $post->post_status && ! current_user_can( 'read_post', $post_id ) ) {
			status_header( 403 );
			exit;
		}
		if ( post_password_required( $post ) ) { return; }

		$renderer = new CRC_Renderer();
		$html     = $renderer->render_card( $post_id, true );

		status_header( 200 );
		nocache_headers();
		header( 'X-Robots-Tag: noindex, follow' );
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		exit;
	}

	public function maybe_purge_cache_on_save( int $post_id, \WP_Post $post ): void {
		if ( wp_is_post_revision( $post_id ) ) { return; }
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) { return; }
		if ( CRC_CPT::CPT !== $post->post_type ) { return; }

		$this->purge_cache_for_post( $post_id );
	}

	public function purge_cache_for_post( int $post_id ): void {
		wp_cache_delete( 'card:' . $post_id . ':' . self::cache_salt(), self::CACHE_GROUP );
		wp_cache_delete( 'print:' . $post_id . ':' . self::cache_salt(), self::CACHE_GROUP );
	}

	private function purge_all_cache(): void {
		update_option( self::OPTION_CACHE_SALT, wp_generate_uuid4(), false );
	}

	public static function cache_salt(): string {
		$salt = get_option( self::OPTION_CACHE_SALT, '' );
		return is_string( $salt ) && '' !== $salt ? $salt : 'v1';
	}

	private function tools_export_json(): void {
		$q = new \WP_Query( array(
			'post_type'      => CRC_CPT::CPT,
			'post_status'    => array( 'publish', 'draft', 'private' ),
			'posts_per_page' => 500,
			'fields'         => 'ids',
			'no_found_rows'  => true,
		) );

		$out = array();

		foreach ( $q->posts as $post_id ) {
			$post = get_post( $post_id );
			if ( ! $post ) { continue; }

			$out[] = array(
				'title'   => get_the_title( $post ),
				'status'  => $post->post_status,
				'subject' => (string) get_post_meta( $post_id, CRC_Meta::META_SUBJECT, true ),
				'size' => (string) get_post_meta( $post_id, CRC_Meta::META_SIZE, true ),
				'batch_size' => (int) get_post_meta( $post_id, CRC_Meta::META_BATCH_SIZE, true ),
				'craft_type' => (string) get_post_meta( $post_id, CRC_Meta::META_CRAFT, true ),
				'yield_label' => (string) get_post_meta( $post_id, CRC_Meta::META_YIELD_LABEL, true ),
				'safety' => CRC_Safety::get_for_post( (int) $post_id ),
				'materials'  => get_post_meta( $post_id, CRC_Meta::META_MATERIALS, true ),
				'steps'   => get_post_meta( $post_id, CRC_Meta::META_STEPS, true ),
			);
		}

		$filename = 'crc-export-' . gmdate( 'Y-m-d-His' ) . '.json';

		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
		echo wp_json_encode( $out, JSON_PRETTY_PRINT ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		exit;
	}

	private function tools_import_json() {
		$raw = isset( $_POST['crc_import_json'] ) ? wp_unslash( (string) $_POST['crc_import_json'] ) : '';
		$raw = trim( $raw );

		if ( '' === $raw ) {
			return new \WP_Error( 'crc_import_empty', __( 'No JSON provided.', 'craft-recipe-cards' ) );
		}

		$data = json_decode( $raw, true );
		if ( ! is_array( $data ) ) {
			return new \WP_Error( 'crc_import_invalid', __( 'Invalid JSON.', 'craft-recipe-cards' ) );
		}
		// Same ceiling as the export, so one paste can't create thousands of posts.
		$data = array_slice( array_values( $data ), 0, 500 );

		$meta  = new CRC_Meta();
		$count = 0;

		foreach ( $data as $item ) {
			if ( ! is_array( $item ) ) { continue; }

			$title = isset( $item['title'] ) ? sanitize_text_field( (string) $item['title'] ) : '';
			if ( '' === $title ) { continue; }

			$status = isset( $item['status'] ) ? sanitize_key( (string) $item['status'] ) : 'draft';
			if ( ! in_array( $status, array( 'publish', 'draft', 'private' ), true ) ) {
				$status = 'draft';
			}

			$post_id = wp_insert_post( array(
				'post_type'   => CRC_CPT::CPT,
				'post_title'  => $title,
				'post_status' => $status,
			), true );

			if ( is_wp_error( $post_id ) || $post_id <= 0 ) {
				continue;
			}

			update_post_meta( $post_id, CRC_Meta::META_SUBJECT, isset( $item['subject'] ) ? sanitize_text_field( (string) $item['subject'] ) : '' );
			update_post_meta( $post_id, CRC_Meta::META_SIZE,   isset( $item['size'] ) ? sanitize_text_field( (string) $item['size'] ) : '' );
			update_post_meta( $post_id, CRC_Meta::META_BATCH_SIZE, isset( $item['batch_size'] ) ? max( 1, (int) $item['batch_size'] ) : 1 );
			$craft = CRC_Crafts::normalise_type( isset( $item['craft_type'] ) ? sanitize_key( (string) $item['craft_type'] ) : '' );
			update_post_meta( $post_id, CRC_Meta::META_CRAFT, $craft );
			wp_set_object_terms( $post_id, array( (string) CRC_Crafts::type( $craft )['label'] ), CRC_Taxonomies::TAX_CRAFT, false );
			update_post_meta( $post_id, CRC_Meta::META_YIELD_LABEL, isset( $item['yield_label'] ) ? sanitize_text_field( (string) $item['yield_label'] ) : '' );
			if ( isset( $item['safety'] ) && is_array( $item['safety'] ) ) {
				update_post_meta( $post_id, CRC_Safety::META_SAFETY, CRC_Safety::sanitize( $item['safety'] ) );
			}

			$materials = isset( $item['materials'] ) && is_array( $item['materials'] ) ? $item['materials'] : array();
			$steps  = isset( $item['steps'] ) && is_array( $item['steps'] ) ? $item['steps'] : array();

			$clean_materials = $meta->sanitize_repeater_array( $materials, 'material' );
			$material_ids    = array_map( static function ( $m ) { return (string) $m['id']; }, $clean_materials );
			update_post_meta( $post_id, CRC_Meta::META_MATERIALS, $clean_materials );
			update_post_meta( $post_id, CRC_Meta::META_STEPS, $meta->sanitize_repeater_array( $steps, 'step', $material_ids ) );

			$this->purge_cache_for_post( (int) $post_id );
			$count++;
		}

		return $count;
	}
}
