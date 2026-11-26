<?php
namespace CraftRecipeCards;

if ( ! defined( 'ABSPATH' ) ) { exit; }

final class CRC_Taxonomies {
	public const TAX_BRAND     = 'crc_brand';
	public const TAX_RANGE     = 'crc_range';
	public const TAX_STYLE     = 'crc_style';
	public const TAX_TECHNIQUE = 'crc_technique';
	public const TAX_CRAFT     = 'crc_craft';

	public function register(): void {
		$this->register_tax( self::TAX_BRAND, __( 'Brand', 'craft-recipe-cards' ), __( 'Brands', 'craft-recipe-cards' ) );
		$this->register_tax( self::TAX_RANGE, __( 'Range', 'craft-recipe-cards' ), __( 'Ranges', 'craft-recipe-cards' ) );
		$this->register_tax( self::TAX_STYLE, __( 'Style', 'craft-recipe-cards' ), __( 'Styles', 'craft-recipe-cards' ) );
		$this->register_tax( self::TAX_TECHNIQUE, __( 'Technique', 'craft-recipe-cards' ), __( 'Techniques', 'craft-recipe-cards' ) );
		$this->register_tax( self::TAX_CRAFT, __( 'Craft', 'craft-recipe-cards' ), __( 'Crafts', 'craft-recipe-cards' ), array( CRC_CPT::CPT ) );
	}

	private function register_tax( string $taxonomy, string $singular, string $plural, array $post_types = array() ): void {
		$labels = array(
			'name'          => $plural,
			'singular_name' => $singular,
			'search_items'  => sprintf( __( 'Search %s', 'craft-recipe-cards' ), $plural ),
			'all_items'     => sprintf( __( 'All %s', 'craft-recipe-cards' ), $plural ),
			'edit_item'     => sprintf( __( 'Edit %s', 'craft-recipe-cards' ), $singular ),
			'update_item'   => sprintf( __( 'Update %s', 'craft-recipe-cards' ), $singular ),
			'add_new_item'  => sprintf( __( 'Add New %s', 'craft-recipe-cards' ), $singular ),
			'new_item_name' => sprintf( __( 'New %s Name', 'craft-recipe-cards' ), $singular ),
			'menu_name'     => $plural,
		);

		register_taxonomy(
			$taxonomy,
			! empty( $post_types ) ? $post_types : array( CRC_CPT::CPT, CRC_Material_Library::CPT ),
			array(
				'hierarchical'      => false,
				'labels'            => $labels,
				'show_ui'           => true,
				'show_in_rest'      => true,
				'show_admin_column' => true,
				'rewrite'           => array( 'slug' => $taxonomy ),
			)
		);
	}
}
