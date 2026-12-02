<?php
/**
 * Minimal WordPress stubs so the pure-logic classes load outside WordPress.
 * These are approximations, not the real functions. Good for smoke tests, no more.
 */
define( 'ABSPATH', __DIR__ . '/' );

$GLOBALS['crc_test_filters'] = array();

function __( $text, $domain = '' ) { return $text; }
function esc_html__( $text, $domain = '' ) { return $text; }
function apply_filters( $tag, $value ) { return $value; }
function add_action() {}
function add_filter() {}
function sanitize_key( $key ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $key ) ); }
function wp_strip_all_tags( $s ) { return trim( strip_tags( (string) $s ) ); }
function sanitize_text_field( $s ) { return trim( preg_replace( '/[\r\n\t ]+/', ' ', wp_strip_all_tags( $s ) ) ); }
function sanitize_textarea_field( $s ) { return trim( wp_strip_all_tags( $s ) ); }
function absint( $n ) { return abs( (int) $n ); }
function wp_generate_uuid4() { return 'test-uuid'; }
function esc_url_raw( $url, $protocols = null ) {
	$p = parse_url( $url );
	if ( ! $p || empty( $p['scheme'] ) ) { return ''; }
	$allowed = $protocols ?: array( 'http', 'https' );
	return in_array( strtolower( $p['scheme'] ), $allowed, true ) ? $url : '';
}
function get_post_type( $id = null ) { return 42 === (int) $id ? 'attachment' : ( 7 === (int) $id ? 'crc_recipe' : false ); }
function wp_salt( $scheme = 'auth' ) { return 'test-salt-' . $scheme; }
