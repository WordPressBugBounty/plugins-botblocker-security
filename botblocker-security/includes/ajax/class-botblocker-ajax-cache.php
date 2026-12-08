<?php
declare(strict_types=1);
if ( ! defined( 'ABSPATH' ) ) {
	exit; }

class BotBlockerAjaxCache {

	public static function handleToggleRedisMemcached(): void {
		check_ajax_referer( 'botblocker_nonce', 'nonce' );
		if ( ! current_user_can( BotBlockerMultisite::canManage() ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized.', 'botblocker-security' ) ) );
		}

		if ( ! isset( $_POST['redis_enable'], $_POST['memcached_enable'] ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid request.', 'botblocker-security' ) ) );
		}

		$requested = array();
		foreach ( BotBlockerCache::BACKEND_FLAGS as $flag ) {
			if ( isset( $_POST[ $flag ] ) ) {
				if ( ! is_string( $_POST[ $flag ] ) ) {
					wp_send_json_error( array( 'message' => __( 'Invalid request.', 'botblocker-security' ) ) );
				}
				$requested[ $flag ] = (int) sanitize_text_field( wp_unslash( $_POST[ $flag ] ) );
			}
		}

		$selection = BotBlockerCache::applyBackendSelection( $requested );
		if ( ! $selection['saved'] ) {
			wp_send_json_error( array( 'message' => $selection['warning'] ) );
		}

		BotBlockerFileRenderer::generateSettingsFile();
		BotBlockerCache::flush();
		BotBlockerCache::resetHealthTransients();

		$response = array( 'final_state' => $selection['backends'] );
		if ( $selection['warning'] !== '' ) {
			$response['message'] = $selection['warning'];
			$response['error']   = $selection['error'];
			wp_send_json_error( $response );
		}

		$response['message'] = __( 'Success!', 'botblocker-security' );
		wp_send_json_success( $response );
	}

	public static function handleSwitchPtrCacheInDb(): void {
		$bbcs_action = 'cache_switch_ptr';
		if ( defined( 'BBCS_DEBUG' ) && BBCS_DEBUG ) {
			// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- guarded by BBCS_DEBUG
			error_log( '[BBCS DEBUG] [AJAX] ' . $bbcs_action . ' called' );
		}
		check_ajax_referer( 'botblocker_nonce', 'nonce' );
		if ( defined( 'BBCS_DEBUG' ) && BBCS_DEBUG ) {
			// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- guarded by BBCS_DEBUG
			error_log( '[BBCS DEBUG] [AJAX] ' . $bbcs_action . ' nonce check passed' );
		}
		if ( ! current_user_can( BotBlockerMultisite::canManage() ) ) {
			if ( defined( 'BBCS_DEBUG' ) && BBCS_DEBUG ) {
				// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- guarded by BBCS_DEBUG
				error_log( '[BBCS DEBUG] [AJAX] ' . $bbcs_action . ' cap check FAILED' );
			}
			wp_send_json_error( array( 'message' => __( 'Unauthorized.', 'botblocker-security' ) ) ); }
		if ( defined( 'BBCS_DEBUG' ) && BBCS_DEBUG ) {
			// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- guarded by BBCS_DEBUG
			error_log( '[BBCS DEBUG] [AJAX] ' . $bbcs_action . ' cap check passed' );
		}

		global $wpdb;

		if ( ! isset( $_POST['ptr_cache_in_db'] ) ) {
			if ( defined( 'BBCS_DEBUG' ) && BBCS_DEBUG ) {
				// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- guarded by BBCS_DEBUG
				error_log( '[BBCS DEBUG] [AJAX] ' . $bbcs_action . ' missing POST params' );
			}
			wp_send_json_error( array( 'message' => __( 'Invalid request.', 'botblocker-security' ) ) );
		}

		$ptr_cache_in_db = intval( wp_unslash( $_POST['ptr_cache_in_db'] ) );
		if ( defined( 'BBCS_DEBUG' ) && BBCS_DEBUG ) {
			// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- guarded by BBCS_DEBUG
			error_log( '[BBCS DEBUG] [AJAX] ' . $bbcs_action . ' ptr_cache_in_db=' . $ptr_cache_in_db );
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->update( $wpdb->bbcs_settings, array( 'value' => $ptr_cache_in_db ), array( 'key' => 'ptr_cache_in_db' ) );
		if ( defined( 'BBCS_DEBUG' ) && BBCS_DEBUG ) {
			// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- guarded by BBCS_DEBUG
			error_log( '[BBCS DEBUG] [AJAX] ' . $bbcs_action . ' DB update done' );
		}

		BotBlockerFileRenderer::generateSettingsFile();
		if ( defined( 'BBCS_DEBUG' ) && BBCS_DEBUG ) {
			// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- guarded by BBCS_DEBUG
			error_log( '[BBCS DEBUG] [AJAX] ' . $bbcs_action . ' settings file generated' );
		}
		BotBlockerCache::flush();
		if ( defined( 'BBCS_DEBUG' ) && BBCS_DEBUG ) {
			// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- guarded by BBCS_DEBUG
			error_log( '[BBCS DEBUG] [AJAX] ' . $bbcs_action . ' cache flushed, sending success' );
		}

		wp_send_json_success( array( 'message' => __( 'Success!', 'botblocker-security' ) ) );
	}

	public static function handleSwitchUiCacheInDb(): void {
		$bbcs_action = 'cache_switch_ui';
		if ( defined( 'BBCS_DEBUG' ) && BBCS_DEBUG ) {
			// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			error_log( '[BBCS DEBUG] [AJAX] ' . $bbcs_action . ' called' );
		}
		check_ajax_referer( 'botblocker_nonce', 'nonce' );
		if ( ! current_user_can( BotBlockerMultisite::canManage() ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized.', 'botblocker-security' ) ) );
		}

		global $wpdb;

		if ( ! isset( $_POST['cache_ui_data'] ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid request.', 'botblocker-security' ) ) );
		}

		$cache_ui_data = intval( wp_unslash( $_POST['cache_ui_data'] ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->update( $wpdb->bbcs_settings, array( 'value' => $cache_ui_data ), array( 'key' => 'cache_ui_data' ) );

		BotBlockerFileRenderer::generateSettingsFile();
		BotBlockerCache::flush();

		wp_send_json_success( array( 'message' => __( 'Success!', 'botblocker-security' ) ) );
	}
}
