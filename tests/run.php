<?php
// Run: php tests/run.php
require __DIR__ . '/stubs.php';
require dirname( __DIR__ ) . '/includes/class-crc-crafts.php';
require dirname( __DIR__ ) . '/includes/class-crc-safety.php';
require dirname( __DIR__ ) . '/includes/class-crc-meta.php';

use CraftRecipeCards\CRC_Crafts;
use CraftRecipeCards\CRC_Safety;
use CraftRecipeCards\CRC_Meta;

$fails = 0; $count = 0;
function check( $label, $actual, $expected ) {
	global $fails, $count; $count++;
	if ( $actual !== $expected ) { $fails++; echo "FAIL: $label\n  got:      " . var_export( $actual, true ) . "\n  expected: " . var_export( $expected, true ) . "\n"; }
}

// CRC_Crafts
check( 'type fallback', CRC_Crafts::normalise_type( 'nonsense' ), 'other' );
check( 'type ok', CRC_Crafts::normalise_type( 'RESIN' ), 'resin' );
check( 'type safety flag', CRC_Crafts::type( 'resin' )['safety'], true );
check( 'unit ok', CRC_Crafts::normalise_unit( 'ml' ), 'ml' );
check( 'unit unknown falls to pcs', CRC_Crafts::normalise_unit( 'furlongs' ), 'pcs' );
check( 'unit alias grams', CRC_Crafts::normalise_unit( 'Grams' ), 'g' );
check( 'unit alias millilitres', CRC_Crafts::normalise_unit( 'millilitres' ), 'ml' );
check( 'unit alias tablespoon', CRC_Crafts::normalise_unit( ' Tablespoon ' ), 'tbsp' );
check( 'unit alias fl. oz', CRC_Crafts::normalise_unit( 'fl. oz' ), 'fl_oz' );
check( 'unit alias percent sign', CRC_Crafts::normalise_unit( '%' ), 'percent' );
check( 'unit keys still work', CRC_Crafts::normalise_unit( 'fl_oz' ), 'fl_oz' );
check( 'unit label', CRC_Crafts::unit_label( 'fl_oz' ), 'fl oz' );
check( 'parts do not scale', CRC_Crafts::unit_scales( 'parts' ), false );
check( 'percent does not scale', CRC_Crafts::unit_scales( 'percent' ), false );
check( 'g scales', CRC_Crafts::unit_scales( 'g' ), true );
check( 'unknown unit scales by default', CRC_Crafts::unit_scales( 'zzz' ), true );

// CRC_Safety::sanitize
$s = CRC_Safety::sanitize( null );
check( 'safety null input', CRC_Safety::is_empty( $s ), true );
$s = CRC_Safety::sanitize( array( 'ppe' => array( 'gloves', 'gloves', 'bogus' ), 'ventilation' => 'nope', 'flags' => 'notanarray', 'notes' => '<b>Hi</b>' ) );
check( 'safety dedupes ppe', count( $s['ppe'] ), count( array_unique( $s['ppe'] ) ) );
check( 'safety bad ventilation cleared', $s['ventilation'], '' );
check( 'safety notes stripped', $s['notes'], 'Hi' );
$s = CRC_Safety::sanitize( array( 'notes' => str_repeat( 'a', 5000 ) ) );
check( 'safety notes capped', strlen( $s['notes'] ), 1500 );

// CRC_Meta::sanitize_repeater_array
$m = new CRC_Meta();
$rows = $m->sanitize_repeater_array( array(
	array( 'name' => 'Epoxy', 'url' => 'javascript:alert(1)', 'calc_amount' => '1,5', 'calc_unit' => 'ml', 'hex' => '#ABCDEF' ),
	array( 'name' => 'Bad', 'calc_amount' => '-3', 'hex' => 'red', 'url' => 'https://example.com/x', 'kind' => 'weird' ),
	'not an array',
	array(),
), 'material' );
check( 'materials kept', count( $rows ), 2 );
check( 'js url rejected', $rows[0]['url'], '' );
check( 'decimal comma', $rows[0]['calc_amount'], '1.5' );
check( 'hex lowercased', $rows[0]['hex'], '#abcdef' );
check( 'negative amount rejected', $rows[1]['calc_amount'], '' );
check( 'bad hex rejected', $rows[1]['hex'], '' );
check( 'https url kept', $rows[1]['url'], 'https://example.com/x' );
check( 'kind fallback', $rows[1]['kind'], 'material' );

$steps = $m->sanitize_repeater_array( array(
	array( 'title' => 'Mix', 'materials_used' => array( 'a', 'zzz' ) ),
	array( 'title' => 'Pour', 'materials_used_json' => '["a"]' ),
	array( 'title' => '', 'body' => '' ),
), 'step', array( 'a' ) );
check( 'steps kept', count( $steps ), 2 );
check( 'unknown material ids dropped', $steps[0]['materials_used'], array( 'a' ) );
check( 'json material ids', $steps[1]['materials_used'], array( 'a' ) );

// REST meta sanitisers (writes that skip the metabox)
check( 'rest craft normalised', $m->rest_sanitize_craft( 'RESIN' ), 'resin' );
check( 'rest craft junk', $m->rest_sanitize_craft( '<script>' ), 'other' );
check( 'rest batch floor', $m->rest_sanitize_batch( -4 ), 4 );
check( 'rest batch zero', $m->rest_sanitize_batch( 0 ), 1 );
check( 'rest materials not array', $m->rest_sanitize_materials( 'x' ), array() );
$rm = $m->rest_sanitize_materials( array( array( 'name' => '<b>Wax</b>', 'url' => 'javascript:alert(1)' ) ) );
check( 'rest materials stripped', $rm[0]['name'], 'Wax' );
check( 'rest materials js url', $rm[0]['url'], '' );
$rs = $m->rest_sanitize_steps( array( array( 'title' => 'Melt', 'body' => '<i>hot</i>', 'materials_used' => array( 'a', '<x>' ) ) ) );
check( 'rest steps stripped', $rs[0]['body'], 'hot' );
check( 'rest steps empty id dropped', $rs[0]['materials_used'], array( 'a' ) );
check( 'rest steps not array', $m->rest_sanitize_steps( null ), array() );

echo "$count checks, $fails failed\n";
exit( $fails ? 1 : 0 );
