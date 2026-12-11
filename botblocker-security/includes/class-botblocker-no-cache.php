<?php
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

final class BotBlockerNoCache {

	public static function apply(): void {
		self::defineConstants();
		self::registerWpfcFilter();
		self::registerWpRocketFilter();
	}

	public static function defineConstants(): void {
		// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
		if ( ! defined( 'DONOTCACHEOBJECT' ) ) {
			define( 'DONOTCACHEOBJECT', true );
		}
		if ( ! defined( 'DONOTCACHEDB' ) ) {
			define( 'DONOTCACHEDB', true );
		}
		// phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound
	}

	public static function registerWpfcFilter(): void {
		if ( defined( 'BBCS_WPFC_COMPAT' ) ) {
			return;
		}
		define( 'BBCS_WPFC_COMPAT', true );

		add_filter( 'wpfc_buffer_callback_filter', array( self::class, 'filterWpfcBuffer' ), 1, 2 );
	}

	public static function filterWpfcBuffer( $buffer, $type = '' ) {
		// Returning '' is only safe for the "html"/"cache" page paths;
		// for asset types (css, js, ...) WPFC writes it to disk as-is.
		if ( 'html' !== $type && 'cache' !== $type ) {
			return $buffer;
		}
		if ( defined( 'DONOTCACHEPAGE' ) && DONOTCACHEPAGE ) {
			return '';
		}
		return $buffer;
	}

	public static function registerWpRocketFilter(): void {
		if ( defined( 'BBCS_WPROCKET_COMPAT' ) ) {
			return;
		}
		define( 'BBCS_WPROCKET_COMPAT', true );

		add_filter( 'do_rocket_generate_caching_files', '__return_false', PHP_INT_MAX );
	}
}
