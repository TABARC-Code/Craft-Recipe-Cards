<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

$craft_type  = \CraftRecipeCards\CRC_Crafts::normalise_type( (string) get_post_meta( $post->ID, \CraftRecipeCards\CRC_Meta::META_CRAFT, true ) );
$craft_cfg   = \CraftRecipeCards\CRC_Crafts::type( $craft_type );
$yield_label = trim( (string) get_post_meta( $post->ID, \CraftRecipeCards\CRC_Meta::META_YIELD_LABEL, true ) );
if ( '' === $yield_label ) { $yield_label = __( 'batches', 'craft-recipe-cards' ); }
$meta_bits  = array_filter( array( (string) $craft_cfg['label'], (string) $subject, (string) $size ) );
$meta_line  = implode( ' | ', $meta_bits );
$batch_size = (int) get_post_meta( $post->ID, \CraftRecipeCards\CRC_Meta::META_BATCH_SIZE, true );
if ( $batch_size <= 0 ) { $batch_size = 1; }
$safety_data = \CraftRecipeCards\CRC_Safety::get_for_post( (int) $post->ID );

$resolve_material = static function( array $material ): array {
	$lib_id = absint( (string) ( $material['library_id'] ?? '' ) );
	if ( $lib_id > 0 && is_user_logged_in() ) {
		$pref = \CraftRecipeCards\CRC_Material_Library::get_preferred_brand_term_id( get_current_user_id() );
		if ( $pref > 0 ) {
			$eq_id = ( new \CraftRecipeCards\CRC_Equivalents() )->resolve_preferred_equivalent( $lib_id, $pref );
			if ( $eq_id > 0 ) { $lib_id = $eq_id; }
		}
		if ( 'publish' === get_post_status( $lib_id ) ) { $material['resolved_id'] = $lib_id; }
		$title = get_the_title( $lib_id );
		if ( $title ) { $material['name'] = $title; }
		$material['brand'] = implode( ', ', (array) wp_get_post_terms( $lib_id, \CraftRecipeCards\CRC_Taxonomies::TAX_BRAND, array( 'fields' => 'names' ) ) );
		$material['range'] = implode( ', ', (array) wp_get_post_terms( $lib_id, \CraftRecipeCards\CRC_Taxonomies::TAX_RANGE, array( 'fields' => 'names' ) ) );
		$hex_meta = (string) get_post_meta( $lib_id, '_crc_material_hex', true );
		if ( $hex_meta ) { $material['hex'] = $hex_meta; }
		$code_meta = (string) get_post_meta( $lib_id, '_crc_material_code', true );
		if ( $code_meta ) { $material['code'] = $code_meta; }
	}
	$material['label'] = trim( implode( ' ', array_filter( array( (string) ( $material['brand'] ?? '' ), (string) ( $material['range'] ?? '' ), (string) ( $material['name'] ?? '' ) ) ) ) );
	return $material;
};

$eq_lookup = new \CraftRecipeCards\CRC_Equivalents();
$owned_ids = is_user_logged_in() ? \CraftRecipeCards\CRC_Collection::get_owned( get_current_user_id() ) : array();
$linked_rows = array();
$materials_by_id = array();
$groups = array();
$use_areas = false;
foreach ( $materials as $p ) {
	if ( is_array( $p ) && ! empty( $p['area'] ) ) { $use_areas = true; break; }
}
$calculator_rows = array();
$has_links = false;
foreach ( $materials as $p ) {
	if ( ! is_array( $p ) ) { continue; }
	$p = $resolve_material( $p );
	if ( ! empty( $p['resolved_id'] ) ) { $linked_rows[ (int) $p['resolved_id'] ] = true; }
	$pid = (string) ( $p['id'] ?? '' );
	if ( '' !== $pid ) { $materials_by_id[ $pid ] = $p; }
	$role = trim( (string) ( $p['role'] ?? '' ) );
	// Group by section when any material has one (base layer, shell...), otherwise by role.
	$is_equipment = 'equipment' === (string) ( $p['kind'] ?? 'material' );
	$group_name   = $is_equipment ? __( 'Equipment', 'craft-recipe-cards' ) : ( $use_areas ? trim( (string) ( $p['area'] ?? '' ) ) : $role );
	$key          = $is_equipment ? '~equipment' : ( '' !== $group_name ? strtolower( $group_name ) : 'materials' );
	if ( ! isset( $groups[ $key ] ) ) {
		$groups[ $key ] = array( 'label' => '' !== $group_name ? $group_name : ( $use_areas ? __( 'Other materials', 'craft-recipe-cards' ) : __( 'Materials', 'craft-recipe-cards' ) ), 'items' => array() );
	}
	$groups[ $key ]['items'][] = $p;
	$calc_amount = isset( $p['calc_amount'] ) ? (float) $p['calc_amount'] : 0.0;
	if ( $calc_amount > 0 ) {
		$calculator_rows[] = array(
			'id' => $pid,
			'label' => '' !== $p['label'] ? $p['label'] : __( 'Unnamed material', 'craft-recipe-cards' ),
			'unit' => \CraftRecipeCards\CRC_Crafts::normalise_unit( (string) ( $p['calc_unit'] ?? 'pcs' ) ),
			'unitLabel' => \CraftRecipeCards\CRC_Crafts::unit_label( (string) ( $p['calc_unit'] ?? 'pcs' ) ),
			'scales' => \CraftRecipeCards\CRC_Crafts::unit_scales( (string) ( $p['calc_unit'] ?? 'pcs' ) ),
			'amount' => $calc_amount,
			'role' => $role,
		);
	}
}

$grouped_steps = array();
foreach ( $steps as $idx => $step ) {
	if ( ! is_array( $step ) ) { continue; }
	$title = trim( (string) ( $step['title'] ?? '' ) );
	$body  = trim( (string) ( $step['body'] ?? '' ) );
	$group = trim( (string) ( $step['group'] ?? '' ) );
	if ( '' === $title && '' === $body && '' === $group ) { continue; }
	$gkey = '' !== $group ? $group : __( 'Steps', 'craft-recipe-cards' );
	if ( ! isset( $grouped_steps[ $gkey ] ) ) { $grouped_steps[ $gkey ] = array(); }
	$grouped_steps[ $gkey ][] = $step;
}
?>
<div class="crc-card" data-crc="card" data-crc-recipe-id="<?php echo esc_attr( (string) $post->ID ); ?>">
	<div class="crc-card__head" id="crc-top-<?php echo esc_attr( (string) $post->ID ); ?>">
		<h2 class="crc-card__title"><?php echo esc_html( get_the_title( $post ) ); ?></h2>

		<?php if ( $meta_line ) : ?>
			<p class="crc-card__meta"><?php echo esc_html( $meta_line ); ?></p>
		<?php endif; ?>

		<div class="crc-card__actions">
			<a class="crc-card__button" href="<?php echo esc_url( add_query_arg( array( 'crc_print' => 1 ), get_permalink( $post ) ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Print', 'craft-recipe-cards' ); ?><span class="crc-sr"> <?php esc_html_e( '(opens in a new tab)', 'craft-recipe-cards' ); ?></span></a>
			<span class="crc-card__hint"><?php echo esc_html( sprintf( __( 'Recipe makes %1$d %2$s', 'craft-recipe-cards' ), $batch_size, $yield_label ) ); ?></span>
		</div>
	</div>

	<div class="crc-toolbar" data-crc-toolbar role="group" aria-label="<?php esc_attr_e( 'Recipe tools', 'craft-recipe-cards' ); ?>">
		<a href="#crc-materials-<?php echo esc_attr( (string) $post->ID ); ?>" class="crc-pill"><?php esc_html_e( 'Jump to materials', 'craft-recipe-cards' ); ?></a>
		<a href="#crc-steps-<?php echo esc_attr( (string) $post->ID ); ?>" class="crc-pill"><?php esc_html_e( 'Jump to steps', 'craft-recipe-cards' ); ?></a>
		<button type="button" class="crc-pill crc-copy-shortcode"><?php esc_html_e( 'Copy shortcode', 'craft-recipe-cards' ); ?></button>
		<button type="button" class="crc-pill crc-copy-materials"><?php esc_html_e( 'Copy materials', 'craft-recipe-cards' ); ?></button>
		<button type="button" class="crc-pill crc-copy-steps"><?php esc_html_e( 'Copy steps', 'craft-recipe-cards' ); ?></button>
		<button type="button" class="crc-pill crc-toggle-steps" aria-expanded="true" aria-controls="crc-step-groups-<?php echo esc_attr( (string) $post->ID ); ?>"><?php esc_html_e( 'Collapse steps', 'craft-recipe-cards' ); ?></button>
		<span class="crc-toolbar__status" role="status" aria-live="polite"></span>
	</div>

	<?php if ( ! empty( $calculator_rows ) ) : ?>
		<section class="crc-card__section crc-calculator" data-crc-calculator='<?php echo esc_attr( wp_json_encode( array(
			'batchSize' => $batch_size,
			'multiplier' => 1,
			'rows' => $calculator_rows,
		) ) ); ?>'>
			<h3><?php esc_html_e( 'Scale this recipe', 'craft-recipe-cards' ); ?></h3>
			<p class="description" id="crc-calc-help-<?php echo esc_attr( (string) $post->ID ); ?>"><?php esc_html_e( 'Estimate only. Amounts scale from the maker’s recorded yield. Ratios in parts or % stay as written. Check any chemical or cure ratios against the manufacturer’s data sheet before you scale up.', 'craft-recipe-cards' ); ?></p>
			<div class="crc-calculator__controls">
				<label>
					<span><?php echo esc_html( sprintf( __( 'Makes (%s)', 'craft-recipe-cards' ), $yield_label ) ); ?></span>
					<input type="number" min="0.01" max="100000" step="any" class="crc-calculator__input" value="<?php echo esc_attr( (string) $batch_size ); ?>" inputmode="decimal" aria-describedby="crc-calc-help-<?php echo esc_attr( (string) $post->ID ); ?>" />
				</label>
				<div class="crc-calculator__assumption"><?php esc_html_e( 'Quantities are estimates. Real life has waste and rounding.', 'craft-recipe-cards' ); ?></div>
			</div>
			<ul class="crc-calculator__list" aria-live="polite"></ul>
		</section>
	<?php endif; ?>

	<?php echo \CraftRecipeCards\CRC_Safety::render_box( $safety_data, $craft_type ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside render_box(). ?>

	<?php if ( ! empty( $groups ) ) : ?>
		<section class="crc-card__section" id="crc-materials-<?php echo esc_attr( (string) $post->ID ); ?>">
			<h3><?php esc_html_e( 'Materials and equipment', 'craft-recipe-cards' ); ?></h3>
			<?php foreach ( $groups as $g ) : ?>
				<div class="crc-material-group">
					<h4 class="crc-material-group__title"><?php echo esc_html( $g['label'] ); ?></h4>
					<ul class="crc-material-list">
						<?php foreach ( $g['items'] as $material ) : ?>
							<?php
							$label = (string) ( $material['label'] ?? '' );
							$code  = trim( (string) ( $material['code'] ?? '' ) );
							$hex   = trim( (string) ( $material['hex'] ?? '' ) );
							if ( ! preg_match( '/^#[0-9a-fA-F]{6}$/D', $hex ) ) { $hex = ''; } // Belt and braces: only ever a plain hex colour goes into the style attribute.
							$mix   = trim( (string) ( $material['mix'] ?? '' ) );
							$notes = trim( (string) ( $material['notes'] ?? '' ) );
							$spec  = trim( (string) ( $material['spec'] ?? '' ) );
							$buy   = trim( (string) ( $material['url'] ?? '' ) );
							$amt   = isset( $material['calc_amount'] ) ? (float) $material['calc_amount'] : 0.0;
							$amt_text = $amt > 0 ? trim( rtrim( rtrim( number_format( $amt, 2, '.', '' ), '0' ), '.' ) . ' ' . \CraftRecipeCards\CRC_Crafts::unit_label( (string) ( $material['calc_unit'] ?? 'pcs' ) ) ) : '';
							?>
							<li class="crc-material">
								<?php if ( $hex ) : ?>
									<span class="crc-swatch" style="background: <?php echo esc_attr( $hex ); ?>" aria-hidden="true"></span><span class="crc-sr"><?php echo esc_html( sprintf( __( 'Colour %s', 'craft-recipe-cards' ), $hex ) ); ?></span>
								<?php else : ?>
									<span class="crc-swatch crc-swatch--empty" aria-hidden="true"></span>
								<?php endif; ?>
								<div class="crc-material__main">
									<div class="crc-material__name"><?php echo esc_html( '' !== $label ? $label : __( 'Unnamed material', 'craft-recipe-cards' ) ); ?><?php if ( $code ) : ?><span class="crc-material__code"><?php echo esc_html( $code ); ?></span><?php endif; ?></div>
									<?php if ( $amt_text || $spec ) : ?><div class="crc-material__amount"><?php echo esc_html( trim( $amt_text . ( $amt_text && $spec ? ' | ' : '' ) . $spec ) ); ?></div><?php endif; ?>
									<?php if ( '' !== $buy ) : ?><a class="crc-material__buy" href="<?php echo esc_url( $buy, array( 'http', 'https' ) ); ?>" target="_blank" rel="sponsored nofollow noopener"><?php esc_html_e( 'Where to buy', 'craft-recipe-cards' ); ?><span class="crc-sr"> <?php echo esc_html( sprintf( /* translators: %s: material name */ __( '%s (opens in a new tab)', 'craft-recipe-cards' ), '' !== $label ? $label : __( 'Unnamed material', 'craft-recipe-cards' ) ) ); ?></span></a><?php $has_links = true; ?><?php endif; ?>
									<?php
									$covered_by = '';
									$res_id     = (int) ( $material['resolved_id'] ?? 0 );
									if ( $res_id > 0 && ! in_array( $res_id, $owned_ids, true ) ) {
										$owned_equivalents = array_values( array_intersect( $eq_lookup->equivalent_ids( $res_id ), $owned_ids ) );
										if ( ! empty( $owned_equivalents ) ) { $covered_by = get_the_title( $owned_equivalents[0] ); }
									}
									?>
									<?php if ( ! empty( $material['resolved_id'] ) ) : ?>
										<?php
										// Stock status for this viewer, so owned-but-running-low shows up on the card's shopping list too.
										$stock_now = '';
										if ( is_user_logged_in() ) {
											$stock_now = \CraftRecipeCards\CRC_Stock::effective(
												\CraftRecipeCards\CRC_Stock::normalise_mode( get_option( \CraftRecipeCards\CRC_Stock::OPTION_MODE, \CraftRecipeCards\CRC_Stock::MODE_SITE ) ),
												get_post_meta( (int) $material['resolved_id'], \CraftRecipeCards\CRC_Stock::META, true ),
												get_user_meta( get_current_user_id(), \CraftRecipeCards\CRC_Stock::USER_META, true ),
												(int) $material['resolved_id']
											);
										}
										?>
										<label class="crc-owned"><input type="checkbox" class="crc-owned__toggle" data-material-id="<?php echo esc_attr( (string) $material['resolved_id'] ); ?>" data-label="<?php echo esc_attr( '' !== $label ? $label : __( 'Unnamed material', 'craft-recipe-cards' ) ); ?>" data-covered="<?php echo esc_attr( $covered_by ); ?>" data-stock="<?php echo esc_attr( $stock_now ); ?>" <?php checked( in_array( (int) $material['resolved_id'], $owned_ids, true ) ); ?> /> <?php esc_html_e( 'I own this', 'craft-recipe-cards' ); ?><span class="crc-sr">: <?php echo esc_html( '' !== $label ? $label : __( 'Unnamed material', 'craft-recipe-cards' ) ); ?></span></label>
										<?php if ( '' !== $covered_by ) : ?><span class="crc-note"><?php echo esc_html( sprintf( __( 'You own an equivalent: %s', 'craft-recipe-cards' ), $covered_by ) ); ?></span><?php endif; ?>
									<?php endif; ?>
									<?php $role_pill = $use_areas ? trim( (string) ( $material['role'] ?? '' ) ) : ''; ?>
									<?php if ( $mix || $notes || $role_pill ) : ?>
										<div class="crc-material__meta"><?php if ( $role_pill ) : ?><span class="crc-pill"><?php echo esc_html( $role_pill ); ?></span><?php endif; ?><?php if ( $mix ) : ?><span class="crc-pill"><?php echo esc_html( $mix ); ?></span><?php endif; ?><?php if ( $notes ) : ?><span class="crc-note"><?php echo esc_html( $notes ); ?></span><?php endif; ?></div>
									<?php endif; ?>
								</div>
							</li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endforeach; ?>
			<?php if ( $has_links ) : ?>
				<p class="crc-disclosure"><?php echo esc_html( (string) apply_filters( 'crc_affiliate_disclosure', __( 'Some links may be affiliate links. If you buy through them the maker may earn a small commission, at no extra cost to you.', 'craft-recipe-cards' ) ) ); ?></p>
			<?php endif; ?>
		</section>
	<?php endif; ?>

	<?php if ( ! empty( $linked_rows ) ) : ?>
		<section class="crc-card__section crc-shopping" data-crc-shopping>
			<h3><?php esc_html_e( 'Shopping list', 'craft-recipe-cards' ); ?></h3>
			<p class="crc-shopping__summary" aria-live="polite"></p>
			<ul class="crc-shopping__list"></ul>
			<button type="button" class="crc-pill crc-copy-shopping"><?php esc_html_e( 'Copy shopping list', 'craft-recipe-cards' ); ?></button>
		</section>
	<?php endif; ?>

	<?php if ( ! empty( $grouped_steps ) ) : ?>
		<section class="crc-card__section" id="crc-steps-<?php echo esc_attr( (string) $post->ID ); ?>">
			<h3><?php esc_html_e( 'Steps', 'craft-recipe-cards' ); ?></h3>
			<div class="crc-step-groups" id="crc-step-groups-<?php echo esc_attr( (string) $post->ID ); ?>" data-crc-step-groups>
				<?php $visible_index = 1; ?>
				<?php foreach ( $grouped_steps as $group_label => $items ) : ?>
					<div class="crc-step-group">
						<h4 class="crc-step-group__title"><?php echo esc_html( $group_label ); ?></h4>
						<ol class="crc-step-list">
							<?php foreach ( $items as $step ) : ?>
								<?php
								$title = trim( (string) ( $step['title'] ?? '' ) );
								$body  = trim( (string) ( $step['body'] ?? '' ) );
								$tech  = trim( (string) ( $step['techniques'] ?? '' ) );
								$time  = trim( (string) ( $step['time'] ?? '' ) );
								$tools = trim( (string) ( $step['tools'] ?? '' ) );
								$wait  = trim( (string) ( $step['wait'] ?? '' ) );
								$temp  = trim( (string) ( $step['temp'] ?? '' ) );
								$legacy_materials = trim( (string) ( $step['materials'] ?? '' ) );
								$media_id = absint( (string) ( $step['media_id'] ?? '' ) );
								$img = $media_id ? wp_get_attachment_image( $media_id, 'medium_large', false, array( 'class' => 'crc-step__img' ) ) : '';
								$linked_materials = array();
								foreach ( (array) ( $step['materials_used'] ?? array() ) as $pid ) {
									if ( isset( $materials_by_id[ $pid ] ) ) {
										$linked_materials[] = (string) ( $materials_by_id[ $pid ]['label'] ?? '' );
									}
								}
								?>
								<li class="crc-step" id="crc-step-<?php echo esc_attr( (string) $post->ID . '-' . (string) $visible_index ); ?>">
									<h5 class="crc-step__title"><?php echo esc_html( '' !== $title ? $title : sprintf( __( 'Step %d', 'craft-recipe-cards' ), $visible_index ) ); ?></h5>
									<?php if ( $img ) : ?><div class="crc-step__media"><?php echo $img; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div><?php endif; ?>
									<?php if ( $body ) : ?><div class="crc-step__body"><?php echo nl2br( esc_html( $body ) ); ?></div><?php endif; ?>
									<?php if ( ! empty( $linked_materials ) || $legacy_materials || $tech || $time || $tools || $wait || $temp ) : ?>
										<div class="crc-step__meta">
											<?php foreach ( $linked_materials as $material_label ) : ?><span class="crc-pill"><?php echo esc_html( $material_label ); ?></span><?php endforeach; ?>
											<?php if ( $legacy_materials ) : ?><span class="crc-pill"><?php echo esc_html( $legacy_materials ); ?></span><?php endif; ?>
											<?php if ( $tech ) : ?><span class="crc-pill"><?php echo esc_html( $tech ); ?></span><?php endif; ?>
											<?php if ( $time ) : ?><span class="crc-pill"><?php echo esc_html( sprintf( __( 'Time: %s', 'craft-recipe-cards' ), $time ) ); ?></span><?php endif; ?>
											<?php if ( $wait ) : ?><span class="crc-pill"><?php echo esc_html( sprintf( __( 'Wait: %s', 'craft-recipe-cards' ), $wait ) ); ?></span><?php endif; ?>
											<?php if ( $temp ) : ?><span class="crc-pill"><?php echo esc_html( sprintf( __( 'Temp: %s', 'craft-recipe-cards' ), $temp ) ); ?></span><?php endif; ?>
											<?php if ( $tools ) : ?><span class="crc-pill"><?php echo esc_html( sprintf( __( 'Tools: %s', 'craft-recipe-cards' ), $tools ) ); ?></span><?php endif; ?>
										</div>
									<?php endif; ?>
								</li>
								<?php $visible_index++; ?>
							<?php endforeach; ?>
						</ol>
					</div>
				<?php endforeach; ?>
			</div>
			<p class="crc-backtotop"><a href="#crc-top-<?php echo esc_attr( (string) $post->ID ); ?>"><?php esc_html_e( 'Back to top', 'craft-recipe-cards' ); ?></a></p>
		</section>
	<?php endif; ?>

	<script type="application/ld+json"><?php echo wp_json_encode( $schema, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?></script>
	<script>
	(function(){
		var card = document.currentScript.closest('.crc-card');
		if (!card) return;
		var status = card.querySelector('.crc-toolbar__status');
		var recipeId = card.getAttribute('data-crc-recipe-id') || '0';
		var toggleButton = card.querySelector('.crc-toggle-steps');
		var stepGroups = card.querySelector('[data-crc-step-groups]');
		var storageKey = 'crc-step-collapse-' + recipeId;
		var i18n = <?php echo wp_json_encode( array(
			'collapse'        => __( 'Collapse steps', 'craft-recipe-cards' ),
			'expand'          => __( 'Expand steps', 'craft-recipe-cards' ),
			'copiedShortcode' => __( 'Copied shortcode.', 'craft-recipe-cards' ),
			'copiedMaterials'    => __( 'Copied materials.', 'craft-recipe-cards' ),
			'copiedSteps'     => __( 'Copied steps.', 'craft-recipe-cards' ),
			'copyFailed'      => __( 'Copy failed.', 'craft-recipe-cards' ),
			'rangeError'      => __( 'Enter a number between 0.01 and 100,000.', 'craft-recipe-cards' ),
			'ownedSummary'    => __( '%1$d of %2$d linked materials owned.', 'craft-recipe-cards' ),
			'allOwned'        => __( 'You own every linked material.', 'craft-recipe-cards' ),
			'copiedShopping'  => __( 'Copied shopping list.', 'craft-recipe-cards' ),
			'saveFailed'      => __( 'Could not save that change.', 'craft-recipe-cards' ),
			'haveEquivalent'  => __( 'you own an equivalent: %s', 'craft-recipe-cards' ),
			'stockLow'        => __( 'running low', 'craft-recipe-cards' ),
			'stockEmpty'      => __( 'empty', 'craft-recipe-cards' ),
		), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?>;
		function setStatus(msg){ if(status){ status.textContent = msg; setTimeout(function(){ if(status.textContent===msg){ status.textContent=''; } }, 1800); } }
		function copyText(text){
			if (navigator.clipboard && navigator.clipboard.writeText) { return navigator.clipboard.writeText(text); }
			return new Promise(function(resolve, reject){
				var el = document.createElement('textarea'); el.value = text; document.body.appendChild(el); el.select();
				try { document.execCommand('copy') ? resolve() : reject(); } catch(e){ reject(e); }
				document.body.removeChild(el);
			});
		}
		function storeGet(key){ try { return window.localStorage.getItem(key); } catch(e){ return null; } }
		function storeSet(key, value){ try { window.localStorage.setItem(key, value); } catch(e){} }
		function updateCollapse(collapsed){
			if (!stepGroups || !toggleButton) return;
			stepGroups.style.display = collapsed ? 'none' : '';
			var back = card.querySelector('.crc-backtotop'); if (back) back.style.display = collapsed ? 'none' : '';
			toggleButton.textContent = collapsed ? i18n.expand : i18n.collapse;
			toggleButton.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
			storeSet(storageKey, collapsed ? '1' : '0');
		}
		var collapsed = storeGet(storageKey) === '1';
		updateCollapse(collapsed);
		if (toggleButton) toggleButton.addEventListener('click', function(){ collapsed = !collapsed; updateCollapse(collapsed); });
		var shortBtn = card.querySelector('.crc-copy-shortcode');
		if (shortBtn) shortBtn.addEventListener('click', function(){ copyText('[craft_recipe id="' + recipeId + '"]').then(function(){setStatus(i18n.copiedShortcode);}).catch(function(){setStatus(i18n.copyFailed);}); });
		var materialsText = <?php echo wp_json_encode( implode( "\n", array_map( static function( $row ) {
			$line = '';
			$prefix = implode( ' / ', array_filter( array( (string) ( $row['area'] ?? '' ), (string) ( $row['role'] ?? '' ) ) ) );
			if ( '' !== $prefix ) { $line .= $prefix . ': '; }
			$line .= $row['label'] ?? '';
			if ( ! empty( $row['mix'] ) ) { $line .= ' (' . $row['mix'] . ')'; }
			return trim( $line );
		}, array_values( $materials_by_id ) ) ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?>;
		var stepsText = <?php
		$copy_steps = array();
		$i = 1;
		foreach ( $grouped_steps as $group_label => $items ) {
			$copy_steps[] = $group_label;
			foreach ( $items as $step ) {
				$copy_steps[] = $i . '. ' . trim( (string) ( $step['title'] ?? sprintf( 'Step %d', $i ) ) );
				$copy_steps[] = trim( (string) ( $step['body'] ?? '' ) );
				$copy_steps[] = '';
				$i++;
			}
		}
		echo wp_json_encode( implode( "\n", $copy_steps ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT );
		?>;
		var materialsBtn = card.querySelector('.crc-copy-materials');
		if (materialsBtn) materialsBtn.addEventListener('click', function(){ copyText(materialsText).then(function(){setStatus(i18n.copiedMaterials);}).catch(function(){setStatus(i18n.copyFailed);}); });
		var stepsBtn = card.querySelector('.crc-copy-steps');
		if (stepsBtn) stepsBtn.addEventListener('click', function(){ copyText(stepsText).then(function(){setStatus(i18n.copiedSteps);}).catch(function(){setStatus(i18n.copyFailed);}); });
		var ownedCfg = <?php echo ! empty( $linked_rows ) ? wp_json_encode( array( 'url' => esc_url_raw( rest_url( 'crc/v1/owned' ) ), 'nonce' => wp_create_nonce( 'wp_rest' ) ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) : 'null'; ?>;
		var shopping = card.querySelector('[data-crc-shopping]');
		var toggles = card.querySelectorAll('.crc-owned__toggle');
		function ownedState(){
			var seen = {}, need = [], total = 0, have = 0;
			toggles.forEach(function(t){
				var id = t.getAttribute('data-material-id');
				if (seen[id]) return;
				seen[id] = 1; total++;
				if (t.checked) {
					have++;
					var st = t.getAttribute('data-stock');
					if (st === 'low' || st === 'empty') { need.push((t.getAttribute('data-label') || ('#' + id)) + ' (' + (st === 'low' ? i18n.stockLow : i18n.stockEmpty) + ')'); }
				} else {
					var covered = t.getAttribute('data-covered');
					need.push((t.getAttribute('data-label') || ('#' + id)) + (covered ? ' (' + i18n.haveEquivalent.replace('%s', covered) + ')' : ''));
				}
			});
			return { total: total, have: have, need: need };
		}
		function renderShopping(){
			if (!shopping) return;
			var state = ownedState();
			var list = shopping.querySelector('.crc-shopping__list');
			var summary = shopping.querySelector('.crc-shopping__summary');
			list.innerHTML = '';
			state.need.forEach(function(label){ var li = document.createElement('li'); li.textContent = label; list.appendChild(li); });
			summary.textContent = state.need.length ? i18n.ownedSummary.replace('%1$d', state.have).replace('%2$d', state.total) : i18n.allOwned;
		}
		if (ownedCfg && toggles.length) {
			toggles.forEach(function(t){
				t.addEventListener('change', function(){
					var id = t.getAttribute('data-material-id'), want = t.checked;
					toggles.forEach(function(o){ if (o.getAttribute('data-material-id') === id) { o.checked = want; } });
					renderShopping();
					fetch(ownedCfg.url, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': ownedCfg.nonce }, body: JSON.stringify({ material_id: parseInt(id, 10), owned: want }) })
						.then(function(r){ if (!r.ok) { throw new Error('save failed'); } })
						.catch(function(){
							toggles.forEach(function(o){ if (o.getAttribute('data-material-id') === id) { o.checked = !want; } });
							renderShopping(); setStatus(i18n.saveFailed);
						});
				});
			});
			var shopBtn = card.querySelector('.crc-copy-shopping');
			if (shopBtn) shopBtn.addEventListener('click', function(){ copyText(ownedState().need.join('\n')).then(function(){ setStatus(i18n.copiedShopping); }).catch(function(){ setStatus(i18n.copyFailed); }); });
			renderShopping();
		}
		var calculators = card.querySelectorAll('[data-crc-calculator]');
		calculators.forEach(function(calcEl){
			var config = {};
			try { config = JSON.parse(calcEl.getAttribute('data-crc-calculator') || '{}'); } catch(e) { config = {}; }
			var input = calcEl.querySelector('.crc-calculator__input');
			var list = calcEl.querySelector('.crc-calculator__list');
			function tidy(n){ return Math.round(n * 100) / 100; }
			function render(){
				var qty = Number(String(input.value).replace(',', '.')); if (String(input.value).trim() === '' || !isFinite(qty) || qty < 0.01 || qty > 100000) { if (input.setAttribute) { input.setAttribute('aria-invalid', 'true'); } list.textContent = i18n.rangeError; return; }
					if (input.removeAttribute) { input.removeAttribute('aria-invalid'); }
				var ratio = qty / (config.batchSize || 1);
				list.innerHTML = '';
				(config.rows || []).forEach(function(row){
					var base = parseFloat(row.amount || 0);
					if (!base || base <= 0) return;
					var raw = row.scales === false ? base : base * ratio;
					var li = document.createElement('li');
					li.textContent = (row.role ? row.role + ': ' : '') + row.label + ': ' + tidy(raw) + ' ' + (row.unitLabel || row.unit || '');
					list.appendChild(li);
				});
			}
			if (input) { input.addEventListener('input', render); render(); }
		});
	})();
	</script>
</div>
