<?php
/**
 * Scheduled jobs via WP-Cron.
 *
 * WP-Cron fires when WordPress receives a request, not on a real cron schedule.
 * Two consequences:
 *   - Jobs may run late, or not at all if the site receives no traffic.
 *   - Jobs may also run multiple times under concurrent traffic.
 *
 * Both consequences are handled the same way: every job is idempotent. Running
 * a job twice produces the same final state as running it once.
 *
 * For production sites where exact timing matters, set up a real system cron
 * that hits wp-cron.php on a schedule and disable WP_CRON internally:
 *   define( 'DISABLE_WP_CRON', true );
 *   * * * * * curl -s https://example.com/wp-cron.php?doing_wp_cron > /dev/null
 *
 * @package WP_Plugin_Boilerplate
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

class WPB_Cron {

	private WPB_Database $db;

	private const HOOK_DAILY = 'wpb_cron_daily';

	public function __construct( WPB_Database $db ) {
		$this->db = $db;
	}

	public function register_hooks(): void {
		add_action( self::HOOK_DAILY, [ $this, 'run_daily' ] );
	}

	/**
	 * Schedule jobs on activation. Idempotent — calling twice does nothing bad.
	 */
	public function schedule_jobs(): void {
		if ( ! wp_next_scheduled( self::HOOK_DAILY ) ) {
			wp_schedule_event( time() + 60, 'daily', self::HOOK_DAILY );
		}
	}

	/**
	 * Cancel scheduled jobs on deactivation.
	 */
	public function unschedule_jobs(): void {
		$timestamp = wp_next_scheduled( self::HOOK_DAILY );
		if ( $timestamp ) {
			wp_unschedule_event( $timestamp, self::HOOK_DAILY );
		}
	}

	/**
	 * Daily housekeeping job.
	 *
	 * Example: prune processed events older than 90 days. Idempotent — if the
	 * job runs twice in the same hour, the second run finds nothing to prune
	 * and exits cleanly.
	 */
	public function run_daily(): void {
		$cutoff = gmdate( 'Y-m-d H:i:s', strtotime( '-90 days' ) );

		$deleted = $this->db->get_var(
			"DELETE FROM " . $this->db->table( 'events' ) . "
			   WHERE processed_at IS NOT NULL
			     AND processed_at < %s",
			[ $cutoff ]
		);

		wpb_log( 'info', 'Daily cron pruned events', [ 'deleted' => (int) $deleted ] );
	}
}
