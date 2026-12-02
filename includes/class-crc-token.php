<?php
namespace CraftRecipeCards;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Signed, time-limited token for the public submission form.
 *
 * A WordPress nonce is tied to the visitor's session and lasts about a day, which breaks on pages
 * that a cache plugin serves to everybody. This token isn't tied to anyone, so a cached page keeps
 * working until it expires. It proves the form was loaded from this site recently, nothing more.
 * Rate limits and moderation do the rest.
 */
final class CRC_Token {
	/** Seconds a token stays valid. A week covers most page caches. */
	public const LIFETIME = 604800;

	public static function create( ?int $now = null ): string {
		$now = $now ?? time();
		return $now . '.' . self::sign( (string) $now );
	}

	public static function verify( $token, ?int $now = null ): bool {
		$now = $now ?? time();
		if ( ! is_string( $token ) || ! preg_match( '/^(\d{1,12})\.([a-f0-9]{64})$/D', $token, $m ) ) { return false; }
		$issued = (int) $m[1];
		if ( $issued > $now + 60 || $now - $issued > self::LIFETIME ) { return false; }
		return hash_equals( self::sign( (string) $issued ), $m[2] );
	}

	private static function sign( string $payload ): string {
		return hash_hmac( 'sha256', 'crc_submit|' . $payload, wp_salt( 'nonce' ) );
	}
}
