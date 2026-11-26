<?php
/**
 * Uninstall script. Removes only the data this plugin created.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) { exit; }


// Delete posts we own.
$post_types = array( 'crc_recipe', 'crc_material' );

foreach ( $post_types as $post_type ) {
	$ids = get_posts( array(
		'post_type'      => $post_type,
		'post_status'    => 'any',
		'posts_per_page' => -1,
		'fields'         => 'ids',
	) );

	foreach ( $ids as $post_id ) {
		wp_delete_post( (int) $post_id, true );
	}
}

// Drop our equivalents table.
global $wpdb;
$table = $wpdb->prefix . 'crc_material_equivalents';
$wpdb->query( "DROP TABLE IF EXISTS {$table}" );

// Delete user preferences.
$wpdb->query( "DELETE FROM {$wpdb->usermeta} WHERE meta_key IN ( '_crc_preferred_brand_term', '_crc_owned_materials', '_crc_user_stock' )" );

delete_option( 'crc_db_version' );
delete_option( 'crc_cache_salt' );
// The safety page itself is left alone: it is content the site owner may have edited.
delete_option( 'crc_safety_page_id' );
delete_option( 'crc_safety_notice_off' );
delete_option( 'crc_stock_mode' );
