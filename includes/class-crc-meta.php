<?php
namespace CraftRecipeCards;

if ( ! defined( 'ABSPATH' ) ) { exit; }

final class CRC_Meta {
	public const META_CRAFT       = '_crc_craft_type';
	public const META_SUBJECT     = '_crc_subject';
	public const META_SIZE        = '_crc_size';
	public const META_BATCH_SIZE  = '_crc_batch_size';
	public const META_YIELD_LABEL = '_crc_yield_label';
	public const META_MATERIALS   = '_crc_materials';
	public const META_STEPS       = '_crc_steps';

	private const MAX_MATERIALS = 200;
	private const MAX_STEPS     = 300;
	private const MAX_FIELD     = 500;
	private const MAX_BODY      = 10000;

	public function register(): void {
		add_action( 'add_meta_boxes', array( $this, 'meta_boxes' ) );
		add_action( 'save_post', array( $this, 'save' ), 10, 2 );
		add_action( 'init', array( $this, 'register_meta_rest' ) );
		add_action( 'admin_notices', array( $this, 'unit_notice' ) );

		add_filter( 'manage_' . CRC_CPT::CPT . '_posts_columns', array( $this, 'list_columns' ) );
		add_action( 'manage_' . CRC_CPT::CPT . '_posts_custom_column', array( $this, 'list_column_content' ), 10, 2 );
		add_filter( 'manage_edit-' . CRC_CPT::CPT . '_sortable_columns', array( $this, 'list_sortable' ) );
		add_action( 'pre_get_posts', array( $this, 'list_orderby' ) );
	}

	/* ------------------------------------------------------------ list table */

	public function list_columns( array $cols ): array {
		$out = array();
		foreach ( $cols as $key => $label ) {
			$out[ $key ] = $label;
			if ( 'title' === $key ) {
				$out['crc_subject']   = __( 'Making', 'craft-recipe-cards' );
				$out['crc_materials'] = __( 'Materials', 'craft-recipe-cards' );
			}
		}
		return $out;
	}

	public function list_column_content( string $col, int $post_id ): void {
		if ( 'crc_subject' === $col ) {
			echo esc_html( (string) get_post_meta( $post_id, self::META_SUBJECT, true ) );
		} elseif ( 'crc_materials' === $col ) {
			$materials = get_post_meta( $post_id, self::META_MATERIALS, true );
			$materials = is_array( $materials ) ? $materials : array();
			$linked    = 0;
			foreach ( $materials as $material ) {
				if ( is_array( $material ) && absint( (string) ( $material['library_id'] ?? '' ) ) > 0 ) { $linked++; }
			}
			/* translators: 1: number of materials, 2: number linked to the library */
			echo esc_html( sprintf( __( '%1$d (%2$d linked)', 'craft-recipe-cards' ), count( $materials ), $linked ) );
		}
	}

	public function list_sortable( array $cols ): array {
		$cols['crc_subject'] = 'crc_subject';
		return $cols;
	}

	public function list_orderby( \WP_Query $query ): void {
		if ( ! is_admin() || ! $query->is_main_query() || CRC_CPT::CPT !== $query->get( 'post_type' ) ) { return; }
		if ( 'crc_subject' !== (string) $query->get( 'orderby' ) ) { return; }

		// OR / NOT EXISTS so recipes saved before this meta existed do not vanish from the list.
		$query->set( 'meta_query', array(
			'relation'     => 'OR',
			'crc_sort'     => array( 'key' => self::META_SUBJECT, 'compare' => 'EXISTS' ),
			'crc_sort_alt' => array( 'key' => self::META_SUBJECT, 'compare' => 'NOT EXISTS' ),
		) );
		$query->set( 'orderby', 'crc_sort' );
	}

	/* -------------------------------------------------------------- meta boxes */

	public function meta_boxes(): void {
		add_meta_box( 'crc_recipe_details', __( 'Recipe details', 'craft-recipe-cards' ), array( $this, 'render_box' ), CRC_CPT::CPT, 'normal', 'high' );
		add_meta_box( 'crc_recipe_safety', __( 'Safety', 'craft-recipe-cards' ), array( $this, 'render_safety_box' ), CRC_CPT::CPT, 'normal', 'default' );
		add_meta_box( 'crc_recipe_shortcodes', __( 'Shortcodes', 'craft-recipe-cards' ), array( $this, 'render_shortcode_box' ), CRC_CPT::CPT, 'side', 'default' );
	}

	public function render_shortcode_box( \WP_Post $post ): void {
		$id = (int) $post->ID;
		?>
		<p>
			<label for="crc-sc-card"><strong><?php esc_html_e( 'Full recipe card', 'craft-recipe-cards' ); ?></strong></label>
			<input type="text" readonly id="crc-sc-card" class="widefat crc-shortcode-field" value="<?php echo esc_attr( '[craft_recipe id="' . $id . '"]' ); ?>" />
		</p>
		<p>
			<label for="crc-sc-link"><strong><?php esc_html_e( 'Link card for blog posts', 'craft-recipe-cards' ); ?></strong></label>
			<input type="text" readonly id="crc-sc-link" class="widefat crc-shortcode-field" value="<?php echo esc_attr( '[craft_recipe_link id="' . $id . '"]' ); ?>" />
		</p>
		<p class="description"><?php esc_html_e( 'Click a field to select it, then copy it into a post or page.', 'craft-recipe-cards' ); ?></p>
		<?php
	}

	public function render_safety_box( \WP_Post $post ): void {
		$safety = CRC_Safety::get_for_post( (int) $post->ID );
		$type   = CRC_Crafts::normalise_type( (string) get_post_meta( $post->ID, self::META_CRAFT, true ) );
		$needs  = (bool) ( CRC_Crafts::type( $type )['safety'] ?? false );
		?>
		<div class="crc-box crc-safety-edit">
			<input type="hidden" name="crc_safety_present" value="1" />
			<p class="description crc-safety-hint" <?php echo ( $needs && CRC_Safety::is_empty( $safety ) ) ? '' : 'hidden'; ?>>
				<?php esc_html_e( 'This kind of craft usually needs safety information. Tick what applies, and add anything specific to this project.', 'craft-recipe-cards' ); ?>
			</p>

			<fieldset>
				<legend><strong><?php esc_html_e( 'Warnings', 'craft-recipe-cards' ); ?></strong></legend>
				<?php foreach ( CRC_Safety::flag_options() as $key => $label ) : ?>
					<label class="crc-check"><input type="checkbox" name="crc_safety_flags[]" value="<?php echo esc_attr( (string) $key ); ?>" <?php checked( in_array( $key, $safety['flags'], true ) ); ?> /> <?php echo esc_html( $label ); ?></label>
				<?php endforeach; ?>
			</fieldset>

			<fieldset>
				<legend><strong><?php esc_html_e( 'Protective equipment', 'craft-recipe-cards' ); ?></strong></legend>
				<?php foreach ( CRC_Safety::ppe_options() as $key => $label ) : ?>
					<label class="crc-check"><input type="checkbox" name="crc_safety_ppe[]" value="<?php echo esc_attr( (string) $key ); ?>" <?php checked( in_array( $key, $safety['ppe'], true ) ); ?> /> <?php echo esc_html( $label ); ?></label>
				<?php endforeach; ?>
			</fieldset>

			<p>
				<label for="crc_safety_ventilation"><strong><?php esc_html_e( 'Ventilation', 'craft-recipe-cards' ); ?></strong></label><br />
				<select id="crc_safety_ventilation" name="crc_safety_ventilation">
					<?php foreach ( CRC_Safety::ventilation_options() as $key => $label ) : ?>
						<option value="<?php echo esc_attr( (string) $key ); ?>" <?php selected( (string) $safety['ventilation'], (string) $key ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</p>

			<p>
				<label for="crc_safety_notes"><strong><?php esc_html_e( 'Project-specific notes', 'craft-recipe-cards' ); ?></strong></label>
				<textarea id="crc_safety_notes" name="crc_safety_notes" rows="3" class="widefat" maxlength="1500"><?php echo esc_textarea( (string) $safety['notes'] ); ?></textarea>
				<span class="description"><?php esc_html_e( 'Point readers to the manufacturer’s data sheet. Please do not give exposure limits or mixing safety claims you cannot back up.', 'craft-recipe-cards' ); ?></span>
			</p>
		</div>
		<?php
	}

	public function render_box( \WP_Post $post ): void {
		wp_nonce_field( 'crc_save_meta', 'crc_meta_nonce' );

		$craft       = CRC_Crafts::normalise_type( (string) get_post_meta( $post->ID, self::META_CRAFT, true ) );
		$subject     = (string) get_post_meta( $post->ID, self::META_SUBJECT, true );
		$size        = (string) get_post_meta( $post->ID, self::META_SIZE, true );
		$batch_size  = (int) get_post_meta( $post->ID, self::META_BATCH_SIZE, true );
		$yield_label = (string) get_post_meta( $post->ID, self::META_YIELD_LABEL, true );
		$materials   = get_post_meta( $post->ID, self::META_MATERIALS, true );
		$steps       = get_post_meta( $post->ID, self::META_STEPS, true );

		if ( $batch_size <= 0 ) { $batch_size = 1; }
		if ( ! is_array( $materials ) ) { $materials = array(); }
		if ( ! is_array( $steps ) )  { $steps = array(); }

		foreach ( $materials as $idx => $material ) {
			if ( empty( $material['id'] ) ) {
				$materials[ $idx ]['id'] = wp_generate_uuid4();
			}
		}
		?>
		<div class="crc-box">
			<div class="crc-grid crc-grid--meta">
				<p class="crc-row">
					<label for="crc_craft_type"><strong><?php esc_html_e( 'Craft', 'craft-recipe-cards' ); ?></strong></label>
					<select id="crc_craft_type" name="crc_craft_type" class="widefat">
						<?php foreach ( CRC_Crafts::types() as $key => $cfg ) : ?>
							<option value="<?php echo esc_attr( (string) $key ); ?>" data-safety="<?php echo ! empty( $cfg['safety'] ) ? '1' : '0'; ?>" <?php selected( $craft, (string) $key ); ?>><?php echo esc_html( (string) $cfg['label'] ); ?></option>
						<?php endforeach; ?>
					</select>
				</p>

				<p class="crc-row">
					<label for="crc_subject"><strong><?php esc_html_e( 'What you are making', 'craft-recipe-cards' ); ?></strong></label>
					<input type="text" id="crc_subject" name="crc_subject" value="<?php echo esc_attr( $subject ); ?>" class="widefat"
						placeholder="<?php esc_attr_e( 'e.g. river-effect coasters, granny square blanket, sourdough loaf', 'craft-recipe-cards' ); ?>" />
				</p>

				<p class="crc-row">
					<label for="crc_size"><strong><?php esc_html_e( 'Size or dimensions', 'craft-recipe-cards' ); ?></strong></label>
					<input type="text" id="crc_size" name="crc_size" value="<?php echo esc_attr( $size ); ?>" class="widefat"
						placeholder="<?php esc_attr_e( 'e.g. 10 cm round, 4 mm hook', 'craft-recipe-cards' ); ?>" />
				</p>

				<p class="crc-row">
					<label for="crc_batch_size"><strong><?php esc_html_e( 'Yield', 'craft-recipe-cards' ); ?></strong></label>
					<input type="number" min="1" step="1" id="crc_batch_size" name="crc_batch_size" value="<?php echo esc_attr( (string) $batch_size ); ?>" class="widefat" />
					<input type="text" id="crc_yield_label" name="crc_yield_label" value="<?php echo esc_attr( $yield_label ); ?>" class="widefat"
						placeholder="<?php esc_attr_e( 'what it makes, e.g. coasters, servings, candles', 'craft-recipe-cards' ); ?>" />
					<span class="description"><?php esc_html_e( 'The amounts below are for this yield. Readers can change it to scale the amounts. Ratios in parts or % stay fixed.', 'craft-recipe-cards' ); ?></span>
				</p>
			</div>

			<div class="crc-section">
				<div class="crc-section-head">
					<h3><?php esc_html_e( 'Materials and equipment', 'craft-recipe-cards' ); ?></h3>
					<div class="crc-section-head__actions">
						<input type="search" id="crc-material-filter" class="crc-filter" placeholder="<?php esc_attr_e( 'Filter materials…', 'craft-recipe-cards' ); ?>" />
						<button type="button" class="button crc-filter-clear"><?php esc_html_e( 'Clear', 'craft-recipe-cards' ); ?></button>
						<button type="button" class="button crc-add-material"><?php esc_html_e( 'Add material', 'craft-recipe-cards' ); ?></button>
					</div>
				</div>

				<p class="description"><?php esc_html_e( 'Each row can link to the material library, carry its own amount and point to where you bought it. Mark moulds, hooks and hot plates as equipment.', 'craft-recipe-cards' ); ?></p>

				<div id="crc-materials" class="crc-repeater" data-name="crc_materials">
					<?php foreach ( $materials as $idx => $material ) : ?>
						<?php $this->material_row( (int) $idx, (array) $material ); ?>
					<?php endforeach; ?>
				</div>
			</div>

			<div class="crc-section">
				<div class="crc-section-head">
					<h3><?php esc_html_e( 'Steps', 'craft-recipe-cards' ); ?></h3>
					<button type="button" class="button crc-add-step"><?php esc_html_e( 'Add step', 'craft-recipe-cards' ); ?></button>
				</div>

				<p class="description"><?php esc_html_e( 'Steps can link to the material rows above. Use wait for cure, rest or drying time, and temperature for ovens, hot plates and water baths.', 'craft-recipe-cards' ); ?></p>

				<div id="crc-steps" class="crc-repeater" data-name="crc_steps">
					<?php foreach ( $steps as $idx => $step ) : ?>
						<?php $this->step_row( (int) $idx, (array) $step, $materials ); ?>
					<?php endforeach; ?>
				</div>
			</div>

			<input type="hidden" id="crc-materials-json" name="crc_materials_json" value="<?php echo esc_attr( wp_json_encode( $materials ) ); ?>" />
			<input type="hidden" id="crc-steps-json" name="crc_steps_json" value="<?php echo esc_attr( wp_json_encode( $steps ) ); ?>" />
		</div>
		<?php
	}

	private function unit_select( string $selected ): void {
		$by_group = array();
		foreach ( CRC_Crafts::units() as $key => $cfg ) {
			$by_group[ (string) $cfg['group'] ][ $key ] = (string) $cfg['label'];
		}
		?>
		<select class="crc-field" data-field="calc_unit">
			<?php foreach ( $by_group as $group => $units ) : ?>
				<optgroup label="<?php echo esc_attr( (string) $group ); ?>">
					<?php foreach ( $units as $key => $label ) : ?>
						<option value="<?php echo esc_attr( (string) $key ); ?>" <?php selected( $selected, (string) $key ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</optgroup>
			<?php endforeach; ?>
		</select>
		<?php
	}

	private function material_row( int $idx, array $material ): void {
		$defaults = array(
			'id'          => wp_generate_uuid4(),
			'library_id'  => '',
			'kind'        => 'material',
			'role'        => '',
			'area'        => '',
			'brand'       => '',
			'range'       => '',
			'name'        => '',
			'spec'        => '',
			'code'        => '',
			'hex'         => '',
			'mix'         => '',
			'notes'       => '',
			'url'         => '',
			'calc_amount' => '',
			'calc_unit'   => 'g',
		);
		$material = array_merge( $defaults, $material );
		?>
		<div class="crc-item crc-material" data-index="<?php echo esc_attr( (string) $idx ); ?>" data-material-id="<?php echo esc_attr( (string) $material['id'] ); ?>">
			<div class="crc-grid">
				<input type="hidden" class="crc-field" data-field="id" value="<?php echo esc_attr( (string) $material['id'] ); ?>" />
				<div class="crc-material-linker crc-wide">
					<input type="text" class="crc-field" data-field="library_id" value="<?php echo esc_attr( (string) $material['library_id'] ); ?>" placeholder="<?php esc_attr_e( 'Linked library material ID (optional)', 'craft-recipe-cards' ); ?>" />
					<button type="button" class="button crc-link-material"><?php esc_html_e( 'Find in library', 'craft-recipe-cards' ); ?></button>
					<span class="description"><?php esc_html_e( 'Optional. Linking enables substitutes and keeps names consistent.', 'craft-recipe-cards' ); ?></span>
				</div>
				<select class="crc-field" data-field="kind">
					<option value="material" <?php selected( (string) $material['kind'], 'material' ); ?>><?php esc_html_e( 'Material', 'craft-recipe-cards' ); ?></option>
					<option value="equipment" <?php selected( (string) $material['kind'], 'equipment' ); ?>><?php esc_html_e( 'Equipment', 'craft-recipe-cards' ); ?></option>
				</select>
				<input type="text" class="crc-field" data-field="area" value="<?php echo esc_attr( (string) $material['area'] ); ?>" placeholder="<?php esc_attr_e( 'section (e.g. base layer, shell, filling)', 'craft-recipe-cards' ); ?>" />
				<input type="text" class="crc-field" data-field="role" value="<?php echo esc_attr( (string) $material['role'] ); ?>" placeholder="<?php esc_attr_e( 'role (e.g. resin, hardener, pigment, main yarn)', 'craft-recipe-cards' ); ?>" />
				<input type="text" class="crc-field" data-field="brand" value="<?php echo esc_attr( (string) $material['brand'] ); ?>" placeholder="<?php esc_attr_e( 'brand or maker', 'craft-recipe-cards' ); ?>" />
				<input type="text" class="crc-field" data-field="range" value="<?php echo esc_attr( (string) $material['range'] ); ?>" placeholder="<?php esc_attr_e( 'range or line', 'craft-recipe-cards' ); ?>" />
				<input type="text" class="crc-field" data-field="name" value="<?php echo esc_attr( (string) $material['name'] ); ?>" placeholder="<?php esc_attr_e( 'name', 'craft-recipe-cards' ); ?>" />
				<input type="text" class="crc-field" data-field="spec" value="<?php echo esc_attr( (string) $material['spec'] ); ?>" placeholder="<?php esc_attr_e( 'size, grade or batch (e.g. 4 mm, dye lot 12)', 'craft-recipe-cards' ); ?>" />
				<input type="text" class="crc-field" data-field="code" value="<?php echo esc_attr( (string) $material['code'] ); ?>" placeholder="<?php esc_attr_e( 'colour code or SKU (optional)', 'craft-recipe-cards' ); ?>" />
				<input type="text" class="crc-field crc-hex" data-field="hex" value="<?php echo esc_attr( (string) $material['hex'] ); ?>" placeholder="<?php esc_attr_e( '#rrggbb colour swatch (optional)', 'craft-recipe-cards' ); ?>" />
				<input type="number" min="0" step="0.01" class="crc-field" data-field="calc_amount" value="<?php echo esc_attr( (string) $material['calc_amount'] ); ?>" placeholder="<?php esc_attr_e( 'amount for the yield above', 'craft-recipe-cards' ); ?>" />
				<?php $this->unit_select( CRC_Crafts::normalise_unit( (string) $material['calc_unit'] ) ); ?>
				<input type="text" class="crc-field" data-field="mix" value="<?php echo esc_attr( (string) $material['mix'] ); ?>" placeholder="<?php esc_attr_e( 'preparation or ratio note (follow the data sheet)', 'craft-recipe-cards' ); ?>" />
				<input type="text" class="crc-field crc-wide" data-field="notes" value="<?php echo esc_attr( (string) $material['notes'] ); ?>" placeholder="<?php esc_attr_e( 'notes (substitutes, finish, where it worked well)', 'craft-recipe-cards' ); ?>" />
				<input type="url" class="crc-field crc-wide" data-field="url" value="<?php echo esc_attr( (string) $material['url'] ); ?>" placeholder="<?php esc_attr_e( 'link to buy (shop or affiliate link, optional)', 'craft-recipe-cards' ); ?>" />
			</div>
			<button type="button" class="button-link crc-remove"><?php esc_html_e( 'Remove', 'craft-recipe-cards' ); ?></button>
		</div>
		<?php
	}

	private function step_row( int $idx, array $step, array $materials ): void {
		$defaults = array(
			'group'          => '',
			'title'          => '',
			'body'           => '',
			'materials_used' => array(),
			'techniques'     => '',
			'time'           => '',
			'wait'           => '',
			'temp'           => '',
			'tools'          => '',
			'media_id'       => '',
		);
		$step = array_merge( $defaults, $step );
		if ( ! is_array( $step['materials_used'] ) ) {
			$step['materials_used'] = array();
		}
		$media_id = absint( (string) $step['media_id'] );
		$thumb    = $media_id ? wp_get_attachment_image( $media_id, 'thumbnail', false, array( 'class' => 'crc-media__img' ) ) : '';
		?>
		<div class="crc-item crc-step" data-index="<?php echo esc_attr( (string) $idx ); ?>">
			<div class="crc-grid">
				<input type="text" class="crc-field" data-field="group" value="<?php echo esc_attr( (string) $step['group'] ); ?>" placeholder="<?php esc_attr_e( 'group (Prep, Mix, Pour, Cure, Finish…)', 'craft-recipe-cards' ); ?>" />
				<input type="text" class="crc-field crc-wide" data-field="title" value="<?php echo esc_attr( (string) $step['title'] ); ?>" placeholder="<?php esc_attr_e( 'step title', 'craft-recipe-cards' ); ?>" />
				<textarea class="crc-field crc-wide" data-field="body" rows="3" placeholder="<?php esc_attr_e( 'what you actually did, and anything that went wrong', 'craft-recipe-cards' ); ?>"><?php echo esc_textarea( (string) $step['body'] ); ?></textarea>
				<input type="hidden" class="crc-field" data-field="materials_used_json" value="<?php echo esc_attr( wp_json_encode( array_values( $step['materials_used'] ) ) ); ?>" />
				<div class="crc-step-materials crc-wide">
					<label><strong><?php esc_html_e( 'Linked materials used', 'craft-recipe-cards' ); ?></strong></label>
					<select class="crc-step-materials-select" multiple size="4">
						<?php foreach ( $materials as $material ) : ?>
							<?php if ( ! is_array( $material ) ) { continue; } ?>
							<?php $pid = (string) ( $material['id'] ?? '' ); if ( '' === $pid ) { continue; } ?>
							<?php $plabel = trim( implode( ' ', array_filter( array( (string) ( $material['brand'] ?? '' ), (string) ( $material['name'] ?? '' ) ) ) ) ); ?>
							<option value="<?php echo esc_attr( $pid ); ?>" <?php selected( in_array( $pid, array_values( $step['materials_used'] ), true ) ); ?>><?php echo esc_html( '' !== $plabel ? $plabel : $pid ); ?></option>
						<?php endforeach; ?>
					</select>
					<span class="description"><?php esc_html_e( 'Hold Ctrl/Cmd to select more than one.', 'craft-recipe-cards' ); ?></span>
				</div>
				<input type="text" class="crc-field" data-field="techniques" value="<?php echo esc_attr( (string) $step['techniques'] ); ?>" placeholder="<?php esc_attr_e( 'techniques or stitches (comma list)', 'craft-recipe-cards' ); ?>" />
				<input type="text" class="crc-field" data-field="time" value="<?php echo esc_attr( (string) $step['time'] ); ?>" placeholder="<?php esc_attr_e( 'working time (e.g. 10m, 1h 30m)', 'craft-recipe-cards' ); ?>" />
				<input type="text" class="crc-field" data-field="wait" value="<?php echo esc_attr( (string) $step['wait'] ); ?>" placeholder="<?php esc_attr_e( 'wait, cure or rest time (e.g. 24h)', 'craft-recipe-cards' ); ?>" />
				<input type="text" class="crc-field" data-field="temp" value="<?php echo esc_attr( (string) $step['temp'] ); ?>" placeholder="<?php esc_attr_e( 'temperature (e.g. 180 °C, room temperature)', 'craft-recipe-cards' ); ?>" />
				<input type="text" class="crc-field" data-field="tools" value="<?php echo esc_attr( (string) $step['tools'] ); ?>" placeholder="<?php esc_attr_e( 'tools for this step (e.g. 4 mm hook, silicone mould)', 'craft-recipe-cards' ); ?>" />
				<div class="crc-media" data-crc-media="1">
					<input type="hidden" class="crc-field" data-field="media_id" value="<?php echo esc_attr( (string) $media_id ); ?>" />
					<div class="crc-media__preview">
						<?php if ( $thumb ) : ?>
							<?php echo $thumb; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core-generated image markup. ?>
						<?php else : ?>
							<span class="crc-media__empty"><?php esc_html_e( 'No step image', 'craft-recipe-cards' ); ?></span>
						<?php endif; ?>
					</div>
					<button type="button" class="button crc-media-select"><?php esc_html_e( 'Select image', 'craft-recipe-cards' ); ?></button>
					<button type="button" class="button crc-media-remove"><?php esc_html_e( 'Remove image', 'craft-recipe-cards' ); ?></button>
				</div>
			</div>
			<button type="button" class="button-link crc-remove"><?php esc_html_e( 'Remove', 'craft-recipe-cards' ); ?></button>
		</div>
		<?php
	}

	/* ------------------------------------------------------------------- save */

	public function save( int $post_id, \WP_Post $post ): void {
		if ( CRC_CPT::CPT !== $post->post_type ) { return; }
		if ( wp_is_post_revision( $post_id ) ) { return; }
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) { return; }
		if ( ! isset( $_POST['crc_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( (string) $_POST['crc_meta_nonce'] ) ), 'crc_save_meta' ) ) { return; }
		if ( ! current_user_can( 'edit_post', $post_id ) ) { return; }

		$craft       = CRC_Crafts::normalise_type( isset( $_POST['crc_craft_type'] ) ? sanitize_key( wp_unslash( (string) $_POST['crc_craft_type'] ) ) : '' );
		$subject     = isset( $_POST['crc_subject'] ) ? $this->cap( sanitize_text_field( wp_unslash( (string) $_POST['crc_subject'] ) ), self::MAX_FIELD ) : '';
		$size        = isset( $_POST['crc_size'] ) ? $this->cap( sanitize_text_field( wp_unslash( (string) $_POST['crc_size'] ) ), self::MAX_FIELD ) : '';
		$batch_size  = isset( $_POST['crc_batch_size'] ) ? max( 1, absint( wp_unslash( $_POST['crc_batch_size'] ) ) ) : 1;
		$yield_label = isset( $_POST['crc_yield_label'] ) ? $this->cap( sanitize_text_field( wp_unslash( (string) $_POST['crc_yield_label'] ) ), self::MAX_FIELD ) : '';

		update_post_meta( $post_id, self::META_CRAFT, $craft );
		update_post_meta( $post_id, self::META_SUBJECT, $subject );
		update_post_meta( $post_id, self::META_SIZE, $size );
		update_post_meta( $post_id, self::META_BATCH_SIZE, $batch_size );
		update_post_meta( $post_id, self::META_YIELD_LABEL, $yield_label );

		// The safety box is a separate meta box; its fields arrive as plain form fields.
		if ( isset( $_POST['crc_safety_present'] ) ) {
			$safety = CRC_Safety::sanitize( array(
				'ppe'         => isset( $_POST['crc_safety_ppe'] ) ? (array) wp_unslash( $_POST['crc_safety_ppe'] ) : array(),
				'flags'       => isset( $_POST['crc_safety_flags'] ) ? (array) wp_unslash( $_POST['crc_safety_flags'] ) : array(),
				'ventilation' => isset( $_POST['crc_safety_ventilation'] ) ? (string) wp_unslash( $_POST['crc_safety_ventilation'] ) : '',
				'notes'       => isset( $_POST['crc_safety_notes'] ) ? (string) wp_unslash( $_POST['crc_safety_notes'] ) : '',
			) );
			update_post_meta( $post_id, CRC_Safety::META_SAFETY, $safety );
		}

		$materials = $this->decode_json_meta( isset( $_POST['crc_materials_json'] ) ? (string) wp_unslash( $_POST['crc_materials_json'] ) : '' );
		$steps     = $this->decode_json_meta( isset( $_POST['crc_steps_json'] ) ? (string) wp_unslash( $_POST['crc_steps_json'] ) : '' );

		$this->flag_unknown_units( $materials );

		$sanitised_materials = $this->sanitize_repeater_array( $materials, 'material' );
		$allowed_ids = array();
		foreach ( $sanitised_materials as $material ) {
			$allowed_ids[] = (string) $material['id'];
		}
		$sanitised_steps = $this->sanitize_repeater_array( $steps, 'step', $allowed_ids );

		update_post_meta( $post_id, self::META_MATERIALS, $sanitised_materials );
		update_post_meta( $post_id, self::META_STEPS, $sanitised_steps );

		// Keep the craft taxonomy in step, so each craft gets its own archive.
		wp_set_object_terms( $post_id, array( (string) CRC_Crafts::type( $craft )['label'] ), CRC_Taxonomies::TAX_CRAFT, false );
	}

	/**
	 * Remember any unit we can't read, so the editor can be told. They still save as "pcs".
	 *
	 * @param array<int,mixed> $materials Raw material rows.
	 */
	private function flag_unknown_units( array $materials ): void {
		$bad = array();
		foreach ( $materials as $row ) {
			if ( ! is_array( $row ) || ! isset( $row['calc_unit'] ) ) { continue; }
			$unit = sanitize_text_field( (string) $row['calc_unit'] );
			if ( ! CRC_Crafts::is_known_unit( $unit ) ) {
				$bad[ $unit ] = true;
			}
		}
		$key = 'crc_bad_units_' . get_current_user_id();
		if ( $bad ) {
			set_transient( $key, array_slice( array_keys( $bad ), 0, 10 ), 5 * MINUTE_IN_SECONDS );
		} else {
			delete_transient( $key );
		}
	}

	public function unit_notice(): void {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || CRC_CPT::CPT !== $screen->post_type || 'post' !== $screen->base ) { return; }
		$key = 'crc_bad_units_' . get_current_user_id();
		$bad = get_transient( $key );
		if ( ! is_array( $bad ) || ! $bad ) { return; }
		delete_transient( $key );
		printf(
			'<div class="notice notice-warning is-dismissible"><p>%s</p></div>',
			esc_html(
				sprintf(
					/* translators: %s: comma separated list of unit names the plugin could not read. */
					__( 'Some units weren\'t recognised and were saved as "pcs": %s. Pick the right unit from the list and save again.', 'craft-recipe-cards' ),
					implode( ', ', array_map( 'sanitize_text_field', $bad ) )
				)
			)
		);
	}

	private function decode_json_meta( string $raw ): array {
		$raw = trim( $raw );
		if ( '' === $raw ) { return array(); }
		$data = json_decode( $raw, true );
		return is_array( $data ) ? $data : array();
	}

	public function sanitize_repeater_array( array $data, string $type, array $allowed_material_ids = array() ): array {
		$clean = array();
		$limit = 'material' === $type ? self::MAX_MATERIALS : self::MAX_STEPS;

		foreach ( $data as $row ) {
			if ( count( $clean ) >= $limit ) { break; }
			if ( ! is_array( $row ) ) { continue; }

			if ( 'material' === $type ) {
				$kind       = sanitize_key( (string) ( $row['kind'] ?? 'material' ) );
				$library_id = absint( (string) ( $row['library_id'] ?? '' ) );
				$out        = array(
					'id'          => $this->cap( sanitize_text_field( (string) ( $row['id'] ?? '' ) ), 64 ),
					'library_id'  => $library_id > 0 ? (string) $library_id : '',
					'kind'        => in_array( $kind, array( 'material', 'equipment' ), true ) ? $kind : 'material',
					'role'        => $this->cap( sanitize_text_field( (string) ( $row['role'] ?? '' ) ), self::MAX_FIELD ),
					'area'        => $this->cap( sanitize_text_field( (string) ( $row['area'] ?? '' ) ), self::MAX_FIELD ),
					'brand'       => $this->cap( sanitize_text_field( (string) ( $row['brand'] ?? '' ) ), self::MAX_FIELD ),
					'range'       => $this->cap( sanitize_text_field( (string) ( $row['range'] ?? '' ) ), self::MAX_FIELD ),
					'name'        => $this->cap( sanitize_text_field( (string) ( $row['name'] ?? '' ) ), self::MAX_FIELD ),
					'spec'        => $this->cap( sanitize_text_field( (string) ( $row['spec'] ?? '' ) ), self::MAX_FIELD ),
					'code'        => $this->cap( sanitize_text_field( (string) ( $row['code'] ?? '' ) ), self::MAX_FIELD ),
					'hex'         => $this->sanitize_hex_colour( (string) ( $row['hex'] ?? '' ) ),
					'mix'         => $this->cap( sanitize_text_field( (string) ( $row['mix'] ?? '' ) ), self::MAX_FIELD ),
					'notes'       => $this->cap( sanitize_text_field( (string) ( $row['notes'] ?? '' ) ), self::MAX_FIELD ),
					'url'         => $this->sanitize_link( (string) ( $row['url'] ?? '' ) ),
					'calc_amount' => $this->sanitize_decimal_string( (string) ( $row['calc_amount'] ?? '' ) ),
					'calc_unit'   => CRC_Crafts::normalise_unit( (string) ( $row['calc_unit'] ?? 'g' ) ),
				);
				if ( '' === $out['id'] ) { $out['id'] = wp_generate_uuid4(); }
				if ( '' === trim( $out['role'] . $out['brand'] . $out['range'] . $out['name'] . $out['mix'] . $out['notes'] . $out['library_id'] ) ) { continue; }
				$clean[] = $out;
				continue;
			}

			if ( 'step' === $type ) {
				$materials_used = array();
				$raw_ids        = $row['materials_used_json'] ?? ( $row['materials_used'] ?? array() );
				if ( is_string( $raw_ids ) ) {
					$decoded = json_decode( $raw_ids, true );
					$raw_ids = is_array( $decoded ) ? $decoded : preg_split( '/\s*,\s*/', $raw_ids, -1, PREG_SPLIT_NO_EMPTY );
				}
				if ( is_array( $raw_ids ) ) {
					foreach ( $raw_ids as $id ) {
						$id = sanitize_text_field( (string) $id );
						if ( in_array( $id, $allowed_material_ids, true ) ) {
							$materials_used[] = $id;
						}
					}
				}

				$out = array(
					'group'          => $this->cap( sanitize_text_field( (string) ( $row['group'] ?? '' ) ), self::MAX_FIELD ),
					'title'          => $this->cap( sanitize_text_field( (string) ( $row['title'] ?? '' ) ), self::MAX_FIELD ),
					'body'           => $this->cap( sanitize_textarea_field( (string) ( $row['body'] ?? '' ) ), self::MAX_BODY ),
					'materials_used' => array_values( array_unique( $materials_used ) ),
					'techniques'     => $this->cap( sanitize_text_field( (string) ( $row['techniques'] ?? '' ) ), self::MAX_FIELD ),
					'time'           => $this->cap( sanitize_text_field( (string) ( $row['time'] ?? '' ) ), self::MAX_FIELD ),
					'wait'           => $this->cap( sanitize_text_field( (string) ( $row['wait'] ?? '' ) ), self::MAX_FIELD ),
					'temp'           => $this->cap( sanitize_text_field( (string) ( $row['temp'] ?? '' ) ), self::MAX_FIELD ),
					'tools'          => $this->cap( sanitize_text_field( (string) ( $row['tools'] ?? '' ) ), self::MAX_FIELD ),
					'media_id'       => $this->sanitize_media_id( (string) ( $row['media_id'] ?? '' ) ),
				);
				if ( '' === trim( $out['title'] . $out['body'] . $out['group'] ) ) { continue; }
				$clean[] = $out;
			}
		}

		return $clean;
	}

	/**
	 * Trim to a character limit without cutting a multibyte character in half.
	 */
	private function cap( string $value, int $max ): string {
		if ( function_exists( 'mb_substr' ) ) { return (string) mb_substr( $value, 0, $max ); }
		return substr( $value, 0, $max );
	}

	/**
	 * A step image has to be a real attachment. Anything else (a post ID, a page, rubbish) is dropped.
	 */
	private function sanitize_media_id( string $raw ): string {
		$id = absint( $raw );
		if ( $id <= 0 ) { return ''; }
		return 'attachment' === get_post_type( $id ) ? (string) $id : '';
	}

	private function sanitize_hex_colour( string $hex ): string {
		$hex = trim( $hex );
		if ( '' === $hex ) { return ''; }
		return preg_match( '/^#[0-9a-fA-F]{6}$/D', $hex ) ? strtolower( $hex ) : '';
	}

	/**
	 * Plain web links only. No javascript:, data: or mailto: addresses.
	 */
	private function sanitize_link( string $url ): string {
		$url = trim( $url );
		if ( '' === $url || strlen( $url ) > 500 ) { return ''; }
		return (string) esc_url_raw( $url, array( 'http', 'https' ) );
	}

	private function sanitize_decimal_string( string $value ): string {
		$value = trim( $value );
		if ( '' === $value ) { return ''; }
		$value = str_replace( ',', '.', $value );
		return preg_match( '/^\d+(\.\d+)?$/D', $value ) ? $value : '';
	}

	/* ------------------------------------------------------------------- REST */

	public function register_meta_rest(): void {
		$auth = static function ( $allowed, $meta_key, $post_id ) { return current_user_can( 'edit_post', (int) $post_id ); };
		$text = array(
			'type'              => 'string',
			'single'            => true,
			'show_in_rest'      => true,
			'auth_callback'     => $auth,
			'sanitize_callback' => 'sanitize_text_field',
		);

		register_post_meta( CRC_CPT::CPT, self::META_CRAFT, array_merge( $text, array( 'sanitize_callback' => array( $this, 'rest_sanitize_craft' ) ) ) );
		register_post_meta( CRC_CPT::CPT, self::META_SUBJECT, $text );
		register_post_meta( CRC_CPT::CPT, self::META_SIZE, $text );
		register_post_meta( CRC_CPT::CPT, self::META_YIELD_LABEL, $text );
		register_post_meta( CRC_CPT::CPT, self::META_BATCH_SIZE, array_merge( $text, array( 'type' => 'integer', 'sanitize_callback' => array( $this, 'rest_sanitize_batch' ) ) ) );

		$list_schema = array( 'schema' => array( 'type' => 'array', 'items' => array( 'type' => 'object' ) ) );
		register_post_meta( CRC_CPT::CPT, self::META_MATERIALS, array(
			'type' => 'array', 'single' => true, 'show_in_rest' => $list_schema, 'auth_callback' => $auth,
			'sanitize_callback' => array( $this, 'rest_sanitize_materials' ),
		) );
		register_post_meta( CRC_CPT::CPT, self::META_STEPS, array(
			'type' => 'array', 'single' => true, 'show_in_rest' => $list_schema, 'auth_callback' => $auth,
			'sanitize_callback' => array( $this, 'rest_sanitize_steps' ),
		) );
	}

	/*
	 * Sanitise callbacks for writes that arrive through the REST API or update_post_meta().
	 * The metabox already cleans its own input, but REST writes skip the metabox entirely.
	 */

	public function rest_sanitize_craft( $value ): string {
		return CRC_Crafts::normalise_type( sanitize_key( (string) $value ) );
	}

	public function rest_sanitize_batch( $value ): int {
		return max( 1, absint( $value ) );
	}

	public function rest_sanitize_materials( $value ): array {
		return $this->sanitize_repeater_array( is_array( $value ) ? $value : array(), 'material' );
	}

	public function rest_sanitize_steps( $value ): array {
		$rows = is_array( $value ) ? $value : array();
		// The callback can't see the post's materials, so accept any id here. The card only
		// shows ids that match a real material row, so a stray id does nothing.
		$ids = array();
		foreach ( $rows as $row ) {
			if ( ! is_array( $row ) ) { continue; }
			$used = $row['materials_used'] ?? array();
			foreach ( is_array( $used ) ? $used : array() as $id ) {
				$id = sanitize_text_field( (string) $id );
				if ( '' !== $id ) { $ids[] = $id; }
			}
		}
		return $this->sanitize_repeater_array( $rows, 'step', $ids );
	}
}
