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
        $hex  = isset( $_POST['crc_material_hex'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['crc_material_hex'] ) ) : '';
        $hex = preg_match( '/^#[0-9a-fA-F]{6}$/', $hex ) ? strtolower( $hex ) : '';

        update_post_meta( $post_id, self::META_CODE, $code );
        update_post_meta( $post_id, self::META_HEX, $hex );

        $brand = isset( $_POST['crc_material_brand'] ) ? wp_unslash( (string) $_POST['crc_material_brand'] ) : '';
        $range = isset( $_POST['crc_material_range'] ) ? wp_unslash( (string) $_POST['crc_material_range'] ) : '';

        $this->set_terms_from_csv( $post_id, CRC_Taxonomies::TAX_BRAND, $brand );
        $this->set_terms_from_csv( $post_id, CRC_Taxonomies::TAX_RANGE, $range );
    }

    private function set_terms_from_csv( int $post_id, string $tax, string $csv ): void {
        $parts = array_filter( array_map( 'trim', explode( ',', (string) $csv ) ) );
        $parts = array_map( 'sanitize_text_field', $parts );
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
                return preg_match( '/^#[0-9a-fA-F]{6}$/', $value ) ? strtolower( $value ) : '';
            },
        ) );
    }

    public function columns( array $cols ): array {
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
            if ( $hex && preg_match( '/^#[0-9a-f]{6}$/', $hex ) ) {
                echo '<span style="display:inline-block;width:18px;height:18px;border:1px solid #ccc;border-radius:3px;background:' . esc_attr( $hex ) . '"></span>';
            } else {
                echo '&ndash;';
            }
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
            );
        }

        return new \WP_REST_Response( $out, 200 );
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
    }

    public function save_user_profile_field( int $user_id ): void {
        if ( ! current_user_can( 'edit_user', $user_id ) ) { return; }
        $term_id = isset( $_POST['crc_preferred_brand_term'] ) ? absint( wp_unslash( $_POST['crc_preferred_brand_term'] ) ) : 0;
        if ( $term_id > 0 && ! term_exists( $term_id, CRC_Taxonomies::TAX_BRAND ) ) { $term_id = 0; }
        update_user_meta( $user_id, '_crc_preferred_brand_term', $term_id > 0 ? $term_id : 0 );
    }
}
