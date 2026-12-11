<?php
declare(strict_types=1);
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../data/class-botblocker-summary.php';
require_once __DIR__ . '/class-botblocker-seed-data.php';
require_once __DIR__ . '/../cache/class-botblocker-llm-sync.php';

class BotBlockerMigration {

	const STATUS_DONE   = 'done';
	const STATUS_BUSY   = 'busy';
	const STATUS_FAILED = 'failed';
	const LOCK_NAME     = 'bbcs_migration_lock';
	const LOCK_TTL      = 600;

	public static function getRegistry(): array {
		return apply_filters(
			'bbcs_migrations_registry',
			array(
				'2.2.0' => array(
					'file'     => 'migration-2-2-0.php',
					'callback' => 'bbcs_migration_2_2_0',
				),
				'2.3.0' => array(
					'file'     => 'migration-2-3-0.php',
					'callback' => 'bbcs_migration_2_3_0',
				),
				'2.4.0' => array(
					'file'     => 'migration-2-4-0.php',
					'callback' => 'bbcs_migration_2_4_0',
				),
				'2.5.0' => array(
					'file'     => 'migration-2-5-0.php',
					'callback' => 'bbcs_migration_2_5_0',
				),
				'2.6.0' => array(
					'file'     => 'migration-2-6-0.php',
					'callback' => 'bbcs_migration_2_6_0',
				),
				'2.7.0' => array(
					'file'     => 'migration-2-7-0.php',
					'callback' => 'bbcs_migration_2_7_0',
				),
			'2.8.0' => array(
				'file'     => 'migration-2-8-0.php',
				'callback' => 'bbcs_migration_2_8_0',
			),
			'2.9.0' => array(
				'file'     => 'migration-2-9-0.php',
				'callback' => 'bbcs_migration_2_9_0',
			),
			'2.10.0' => array(
				'file'     => 'migration-2-10-0.php',
				'callback' => 'bbcs_migration_2_10_0',
			),
			'2.11.0' => array(
				'file'     => 'migration-2-11-0.php',
				'callback' => 'bbcs_migration_2_11_0',
			),
			'2.12.0' => array(
				'file'     => 'migration-2-12-0.php',
				'callback' => 'bbcs_migration_2_12_0',
			),
			'2.13.0' => array(
				'file'     => 'migration-2-13-0.php',
				'callback' => 'bbcs_migration_2_13_0',
			),
				'2.14.0' => array(
					'file'     => 'migration-2-14-0.php',
					'callback' => 'bbcs_migration_2_14_0',
				),
				'2.15.0' => array(
					'file'     => 'migration-2-15-0.php',
					'callback' => 'bbcs_migration_2_15_0',
				),
			)
		);
	}

	public static function loadMigration( array $entry ): bool {
		$dir  = __DIR__ . '/migrations/';
		$file = isset( $entry['file'] ) && is_string( $entry['file'] ) ? $entry['file'] : '';
		if ( $file === '' || basename( $file ) !== $file ) {
			return false;
		}
		$path = $dir . $file;
		if ( ! file_exists( $path ) ) {
			return false;
		}
		require_once $path;
		return is_callable( $entry['callback'] );
	}

	public static function upgradeDb(): string {
		wp_cache_delete( 'bbcs_db_version', 'options' );
		$installed = get_option( 'bbcs_db_version', '0' );
		$target    = BOTBLOCKER_DB_VERSION;

		if ( version_compare( $installed, $target, '>=' ) ) {
			self::maybeRepairEdgeRoles( $installed );
			self::maybeRepairBanSafety();
			return self::STATUS_DONE;
		}

		// Exponential backoff: if last migration failed, wait before retrying.
		$backoff_until = get_transient( 'bbcs_migration_backoff' );
		if ( $backoff_until && time() < (int) $backoff_until ) {
			return self::STATUS_BUSY;
		}

		$token = BotBlockerLock::acquire( self::LOCK_NAME, self::LOCK_TTL );
		if ( null === $token ) {
			return self::STATUS_BUSY;
		}

		try {
			if ( version_compare( $installed, '2.2.0', '>=' ) && ! BotBlockerSummary::isTableReady() ) {
				$registry = self::getRegistry();
				if ( isset( $registry['2.2.0'] ) && self::loadMigration( $registry['2.2.0'] ) ) {
					self::runMigration( $registry['2.2.0']['callback'] );
				}
			}

			$migrations  = self::getRegistry();
			$is_existing = ( $installed !== '0' || BotBlockerInstall::tablesExist() );
			$failed      = false;

			if ( $is_existing ) {
				$applied = $installed;
				foreach ( $migrations as $version => $entry ) {
					if ( version_compare( $installed, $version, '<' ) ) {
						if ( ! self::loadMigration( $entry ) ) {
							$failed = true;
							if ( defined( 'BBCS_DEBUG' ) && BBCS_DEBUG ) {
								// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
								error_log( '[BBCS DEBUG] [Migration] migration ' . $version . ' file not loadable' );
							}
							break;
						}
						$result = self::runMigration( $entry['callback'] );
						if ( ! $result ) {
							$failed = true;
							if ( defined( 'BBCS_DEBUG' ) && BBCS_DEBUG ) {
								// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
								error_log( '[BBCS DEBUG] [Migration] migration ' . $version . ' failed' );
							}
							break;
						}
						$applied = $version;
						if ( ! BotBlockerLock::refresh( self::LOCK_NAME, $token, self::LOCK_TTL ) ) {
							return self::STATUS_BUSY;
						}
					}
				}
				update_option( 'bbcs_db_version', $applied, true );

				if ( $failed ) {
					$failures = (int) get_transient( 'bbcs_migration_failures' );
					$failures++;
					$delay = min( 3600, (int) pow( 2, $failures ) * 30 );
					set_transient( 'bbcs_migration_backoff', time() + $delay, $delay + 60 );
					set_transient( 'bbcs_migration_failures', $failures, DAY_IN_SECONDS );
				} else {
					delete_transient( 'bbcs_migration_backoff' );
					delete_transient( 'bbcs_migration_failures' );
				}
			} else {
				update_option( 'bbcs_db_version', $target, true );
			}
		} finally {
			BotBlockerLock::release( self::LOCK_NAME, $token );
		}

		if ( $failed ) {
			return self::STATUS_FAILED;
		}

		return self::STATUS_DONE;
	}

	public static function maybeUpgradeDb(): bool {
		return self::upgradeDb() === self::STATUS_DONE;
	}

	/**
	 * Repair installs that already stored 2.14.0 before the role column existed.
	 */
	private static function maybeRepairEdgeRoles( string $installed ): void {
		if ( get_option( 'bbcs_edge_roles_rev' ) === '1' ) {
			return;
		}
		$registry = self::getRegistry();
		if ( ! isset( $registry['2.14.0'] ) || ! self::loadMigration( $registry['2.14.0'] ) ) {
			return;
		}
		if ( function_exists( 'bbcs_migration_2_14_0_edge_roles' ) ) {
			bbcs_migration_2_14_0_edge_roles();
		}
	}

	/**
	 * Repair installs that already stored 2.14.0 before the shared flag and the
	 * auto-trust file repair existed.
	 */
	private static function maybeRepairBanSafety(): void {
		if ( get_option( 'bbcs_ban_safety_rev' ) === '1' ) {
			return;
		}
		$registry = self::getRegistry();
		if ( ! isset( $registry['2.14.0'] ) || ! self::loadMigration( $registry['2.14.0'] ) ) {
			return;
		}
		if ( function_exists( 'bbcs_migration_2_14_0_ban_safety' ) ) {
			bbcs_migration_2_14_0_ban_safety();
		}
	}

	public static function runMigration( $callback ): bool {
		try {
			$result = call_user_func( $callback );
			return (bool) $result;
		} catch ( \Throwable $e ) {
			if ( defined( 'BBCS_DEBUG' ) && BBCS_DEBUG ) {
				// REVIEWER NOTE: Conditional debug logging; gated behind BBCS_DEBUG and disabled in production.
				// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
				error_log( '[BBCS DEBUG] [Migration] migration failed: ' . $e->getMessage() );
			}
			return false;
		}
	}
}

