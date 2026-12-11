<?php
declare(strict_types=1);
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sliding window rate limiter at individual IP and subnet levels.
 *
 * Bucket: { b: { minute_timestamp: count }, t: total_hits_in_window }
 * Window: [now/60 - window_minutes + 1 ... now/60]
 * Individual RPM: rpm = total_hits_in_window / window_minutes
 *
 * Subnet pressure:
 *   subnet_threshold   = block_rpm * subnet_multiplier
 *   pressure           = min(1.0, (subnet_rpm / subnet_threshold)^2)
 *   floor_rpm          = block_rpm * floor_percent
 *   effective_block    = max(floor_rpm,       block_rpm   * (1 - pressure))
 *   effective_captcha  = max(floor_rpm * 0.5, captcha_rpm * (1 - pressure))
 */
trait BotBlockerCoreRateTrait {

	public function apply_core_rate_limit(): bool {
		if ( empty( $this->settings->bbcs_rate_check_enabled ) ) {
			return false;
		}

		$ip = (string) ( $this->ip ?? '' );
		if ( $ip === '' ) {
			return false;
		}

		if ( $this->verification_state === self::VERIFY_VALID ) {
			$passed = true;
		} else {
			$passed = false;
		}

		$window_minutes = (int) ( $this->settings->bbcs_rate_window_minutes ?? 5 );
		if ( $window_minutes < 1 ) {
			$window_minutes = 5;
		}

		$captcha_rpm = (int) ( $this->settings->bbcs_rate_captcha_rpm ?? 60 );
		$block_rpm   = (int) ( $this->settings->bbcs_rate_block_rpm ?? 120 );

		if ( $passed ) {
			$passed_rpm     = (int) ( $this->settings->bbcs_rate_passed_rpm ?? 300 );
			$passed_captcha = (int) ( $this->settings->bbcs_rate_passed_captcha_rpm ?? 150 );
			$block_rpm      = max( $block_rpm, $passed_rpm );
			$captcha_rpm    = max( $captcha_rpm, $passed_captcha );
		}

		$individual_rpm = $this->recordHitAndGetRpm( $ip, $window_minutes );

		$this->core_individual_rpm = $individual_rpm;

		if ( ! empty( $this->settings->bbcs_rate_subnet_enabled ) ) {
			$mask_parts    = BotBlockerIp::parseRateSubnetMask( (string) ( $this->settings->bbcs_rate_subnet_mask ?? '24-64' ) );
			$mask_v4       = $mask_parts[0];
			$mask_v6       = $mask_parts[1];
			$ip_version    = (int) ( $this->ip_version ?? 4 );
			$subnet_cidr   = BotBlockerIp::computePtrSubnet( $ip, $ip_version, $mask_v4, $mask_v6 );

			$subnet_rpm       = $this->recordSubnetHitAndGetRpm( $subnet_cidr, $window_minutes );
			$multiplier       = (float) ( $this->settings->bbcs_rate_subnet_multiplier ?? 3.0 );
			$subnet_threshold = (float) $block_rpm * $multiplier;
			$floor_percent    = (float) ( $this->settings->bbcs_rate_floor_percent ?? 0.2 );
			$floor_rpm        = (float) $block_rpm * $floor_percent;

			if ( $subnet_threshold > 0 ) {
				$pressure              = min( 1.0, ( $subnet_rpm / $subnet_threshold ) ** 2 );
				$this->rate_subnet_pressure = $pressure;
				$effective_block_rpm   = max( $floor_rpm, (float) $block_rpm * ( 1.0 - $pressure ) );
				$effective_captcha_rpm = max( $floor_rpm * 0.5, (float) $captcha_rpm * ( 1.0 - $pressure ) );
			} else {
				$this->rate_subnet_pressure = 0.0;
				$effective_block_rpm   = (float) $block_rpm;
				$effective_captcha_rpm = (float) $captcha_rpm;
			}
		} else {
			$this->rate_subnet_pressure = 0.0;
			$effective_block_rpm   = (float) $block_rpm;
			$effective_captcha_rpm = (float) $captcha_rpm;
		}

		if ( defined( 'BBCS_DEBUG' ) && BBCS_DEBUG ) {
			// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- guarded by BBCS_DEBUG
			error_log( '[BBCS DEBUG] [CoreRate] evaluate IP=' . $ip . ' rpm=' . $this->rateFmt( (float) $individual_rpm ) . ' eff_captcha=' . $this->rateFmt( $effective_captcha_rpm ) . ' eff_block=' . $this->rateFmt( $effective_block_rpm ) . ' base_captcha=' . $captcha_rpm . ' base_block=' . $block_rpm . ' pressure=' . $this->rateFmt( (float) $this->rate_subnet_pressure, 6 ) );
		}

		if ( $individual_rpm >= $effective_block_rpm ) {
			if ( defined( 'BBCS_DEBUG' ) && BBCS_DEBUG ) {
				// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- guarded by BBCS_DEBUG
				error_log( '[BBCS DEBUG] [CoreRate] BLOCK action IP=' . $ip . ' rpm=' . $this->rateFmt( (float) $individual_rpm ) . ' >= eff_block=' . $this->rateFmt( $effective_block_rpm ) );
			}
			$this->insertRateLimitBlock();
			$this->redirect_to_block( 429, 'Rate limit block' );
			return true;
		}

		if ( $individual_rpm >= $effective_captcha_rpm ) {
			if ( defined( 'BBCS_DEBUG' ) && BBCS_DEBUG ) {
				// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- guarded by BBCS_DEBUG
				error_log( '[BBCS DEBUG] [CoreRate] CAPTCHA action IP=' . $ip . ' rpm=' . $this->rateFmt( (float) $individual_rpm ) . ' >= eff_captcha=' . $this->rateFmt( $effective_captcha_rpm ) );
			}
			$this->redirect_to_dark( 'Rate limit Captcha' );
			return true;
		}

		return false;
	}

	private function rateFmt( float $value, int $precision = 4 ): string {
		return (string) round( $value, $precision );
	}

	private function insertRateLimitBlock(): void {
		global $wpdb;
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$ip       = (string) $this->ip;
		$duration = (int) ( $this->settings->bbcs_rate_block_duration ?? 300 );
		if ( $duration < 1 ) {
			$duration = 300;
		}
		$proxy_map = is_array( $this->bbcs_proxy ) ? $this->bbcs_proxy : array();
		if ( class_exists( 'BotBlockerEdgeStats' ) ) {
			foreach ( BotBlockerEdgeStats::autoTrustMap() as $mask => $entry ) {
				if ( ! isset( $proxy_map[ $mask ] ) ) {
					$proxy_map[ $mask ] = $entry;
				}
			}
		}

		$policy = BotBlockerBanPolicy::check(
			$ip,
			array(
				'peer'              => (string) $this->peer_ip,
				'isProxy'           => (string) $this->isProxy,
				'block_proxy_users' => isset( $this->settings->block_proxy_users ) ? (int) $this->settings->block_proxy_users === 1 : false,
				'edge_state'        => (string) $this->edge_state,
				'role'              => (string) $this->edge_role,
				'edge_shared'       => ! empty( $this->edge_shared ),
				'proxy_map'         => $proxy_map,
				'bot_networks'      => is_array( $this->bbcs_bot_networks ) ? $this->bbcs_bot_networks : array(),
				'ptr'               => (string) ( $this->ptr ?? '' ),
				'asname'            => (string) ( $this->asname ?? '' ),
				'hosting'           => $this->hosting ?? '',
				'time'              => (int) $this->time,
				'ttl'               => isset( $this->settings->ptrcache_time ) ? (int) $this->settings->ptrcache_time : DAY_IN_SECONDS,
				'writer'            => 'rate_limit',
			)
		);

		if ( ! $policy['allowed'] ) {
			$this->rate_limit_block_emitted = true;
			do_action( 'bbcs_rate_limit_blocked', $ip );
			return;
		}
		$ip = (string) $policy['target'];
		if ( (int) $policy['clamp'] > 0 && (int) $policy['clamp'] < $duration ) {
			$duration = (int) $policy['clamp'];
		}
		$expires    = time() + $duration;
		$ip_version = BotBlockerIp::getVersion( $ip );
		$table      = 6 === $ip_version ? $wpdb->bbcs_ipv6rules : $wpdb->bbcs_ipv4rules;

		$exists = $wpdb->get_var( $wpdb->prepare(
			"SELECT id FROM `{$table}` WHERE `search` = %s AND `rule` = 'block' AND `comment` = 'Rate Limit Block' LIMIT 1",
			$ip
		) );

		if ( $exists ) {
			$wpdb->update( $table, array( 'expires' => $expires ), array( 'id' => $exists ) );
		} else {
			$encoded_ip = 4 === $ip_version
				? BotBlockerIp::toNumeric( $ip )
				: BotBlockerIp::toBinary( $ip );

			$wpdb->insert( $table, array(
				'priority' => '1',
				'search'   => $ip,
				'ip1'      => $encoded_ip,
				'ip2'      => $encoded_ip,
				'rule'     => 'block',
				'comment'  => 'Rate Limit Block',
				'expires'  => $expires,
			) );
		}

		$this->rate_limit_block_emitted = true;
		do_action( 'bbcs_rate_limit_blocked', $ip );
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	public function recordHitAndGetRpm( string $ip, int $window_minutes ): float {
		if ( $window_minutes < 1 ) {
			$window_minutes = 1;
		}
		return $this->recordAndGetRpm( 'bbcs_fr_', $ip, $window_minutes );
	}

	public function recordSubnetHitAndGetRpm( string $subnet_cidr, int $window_minutes ): float {
		if ( $window_minutes < 1 ) {
			$window_minutes = 1;
		}
		return $this->recordAndGetRpm( 'bbcs_fr_subnet_', $subnet_cidr, $window_minutes );
	}

	private function recordAndGetRpm( string $prefix, string $value, int $window_minutes ): float {
		$key    = $prefix . md5( $value );
		$handle = $this->acquireRateLock( $key );

		if ( $handle !== false ) {
			try {
				return $this->recordBucketHit( $key, $window_minutes, $handle );
			} finally {
				flock( $handle, LOCK_UN );
				// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- release native lock handle
				fclose( $handle );
			}
		}

		return $this->recordBucketHit( $key, $window_minutes );
	}

	private function acquireRateLock( string $key ) {
		for ( $attempt = 0; $attempt < 5; $attempt++ ) {
			$handle = BotBlockerCache::fileLock( $key );
			if ( $handle !== false && flock( $handle, LOCK_EX ) ) {
				return $handle;
			}
			if ( $handle !== false ) {
				// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- release unusable handle before retry
				fclose( $handle );
			}
			usleep( 30000 );
		}
		return false;
	}

	private function recordBucketHit( string $key, int $window_minutes, $held_lock = null ): float {
		$bucket = $this->getAndCleanBucket( $key, $window_minutes );

		$current_minute = (int) ( time() / 60 );
		if ( ! isset( $bucket['b'][ $current_minute ] ) ) {
			$bucket['b'][ $current_minute ] = 0;
		}
		$bucket['b'][ $current_minute ]++;
		$bucket['t'] = (int) ( $bucket['t'] ?? 0 ) + 1;

		BotBlockerCache::fileSet( $key, $bucket, max( BOTBLOCKER_RATE_BUCKET_MIN_TTL, $window_minutes * 60 ), $held_lock );

		return (float) $bucket['t'] / $window_minutes;
	}

	private function getAndCleanBucket( string $key, int $window_minutes ): array {
		$bucket = BotBlockerCache::fileGet( $key );
		if ( ! is_array( $bucket ) || ! isset( $bucket['b'] ) ) {
			return array(
				'b'  => array(),
				't'  => 0,
				'lp' => 0,
			);
		}

		$current_minute = (int) ( time() / 60 );

		if ( isset( $bucket['lp'] ) && (int) $bucket['lp'] === $current_minute ) {
			return $bucket;
		}

		$cutoff = $current_minute - $window_minutes + 1;
		foreach ( $bucket['b'] as $minute => $count ) {
			if ( (int) $minute < $cutoff ) {
				$bucket['t'] = max( 0, (int) ( $bucket['t'] ?? 0 ) - (int) $count );
				unset( $bucket['b'][ $minute ] );
			}
		}

		$bucket['lp'] = $current_minute;

		return $bucket;
	}
}
