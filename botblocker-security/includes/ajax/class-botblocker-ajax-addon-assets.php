<?php
declare(strict_types=1);
if ( ! defined( 'ABSPATH' ) ) {
	exit; }

class BotBlockerAjaxAddonAssets {

	public const ACTION = 'bbcs_addon_asset';

	private const ALLOWED_EXTENSIONS = array(
		'js', 'mjs', 'css', 'svg', 'png', 'jpg', 'jpeg', 'gif', 'webp', 'avif', 'ico',
		'woff', 'woff2', 'ttf', 'otf', 'eot', 'map',
	);

	public static function url( string $slug, string $relative ): string {
		return add_query_arg(
			array(
				'action' => self::ACTION,
				'addon'  => $slug,
				'file'   => $relative,
			),
			admin_url( 'admin-ajax.php' )
		);
	}

	public static function resolveAsset( string $slug, string $relative ): array {
		$slug     = sanitize_key( $slug );
		$relative = BotBlockerAddons::safeRelativePath( $relative );

		if ( $slug === '' || $relative === '' ) {
			return array( 'status' => 400 );
		}

		$extension = strtolower( pathinfo( $relative, PATHINFO_EXTENSION ) );
		$mime      = self::mimeType( $extension );
		if ( $mime === '' || ! in_array( $extension, self::ALLOWED_EXTENSIONS, true ) ) {
			return array( 'status' => 403 );
		}

		$addons = BotBlockerAddons::scanAll();
		if ( empty( $addons[ $slug ]['base'] ) ) {
			return array( 'status' => 404 );
		}

		$base = realpath( $addons[ $slug ]['base'] );
		if ( $base === false || ! is_dir( $base ) ) {
			return array( 'status' => 404 );
		}

		$path = realpath( trailingslashit( $base ) . $relative );
		if ( $path === false || ! is_file( $path ) || ! is_readable( $path ) ) {
			return array( 'status' => 404 );
		}

		$base_norm = trailingslashit( wp_normalize_path( $base ) );
		$path_norm = wp_normalize_path( $path );
		if ( strpos( $path_norm, $base_norm ) !== 0 ) {
			return array( 'status' => 403 );
		}

		return array(
			'path'   => $path,
			'mime'   => $mime,
			'size'   => (int) filesize( $path ),
			'status' => 200,
		);
	}

	public static function handleAsset(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- public static asset endpoint, no state change.
		$slug     = isset( $_GET['addon'] ) ? sanitize_key( wp_unslash( $_GET['addon'] ) ) : '';
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- resolveAsset() normalizes the path and confines it to the add-on directory.
		$relative = isset( $_GET['file'] ) && is_string( $_GET['file'] ) ? wp_unslash( $_GET['file'] ) : '';
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		$asset = self::resolveAsset( $slug, $relative );
		if ( empty( $asset['path'] ) ) {
			if ( ! headers_sent() ) {
				status_header( isset( $asset['status'] ) ? (int) $asset['status'] : 404 );
				nocache_headers();
				header( 'Content-Type: text/plain; charset=utf-8' );
			}
			self::terminate();
			return;
		}

		if ( ! headers_sent() ) {
			header( 'Content-Type: ' . $asset['mime'] );
			header( 'Content-Length: ' . $asset['size'] );
			header( 'X-Content-Type-Options: nosniff' );
			header( 'X-Robots-Tag: noindex, nofollow' );
			header( 'Cache-Control: public, max-age=3600' );
			if ( $asset['mime'] === 'image/svg+xml' ) {
				header( "Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; sandbox" );
			}
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile -- streams a validated static file.
		readfile( $asset['path'] );
		self::terminate();
	}

	private static function mimeType( string $extension ): string {
		$map = array(
			'js'          => 'application/javascript; charset=utf-8',
			'mjs'         => 'application/javascript; charset=utf-8',
			'css'         => 'text/css; charset=utf-8',
			'svg'         => 'image/svg+xml',
			'png'         => 'image/png',
			'jpg'         => 'image/jpeg',
			'jpeg'        => 'image/jpeg',
			'gif'         => 'image/gif',
			'webp'        => 'image/webp',
			'avif'        => 'image/avif',
			'ico'         => 'image/x-icon',
			'woff'        => 'font/woff',
			'woff2'       => 'font/woff2',
			'ttf'         => 'font/ttf',
			'otf'         => 'font/otf',
			'eot'         => 'application/vnd.ms-fontobject',
			'map'         => 'application/json; charset=utf-8',
		);

		return isset( $map[ $extension ] ) ? $map[ $extension ] : '';
	}

	private static function terminate(): void {
		if ( class_exists( 'BotBlocker' ) ) {
			BotBlocker::getInstance()->process_die_silent();
		}
	}
}
