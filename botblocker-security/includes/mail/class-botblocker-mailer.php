<?php
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

if ( ! class_exists( 'BotBlockerDirection' ) ) {
	require_once dirname( __DIR__ ) . '/class-botblocker-direction.php';
}

class BotBlockerMailer {

	public static function getEmail( $user_id ): string {
		$user = get_userdata( $user_id );
		if ( $user ) {
			return $user->user_email;
		} else {
			return '';
		}
	}

	public static function getDisableUrl(): string {
		$BBCS = BotBlocker::getInstance();
		return BotBlockerMultisite::getCurrentSiteUrl() . '/?' . $BBCS->settings->secret_botblocker_get_param . '=' . $BBCS->action_disable; //BBCS-MULTISITE
	}

	public static function getOffUrl(): string {
		$BBCS = BotBlocker::getInstance();
		return BotBlockerMultisite::getCurrentSiteUrl() . '/?' . $BBCS->settings->secret_botblocker_get_param . '=' . $BBCS->action_off; //BBCS-MULTISITE
	}

	public static function getOnUrl(): string {
		$BBCS = BotBlocker::getInstance();
		return BotBlockerMultisite::getCurrentSiteUrl() . '/?' . $BBCS->settings->secret_botblocker_get_param . '=' . $BBCS->action_on; //BBCS-MULTISITE
	}

	public static function sendAdminLinks(): bool {
		$admin_email = BotBlockerInstall::getCloudAPIEmail();
		if ( empty( $admin_email ) ) {
			return false;
		}

		$disable_url = self::getDisableUrl();
		$off_url     = self::getOffUrl();
		$on_url      = self::getOnUrl();

		$subject = __( 'BotBlocker Management Links', 'botblocker-security' );

		$bbcs_direction = BotBlockerDirection::mail();
		$bbcs_links     = array(
			array( __( 'Temporary Disable:', 'botblocker-security' ), __( 'You can temporarily disable BotBlocker for the current request. Add this parameter to any site URL:', 'botblocker-security' ), $disable_url ),
			array( __( 'Turn Off BotBlocker:', 'botblocker-security' ), __( 'Use this link to permanently disable BotBlocker:', 'botblocker-security' ), $off_url ),
			array( __( 'Turn On BotBlocker:', 'botblocker-security' ), __( 'Use this link to enable BotBlocker again:', 'botblocker-security' ), $on_url ),
		);
		$bbcs_items     = '';
		foreach ( $bbcs_links as $bbcs_link ) {
			$bbcs_items .= '<li><b>' . esc_html( $bbcs_link[0] ) . '</b> ' . esc_html( $bbcs_link[1] ) . ' <br><a href="' . esc_url( $bbcs_link[2] ) . '">' . esc_html( $bbcs_link[2] ) . '</a></li>';
		}

		$message = '<html dir="' . esc_attr( $bbcs_direction['dir'] ) . '" lang="' . esc_attr( $bbcs_direction['lang'] ) . '">'
			. '<head><title>' . esc_html__( 'Manage BotBlocker Settings', 'botblocker-security' ) . '</title></head>'
			. '<body>'
			. '<p>' . esc_html__( 'Hello,', 'botblocker-security' ) . '</p>'
			. '<p>' . esc_html__( 'Below are the links to manage the BotBlocker settings on your site:', 'botblocker-security' ) . '</p>'
			. '<ul>' . $bbcs_items . '</ul>'
			. self::signature()
			. '</body></html>';

		$headers = array(
			'Content-Type: text/html; charset=UTF-8',
			'From: BotBlocker <no-reply@' . wp_parse_url( BotBlockerMultisite::getCurrentSiteUrl(), PHP_URL_HOST ) . '>', //BBCS-MULTISITE
		);

		return wp_mail( $admin_email, $subject, $message, $headers );
	}

	public static function sendExpirationEmail( string $message, bool $expired = false ): bool {
		$admin_email = BotBlockerInstall::getCloudAPIEmail();
		if ( empty( $admin_email ) ) {
			return false;
		}

		$transient_key = 'bbcs_email_sent_' . md5( $message . ( $expired ? '1' : '0' ) );

		// Store a Unix timestamp so we can manually verify the 24-hour window even
		// when a persistent object cache (Redis/Memcached) ignores the transient TTL.
		$cached_at = get_transient( $transient_key );
		if ( $cached_at !== false && ( time() - (int) $cached_at ) < DAY_IN_SECONDS ) {
			return false;
		}

		if ( $expired ) {
			$subject = __( 'Your BotBlocker Cloud API connection has Expired', 'botblocker-security' );
		} else {
			$subject = __( 'Your BotBlocker Cloud API connection is Expiring Soon', 'botblocker-security' );
		}
		$bbcs_direction = BotBlockerDirection::mail();
		$message        = '<html dir="' . esc_attr( $bbcs_direction['dir'] ) . '" lang="' . esc_attr( $bbcs_direction['lang'] ) . '">'
			. '<head><title>' . esc_html__( 'BotBlocker Cloud API Connection Expiration Notice', 'botblocker-security' ) . '</title></head>'
			. '<body>'
			. '<p>' . esc_html__( 'Hello,', 'botblocker-security' ) . '</p>'
			. '<p>' . esc_html( $message ) . '</p>'
			. self::signature()
			. '</body></html>';

		$headers = array(
			'Content-Type: text/html; charset=UTF-8',
			'From: BotBlocker <no-reply@' . wp_parse_url( BotBlockerMultisite::getCurrentSiteUrl(), PHP_URL_HOST ) . '>', //BBCS-MULTISITE
		);

		$email_sent = wp_mail( $admin_email, $subject, $message, $headers );

		if ( $email_sent ) {
			set_transient( $transient_key, time(), DAY_IN_SECONDS );
		}

		return $email_sent;
	}

	private static function signature(): string {
		return '<p>' . esc_html__( 'Best regards,', 'botblocker-security' ) . '</p><p>' . esc_html__( 'BotBlocker Team', 'botblocker-security' ) . '</p>';
	}
}
