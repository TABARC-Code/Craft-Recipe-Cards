<?php
namespace CraftRecipeCards;

if ( ! defined( 'ABSPATH' ) ) { exit; }

final class CRC_Equivalents {
    private const TABLE = 'crc_material_equivalents';

    public function register(): void {
        add_action( 'admin_menu', array( $this, 'admin_menu' ) );
    }

    public function maybe_create_table(): void {
        global $wpdb;
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        $table = $wpdb->prefix . self::TABLE;
        $charset = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE {$table} (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            from_material_id BIGINT(20) UNSIGNED NOT NULL,
            to_material_id BIGINT(20) UNSIGNED NOT NULL,
            score FLOAT NOT NULL DEFAULT 0.5,
            notes TEXT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY from_material_id (from_material_id),
            KEY to_material_id (to_material_id)
        ) {$charset};";

        dbDelta( $sql );
    }

    public function admin_menu(): void {
        add_submenu_page(
            'edit.php?post_type=' . CRC_Material_Library::CPT,
            __( 'Equivalents', 'craft-recipe-cards' ),
            __( 'Equivalents', 'craft-recipe-cards' ),
            'manage_options',
            'crc-equivalents',
            array( $this, 'render_page' )
        );
    }

    public function render_page(): void {
        if ( ! current_user_can( 'manage_options' ) ) { return; }

        $msg = '';
        $err = '';

        if ( isset( $_POST['crc_equiv_action'] ) && check_admin_referer( 'crc_equiv', 'crc_equiv_nonce' ) ) {
            $action = sanitize_key( wp_unslash( (string) $_POST['crc_equiv_action'] ) );

            if ( 'add' === $action ) {
                $from = absint( wp_unslash( $_POST['from_material_id'] ?? 0 ) );
                $to   = absint( wp_unslash( $_POST['to_material_id'] ?? 0 ) );
                $score = isset( $_POST['score'] ) ? (float) wp_unslash( $_POST['score'] ) : 0.5;
                $score = max( 0.0, min( 1.0, $score ) );
                $notes = isset( $_POST['notes'] ) ? sanitize_textarea_field( wp_unslash( (string) $_POST['notes'] ) ) : '';

                if ( $from <= 0 || $to <= 0 || $from === $to ) {
                    $err = __( 'Pick two different materials.', 'craft-recipe-cards' );
                } elseif ( $this->pair_exists( $from, $to ) ) {
                    $err = __( 'Those two materials are already mapped (mappings work both ways).', 'craft-recipe-cards' );
                } else {
                    if ( $this->insert_equiv( $from, $to, $score, $notes ) ) {
                        $msg = __( 'Equivalent saved.', 'craft-recipe-cards' );
                    } else {
                        $err = __( 'Could not save the equivalent.', 'craft-recipe-cards' );
                    }
                }
            } elseif ( 'delete' === $action ) {
                $id = absint( wp_unslash( $_POST['equiv_id'] ?? 0 ) );
                if ( $id > 0 ) {
                    $this->delete_equiv( $id );
                    $msg = __( 'Equivalent deleted.', 'craft-recipe-cards' );
                }
            }
        }

        $rows = $this->list_equivs();
        ?>
        <div class="wrap">
            <h1><?php esc_html_e( 'Material Equivalents', 'craft-recipe-cards' ); ?></h1>
            <p class="description"><?php esc_html_e( 'Manual mapping. Mappings work both ways.', 'craft-recipe-cards' ); ?></p>

            <?php if ( $msg ) : ?><div class="notice notice-success"><p><?php echo esc_html( $msg ); ?></p></div><?php endif; ?>
            <?php if ( $err ) : ?><div class="notice notice-error"><p><?php echo esc_html( $err ); ?></p></div><?php endif; ?>

            <form method="post" style="max-width: 900px;">
                <?php wp_nonce_field( 'crc_equiv', 'crc_equiv_nonce' ); ?>
                <input type="hidden" name="crc_equiv_action" value="add" />
                <table class="form-table" role="presentation">
                    <tr>
                        <th><label for="from_material_id"><?php esc_html_e( 'From material', 'craft-recipe-cards' ); ?></label></th>
                        <td><?php $this->material_select( 'from_material_id', 0 ); ?></td>
                    </tr>
                    <tr>
                        <th><label for="to_material_id"><?php esc_html_e( 'To material', 'craft-recipe-cards' ); ?></label></th>
                        <td><?php $this->material_select( 'to_material_id', 0 ); ?></td>
                    </tr>
                    <tr>
                        <th><label for="score"><?php esc_html_e( 'Confidence (0–1)', 'craft-recipe-cards' ); ?></label></th>
                        <td><input name="score" id="score" type="number" min="0" max="1" step="0.05" value="0.75" /></td>
                    </tr>
                    <tr>
                        <th><label for="notes"><?php esc_html_e( 'Notes', 'craft-recipe-cards' ); ?></label></th>
                        <td><textarea name="notes" id="notes" rows="3" class="large-text"></textarea></td>
                    </tr>
                </table>
                <p><button type="submit" class="button button-primary"><?php esc_html_e( 'Add mapping', 'craft-recipe-cards' ); ?></button></p>
            </form>

            <h2><?php esc_html_e( 'Existing mappings', 'craft-recipe-cards' ); ?></h2>
            <table class="widefat striped">
                <thead>
                    <tr>
                        <th><?php esc_html_e( 'From', 'craft-recipe-cards' ); ?></th>
                        <th><?php esc_html_e( 'To', 'craft-recipe-cards' ); ?></th>
                        <th><?php esc_html_e( 'Score', 'craft-recipe-cards' ); ?></th>
                        <th><?php esc_html_e( 'Notes', 'craft-recipe-cards' ); ?></th>
                        <th><?php esc_html_e( 'Action', 'craft-recipe-cards' ); ?></th>
                    </tr>
                </thead>
                <tbody>
                <?php if ( empty( $rows ) ) : ?>
                    <tr><td colspan="5"><?php esc_html_e( 'No mappings yet.', 'craft-recipe-cards' ); ?></td></tr>
                <?php else : ?>
                    <?php foreach ( $rows as $r ) : ?>
                        <tr>
                            <td><?php echo esc_html( get_the_title( (int) $r['from_material_id'] ) ); ?></td>
                            <td><?php echo esc_html( get_the_title( (int) $r['to_material_id'] ) ); ?></td>
                            <td><?php echo esc_html( (string) $r['score'] ); ?></td>
                            <td><?php echo esc_html( (string) $r['notes'] ); ?></td>
                            <td>
                                <form method="post">
                                    <?php wp_nonce_field( 'crc_equiv', 'crc_equiv_nonce' ); ?>
                                    <input type="hidden" name="crc_equiv_action" value="delete" />
                                    <input type="hidden" name="equiv_id" value="<?php echo esc_attr( (string) $r['id'] ); ?>" />
                                    <button type="submit" class="button"><?php esc_html_e( 'Delete', 'craft-recipe-cards' ); ?></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php
    }

    private function material_select( string $name, int $selected ): void {
        $materials = get_posts( array(
            'post_type' => CRC_Material_Library::CPT,
            'post_status' => 'publish',
            'posts_per_page' => 500,
            'orderby' => 'title',
            'order' => 'ASC',
        ) );
        echo '<select name="' . esc_attr( $name ) . '" id="' . esc_attr( $name ) . '">';
        echo '<option value="0">' . esc_html__( 'Select…', 'craft-recipe-cards' ) . '</option>';
        foreach ( $materials as $p ) {
            echo '<option value="' . esc_attr( (string) $p->ID ) . '" ' . selected( (int) $p->ID, $selected, false ) . '>' . esc_html( get_the_title( $p ) ) . '</option>';
        }
        echo '</select>';
    }

    private function insert_equiv( int $from, int $to, float $score, string $notes ): bool {
        global $wpdb;
        $table = $wpdb->prefix . self::TABLE;

        $result = $wpdb->insert(
            $table,
            array(
                'from_material_id' => $from,
                'to_material_id' => $to,
                'score' => $score,
                'notes' => $notes,
            ),
            array( '%d', '%d', '%f', '%s' )
        );

        return false !== $result;
    }

    private function delete_equiv( int $id ): void {
        global $wpdb;
        $table = $wpdb->prefix . self::TABLE;
        $wpdb->delete( $table, array( 'id' => $id ), array( '%d' ) );
    }

    private function list_equivs(): array {
        global $wpdb;
        $table = $wpdb->prefix . self::TABLE;
        $rows = $wpdb->get_results( "SELECT id, from_material_id, to_material_id, score, notes FROM {$table} ORDER BY id DESC LIMIT 200", ARRAY_A );
        return is_array( $rows ) ? $rows : array();
    }

    /** @var array<string,int> Per-request memo so repeated materials cost one lookup. */
    private array $resolved = array();

    /** @var array<int,int[]> Per-request memo of mapped materials. */
    private array $equivalents = array();

    /**
     * Mappings work both ways: if A is close to B, B resolves to A as well.
     * Returns the best-scoring published material that carries the preferred brand term, or 0.
     */
    public function resolve_preferred_equivalent( int $from_material_id, int $preferred_brand_term_id ): int {
        if ( $from_material_id <= 0 || $preferred_brand_term_id <= 0 ) { return 0; }

        $memo_key = $from_material_id . ':' . $preferred_brand_term_id;
        if ( isset( $this->resolved[ $memo_key ] ) ) { return $this->resolved[ $memo_key ]; }

        $found = 0;
        foreach ( $this->equivalent_ids( $from_material_id ) as $other ) {
            if ( has_term( $preferred_brand_term_id, CRC_Taxonomies::TAX_BRAND, $other ) ) {
                $found = $other;
                break;
            }
        }

        $this->resolved[ $memo_key ] = $found;
        return $found;
    }

    /**
     * Published materials mapped to this one, in either direction, best score first.
     *
     * @return int[]
     */
    public function equivalent_ids( int $material_id ): array {
        if ( $material_id <= 0 ) { return array(); }
        if ( isset( $this->equivalents[ $material_id ] ) ) { return $this->equivalents[ $material_id ]; }

        global $wpdb;
        $table = $wpdb->prefix . self::TABLE;

        $rows = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT from_material_id, to_material_id FROM {$table} WHERE from_material_id = %d OR to_material_id = %d ORDER BY score DESC, id DESC LIMIT 50",
                $material_id,
                $material_id
            ),
            ARRAY_A
        );

        $ids = array();
        foreach ( is_array( $rows ) ? $rows : array() as $row ) {
            $other = (int) $row['from_material_id'] === $material_id ? (int) $row['to_material_id'] : (int) $row['from_material_id'];
            if ( $other > 0 && 'publish' === get_post_status( $other ) ) { $ids[] = $other; }
        }

        $this->equivalents[ $material_id ] = array_values( array_unique( $ids ) );
        return $this->equivalents[ $material_id ];
    }

    private function pair_exists( int $a, int $b ): bool {
        global $wpdb;
        $table = $wpdb->prefix . self::TABLE;
        $count = (int) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM {$table} WHERE ( from_material_id = %d AND to_material_id = %d ) OR ( from_material_id = %d AND to_material_id = %d )",
                $a,
                $b,
                $b,
                $a
            )
        );
        return $count > 0;
    }
}
