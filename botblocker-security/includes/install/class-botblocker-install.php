<?php
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class BotBlockerInstall {

	public static function checkInstall(): void {
		if ( get_option( 'bbcs_db_version' ) === BOTBLOCKER_DB_VERSION ) {
			if ( get_transient( 'bbcs_tables_verified' ) === BOTBLOCKER_DB_VERSION ) {
				return;
			}
			if ( self::tablesExist() ) {
				set_transient( 'bbcs_tables_verified', BOTBLOCKER_DB_VERSION, HOUR_IN_SECONDS );
				return;
			}
		}

		if ( ! self::tablesExist() ) {
			self::createTables();
			self::tablesExist( true );

			if ( self::hasSettings() ) {
				$status = BotBlockerMigration::upgradeDb();
				if ( $status === BotBlockerMigration::STATUS_BUSY ) {
					return;
				}
				BotBlockerDb::generateAllFiles();
				BotBlockerFileRenderer::generateSettingsFile();
			} else {
				if ( ! self::initDbAndFilesLocked() ) {
					return;
				}
			}

			set_transient( 'bbcs_tables_verified', BOTBLOCKER_DB_VERSION, HOUR_IN_SECONDS );
		} elseif ( ! self::hasSettings() ) {
			if ( get_option( 'bbcs_db_version' ) && ! BotBlockerMigration::maybeUpgradeDb() ) {
				return;
			}
			if ( ! self::initDbAndFilesLocked() ) {
				return;
			}
			set_transient( 'bbcs_tables_verified', BOTBLOCKER_DB_VERSION, HOUR_IN_SECONDS );
		} else {
			BotBlockerCounters::ensureRow();
			BotBlockerMigration::maybeUpgradeDb();
		}
	}

	private static function hasSettings(): bool {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return (bool) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM `{$wpdb->bbcs_settings}` WHERE `key` = %s", 'salt' ) );
	}

	private static function initDbAndFilesLocked(): bool {
		$token = BotBlockerLock::acquire( BotBlockerMigration::LOCK_NAME, BotBlockerMigration::LOCK_TTL );
		if ( null === $token ) {
			return false;
		}

		try {
			if ( ! self::hasSettings() ) {
				self::initDbAndFiles();
			}
		} finally {
			BotBlockerLock::release( BotBlockerMigration::LOCK_NAME, $token );
		}

		return true;
	}

	public static function initDbAndFiles(): void {
		// Fresh only: watermark 0. Upgrades use migration timestamp; never set watermark in createTables().
		update_option( BotBlockerStore::FILTERED_COLUMN_OPTION, '1', true );
		update_option( BotBlockerStore::FILTERED_WATERMARK_OPTION, 0, true );
		update_option( 'bbcs_edge_roles_rev', '1', true );
		update_option( 'bbcs_ban_safety_rev', '1', true );

		BotBlockerInstallIp::addServerIPs();
		BotBlockerInstallIp::addAdminIPs();
		BotBlockerSeedData::insertInitialData();
		BotBlockerDb::generateAllFiles();
		BotBlockerFileRenderer::generateSettingsFile();
		BotBlockerLlmSync::scheduleSync( 'install', 60 );
		update_option( 'bbcs_db_version', BOTBLOCKER_DB_VERSION, true );
	}

	public static function getCloudAPIEmail(): string {
		$default = '{email}';
		$email   = $default;

		if ( function_exists( 'is_user_logged_in' ) && function_exists( 'wp_get_current_user' ) && is_user_logged_in() ) {
			$user = wp_get_current_user();
			if ( $user && $user->ID && ! empty( $user->user_email ) ) {
				$email = $user->user_email;
			}
		}

		if ( ( $email === $default || $email === '' ) ) {
			$opt = get_option( 'admin_email' );
			if ( is_string( $opt ) && $opt !== '' ) {
				$email = $opt;
			}
		}

		if ( ( $email === $default || $email === '' ) && function_exists( 'is_multisite' ) && is_multisite() ) {
			$opt = get_site_option( 'admin_email' );
			if ( is_string( $opt ) && $opt !== '' ) {
				$email = $opt;
			}
		}

		if ( ( $email === $default || $email === '' ) && function_exists( 'get_users' ) && ! wp_installing() ) {
			$admins = get_users(
				array(
					'role__in' => array( 'administrator' ),
					'number'   => 1,
					'orderby'  => 'ID',
					'order'    => 'ASC',
					'fields'   => array( 'user_email' ),
				)
			);
			if ( ! empty( $admins ) && ! empty( $admins[0]->user_email ) ) {
				$email = $admins[0]->user_email;
			}
		}

		$email = sanitize_email( (string) $email );
		return is_email( $email ) ? $email : $default;
	}

	public static function sendActivationToCloud( string $support_data = '' ): void {
		$data = array(
			'data'     => $support_data ?: self::getCloudAPIEmail(),
			'site_url' => BotBlockerMultisite::getCurrentSiteUrl(),
		);

		BotBlockerBackend::sendToCloud( $data, 'activation' );
	}

	public static function saveSettingsToFile( array $settings ): bool {
		$settingsFile    = BotBlockerMultisite::getDataDir() . 'settings.php';
		$settingsContent = BBCS_STOP_DIRECT . "\nreturn " . self::phpExport( $settings, 0, true ) . ";\n";

		$written = BotBlockerFileRenderer::atomicFileWrite( $settingsFile, $settingsContent );
		if ( ! $written ) {
			if ( defined( 'BBCS_DEBUG' ) && BBCS_DEBUG ) {
				// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
				error_log( '[BBCS DEBUG] [Install] Failed to write settings file: ' . $settingsFile );
			}
			return false;
		}
		BotBlockerCache::clearFileCache();
		return true;
	}

	public static function saveSettingsToDatabase( array $settings ): void {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$existing      = $wpdb->get_col( "SELECT `key` FROM `{$wpdb->bbcs_settings}`" );
		$existing_keys = array_flip( $existing );

		foreach ( $settings as $setting_key => $setting_value ) {
			$val = is_array( $setting_value ) ? wp_json_encode( $setting_value ) : $setting_value;
			if ( isset( $existing_keys[ $setting_key ] ) ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$wpdb->update(
					$wpdb->bbcs_settings,
					array( 'value' => $val ),
					array( 'key' => $setting_key ),
					array( '%s' ),
					array( '%s' )
				);
			} else {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
				$wpdb->insert(
					$wpdb->bbcs_settings,
					array(
						'key'   => $setting_key,
						'value' => $val,
					),
					array( '%s', '%s' )
				);
			}
		}
	}

	public static function phpExport( $value, int $indent = 0, bool $top_array_keyword = false ): string {
		$pad  = str_repeat( '    ', $indent );
		$pad2 = str_repeat( '    ', $indent + 1 );

		$export_string = static function ( string $s ): string {
			$s = str_replace(
				array( '\\', "'", "\r", "\n", "\t", "\v", "\e", "\f", "\0", '$' ),
				array( '\\\\', "\\'", '\r', '\n', '\t', '\v', '\e', '\f', '\0', '\$' ),
				$s
			);
			return "'" . $s . "'";
		};

		if ( is_null( $value ) ) {
			return 'null';
		}

		if ( is_bool( $value ) ) {
			return $value ? 'true' : 'false';
		}

		if ( is_int( $value ) ) {
			return (string) $value;
		}

		if ( is_float( $value ) ) {
			if ( ! is_finite( $value ) ) {
				// number_format(INF/NAN) === 'inf'/'nan' — bare words fatal the
				// generated data file include. Export 0 for non-finite floats.
				return '0';
			}
			$repr = rtrim( rtrim( number_format( $value, 12, '.', '' ), '0' ), '.' );
			return $repr === '' ? '0' : $repr;
		}

		if ( is_string( $value ) ) {
			return $export_string( $value );
		}

		if ( is_array( $value ) ) {
			if ( empty( $value ) ) {
				return $top_array_keyword ? 'array ()' : 'array ()';
			}

			$is_list = array_keys( $value ) === range( 0, count( $value ) - 1 );

			$out = $top_array_keyword ? "array (\n" : "[\n";
			foreach ( $value as $k => $v ) {
				if ( $is_list ) {
					$out .= $pad2 . self::phpExport( $v, $indent + 1, false ) . ",\n";
				} else {
					$key  = is_int( $k ) ? (string) $k : $export_string( (string) $k );
					$out .= $pad2 . $key . ' => ' . self::phpExport( $v, $indent + 1, false ) . ",\n";
				}
			}
			$out .= $pad . ( $top_array_keyword ? ')' : ']' );
			return $out;
		}

		return $export_string( (string) $value );
	}

	public static function createTables(): void {
		global $wpdb;
		if ( empty( $wpdb->bbcs_hits ) ) {
			self::markFilteredColumnReady();
			return;
		}
		self::createHitsTable();
		self::createHitsSuspiciousTable();
		self::createHitsCloudTable();
		self::createSeTable();
		self::createAsnTable();
		self::createIpv4RulesTable();
		self::createIpv6RulesTable();
		self::createPathTable();
		self::createRulesTable();
		self::createSettingsTable();
		self::createProxyTable();
		self::createPtrcacheTable();
		self::createLlmTrustedTable();
		self::createTlsFingerprintsTable();
		self::createCountriesTable();
		self::createCountersTable();
		self::createDailySummaryTable();
		self::createPageFiltersTable();
		self::createFingerprintTable();
		self::createSessionsTable();
		self::createAuditLogTable();
		self::createEdgeStatsTable();
		// Watermark set by initDbAndFiles() (fresh) or migration 2.10.0 (upgrade) — not here.
		self::markFilteredColumnReady();
	}

	private static function markFilteredColumnReady(): void {
		global $wpdb;
		$tables = array( $wpdb->bbcs_hits, $wpdb->bbcs_hits_suspicious, $wpdb->bbcs_hits_cloud );
		$ok     = true;
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		foreach ( $tables as $table ) {
			if ( empty( $table ) || ! $wpdb->get_var( "SHOW COLUMNS FROM `{$table}` LIKE 'filtered'" ) ) {
				$ok = false;
				break;
			}
		}
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		update_option( BotBlockerStore::FILTERED_COLUMN_OPTION, $ok ? '1' : '0', true );
	}

	public static function createHitsTable(): void {
		global $wpdb;
		if ( empty( $wpdb->bbcs_hits ) ) {
			return;
		}
		$charset_collate = $wpdb->get_charset_collate();
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$structure = "
	        `cid` TEXT NOT NULL,
	        `uid` TEXT NOT NULL,
	        `ip` TEXT NOT NULL,
	        `date` INTEGER NOT NULL DEFAULT 0,
	        `ptr` TEXT NOT NULL,
	        `lang` TEXT NOT NULL,
	        `accept_lang` TEXT NOT NULL,
	        `name_lang` TEXT NOT NULL,
	        `country` TEXT NOT NULL,
	        `browser` TEXT NOT NULL,
	        `os` TEXT NOT NULL,
	        `device` TEXT NOT NULL,
	        `referer` TEXT NOT NULL,
	        `page` TEXT NOT NULL,
	        `passed` INTEGER NOT NULL DEFAULT 0,
	        `js_w` INTEGER NOT NULL,
	        `js_h` INTEGER NOT NULL,
	        `js_cw` INTEGER NOT NULL,
	        `js_ch` INTEGER NOT NULL,
	        `js_co` INTEGER NOT NULL,
	        `js_pi` INTEGER NOT NULL,
	        `refhost` TEXT NOT NULL,
	        `asnum` TEXT NOT NULL,
	        `asname` TEXT NOT NULL,
	        `result` TEXT NOT NULL,
	        `access` TEXT NOT NULL,
	        `http_accept` TEXT NOT NULL,
	        `method` TEXT NOT NULL,
	        `ym_uid` TEXT NOT NULL,
	        `ga_uid` TEXT NOT NULL,
	        `ip_short` TEXT NOT NULL,
	        `hosting` INTEGER NOT NULL DEFAULT 0,
	        `hit` INTEGER NOT NULL DEFAULT 0,
	        `timezone` TEXT NOT NULL,
	        `cookie` TEXT NOT NULL,
	        `region` TEXT NOT NULL,
	        `region_name` TEXT NOT NULL,
	        `country_name` TEXT NOT NULL,
	        `proxy` TEXT NOT NULL,
	        `tor` TEXT NOT NULL,
	        `vpn` TEXT NOT NULL,
	        `carrier` TEXT NOT NULL,
	        `useragent` TEXT NOT NULL,
	        `adblock` INTEGER NOT NULL,
	        `lat` TEXT NOT NULL,
	        `lon` TEXT NOT NULL,
	        `city` TEXT NOT NULL,
	        `generation` TEXT NOT NULL,
	        `generation2` TEXT NOT NULL,
	        `ipv4` TEXT NOT NULL,
	        `cloud_data` TEXT NOT NULL,
	        `recaptcha` TEXT NOT NULL,
	        `wbot` TEXT NOT NULL,
	        `fp` TEXT NOT NULL,
	        `filtered` TINYINT UNSIGNED NOT NULL DEFAULT 0,
	        UNIQUE KEY cid (cid(191)),
	        KEY i_ip (ip(191)),
	        KEY i_passed (passed),
	        KEY i_date (`date`)
	    ";

		dbDelta( "CREATE TABLE `{$wpdb->bbcs_hits}` ($structure) $charset_collate;" );
	}

	public static function createHitsSuspiciousTable(): void {
		global $wpdb;
		if ( empty( $wpdb->bbcs_hits_suspicious ) ) {
			return;
		}
		$charset_collate = $wpdb->get_charset_collate();
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$structure = "
	        `cid` TEXT NOT NULL,
	        `uid` TEXT NOT NULL,
	        `ip` TEXT NOT NULL,
	        `date` INTEGER NOT NULL DEFAULT 0,
	        `ptr` TEXT NOT NULL,
	        `lang` TEXT NOT NULL,
	        `accept_lang` TEXT NOT NULL,
	        `name_lang` TEXT NOT NULL,
	        `country` TEXT NOT NULL,
	        `browser` TEXT NOT NULL,
	        `os` TEXT NOT NULL,
	        `device` TEXT NOT NULL,
	        `referer` TEXT NOT NULL,
	        `page` TEXT NOT NULL,
	        `passed` INTEGER NOT NULL DEFAULT 0,
	        `js_w` INTEGER NOT NULL,
	        `js_h` INTEGER NOT NULL,
	        `js_cw` INTEGER NOT NULL,
	        `js_ch` INTEGER NOT NULL,
	        `js_co` INTEGER NOT NULL,
	        `js_pi` INTEGER NOT NULL,
	        `refhost` TEXT NOT NULL,
	        `asnum` TEXT NOT NULL,
	        `asname` TEXT NOT NULL,
	        `result` TEXT NOT NULL,
	        `access` TEXT NOT NULL,
	        `http_accept` TEXT NOT NULL,
	        `method` TEXT NOT NULL,
	        `ym_uid` TEXT NOT NULL,
	        `ga_uid` TEXT NOT NULL,
	        `ip_short` TEXT NOT NULL,
	        `hosting` INTEGER NOT NULL DEFAULT 0,
	        `hit` INTEGER NOT NULL DEFAULT 0,
	        `timezone` TEXT NOT NULL,
	        `cookie` TEXT NOT NULL,
	        `region` TEXT NOT NULL,
	        `region_name` TEXT NOT NULL,
	        `country_name` TEXT NOT NULL,
	        `proxy` TEXT NOT NULL,
	        `tor` TEXT NOT NULL,
	        `vpn` TEXT NOT NULL,
	        `carrier` TEXT NOT NULL,
	        `useragent` TEXT NOT NULL,
	        `adblock` INTEGER NOT NULL,
	        `lat` TEXT NOT NULL,
	        `lon` TEXT NOT NULL,
	        `city` TEXT NOT NULL,
	        `generation` TEXT NOT NULL,
	        `generation2` TEXT NOT NULL,
	        `ipv4` TEXT NOT NULL,
	        `cloud_data` TEXT NOT NULL,
	        `recaptcha` TEXT NOT NULL,
	        `wbot` TEXT NOT NULL,
	        `fp` TEXT NOT NULL,
	        `filtered` TINYINT UNSIGNED NOT NULL DEFAULT 0,
	        UNIQUE KEY cid (cid(191)),
	        KEY i_ip (ip(191)),
	        KEY i_passed (passed),
	        KEY i_date (`date`)
	    ";

		dbDelta( "CREATE TABLE `{$wpdb->bbcs_hits_suspicious}` ($structure) $charset_collate;" );
	}

	public static function createHitsCloudTable(): void {
		global $wpdb;
		if ( empty( $wpdb->bbcs_hits_cloud ) ) {
			return;
		}
		$charset_collate = $wpdb->get_charset_collate();
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$structure = "
	        `cid` TEXT NOT NULL,
	        `uid` TEXT NOT NULL,
	        `ip` TEXT NOT NULL,
	        `date` INTEGER NOT NULL DEFAULT 0,
	        `ptr` TEXT NOT NULL,
	        `lang` TEXT NOT NULL,
	        `accept_lang` TEXT NOT NULL,
	        `name_lang` TEXT NOT NULL,
	        `country` TEXT NOT NULL,
	        `browser` TEXT NOT NULL,
	        `os` TEXT NOT NULL,
	        `device` TEXT NOT NULL,
	        `referer` TEXT NOT NULL,
	        `page` TEXT NOT NULL,
	        `passed` INTEGER NOT NULL DEFAULT 0,
	        `js_w` INTEGER NOT NULL,
	        `js_h` INTEGER NOT NULL,
	        `js_cw` INTEGER NOT NULL,
	        `js_ch` INTEGER NOT NULL,
	        `js_co` INTEGER NOT NULL,
	        `js_pi` INTEGER NOT NULL,
	        `refhost` TEXT NOT NULL,
	        `asnum` TEXT NOT NULL,
	        `asname` TEXT NOT NULL,
	        `result` TEXT NOT NULL,
	        `access` TEXT NOT NULL,
	        `http_accept` TEXT NOT NULL,
	        `method` TEXT NOT NULL,
	        `ym_uid` TEXT NOT NULL,
	        `ga_uid` TEXT NOT NULL,
	        `ip_short` TEXT NOT NULL,
	        `hosting` INTEGER NOT NULL DEFAULT 0,
	        `hit` INTEGER NOT NULL DEFAULT 0,
	        `timezone` TEXT NOT NULL,
	        `cookie` TEXT NOT NULL,
	        `region` TEXT NOT NULL,
	        `region_name` TEXT NOT NULL,
	        `country_name` TEXT NOT NULL,
	        `proxy` TEXT NOT NULL,
	        `tor` TEXT NOT NULL,
	        `vpn` TEXT NOT NULL,
	        `carrier` TEXT NOT NULL,
	        `useragent` TEXT NOT NULL,
	        `adblock` INTEGER NOT NULL,
	        `lat` TEXT NOT NULL,
	        `lon` TEXT NOT NULL,
	        `city` TEXT NOT NULL,
	        `generation` TEXT NOT NULL,
	        `generation2` TEXT NOT NULL,
	        `ipv4` TEXT NOT NULL,
	        `cloud_data` TEXT NOT NULL,
	        `recaptcha` TEXT NOT NULL,
	        `wbot` TEXT NOT NULL,
	        `fp` TEXT NOT NULL,
	        `filtered` TINYINT UNSIGNED NOT NULL DEFAULT 0,
	        UNIQUE KEY cid (cid(191)),
	        KEY i_ip (ip(191)),
	        KEY i_passed (passed),
	        KEY i_date (`date`)
	    ";

		dbDelta( "CREATE TABLE `{$wpdb->bbcs_hits_cloud}` ($structure) $charset_collate;" );
	}

	public static function createSeTable(): void {
		global $wpdb;
		if ( empty( $wpdb->bbcs_se ) ) {
			return;
		}
		$charset_collate = $wpdb->get_charset_collate();
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$sql = "CREATE TABLE `{$wpdb->bbcs_se}` (
	        `id` INTEGER NOT NULL AUTO_INCREMENT,
	        `priority` INTEGER NOT NULL DEFAULT 100,
	        `search` TEXT NOT NULL,
	        `data` TEXT NOT NULL,
	        `rule` TEXT NOT NULL,
	        `comment` TEXT NOT NULL,
	        `disable` INTEGER NOT NULL,
	        PRIMARY KEY  (`id`),
	        UNIQUE KEY search (search(191))
	    		) $charset_collate;";

		dbDelta( $sql );
	}

	public static function createIpv4RulesTable(): void {
		global $wpdb;
		if ( empty( $wpdb->bbcs_ipv4rules ) ) {
			return;
		}
		$charset_collate = $wpdb->get_charset_collate();
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$sql = "CREATE TABLE `{$wpdb->bbcs_ipv4rules}` (
	        `id` BIGINT(20) NOT NULL AUTO_INCREMENT,
	        PRIMARY KEY  (`id`),
	        `priority` INTEGER NOT NULL DEFAULT 100,
	        `search` TEXT NOT NULL,
	        `ip1` VARCHAR(11) NOT NULL DEFAULT '',
	        `ip2` VARCHAR(11) NOT NULL DEFAULT '',
	        `rule` TEXT NOT NULL,
	        `comment` TEXT NOT NULL,
	        `expires` BIGINT(20) NOT NULL DEFAULT " . BOTBLOCKER_EXP_INF . ",
	        `disable` INTEGER NOT NULL DEFAULT 0,
	        `readonly` INTEGER NOT NULL DEFAULT 0,
	        UNIQUE KEY search (search(191)),
	        KEY ipv4range_disabled_index (disable, ip1, ip2)
	    ) $charset_collate;";

		dbDelta( $sql );
	}

	public static function createIpv6RulesTable(): void {
		global $wpdb;
		if ( empty( $wpdb->bbcs_ipv6rules ) ) {
			return;
		}
		$charset_collate = $wpdb->get_charset_collate();
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$sql = "CREATE TABLE `{$wpdb->bbcs_ipv6rules}` (
	        `id` BIGINT(20) NOT NULL AUTO_INCREMENT,
	        PRIMARY KEY  (`id`),
	        `priority` INTEGER NOT NULL DEFAULT 100,
	        `search` TEXT NOT NULL,
	        `ip1` BINARY(16) NOT NULL,
	        `ip2` BINARY(16) NOT NULL,
	        `rule` TEXT NOT NULL,
	        `comment` TEXT NOT NULL,
	        `expires` BIGINT(20) NOT NULL DEFAULT " . BOTBLOCKER_EXP_INF . ",
	        `disable` INTEGER NOT NULL DEFAULT 0,
	        `readonly` INTEGER NOT NULL DEFAULT 0,
	        UNIQUE KEY search (search(191)),
	        KEY ipv6range_disabled_index (disable, ip1, ip2)
	    ) $charset_collate;";

		dbDelta( $sql );
	}

	public static function createPathTable(): void {
		global $wpdb;
		if ( empty( $wpdb->bbcs_path ) ) {
			return;
		}
		$charset_collate = $wpdb->get_charset_collate();
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$sql = "CREATE TABLE `{$wpdb->bbcs_path}` (
	        `id` INTEGER NOT NULL AUTO_INCREMENT,
	        PRIMARY KEY  (`id`),
	        `priority` INT(11) NOT NULL DEFAULT 100,
	        `search` TEXT NOT NULL,
	        `rule` TEXT NOT NULL,
	        `comment` TEXT NOT NULL,
	        `disable` INT(1) NOT NULL DEFAULT 0,
	        UNIQUE KEY search (search(191))
	    ) $charset_collate;";

		dbDelta( $sql );
	}

	public static function createRulesTable(): void {
		global $wpdb;
		if ( empty( $wpdb->bbcs_rules ) ) {
			return;
		}
		$charset_collate = $wpdb->get_charset_collate();
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$sql = "CREATE TABLE `{$wpdb->bbcs_rules}` (
	        `id` INTEGER NOT NULL AUTO_INCREMENT,
	        PRIMARY KEY  (`id`),
	        `search` VARCHAR(255) AS (CONCAT(`type`, '=', `data`)) STORED UNIQUE,
	        `priority` INTEGER NOT NULL DEFAULT 1,
	        `type` TEXT NOT NULL,
	        `data` TEXT NOT NULL,
	        `expires` BIGINT(20) NOT NULL DEFAULT " . BOTBLOCKER_EXP_INF . ",
	        `disable` INTEGER NOT NULL DEFAULT 0,
	        `rule` TEXT NOT NULL,
	        `comment` TEXT NOT NULL,
	        KEY i_priority (priority)
	    ) $charset_collate;";

		dbDelta( $sql );
	}

	public static function createSettingsTable(): void {
		global $wpdb;
		if ( empty( $wpdb->bbcs_settings ) ) {
			return;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->bbcs_settings ) ) === $wpdb->bbcs_settings ) {
			return;
		}

		$charset_collate = $wpdb->get_charset_collate();
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$sql = "CREATE TABLE `{$wpdb->bbcs_settings}` (
	        `key` VARCHAR(191) NOT NULL UNIQUE,
	        `value` TEXT NOT NULL
	    ) $charset_collate;";

		dbDelta( $sql );
	}

	public static function createProxyTable(): void {
		global $wpdb;
		if ( empty( $wpdb->bbcs_proxy ) ) {
			return;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->bbcs_proxy ) ) === $wpdb->bbcs_proxy ) {
			return;
		}

		$charset_collate = $wpdb->get_charset_collate();
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$sql = "CREATE TABLE `{$wpdb->bbcs_proxy}` (
	        `id` INTEGER NOT NULL AUTO_INCREMENT,
	        PRIMARY KEY  (`id`),
 			`key` TEXT NOT NULL,
        	`value` TEXT NOT NULL,
        	`comment` TEXT NOT NULL,
        	`role` VARCHAR(20) NOT NULL DEFAULT 'edge',
	        `shared` TINYINT(1) NOT NULL DEFAULT 0,
	        UNIQUE KEY uniq_key (`key`(191))
	    ) $charset_collate;";

		dbDelta( $sql );
	}

	public static function createPtrcacheTable(): void {
		global $wpdb;
		if ( empty( $wpdb->bbcs_ptrcache ) ) {
			return;
		}
		$charset_collate = $wpdb->get_charset_collate();
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$sql = "CREATE TABLE `{$wpdb->bbcs_ptrcache}` (
	        `ip` VARCHAR(45) NOT NULL DEFAULT '',
	        `ptr` VARCHAR(255) NOT NULL DEFAULT '',
	        `date` INTEGER NOT NULL DEFAULT 0,
	        `etime` TEXT,
	        PRIMARY KEY (ip),
	        KEY i_date (date)
	    ) $charset_collate;";

		dbDelta( $sql );
	}

	public static function createLlmTrustedTable(): void {
		global $wpdb;
		if ( empty( $wpdb->bbcs_llm_trusted ) ) {
			return;
		}
		$charset_collate = $wpdb->get_charset_collate();
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$sql = "CREATE TABLE `{$wpdb->bbcs_llm_trusted}` (
			`id` INTEGER NOT NULL AUTO_INCREMENT,
			PRIMARY KEY  (`id`),
			`provider` VARCHAR(64) NOT NULL DEFAULT '',
			`provider_label` VARCHAR(128) NOT NULL DEFAULT '',
			`search` TEXT NOT NULL,
			`verified_ip_ranges` TEXT NOT NULL,
			`disabled` TINYINT NOT NULL DEFAULT 0,
			UNIQUE KEY provider (provider)
		) ENGINE=InnoDB $charset_collate;";

		dbDelta( $sql );
	}

	public static function createTlsFingerprintsTable(): void {
		global $wpdb;
		if ( empty( $wpdb->bbcs_tls_fingerprints ) ) {
			return;
		}
		$charset_collate = $wpdb->get_charset_collate();
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$sql = "CREATE TABLE `{$wpdb->bbcs_tls_fingerprints}` (
			`id` INTEGER NOT NULL AUTO_INCREMENT,
			PRIMARY KEY  (`id`),
			`fingerprint` VARCHAR(255) NOT NULL DEFAULT '',
			`category` VARCHAR(32) NOT NULL DEFAULT 'unknown',
			`ua_family` VARCHAR(64) NOT NULL DEFAULT '',
			`description` VARCHAR(255) NOT NULL DEFAULT '',
			`disabled` TINYINT NOT NULL DEFAULT 0,
			UNIQUE KEY fingerprint (fingerprint(191))
		) ENGINE=InnoDB $charset_collate;";

		dbDelta( $sql );
	}

	public static function createCountersTable(): void {
		global $wpdb;
		if ( empty( $wpdb->bbcs_counters ) ) {
			return;
		}
		$charset_collate = $wpdb->get_charset_collate();
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$sql = "CREATE TABLE `{$wpdb->bbcs_counters}` (
	        `id` INTEGER NOT NULL AUTO_INCREMENT,
	        PRIMARY KEY  (`id`),
	        `today_hits` INT(11) NOT NULL DEFAULT 0,
	        `today_blocked` INT(11) NOT NULL DEFAULT 0,
	        `total_hits` INT(11) NOT NULL DEFAULT 0,
	        `total_blocked` INT(11) NOT NULL DEFAULT 0,
	        `search_engine_visits` INT(11) NOT NULL DEFAULT 0,
	        `percent_requests_blocked` DECIMAL(5,2) AS (IF((total_hits + total_blocked) > 0, (total_blocked / (total_hits + total_blocked)) * 100, 0)) VIRTUAL,
	        `last_update` DATETIME NULL
	    ) $charset_collate;";

		dbDelta( $sql );
	}

	public static function createDailySummaryTable(): void {
		global $wpdb;
		if ( empty( $wpdb->bbcs_daily_summary ) ) {
			return;
		}
		$charset_collate = $wpdb->get_charset_collate();
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$sql = "CREATE TABLE `{$wpdb->bbcs_daily_summary}` (
	        `date_key` date NOT NULL,
	        `metric` varchar(32) NOT NULL,
	        `dim_key` varchar(128) NOT NULL DEFAULT '',
	        `val` bigint NOT NULL DEFAULT 0,
	        PRIMARY KEY  (date_key,metric,dim_key),
	        KEY idx_metric_date (metric,date_key)
	    ) $charset_collate;";

		dbDelta( $sql );
	}

	public static function tablesExist( bool $reset = false ): bool {
		global $wpdb;

		static $memo = array();
		$blog_id     = get_current_blog_id();
		if ( $reset ) {
			unset( $memo[ $blog_id ] );
		}
		if ( isset( $memo[ $blog_id ] ) ) {
			return $memo[ $blog_id ];
		}

		$requiredTables = array(
			$wpdb->bbcs_hits,
			$wpdb->bbcs_hits_suspicious,
			$wpdb->bbcs_hits_cloud,
			$wpdb->bbcs_se,
			$wpdb->bbcs_ipv4rules,
			$wpdb->bbcs_ipv6rules,
			$wpdb->bbcs_path,
			$wpdb->bbcs_rules,
			$wpdb->bbcs_settings,
			$wpdb->bbcs_ptrcache,
			$wpdb->bbcs_proxy,
			$wpdb->bbcs_counters,
			$wpdb->bbcs_page_filters,
			$wpdb->bbcs_daily_summary,
			$wpdb->bbcs_asn,
			$wpdb->bbcs_llm_trusted,
			$wpdb->bbcs_tls_fingerprints,
			$wpdb->bbcs_countries,
			$wpdb->bbcs_audit_log,
			$wpdb->bbcs_fingerprint,
			$wpdb->bbcs_sessions,
		);

		$requiredTables = array_values( array_unique( array_filter( $requiredTables, 'is_string' ) ) );
		if ( ! $requiredTables ) {
			$memo[ $blog_id ] = true;
			return true;
		}

		$ok = null;

		$placeholders = implode( ',', array_fill( 0, count( $requiredTables ), '%s' ) );

		// REVIEWER NOTE: Single-query check of BotBlocker-Security custom tables via information_schema with prepared IN list.
	    // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
		$sql = $wpdb->prepare(
			"SELECT COUNT(*)
	         FROM information_schema.tables
	         WHERE table_schema = DATABASE()
	           AND table_name IN ($placeholders)",
			$requiredTables
		);
	    // phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare

	    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
		$count = $wpdb->get_var( $sql );

		if ( $count !== null && $wpdb->last_error === '' ) {
			$ok = ( (int) $count === count( $requiredTables ) );
		}

		if ( $ok === null ) {
			// REVIEWER NOTE: Fallback single-query table list check using SHOW TABLES (some hosts restrict information_schema).
	        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$existingTables = $wpdb->get_col( 'SHOW TABLES' );

			if ( ! is_array( $existingTables ) || ! $existingTables ) {
				$ok = false;
			} else {
				$map = array_fill_keys( $existingTables, true );

				$ok = true;
				foreach ( $requiredTables as $t ) {
					if ( ! isset( $map[ $t ] ) ) {
						$ok = false;
						break;
					}
				}
			}
		}

		$memo[ $blog_id ] = (bool) $ok;

		return $memo[ $blog_id ];
	}

	public static function createPageFiltersTable(): void {
		global $wpdb;
		if ( empty( $wpdb->bbcs_page_filters ) ) {
			return;
		}
		$charset_collate = $wpdb->get_charset_collate();
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$sql = "CREATE TABLE `{$wpdb->bbcs_page_filters}` (
	        `id` INTEGER NOT NULL AUTO_INCREMENT,
	        PRIMARY KEY  (`id`),
	        `pattern` VARCHAR(191) NOT NULL,
	        `category` VARCHAR(32) NOT NULL,
	        UNIQUE KEY `pattern` (`pattern`)
	    ) $charset_collate;";

		dbDelta( $sql );
	}

	public static function createAsnTable(): void {
		global $wpdb;
		if ( empty( $wpdb->bbcs_asn ) ) {
			return;
		}
		$charset_collate = $wpdb->get_charset_collate();
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$sql = "CREATE TABLE `{$wpdb->bbcs_asn}` (
	        `id` INTEGER NOT NULL AUTO_INCREMENT,
	        PRIMARY KEY  (`id`),
	        `priority` INTEGER NOT NULL DEFAULT 50,
	        `asnum` BIGINT UNSIGNED NOT NULL,
	        `asname` VARCHAR(255) NOT NULL DEFAULT '',
	        `rule` VARCHAR(10) NOT NULL DEFAULT 'block',
	        `comment` VARCHAR(255) NOT NULL DEFAULT '',
	        `disable` TINYINT(1) NOT NULL DEFAULT 0,
	        UNIQUE KEY `asnum` (`asnum`)
	    ) $charset_collate;";

		dbDelta( $sql );
	}

	public static function createCountriesTable(): void {
		global $wpdb;
		if ( empty( $wpdb->bbcs_countries ) ) {
			return;
		}
		$charset_collate = $wpdb->get_charset_collate();
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$sql = "CREATE TABLE `{$wpdb->bbcs_countries}` (
	        `id` INTEGER NOT NULL AUTO_INCREMENT,
	        PRIMARY KEY  (`id`),
	        `priority` INTEGER NOT NULL DEFAULT 50,
	        `code` VARCHAR(2) NOT NULL,
	        `comment` VARCHAR(255) NOT NULL DEFAULT '',
	        `disable` TINYINT(1) NOT NULL DEFAULT 0,
	        `expires` BIGINT NOT NULL DEFAULT " . (int) BOTBLOCKER_EXP_INF . ",
	        UNIQUE KEY `code` (`code`)
	    ) $charset_collate;";

		dbDelta( $sql );
	}

	public static function createFingerprintTable(): void {
		global $wpdb;
		if ( empty( $wpdb->bbcs_fingerprint ) ) {
			return;
		}
		$charset_collate = $wpdb->get_charset_collate();
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$structure = "
	        `fingerprint` VARCHAR(64) NOT NULL,
	        `ip` VARCHAR(45) NOT NULL,
	        `first_seen` INTEGER NOT NULL DEFAULT 0,
	        `last_seen` INTEGER NOT NULL DEFAULT 0,
	        `block_count` INTEGER NOT NULL DEFAULT 0,
	        `allow_count` INTEGER NOT NULL DEFAULT 0,
	        `last_block_reason` TEXT NOT NULL,
	        `last_country` VARCHAR(2) NOT NULL DEFAULT '',
	        `status` VARCHAR(16) NOT NULL DEFAULT 'watch',
	        UNIQUE KEY fingerprint (fingerprint),
	        KEY i_status_last_seen (status, last_seen)
	    ";

		dbDelta( "CREATE TABLE `{$wpdb->bbcs_fingerprint}` ($structure) $charset_collate;" );
	}

	public static function createSessionsTable(): void {
		global $wpdb;
		if ( empty( $wpdb->bbcs_sessions ) ) {
			return;
		}
		$charset_collate = $wpdb->get_charset_collate();
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$sql = "CREATE TABLE `{$wpdb->bbcs_sessions}` (
			`session_id` CHAR(32) NOT NULL,
			`uid` VARCHAR(30) NOT NULL DEFAULT '',
			`ip` VARCHAR(45) NOT NULL DEFAULT '',
			`created` INT UNSIGNED NOT NULL DEFAULT 0,
			`expires` INT UNSIGNED NOT NULL DEFAULT 0,
			PRIMARY KEY (session_id),
			KEY i_expires (expires)
		) $charset_collate;";

		dbDelta( $sql );
	}

	public static function createAuditLogTable(): void {
		global $wpdb;
		if ( empty( $wpdb->bbcs_audit_log ) ) {
			return;
		}
		$charset_collate = $wpdb->get_charset_collate();
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$sql = "CREATE TABLE `{$wpdb->bbcs_audit_log}` (
			`id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			`event_key` VARCHAR(191) NOT NULL DEFAULT '',
			`severity` SMALLINT UNSIGNED NOT NULL DEFAULT 100,
			`actor_user_id` BIGINT UNSIGNED NOT NULL DEFAULT 0,
			`actor_username` VARCHAR(60) NOT NULL DEFAULT '',
			`actor_role` VARCHAR(60) NOT NULL DEFAULT '',
			`object_type` VARCHAR(60) NOT NULL DEFAULT '',
			`object_id` BIGINT UNSIGNED NOT NULL DEFAULT 0,
			`ip` VARCHAR(45) NOT NULL DEFAULT '',
			`context` VARCHAR(20) NOT NULL DEFAULT '',
			`request_path` VARCHAR(500) NOT NULL DEFAULT '',
			`user_agent` VARCHAR(255) NOT NULL DEFAULT '',
			`data` TEXT NOT NULL,
			`created_at` INT UNSIGNED NOT NULL DEFAULT 0,
			PRIMARY KEY (id),
			KEY i_created_at (created_at)
		) $charset_collate;";

		dbDelta( $sql );
	}

	public static function createEdgeStatsTable(): void {
		global $wpdb;
		if ( empty( $wpdb->bbcs_edge_stats ) ) {
			return;
		}
		$charset_collate = $wpdb->get_charset_collate();
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$sql = "CREATE TABLE `{$wpdb->bbcs_edge_stats}` (
			`id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			`peer` VARCHAR(64) NOT NULL DEFAULT '',
			`peer_key` VARCHAR(64) NOT NULL DEFAULT '',
			`family` TINYINT UNSIGNED NOT NULL DEFAULT 4,
			`asn` VARCHAR(32) NOT NULL DEFAULT '',
			`asname` VARCHAR(191) NOT NULL DEFAULT '',
			`ptr` VARCHAR(255) NOT NULL DEFAULT '',
			`header` VARCHAR(64) NOT NULL DEFAULT '',
			`hits` INT UNSIGNED NOT NULL DEFAULT 0,
			`bot_hits` INT UNSIGNED NOT NULL DEFAULT 0,
			`verified_hits` INT UNSIGNED NOT NULL DEFAULT 0,
			`clients` TEXT NOT NULL,
			`first_seen` BIGINT UNSIGNED NOT NULL DEFAULT 0,
			`last_seen` BIGINT UNSIGNED NOT NULL DEFAULT 0,
			`state` VARCHAR(32) NOT NULL DEFAULT '',
			`signature` VARCHAR(191) NOT NULL DEFAULT '',
			PRIMARY KEY (id),
			UNIQUE KEY peer_key (peer_key),
			KEY i_last_seen (last_seen)
		) $charset_collate;";

		dbDelta( $sql );
	}

	public static function installMuPlugin(): void {
		global $wp_filesystem;

		if ( empty( $wp_filesystem ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
			WP_Filesystem();
		}
		$plugin_relative_file = plugin_basename( BOTBLOCKER_DIR . 'botblocker-mu.php' );

		$mu_plugin_content  = "<?php\n";
		$mu_plugin_content .= "/*\n";
		$mu_plugin_content .= "Plugin Name: BotBlocker (MU Loader)\n";
		$mu_plugin_content .= "Description: Loads BotBlocker early as an MU plugin.\n";
		$mu_plugin_content .= "Author: GLOBUS.studio\n";
		$mu_plugin_content .= 'Version: ' . BOTBLOCKER_VERSION . "\n";
		$mu_plugin_content .= "*/\n\n";
		$mu_plugin_content .= "if ( defined('WP_PLUGIN_DIR') && file_exists( WP_PLUGIN_DIR . '/" . $plugin_relative_file . "' ) ) {\n";
		$mu_plugin_content .= "    require_once WP_PLUGIN_DIR . '/" . $plugin_relative_file . "';\n";
		$mu_plugin_content .= "    if ( class_exists( 'BotBlockerMu' ) ) {\n";
		$mu_plugin_content .= "        \$botBlocker = new BotBlockerMu();\n";
		$mu_plugin_content .= "        \$botBlocker->run();\n";
		$mu_plugin_content .= "    }\n";
		$mu_plugin_content .= "}\n";

		$mu_plugins_dir = WPMU_PLUGIN_DIR;
		$mu_plugin_file = trailingslashit( $mu_plugins_dir ) . 'botblocker-mu-plugin.php';

		if ( ! $wp_filesystem->is_dir( $mu_plugins_dir ) ) {
			$wp_filesystem->mkdir( $mu_plugins_dir, defined( 'FS_CHMOD_DIR' ) ? FS_CHMOD_DIR : 0755 );
		}

		$mode = defined( 'FS_CHMOD_FILE' ) ? FS_CHMOD_FILE : 0644;
		$wp_filesystem->put_contents( $mu_plugin_file, $mu_plugin_content, $mode );
		BotBlockerCache::clearFileCache();
	}

	public static function uninstallMuPlugin(): void {
		$mu_plugin_file = trailingslashit( WPMU_PLUGIN_DIR ) . 'botblocker-mu-plugin.php';

		if ( file_exists( $mu_plugin_file ) ) {
			wp_delete_file( $mu_plugin_file );
			clearstatcache( true );
		}
	}

	public static function deleteRuleFiles(): void {
		$files = array(
			BotBlockerMultisite::getDataDir() . 'search_engines.php',
			BotBlockerMultisite::getDataDir() . 'asn_rules.php',
			BotBlockerMultisite::getDataDir() . 'paths.php',
			BotBlockerMultisite::getDataDir() . 'rules.php',
			BotBlockerMultisite::getDataDir() . 'ip.php',
			BotBlockerMultisite::getDataDir() . 'geo_countries.php',
		);
		foreach ( $files as $file ) {
			if ( file_exists( $file ) ) {
				wp_delete_file( $file );
				clearstatcache( true );
			}
		}
	}

	/**
	 * @param array<string,mixed> $context Optional. e.g. array( 'reason' => 'mu_switch' ).
	 */
	public static function setEarlyInitEnabled( bool $enabled, array $context = array() ): bool {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$current = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT `value` FROM `{$wpdb->bbcs_settings}` WHERE `key` = %s",
				'early_init_enable'
			)
		);
		$already = ( $current !== null && ( (string) $current === '1' ) === $enabled );
		if ( $already ) {
			if ( ! $enabled && ! empty( $context['force_cleanup'] ) ) {
				do_action( 'bbcs_early_init_toggle', false, $context );
				return apply_filters( 'bbcs_early_init_files_ok', true, false );
			}
			return true;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->replace(
			$wpdb->bbcs_settings,
			array(
				'key'   => 'early_init_enable',
				'value' => $enabled ? '1' : '0',
			),
			array( '%s', '%s' )
		);

		// Mutual exclusivity: enabling early-init disables MU mode.
		if ( $enabled ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->replace(
				$wpdb->bbcs_settings,
				array(
					'key'   => 'mu_enable',
					'value' => '0',
				),
				array( '%s', '%s' )
			);
			self::uninstallMuPlugin();
		}

		do_action( 'bbcs_early_init_toggle', $enabled, $context );

		$files_ok = apply_filters( 'bbcs_early_init_files_ok', true, $enabled );

		if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
			BotBlockerFileRenderer::generateSettingsFile();
		}

		return $files_ok;
	}
}
