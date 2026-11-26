<?php
namespace CraftRecipeCards;

if ( ! defined( 'ABSPATH' ) ) { exit; }

final class CRC_CPT {
	public const CPT = 'crc_recipe';

	public function register(): void {
		$labels = array(
			'name'          => __( 'Craft Recipes', 'craft-recipe-cards' ),
			'singular_name' => __( 'Craft Recipe', 'craft-recipe-cards' ),
			'add_new_item'  => __( 'Add New Craft Recipe', 'craft-recipe-cards' ),
			'edit_item'     => __( 'Edit Craft Recipe', 'craft-recipe-cards' ),
			'view_item'     => __( 'View Craft Recipe', 'craft-recipe-cards' ),
			'search_items'  => __( 'Search Craft Recipes', 'craft-recipe-cards' ),
			'not_found'     => __( 'No craft recipes found', 'craft-recipe-cards' ),
			'menu_name'     => __( 'Craft Recipes', 'craft-recipe-cards' ),
		);

		register_post_type(
			self::CPT,
			array(
				'labels'       => $labels,
				'public'       => true,
				'show_in_rest' => true,
				'has_archive'  => true,
				'menu_icon'    => 'dashicons-hammer',
				'supports'     => array( 'title', 'editor', 'thumbnail', 'excerpt', 'revisions' ),
				'rewrite'      => array( 'slug' => 'craft-recipes' ),
			)
		);
	}
}
