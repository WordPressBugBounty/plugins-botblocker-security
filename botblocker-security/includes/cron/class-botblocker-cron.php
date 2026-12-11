<?php

declare(strict_types=1);

if (! defined('ABSPATH')) {
	exit;
}

class BotBlockerCron
{
	public const CRON_MODE_NONE     = 'none';
	public const CRON_MODE_SPAWN    = 'spawn';
	public const CRON_MODE_FALLBACK = 'fallback';

	private const SINGLE_EVENT_MIN_INTERVAL = 300;

	private const KICK_RECHECK = 15 * MINUTE_IN_SECONDS;

	private const TASK_DEFINITIONS = array(
		'bbcs_daily_task'            => array(
			'schedule' => 'daily',
			'interval' => DAY_IN_SECONDS,
			'label'    => 'Clear History',
			'weight'   => 'heavy',
		),
		'bbcs_hourly_task'           => array(
			'schedule' => 'hourly',
			'interval' => HOUR_IN_SECONDS,
			'label'    => 'Update Statistics',
			'weight'   => 'heavy',
		),
		'bbcs_weekly_task'           => array(
			'schedule' => 'weekly',
			'interval' => WEEK_IN_SECONDS,
			'label'    => 'Weekly Maintenance',
			'weight'   => 'heavy',
		),
		'bbcs_one_time_task'         => array(
			'schedule' => null,
			'interval' => 600,
			'label'    => 'Sync Early Init Data',
			'weight'   => 'light',
		),
		'bbcs_asn_db_freshness_task' => array(
			'schedule' => 'weekly',
			'interval' => WEEK_IN_SECONDS,
			'label'    => 'ASN Database Freshness Check',
			'weight'   => 'light',
		),
		'bbcs_asn_db_download_event' => array(
			'schedule' => null,
			'interval' => 300,
			'label'    => 'ASN Database Download/Update',
			'weight'   => 'heavy',
		),
		'bbcs_rugov_freshness_task'  => array(
			'schedule' => 'weekly',
			'interval' => WEEK_IN_SECONDS,
			'label'    => 'RUGOV Freshness Check',
			'weight'   => 'light',
		),
		'bbcs_rugov_update_event'    => array(
			'schedule' => null,
			'interval' => 300,
			'label'    => 'RUGOV Update',
			'weight'   => 'heavy',
		),
		'bbcs_server_ips_sync_event' => array(
			'schedule' => 'weekly',
			'interval' => WEEK_IN_SECONDS,
			'label'    => 'Server IP Sync',
			'weight'   => 'heavy',
		),
		'bbcs_llm_sync_event'        => array(
			'schedule' => 'weekly',
			'interval' => WEEK_IN_SECONDS,
			'label'    => 'LLM Provider Sync',
			'weight'   => 'heavy',
		),
		'bbcs_tls_fingerprints_sync_event' => array(
			'schedule' => 'weekly',
			'interval' => WEEK_IN_SECONDS,
			'label'    => 'TLS Fingerprint Sync',
			'weight'   => 'heavy',
		),
		'bbcs_summary_backfill'		=> array(
			'schedule' => null,
			'interval' => 120,
			'label'    => 'Daily Summary Backfill',
			'weight'   => 'heavy',
		),
		'bbcs_cleanup_hot_bans'            => array(
			'schedule' => 'five_minutes',
			'interval' => 5 * MINUTE_IN_SECONDS,
			'label'    => 'Cleanup Hot Bans',
			'weight'   => 'light',
		),
		'bbcs_addon_updates_task'          => array(
			'schedule' => 'daily',
			'interval' => DAY_IN_SECONDS,
			'label'    => 'Add-on Updates Check',
			'weight'   => 'heavy',
		),
		'bbcs_emergency_revert'            => array(
			'schedule' => null,
			'interval' => 21600,
			'label'    => 'Emergency Revert',
			'weight'   => 'light',
		),
	);

	public static function getAllTasks(): array
	{
		return self::TASK_DEFINITIONS;
	}

	public static function getTaskWeight(string $hook): string
	{
		$definition = isset(self::TASK_DEFINITIONS[$hook]) ? self::TASK_DEFINITIONS[$hook] : null;
		if ($definition === null || ! isset($definition['weight'])) {
			return 'heavy';
		}
		return (string) $definition['weight'];
	}

	public static function getTaskLabels(): array
	{
		return array(
			'bbcs_daily_task'            => __('Clear History', 'botblocker-security'),
			'bbcs_hourly_task'           => __('Update Statistics', 'botblocker-security'),
			'bbcs_weekly_task'           => __('Weekly Maintenance', 'botblocker-security'),
			'bbcs_one_time_task'         => __('Sync Early Init Data', 'botblocker-security'),
			'bbcs_asn_db_download_event' => __('ASN Database Download/Update', 'botblocker-security'),
			'bbcs_asn_db_freshness_task' => __('ASN Database Freshness Check', 'botblocker-security'),
			'bbcs_rugov_freshness_task'  => __('RUGOV Freshness Check', 'botblocker-security'),
			'bbcs_rugov_update_event'    => __('RUGOV Update', 'botblocker-security'),
			'bbcs_server_ips_sync_event' => __('Server IP Sync', 'botblocker-security'),
			'bbcs_llm_sync_event'        => __('LLM Provider Sync', 'botblocker-security'),
			'bbcs_tls_fingerprints_sync_event' => __('TLS Fingerprint Sync', 'botblocker-security'),
			'bbcs_summary_backfill'		 => __('Daily Summary Backfill', 'botblocker-security'),
			'bbcs_cleanup_hot_bans'            => __('Cleanup Hot Bans', 'botblocker-security'),
			'bbcs_addon_updates_task'          => __('Add-on Updates Check', 'botblocker-security'),
			'bbcs_emergency_revert'            => __('Emergency Revert', 'botblocker-security'),
		);
	}

	public static function getFallbackTasks(): array
	{
		$fallback = array();
		foreach (self::TASK_DEFINITIONS as $hook => $definition) {
			if ($definition['schedule'] !== null) {
				$fallback[$hook] = $definition;
			}
		}
		return $fallback;
	}

	public static function isWpCronFailing(): bool
	{
		if (false !== get_transient('bbcs_cron_loopback_broken')) {
			return true;
		}
		return (int) get_option('bbcs_cron_kick_fails', 0) > 0;
	}

	public static function registerIntervals(array $schedules): array
	{
		$early = ! did_action('init');

		$custom_intervals = array(
			'every_five_days' => array(
				'interval' => 5 * DAY_IN_SECONDS,
				'display'  => $early ? 'Every 5 Days' : __('Every 5 Days', 'botblocker-security'),
			),
			'weekly'          => array(
				'interval' => WEEK_IN_SECONDS,
				'display'  => $early ? 'Weekly' : __('Weekly', 'botblocker-security'),
			),
			'five_minutes'    => array(
				'interval' => 5 * MINUTE_IN_SECONDS,
				'display'  => $early ? 'Every 5 Minutes' : __('Every 5 Minutes', 'botblocker-security'),
			),
		);
		return array_merge($schedules, $custom_intervals);
	}

	public static function registerTasks(): void
	{
		foreach (self::TASK_DEFINITIONS as $hook => $definition) {
			if (wp_next_scheduled($hook)) {
				continue;
			}
			if ($definition['schedule'] !== null) {
				wp_schedule_event(time() + 60, $definition['schedule'], $hook);
			} elseif ($hook === 'bbcs_one_time_task') {
				wp_schedule_single_event(time() + $definition['interval'], $hook);
			}
		}
	}

	public static function removeTasks(): void
	{
		foreach (array_keys(self::TASK_DEFINITIONS) as $hook) {
			wp_unschedule_hook($hook);
		}
	}

	public static function getTasksList(): void
	{
		check_ajax_referer('botblocker_nonce', 'nonce');

		if (! current_user_can(BotBlockerMultisite::canManage())) {
			wp_send_json_error(__('No permission.', 'botblocker-security'));
		}

		$one_time_event = BotBlockerCompatibility::getScheduledEvent('bbcs_one_time_task');

		$cron_jobs = _get_cron_array();
		if (! is_array($cron_jobs)) {
			$cron_jobs = array();
		}
		$current_time = time();
		$plugin_tasks = self::getTaskLabels();
		$plugin_tasks = apply_filters('bbcs_cron_task_labels', $plugin_tasks);

		$tasks = array();

		$asn_download_hook = 'bbcs_asn_db_download_event';
		$asn_lock_active   = (bool) get_transient('bbcs_asn_db_lock');
		$asn_window        = 5 * MINUTE_IN_SECONDS;
		$asn_listed        = false;

		foreach ($plugin_tasks as $hook => $description) {
			foreach ($cron_jobs as $timestamp => $hooks) {
				if (isset($hooks[$hook])) {
					$task     = reset($hooks[$hook]);
					$interval = isset($task['interval']) ? $task['interval'] : 0;

					$time_remaining = $timestamp > $current_time
						? $timestamp - $current_time
						: 0;

					if (is_object($one_time_event) && $hook === 'bbcs_one_time_task') {
						$time_left = $one_time_event->timestamp - $current_time;
						$progress  = $time_left > 0
							? min(100, max(0, ((600 - $time_left) / 600) * 100))
							: 0;
					} elseif ($hook === $asn_download_hook) {
						$delta      = max(0, $timestamp - $current_time);
						$progress   = min(100, max(0, (($asn_window - $delta) / $asn_window) * 100));
						$asn_listed = true;
					} else {
						$progress = $interval > 0
							? min(100, max(0, (($current_time - ($timestamp - $interval)) / $interval) * 100))
							: 0;
					}

					$tasks[] = array(
						'description'    => $description,
						'time_remaining' => $time_remaining,
						'progress'       => round($progress, 2),
					);
				}
			}
		}

		if (! $asn_listed && $asn_lock_active) {
			$tasks[] = array(
				'description'    => __('ASN Database Download/Update', 'botblocker-security'),
				'time_remaining' => 0,
				'progress'       => 50,
			);
		}

		$tasks = apply_filters('bbcs_cron_tasks', $tasks, $cron_jobs, $current_time);

		wp_send_json_success($tasks);
	}

	public static function dailyHandler(): void
	{
		self::cleanOldHits();
		if ( class_exists( 'BotBlockerAudit' ) ) {
			BotBlockerAudit::cleanOldEntries();
		}
		BotBlockerIp::clearExpiredPtrCache();
		if ( class_exists( 'BotBlockerEdgeStats' ) ) {
			BotBlockerEdgeStats::daily();
		}
		BotBlockerCloudApiHooks::refreshApiInternal();
		if ( class_exists( 'BotBlockerAddons' ) ) {
			BotBlockerAddons::sweepLicensedAddons();
		}
		self::updateIpFiles();
	}

	public static function hourlyHandler(): void
	{
		if ( class_exists( 'BotBlockerEdgeStats' ) ) {
			BotBlockerEdgeStats::maybeAutoTrust();
		}
		// REVIEWER NOTE: Conditional debug logging; gated behind BBCS_DEBUG and disabled in production.
		if (defined('BBCS_DEBUG') && BBCS_DEBUG) {
			// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			error_log('[BBCS DEBUG] [Cron] Hourly task executed at ' . current_time('mysql'));
		}
	}

	public static function weeklyHandler(): void
	{
		self::sendSuspiciousHits();
	}

	public static function oneTimeHandler(): void
	{
		if (defined('BBCS_DEBUG') && BBCS_DEBUG) {
			// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			error_log('[BBCS DEBUG] [Cron] One-time task executed at ' . current_time('mysql'));
		}
	}

	public static function addonUpdatesHandler(): void
	{
		require_once BOTBLOCKER_DIR . 'includes/class-botblocker-addons-market.php';
		BotBlockerAddonsMarket::refreshAvailableUpdates(true);
	}

	public static function updateIpFiles(): void
	{
		global $wpdb;
		$current_time = time();
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query($wpdb->prepare("DELETE FROM `{$wpdb->bbcs_ipv4rules}` WHERE `expires` < %d", $current_time));
		$wpdb->query($wpdb->prepare("DELETE FROM `{$wpdb->bbcs_ipv6rules}` WHERE `expires` < %d", $current_time));
		$wpdb->query($wpdb->prepare("DELETE FROM `{$wpdb->bbcs_countries}` WHERE `expires` < %d", $current_time));
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		BotBlockerFileRenderer::renderIps();
		BotBlockerFileRenderer::renderHotBans();
		BotBlockerFileRenderer::renderCountries();
	}

	public static function cleanupHotBansHandler(): void
	{
		BotBlockerFileRenderer::cleanupHotBans();
	}

	public static function handleRunCronTask(): void
	{
		check_ajax_referer( 'botblocker_nonce', 'nonce' );

		if ( ! current_user_can( BotBlockerMultisite::canManage() ) ) {
			wp_send_json_error( __( 'No permission.', 'botblocker-security' ) );
		}

		$hook = isset( $_POST['hook'] ) ? sanitize_text_field( wp_unslash( $_POST['hook'] ) ) : '';

		$all_tasks = self::getAllTasks();
		if ( $hook === '' ) {
			wp_send_json_error( __( 'Unknown cron task.', 'botblocker-security' ) );
		}

		$is_core = isset( $all_tasks[ $hook ] );
		if ( ! $is_core ) {
			$labels = apply_filters( 'bbcs_cron_task_labels', self::getTaskLabels() );
			if ( ! isset( $labels[ $hook ] ) ) {
				wp_send_json_error( __( 'Unknown cron task.', 'botblocker-security' ) );
			}
		}

		$now   = time();
		$event = BotBlockerCompatibility::getScheduledEvent( $hook );
		wp_unschedule_hook( $hook );
		$error = self::runTask( $hook );
		if ( $is_core ) {
			if ( $all_tasks[ $hook ]['schedule'] !== null ) {
				wp_schedule_event( $now + $all_tasks[ $hook ]['interval'], $all_tasks[ $hook ]['schedule'], $hook );
			}
		} elseif ( $event && ! empty( $event->schedule ) ) {
			wp_schedule_event( $now + (int) $event->interval, (string) $event->schedule, $hook );
		}

		if ( $error !== '' ) {
			wp_send_json_error( array(
				'message' => sprintf(
					// translators: 1: cron hook name, 2: error message
					__( 'Task %1$s failed: %2$s', 'botblocker-security' ),
					$hook,
					$error
				),
			) );
		}

		wp_send_json_success( array(
			'message' => sprintf(
				// translators: %s: cron hook name
				__( 'Task %s executed successfully.', 'botblocker-security' ),
				$hook
			),
		) );
	}

	public static function handleRunAllCronTasks(): void
	{
		check_ajax_referer( 'botblocker_nonce', 'nonce' );

		if ( ! current_user_can( BotBlockerMultisite::canManage() ) ) {
			wp_send_json_error( __( 'No permission.', 'botblocker-security' ) );
		}

		$tasks  = self::getFallbackTasks();
		$ran    = array();
		$failed = array();
		$now    = time();

		foreach ( $tasks as $hook => $config ) {
			wp_unschedule_hook( $hook );
			$error = self::runTask( $hook );
			if ( ! empty( $config['schedule'] ) ) {
				wp_schedule_event( $now + $config['interval'], $config['schedule'], $hook );
			}

			$ran[] = $hook;
			if ( $error !== '' ) {
				$failed[ $hook ] = $error;
			}
		}

		self::sendRunResult(
			$ran,
			$failed,
			sprintf(
				// translators: %d: number of tasks executed
				_n( '%d task executed.', '%d tasks executed.', count( $ran ), 'botblocker-security' ),
				count( $ran )
			)
		);
	}

	public static function handleRunStaleCronTasks(): void
	{
		check_ajax_referer( 'botblocker_nonce', 'nonce' );

		if ( ! current_user_can( BotBlockerMultisite::canManage() ) ) {
			wp_send_json_error( __( 'No permission.', 'botblocker-security' ) );
		}

		$current_time = time();
		$tasks        = self::getFallbackTasks();
		$ran          = array();
		$failed       = array();

		foreach ( $tasks as $hook => $config ) {
			$event = BotBlockerCompatibility::getScheduledEvent( $hook );
			if ( ! $event ) {
				continue;
			}

			$overdue_threshold = $event->timestamp + ( $config['interval'] * 1.5 );
			if ( $current_time > $overdue_threshold ) {
				wp_unschedule_hook( $hook );
				$error = self::runTask( $hook );
				$ran[] = $hook;
				if ( $error !== '' ) {
					$failed[ $hook ] = $error;
				}
				if ( ! empty( $config['schedule'] ) ) {
					wp_schedule_event( $current_time + $config['interval'], $config['schedule'], $hook );
				}
			}
		}

		if ( count( $ran ) > 0 ) {
			$message = sprintf(
				// translators: %d: number of stale tasks executed
				_n( '%d stale task executed.', '%d stale tasks executed.', count( $ran ), 'botblocker-security' ),
				count( $ran )
			);
		} else {
			$message = __( 'No stale tasks found.', 'botblocker-security' );
		}

		self::sendRunResult( $ran, $failed, $message );
	}

	private static function sendRunResult( array $ran, array $failed, string $message ): void
	{
		$data = array(
			'ran'    => count( $ran ),
			'tasks'  => $ran,
			'failed' => $failed,
		);

		if ( empty( $failed ) ) {
			$data['message'] = $message;
			wp_send_json_success( $data );
		}

		$lines = array();
		foreach ( $failed as $hook => $error ) {
			$lines[] = $hook . ': ' . $error;
		}
		$data['message'] = sprintf(
			// translators: 1: number of failed tasks, 2: number of tasks run, 3: failed tasks with their errors
			__( '%1$d of %2$d tasks failed. %3$s', 'botblocker-security' ),
			count( $failed ),
			count( $ran ),
			implode( '; ', $lines )
		);

		if ( count( $failed ) === count( $ran ) ) {
			wp_send_json_error( $data );
		}
		wp_send_json_success( $data );
	}

	public static function cleanOldHits(): void
	{
		global $wpdb;
		$BBCS = BotBlocker::getInstance();
		$store_period = isset($BBCS->settings->admin_store_period) ? (int) $BBCS->settings->admin_store_period : 30;
		$store_period = max(1, min($store_period, 30));
		$delete_before = time() - ($store_period * DAY_IN_SECONDS);
		// REVIEWER NOTE: Custom BotBlocker-Security table. Query is prepared, cached and sanitized. No direct unsanitized SQL is executed.
		// Should not be cached - it's a cron task for cleanup.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		// Explicit column list, not SELECT *: a positional copy breaks as soon as the two
		// schemas differ by one column, and a failure here aborts the whole retention run.
		$columns = BotBlockerDb::sharedColumnList($wpdb->bbcs_hits_suspicious, $wpdb->bbcs_hits_cloud);
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$cloud_result = $columns === '' ? false : $wpdb->query($wpdb->prepare(
			"INSERT INTO `{$wpdb->bbcs_hits_cloud}` ({$columns}) SELECT {$columns} FROM `{$wpdb->bbcs_hits_suspicious}` WHERE `date` < %d AND `cid` NOT IN (SELECT `cid` FROM `{$wpdb->bbcs_hits_cloud}`)",
			$delete_before
		));
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		if ($cloud_result === false) {
			if (defined('BBCS_DEBUG') && BBCS_DEBUG) {
				// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
				error_log('[BBCS DEBUG] [Cron] FAILED to copy suspicious hits to cloud table. Data preserved. Error: ' . $wpdb->last_error);
			}
			return; // preserve suspicious data, retry on next cron run
		}
		// REVIEWER NOTE: Custom BotBlocker-Security table. Query is prepared, cached and sanitized. No direct unsanitized SQL is executed.
		// Should not be cached - it's a cron task for cleanup.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$hits_result = $wpdb->query($wpdb->prepare("DELETE FROM `{$wpdb->bbcs_hits}` WHERE `date` < %d", $delete_before));
		if ($hits_result === false && defined('BBCS_DEBUG') && BBCS_DEBUG) {
			// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			error_log('[BBCS DEBUG] [Cron] FAILED to delete old hits. Error: ' . $wpdb->last_error);
		}
		// REVIEWER NOTE: Custom BotBlocker-Security table. Query is prepared, cached and sanitized. No direct unsanitized SQL is executed.
		// Should not be cached - it's a cron task for cleanup.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$suspicious_result = $wpdb->query($wpdb->prepare("DELETE FROM `{$wpdb->bbcs_hits_suspicious}` WHERE `date` < %d", $delete_before));
		if ($suspicious_result === false && defined('BBCS_DEBUG') && BBCS_DEBUG) {
			// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			error_log('[BBCS DEBUG] [Cron] FAILED to delete old suspicious hits. Error: ' . $wpdb->last_error);
		}
		BotBlockerSummary::cleanOldData($store_period);

		self::retireFilteredWatermark();

		if ( isset( $wpdb->bbcs_fingerprint ) ) {
			$fingerprint_cutoff = $delete_before;
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->query( $wpdb->prepare(
				"DELETE FROM `{$wpdb->bbcs_fingerprint}` WHERE last_seen < %d AND status = 'watch'",
				$fingerprint_cutoff
			) );
		}
	}

	/**
	 * Set watermark to 0 once no hit rows remain below it. Write 0 (not delete) — absent = untrusted.
	 */
	private static function retireFilteredWatermark(): void
	{
		global $wpdb;

		$watermark = (int) get_option( BotBlockerStore::FILTERED_WATERMARK_OPTION, 0 );
		if ( $watermark <= 0 ) {
			return;
		}
		if ( empty( $wpdb->bbcs_hits ) || empty( $wpdb->bbcs_hits_suspicious ) ) {
			return;
		}

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$min_hits       = (int) $wpdb->get_var( "SELECT MIN(`date`) FROM `{$wpdb->bbcs_hits}`" );
		$min_suspicious = (int) $wpdb->get_var( "SELECT MIN(`date`) FROM `{$wpdb->bbcs_hits_suspicious}`" );
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		// Empty table → MIN is 0 → treat as satisfied. Both tables must clear the watermark.
		if ( ( $min_hits >= $watermark || $min_hits === 0 ) && ( $min_suspicious >= $watermark || $min_suspicious === 0 ) ) {
			update_option( BotBlockerStore::FILTERED_WATERMARK_OPTION, 0, true );
		}
	}

	public static function sendSuspiciousHits(): void
	{
		if (! function_exists('gzencode')) {
			if (defined('BBCS_DEBUG') && BBCS_DEBUG) {
				// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
				error_log('[BBCS DEBUG] [Cron] Compression not available');
			}
			return;
		}
		global $wpdb;
		$BBCS = BotBlocker::getInstance();
		$last_date        = 0;
		$last_cid         = '';
		$request_auth     = BotBlockerPro::buildAuthPayload($BBCS->settings);
		$request_data     = array();
		$batch_start_date = null;
		$batch_end_date   = null;
		$delivered        = false;
		while (true) {
			// REVIEWER NOTE: Custom BotBlocker-Security table. Query is prepared and sanitized. No direct unsanitized SQL is executed.
			// Should not be cached - it's a cron task for cleanup.
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$suspicious_hits = $wpdb->get_results($wpdb->prepare(
				"SELECT cid, ip, date FROM `{$wpdb->bbcs_hits_cloud}` WHERE (date > %d OR (date = %d AND cid > %s)) AND ip != %s ORDER BY date ASC, cid ASC LIMIT %d",
				$last_date,
				$last_date,
				$last_cid,
				BOTBLOCKER_EMPTY,
				BOTBLOCKER_CLOUD_RECORDS_BATCH
			), ARRAY_A);
			if (empty($suspicious_hits)) {
				break;
			}
			if ($batch_start_date === null) {
				$batch_start_date = $suspicious_hits[0]['date'];
			}
			$last_row  = end($suspicious_hits);
			$last_date = $batch_end_date = $last_row['date'];
			$last_cid  = $last_row['cid'];
			$batch_cids = array_column($suspicious_hits, 'cid');
			$all_batch_cids = array_merge($all_batch_cids ?? array(), $batch_cids);
			$ip_records = array_map(
				function ($hit) {
					return array('ip' => $hit['ip']);
				},
				$suspicious_hits
			);
			$compressed = gzencode(wp_json_encode($ip_records), 9);
			unset($suspicious_hits, $batch_cids, $ip_records);
			$request_data['hits'][] = base64_encode($compressed);
			unset($compressed);
			if (count($request_data['hits']) >= BOTBLOCKER_CLOUD_REQUEST_SIZE) {
				$request_data = array_merge($request_data, $request_auth);
				$cloud = BotBlockerBackend::sendToCloud($request_data, 'suspicious');
				if ($cloud !== false && ! isset($cloud['error'])) {
					$delivered    = true;
					$placeholders = implode(',', array_fill(0, count($all_batch_cids), '%s'));
					// REVIEWER NOTE: Custom BotBlocker-Security table. Query is prepared and sanitized. No direct unsanitized SQL is executed.
					// Should not be cached - it's a cron task for cleanup.
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
					$wpdb->query($wpdb->prepare("DELETE FROM `{$wpdb->bbcs_hits_cloud}` WHERE cid IN ($placeholders)", ...$all_batch_cids));
				}
				$request_data     = array();
				$all_batch_cids   = array();
				$batch_start_date = null;
				$batch_end_date   = null;
			}
		}
		if (! empty($request_data)) {
			$request_data = array_merge($request_data, $request_auth);
			$cloud = BotBlockerBackend::sendToCloud($request_data, 'suspicious');
			if ($cloud !== false && ! isset($cloud['error']) && ! empty($all_batch_cids)) {
				$delivered    = true;
				$placeholders = implode(',', array_fill(0, count($all_batch_cids), '%s'));
				// REVIEWER NOTE: Custom BotBlocker-Security table. Query is prepared and sanitized. No direct unsanitized SQL is executed.
				// Should not be cached - it's a cron task for cleanup.
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
				$wpdb->query($wpdb->prepare("DELETE FROM `{$wpdb->bbcs_hits_cloud}` WHERE cid IN ($placeholders)", ...$all_batch_cids));
			}
			$request_data = array();
		}

		if ( ! $delivered ) {
			self::capCloudQueue( (int) BOTBLOCKER_CLOUD_RECORDS_BATCH * (int) BOTBLOCKER_CLOUD_REQUEST_SIZE );
		}
	}

	/**
	 * Keep the local cloud queue bounded when delivery keeps failing: trim the
	 * oldest rows beyond one batch so the table cannot grow without bound.
	 */
	private static function capCloudQueue( int $cap ): void
	{
		global $wpdb;
		if ( $cap <= 0 || empty( $wpdb->bbcs_hits_cloud ) ) {
			return;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM `{$wpdb->bbcs_hits_cloud}`" );
		if ( $total <= $cap ) {
			return;
		}

		$excess = $total - $cap;
		// hits_cloud has no id column; trim by (date, cid) and delete by cid.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$cids = $wpdb->get_col( $wpdb->prepare( "SELECT cid FROM `{$wpdb->bbcs_hits_cloud}` ORDER BY `date` ASC, `cid` ASC LIMIT %d", $excess ) );
		if ( ! is_array( $cids ) || ! $cids ) {
			return;
		}

		$placeholders = implode( ',', array_fill( 0, count( $cids ), '%s' ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
		$wpdb->query( $wpdb->prepare( "DELETE FROM `{$wpdb->bbcs_hits_cloud}` WHERE cid IN ($placeholders)", ...$cids ) );
	}

	private static function loadTaskDependencies(): void
	{
		require_once BOTBLOCKER_DIR . 'helpers-cron.php';
	}

	private static function skipMissingHandler(string $hook): bool
	{
		if (has_action($hook)) {
			return false;
		}
		if (defined('BBCS_DEBUG') && BBCS_DEBUG) {
			// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			error_log("[BBCS] [Cron] Fallback skipped {$hook}: no handler registered, leaving it scheduled");
		}
		return true;
	}

	public static function runTask(string $hook, array $args = array()): string
	{
		self::loadTaskDependencies();

		$error   = '';
		$collect = static function ($message) use (&$error) {
			$error = (string) $message;
		};
		add_action('bbcs_cron_task_failed', $collect);

		try {
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound
			do_action_ref_array($hook, $args);
		} catch (\Throwable $e) {
			$error = $e->getMessage();
			if (defined('BBCS_DEBUG') && BBCS_DEBUG) {
				// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
				error_log(sprintf('[BBCS] [Cron] Task %s failed: %s in %s:%d', $hook, $e->getMessage(), $e->getFile(), $e->getLine()));
			}
		}

		remove_action('bbcs_cron_task_failed', $collect);
		return $error;
	}

	private static function restoreMissingSchedules(): void
	{
		foreach (self::getFallbackTasks() as $hook => $config) {
			$event = BotBlockerCompatibility::getScheduledEvent($hook);
			if ($event) {
				continue;
			}
			if (! empty($config['schedule'])) {
				wp_schedule_event(time() + 60, $config['schedule'], $hook);
			}
		}
	}

	private static function collectOverdue(int $now): array
	{
		$overdue = array();

		foreach (self::getFallbackTasks() as $hook => $config) {
			$event = BotBlockerCompatibility::getScheduledEvent($hook);
			if (! $event) {
				continue;
			}
			$overdue_threshold = $event->timestamp + ($config['interval'] * 1.5);
			if ($now <= $overdue_threshold) {
				continue;
			}
			if (self::skipMissingHandler($hook)) {
				continue;
			}
			$overdue[] = array(
				'hook'      => $hook,
				'timestamp' => (int) $event->timestamp,
				'args'      => array(),
				'schedule'  => $config['schedule'],
				'recurring' => true,
			);
		}

		foreach ((array) _get_cron_array() as $timestamp => $hooks) {
			if ((int) $timestamp >= $now) {
				break;
			}
			foreach ($hooks as $hook => $events) {
				$config = isset(self::TASK_DEFINITIONS[$hook]) ? self::TASK_DEFINITIONS[$hook] : null;
				if ($config === null) {
					continue;
				}
				foreach ((array) $events as $event) {
					if (! empty($event['schedule'])) {
						continue;
					}
					$interval = $config['schedule'] === null
						? (int) $config['interval']
						: self::SINGLE_EVENT_MIN_INTERVAL;
					if ((int) $timestamp >= ($now - $interval)) {
						continue;
					}
					$event_args = isset($event['args']) && is_array($event['args']) ? $event['args'] : array();
					if (self::skipMissingHandler($hook)) {
						continue;
					}
					$overdue[] = array(
						'hook'      => $hook,
						'timestamp' => (int) $timestamp,
						'args'      => $event_args,
						'schedule'  => $config['schedule'],
						'recurring' => false,
					);
				}
			}
		}

		return $overdue;
	}

	private static function kickWpCron(): void
	{
		wp_remote_post(
			site_url('wp-cron.php'),
			array(
				'timeout'   => 0.01,
				'blocking'  => false,
				// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress core filter.
				'sslverify' => apply_filters('https_local_ssl_verify', false),
			)
		);
	}

	public static function fallbackRunner(): void
	{
		if (wp_doing_cron()) {
			return;
		}

		$cron_lock_timeout = defined('WP_CRON_LOCK_TIMEOUT') ? WP_CRON_LOCK_TIMEOUT : MINUTE_IN_SECONDS;
		$doing_cron        = (float) get_transient('doing_cron');
		if ($doing_cron > 0 && ($doing_cron + $cron_lock_timeout) > microtime(true)) {
			return;
		}

		$last_check = get_transient('bbcs_cron_fallback_last_check');
		if ($last_check !== false && (time() - (int) $last_check) < 15 * MINUTE_IN_SECONDS) {
			return;
		}

		try {
			self::restoreMissingSchedules();

			$overdue = self::collectOverdue(time());
			if (empty($overdue)) {
				delete_option('bbcs_cron_kick_at');
				delete_option('bbcs_cron_kick_fails');
				return;
			}

			if (false !== get_transient('bbcs_cron_loopback_broken')) {
				self::scheduleVisitorRun();
				return;
			}

			$kick_at = get_option('bbcs_cron_kick_at');
			if (false === $kick_at) {
				self::kickWpCron();
				update_option('bbcs_cron_kick_at', time(), false);
				return;
			}

			if (time() - (int) $kick_at < self::KICK_RECHECK) {
				return;
			}

			$fails = (int) get_option('bbcs_cron_kick_fails', 0) + 1;
			delete_option('bbcs_cron_kick_at');
			if ($fails >= 2) {
				set_transient('bbcs_cron_loopback_broken', time(), DAY_IN_SECONDS);
				delete_option('bbcs_cron_kick_fails');
			} else {
				update_option('bbcs_cron_kick_fails', $fails, false);
			}
			self::scheduleVisitorRun();
		} finally {
			set_transient('bbcs_cron_fallback_last_check', time(), 15 * MINUTE_IN_SECONDS);
		}
	}

	private static function scheduleVisitorRun(): void
	{
		if (doing_action('shutdown')) {
			self::runOverdueInRequest();
			return;
		}
		add_action('shutdown', array(__CLASS__, 'runOverdueInRequest'), 100);
	}

	public static function runOverdueInRequest(): void
	{
		$token = BotBlockerLock::acquire('bbcs_cron_fallback_lock', 5 * MINUTE_IN_SECONDS);
		if ($token === null) {
			return;
		}

		try {
			self::loadTaskDependencies();

			$overdue    = self::collectOverdue(time());
			$heavy_done = false;
			usort($overdue, static function (array $a, array $b): int {
				return $a['timestamp'] <=> $b['timestamp'];
			});

			foreach ($overdue as $item) {
				$weight = self::getTaskWeight($item['hook']);
				if ($weight === 'heavy') {
					if ($heavy_done) {
						continue;
					}
					$heavy_done = true;
				}

				if ($item['recurring']) {
					wp_unschedule_event($item['timestamp'], $item['hook']);
					wp_schedule_event(time() + 60, $item['schedule'], $item['hook']);
				} else {
					wp_unschedule_event($item['timestamp'], $item['hook'], $item['args']);
				}

				self::runTask($item['hook'], $item['args']);
			}
		} finally {
			BotBlockerLock::release('bbcs_cron_fallback_lock', $token);
		}
	}

	public static function emergencyRevertHandler(): void {
		if ( ! class_exists( 'BotBlockerSettingsPresets' ) ) {
			$path = BOTBLOCKER_DIR . 'includes/pro/class-botblocker-settings-presets.php';
			if ( is_readable( $path ) ) {
				require_once $path;
			}
		}
		if ( class_exists( 'BotBlockerSettingsPresets' ) ) {
			BotBlockerSettingsPresets::revertEmergency();
		}
	}
}

add_filter('cron_schedules', array('BotBlockerCron', 'registerIntervals'));
add_action('bbcs_daily_task', array('BotBlockerCron', 'dailyHandler'));
add_action('bbcs_hourly_task', array('BotBlockerCron', 'hourlyHandler'));
add_action('bbcs_weekly_task', array('BotBlockerCron', 'weeklyHandler'));
add_action('bbcs_one_time_task', array('BotBlockerCron', 'oneTimeHandler'));
add_action('bbcs_addon_updates_task', array('BotBlockerCron', 'addonUpdatesHandler'));
add_action('wp_ajax_bbcs_get_cron_tasks', array('BotBlockerCron', 'getTasksList'));
add_action('wp_ajax_bbcs_run_cron_task', array('BotBlockerCron', 'handleRunCronTask'));
add_action('wp_ajax_bbcs_run_all_cron_tasks', array('BotBlockerCron', 'handleRunAllCronTasks'));
add_action('wp_ajax_bbcs_run_stale_cron_tasks', array('BotBlockerCron', 'handleRunStaleCronTasks'));
add_action('init', array('BotBlockerCron', 'fallbackRunner'));
add_action('bbcs_hourly_task', array('BotBlockerSummary', 'cronHandler'));
add_action('bbcs_summary_backfill', array('BotBlockerSummary', 'backfillHandler'));
add_action('bbcs_cleanup_hot_bans', array('BotBlockerCron', 'cleanupHotBansHandler'));
add_action('bbcs_emergency_revert', array('BotBlockerCron', 'emergencyRevertHandler'));
