<?php
// Run: php tests/run.php
require __DIR__ . '/stubs.php';
require dirname( __DIR__ ) . '/includes/class-crc-crafts.php';
require dirname( __DIR__ ) . '/includes/class-crc-safety.php';
require dirname( __DIR__ ) . '/includes/class-crc-meta.php';
require dirname( __DIR__ ) . '/includes/class-crc-listing.php';
require dirname( __DIR__ ) . '/includes/class-crc-stock.php';
require dirname( __DIR__ ) . '/includes/class-crc-schema.php';
require dirname( __DIR__ ) . '/includes/class-crc-token.php';

use CraftRecipeCards\CRC_Crafts;
use CraftRecipeCards\CRC_Safety;
use CraftRecipeCards\CRC_Meta;
use CraftRecipeCards\CRC_Listing;
use CraftRecipeCards\CRC_Stock;
use CraftRecipeCards\CRC_Schema;
use CraftRecipeCards\CRC_Token;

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
check( 'resolve_unit unknown is null', CRC_Crafts::resolve_unit( 'furlongs' ), null );
check( 'is_known_unit alias', CRC_Crafts::is_known_unit( 'Grams' ), true );
check( 'is_known_unit empty means default', CRC_Crafts::is_known_unit( '  ' ), true );
check( 'is_known_unit rejects furlongs', CRC_Crafts::is_known_unit( 'furlongs' ), false );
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

// CRC_Listing::parse_args and meta_query_for
$a = CRC_Listing::parse_args( array() );
check( 'list defaults', array( $a['craft'], $a['valid'], $a['limit'], $a['columns'], $a['orderby'], $a['order'], $a['image'] ), array( '', true, 12, 3, 'date', 'DESC', true ) );
$a = CRC_Listing::parse_args( array( 'craft' => 'RESIN', 'limit' => '500', 'columns' => '9', 'orderby' => 'rand', 'order' => 'asc', 'image' => '0' ) );
check( 'list craft lowercased', $a['craft'], 'resin' );
check( 'list limit capped', $a['limit'], 48 );
check( 'list columns capped', $a['columns'], 4 );
check( 'list orderby whitelisted', $a['orderby'], 'date' );
check( 'list order asc', $a['order'], 'ASC' );
check( 'list image off', $a['image'], false );
$a = CRC_Listing::parse_args( array( 'limit' => '-5', 'columns' => '0', 'order' => 'sideways; DROP TABLE' ) );
check( 'list negative limit uses default', $a['limit'], 12 );
check( 'list columns floor', $a['columns'], 1 );
check( 'list junk order', $a['order'], 'DESC' );
check( 'list unknown craft flagged', CRC_Listing::parse_args( array( 'craft' => 'nonsense' ) )['valid'], false );
check( 'list all means everything', CRC_Listing::parse_args( array( 'craft' => 'all' ) )['craft'], '' );
check( 'list non-array atts', CRC_Listing::parse_args( 'oops' )['limit'], 12 );
check( 'meta query empty for all', CRC_Listing::meta_query_for( '' ), array() );
check( 'meta query single craft', CRC_Listing::meta_query_for( 'resin' ), array( array( 'key' => '_crc_craft_type', 'value' => 'resin' ) ) );
check( 'meta query other matches missing key', CRC_Listing::meta_query_for( 'other' )['relation'], 'OR' );

// CRC_Stock
check( 'stock default ok', CRC_Stock::normalise( '' ), 'ok' );
check( 'stock null ok', CRC_Stock::normalise( null ), 'ok' );
check( 'stock typo stays ok', CRC_Stock::normalise( 'lwo' ), 'ok' );
check( 'stock low', CRC_Stock::normalise( ' LOW ' ), 'low' );
check( 'stock running low', CRC_Stock::normalise( 'Running-Low' ), 'low' );
check( 'stock out of stock', CRC_Stock::normalise( 'out_of_stock' ), 'empty' );
check( 'stock used up', CRC_Stock::normalise( 'used  up' ), 'empty' );
check( 'stock recognised low', CRC_Stock::is_recognised( 'Running-Low' ), true );
check( 'stock recognised blank', CRC_Stock::is_recognised( '' ), true );
check( 'stock recognised ok', CRC_Stock::is_recognised( 'In stock' ), true );
check( 'stock typo not recognised', CRC_Stock::is_recognised( 'lwo' ), false );
check( 'stock needs restock low', CRC_Stock::needs_restock( 'low' ), true );
check( 'stock needs restock ok', CRC_Stock::needs_restock( 'ok' ), false );
check( 'stock label', CRC_Stock::label( 'empty' ), 'Empty' );
check( 'stock mode default', CRC_Stock::normalise_mode( 'banana' ), 'site' );
check( 'stock mode user', CRC_Stock::normalise_mode( 'user' ), 'user' );
check( 'effective site mode uses material', CRC_Stock::effective( 'site', 'low', array( 5 => 'empty' ), 5 ), 'low' );
check( 'effective user mode uses user map', CRC_Stock::effective( 'user', 'low', array( 5 => 'empty' ), 5 ), 'empty' );
check( 'effective user mode unset is ok', CRC_Stock::effective( 'user', 'low', array(), 5 ), 'ok' );
check( 'effective user mode bad map', CRC_Stock::effective( 'user', 'low', 'junk', 5 ), 'ok' );
check( 'user map drops ok and junk ids', CRC_Stock::sanitize_user_map( array( '5' => 'low', '6' => 'ok', 'x' => 'empty', '7' => 'out' ) ), array( 5 => 'low', 7 => 'empty' ) );
check( 'csv guards formulas', CRC_Stock::csv_safe_cell( '=SUM(A1)' ), "'=SUM(A1)" );
check( 'csv leaves normal cells', CRC_Stock::csv_safe_cell( 'Epoxy' ), 'Epoxy' );
$csv = CRC_Stock::build_csv( array(
	array( 'title' => 'Resin, "clear"', 'brand' => 'Pebeo', 'range' => '', 'code' => 'R1', 'hex' => '#aabbcc', 'stock' => 'low' ),
	array( 'title' => '=cmd()', 'stock' => 'empty' ),
) );
$back = CRC_Stock::parse_csv( $csv );
check( 'csv round trip count', count( $back ), 2 );
check( 'csv round trip quotes and commas', $back[0]['title'], 'Resin, "clear"' );
check( 'csv round trip stock', $back[0]['stock'], 'low' );
check( 'csv round trip formula guard undone', $back[1]['title'], '=cmd()' );
$p = CRC_Stock::parse_csv( "\xEF\xBB\xBFTitle,Stock,Mystery\r\nWax,low,x\r\n,low,y\r\nDye,\r\n" );
check( 'csv bom and case-insensitive header', $p[0]['title'], 'Wax' );
check( 'csv unknown column ignored', isset( $p[0]['mystery'] ), false );
check( 'csv rows without title skipped', count( $p ), 2 );
check( 'csv short row ok', $p[1]['stock'], '' );
check( 'csv no title header', CRC_Stock::parse_csv( "name,stock\nWax,low\n" ), null );
check( 'csv empty input', CRC_Stock::parse_csv( '' ), null );
$big = "title\n" . str_repeat( "x\n", 2500 );
check( 'csv row cap', count( CRC_Stock::parse_csv( $big ) ), 1000 );
check( 'csv multiline quoted cell', CRC_Stock::parse_csv( "title,code\n\"a\nb\",c\n" )[0]['title'], "a\nb" );

// Length caps and step image validation
$long = str_repeat( 'a', 900 );
$cap  = $m->sanitize_repeater_array( array( array( 'name' => $long, 'notes' => $long, 'id' => $long ) ), 'material' );
check( 'material name capped', strlen( $cap[0]['name'] ), 500 );
check( 'material notes capped', strlen( $cap[0]['notes'] ), 500 );
check( 'material id capped', strlen( $cap[0]['id'] ), 64 );
$cs = $m->sanitize_repeater_array( array( array( 'title' => $long, 'body' => str_repeat( 'b', 12000 ), 'media_id' => '42' ), array( 'title' => 'Post id', 'media_id' => '7' ), array( 'title' => 'Junk', 'media_id' => 'abc' ) ), 'step' );
check( 'step title capped', strlen( $cs[0]['title'] ), 500 );
check( 'step body capped', strlen( $cs[0]['body'] ), 10000 );
check( 'attachment id kept', $cs[0]['media_id'], '42' );
check( 'non attachment id dropped', $cs[1]['media_id'], '' );
check( 'junk media id dropped', $cs[2]['media_id'], '' );
$mb = $m->sanitize_repeater_array( array( array( 'name' => str_repeat( 'é', 600 ) ) ), 'material' );
check( 'multibyte cap keeps whole characters', mb_strlen( $mb[0]['name'] ), 500 );
check( 'multibyte cap stays valid utf8', mb_check_encoding( $mb[0]['name'], 'UTF-8' ), true );

// CRC_Schema::minutes_from_text
$sc = new CRC_Schema();
check( 'minutes 1h 30m', $sc->minutes_from_text( '1h 30m' ), 90 );
check( 'minutes with words', $sc->minutes_from_text( '2 hours then 15 mins' ), 135 );
check( 'minutes none', $sc->minutes_from_text( 'overnight' ), 0 );
check( 'minutes huge figure does not overflow', $sc->minutes_from_text( '99999999999999999999999 h' ) > 0, true );

// Copy stock across when the mode changes
check( 'seed fills owned non-ok', CRC_Stock::seed_user_map( array(), array( 5, 6, 7 ), array( 5 => 'low', 6 => 'ok', 7 => 'empty', 9 => 'low' ) ), array( 5 => 'low', 7 => 'empty' ) );
check( 'seed keeps what the user already set', CRC_Stock::seed_user_map( array( 5 => 'empty' ), array( 5 ), array( 5 => 'low' ) ), array( 5 => 'empty' ) );
check( 'seed ignores unowned', CRC_Stock::seed_user_map( array(), array(), array( 5 => 'low' ) ), array() );
check( 'site changes: unmarked owned goes to ok', CRC_Stock::site_changes_from_user( array( 5 => 'low' ), array( 5, 6 ) ), array( 5 => 'low', 6 => 'ok' ) );
check( 'site changes: junk map', CRC_Stock::site_changes_from_user( 'x', array() ), array() );

// Submission token
$tk = CRC_Token::create( 1000000 );
check( 'token fresh ok', CRC_Token::verify( $tk, 1000100 ), true );
check( 'token survives a few days of page cache', CRC_Token::verify( $tk, 1000000 + 3 * 86400 ), true );
check( 'token expires', CRC_Token::verify( $tk, 1000000 + 8 * 86400 ), false );
check( 'token from the future rejected', CRC_Token::verify( CRC_Token::create( 2000000 ), 1000000 ), false );
check( 'token tampered time rejected', CRC_Token::verify( '1000001.' . substr( $tk, strpos( $tk, '.' ) + 1 ), 1000100 ), false );
check( 'token junk rejected', CRC_Token::verify( 'abc', 1000100 ), false );
check( 'token empty rejected', CRC_Token::verify( '', 1000100 ), false );
check( 'token non string rejected', CRC_Token::verify( array( 1 ), 1000100 ), false );
check( 'token with newline rejected', CRC_Token::verify( $tk . "\n", 1000100 ), false );

$a = CRC_Listing::parse_args( array( 'paginate' => 'yes' ) );
check( 'list paginate on', $a['paginate'], true );
check( 'list paginate default off', CRC_Listing::parse_args( array() )['paginate'], false );
check( 'list paginate junk off', CRC_Listing::parse_args( array( 'paginate' => 'banana' ) )['paginate'], false );

echo "$count checks, $fails failed\n";
exit( $fails ? 1 : 0 );
