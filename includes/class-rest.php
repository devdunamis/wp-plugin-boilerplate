<?php
/**
 * REST routes and webhook handling.
 *
 * The signature/idempotency pattern here is the same one used in production
 * for Paystack webhook handling. Every webhook handler should:
 *
 *   1. Verify the HMAC signature (constant-time comparison)
 *   2. Try to log the event to wpb_events (UNIQUE KEY rejects duplicates)
 *   3. Process only if step 2 inserted a new row
 *   4. Mark processed when done
 *
 * Replays of the same webhook are silently acknowledged. Network retries are
 * safe. The application code never has to think about idempotency — the
 * database guarantees it.
 *
 * @package WP_Plugin_Boilerplate
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

class WPB_REST {

	private WPB_Database $db;

	public function __construct( WPB_Database $db ) {
		$this->db = $db;
	}

	public function register_hooks(): void {
		add_action( 'rest_api_init', [ $this, 'register_routes' ] );
	}

	public function register_routes(): void {
		register_rest_route( 'wpb/v1', '/webhook', [
			'methods'             => WP_REST_Server::CREATABLE,
			'callback'            => [ $this, 'handle_webhook' ],
			'permission_callback' => '__return_true', // Auth via signature, not user.
		] );
	}

	/**
	 * Webhook entry point.
	 *
	 * Signature in the X-WPB-Signature header, payload as raw JSON in the body.
	 */
	public function handle_webhook( WP_REST_Request $request ): WP_REST_Response {
		$signature = $request->get_header( 'x-wpb-signature' ) ?? '';
		$body      = $request->get_body();
		$secret    = (string) get_option( 'wpb_webhook_secret', '' );

		// 1. Verify signature.
		if ( ! wpb_verify_hmac( $body, $signature, $secret ) ) {
			wpb_log( 'warn', 'Webhook signature verification failed' );
			return new WP_REST_Response( [ 'error' => 'invalid_signature' ], 401 );
		}

		// 2. Decode and validate payload shape.
		$payload = json_decode( $body, true );
		if ( ! is_array( $payload ) || empty( $payload['id'] ) || empty( $payload['type'] ) ) {
			return new WP_REST_Response( [ 'error' => 'bad_payload' ], 400 );
		}

		// 3. Try to log. Returns false if duplicate (UNIQUE KEY rejected the insert).
		$is_new = $this->db->insert_ignore( 'events', [
			'external_ref' => sanitize_text_field( (string) $payload['id'] ),
			'event_type'   => sanitize_text_field( (string) $payload['type'] ),
			'payload'      => wp_json_encode( $payload ),
		] );

		if ( ! $is_new ) {
			// Already processed. Acknowledge to prevent further retries.
			return new WP_REST_Response( [ 'status' => 'duplicate' ], 200 );
		}

		// 4. Hand off to whatever subsystem cares about this event type.
		// Plugins extending the boilerplate add do_action handlers here.
		do_action( 'wpb_webhook_event', $payload );

		// 5. Mark processed.
		$this->db->update(
			'events',
			[ 'processed_at' => current_time( 'mysql' ) ],
			[ 'external_ref' => $payload['id'], 'event_type' => $payload['type'] ]
		);

		return new WP_REST_Response( [ 'status' => 'ok' ], 200 );
	}
}
