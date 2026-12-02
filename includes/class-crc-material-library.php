<?php
namespace CraftRecipeCards;

if ( ! defined( 'ABSPATH' ) ) { exit; }

final class CRC_Material_Library {
	public const CPT = 'crc_material';

	private const META_CODE = '_crc_material_code';
	private const META_HEX  = '_crc_material_hex';

	public function register(): void {
		add_action( 'init', array( $this, 'register_cpt' ) );
		add_action( 'add_meta_boxes', array( $this, 'meta_boxes' ) );
		add_action( 'save_post', array( $this, 'save' ), 10, 2 );
		add_action( 'init', array( $this, 'register_meta_rest' ) );
		add_action( 'admin_menu', array( $this, 'admin_menu' ) );
		add_action( 'admin_init', array( $this, 'maybe_export_csv' ) );

		add_filter( 'manage_' . self::CPT . '_posts_columns', array( $this, 'columns' ) );
		add_action( 'manage_' . self::CPT . '_posts_custom_column', array( $this, 'column_content' ), 10, 2 );

		add_action( 'rest_api_init', array( $this, 'register_rest' ) );

		add_action( 'show_user_profile', array( $this, 'user_profile_field' ) );
		add_action( 'edit_user_profile', array( $this, 'user_profile_field' ) );
		add_action( 'personal_options_update', array( $this, 'save_user_profile_field' ) );
		add_action( 'edit_user_profile_update', array( $this, 'save_user_profile_field' ) );
	}

	public function register_cpt(): void {
		$labels = array(
			'name' => __( 'Materials', 'craft-recipe-cards' ),
			'singular_name' => __( 'Material', 'craft-recipe-cards' ),
			'add_new_item' => __( 'Add New Material', 'craft-recipe-cards' ),
			'edit_item' => __( 'Edit Material', 'craft-recipe-cards' ),
			'menu_name' => __( 'Material Library', 'craft-recipe-cards' ),
		);

		register_post_type(
			self::CPT,
			array(
				'labels' => $labels,
				'public' => false,
				'show_ui' => true,
				'show_in_menu' => 'edit.php?post_type=' . CRC_CPT::CPT,
				'show_in_rest' => true,
				'supports' => array( 'title' ),
				'menu_icon' => 'dashicons-art',
			)
		);
	}

	public function meta_boxes(): void {
		add_meta_box(
			'crc_material_details',
			__( 'Material Details', 'craft-recipe-cards' ),
			array( $this, 'render_box' ),
			self::CPT,
			'normal',
			'high'
		);
	}

	public function render_box( \WP_Post $post ): void {
		wp_nonce_field( 'crc_save_material', 'crc_material_nonce' );

		$code = (string) get_post_meta( $post->ID, self::META_CODE, true );
		$hex  = (string) get_post_meta( $post->ID, self::META_HEX, true );
		$stock = CRC_Stock::normalise( get_post_meta( $post->ID, CRC_Stock::META, true ) );

		$brand_terms = wp_get_post_terms( $post->ID, CRC_Taxonomies::TAX_BRAND, array( 'fields' => 'names' ) );
		$range_terms = wp_get_post_terms( $post->ID, CRC_Taxonomies::TAX_RANGE, array( 'fields' => 'names' ) );
		?>
		<div class="crc-box">
			<p class="crc-row">
				<label><strong><?php esc_html_e( 'Brand', 'craft-recipe-cards' ); ?></strong></label>
				<input type="text" class="widefat" name="crc_material_brand" value="<?php echo esc_attr( implode( ', ', (array) $brand_terms ) ); ?>" placeholder="e.g. DMC, Pebeo, Hobbycraft" />
				<span class="description"><?php esc_html_e( 'Comma separated. Stored as terms.', 'craft-recipe-cards' ); ?></span>
			</p>
			<p class="crc-row">
				<label><strong><?php esc_html_e( 'Range', 'craft-recipe-cards' ); ?></strong></label>
				<input type="text" class="widefat" name="crc_material_range" value="<?php echo esc_attr( implode( ', ', (array) $range_terms ) ); ?>" placeholder="e.g. Stranded cotton, Epoxy range, Soy wax" />
			</p>

			<div class="crc-grid">
				<input type="text" class="crc-field" name="crc_material_code" value="<?php echo esc_attr( $code ); ?>" placeholder="<?php esc_attr_e( 'Code (optional)', 'craft-recipe-cards' ); ?>" />
				<input type="text" class="crc-field crc-hex" name="crc_material_hex" value="<?php echo esc_attr( $hex ); ?>" placeholder="<?php esc_attr_e( '#rrggbb (optional)', 'craft-recipe-cards' ); ?>" />
			</div>

			<p class="description"><?php esc_html_e( 'Hex is a UI swatch hint, not colour science.', 'craft-recipe-cards' ); ?></p>

			<p class="crc-row">
				<label for="crc_material_stock"><strong><?php esc_html_e( 'Stock', 'craft-recipe-cards' ); ?></strong></label>
				<select name="crc_material_stock" id="crc_material_stock">
					<?php foreach ( CRC_Stock::statuses() as $key => $label ) : ?>
						<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $stock, $key ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
				<span class="description"><?php esc_html_e( 'Running low and empty materials go on the shopping list even if you own them.', 'craft-recipe-cards' ); ?></span>
			</p>
		</div>
		<?php
	}

	public function save( int $post_id, \WP_Post $post ): void {
		if ( self::CPT !== $post->post_type ) { return; }
		if ( wp_is_post_revision( $post_id ) ) { return; }
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) { return; }
		if ( ! isset( $_POST['crc_material_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( (string) $_POST['crc_material_nonce'] ) ), 'crc_save_material' ) ) { return; }
		if ( ! current_user_can( 'edit_post', $post_id ) ) { return; }

		$code = isset( $_POST['crc_material_code'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['crc_material_code'] ) ) : '';
		$code = function_exists( 'mb_substr' ) ? (string) mb_substr( $code, 0, 100 ) : substr( $code, 0, 100 );
		$hex  = isset( $_POST['crc_material_hex'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['crc_material_hex'] ) ) : '';
		$hex = preg_match( '/^#[0-9a-fA-F]{6}$/D', $hex ) ? strtolower( $hex ) : '';

		update_post_meta( $post_id, self::META_CODE, $code );
		update_post_meta( $post_id, self::META_HEX, $hex );

		$stock = isset( $_POST['crc_material_stock'] ) ? CRC_Stock::normalise( sanitize_text_field( wp_unslash( (string) $_POST['crc_material_stock'] ) ) ) : CRC_Stock::OK;
		update_post_meta( $post_id, CRC_Stock::META, $stock );

		$brand = isset( $_POST['crc_material_brand'] ) ? wp_unslash( (string) $_POST['crc_material_brand'] ) : '';
		$range = isset( $_POST['crc_material_range'] ) ? wp_unslash( (string) $_POST['crc_material_range'] ) : '';

		$this->set_terms_from_csv( $post_id, CRC_Taxonomies::TAX_BRAND, $brand );
		$this->set_terms_from_csv( $post_id, CRC_Taxonomies::TAX_RANGE, $range );
	}

	private function set_terms_from_csv( int $post_id, string $tax, string $csv ): void {
		$parts = array_filter( array_map( 'trim', explode( ',', (string) $csv ) ) );
		$parts = array_map( 'sanitize_text_field', $parts );
		// Sensible ceilings: a handful of terms, each of a sensible length.
		$parts = array_map( static function ( $t ) { return function_exists( 'mb_substr' ) ? (string) mb_substr( $t, 0, 100 ) : substr( $t, 0, 100 ); }, $parts );
		$parts = array_slice( array_values( array_unique( array_filter( $parts ) ) ), 0, 20 );
		wp_set_object_terms( $post_id, $parts, $tax, false );
	}

	public function register_meta_rest(): void {
		$auth = static fn( $allowed, $meta_key, $post_id ) => current_user_can( 'edit_post', (int) $post_id );

		register_post_meta( self::CPT, self::META_CODE, array(
			'single' => true, 'type' => 'string', 'show_in_rest' => true, 'auth_callback' => $auth,
			'sanitize_callback' => 'sanitize_text_field',
		) );
		register_post_meta( self::CPT, self::META_HEX, array(
			'single' => true, 'type' => 'string', 'show_in_rest' => true, 'auth_callback' => $auth,
			'sanitize_callback' => static function ( $value ): string {
				$value = trim( (string) $value );
				return preg_match( '/^#[0-9a-fA-F]{6}$/D', $value ) ? strtolower( $value ) : '';
			},
		) );
		register_post_meta( self::CPT, CRC_Stock::META, array(
			'single' => true, 'type' => 'string', 'show_in_rest' => true, 'auth_callback' => $auth,
			'sanitize_callback' => static fn( $value ): string => CRC_Stock::normalise( $value ),
		) );
	}

	public function columns( array $cols ): array {
		$cols['crc_stock'] = __( 'Stock', 'craft-recipe-cards' );
		$cols['crc_brand'] = __( 'Brand', 'craft-recipe-cards' );
		$cols['crc_hex']   = __( 'Swatch', 'craft-recipe-cards' );
		$cols['crc_code']  = __( 'Code', 'craft-recipe-cards' );
		return $cols;
	}

	public function column_content( string $col, int $post_id ): void {
		if ( 'crc_brand' === $col ) {
			$terms = wp_get_post_terms( $post_id, CRC_Taxonomies::TAX_BRAND, array( 'fields' => 'names' ) );
			echo esc_html( implode( ', ', (array) $terms ) );
			return;
		}
		if ( 'crc_hex' === $col ) {
			$hex = (string) get_post_meta( $post_id, self::META_HEX, true );
			if ( $hex && preg_match( '/^#[0-9a-f]{6}$/D', $hex ) ) {
				echo '<span style="display:inline-block;width:18px;height:18px;border:1px solid #ccc;border-radius:3px;background:' . esc_attr( $hex ) . '"></span>';
			} else {
				echo '&ndash;';
			}
			return;
		}
		if ( 'crc_stock' === $col ) {
			echo esc_html( CRC_Stock::label( (string) get_post_meta( $post_id, CRC_Stock::META, true ) ) );
			return;
		}
		if ( 'crc_code' === $col ) {
			echo esc_html( (string) get_post_meta( $post_id, self::META_CODE, true ) );
		}
	}

	public function register_rest(): void {
		register_rest_route( 'crc/v1', '/materials', array(
			'methods' => 'GET',
			'permission_callback' => static fn() => current_user_can( 'edit_posts' ),
			'callback' => array( $this, 'rest_search_materials' ),
			'args' => array(
				'q' => array( 'type' => 'string', 'required' => false ),
				'per_page' => array( 'type' => 'integer', 'required' => false ),
			),
		) );
	}

	public function rest_search_materials( \WP_REST_Request $req ): \WP_REST_Response {
		$q = sanitize_text_field( (string) $req->get_param( 'q' ) );
		$per = (int) $req->get_param( 'per_page' );
		if ( $per <= 0 || $per > 50 ) { $per = 20; }

		$args = array(
			'post_type' => self::CPT,
			'post_status' => 'publish',
			'posts_per_page' => $per,
			's' => $q,
		);

		$posts = get_posts( $args );
		$out = array();
		foreach ( $posts as $p ) {
			$out[] = array(
				'id' => (int) $p->ID,
				'title' => get_the_title( $p ),
				'brand' => implode( ', ', (array) wp_get_post_terms( $p->ID, CRC_Taxonomies::TAX_BRAND, array( 'fields' => 'names' ) ) ),
				'range' => implode( ', ', (array) wp_get_post_terms( $p->ID, CRC_Taxonomies::TAX_RANGE, array( 'fields' => 'names' ) ) ),
				'hex' => (string) get_post_meta( $p->ID, self::META_HEX, true ),
				'code' => (string) get_post_meta( $p->ID, self::META_CODE, true ),
				'stock' => CRC_Stock::normalise( get_post_meta( $p->ID, CRC_Stock::META, true ) ),
			);
		}

		return new \WP_REST_Response( $out, 200 );
	}

	public function admin_menu(): void {
		add_submenu_page(
			'edit.php?post_type=' . CRC_CPT::CPT,
			__( 'Material CSV', 'craft-recipe-cards' ),
			__( 'Material CSV', 'craft-recipe-cards' ),
			'manage_options',
			'crc-materials-csv',
			array( $this, 'render_csv_page' )
		);
	}

	/**
	 * Send the CSV before any admin output so the download headers still work.
	 */
	public function maybe_export_csv(): void {
		if ( ! isset( $_POST['crc_action'] ) || 'export_materials_csv' !== sanitize_key( wp_unslash( (string) $_POST['crc_action'] ) ) ) { return; }
		if ( ! current_user_can( 'manage_options' ) ) { return; }
		check_admin_referer( 'crc_materials_csv', 'crc_materials_csv_nonce' );

		$posts = get_posts( array(
			'post_type'      => self::CPT,
			'post_status'    => array( 'publish', 'draft', 'private' ),
			'posts_per_page' => CRC_Stock::MAX_ROWS,
			'orderby'        => 'title',
			'order'          => 'ASC',
		) );

		$rows = array();
		foreach ( $posts as $p ) {
			$rows[] = array(
				'title' => get_the_title( $p ),
				'brand' => implode( ', ', (array) wp_get_post_terms( $p->ID, CRC_Taxonomies::TAX_BRAND, array( 'fields' => 'names' ) ) ),
				'range' => implode( ', ', (array) wp_get_post_terms( $p->ID, CRC_Taxonomies::TAX_RANGE, array( 'fields' => 'names' ) ) ),
				'code'  => (string) get_post_meta( $p->ID, self::META_CODE, true ),
				'hex'   => (string) get_post_meta( $p->ID, self::META_HEX, true ),
				'stock' => CRC_Stock::normalise( get_post_meta( $p->ID, CRC_Stock::META, true ) ),
			);
		}

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="crc-materials-' . gmdate( 'Y-m-d-His' ) . '.csv"' );
		echo CRC_Stock::build_csv( $rows ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSV download, not HTML.
		exit;
	}

	/**
	 * Create materials from pasted CSV. Matches an existing material on title, brand and code so a re-import updates rather than duplicates.
	 *
	 * @return array{created:int,updated:int,unrecognised:string[]}|\WP_Error
	 */
	private function import_csv( string $csv ) {
		$rows = CRC_Stock::parse_csv( $csv );
		if ( null === $rows ) {
			return new \WP_Error( 'crc_csv_header', __( 'No header row found. The first line needs at least a "title" column.', 'craft-recipe-cards' ) );
		}
		if ( empty( $rows ) ) {
			return new \WP_Error( 'crc_csv_empty', __( 'No rows with a title were found.', 'craft-recipe-cards' ) );
		}

		$created = 0;
		$updated = 0;
		$unrec   = array();
		foreach ( $rows as $row ) {
			$title = (string) ( function_exists( 'mb_substr' ) ? mb_substr( sanitize_text_field( $row['title'] ), 0, 200 ) : substr( sanitize_text_field( $row['title'] ), 0, 200 ) );
			$code  = (string) ( function_exists( 'mb_substr' ) ? mb_substr( sanitize_text_field( $row['code'] ?? '' ), 0, 100 ) : substr( sanitize_text_field( $row['code'] ?? '' ), 0, 100 ) );
			$hex   = (string) ( $row['hex'] ?? '' );
			$hex   = preg_match( '/^#[0-9a-fA-F]{6}$/D', $hex ) ? strtolower( $hex ) : '';
			$brand = sanitize_text_field( $row['brand'] ?? '' );
			$range = sanitize_text_field( $row['range'] ?? '' );

			$existing = get_posts( array(
				'post_type'      => self::CPT,
				'post_status'    => array( 'publish', 'draft', 'private' ),
				'title'          => $title,
				'posts_per_page' => 1,
				'fields'         => 'ids',
				// A material that never had a code saved has no meta row at all, so "no code" has to match that too.
				'meta_query'     => '' === $code // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					? array( 'relation' => 'OR', array( 'key' => self::META_CODE, 'compare' => 'NOT EXISTS' ), array( 'key' => self::META_CODE, 'value' => '' ) )
					: array( array( 'key' => self::META_CODE, 'value' => $code ) ),
			) );

			if ( ! empty( $existing ) ) {
				$post_id = (int) $existing[0];
				++$updated;
			} else {
				$post_id = (int) wp_insert_post( array(
					'post_type'   => self::CPT,
					'post_status' => 'publish',
					'post_title'  => $title,
				) );
				if ( $post_id <= 0 ) { continue; }
				++$created;
			}

			update_post_meta( $post_id, self::META_CODE, $code );
			update_post_meta( $post_id, self::META_HEX, $hex );
			if ( array_key_exists( 'stock', $row ) ) {
				if ( ! CRC_Stock::is_recognised( $row['stock'] ) && count( $unrec ) < 10 ) {
					$unrec[] = $title;
				}
				update_post_meta( $post_id, CRC_Stock::META, CRC_Stock::normalise( $row['stock'] ) );
			}
			$this->set_terms_from_csv( $post_id, CRC_Taxonomies::TAX_BRAND, $brand );
			$this->set_terms_from_csv( $post_id, CRC_Taxonomies::TAX_RANGE, $range );
		}

		return array( 'created' => $created, 'updated' => $updated, 'unrecognised' => $unrec );
	}

	/**
	 * Seed every user's own stock from the shared shelf. Capped so a huge site can't hang the request.
	 */
	private function copy_site_stock_to_users(): int {
		$users = get_users( array(
			'meta_key' => CRC_Collection::USER_META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'fields'   => 'ID',
			'number'   => 1000,
		) );
		$count = 0;
		foreach ( $users as $user_id ) {
			$owned = CRC_Collection::get_owned( (int) $user_id );
			if ( empty( $owned ) ) { continue; }
			$site = array();
			foreach ( $owned as $id ) {
				$site[ $id ] = CRC_Stock::normalise( get_post_meta( $id, CRC_Stock::META, true ) );
			}
			$before = get_user_meta( (int) $user_id, CRC_Stock::USER_META, true );
			$after  = CRC_Stock::seed_user_map( $before, $owned, $site );
			if ( $after !== CRC_Stock::sanitize_user_map( $before ) ) {
				update_user_meta( (int) $user_id, CRC_Stock::USER_META, $after );
				$count += count( $after ) - count( CRC_Stock::sanitize_user_map( $before ) );
			}
		}
		return max( 0, $count );
	}

	/**
	 * The current admin's own stock becomes the shared stock.
	 */
	private function copy_admin_stock_to_site(): int {
		$user_id = get_current_user_id();
		$changes = CRC_Stock::site_changes_from_user(
			get_user_meta( $user_id, CRC_Stock::USER_META, true ),
			CRC_Collection::get_owned( $user_id )
		);
		$count = 0;
		foreach ( $changes as $id => $status ) {
			if ( self::CPT !== get_post_type( (int) $id ) ) { continue; }
			update_post_meta( (int) $id, CRC_Stock::META, $status );
			++$count;
		}
		return $count;
	}

	public function render_csv_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) { return; }

		$msg = '';
		$err = '';
		$action = isset( $_POST['crc_action'] ) ? sanitize_key( wp_unslash( (string) $_POST['crc_action'] ) ) : '';
		if ( 'save_stock_mode' === $action && check_admin_referer( 'crc_materials_csv', 'crc_materials_csv_nonce' ) ) {
			$mode = isset( $_POST['crc_stock_mode'] ) ? CRC_Stock::normalise_mode( sanitize_key( wp_unslash( (string) $_POST['crc_stock_mode'] ) ) ) : CRC_Stock::MODE_SITE;
			$prev = CRC_Stock::normalise_mode( get_option( CRC_Stock::OPTION_MODE, CRC_Stock::MODE_SITE ) );
			update_option( CRC_Stock::OPTION_MODE, $mode, false );
			$msg = __( 'Stock setting saved.', 'craft-recipe-cards' );
			if ( $prev !== $mode && ! empty( $_POST['crc_copy_stock'] ) ) {
				$copied = CRC_Stock::MODE_USER === $mode ? $this->copy_site_stock_to_users() : $this->copy_admin_stock_to_site();
				/* translators: %d: number of records copied. */
				$msg .= ' ' . sprintf( _n( 'Copied %d stock record across.', 'Copied %d stock records across.', $copied, 'craft-recipe-cards' ), $copied );
			}
		}
		if ( 'import_materials_csv' === $action && check_admin_referer( 'crc_materials_csv', 'crc_materials_csv_nonce' ) ) {
			$csv    = isset( $_POST['crc_materials_csv'] ) ? wp_unslash( (string) $_POST['crc_materials_csv'] ) : '';
			$result = $this->import_csv( $csv );
			if ( is_wp_error( $result ) ) {
				$err = $result->get_error_message();
			} else {
				/* translators: 1: number created, 2: number updated. */
				$msg = sprintf( __( 'Done: %1$d created, %2$d updated.', 'craft-recipe-cards' ), $result['created'], $result['updated'] );
				if ( ! empty( $result['unrecognised'] ) ) {
					/* translators: %s: comma-separated material titles. */
					$msg .= ' ' . sprintf( __( 'Stock value not recognised, so treated as in stock: %s.', 'craft-recipe-cards' ), implode( ', ', $result['unrecognised'] ) );
				}
			}
		}
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Material CSV', 'craft-recipe-cards' ); ?></h1>
			<?php if ( $msg ) : ?><div class="notice notice-success"><p><?php echo esc_html( $msg ); ?></p></div><?php endif; ?>
			<?php if ( $err ) : ?><div class="notice notice-error"><p><?php echo esc_html( $err ); ?></p></div><?php endif; ?>

			<form method="post">
				<?php wp_nonce_field( 'crc_materials_csv', 'crc_materials_csv_nonce' ); ?>
				<h2><?php esc_html_e( 'Stock mode', 'craft-recipe-cards' ); ?></h2>
				<?php $mode = CRC_Stock::normalise_mode( get_option( CRC_Stock::OPTION_MODE, CRC_Stock::MODE_SITE ) ); ?>
				<p>
					<label><input type="radio" name="crc_stock_mode" value="site" <?php checked( $mode, 'site' ); ?> /> <?php esc_html_e( 'One shared shelf: the stock on each material applies to everyone (suits a single crafter).', 'craft-recipe-cards' ); ?></label><br />
					<label><input type="radio" name="crc_stock_mode" value="user" <?php checked( $mode, 'user' ); ?> /> <?php esc_html_e( 'Per user: each person sets their own stock on their profile page. The CSV and material stock field are then ignored for shopping lists.', 'craft-recipe-cards' ); ?></label>
				</p>
				<p>
					<label><input type="checkbox" name="crc_copy_stock" value="1" /> <?php esc_html_e( 'When I change the mode, copy the current stock across.', 'craft-recipe-cards' ); ?></label><br />
					<span class="description"><?php esc_html_e( 'Shared to per user: each person gets the shared stock for the materials they own, without overwriting anything they already set. Per user to shared: your own stock (you, the person saving this) becomes the shared stock, since there is no single answer on a multi-user site. Only does anything if the mode actually changes. Nothing is deleted either way.', 'craft-recipe-cards' ); ?></span>
				</p>
				<button class="button" name="crc_action" value="save_stock_mode" type="submit"><?php esc_html_e( 'Save', 'craft-recipe-cards' ); ?></button>
			</form>

			<form method="post">
				<?php wp_nonce_field( 'crc_materials_csv', 'crc_materials_csv_nonce' ); ?>
				<p><?php esc_html_e( 'Export every library material as CSV: title, brand, range, code, hex and stock.', 'craft-recipe-cards' ); ?></p>
				<button class="button button-primary" name="crc_action" value="export_materials_csv" type="submit"><?php esc_html_e( 'Export CSV', 'craft-recipe-cards' ); ?></button>
			</form>

			<form method="post">
				<?php wp_nonce_field( 'crc_materials_csv', 'crc_materials_csv_nonce' ); ?>
				<h2><?php esc_html_e( 'Import CSV', 'craft-recipe-cards' ); ?></h2>
				<p>
					<?php
					printf(
						/* translators: %d: maximum number of rows. */
						esc_html__( 'Paste CSV with a header row. "title" is required; brand, range, code, hex and stock are optional. Stock is ok, low or empty. A row matching an existing title and code updates that material. Up to %d rows.', 'craft-recipe-cards' ),
						(int) CRC_Stock::MAX_ROWS
					);
					?>
				</p>
				<label for="crc_materials_csv" class="screen-reader-text"><?php esc_html_e( 'CSV', 'craft-recipe-cards' ); ?></label>
				<textarea id="crc_materials_csv" name="crc_materials_csv" rows="12" class="large-text code" placeholder="title,brand,range,code,hex,stock"></textarea>
				<p><button class="button button-primary" name="crc_action" value="import_materials_csv" type="submit"><?php esc_html_e( 'Import', 'craft-recipe-cards' ); ?></button></p>
			</form>
		</div>
		<?php
	}

	public static function get_preferred_brand_term_id( int $user_id ): int {
		$val = (int) get_user_meta( $user_id, '_crc_preferred_brand_term', true );
		return $val > 0 ? $val : 0;
	}

	public function user_profile_field( \WP_User $user ): void {
		if ( ! current_user_can( 'edit_user', $user->ID ) ) {
			return;
		}

		$term_id = self::get_preferred_brand_term_id( (int) $user->ID );
		$terms = get_terms( array(
			'taxonomy' => CRC_Taxonomies::TAX_BRAND,
			'hide_empty' => false,
			'orderby' => 'name',
			'order' => 'ASC',
			'number' => 500,
		) );

		?>
		<h2><?php esc_html_e( 'Craft Recipe Cards', 'craft-recipe-cards' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th><label for="crc_preferred_brand_term"><?php esc_html_e( 'Preferred material brand', 'craft-recipe-cards' ); ?></label></th>
				<td>
					<select name="crc_preferred_brand_term" id="crc_preferred_brand_term">
						<option value="0"><?php esc_html_e( 'No preference', 'craft-recipe-cards' ); ?></option>
						<?php foreach ( $terms as $t ) : ?>
							<option value="<?php echo esc_attr( (string) $t->term_id ); ?>" <?php selected( (int) $t->term_id, $term_id ); ?>>
								<?php echo esc_html( $t->name ); ?>
							</option>
						<?php endforeach; ?>
					</select>
					<p class="description"><?php esc_html_e( 'Used by equivalents mapping when a recipe material is linked to the global library.', 'craft-recipe-cards' ); ?></p>
				</td>
			</tr>
		</table>
		<?php
		$this->render_user_stock( $user );
	}

	/**
	 * Per-user stock: one select per material the user owns. Only shown in per-user mode.
	 */
	private function render_user_stock( \WP_User $user ): void {
		if ( CRC_Stock::MODE_USER !== CRC_Stock::normalise_mode( get_option( CRC_Stock::OPTION_MODE, CRC_Stock::MODE_SITE ) ) ) { return; }

		$owned = CRC_Collection::get_owned( (int) $user->ID );
		if ( empty( $owned ) ) { return; }
		$map = CRC_Stock::sanitize_user_map( get_user_meta( $user->ID, CRC_Stock::USER_META, true ) );
		?>
		<h3><?php esc_html_e( 'My material stock', 'craft-recipe-cards' ); ?></h3>
		<table class="form-table" role="presentation">
			<?php foreach ( array_slice( $owned, 0, 200 ) as $material_id ) : ?>
				<?php
				$material = get_post( $material_id );
				if ( ! $material || self::CPT !== $material->post_type ) { continue; }
				$current = CRC_Stock::effective( CRC_Stock::MODE_USER, '', $map, (int) $material_id );
				?>
				<tr>
					<th><label for="crc_user_stock_<?php echo esc_attr( (string) $material_id ); ?>"><?php echo esc_html( get_the_title( $material ) ); ?></label></th>
					<td>
						<select name="crc_user_stock[<?php echo esc_attr( (string) $material_id ); ?>]" id="crc_user_stock_<?php echo esc_attr( (string) $material_id ); ?>">
							<?php foreach ( CRC_Stock::statuses() as $key => $label ) : ?>
								<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $current, $key ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</td>
				</tr>
			<?php endforeach; ?>
		</table>
		<?php
	}

	public function save_user_profile_field( int $user_id ): void {
		if ( ! current_user_can( 'edit_user', $user_id ) ) { return; }
		if ( isset( $_POST['crc_user_stock'] ) && is_array( $_POST['crc_user_stock'] ) ) {
			$owned = CRC_Collection::get_owned( $user_id );
			$raw   = array_map( 'sanitize_text_field', wp_unslash( $_POST['crc_user_stock'] ) );
			$map   = CRC_Stock::sanitize_user_map( $raw );
			// Only materials the user owns; the form shows nothing else.
			$map = array_intersect_key( $map, array_flip( $owned ) );
			update_user_meta( $user_id, CRC_Stock::USER_META, $map );
		}
		// Only touch the preferred brand when the field was actually submitted.
		if ( isset( $_POST['crc_preferred_brand_term'] ) ) {
			$term_id = absint( wp_unslash( $_POST['crc_preferred_brand_term'] ) );
			if ( $term_id > 0 && ! term_exists( $term_id, CRC_Taxonomies::TAX_BRAND ) ) { $term_id = 0; }
			update_user_meta( $user_id, '_crc_preferred_brand_term', $term_id > 0 ? $term_id : 0 );
		}
	}
}
