<?php
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

/**
 * Locale-to-text-direction resolver shared by the shield pages, 2FA, mail and
 * the WordPress early layers.
 */
final class BotBlockerDirection {

	public const DIRECTION_LTR = 'ltr';
	public const DIRECTION_RTL = 'rtl';

	public const RTL_LOCALES = array(
		'ar',
		'arc',
		'arq',
		'ary',
		'arz',
		'azb',
		'bcc',
		'bgn',
		'ckb',
		'dv',
		'fa',
		'haz',
		'he',
		'ks',
		'nqo',
		'ps',
		'sd',
		'skr',
		'snd',
		'ug',
		'ur',
		'yi',
	);

	public static function rtlLocales(): array {
		$locales = self::RTL_LOCALES;
		if ( function_exists( 'apply_filters' ) ) {
			$filtered = apply_filters( 'bbcs_rtl_locales', $locales );
			if ( is_array( $filtered ) ) {
				$locales = $filtered;
			}
		}
		return $locales;
	}

	public static function primaryLanguage( string $locale ): string {
		$locale = strtolower( trim( str_replace( '-', '_', $locale ) ) );
		if ( '' === $locale ) {
			return '';
		}
		$parts = explode( '_', $locale );
		return (string) $parts[0];
	}

	public static function isRtlLocale( string $locale ): bool {
		$primary = self::primaryLanguage( $locale );
		if ( '' === $primary ) {
			return false;
		}
		foreach ( self::rtlLocales() as $rtl_locale ) {
			if ( self::primaryLanguage( (string) $rtl_locale ) === $primary ) {
				return true;
			}
		}
		return false;
	}

	public static function directionForLocale( string $locale ): string {
		return self::isRtlLocale( $locale ) ? self::DIRECTION_RTL : self::DIRECTION_LTR;
	}

	public static function htmlLang( string $locale ): string {
		$locale = trim( $locale );
		if ( '' === $locale ) {
			return 'en';
		}
		return str_replace( '_', '-', $locale );
	}

	public static function currentLocale( string $context = 'front' ): string {
		if ( 'admin' === $context && function_exists( 'get_user_locale' ) ) {
			return (string) get_user_locale();
		}
		if ( function_exists( 'determine_locale' ) ) {
			return (string) determine_locale();
		}
		if ( function_exists( 'get_locale' ) ) {
			return (string) get_locale();
		}
		return '';
	}

	public static function isRtl( string $context = 'front' ): bool {
		return self::isRtlLocale( self::currentLocale( $context ) );
	}

	public static function direction( string $context = 'front' ): string {
		return self::isRtl( $context ) ? self::DIRECTION_RTL : self::DIRECTION_LTR;
	}

	/**
	 * Shield pages: FULL mode renders plain English, so its direction is
	 * intentionally LTR; FRONTEND mode mirrors with the visitor locale.
	 *
	 * @return array{dir:string,lang:string}
	 */
	public static function barrier( int $secure_mode, string $locale = '' ): array {
		if ( 2 === $secure_mode ) {
			return array(
				'dir'  => self::DIRECTION_LTR,
				'lang' => 'en',
			);
		}
		if ( '' === $locale ) {
			$locale = self::currentLocale( 'front' );
			// Shield copy is translated with the visitor's preferred language.
			if ( isset( $_COOKIE['bbcs_preferred_language'] ) ) {
				$preferred = preg_replace( '/[^a-zA-Z0-9_.-]/', '', sanitize_text_field( wp_unslash( (string) $_COOKIE['bbcs_preferred_language'] ) ) );
				if ( '' !== $preferred ) {
					$locale = $preferred;
				}
			}
		}
		return array(
			'dir'  => self::directionForLocale( $locale ),
			'lang' => self::htmlLang( $locale ),
		);
	}

	/**
	 * Email markup: direction follows the recipient/site locale.
	 *
	 * @return array{dir:string,lang:string}
	 */
	public static function mail(): array {
		$locale = function_exists( 'get_locale' ) ? (string) get_locale() : '';
		return array(
			'dir'  => self::directionForLocale( $locale ),
			'lang' => self::htmlLang( $locale ),
		);
	}
}
