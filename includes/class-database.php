<?php
/**
 * Database wrapper around $wpdb.
 *
 * The single rule this class enforces: every query that takes user input is
 * prepared. There is no method on this class that builds a query by string
 * concatenation. If you need to write SQL with dynamic identifiers, you do it
 * in the calling code and audit it carefully.
 *
 * @package WP_Plugin_Boilerplate
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

class WPB_Database {

	/** @var \wpdb */
	private $wpdb;

	public function __construct() {
		global $wpdb;
		$this->wpdb = $wpdb;
	}

	/**
	 * Prefixed table name.
	 */
	public function table( string $name ): string {
		return $this->wpdb->prefix . 'wpb_' . $name;
	}

	/**
	 * Run a SELECT and return rows as associative arrays.
	 *
	 * @param string $sql  Raw SQL with %d/%s/%f placeholders.
	 * @param array  $args Values to bind, in order.
	 * @return array<int, array<string, mixed>>
	 */
	public function get_rows( string $sql, array $args = [] ): array {
		if ( ! empty( $args ) ) {
			$sql = $this->wpdb->prepare( $sql, ...$args );
		}
		$result = $this->wpdb->get_results( $sql, ARRAY_A );
		return is_array( $result ) ? $result : [];
	}

	/**
	 * Run a SELECT and return a single row, or null.
	 */
	public function get_row( string $sql, array $args = [] ): ?array {
		if ( ! empty( $args ) ) {
			$sql = $this->wpdb->prepare( $sql, ...$args );
		}
		$row = $this->wpdb->get_row( $sql, ARRAY_A );
		return is_array( $row ) ? $row : null;
	}

	/**
	 * Get a single scalar (e.g. a COUNT or a single column).
	 */
	public function get_var( string $sql, array $args = [] ) {
		if ( ! empty( $args ) ) {
			$sql = $this->wpdb->prepare( $sql, ...$args );
		}
		return $this->wpdb->get_var( $sql );
	}

	/**
	 * Insert a row using $wpdb->insert (which prepares automatically).
	 *
	 * @param string $table_suffix Table name without the wpb_ prefix.
	 * @param array  $data         Column => value.
	 * @return int|false Insert ID on success, false on failure.
	 */
	public function insert( string $table_suffix, array $data ) {
		$ok = $this->wpdb->insert( $this->table( $table_suffix ), $data );
		if ( false === $ok ) {
			return false;
		}
		return (int) $this->wpdb->insert_id;
	}

	/**
	 * Insert that silently succeeds on duplicate key.
	 *
	 * Useful for idempotent event logs where a UNIQUE KEY guards against
	 * double-processing. Returns true if a new row was inserted, false if
	 * the row already existed.
	 *
	 * @return bool
	 */
	public function insert_ignore( string $table_suffix, array $data ): bool {
		$columns      = array_keys( $data );
		$placeholders = [];
		$values       = [];
		foreach ( $columns as $col ) {
			$placeholders[] = is_int( $data[ $col ] ) ? '%d'
				: ( is_float( $data[ $col ] ) ? '%f' : '%s' );
			$values[] = $data[ $col ];
		}

		$sql = sprintf(
			'INSERT IGNORE INTO %s (%s) VALUES (%s)',
			$this->table( $table_suffix ),
			implode( ',', array_map( static fn( $c ) => "`$c`", $columns ) ),
			implode( ',', $placeholders )
		);

		$prepared = $this->wpdb->prepare( $sql, ...$values );
		$result   = $this->wpdb->query( $prepared );

		return ( false !== $result ) && ( (int) $this->wpdb->rows_affected === 1 );
	}

	/**
	 * Update rows matching $where with $data.
	 *
	 * @return int|false Number of rows updated, or false on failure.
	 */
	public function update( string $table_suffix, array $data, array $where ) {
		return $this->wpdb->update( $this->table( $table_suffix ), $data, $where );
	}

	/**
	 * Delete rows matching $where.
	 */
	public function delete( string $table_suffix, array $where ) {
		return $this->wpdb->delete( $this->table( $table_suffix ), $where );
	}
}
