<?php
/**
 * Versioned schema migrations.
 *
 * The plugin tracks its schema version in wp_options under 'wpb_db_version'.
 * On every admin page load, maybe_migrate() compares the stored version to
 * WPB_DB_VERSION and runs any missing migrations in order. Idempotent — safe
 * to call any number of times.
 *
 * Each migration is its own private method named migrate_to_v{N}(). To add
 * a new migration: bump WPB_DB_VERSION in plugin.php, add a new private
 * method here, and add it to $this->migrations.
 *
 * @package WP_Plugin_Boilerplate
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

class WPB_Installer {

	private WPB_Database $db;

	private const VERSION_OPTION = 'wpb_db_version';

	/**
	 * Migration registry. Order matters — run in numeric order.
	 *
	 * @var array<int, callable>
	 */
	private array $migrations;

	public function __construct( WPB_Database $db ) {
		$this->db = $db;
		$this->migrations = [
			1 => [ $this, 'migrate_to_v1' ],
		];
	}

	/**
	 * First-run installer. Called from register_activation_hook.
	 *
	 * Runs all migrations from scratch. Setting the version is the very last
	 * step so a partial install is detected and resumed.
	 */
	public function install(): void {
		$this->run_migrations_from( 0 );
	}

	/**
	 * Cheap idempotent check on every admin_init.
	 *
	 * If schema is already current, returns immediately. If behind, runs
	 * missing migrations.
	 */
	public function maybe_migrate(): void {
		$current = (int) get_option( self::VERSION_OPTION, 0 );
		$target  = (int) WPB_DB_VERSION;

		if ( $current >= $target ) {
			return;
		}

		$this->run_migrations_from( $current );
	}

	/**
	 * Run every migration with version > $from, in order.
	 */
	private function run_migrations_from( int $from ): void {
		foreach ( $this->migrations as $version => $callable ) {
			if ( $version <= $from ) {
				continue;
			}
			call_user_func( $callable );
			update_option( self::VERSION_OPTION, $version );
		}
	}

	/**
	 * Initial schema.
	 *
	 * The wpb_events table is the canonical idempotency log. Webhook handlers
	 * write here first; the UNIQUE KEY rejects duplicates atomically.
	 */
	private function migrate_to_v1(): void {
		global $wpdb;
		$charset = $wpdb->get_charset_collate();

		$events = $this->db->table( 'events' );
		$sql = "CREATE TABLE {$events} (
			event_id     INT UNSIGNED NOT NULL AUTO_INCREMENT,
			external_ref VARCHAR(64) NOT NULL,
			event_type   VARCHAR(40) NOT NULL,
			payload      LONGTEXT NOT NULL,
			received_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			processed_at DATETIME DEFAULT NULL,
			PRIMARY KEY (event_id),
			UNIQUE KEY uniq_event_ref (external_ref, event_type),
			KEY idx_processed (processed_at)
		) {$charset};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );
	}
}
