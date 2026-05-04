<?php
/**
 * Small pure functions used across the plugin.
 *
 * Keep this file lightweight — anything stateful belongs in a class.
 *
 * @package WP_Plugin_Boilerplate
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

/**
 * Build a placeholder list for a $wpdb->prepare() IN clause.
 *
 * Example:
 *   $ids = [ 1, 2, 3 ];
 *   $sql = "SELECT * FROM ... WHERE id IN (" . wpb_in_placeholders( $ids ) . ")";
 *   $wpdb->prepare( $sql, ...$ids );
 *
 * @param array $values Values that will be bound. Type determines placeholder.
 * @param string $type One of: 'd' (int), 's' (string), 'f' (float). Default 'd'.
 */
function wpb_in_placeholders( array $values, string $type = 'd' ): string {
	$placeholder = match ( $type ) {
		'd' => '%d',
		's' => '%s',
		'f' => '%f',
		default => '%s',
	};
	return implode( ',', array_fill( 0, count( $values ), $placeholder ) );
}

/**
 * Cryptographically verify an HMAC-SHA512 signature.
 *
 * Used for webhook signature verification. Constant-time comparison.
 *
 * @param string $payload     Raw request body.
 * @param string $signature   Provided signature header (hex).
 * @param string $secret      Shared secret.
 */
function wpb_verify_hmac( string $payload, string $signature, string $secret ): bool {
	if ( '' === $signature || '' === $secret ) {
		return false;
	}
	$expected = hash_hmac( 'sha512', $payload, $secret );
	return hash_equals( $expected, $signature );
}

/**
 * Sanitize an array of integer IDs.
 *
 * Returns a list of positive integers with no duplicates and no zeros.
 * Useful for sanitising request data before passing to $wpdb->prepare().
 */
function wpb_sanitize_id_list( $values ): array {
	if ( ! is_array( $values ) ) {
		return [];
	}
	$ids = array_map( 'absint', $values );
	$ids = array_filter( $ids, static fn( $v ) => $v > 0 );
	return array_values( array_unique( $ids ) );
}

/**
 * Log a structured event to PHP error log.
 *
 * Intentionally not using error_log() directly — the wrapper enforces a
 * consistent prefix so logs are greppable.
 */
function wpb_log( string $level, string $message, array $context = [] ): void {
	$payload = [ 'level' => $level, 'msg' => $message ] + $context;
	error_log( '[WPB] ' . wp_json_encode( $payload ) );
}
