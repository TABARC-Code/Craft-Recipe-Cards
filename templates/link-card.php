<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Link card shown in blog posts. Variables from CRC_Renderer::link_card_shortcode():
 * $post, $subject, $size, $craft_label, $yield_text, $swatches, $material_count, $step_count, $minutes, $excerpt, $image_html, $button_text, $locked.
 */
$meta_line = trim( $subject . ( $subject && $size ? ' | ' : '' ) . $size );
$facts     = array();
if ( ! $locked ) {
	if ( $material_count > 0 ) { $facts[] = sprintf( _n( '%d material', '%d materials', $material_count, 'craft-recipe-cards' ), $material_count ); }
	if ( $step_count > 0 ) { $facts[] = sprintf( _n( '%d step', '%d steps', $step_count, 'craft-recipe-cards' ), $step_count ); }
	if ( '' !== $yield_text ) { $facts[] = $yield_text; }
	if ( $minutes > 0 ) {
		// Includes wait and cure time, so "about" is doing honest work here.
		$facts[] = sprintf( __( 'about %s', 'craft-recipe-cards' ), trim( ( intdiv( $minutes, 60 ) ? intdiv( $minutes, 60 ) . 'h ' : '' ) . ( $minutes % 60 ? ( $minutes % 60 ) . 'm' : '' ) ) );
	}
}
?>
<article class="crc-link-card<?php echo $image_html ? ' crc-link-card--has-image' : ''; ?>">
	<?php if ( $image_html ) : ?>
		<div class="crc-link-card__media"><?php echo $image_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
	<?php endif; ?>
	<div class="crc-link-card__body">
		<p class="crc-link-card__eyebrow"><?php echo esc_html( '' !== $craft_label ? $craft_label : __( 'Craft recipe', 'craft-recipe-cards' ) ); ?></p>
		<h3 class="crc-link-card__title"><a href="<?php echo esc_url( get_permalink( $post ) ); ?>"><?php echo esc_html( get_the_title( $post ) ); ?></a></h3>
		<?php if ( $meta_line ) : ?><p class="crc-link-card__meta"><?php echo esc_html( $meta_line ); ?></p><?php endif; ?>
		<?php if ( ! empty( $swatches ) ) : ?>
			<div class="crc-link-card__swatches" aria-hidden="true">
				<?php foreach ( $swatches as $hex ) : ?><span class="crc-link-card__swatch" style="background: <?php echo esc_attr( $hex ); ?>"></span><?php endforeach; ?>
			</div>
		<?php endif; ?>
		<?php if ( ! empty( $facts ) ) : ?><p class="crc-link-card__facts"><?php echo esc_html( implode( ' · ', $facts ) ); ?></p><?php endif; ?>
		<?php if ( $excerpt ) : ?><p class="crc-link-card__excerpt"><?php echo esc_html( $excerpt ); ?></p><?php endif; ?>
		<span class="crc-link-card__cta" aria-hidden="true"><?php echo esc_html( $button_text ); ?> &rarr;</span>
	</div>
</article>
