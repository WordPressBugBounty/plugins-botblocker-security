<?php
declare(strict_types=1);
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class BotBlockerLock {

	public static function acquire( string $name, int $ttl ): ?string {
		global $wpdb;

		$token = wp_generate_password( 20, false );
		$value = ( time() + $ttl ) . '|' . $token;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$inserted = $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO `{$wpdb->options}` (option_name, option_value, autoload) VALUES (%s, %s, 'no')", $name, $value ) );

		if ( 1 === $inserted ) {
			self::clearCache( $name );
			return $token;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$current = $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM `{$wpdb->options}` WHERE option_name = %s", $name ) );

		if ( null === $current ) {
			return null;
		}

		if ( (int) $current > time() ) {
			return null;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$updated = $wpdb->query( $wpdb->prepare( "UPDATE `{$wpdb->options}` SET option_value = %s WHERE option_name = %s AND option_value = %s", $value, $name, $current ) );

		if ( 1 === $updated ) {
			self::clearCache( $name );
			return $token;
		}

		return null;
	}

	public static function refresh( string $name, string $token, int $ttl ): bool {
		global $wpdb;

		if ( '' === $token ) {
			return false;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$current = $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM `{$wpdb->options}` WHERE option_name = %s", $name ) );

		if ( null === $current ) {
			return false;
		}

		$parts         = explode( '|', (string) $current, 2 );
		$current_token = isset( $parts[1] ) ? $parts[1] : '';

		if ( $current_token !== $token ) {
			return false;
		}

		$value = ( time() + $ttl ) . '|' . $token;
		if ( $value === $current ) {
			return true;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$updated = $wpdb->query( $wpdb->prepare( "UPDATE `{$wpdb->options}` SET option_value = %s WHERE option_name = %s AND option_value = %s", $value, $name, $current ) );

		if ( 1 === $updated ) {
			self::clearCache( $name );
			return true;
		}

		return false;
	}

	public static function release( string $name, string $token ): void {
		global $wpdb;

		if ( '' === $token ) {
			return;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query( $wpdb->prepare( "DELETE FROM `{$wpdb->options}` WHERE option_name = %s AND option_value LIKE %s", $name, '%' . $wpdb->esc_like( '|' . $token ) ) );

		self::clearCache( $name );
	}

	private static function clearCache( string $name ): void {
		wp_cache_delete( $name, 'options' );

		$notoptions = wp_cache_get( 'notoptions', 'options' );

		if ( is_array( $notoptions ) && isset( $notoptions[ $name ] ) ) {
			unset( $notoptions[ $name ] );
			wp_cache_set( 'notoptions', $notoptions, 'options' );
		}
	}
}
