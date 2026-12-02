<?php
namespace CraftRecipeCards;

if ( ! defined( 'ABSPATH' ) ) { exit; }

final class CRC_Block {
	public function register(): void {
		add_action( 'init', array( $this, 'init_block' ) );
	}

	public function init_block(): void {
		if ( ! function_exists( 'register_block_type' ) ) { return; }

		register_block_type(
			'crc/craft-recipe',
			array(
				'api_version'     => 2,
				'title'           => __( 'Craft Recipe Card', 'craft-recipe-cards' ),
				'category'        => 'widgets',
				'icon'            => 'art',
				'description'     => __( 'Renders a craft recipe card from a Craft Recipe post.', 'craft-recipe-cards' ),
				'attributes'      => array(
					'id'    => array( 'type' => 'number',  'default' => 0 ),
					'print' => array( 'type' => 'boolean', 'default' => false ),
				),
				'render_callback' => array( $this, 'render' ),
			)
		);

		register_block_type(
			'crc/craft-recipe-link',
			array(
				'api_version'     => 2,
				'title'           => __( 'Craft Recipe Link Card', 'craft-recipe-cards' ),
				'category'        => 'widgets',
				'icon'            => 'admin-links',
				'description'     => __( 'A compact card that links to a Craft Recipe page. Good for blog posts.', 'craft-recipe-cards' ),
				'attributes'      => array(
					'id'    => array( 'type' => 'number',  'default' => 0 ),
					'text'  => array( 'type' => 'string',  'default' => '' ),
					'image' => array( 'type' => 'boolean', 'default' => true ),
				),
				'render_callback' => array( $this, 'render_link' ),
			)
		);

		register_block_type(
			'crc/craft-recipe-list',
			array(
				'api_version'     => 2,
				'title'           => __( 'Craft Recipe List', 'craft-recipe-cards' ),
				'category'        => 'widgets',
				'icon'            => 'grid-view',
				'description'     => __( 'A grid of craft recipes, optionally limited to one craft type.', 'craft-recipe-cards' ),
				'attributes'      => array(
					'craft'   => array( 'type' => 'string',  'default' => '' ),
					'limit'   => array( 'type' => 'number',  'default' => 12 ),
					'columns' => array( 'type' => 'number',  'default' => 3 ),
					'orderby' => array( 'type' => 'string',  'default' => 'date' ),
					'order'   => array( 'type' => 'string',  'default' => 'DESC' ),
					'image'   => array( 'type' => 'boolean', 'default' => true ),
					'paginate' => array( 'type' => 'boolean', 'default' => false ),
				),
				'render_callback' => array( $this, 'render_list' ),
			)
		);
	}

	public function render_list( array $attributes ): string {
		$listing = new CRC_Listing();
		return $listing->render( CRC_Listing::parse_args( $attributes ) );
	}

	public function render_link( array $attributes ): string {
		$id = isset( $attributes['id'] ) ? (int) $attributes['id'] : 0;

		if ( $id <= 0 ) {
			// Only worth showing while editing; visitors should see nothing for an unfinished block.
			return ( defined( 'REST_REQUEST' ) && REST_REQUEST )
				? '<p class="crc-block-placeholder">' . esc_html__( 'Select a Craft Recipe to link to.', 'craft-recipe-cards' ) . '</p>'
				: '';
		}

		return ( new CRC_Renderer() )->link_card_shortcode( array(
			'id'    => $id,
			'text'  => isset( $attributes['text'] ) ? (string) $attributes['text'] : '',
			'image' => ! isset( $attributes['image'] ) || ! empty( $attributes['image'] ) ? 1 : 0,
		) );
	}

	public function render( array $attributes ): string {
		$id    = isset( $attributes['id'] ) ? (int) $attributes['id'] : 0;
		$print = ! empty( $attributes['print'] );

		if ( $id <= 0 ) {
			return '<p class="crc-block-placeholder">' . esc_html__( 'Select a Craft Recipe to render.', 'craft-recipe-cards' ) . '</p>';
		}

		return ( new CRC_Renderer() )->render_card( $id, $print );
	}
}
