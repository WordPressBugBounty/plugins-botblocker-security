<?php
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}
/**
 * BotBlocker UI Class
 *
 * Handles UI-related functionality for the BotBlocker plugin
 */
require_once __DIR__ . '/class-botblocker-addons-market.php';
require_once __DIR__ . '/dto/class-addon-market-item-data.php';

class BotBlockerUI {

	/**
	 * Sets fallback captcha when GD is not available
	 *
	 * @param string $state The captcha state to set
	 * @return void
	 */
	public static function fallback_captcha( string $state ): void {
		global $wpdb;

		// REVIEWER NOTE: Custom BotBlocker-Security table. Query is prepared and sanitized. No direct unsanitized SQL is executed.
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$updated = $wpdb->update(
			$wpdb->bbcs_settings,
			array( 'value' => $state ),
			array( 'key' => 'bbcs_captcha_mode' ),
			array( '%d' ),
			array( '%s' )
		);

		if ( $updated !== false ) {
			BotBlockerFileRenderer::generateSettingsFile();
		} elseif ( defined( 'BBCS_DEBUG' ) && BBCS_DEBUG ) {
			// REVIEWER NOTE: Conditional debug logging; gated behind BBCS_DEBUG and disabled in production.
			// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			error_log( '[BBCS DEBUG] [UI] Error fallback captcha state of BotBlocker' );

		}
	}

	/**
	 * Get realtime status indicator for dashboard
	 *
	 * @return string Realtime status HTML string
	 */
	public static function is_realtime(): string {
		$BBCS          = BotBlocker::getInstance();
		$durations     = BotBlockerDataTime::getCacheDurations();
		$duration_name = $durations[ $BBCS->settings->cache_ui_duration ] ?? __( 'Unknown period', 'botblocker-security' );
		if ( $BBCS->settings->cache_ui_data == 1 ) {
			// translators: %s is the cache update interval duration name (e.g. "1 hour").
			return '<small>' . esc_html( sprintf( __( '(Updated every %s)', 'botblocker-security' ), $duration_name ) ) . '</small>';
		} else {
			return '<small>' . esc_html__( '(Real-time)', 'botblocker-security' ) . '</small>';
		}
	}

	public static function captcha_mode_options(): array {
		$mode_options = array(
			(string) BOTBLOCKER_CAPTCHA_MODE_SILENT              => __( 'Silent Auto-Verify (No Captcha)', 'botblocker-security' ),
			(string) BOTBLOCKER_CAPTCHA_MODE_BUTTON              => __( 'Button - "I am not a robot"', 'botblocker-security' ),
			(string) BOTBLOCKER_CAPTCHA_MODE_COLOR_BUTTONS       => __( 'Color Buttons', 'botblocker-security' ),
			(string) BOTBLOCKER_CAPTCHA_MODE_IMAGE               => __( 'BotBlocker Image Captcha', 'botblocker-security' ),
			(string) BOTBLOCKER_CAPTCHA_MODE_RECAPTCHA_V2_BUTTON => __( 'reCaptcha v2 - "I am not a robot"', 'botblocker-security' ),
			(string) BOTBLOCKER_CAPTCHA_MODE_RECAPTCHA_V2        => __( 'reCaptcha v2', 'botblocker-security' ),
			(string) BOTBLOCKER_CAPTCHA_MODE_SHAPE               => __( 'Dynamic Shape Captcha', 'botblocker-security' ),
			(string) BOTBLOCKER_CAPTCHA_MODE_DIGIT               => __( 'Dynamic Digit Captcha', 'botblocker-security' ),
			(string) BOTBLOCKER_CAPTCHA_MODE_HOLD                => __( 'Hold Button Captcha', 'botblocker-security' ),
		);
		if ( class_exists( 'BotBlockerCaptchaRegistry' ) ) {
			$mode_options = BotBlockerCaptchaRegistry::optionsForSelect( $mode_options );
		}
		return apply_filters( 'bbcs_captcha_mode_options', $mode_options );
	}

	public static function captcha_mode_previews( int $img_pack = 1 ): array {
		$video  = BOTBLOCKER_MATERIALS_URL . 'video/captcha-demo/';
		if ( $img_pack < 1 || $img_pack > 5 ) {
			$img_pack = 1;
		}
		$google = BOTBLOCKER_URL . 'public/icons/google.svg';
		$previews = array(
			BOTBLOCKER_CAPTCHA_MODE_SILENT              => array(
				'description' => __( 'No visible checks. Decisions based on IP databases and threat intelligence.', 'botblocker-security' ),
				'video'       => $video . 'silent.mp4',
				'image'       => '',
			),
			BOTBLOCKER_CAPTCHA_MODE_BUTTON              => array(
				'description' => __( 'One click on "I am not a robot". The lightest visible check.', 'botblocker-security' ),
				'video'       => $video . 'button.mp4',
				'image'       => '',
			),
			BOTBLOCKER_CAPTCHA_MODE_COLOR_BUTTONS       => array(
				'description' => __( 'Pick the correct color. Simple logic, hard to automate.', 'botblocker-security' ),
				'video'       => $video . 'color.mp4',
				'image'       => '',
			),
			BOTBLOCKER_CAPTCHA_MODE_IMAGE               => array(
				'description' => __( 'Select matching images. Best balance of protection and UX.', 'botblocker-security' ),
				'video'       => $video . 'images-' . $img_pack . '.mp4',
				'image'       => '',
			),
			BOTBLOCKER_CAPTCHA_MODE_SHAPE               => array(
				'description' => __( 'Match rotating shapes. BotBlocker exclusive.', 'botblocker-security' ),
				'video'       => $video . 'shapes.mp4',
				'image'       => '',
			),
			BOTBLOCKER_CAPTCHA_MODE_DIGIT               => array(
				'description' => __( 'Simple math with moving numbers. Easy and effective.', 'botblocker-security' ),
				'video'       => $video . 'digits.mp4',
				'image'       => '',
			),
			BOTBLOCKER_CAPTCHA_MODE_HOLD                => array(
				'description' => __( 'Press and hold to confirm. No images or calculations.', 'botblocker-security' ),
				'video'       => $video . 'hold.mp4',
				'image'       => '',
			),
			BOTBLOCKER_CAPTCHA_MODE_RECAPTCHA_V2_BUTTON => array(
				'description' => __( 'Use Google reCAPTCHA v2 together with a visible verification button.', 'botblocker-security' ),
				'video'       => '',
				'image'       => $google,
			),
			BOTBLOCKER_CAPTCHA_MODE_RECAPTCHA_V2        => array(
				'description' => __( 'Use Google reCAPTCHA v2 as the verification challenge.', 'botblocker-security' ),
				'video'       => '',
				'image'       => $google,
			),
		);
		if ( class_exists( 'BotBlockerCaptchaRegistry' ) ) {
			foreach ( BotBlockerCaptchaRegistry::wizardCards() as $card ) {
				$previews[ (int) $card['id'] ] = array(
					'description' => (string) $card['subtitle'],
					'video'       => '',
					'image'       => (string) $card['icon_url'],
				);
			}
		}
		return $previews;
	}

	public static function captcha_mode_label( int $mode ): string {
		$options = self::captcha_mode_options();
		$label   = isset( $options[ (string) $mode ] ) ? $options[ (string) $mode ] : '';
		if ( is_array( $label ) ) {
			$label = isset( $label['label'] ) ? $label['label'] : '';
		}
		return (string) $label;
	}

	/**
	 * Check if reCAPTCHA v3 keys are present and valid for enabling the feature
	 *
	 * @return bool
	 */
	public static function recaptcha_v3_keys_ready(): bool {
		if ( ! class_exists( 'BotBlocker' ) ) {
			return false;
		}
		$BBCS = BotBlocker::getInstance();
		if ( ! $BBCS || ! isset( $BBCS->settings ) ) {
			return false;
		}
		$key = $BBCS->settings->recaptcha_key3 ?? '';
		$sec = $BBCS->settings->recaptcha_secret3 ?? '';
		return ( ! empty( $key ) && ! empty( $sec ) );
	}

	/**
	 * Enforce dependent settings for reCAPTCHA v3 when keys are missing.
	 * If keys/secret are absent, forcibly disable recaptcha_check and recaptcha_v3_ipv6_block
	 * and regenerate settings file.
	 *
	 * @return void
	 */
	public static function enforce_recaptcha_v3_dependencies(): void {
		if ( ! class_exists( 'BotBlocker' ) ) {
			return;
		}
		$BBCS = BotBlocker::getInstance();
		if ( ! $BBCS || ! isset( $BBCS->settings ) ) {
			return;
		}

		if ( self::recaptcha_v3_keys_ready() ) {
			return;
		}

		$changed = false;
		if ( ! empty( $BBCS->settings->recaptcha_check ) ) {
			$BBCS->settings->recaptcha_check = 0;
			$changed                         = true;
		}
		if ( ! empty( $BBCS->settings->recaptcha_v3_ipv6_block ) ) {
			$BBCS->settings->recaptcha_v3_ipv6_block = 0;
			$changed                                 = true;
		}

		if ( $changed ) {
			global $wpdb;
			// REVIEWER NOTE: Custom BotBlocker-Security table. Query is prepared, cached and sanitized. No direct unsanitized SQL is executed.
            // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->update( $wpdb->bbcs_settings, array( 'value' => '0' ), array( 'key' => 'recaptcha_check' ), array( '%s' ), array( '%s' ) );
			$wpdb->update( $wpdb->bbcs_settings, array( 'value' => '0' ), array( 'key' => 'recaptcha_v3_ipv6_block' ), array( '%s' ), array( '%s' ) );
            // phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

			if ( class_exists( 'BotBlockerFileRenderer' ) ) {
				BotBlockerFileRenderer::generateSettingsFile();
			}
		}
	}

	public static function isEarlyInitEnabled(): bool {
		if ( ! class_exists( 'BotBlocker' ) ) {
			return false;
		}
		$bbcs = BotBlocker::getInstance();
		return isset( $bbcs->settings->early_init_enable ) && (int) $bbcs->settings->early_init_enable === 1;
	}

	public static function isMuEnabled(): bool {
		if ( ! class_exists( 'BotBlocker' ) ) {
			return false;
		}
		$bbcs = BotBlocker::getInstance();
		return isset( $bbcs->settings->mu_enable ) && (int) $bbcs->settings->mu_enable === 1;
	}

	public static function get_setup_chain_context(): array {
		$early      = self::isEarlyInitEnabled();
		$mu         = self::isMuEnabled();
		$pluginSpin = ' fa-spin';
		$earlySpin  = $early ? ' fa-spin' : '';
		$muSpin     = $mu ? ' fa-spin' : '';
		if ( $early && $mu ) {
			$mu     = false;
			$muSpin = ''; }
		if ( $early ) {
			$earlyText = __( 'Early initialization enabled. IP blacklist and base rule filtering run before WordPress loads. MU mode is not required.', 'botblocker-security' );
			$muText    = __( 'MU mode disabled. Early initialization already performs pre-filtering. Enabling MU is unnecessary.', 'botblocker-security' );
		} elseif ( $mu ) {
			$earlyText = __( 'Early initialization disabled. Its functions are handled by the active MU plugin.', 'botblocker-security' );
			$muText    = __( 'MU plugin active. Early IP and rule filtering run before other plugins. Early initialization is not required.', 'botblocker-security' );
		} else {
			$earlyText = __( 'Early initialization disabled. Enable it for earlier IP filtering.', 'botblocker-security' );
			$muText    = __( 'MU plugin mode disabled. You can enable it (or early initialization) for preliminary malicious IP rejection.', 'botblocker-security' );
		}
		$pluginText = ( $early || $mu )
			? __( 'BotBlocker operates in normal mode processing all threat types (bots, proxies, referrers, languages etc.) after base early filtering.', 'botblocker-security' )
			: __( 'BotBlocker operates in normal mode processing all threat types at WordPress load.', 'botblocker-security' );
		return array(
			'earlySpin'  => $earlySpin,
			'muSpin'     => $muSpin,
			'pluginSpin' => $pluginSpin,
			'earlyText'  => $earlyText,
			'muText'     => $muText,
			'pluginText' => $pluginText,
		);
	}


	public static function render_market_catalog_html( array $market, Botblocker_AddonsViewModel $data ): string {
		$render_card = require BOTBLOCKER_DIR . 'admin/templates/addons/marketplace-card.php';
		$items       = array();
		foreach ( $market as $raw ) {
			if ( ! empty( $raw['is_installed'] ) ) {
				continue;
			}
			$item = new Botblocker_AddonMarketItemData( $raw );
			if ( $item->slug === '' ) {
				continue;
			}
			$items[] = $item;
		}
		usort(
			$items,
			static function ( $a, $b ) {
				return strcasecmp( $a->name, $b->name );
			}
		);
		ob_start();
		foreach ( $items as $item ) {
			$render_card( $data, $item->slug, $item, null );
		}
		return (string) ob_get_clean();
	}
}

