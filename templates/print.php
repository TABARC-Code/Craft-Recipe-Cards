<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

$craft_type  = \CraftRecipeCards\CRC_Crafts::normalise_type( (string) get_post_meta( $post->ID, \CraftRecipeCards\CRC_Meta::META_CRAFT, true ) );
$craft_cfg   = \CraftRecipeCards\CRC_Crafts::type( $craft_type );
$yield_label = trim( (string) get_post_meta( $post->ID, \CraftRecipeCards\CRC_Meta::META_YIELD_LABEL, true ) );
$meta_line   = implode( ' | ', array_filter( array( (string) $craft_cfg['label'], (string) $subject, (string) $size ) ) );
$batch_size  = (int) get_post_meta( $post->ID, \CraftRecipeCards\CRC_Meta::META_BATCH_SIZE, true );
if ( $batch_size <= 0 ) { $batch_size = 1; }
$safety_data = \CraftRecipeCards\CRC_Safety::get_for_post( (int) $post->ID );

$resolved = array();
foreach ( $materials as $p ) {
	if ( ! is_array( $p ) ) { continue; }
	$lib_id = absint( (string) ( $p['library_id'] ?? '' ) );
	if ( $lib_id > 0 && is_user_logged_in() ) {
		$pref = \CraftRecipeCards\CRC_Material_Library::get_preferred_brand_term_id( get_current_user_id() );
		if ( $pref > 0 ) {
			$eq_id = ( new \CraftRecipeCards\CRC_Equivalents() )->resolve_preferred_equivalent( $lib_id, $pref );
			if ( $eq_id > 0 ) { $lib_id = $eq_id; }
		}
		$title = get_the_title( $lib_id );
		if ( $title ) { $p['name'] = $title; }
		$p['brand'] = implode( ', ', (array) wp_get_post_terms( $lib_id, \CraftRecipeCards\CRC_Taxonomies::TAX_BRAND, array( 'fields' => 'names' ) ) );
		$p['range'] = implode( ', ', (array) wp_get_post_terms( $lib_id, \CraftRecipeCards\CRC_Taxonomies::TAX_RANGE, array( 'fields' => 'names' ) ) );
	}
	$pid = (string) ( $p['id'] ?? '' );
	if ( $pid ) { $resolved[ $pid ] = $p; }
}
?>
<!doctype html>
<html>
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="robots" content="noindex,follow">
	<title><?php echo esc_html( get_the_title( $post ) ); ?><?php echo $meta_line ? ' - ' . esc_html( $meta_line ) : ''; ?></title>
	<style>
		body { font-family: system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif; margin: 24px; color: #111; }
		h1, h2, h3 { margin: 0 0 8px; }
		.meta { color: #555; margin-bottom: 16px; }
		hr { border: 0; border-top: 1px solid #ddd; margin: 18px 0; }
		.materials ul, .steps ol { padding-left: 18px; }
		.small { color: #666; font-size: 12px; }
		img { max-width: 100%; height: auto; }
		@media print { .no-print { display: none; } }
	</style>
</head>
<body>
	<p class="no-print"><button type="button" id="crc-print-now"><?php esc_html_e( 'Print this page', 'craft-recipe-cards' ); ?></button></p>
	<h1><?php echo esc_html( get_the_title( $post ) ); ?></h1>
	<?php if ( $meta_line ) : ?><div class="meta"><?php echo esc_html( $meta_line ); ?></div><?php endif; ?>
	<div class="small"><?php echo esc_html( sprintf( __( 'Makes %1$d %2$s', 'craft-recipe-cards' ), $batch_size, '' !== $yield_label ? $yield_label : __( 'batches', 'craft-recipe-cards' ) ) ); ?></div>
	<div class="small"><?php esc_html_e( 'Printed from', 'craft-recipe-cards' ); ?> <?php echo esc_html( get_bloginfo( 'name' ) ); ?> · <?php echo esc_html( get_permalink( $post ) ); ?></div>
	<hr>

	<?php echo \CraftRecipeCards\CRC_Safety::render_box( $safety_data, $craft_type ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside render_box(). ?>

	<?php if ( ! empty( $materials ) ) : ?>
	<section class="materials">
		<h2><?php esc_html_e( 'Materials and equipment', 'craft-recipe-cards' ); ?></h2>
		<ul>
			<?php foreach ( $materials as $p ) : ?>
				<?php
				if ( ! is_array( $p ) ) { continue; }
				$role = trim( (string) ( $p['role'] ?? '' ) );
				$label = trim( implode( ' ', array_filter( array( (string) ( $p['brand'] ?? '' ), (string) ( $p['range'] ?? '' ), (string) ( $p['name'] ?? '' ) ) ) ) );
				$prefix = implode( ' / ', array_filter( array( trim( (string) ( $p['area'] ?? '' ) ), $role ) ) );
				$line = $prefix ? $prefix . ': ' . $label : $label;
				if ( ! empty( $p['mix'] ) ) { $line .= ' (' . (string) $p['mix'] . ')'; }
				if ( ! empty( $p['calc_amount'] ) ) { $line .= ' | ' . (string) $p['calc_amount'] . ' ' . \CraftRecipeCards\CRC_Crafts::unit_label( (string) ( $p['calc_unit'] ?? 'pcs' ) ); }
				if ( ! empty( $p['spec'] ) ) { $line .= ' | ' . (string) $p['spec']; }
				if ( 'equipment' === (string) ( $p['kind'] ?? '' ) ) { $line .= ' [' . __( 'equipment', 'craft-recipe-cards' ) . ']'; }
				?>
				<li><?php echo esc_html( $line ); ?></li>
			<?php endforeach; ?>
		</ul>
	</section>
	<hr>
	<?php endif; ?>

	<?php if ( ! empty( $steps ) ) : ?>
	<section class="steps">
		<h2><?php esc_html_e( 'Steps', 'craft-recipe-cards' ); ?></h2>
		<ol>
			<?php foreach ( $steps as $idx => $s ) : ?>
				<?php
				if ( ! is_array( $s ) ) { continue; }
				$title = trim( (string) ( $s['title'] ?? '' ) );
				$body  = trim( (string) ( $s['body'] ?? '' ) );
				if ( '' === $title && '' === $body ) { continue; }
				$media_id = absint( (string) ( $s['media_id'] ?? '' ) );
				$img = $media_id ? wp_get_attachment_image( $media_id, 'large', false ) : '';
				$linked = array();
				foreach ( (array) ( $s['materials_used'] ?? array() ) as $pid ) {
					if ( isset( $resolved[ $pid ] ) ) {
						$linked[] = trim( implode( ' ', array_filter( array( (string) ( $resolved[ $pid ]['brand'] ?? '' ), (string) ( $resolved[ $pid ]['name'] ?? '' ) ) ) ) );
					}
				}
				?>
				<li>
					<strong><?php echo esc_html( $title !== '' ? $title : sprintf( __( 'Step %d', 'craft-recipe-cards' ), (int) $idx + 1 ) ); ?></strong><br>
					<?php if ( ! empty( $s['group'] ) ) : ?><em><?php echo esc_html( (string) $s['group'] ); ?></em><br><?php endif; ?>
					<?php if ( $img ) : ?><div style="margin:8px 0;"><?php echo $img; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div><?php endif; ?>
					<?php echo nl2br( esc_html( $body ) ); ?>
					<?php $bits = array_filter( array( ! empty( $s['time'] ) ? sprintf( __( 'Time: %s', 'craft-recipe-cards' ), (string) $s['time'] ) : '', ! empty( $s['wait'] ) ? sprintf( __( 'Wait: %s', 'craft-recipe-cards' ), (string) $s['wait'] ) : '', ! empty( $s['temp'] ) ? sprintf( __( 'Temp: %s', 'craft-recipe-cards' ), (string) $s['temp'] ) : '', ! empty( $s['tools'] ) ? sprintf( __( 'Tools: %s', 'craft-recipe-cards' ), (string) $s['tools'] ) : '' ) ); ?>
					<?php if ( $bits ) : ?><div><small><?php echo esc_html( implode( ' | ', $bits ) ); ?></small></div><?php endif; ?>
					<?php if ( ! empty( $linked ) ) : ?><div><small><?php echo esc_html( implode( ', ', $linked ) ); ?></small></div><?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ol>
	</section>
	<?php endif; ?>

	<script type="application/ld+json"><?php echo wp_json_encode( $schema, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?></script>
	<script>document.getElementById('crc-print-now').addEventListener('click', function(){ window.print(); });</script>
</body>
</html>
