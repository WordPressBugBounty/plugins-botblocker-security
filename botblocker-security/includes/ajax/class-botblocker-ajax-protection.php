<?php
declare(strict_types=1);
if ( ! defined( 'ABSPATH' ) ) {
	exit; }

class BotBlockerAjaxProtection {

	const SWITCHABLE = array( 'bbcs_rate_check_enabled', 'login_brutforce_enabled' );

	public static function handleSwitchProtectionSetting(): void {
		check_ajax_referer( 'botblocker_nonce', 'nonce' );
		if ( ! current_user_can( BotBlockerMultisite::canManage() ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized.', 'botblocker-security' ) ) );
		}

		$setting = isset( $_POST['setting'] ) ? sanitize_text_field( wp_unslash( $_POST['setting'] ) ) : '';
		if ( ! in_array( $setting, self::SWITCHABLE, true ) || ! isset( $_POST['value'] ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid request.', 'botblocker-security' ) ) );
		}

		$value = 0;
		if ( (int) sanitize_text_field( wp_unslash( $_POST['value'] ) ) === 1 ) {
			$value = 1;
		}

		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->replace( $wpdb->bbcs_settings, array( 'key' => $setting, 'value' => (string) $value ), array( '%s', '%s' ) );

		BotBlockerFileRenderer::generateSettingsFile();
		BotBlockerCache::flush();

		wp_send_json_success( array( 'message' => __( 'Success!', 'botblocker-security' ) ) );
	}
}
