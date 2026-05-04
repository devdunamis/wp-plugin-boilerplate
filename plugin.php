<?php
/**
 * Plugin Name:       WP Plugin Boilerplate
 * Plugin URI:        https://github.com/devdunamis/wp-plugin-boilerplate
 * Description:       An opinionated starting point for serious WordPress plugins. Native APIs, prepared statements, capability checks, idempotent webhooks, schema migrations.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      8.0
 * Author:            Dunamis Okunowo
 * Author URI:        https://dunamiscodevisuals.com
 * License:           MIT
 * License URI:       https://opensource.org/licenses/MIT
 * Text Domain:       wp-plugin-boilerplate
 *
 * @package WP_Plugin_Boilerplate
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

define( 'WPB_VERSION', '1.0.0' );
define( 'WPB_PLUGIN_FILE', __FILE__ );
define( 'WPB_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'WPB_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'WPB_DB_VERSION', '1' );

// Load class files explicitly. No autoloader, no Composer.
require_once WPB_PLUGIN_DIR . 'includes/helpers.php';
require_once WPB_PLUGIN_DIR . 'includes/class-database.php';
require_once WPB_PLUGIN_DIR . 'includes/class-installer.php';
require_once WPB_PLUGIN_DIR . 'includes/class-rest.php';
require_once WPB_PLUGIN_DIR . 'includes/class-cron.php';
require_once WPB_PLUGIN_DIR . 'includes/class-admin.php';

/**
 * Main plugin bootstrap.
 *
 * Single source of truth for plugin lifecycle: activation, deactivation,
 * route registration, cron scheduling, admin menu setup.
 */
final class WP_Plugin_Boilerplate {

	/** @var self|null */
	private static $instance = null;

	/** @var WPB_Database */
	public $db;

	/** @var WPB_Installer */
	public $installer;

	/** @var WPB_REST */
	public $rest;

	/** @var WPB_Cron */
	public $cron;

	/** @var WPB_Admin */
	public $admin;

	/**
	 * Singleton accessor. Idempotent.
	 */
	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		$this->db        = new WPB_Database();
		$this->installer = new WPB_Installer( $this->db );
		$this->rest      = new WPB_REST( $this->db );
		$this->cron      = new WPB_Cron( $this->db );
		$this->admin     = new WPB_Admin( $this->db );

		// Lifecycle hooks.
		register_activation_hook( WPB_PLUGIN_FILE, [ $this, 'on_activate' ] );
		register_deactivation_hook( WPB_PLUGIN_FILE, [ $this, 'on_deactivate' ] );

		// Run schema check on every admin page load. Cheap; idempotent.
		add_action( 'admin_init', [ $this->installer, 'maybe_migrate' ] );

		// Register hooks for each subsystem.
		$this->rest->register_hooks();
		$this->cron->register_hooks();
		$this->admin->register_hooks();
	}

	public function on_activate(): void {
		$this->installer->install();
		$this->cron->schedule_jobs();
		flush_rewrite_rules();
	}

	public function on_deactivate(): void {
		$this->cron->unschedule_jobs();
		flush_rewrite_rules();
	}
}

// Bootstrap.
add_action( 'plugins_loaded', static function (): void {
	WP_Plugin_Boilerplate::instance();
} );
