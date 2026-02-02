<?php
/**
 * Transient-based caching layer for GitHub Markdown to HTML.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class GHMD_Cache {

	const PREFIX      = 'ghmd_';
	const DEFAULT_TTL = 3600;

	/**
	 * Build a transient key from components.
	 */
	public static function build_key( string $type, string $repo, string $branch, string $filepath = '' ): string {
		$raw = implode( '|', array( $repo, $branch, $filepath ) );
		return self::PREFIX . $type . '_' . md5( $raw );
	}

	/**
	 * Get a cached value.
	 *
	 * @return mixed|false
	 */
	public static function get( string $key ) {
		return get_transient( $key );
	}

	/**
	 * Set a cached value.
	 */
	public static function set( string $key, $value, int $ttl = self::DEFAULT_TTL ): bool {
		return set_transient( $key, $value, $ttl );
	}

	/**
	 * Delete a specific transient.
	 */
	public static function delete( string $key ): bool {
		return delete_transient( $key );
	}

	/**
	 * Flush all plugin transients.
	 *
	 * @return int Number of deleted rows.
	 */
	public static function flush_all(): int {
		global $wpdb;

		$count = $wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
				$wpdb->esc_like( '_transient_ghmd_' ) . '%',
				$wpdb->esc_like( '_transient_timeout_ghmd_' ) . '%'
			)
		);

		if ( function_exists( 'wp_cache_flush_group' ) ) {
			wp_cache_flush_group( 'transient' );
		}

		return (int) $count;
	}

	/**
	 * Get the configured TTL.
	 */
	public static function get_ttl(): int {
		$settings = get_option( 'ghmd_settings', array() );
		$ttl      = isset( $settings['cache_ttl'] ) ? absint( $settings['cache_ttl'] ) : self::DEFAULT_TTL;
		return max( $ttl, 60 );
	}
}
