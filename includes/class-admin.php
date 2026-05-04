<?php
/**
 * Admin menu pages.
 *
 * Every admin surface checks current_user_can() at the top of its render
 * function. Capability checks are not optional — they are how WordPress
 * enforces permissions, and forgetting one is a security incident waiting
 * to happen.
 *
 * @package WP_Plugin_Boilerplate
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

class WPB_Admin {

	private WPB_Database $db;

	public function __construct( WPB_Database $db ) {
		$this->db = $db;
	}

	public function register_hooks(): void {
		add_action( 'admin_menu', [ $this, 'register_menu' ] );
		add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_assets' ] );
	}

	public function register_menu(): void {
		add_menu_page(
			__( 'Plugin Boilerplate', 'wp-plugin-boilerplate' ),
			__( 'Boilerplate', 'wp-plugin-boilerplate' ),
			'manage_options',
			'wpb-dashboard',
			[ $this, 'render_dashboard' ],
			'dashicons-database',
			81
		);

		add_submenu_page(
			'wpb-dashboard',
			__( 'Event Log', 'wp-plugin-boilerplate' ),
			__( 'Event Log', 'wp-plugin-boilerplate' ),
			'manage_options',
			'wpb-events',
			[ $this, 'render_events' ]
		);
	}

	public function enqueue_assets( string $hook ): void {
		if ( strpos( $hook, 'wpb-' ) === false ) {
			return;
		}
		wp_enqueue_style( 'wpb-admin', WPB_PLUGIN_URL . 'assets/admin.css', [], WPB_VERSION );
		wp_enqueue_script( 'wpb-admin', WPB_PLUGIN_URL . 'assets/admin.js', [ 'jquery' ], WPB_VERSION, true );
	}

	public function render_dashboard(): void {
		// Capability gate. Always.
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to view this page.', 'wp-plugin-boilerplate' ) );
		}

		$total_events     = (int) $this->db->get_var( "SELECT COUNT(*) FROM " . $this->db->table( 'events' ) );
		$processed_events = (int) $this->db->get_var( "SELECT COUNT(*) FROM " . $this->db->table( 'events' ) . " WHERE processed_at IS NOT NULL" );

		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Plugin Boilerplate', 'wp-plugin-boilerplate' ); ?></h1>
			<div class="wpb-stats">
				<div class="wpb-stat">
					<span class="wpb-stat-num"><?php echo esc_html( (string) $total_events ); ?></span>
					<span class="wpb-stat-lab"><?php esc_html_e( 'Total events', 'wp-plugin-boilerplate' ); ?></span>
				</div>
				<div class="wpb-stat">
					<span class="wpb-stat-num"><?php echo esc_html( (string) $processed_events ); ?></span>
					<span class="wpb-stat-lab"><?php esc_html_e( 'Processed', 'wp-plugin-boilerplate' ); ?></span>
				</div>
			</div>
		</div>
		<?php
	}

	public function render_events(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to view this page.', 'wp-plugin-boilerplate' ) );
		}

		$rows = $this->db->get_rows(
			"SELECT event_id, external_ref, event_type, received_at, processed_at
			   FROM " . $this->db->table( 'events' ) . "
			  ORDER BY received_at DESC
			  LIMIT %d",
			[ 50 ]
		);

		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Event Log', 'wp-plugin-boilerplate' ); ?></h1>
			<table class="widefat striped">
				<thead>
					<tr>
						<th><?php esc_html_e( 'ID', 'wp-plugin-boilerplate' ); ?></th>
						<th><?php esc_html_e( 'External Ref', 'wp-plugin-boilerplate' ); ?></th>
						<th><?php esc_html_e( 'Type', 'wp-plugin-boilerplate' ); ?></th>
						<th><?php esc_html_e( 'Received', 'wp-plugin-boilerplate' ); ?></th>
						<th><?php esc_html_e( 'Processed', 'wp-plugin-boilerplate' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $rows as $row ) : ?>
						<tr>
							<td><?php echo esc_html( $row['event_id'] ); ?></td>
							<td><code><?php echo esc_html( $row['external_ref'] ); ?></code></td>
							<td><?php echo esc_html( $row['event_type'] ); ?></td>
							<td><?php echo esc_html( $row['received_at'] ); ?></td>
							<td><?php echo $row['processed_at']
								? esc_html( $row['processed_at'] )
								: '<em>' . esc_html__( 'pending', 'wp-plugin-boilerplate' ) . '</em>'; ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
	}
}
