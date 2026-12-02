<?php
namespace CraftRecipeCards;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Stock status for library materials (ok, low, empty) plus the CSV read and write that goes with it.
 * Pure helpers, no database calls, so they can be tested outside WordPress.
 */
final class CRC_Stock {
	public const META = '_crc_material_stock';

	/** Option and user meta for the per-user mode. */
	public const OPTION_MODE = 'crc_stock_mode';
	public const USER_META   = '_crc_user_stock';
	public const MODE_SITE   = 'site';
	public const MODE_USER   = 'user';

	public const OK    = 'ok';
	public const LOW   = 'low';
	public const EMPTY = 'empty';

	/** Hard ceiling on rows read from one CSV paste. */
	public const MAX_ROWS = 1000;

	/** Column order for export. Import matches on header names, so order doesn't matter there. */
	public const COLUMNS = array( 'title', 'brand', 'range', 'code', 'hex', 'stock' );

	/**
	 * @return array<string,string> key => label
	 */
	public static function statuses(): array {
		return array(
			self::OK    => __( 'In stock', 'craft-recipe-cards' ),
			self::LOW   => __( 'Running low', 'craft-recipe-cards' ),
			self::EMPTY => __( 'Empty', 'craft-recipe-cards' ),
		);
	}

	/**
	 * Anything unrecognised is "ok": a typo shouldn't put a material on the shopping list.
	 */
	public static function normalise( $value ): string {
		$map = self::aliases();
		$v   = self::clean_key( $value );
		return $map[ $v ] ?? self::OK;
	}

	/**
	 * True when the value is blank, "ok"-ish, or one of the spellings normalise() understands.
	 * Used by the CSV import to flag typos instead of silently treating them as in stock.
	 */
	public static function is_recognised( $value ): bool {
		$v = self::clean_key( $value );
		return '' === $v || in_array( $v, array( 'ok', 'in stock', 'fine', 'good' ), true ) || isset( self::aliases()[ $v ] );
	}

	private static function clean_key( $value ): string {
		$v = strtolower( trim( (string) $value ) );
		$v = str_replace( array( '-', '_' ), ' ', $v );
		return (string) preg_replace( '/\s+/', ' ', $v );
	}

	/**
	 * @return array<string,string> spelling => status
	 */
	private static function aliases(): array {
		return array(
			'low'          => self::LOW,
			'running low'  => self::LOW,
			'nearly out'   => self::LOW,
			'almost out'   => self::LOW,
			'empty'        => self::EMPTY,
			'out'          => self::EMPTY,
			'out of stock' => self::EMPTY,
			'none'         => self::EMPTY,
			'finished'     => self::EMPTY,
			'used up'      => self::EMPTY,
		);
	}

	public static function normalise_mode( $value ): string {
		return self::MODE_USER === $value ? self::MODE_USER : self::MODE_SITE;
	}

	/**
	 * Stock that counts for one user. Site mode: the material's own status. User mode: that user's own
	 * record, and anything they haven't set counts as ok.
	 *
	 * @param mixed $site_status  Status stored on the material.
	 * @param mixed $user_map     material ID => status, from the user's meta.
	 */
	public static function effective( string $mode, $site_status, $user_map, int $material_id ): string {
		if ( self::MODE_USER !== $mode ) {
			return self::normalise( $site_status );
		}
		return self::normalise( is_array( $user_map ) ? ( $user_map[ $material_id ] ?? '' ) : '' );
	}

	/**
	 * Keep only non-ok statuses, keyed by positive material ID, capped. Ok is the default so it needn't be stored.
	 *
	 * @param mixed $map
	 * @return array<int,string>
	 */
	public static function sanitize_user_map( $map ): array {
		$out = array();
		if ( ! is_array( $map ) ) { return $out; }
		foreach ( $map as $id => $status ) {
			$id = absint( $id );
			$st = self::normalise( $status );
			if ( $id > 0 && self::OK !== $st ) { $out[ $id ] = $st; }
			if ( count( $out ) >= 2000 ) { break; }
		}
		return $out;
	}

	/**
	 * Site to per-user: fill one user's map from the shared shelf, for the materials they own.
	 * Anything the user has already set is left alone, and ok isn't stored.
	 *
	 * @param mixed             $existing    The user's current map.
	 * @param int[]             $owned       Material IDs the user owns.
	 * @param array<int,string> $site_stock  material ID => status on the shared shelf.
	 * @return array<int,string>
	 */
	public static function seed_user_map( $existing, array $owned, array $site_stock ): array {
		$map = self::sanitize_user_map( $existing );
		foreach ( $owned as $id ) {
			$id = absint( $id );
			if ( $id <= 0 || isset( $map[ $id ] ) ) { continue; }
			$st = self::normalise( $site_stock[ $id ] ?? '' );
			if ( self::OK !== $st ) { $map[ $id ] = $st; }
		}
		return self::sanitize_user_map( $map );
	}

	/**
	 * Per-user to site: which materials should change on the shared shelf, taken from one user's map.
	 * Materials the user doesn't mention are not touched. A material the user owns and hasn't marked
	 * counts as ok for them, so it is set back to ok.
	 *
	 * @param mixed $user_map material ID => status.
	 * @param int[] $owned    Material IDs the user owns.
	 * @return array<int,string>
	 */
	public static function site_changes_from_user( $user_map, array $owned ): array {
		$map = self::sanitize_user_map( $user_map );
		$out = array();
		foreach ( $owned as $id ) {
			$id = absint( $id );
			if ( $id > 0 ) { $out[ $id ] = $map[ $id ] ?? self::OK; }
		}
		foreach ( $map as $id => $st ) { $out[ $id ] = $st; }
		return $out;
	}

	public static function label( string $status ): string {
		$all = self::statuses();
		return $all[ self::normalise( $status ) ];
	}

	public static function needs_restock( string $status ): bool {
		return self::OK !== self::normalise( $status );
	}

	/**
	 * Stop spreadsheet apps treating a cell as a formula. Same idea as OWASP's CSV injection advice.
	 */
	public static function csv_safe_cell( string $cell ): string {
		if ( '' !== $cell && false !== strpos( "=+-@\t\r", $cell[0] ) ) {
			return "'" . $cell;
		}
		return $cell;
	}

	/**
	 * @param array<int,array<string,string>> $rows Keys from self::COLUMNS.
	 */
	public static function build_csv( array $rows ): string {
		$lines   = array();
		$lines[] = implode( ',', self::COLUMNS );
		foreach ( $rows as $row ) {
			$cells = array();
			foreach ( self::COLUMNS as $col ) {
				$cell    = self::csv_safe_cell( (string) ( $row[ $col ] ?? '' ) );
				$cells[] = '"' . str_replace( '"', '""', $cell ) . '"';
			}
			$lines[] = implode( ',', $cells );
		}
		return implode( "\r\n", $lines ) . "\r\n";
	}

	/**
	 * Parse pasted CSV. Needs a header row with at least "title". Unknown columns are ignored,
	 * rows with no title are skipped, and no more than MAX_ROWS rows are read.
	 *
	 * @return array<int,array<string,string>>|null Null when there is no usable header.
	 */
	public static function parse_csv( string $csv ): ?array {
		$csv = preg_replace( '/^\xEF\xBB\xBF/', '', $csv ); // Excel's BOM.
		$csv = str_replace( array( "\r\n", "\r" ), "\n", (string) $csv );

		$records = array();
		$field   = '';
		$record  = array();
		$quoted  = false;
		$len     = strlen( $csv );

		for ( $i = 0; $i < $len; $i++ ) {
			$ch = $csv[ $i ];
			if ( $quoted ) {
				if ( '"' === $ch ) {
					if ( $i + 1 < $len && '"' === $csv[ $i + 1 ] ) { $field .= '"'; $i++; } else { $quoted = false; }
				} else {
					$field .= $ch;
				}
				continue;
			}
			if ( '"' === $ch && '' === $field ) { $quoted = true; continue; }
			if ( ',' === $ch ) { $record[] = $field; $field = ''; continue; }
			if ( "\n" === $ch ) {
				$record[]  = $field;
				$field     = '';
				$records[] = $record;
				$record    = array();
				if ( count( $records ) > self::MAX_ROWS + 1 ) { break; }
				continue;
			}
			$field .= $ch;
		}
		if ( '' !== $field || ! empty( $record ) ) {
			$record[]  = $field;
			$records[] = $record;
		}

		if ( empty( $records ) ) { return null; }

		$header = array_map(
			static function ( $h ) { return strtolower( trim( (string) $h ) ); },
			array_shift( $records )
		);
		if ( ! in_array( 'title', $header, true ) ) { return null; }

		$out = array();
		foreach ( $records as $rec ) {
			$row = array();
			foreach ( $header as $idx => $name ) {
				if ( in_array( $name, self::COLUMNS, true ) ) {
					$row[ $name ] = trim( (string) ( $rec[ $idx ] ?? '' ) );
				}
			}
			if ( '' === ( $row['title'] ?? '' ) ) { continue; }
			// Undo the export guard so a round trip gives back what went in.
			foreach ( $row as $k => $v ) {
				if ( strlen( $v ) > 1 && "'" === $v[0] && false !== strpos( "=+-@", $v[1] ) ) {
					$row[ $k ] = substr( $v, 1 );
				}
			}
			$out[] = $row;
			if ( count( $out ) >= self::MAX_ROWS ) { break; }
		}
		return $out;
	}
}
