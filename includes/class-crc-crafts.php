<?php
namespace CraftRecipeCards;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Craft types and measuring units. One engine, with the craft type deciding the labels
 * and whether the editor nudges the author towards safety information.
 */
final class CRC_Crafts {
	public const DEFAULT_TYPE = 'other';

	/**
	 * @return array<string,array<string,mixed>>
	 */
	public static function types(): array {
		$types = array(
			'cooking'       => array(
				'label'     => __( 'Cooking and baking', 'craft-recipe-cards' ),
				'materials' => __( 'Ingredients', 'craft-recipe-cards' ),
				'steps'     => __( 'Method', 'craft-recipe-cards' ),
				'yield'     => __( 'Serves', 'craft-recipe-cards' ),
				'safety'    => false,
			),
			'resin'         => array(
				'label'     => __( 'Resin and casting', 'craft-recipe-cards' ),
				'materials' => __( 'Materials', 'craft-recipe-cards' ),
				'steps'     => __( 'Steps', 'craft-recipe-cards' ),
				'yield'     => __( 'Makes', 'craft-recipe-cards' ),
				'safety'    => true,
			),
			'etching'       => array(
				'label'     => __( 'Metal etching and engraving', 'craft-recipe-cards' ),
				'materials' => __( 'Materials', 'craft-recipe-cards' ),
				'steps'     => __( 'Steps', 'craft-recipe-cards' ),
				'yield'     => __( 'Makes', 'craft-recipe-cards' ),
				'safety'    => true,
			),
			'soap_candles'  => array(
				'label'     => __( 'Soap and candle making', 'craft-recipe-cards' ),
				'materials' => __( 'Ingredients', 'craft-recipe-cards' ),
				'steps'     => __( 'Method', 'craft-recipe-cards' ),
				'yield'     => __( 'Makes', 'craft-recipe-cards' ),
				'safety'    => true,
			),
			'ceramics'      => array(
				'label'     => __( 'Clay, ceramics and glazes', 'craft-recipe-cards' ),
				'materials' => __( 'Materials', 'craft-recipe-cards' ),
				'steps'     => __( 'Steps', 'craft-recipe-cards' ),
				'yield'     => __( 'Makes', 'craft-recipe-cards' ),
				'safety'    => true,
			),
			'woodwork'      => array(
				'label'     => __( 'Woodwork and leather', 'craft-recipe-cards' ),
				'materials' => __( 'Materials', 'craft-recipe-cards' ),
				'steps'     => __( 'Steps', 'craft-recipe-cards' ),
				'yield'     => __( 'Makes', 'craft-recipe-cards' ),
				'safety'    => true,
			),
			'polymer_clay'  => array(
				'label'     => __( 'Polymer clay', 'craft-recipe-cards' ),
				'materials' => __( 'Materials', 'craft-recipe-cards' ),
				'steps'     => __( 'Steps', 'craft-recipe-cards' ),
				'yield'     => __( 'Makes', 'craft-recipe-cards' ),
				'safety'    => false,
			),
			'jewellery'     => array(
				'label'     => __( 'Beads and jewellery', 'craft-recipe-cards' ),
				'materials' => __( 'Beads and findings', 'craft-recipe-cards' ),
				'steps'     => __( 'Steps', 'craft-recipe-cards' ),
				'yield'     => __( 'Makes', 'craft-recipe-cards' ),
				'safety'    => false,
			),
			'yarn'          => array(
				'label'     => __( 'Crochet and knitting', 'craft-recipe-cards' ),
				'materials' => __( 'Yarn and notions', 'craft-recipe-cards' ),
				'steps'     => __( 'Pattern', 'craft-recipe-cards' ),
				'yield'     => __( 'Makes', 'craft-recipe-cards' ),
				'safety'    => false,
			),
			'sewing'        => array(
				'label'     => __( 'Sewing and textiles', 'craft-recipe-cards' ),
				'materials' => __( 'Fabric and notions', 'craft-recipe-cards' ),
				'steps'     => __( 'Steps', 'craft-recipe-cards' ),
				'yield'     => __( 'Makes', 'craft-recipe-cards' ),
				'safety'    => false,
			),
			'painting'      => array(
				'label'     => __( 'Painting and miniatures', 'craft-recipe-cards' ),
				'materials' => __( 'Paints and materials', 'craft-recipe-cards' ),
				'steps'     => __( 'Steps', 'craft-recipe-cards' ),
				'yield'     => __( 'Covers', 'craft-recipe-cards' ),
				'safety'    => false,
			),
			self::DEFAULT_TYPE => array(
				'label'     => __( 'Other craft', 'craft-recipe-cards' ),
				'materials' => __( 'Materials', 'craft-recipe-cards' ),
				'steps'     => __( 'Steps', 'craft-recipe-cards' ),
				'yield'     => __( 'Makes', 'craft-recipe-cards' ),
				'safety'    => false,
			),
		);

		/**
		 * Add or change craft types. Each type needs label, materials, steps, yield and safety.
		 */
		return (array) apply_filters( 'crc_craft_types', $types );
	}

	public static function normalise_type( string $type ): string {
		$type = sanitize_key( $type );
		return array_key_exists( $type, self::types() ) ? $type : self::DEFAULT_TYPE;
	}

	/**
	 * @return array<string,mixed>
	 */
	public static function type( string $type ): array {
		$types = self::types();
		$key   = self::normalise_type( $type );
		return $types[ $key ];
	}

	/**
	 * Units grouped for the editor. "scales" false means the number is a ratio and stays put
	 * when the reader changes the quantity (parts and percentages).
	 *
	 * @return array<string,array{label:string,group:string,scales:bool}>
	 */
	public static function units(): array {
		$weight = __( 'Weight', 'craft-recipe-cards' );
		$volume = __( 'Volume', 'craft-recipe-cards' );
		$length = __( 'Length', 'craft-recipe-cards' );
		$count  = __( 'Count', 'craft-recipe-cards' );
		$ratio  = __( 'Ratio', 'craft-recipe-cards' );

		return array(
			'g'      => array( 'label' => 'g',       'group' => $weight, 'scales' => true ),
			'kg'     => array( 'label' => 'kg',      'group' => $weight, 'scales' => true ),
			'oz'     => array( 'label' => 'oz',      'group' => $weight, 'scales' => true ),
			'lb'     => array( 'label' => 'lb',      'group' => $weight, 'scales' => true ),
			'ml'     => array( 'label' => 'ml',      'group' => $volume, 'scales' => true ),
			'l'      => array( 'label' => 'l',       'group' => $volume, 'scales' => true ),
			'tsp'    => array( 'label' => 'tsp',     'group' => $volume, 'scales' => true ),
			'tbsp'   => array( 'label' => 'tbsp',    'group' => $volume, 'scales' => true ),
			'cup'    => array( 'label' => 'cup',     'group' => $volume, 'scales' => true ),
			'fl_oz'  => array( 'label' => 'fl oz',   'group' => $volume, 'scales' => true ),
			'drops'  => array( 'label' => 'drops',   'group' => $volume, 'scales' => true ),
			'mm'     => array( 'label' => 'mm',      'group' => $length, 'scales' => true ),
			'cm'     => array( 'label' => 'cm',      'group' => $length, 'scales' => true ),
			'm'      => array( 'label' => 'm',       'group' => $length, 'scales' => true ),
			'in'     => array( 'label' => 'in',      'group' => $length, 'scales' => true ),
			'yd'     => array( 'label' => 'yd',      'group' => $length, 'scales' => true ),
			'pcs'    => array( 'label' => 'pcs',     'group' => $count,  'scales' => true ),
			'pots'   => array( 'label' => 'pots',    'group' => $count,  'scales' => true ),
			'cans'   => array( 'label' => 'cans',    'group' => $count,  'scales' => true ),
			'skeins' => array( 'label' => 'skeins',  'group' => $count,  'scales' => true ),
			'balls'  => array( 'label' => 'balls',   'group' => $count,  'scales' => true ),
			'parts'  => array( 'label' => 'parts',   'group' => $ratio,  'scales' => false ),
			'percent' => array( 'label' => '%',      'group' => $ratio,  'scales' => false ),
		);
	}

	/**
	 * Common spellings people type, mapped to unit keys.
	 * Keys are lower case with spaces, dots and hyphens stripped.
	 *
	 * @return array<string,string>
	 */
	public static function unit_aliases(): array {
		return array(
			'gram' => 'g', 'grams' => 'g', 'gm' => 'g', 'gms' => 'g', 'gr' => 'g',
			'kilogram' => 'kg', 'kilograms' => 'kg', 'kilo' => 'kg', 'kilos' => 'kg', 'kgs' => 'kg',
			'ounce' => 'oz', 'ounces' => 'oz',
			'pound' => 'lb', 'pounds' => 'lb', 'lbs' => 'lb',
			'millilitre' => 'ml', 'millilitres' => 'ml', 'milliliter' => 'ml', 'milliliters' => 'ml', 'mls' => 'ml',
			'litre' => 'l', 'litres' => 'l', 'liter' => 'l', 'liters' => 'l', 'ltr' => 'l',
			'teaspoon' => 'tsp', 'teaspoons' => 'tsp', 'tsps' => 'tsp',
			'tablespoon' => 'tbsp', 'tablespoons' => 'tbsp', 'tbsps' => 'tbsp', 'tbs' => 'tbsp', 'tbl' => 'tbsp',
			'cups' => 'cup',
			'floz' => 'fl_oz', 'fluidounce' => 'fl_oz', 'fluidounces' => 'fl_oz',
			'drop' => 'drops',
			'millimetre' => 'mm', 'millimetres' => 'mm', 'millimeter' => 'mm', 'millimeters' => 'mm',
			'centimetre' => 'cm', 'centimetres' => 'cm', 'centimeter' => 'cm', 'centimeters' => 'cm',
			'metre' => 'm', 'metres' => 'm', 'meter' => 'm', 'meters' => 'm',
			'inch' => 'in', 'inches' => 'in',
			'yard' => 'yd', 'yards' => 'yd', 'yds' => 'yd',
			'pc' => 'pcs', 'piece' => 'pcs', 'pieces' => 'pcs',
			'pot' => 'pots', 'can' => 'cans', 'skein' => 'skeins', 'ball' => 'balls',
			'part' => 'parts', 'pct' => 'percent', '%' => 'percent',
		);
	}

	/**
	 * Resolve a typed unit to a unit key, or null when we don't recognise it.
	 */
	public static function resolve_unit( string $unit ): ?string {
		$raw   = strtolower( trim( $unit ) );
		$units = self::units();
		$key   = sanitize_key( $raw );
		if ( array_key_exists( $key, $units ) ) {
			return $key;
		}
		// Strip spaces, dots, hyphens and underscores, so "fl. oz" and "fl-oz" match.
		$flat    = preg_replace( '/[\s.\-_]+/', '', $raw );
		$aliases = self::unit_aliases();
		if ( isset( $aliases[ $flat ] ) ) {
			return $aliases[ $flat ];
		}
		return array_key_exists( $flat, $units ) ? $flat : null;
	}

	/**
	 * True when the unit is empty or one we recognise. Empty means "use the default".
	 */
	public static function is_known_unit( string $unit ): bool {
		return '' === trim( $unit ) || null !== self::resolve_unit( $unit );
	}

	public static function normalise_unit( string $unit ): string {
		$resolved = self::resolve_unit( $unit );
		return null === $resolved ? 'pcs' : $resolved;
	}

	public static function unit_label( string $unit ): string {
		$units = self::units();
		return isset( $units[ $unit ] ) ? $units[ $unit ]['label'] : $unit;
	}

	public static function unit_scales( string $unit ): bool {
		$units = self::units();
		return isset( $units[ $unit ] ) ? (bool) $units[ $unit ]['scales'] : true;
	}
}
