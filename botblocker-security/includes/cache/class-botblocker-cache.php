<?php
declare(strict_types=1);
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class BotBlockerCache {

	const FILE_CAP_DEFAULT = 2000;
	const FILE_CAP_MIN = 500;
	const FILE_CAP_MAX = 50000;
	const FILE_CAP_STEP = 500;
	const FILE_CACHE_FOLDERS = 16;
	const FILE_CACHE_TRIM_RATIO = 0.9;
	const RENAME_ATTEMPTS = 20;
	const RENAME_RETRY_USEC = 1000;
	const BACKEND_FLAGS = array( 'redis_enable', 'memcached_enable', 'apcu_enable' );

	// Only one cache backend may be on; a newly enabled one wins over one already on.
	public static function exclusiveBackends( array $requested, ?array $current = null ): array {
		if ( $current === null ) {
			$settings = BotBlocker::getInstance()->settings;
			$current  = array();
			if ( is_object( $settings ) ) {
				$current = get_object_vars( $settings );
			}
		}

		$flags = array();
		foreach ( self::BACKEND_FLAGS as $flag ) {
			if ( array_key_exists( $flag, $requested ) ) {
				$flags[ $flag ] = (int) $requested[ $flag ] === 1;
			} else {
				$flags[ $flag ] = (int) ( $current[ $flag ] ?? 0 ) === 1;
			}
		}

		$winner = '';
		foreach ( self::BACKEND_FLAGS as $flag ) {
			if ( $flags[ $flag ] && (int) ( $current[ $flag ] ?? 0 ) !== 1 ) {
				$winner = $flag;
				break;
			}
		}
		if ( $winner === '' ) {
			$winner = (string) array_search( true, $flags, true );
		}

		$result = array();
		foreach ( self::BACKEND_FLAGS as $flag ) {
			$result[ $flag ] = (int) ( $flag === $winner );
		}
		return $result;
	}

	public static function applyBackendSelection( array $requested, ?array $current = null ): array {
		$selection          = self::validateBackendSelection( $requested, $current );
		$selection['saved'] = self::saveBackendSelection( $selection['backends'] );
		if ( ! $selection['saved'] ) {
			$selection['warning'] = __( 'Cache settings could not be saved.', 'botblocker-security' );
			return $selection;
		}
		$settings = BotBlocker::getInstance()->settings;
		if ( is_object( $settings ) ) {
			foreach ( $selection['backends'] as $flag => $on ) {
				$settings->$flag = $on;
			}
		}
		return $selection;
	}

	private static function validateBackendSelection( array $requested, ?array $current = null ): array {
		$result = array( 'warning' => '', 'error' => '' );
		foreach ( self::BACKEND_FLAGS as $flag ) {
			if ( ( $requested[ $flag ] ?? 0 ) !== 1 ) {
				continue;
			}
			switch ( $flag ) {
				case 'redis_enable':
					$probe   = self::testRedisConnection();
					$warning = __( 'Redis backend is not reachable — the integration was left disabled.', 'botblocker-security' );
					break;
				case 'memcached_enable':
					$probe   = self::testMemcachedConnection();
					$warning = __( 'Memcached backend is not reachable — the integration was left disabled.', 'botblocker-security' );
					break;
				case 'apcu_enable':
					$probe   = self::testApcuConnection();
					$warning = __( 'APCu backend is not reachable — the integration was left disabled.', 'botblocker-security' );
					break;
			}
			if ( ! $probe['ok'] ) {
				$requested[ $flag ] = 0;
				$result['warning'] = $warning;
				$result['error']   = $probe['error'];
			}
		}

		if ( $result['warning'] !== '' && ! in_array( 1, $requested, true ) ) {
			$current = array();
		}
		$result['backends'] = self::exclusiveBackends( $requested, $current );
		return $result;
	}

	private static function saveBackendSelection( array $backends ): bool {
		global $wpdb;

		$rows = array();
		$args = array();
		foreach ( self::BACKEND_FLAGS as $flag ) {
			$rows[] = '(%s, %d)';
			$args[] = $flag;
			$args[] = $backends[ $flag ];
		}
		$values = implode( ', ', $rows );

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- $values holds only fixed (%s, %d) placeholder pairs
		$saved = $wpdb->query(
			$wpdb->prepare(
				"INSERT INTO `{$wpdb->bbcs_settings}` (`key`, `value`) VALUES {$values} ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)",
				$args
			)
		) !== false;
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
		return $saved;
	}

	/**
	 * Log debug message if debug and cache debug modes are enabled
	 *
	 * @param string $message Message to log
	 * @return void
	 */
	public static function logDebug( string $message ): void {
		if ( defined( 'BBCS_DEBUG' ) && BBCS_DEBUG && defined( 'BBCS_CACHE_DEBUG' ) && BBCS_CACHE_DEBUG ) {
			// REVIEWER NOTE: Conditional debug logging; gated behind BBCS_DEBUG + BBCS_CACHE_DEBUG and disabled in production.
			// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			error_log( '[BBCS DEBUG] [Cache] ' . $message );
		}
	}

	/**
	 * Atomic per-key counter rows in the options table (AUD-15/17). None of the
	 * shipped cache backends expose INCR/CAS, so a plain read-modify-write
	 * loses increments under concurrent attempts; a bare-int row updated by a
	 * single INSERT .. ON DUPLICATE KEY UPDATE statement cannot lose one.
	 */
	public static function readCounterRow( string $name ): int {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT CAST(option_value AS UNSIGNED) FROM {$wpdb->options} WHERE option_name = %s", $name ) );
	}

	public static function bumpCounterRow( string $name, int $seed ): void {
		global $wpdb;
		// REVIEWER NOTE: Direct DB query is the atomicity point — an UPSERT is the only primitive here that cannot lose a concurrent increment.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query(
			$wpdb->prepare(
				"INSERT INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %d, 'no') ON DUPLICATE KEY UPDATE option_value = CAST(option_value AS UNSIGNED) + 1",
				$name,
				$seed
			)
		);
	}

	/**
	 * Atomically consumes one slot of a persistent counter row. The
	 * conditional UPDATE is the cap check and the increment in one
	 * statement, so parallel attempts cannot both pass a spent budget
	 * (AUD-15). Returns false when the row already sits at the limit.
	 */
	public static function consumeCounterRow( string $name, int $limit ): bool {
		global $wpdb;
		$limit = max( 1, $limit );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query(
			$wpdb->prepare(
				"UPDATE {$wpdb->options} SET option_value = CAST(option_value AS UNSIGNED) + 1 WHERE option_name = %s AND CAST(option_value AS UNSIGNED) < %d",
				$name,
				$limit
			)
		);
		if ( $wpdb->rows_affected > 0 ) {
			return true;
		}
		$exists = $wpdb->get_var( $wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE option_name = %s", $name ) );
		if ( null !== $exists ) {
			return false;
		}
		$wpdb->query(
			$wpdb->prepare( "INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, 1, 'no')", $name )
		);
		if ( $wpdb->rows_affected > 0 ) {
			return true;
		}
		$wpdb->query(
			$wpdb->prepare(
				"UPDATE {$wpdb->options} SET option_value = CAST(option_value AS UNSIGNED) + 1 WHERE option_name = %s AND CAST(option_value AS UNSIGNED) < %d",
				$name,
				$limit
			)
		);
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return $wpdb->rows_affected > 0;
	}

	public static function deleteCounterRow( string $name ): void {
		delete_option( $name );
	}

	/**
	 * @return BBCS_RedisStorage|BBCS_MemcachedStorage|BBCS_ApcuStorage|null
	 */
	public static function connect() {
		global $wpdb;
		$BBCS      = BotBlocker::getInstance();
		$lastError = '';

		if (
			isset( $BBCS->settings->redis_enable ) &&
			$BBCS->settings->redis_enable === 1
		) {
			if ( get_transient( 'bbcs_redis_unavailable' ) ) {
				// Fast-fail during a transient outage; retried after the TTL.
				$BBCS->settings->redis_enable = 0;
			} else {
				try {
					require_once BOTBLOCKER_DIR . 'includes/cache/class-redis-storage.php';

					$redis = BBCS_RedisStorage::getInstance(
						$BBCS->settings->redis_host ?? '127.0.0.1',
						$BBCS->settings->redis_port ?? 6379,
						$BBCS->settings->redis_password ?? '',
						$BBCS->settings->redis_prefix ?? BOTBLOCKER_PREFIX,
						$BBCS->settings->redis_database ?? 0
					);

					if ( $redis && $redis->isAvailable() ) {
						delete_transient( 'bbcs_redis_unavailable' );
						return $redis;
					}

					// Transient outage: degrade the runtime only — never persist
					// redis_enable=0, or the backend stays disabled forever.
					$BBCS->settings->redis_enable = 0;
					set_transient( 'bbcs_redis_unavailable', 1, 60 );
					self::logDebug( 'Redis connection failed: ' . $redis->getLastError() . ' — transient outage, retry in 60s' );
				} catch ( \Exception $e ) {
					$BBCS->settings->redis_enable = 0;
					set_transient( 'bbcs_redis_unavailable', 1, 60 );
					self::logDebug( 'Redis exception: ' . $e->getMessage() . ' — transient outage, retry in 60s' );
				}
			}
		}

		if ( isset( $BBCS->settings->memcached_enable ) && $BBCS->settings->memcached_enable === 1 ) {
			if ( get_transient( 'bbcs_memcached_unavailable' ) ) {
				// Fast-fail during a transient outage; retried after the TTL.
				$BBCS->settings->memcached_enable = 0;
			} else {
				try {
					require_once BOTBLOCKER_DIR . 'includes/cache/class-memcached-storage.php';

					$mmc = BBCS_MemcachedStorage::getInstance(
						$BBCS->settings->memcached_host ?? '127.0.0.1',
						$BBCS->settings->memcached_port ?? 11211,
						$BBCS->settings->memcached_prefix ?? BOTBLOCKER_PREFIX
					);

					if ( $mmc && $mmc->isAvailable() ) {
						delete_transient( 'bbcs_memcached_unavailable' );
						return $mmc;
					}

					// Transient outage: degrade the runtime only — never persist
					// memcached_enable=0, or the backend stays disabled forever.
					$BBCS->settings->memcached_enable = 0;
					set_transient( 'bbcs_memcached_unavailable', 1, 60 );
					self::logDebug( 'Memcached connection failed: ' . $mmc->getLastError() . ' — transient outage, retry in 60s' );
				} catch ( \Exception $e ) {
					$BBCS->settings->memcached_enable = 0;
					set_transient( 'bbcs_memcached_unavailable', 1, 60 );
					self::logDebug( 'Memcached exception: ' . $e->getMessage() . ' — transient outage, retry in 60s' );
				}
			}
		}

		if ( isset( $BBCS->settings->apcu_enable ) && $BBCS->settings->apcu_enable === 1 ) {
			if ( get_transient( 'bbcs_apcu_unavailable' ) ) {
				// Fast-fail during a transient outage; retried after the TTL.
				$BBCS->settings->apcu_enable = 0;
			} else {
				try {
					require_once BOTBLOCKER_DIR . 'includes/cache/class-apcu-storage.php';

					$apcu = BBCS_ApcuStorage::getInstance(
						$BBCS->settings->apcu_prefix ?? BOTBLOCKER_PREFIX
					);

					if ( $apcu && $apcu->isAvailable() ) {
						delete_transient( 'bbcs_apcu_unavailable' );
						return $apcu;
					}
				} catch ( \Exception $e ) {
					self::logDebug( 'APCu exception: ' . $e->getMessage() );
				}

				// CLI runs with APCu disabled by default (apcu.enable_cli=0),
				// so a CLI miss is SAPI-normal, not a web-pool outage.
				if ( PHP_SAPI !== 'cli' && PHP_SAPI !== 'phpdbg' ) {
					$BBCS->settings->apcu_enable = 0;
					set_transient( 'bbcs_apcu_unavailable', 1, 60 );
					self::logDebug( 'APCu connection failed — transient outage, retry in 60s' );
				} else {
					self::logDebug( 'APCu unavailable under CLI — no outage recorded' );
				}
			}
		}

		return null;
	}

	public static function isRedisAvailable(): bool {
		try {
			require_once BOTBLOCKER_DIR . 'includes/cache/class-redis-storage.php';
			$BBCS = BotBlocker::getInstance();

			$redis = BBCS_RedisStorage::getInstance(
				$BBCS->settings->redis_host ?? '127.0.0.1',
				$BBCS->settings->redis_port ?? 6379,
				$BBCS->settings->redis_password ?? '',
				$BBCS->settings->redis_prefix ?? BOTBLOCKER_PREFIX,
				$BBCS->settings->redis_database ?? 0
			);

			$available = $redis && $redis->isAvailable();

			if ( ! $available ) {
				self::logDebug( 'Redis availability check failed: ' . $redis->getLastError() );
			}

			return $available;
		} catch ( \Exception $e ) {
			self::logDebug( 'Redis availability check exception: ' . $e->getMessage() );
			return false;
		}
	}

	public static function isMemcachedAvailable(): bool {
		try {
			require_once BOTBLOCKER_DIR . 'includes/cache/class-memcached-storage.php';
			$BBCS = BotBlocker::getInstance();

			$mmc = BBCS_MemcachedStorage::getInstance(
				$BBCS->settings->memcached_host ?? '127.0.0.1',
				$BBCS->settings->memcached_port ?? 11211,
				$BBCS->settings->memcached_prefix ?? BOTBLOCKER_PREFIX
			);

			$available = $mmc && $mmc->isAvailable();

			if ( ! $available ) {
				self::logDebug( 'Memcached availability check failed: ' . $mmc->getLastError() );
			}

			return $available;
		} catch ( \Exception $e ) {
			self::logDebug( 'Memcached availability check exception: ' . $e->getMessage() );
			return false;
		}
	}

	public static function isApcuAvailable(): bool {
		try {
			require_once BOTBLOCKER_DIR . 'includes/cache/class-apcu-storage.php';
			$BBCS = BotBlocker::getInstance();

			$apcu = BBCS_ApcuStorage::getInstance(
				$BBCS->settings->apcu_prefix ?? BOTBLOCKER_PREFIX
			);

			$available = $apcu && $apcu->isAvailable();

			if ( ! $available ) {
				self::logDebug( 'APCu availability check failed: ' . $apcu->getLastError() );
			}

			return $available;
		} catch ( \Exception $e ) {
			self::logDebug( 'APCu availability check exception: ' . $e->getMessage() );
			return false;
		}
	}

	/**
	 * Explicit connection probe for the Redis backend. Bypasses the retry
	 * throttle so an admin action always gets a fresh answer. Reads the
	 * current settings when no explicit parameter is supplied.
	 *
	 * @param string|null $host
	 * @param string|int|null $port
	 * @param string|null $password
	 * @param string|null $prefix
	 * @param string|int|null $database
	 * @return array{ok:bool,error?:string}
	 */
	public static function testRedisConnection( $host = null, $port = null, $password = null, $prefix = null, $database = null ): array {
		$BBCS = BotBlocker::getInstance();

		$host     = ( $host === null || $host === '' ) ? ( isset( $BBCS->settings->redis_host ) && $BBCS->settings->redis_host !== '' ? (string) $BBCS->settings->redis_host : '127.0.0.1' ) : (string) $host;
		$port     = ( $port === null || $port === '' ) ? ( isset( $BBCS->settings->redis_port ) && $BBCS->settings->redis_port !== '' ? (int) $BBCS->settings->redis_port : 6379 ) : (int) $port;
		$password = ( $password === null ) ? ( isset( $BBCS->settings->redis_password ) ? (string) $BBCS->settings->redis_password : '' ) : (string) $password;
		$prefix   = ( $prefix === null || $prefix === '' ) ? ( isset( $BBCS->settings->redis_prefix ) && $BBCS->settings->redis_prefix !== '' ? (string) $BBCS->settings->redis_prefix : BOTBLOCKER_PREFIX ) : (string) $prefix;
		$database = ( $database === null ) ? ( isset( $BBCS->settings->redis_database ) ? (int) $BBCS->settings->redis_database : 0 ) : (int) $database;

		try {
			require_once BOTBLOCKER_DIR . 'includes/cache/class-redis-storage.php';

			// A fresh instance: the singleton is param-locked on first call and
			// throttles reconnects — an explicit probe must test exactly the
			// supplied configuration, not whatever the request cached earlier.
			BBCS_RedisStorage::resetInstance();
			$storage = BBCS_RedisStorage::getInstance( $host, $port, $password, $prefix, $database );

			if ( ! $storage->isAvailable() ) {
				return array( 'ok' => false, 'error' => (string) $storage->getLastError() );
			}

			return array( 'ok' => true );
		} catch ( \Exception $e ) {
			return array( 'ok' => false, 'error' => (string) $e->getMessage() );
		}
	}

	/**
	 * Explicit connection probe for the Memcached backend. Reads the current
	 * settings when no explicit parameter is supplied.
	 *
	 * @param string|null $host
	 * @param int|null $port
	 * @param string|null $prefix
	 * @return array{ok:bool,error?:string}
	 */
	public static function testMemcachedConnection( $host = null, $port = null, $prefix = null ): array {
		$BBCS = BotBlocker::getInstance();

		$host   = ( $host === null || $host === '' ) ? ( isset( $BBCS->settings->memcached_host ) && $BBCS->settings->memcached_host !== '' ? (string) $BBCS->settings->memcached_host : '127.0.0.1' ) : (string) $host;
		$port   = ( $port === null || $port === '' ) ? ( isset( $BBCS->settings->memcached_port ) && $BBCS->settings->memcached_port !== '' ? (int) $BBCS->settings->memcached_port : 11211 ) : (int) $port;
		$prefix = ( $prefix === null || $prefix === '' ) ? ( isset( $BBCS->settings->memcached_prefix ) && $BBCS->settings->memcached_prefix !== '' ? (string) $BBCS->settings->memcached_prefix : BOTBLOCKER_PREFIX ) : (string) $prefix;

		try {
			require_once BOTBLOCKER_DIR . 'includes/cache/class-memcached-storage.php';

			// Fresh instance, same rationale as testRedisConnection().
			BBCS_MemcachedStorage::resetInstance();
			$storage = BBCS_MemcachedStorage::getInstance( $host, $port, $prefix );

			if ( ! $storage->isAvailable() ) {
				return array( 'ok' => false, 'error' => (string) $storage->getLastError() );
			}

			return array( 'ok' => true );
		} catch ( \Exception $e ) {
			return array( 'ok' => false, 'error' => (string) $e->getMessage() );
		}
	}

	/**
	 * Explicit connection probe for the APCu backend. Reads the current
	 * settings when no explicit parameter is supplied.
	 *
	 * @param string|null $prefix
	 * @return array{ok:bool,error?:string}
	 */
	public static function testApcuConnection( $prefix = null ): array {
		$BBCS = BotBlocker::getInstance();

		$prefix = ( $prefix === null || $prefix === '' )
			? ( isset( $BBCS->settings->apcu_prefix ) && $BBCS->settings->apcu_prefix !== '' ? (string) $BBCS->settings->apcu_prefix : BOTBLOCKER_PREFIX )
			: (string) $prefix;

		if ( BotBlockerEnv::check_apcu() !== 1 ) {
			return array( 'ok' => false, 'error' => 'APCu extension not installed or disabled' );
		}

		try {
			require_once BOTBLOCKER_DIR . 'includes/cache/class-apcu-storage.php';

			BBCS_ApcuStorage::resetInstance();
			$storage = BBCS_ApcuStorage::getInstance( $prefix );

			if ( ! $storage->isAvailable() ) {
				return array( 'ok' => false, 'error' => 'APCu is available but store/fetch test failed' );
			}

			return array( 'ok' => true );
		} catch ( \Exception $e ) {
			return array( 'ok' => false, 'error' => (string) $e->getMessage() );
		}
	}

	public static function isBackendReachable( string $backend ): bool {
		$key    = 'bbcs_' . $backend . '_reachable';
		$cached = get_transient( $key );
		if ( $cached === 'yes' || $cached === 'no' ) {
			return $cached === 'yes';
		}

		if ( $backend === 'redis' ) {
			$probe = self::testRedisConnection();
		} elseif ( $backend === 'memcached' ) {
			$probe = self::testMemcachedConnection();
		} else {
			$probe = self::testApcuConnection();
		}

		$reachable = ! empty( $probe['ok'] );
		set_transient( $key, $reachable ? 'yes' : 'no', MINUTE_IN_SECONDS );
		return $reachable;
	}

	public static function flush(): bool {
		$BBCS    = BotBlocker::getInstance();
		$flushed = false;

		try {
			require_once BOTBLOCKER_DIR . 'includes/cache/class-redis-storage.php';

			$redis = BBCS_RedisStorage::getInstance(
				$BBCS->settings->redis_host ?? '127.0.0.1',
				$BBCS->settings->redis_port ?? 6379,
				$BBCS->settings->redis_password ?? '',
				$BBCS->settings->redis_prefix ?? BOTBLOCKER_PREFIX,
				$BBCS->settings->redis_database ?? 0
			);

			if ( $redis && $redis->isAvailable() ) {
				$redis->rotateCacheGeneration();
				$flushed = true;

				self::logDebug( 'Redis cache generation rotated successfully' );
			} else {
				self::logDebug( 'Redis cache generation rotation skipped: not available' );
			}
		} catch ( \Exception $e ) {
			self::logDebug( 'Redis cache generation rotation exception: ' . $e->getMessage() );
		}

		try {
			require_once BOTBLOCKER_DIR . 'includes/cache/class-memcached-storage.php';

			$mmc = BBCS_MemcachedStorage::getInstance(
				$BBCS->settings->memcached_host ?? '127.0.0.1',
				$BBCS->settings->memcached_port ?? 11211,
				$BBCS->settings->memcached_prefix ?? BOTBLOCKER_PREFIX
			);

			if ( $mmc && $mmc->isAvailable() ) {
				$mmc->rotateCacheGeneration();
				$flushed = true;

				self::logDebug( 'Memcached cache generation rotated successfully' );
			} else {
				self::logDebug( 'Memcached cache generation rotation skipped: not available' );
			}
		} catch ( \Exception $e ) {
			self::logDebug( 'Memcached cache generation rotation exception: ' . $e->getMessage() );
		}

		if ( isset( $BBCS->settings->apcu_enable ) && $BBCS->settings->apcu_enable === 1 ) {
			try {
				require_once BOTBLOCKER_DIR . 'includes/cache/class-apcu-storage.php';

				$apcu = BBCS_ApcuStorage::getInstance(
					$BBCS->settings->apcu_prefix ?? BOTBLOCKER_PREFIX
				);

				if ( $apcu && $apcu->isAvailable() ) {
					$apcu->flush();
					$flushed = true;

					self::logDebug( 'APCu cache flushed successfully' );
				} else {
					self::logDebug( 'APCu flush skipped: not available' );
				}
			} catch ( \Exception $e ) {
				self::logDebug( 'APCu flush exception: ' . $e->getMessage() );
			}
		} else {
			self::logDebug( 'APCu flush skipped: backend disabled' );
		}

		return $flushed;
	}

	public static function getPrefix( string $sub ): string {
		$BBCS    = BotBlocker::getInstance();
		$ip_hash = md5( (string) ( $BBCS->ip ?? '' ) );

		if ( isset( $BBCS->settings->redis_enable ) && $BBCS->settings->redis_enable == 1 ) {
			$prefix = $BBCS->settings->redis_prefix . BotBlockerMultisite::getCurrentSiteClear() . $sub . $ip_hash; //BBCS-MULTISITE
			self::logDebug( 'Using Redis prefix: ' . $prefix );
			return $prefix;
		}

		if ( isset( $BBCS->settings->memcached_enable ) && $BBCS->settings->memcached_enable == 1 ) {
			$prefix = $BBCS->settings->memcached_prefix . BotBlockerMultisite::getCurrentSiteClear() . $sub . $ip_hash; //BBCS-MULTISITE
			self::logDebug( 'Using Memcached prefix: ' . $prefix );
			return $prefix;
		}

		if ( isset( $BBCS->settings->apcu_enable ) && $BBCS->settings->apcu_enable == 1 ) {
			$prefix = $BBCS->settings->apcu_prefix . BotBlockerMultisite::getCurrentSiteClear() . $sub . $ip_hash; //BBCS-MULTISITE
			self::logDebug( 'Using APCu prefix: ' . $prefix );
			return $prefix;
		}

		$prefix = 'WP_trsnt' . $sub . $ip_hash;
		self::logDebug( 'Using transient prefix: ' . $prefix );
		return $prefix;
	}

	/**
	 * @param string $cache_key
	 * @return array|null
	 */
	private static $memoryCache = array();

	public static function getCacheData( string $cache_key ) {
		if ( array_key_exists( $cache_key, self::$memoryCache ) ) {
			return self::$memoryCache[ $cache_key ];
		}
		try {
			$storage = self::connect();

			if ( $storage !== null ) {
				$cached_data = $storage->get( $cache_key );

				if ( $cached_data !== null ) {
					self::logDebug( 'Cache hit for key: ' . $cache_key . ' from ' . get_class( $storage ) );
				}
			} else {
				$cached_data = self::fileGet( $cache_key );

				if ( $cached_data !== null ) {
					self::logDebug( 'Cache hit for key: ' . $cache_key . ' from file cache' );
				}
			}

			if ( empty( $cached_data ) ) {
				self::logDebug( 'Cache miss for key: ' . $cache_key );
			}

			$result = is_array( $cached_data ) ? $cached_data : null;
			self::$memoryCache[ $cache_key ] = $result;
			return $result;
		} catch ( \Exception $e ) {
			self::logDebug( 'Error getting cached data: ' . $e->getMessage() );
			return null;
		}
	}

	/**
	 * @param string $cache_key
	 * @param mixed  $data
	 * @param int    $ttl
	 * @return bool
	 */
	public static function setCacheData( string $cache_key, $data, int $ttl ): bool {
		unset( self::$memoryCache[ $cache_key ] );
		try {
			if ( empty( $data ) || ! is_array( $data ) ) {
				self::logDebug( 'Skipping cache storage for invalid data (key: ' . $cache_key . ')' );
				return false;
			}

			$storage = self::connect();

			if ( $storage !== null ) {
				$result = $storage->set( $cache_key, $data, $ttl );

				if ( $result ) {
					self::logDebug( 'Data cached successfully in ' . get_class( $storage ) . ' with key: ' . $cache_key . ' (TTL: ' . $ttl . 's)' );
				} else {
					self::logDebug( 'Failed to cache data in ' . get_class( $storage ) . ' with key: ' . $cache_key );
				}

				return $result;
			} else {
				$result = self::fileSet( $cache_key, $data, $ttl );

				if ( $result ) {
					self::logDebug( 'Data cached successfully in file cache with key: ' . $cache_key . ' (TTL: ' . $ttl . 's)' );
				} else {
					self::logDebug( 'Failed to cache data in file cache with key: ' . $cache_key );
				}

				return $result;
			}
		} catch ( \Exception $e ) {
			self::logDebug( 'Error caching data: ' . $e->getMessage() );
			return false;
		}
	}

	public static function deleteCacheData( string $cache_key ): void {
		unset( self::$memoryCache[ $cache_key ] );
		try {
			$storage = self::connect();
			if ( $storage !== null ) {
				$storage->delete( $cache_key );
			}
			self::fileDelete( $cache_key );
		} catch ( \Exception $e ) {
			self::logDebug( 'Error deleting cache: ' . $e->getMessage() );
		}
	}

	private static function cacheDir(): string {
		$dir = BotBlockerMultisite::getDataDir() . 'cache/';
		if ( ! is_dir( $dir ) ) {
			wp_mkdir_p( $dir );
		}
		return $dir;
	}

	private static function migrateFileCache( string $dir ): void {
		if ( ! is_file( $dir . '.layout-v2' ) ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
			$handle = @fopen( $dir . '0.lock', 'c' );
			if ( $handle ) {
				try {
					if ( flock( $handle, LOCK_EX ) && ! is_file( $dir . '.layout-v2' ) ) {
						$entries = @scandir( $dir, SCANDIR_SORT_NONE );
						foreach ( (array) $entries as $entry ) {
							if ( preg_match( '/^[a-f0-9]{32}\.(cache|lock|cache\.[0-9]+\.tmp)$/D', $entry ) && is_file( $dir . $entry ) ) {
								// phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink
								@unlink( $dir . $entry );
							}
						}
						// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_touch
						@touch( $dir . '.layout-v2' );
					}
				} finally {
					flock( $handle, LOCK_UN );
					// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
					fclose( $handle );
				}
			}
		}
	}

	private static function cacheFilePath( string $key ): string {
		$hash = md5( $key );
		return self::cacheDir() . $hash[0] . '/' . $hash . '.cache';
	}

	public static function fileGet( string $key ) {
		$file = self::cacheFilePath( $key );
		$content = @file_get_contents( $file );
		if ( $content === false ) {
			return self::transientFallbackGet( $key );
		}
		$data = @unserialize( $content, array( 'allowed_classes' => false ) );
		if ( ! is_array( $data ) || ! array_key_exists( 'd', $data ) || ! array_key_exists( 'e', $data ) ) {
			return self::transientFallbackGet( $key );
		}
		if ( time() > (int) $data['e'] ) {
			return self::transientFallbackGet( $key );
		}
		return $data['d'];
	}

	public static function sanitizeFileCap( $value ): int {
		return is_scalar( $value ) && is_numeric( $value ) ? max( self::FILE_CAP_MIN, min( self::FILE_CAP_MAX, (int) $value ) ) : self::FILE_CAP_DEFAULT;
	}

	public static function transientsEnabled(): bool {
		$BBCS = BotBlocker::getInstance();
		if ( ! isset( $BBCS->settings->transients_enable ) ) {
			return true;
		}
		return (int) $BBCS->settings->transients_enable === 1;
	}

	private static function transientFallbackGet( string $key ) {
		if ( ! self::transientsEnabled() ) {
			self::logDebug( 'Transient fallback disabled by setting (get key: ' . $key . ')' );
			return null;
		}
		$value = get_transient( $key );
		if ( $value === false ) {
			return null;
		}
		return is_array( $value ) ? $value : null;
	}

	public static function fileSet( string $key, $data, int $ttl, $held_lock = null ): bool {
		$lock_path = self::cacheDir() . md5( $key )[0] . '.lock';
		if ( is_resource( $held_lock ) && stream_get_meta_data( $held_lock )['uri'] === $lock_path ) {
			return self::writeFile( $key, $data, $ttl );
		}
		$handle = self::fileLock( $key );
		if ( $handle === false ) {
			return self::transientFallbackSet( $key, $data, $ttl );
		}
		try {
			if ( ! flock( $handle, LOCK_EX ) ) {
				return self::transientFallbackSet( $key, $data, $ttl );
			}
			return self::writeFile( $key, $data, $ttl );
		} finally {
			flock( $handle, LOCK_UN );
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
			fclose( $handle );
		}
	}

	private static function writeFile( string $key, $data, int $ttl ): bool {
		$file = self::cacheFilePath( $key );
		$dir = dirname( $file ) . '/';
		if ( ! is_dir( $dir ) && ! wp_mkdir_p( $dir ) ) {
			return self::transientFallbackSet( $key, $data, $ttl );
		}
		clearstatcache( true, $file );
		if ( ! is_file( $file ) && ! self::trimFolder( $dir ) ) {
			return self::transientFallbackSet( $key, $data, $ttl );
		}
		$tmp = $dir . 'write.tmp';
		$payload = serialize( array( 'd' => $data, 'e' => time() + $ttl ) );
		try {
			if ( @file_put_contents( $tmp, $payload ) === false ) {
				return self::transientFallbackSet( $key, $data, $ttl );
			}
			$renamed = false;
			for ( $attempt = 0; $attempt < self::RENAME_ATTEMPTS; $attempt++ ) {
				// phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename
				if ( @rename( $tmp, $file ) ) {
					$renamed = true;
					break;
				}
				usleep( self::RENAME_RETRY_USEC );
			}
			if ( ! $renamed ) {
				// phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink
				@unlink( $file );
				// phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename
				$renamed = @rename( $tmp, $file );
			}
			if ( ! $renamed ) {
				return self::transientFallbackSet( $key, $data, $ttl );
			}
			delete_transient( $key );
			return true;
		} finally {
			if ( is_file( $tmp ) ) {
				// phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink
				@unlink( $tmp );
			}
		}
	}

	private static function trimFolder( string $dir ): bool {
		$quota = (int) floor( self::sanitizeFileCap( BotBlocker::getInstance()->settings->file_cache_max_files ?? self::FILE_CAP_DEFAULT ) / self::FILE_CACHE_FOLDERS );
		$entries = @scandir( $dir, SCANDIR_SORT_NONE );
		if ( $entries === false ) {
			return false;
		}
		$entries = array_values( array_diff( $entries, array( '.', '..' ) ) );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink
		@unlink( $dir . 'write.tmp' );
		$entries = array_values( array_diff( $entries, array( 'write.tmp' ) ) );
		if ( count( $entries ) < $quota - 1 ) {
			return true;
		}
		$live = array();
		foreach ( $entries as $entry ) {
			$path = $dir . $entry;
			clearstatcache( true, $path );
			$mtime = @filemtime( $path );
			if ( $mtime === false ) {
				continue;
			}
			$live[ $path ] = $mtime;
		}
		asort( $live, SORT_NUMERIC );
		$target = (int) floor( $quota * self::FILE_CACHE_TRIM_RATIO );
		foreach ( $live as $path => $mtime ) {
			if ( count( $live ) <= $target ) {
				break;
			}
			// phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink
			if ( @unlink( $path ) ) {
				unset( $live[ $path ] );
			}
		}
		return count( $live ) < $quota - 1;
	}

	private static function transientFallbackSet( string $key, $data, int $ttl ): bool {
		if ( ! self::transientsEnabled() ) {
			self::logDebug( 'Transient fallback disabled by setting (set key: ' . $key . ')' );
			return false;
		}
		return set_transient( $key, $data, $ttl );
	}

	public static function fileDelete( string $key ): bool {
		$file = self::cacheFilePath( $key );
		$deleted = false;
		if ( file_exists( $file ) ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink
			$deleted = (bool) @unlink( $file );
		}
		delete_transient( $key );
		return $deleted;
	}

	/**
	 * @return array<int,string>
	 */
	private static function fileCachePaths(): array {
		$dir   = self::cacheDir();
		$paths = array();
		for ( $bbcs_index = 0; $bbcs_index < self::FILE_CACHE_FOLDERS; $bbcs_index++ ) {
			$folder  = $dir . dechex( $bbcs_index ) . '/';
			$entries = @scandir( $folder, SCANDIR_SORT_NONE );
			if ( ! is_array( $entries ) ) {
				continue;
			}
			foreach ( $entries as $entry ) {
				if ( ! preg_match( '/^[a-f0-9]{32}\.cache$/D', $entry ) ) {
					continue;
				}
				$path = $folder . $entry;
				if ( is_file( $path ) ) {
					$paths[] = $path;
				}
			}
		}
		return $paths;
	}

	public static function fileCacheCount(): int {
		return count( self::fileCachePaths() );
	}

	public static function clearFileCacheBuckets(): bool {
		$ok = true;
		foreach ( self::fileCachePaths() as $path ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink
			if ( ! @unlink( $path ) ) {
				$ok = false;
			}
		}
		return $ok;
	}

	public static function fileLock( string $key ) {
		$dir = self::cacheDir();
		self::migrateFileCache( $dir );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		return @fopen( $dir . md5( $key )[0] . '.lock', 'c' );
	}

	public static function resetHealthTransients(): bool {
		try {
			$transient_key_health_list = 'bbcs_site_health_list';
			$transient_key_health      = 'bbcs_site_health';
			$transient_key_health_full = 'bbcs_health_full_html_';

			$result1 = delete_transient( $transient_key_health_list );
			$result2 = delete_transient( $transient_key_health );
			$result3 = delete_transient( $transient_key_health_full );

			self::logDebug(
				'Health transients reset: ' .
				( $result1 ? 'Success' : 'Failed' ) . ' / ' .
				( $result2 ? 'Success' : 'Failed' ) . ' / ' .
				( $result3 ? 'Success' : 'Failed' )
			);

			return $result1 && $result2 && $result3;
		} catch ( \Exception $e ) {
			self::logDebug( 'Error resetting health transients: ' . $e->getMessage() );
			return false;
		}
	}

	public static function clearTransients(): bool {
		try {
				$transient_keys = array(
					'bbcs_get_statistics',
					'bbcs_get_statistics_period',
					'bbcs_display_daily_hits_chart',
					'bbcs_display_hits_and_uniques_chart',
					'bbcs_display_visitors_jsvectormap',
					'bbcs_top_ips',
					'bbcs_top_countries',
					'bbcs_top_devices',
					'bbcs_top_browsers',
					'bbcs_latest_hits_shortcode',
					'bbcs_site_health_list',
					'bbcs_health_full_html_',
					'bbcs_site_health',
					'bbcs_cloud_connection_failed_alert',
					'bbcs_missing_files_alert',
					'bbcs_rules_stat',
					'bbcs_botblocker_news_feed',
					'bbcs_database_update',
					'bbcs_database_total',
					'bbcs_cloud_api_status_transient', // managed by BotBlockerCache; cleans up legacy DB data
				);

				$success_count = 0;
				foreach ( $transient_keys as $key ) {
					if ( delete_transient( $key ) ) {
						++$success_count;
					}
				}

				self::logDebug( 'UI transients cleared: ' . $success_count . ' of ' . count( $transient_keys ) );

				return true;

		} catch ( \Exception $e ) {
			self::logDebug( 'Error clearing UI transients: ' . $e->getMessage() );
			return false;
		}
	}

	/**
	 * Prefix sweep for transients whose names are not in the fixed UI list
	 * (shortcode cache keys, chart windows, alerts, challenge tokens...).
	 * delete_transient() is used per discovered name so an external object
	 * cache is invalidated as well; a backend without key enumeration gets a
	 * transient-group flush (the admin action is explicitly "clear all
	 * transients").
	 */
	public static function clearTransientsByMask( string $prefix = 'bbcs_' ): int {
		global $wpdb;

		$base_like = $wpdb->esc_like( '_transient_' . $prefix ) . '%';
		$ttl_like  = $wpdb->esc_like( '_transient_timeout_' . $prefix ) . '%';

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$names = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
				$base_like,
				$ttl_like
			)
		);
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		$transients = array();
		foreach ( (array) $names as $option_name ) {
			$option_name = (string) $option_name;
			if ( strpos( $option_name, '_transient_timeout_' ) === 0 ) {
				$transients[] = substr( $option_name, strlen( '_transient_timeout_' ) );
			} elseif ( strpos( $option_name, '_transient_' ) === 0 ) {
				$transients[] = substr( $option_name, strlen( '_transient_' ) );
			}
		}

		$deleted = 0;
		foreach ( array_unique( $transients ) as $transient ) {
			if ( $transient !== '' && delete_transient( $transient ) ) {
				++$deleted;
			}
		}

		self::logDebug( 'Transients cleared by mask "' . $prefix . '": ' . $deleted );

		return $deleted;
	}

	public static function clearFileCache(): bool {
		static $cleared = false;
		if ( $cleared ) {
			return true;
		}
		$cleared = true;
		try {
			clearstatcache( true );

			if ( function_exists( 'opcache_invalidate' ) && class_exists( 'BotBlockerMultisite' ) ) {
				$dataDir = BotBlockerMultisite::getDataDir();
				if ( $dataDir && is_dir( $dataDir ) ) {
					$files = glob( $dataDir . '*.php' );
					if ( is_array( $files ) ) {
						foreach ( $files as $file ) {
							@opcache_invalidate( $file, true );
						}
					}
				}
			}

			return true;
		} catch ( \Exception $e ) {
			self::logDebug( 'Error clearing file cache: ' . $e->getMessage() );
			return false;
		}
	}

	public static function checkAndFixRedis(): bool {
		try {
			$BBCS = BotBlocker::getInstance();

			if ( isset( $BBCS->settings->redis_enable ) && $BBCS->settings->redis_enable === 1 ) {

				require_once BOTBLOCKER_DIR . 'includes/cache/class-redis-storage.php';

				$redis = BBCS_RedisStorage::getInstance(
					$BBCS->settings->redis_host ?? '127.0.0.1',
					$BBCS->settings->redis_port ?? 6379,
					$BBCS->settings->redis_password ?? '',
					$BBCS->settings->redis_prefix ?? BOTBLOCKER_PREFIX,
					$BBCS->settings->redis_database ?? 0
				);

				if ( $redis && ! $redis->isAvailable() ) {
					self::logDebug( 'Redis connection is down, attempting to recover...' );

					$errorDetails = $redis->getConnectionStatus();

					self::logDebug( 'Redis connection status: ' . wp_json_encode( $errorDetails ) );

					$redis->forceReconnect();

					if ( $redis->isAvailable() ) {
						delete_transient( 'bbcs_redis_unavailable' );
						self::logDebug( 'Redis connection successfully recovered' );
						return true;
					} else {
						self::logDebug( 'Redis connection recovery failed: ' . $redis->getLastError() );
						return false;
					}
				}

				$available = $redis && $redis->isAvailable();
				if ( $available ) {
					delete_transient( 'bbcs_redis_unavailable' );
				}
				return $available;
			}

			return false;
		} catch ( \Exception $e ) {
			self::logDebug( 'Exception in Redis connection check: ' . $e->getMessage() );
			return false;
		}
	}
}
