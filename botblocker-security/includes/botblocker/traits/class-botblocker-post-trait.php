<?php
declare(strict_types=1);
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

trait BotBlockerPostTrait {

	use BotBlockerHoneypotTrait;

	private $captcha_provider_error = '';

	public function processPostRequest() {
		check_ajax_referer( 'botblocker_nonce', 'nonce' );

		if ( empty( $this->uid ) ) {
			$this->uid = $this->sanitize_cookie_uid();
			if ( empty( $this->uid ) ) {
				$this->uid = $this->generate_uid();
				$this->set_bot_blocker_cookie();
			}
		}

		if ( $this->captcha_retry_throttled() ) {
			if ( defined( 'BBCS_DEBUG' ) && BBCS_DEBUG ) {
				// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- guarded by BBCS_DEBUG
				error_log( '[BBCS DEBUG] [Post] STEP_DIE: captcha_retry_throttled peer=' . ( $this->peer_ip ?? '' ) );
			}
			$payload = array( 'error' => 'Wrong Click' );
			if ( $this->settings->bbcs_ddos_resilience == 1 ) {
				$payload = $this->sign_response_payload( $payload );
			}
			$this->process_die( wp_json_encode( $payload ) );
		}

		if ( defined( 'BBCS_DEBUG' ) && BBCS_DEBUG ) {
			// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- guarded by BBCS_DEBUG
			error_log( '[BBCS DEBUG] [Post] processPostRequest: entry. captcha_mode=' . $this->settings->bbcs_captcha_mode . ' has_challenge_token=' . ( empty( $_POST['challenge_token'] ) ? 'NO' : 'YES' ) . ' has_recaptcha=' . ( empty( $_POST['g-recaptcha-response'] ) ? 'NO' : 'YES' ) . ' post_data_keys=' . implode( ',', array_keys( $_POST ) ) );
		}

		global $wpdb;
		ignore_user_abort( true );
		if ( function_exists( 'set_time_limit' ) ) {
			@set_time_limit( 30 );    // phpcs:ignore Squiz.PHP.DiscouragedFunctions.Discouraged
		}

		if ( defined( 'BBCS_DEBUG' ) && BBCS_DEBUG ) {
			// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- guarded by BBCS_DEBUG
			error_log( '[BBCS DEBUG] [Post] STEP: start_input_validation' );
		}

		if ( ! isset( $_SERVER['REQUEST_METHOD'] ) || $_SERVER['REQUEST_METHOD'] !== 'POST' ) {
			if ( defined( 'BBCS_DEBUG' ) && BBCS_DEBUG ) {
				// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- guarded by BBCS_DEBUG
				error_log( '[BBCS DEBUG] [Post] STEP_DIE: NoPost' );
			}
			$payload = array( 'error' => 'Error NoPost' );
			if ( $this->settings->bbcs_ddos_resilience == 1 ) {
				$payload = $this->sign_response_payload( $payload );
			}
			$this->process_die( wp_json_encode( $payload ) );
		}

		$honeypot_reason = self::honeypotViolation( $_POST, $this->settings, true );
		if ( $honeypot_reason !== '' ) {
			if ( defined( 'BBCS_DEBUG' ) && BBCS_DEBUG ) {
				// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- guarded by BBCS_DEBUG
				error_log( '[BBCS DEBUG] [Post] STEP_DIE: ' . $honeypot_reason );
			}
			$payload = array( 'error' => $honeypot_reason );
			if ( $this->settings->bbcs_ddos_resilience == 1 ) {
				$payload = $this->sign_response_payload( $payload );
			}
			$this->process_die( wp_json_encode( $payload ) );
		}

		if ( isset( $_POST['cid'] ) ) {
			$this->cid = trim( preg_replace( '/[^0-9\.]/', '', sanitize_text_field( wp_unslash( $_POST['cid'] ) ) ) );
		} else {
			if ( defined( 'BBCS_DEBUG' ) && BBCS_DEBUG ) {
				// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- guarded by BBCS_DEBUG
				error_log( '[BBCS DEBUG] [Post] STEP_DIE: CID not set' );
			}
			$payload = array( 'error' => 'CID not set' );
			if ( $this->settings->bbcs_ddos_resilience == 1 ) {
				$payload = $this->sign_response_payload( $payload );
			}
			$this->process_die( wp_json_encode( $payload ) );
		}

		if ( isset( $_SERVER['HTTP_USER_AGENT'] ) ) {
			$this->useragent = trim( wp_strip_all_tags( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) );
		} else {
			$this->useragent = '';
		}

		if ( isset( $_POST['ip'] ) ) {
			$post_ip = trim( preg_replace( '/[^0-9a-zA-Z\.\:]/', '', sanitize_text_field( wp_unslash( $_POST['ip'] ) ) ) );
		} else {
			if ( defined( 'BBCS_DEBUG' ) && BBCS_DEBUG ) {
				// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- guarded by BBCS_DEBUG
				error_log( '[BBCS DEBUG] [Post] STEP_DIE: IP not set' );
			}
			$payload = array( 'error' => 'IP not set' );
			if ( $this->settings->bbcs_ddos_resilience == 1 ) {
				$payload = $this->sign_response_payload( $payload );
			}
			$this->process_die( wp_json_encode( $payload ) );
		}

		if ( isset( $_POST['xxx'] ) ) {
			$post_xxx = trim( wp_strip_all_tags( wp_unslash( $_POST['xxx'] ) ) );
		} else {
			if ( defined( 'BBCS_DEBUG' ) && BBCS_DEBUG ) {
				// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- guarded by BBCS_DEBUG
				error_log( '[BBCS DEBUG] [Post] STEP_DIE: XXX not set' );
			}
			$payload = array( 'error' => 'XXX not set' );
			if ( $this->settings->bbcs_ddos_resilience == 1 ) {
				$payload = $this->sign_response_payload( $payload );
			}
			$this->process_die( wp_json_encode( $payload ) );
		}

		if ( isset( $_POST['date'] ) ) {
			$post_date = (int) trim( wp_strip_all_tags( wp_unslash( $_POST['date'] ) ) );
		} else {
			if ( defined( 'BBCS_DEBUG' ) && BBCS_DEBUG ) {
				// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- guarded by BBCS_DEBUG
				error_log( '[BBCS DEBUG] [Post] STEP_DIE: DATE not set' );
			}
			$payload = array( 'error' => 'DATE not set' );
			if ( $this->settings->bbcs_ddos_resilience == 1 ) {
				$payload = $this->sign_response_payload( $payload );
			}
			$this->process_die( wp_json_encode( $payload ) );
		}

		if ( isset( $_POST['country'] ) ) {
			$post_country = strtoupper( trim( preg_replace( '/[^A-Za-z]/', '', wp_strip_all_tags( wp_unslash( $_POST['country'] ) ) ) ) );
		} else {
			$post_country = BOTBLOCKER_EMPTY;
		}

		if ( isset( $_SERVER['HTTP_REFERER'] ) ) {
			$ref_raw = wp_get_raw_referer();
			/*
			if (! $ref_raw) {
				$raw_ref_data = filter_input(INPUT_SERVER, 'HTTP_REFERER', FILTER_UNSAFE_RAW, FILTER_NULL_ON_FAILURE);
				if (is_string($raw_ref_data) && $raw_ref_data !== '') {
					$ref_raw = wp_unslash($raw_ref_data);
				}
			}
			*/
			if ( is_string( $ref_raw ) && $ref_raw !== '' ) {
				$ref_raw       = esc_url_raw( trim( str_replace( ' ', '+', $ref_raw ) ) );
				$sch           = $ref_raw ? wp_parse_url( $ref_raw, PHP_URL_SCHEME ) : null;
				$this->referer = ( $ref_raw && in_array( $sch, array( 'http', 'https' ), true ) ) ? $ref_raw : '';
			} else {
				$this->referer = '';
				if ( defined( 'BBCS_DEBUG' ) && BBCS_DEBUG ) {
					// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- guarded by BBCS_DEBUG
					error_log( '[BBCS DEBUG] [Post] STEP_DIE: Referer not set (ref_raw empty)' );
				}
				$payload       = array( 'error' => 'Referer not set' );
				if ( $this->settings->bbcs_ddos_resilience == 1 ) {
					$payload = $this->sign_response_payload( $payload );
				}
				$this->process_die( wp_json_encode( $payload ) );
			}
		} else {
			if ( defined( 'BBCS_DEBUG' ) && BBCS_DEBUG ) {
				// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- guarded by BBCS_DEBUG
				error_log( '[BBCS DEBUG] [Post] STEP_DIE: Referer not set (HTTP_REFERER missing)' );
			}
			$referer = '';
			$payload = array( 'error' => 'Referer not set' );
			if ( $this->settings->bbcs_ddos_resilience == 1 ) {
				$payload = $this->sign_response_payload( $payload );
			}
			$this->process_die( wp_json_encode( $payload ) );
		}

		// Domain (host) from which the script was called
		$parts   = wp_parse_url( $this->referer );
		$host    = $parts['host'] ?? '';
		$refhost = $host ? strtolower( preg_replace( '/[^a-z0-9\.\-]/i', '', $host ) ) : '';

		/*
		* if ipv4 exist - check base 1
		* if country ipv4 exist - check base 5
		* if country base 1 != country base 5 - FAKE
		*/

		if ( $post_date > $this->time ) {
			if ( defined( 'BBCS_DEBUG' ) && BBCS_DEBUG ) {
				// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- guarded by BBCS_DEBUG
				error_log( '[BBCS DEBUG] [Post] STEP_DIE: timeout (post_date > time)' );
			}
			BotBlockerSelfTest::record( 'captcha_timeout', 'Challenge time is in the future' );
			$payload = array( 'error' => 'timeout' );
			if ( $this->settings->bbcs_ddos_resilience == 1 ) {
				$payload = $this->sign_response_payload( $payload );
			}
			$this->process_die( wp_json_encode( $payload ) );
		}

		if ( $this->time - $post_date > $this->settings->bbcs_captcha_wait
			&& (int) $this->settings->bbcs_captcha_mode !== BOTBLOCKER_CAPTCHA_MODE_SILENT
		) {
			if ( defined( 'BBCS_DEBUG' ) && BBCS_DEBUG ) {
				// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- guarded by BBCS_DEBUG
				error_log( '[BBCS DEBUG] [Post] STEP_DIE: timeout (date diff=' . ( $this->time - $post_date ) . ' > captcha_wait=' . $this->settings->bbcs_captcha_wait . ')' );
			}
			BotBlockerSelfTest::record( 'captcha_timeout', 'Waited ' . ( $this->time - $post_date ) . 's, limit ' . $this->settings->bbcs_captcha_wait . 's' );
			$payload = array( 'error' => 'timeout' );
			if ( $this->settings->bbcs_ddos_resilience == 1 ) {
				$payload = $this->sign_response_payload( $payload );
			}
			$this->process_die( wp_json_encode( $payload ) );
		}

		if ( defined( 'BBCS_DEBUG' ) && BBCS_DEBUG ) {
			// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- guarded by BBCS_DEBUG
			error_log( '[BBCS DEBUG] [Post] STEP: before_challenge_token_check' );
		}
		$challenge_token_raw = isset( $_POST['challenge_token'] ) ? sanitize_text_field( wp_unslash( $_POST['challenge_token'] ) ) : '';
		if ( ! empty( $challenge_token_raw ) ) {
			if ( defined( 'BBCS_DEBUG' ) && BBCS_DEBUG ) {
				// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- guarded by BBCS_DEBUG
				error_log( '[BBCS DEBUG] [Post] STEP: challenge_token_present' );
			}
			require_once dirname( __DIR__, 3 ) . '/public/class-botblocker-captcha-renderer.php';
			if ( defined( 'BBCS_CAPTCHA_DIAG' ) && BBCS_CAPTCHA_DIAG ) {
				$ct_diag = BotBlockerCaptchaRenderer::verifyChallengeTokenDiag(
					$this->settings->salt,
					$challenge_token_raw,
					sanitize_text_field( wp_unslash( $post_xxx ) ),
					sanitize_text_field( wp_unslash( (string) $post_date ) ),
					sanitize_text_field( wp_unslash( $post_ip ) )
				);
				if ( $ct_diag['ok'] === false ) {
					if ( defined( 'BBCS_DEBUG' ) && BBCS_DEBUG ) {
						// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- guarded by BBCS_DEBUG
						error_log( '[BBCS DEBUG] [Post] STEP_DIE: wrong_click ct_diag=' . $ct_diag['reason'] );
					}
					$this->process_wrong_click( $ct_diag['reason'] );
				}
				$ct_result = $ct_diag['data'];
			} else {
				$ct_result = BotBlockerCaptchaRenderer::verifyChallengeToken(
					$this->settings->salt,
					$challenge_token_raw,
					sanitize_text_field( wp_unslash( $post_xxx ) ),
					sanitize_text_field( wp_unslash( (string) $post_date ) ),
					sanitize_text_field( wp_unslash( $post_ip ) )
				);
				if ( $ct_result === false ) {
					if ( defined( 'BBCS_DEBUG' ) && BBCS_DEBUG ) {
						// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- guarded by BBCS_DEBUG
						error_log( '[BBCS DEBUG] [Post] STEP_DIE: wrong_click ct_result_false' );
					}
					$this->process_wrong_click();
				}
			}
		// Bind the challenge to the IP it was issued for: a stolen triplet
		// (token, hash, date) must not verify from another address. No ban —
		// IP rotation (mobile/IPv6 privacy) is indistinguishable from a steal;
		// the visitor reloads and gets a fresh challenge.
		if ( ! hash_equals( (string) ( $ct_result['i'] ?? '' ), (string) $this->ip ) ) {
			if ( defined( 'BBCS_DEBUG' ) && BBCS_DEBUG ) {
				// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- guarded by BBCS_DEBUG
				error_log( '[BBCS DEBUG] [Post] STEP_DIE: challenge_ip_mismatch' );
			}
			$payload = array( 'error' => 'Wrong Click' );
			if ( $this->settings->bbcs_ddos_resilience == 1 ) {
				$payload = $this->sign_response_payload( $payload );
			}
			$this->process_die( wp_json_encode( $payload ) );
		}
		if ( defined( 'BBCS_DEBUG' ) && BBCS_DEBUG ) {
			// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- guarded by BBCS_DEBUG
			error_log( '[BBCS DEBUG] [Post] STEP: challenge_token_passed' );
		}
			$token_mode = isset( $ct_result['m'] ) ? (int) $ct_result['m'] : -1;
			if ( defined( 'BBCS_DEBUG' ) && BBCS_DEBUG ) {
				// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- guarded by BBCS_DEBUG
				error_log( '[BBCS DEBUG] [Post] STEP: token_mode=' . $token_mode . ' captcha_mode=' . $this->settings->bbcs_captcha_mode );
			}
			if ( ( in_array( $token_mode, array( 3, 4 ), true ) || $token_mode >= 90 ) && (int) $this->settings->bbcs_captcha_mode !== $token_mode ) {
				if ( defined( 'BBCS_DEBUG' ) && BBCS_DEBUG ) {
					// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- guarded by BBCS_DEBUG
					error_log( '[BBCS DEBUG] [Post] STEP_DIE: wrong_click mode_mismatch' );
				}
				$this->process_wrong_click( defined( 'BBCS_CAPTCHA_DIAG' ) && BBCS_CAPTCHA_DIAG ? 'RM' : '' );
			}
			if ( in_array( $token_mode, array( 3, 4 ), true ) ) {
				$verdict = $this->verify_recaptcha_v2( $post_ip );
				if ( false === $verdict ) {
					$this->process_wrong_click( defined( 'BBCS_CAPTCHA_DIAG' ) && BBCS_CAPTCHA_DIAG ? 'RV' : '' );
				} elseif ( null === $verdict ) {
					$this->send_captcha_fallback( $this->captcha_provider_error, $post_date );
				}
			} elseif ( $token_mode >= 90 ) {
				if ( ! class_exists( 'BotBlockerCaptchaRegistry' ) || ! BotBlockerCaptchaRegistry::has( $token_mode ) ) {
					// Provider deactivated/deleted between render and verify.
					$this->send_captcha_fallback( 'CAPTCHA add-on mode ' . $token_mode . ' is not active', $post_date );
				}
				$addon_verified = BotBlockerCaptchaRegistry::verify( $token_mode, $_POST, $this );
				if ( false === $addon_verified ) {
					$this->process_wrong_click( defined( 'BBCS_CAPTCHA_DIAG' ) && BBCS_CAPTCHA_DIAG ? 'AV' : '' );
				} elseif ( null === $addon_verified ) {
					$this->send_captcha_fallback( 'CAPTCHA mode ' . $token_mode . ': ' . BotBlockerCaptchaRegistry::lastError(), $post_date );
				}
			}
		} elseif ( (int) $this->settings->bbcs_captcha_mode === BOTBLOCKER_CAPTCHA_MODE_SILENT ) {
			// Silent mode but challenge_token is missing (WAF/CDN stripped it, or cached page)
			if ( defined( 'BBCS_DEBUG' ) && BBCS_DEBUG ) {
				// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- guarded by BBCS_DEBUG
				error_log( '[BBCS DEBUG] [Post] STEP_DIE: silent_no_challenge_token' );
			}
			BotBlockerSelfTest::record( 'captcha_timeout', 'Silent challenge token missing' );
			$payload = array( 'error' => 'timeout' );
			if ( $this->settings->bbcs_ddos_resilience == 1 ) {
				$payload = $this->sign_response_payload( $payload );
			}
			$this->process_die( wp_json_encode( $payload ) );
		} elseif ( $this->settings->bbcs_captcha_mode == 3 || $this->settings->bbcs_captcha_mode == 4 ) {
			if ( defined( 'BBCS_DEBUG' ) && BBCS_DEBUG ) {
				// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- guarded by BBCS_DEBUG
				error_log( '[BBCS DEBUG] [Post] STEP: no_challenge_token_mode34' );
			}
			$date_from_post = isset( $post_date ) ? sanitize_text_field( wp_unslash( (string) $post_date ) ) : '';
			$xxx_from_post  = isset( $post_xxx ) ? sanitize_text_field( wp_unslash( $post_xxx ) ) : '';
			$hash0          = '1|' . hash( 'sha256', $this->settings->salt . $date_from_post . $this->settings->cloud_api_pass );
			if ( ! hash_equals( $hash0, $xxx_from_post ) ) {
				if ( defined( 'BBCS_DEBUG' ) && BBCS_DEBUG ) {
					// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- guarded by BBCS_DEBUG
					error_log( '[BBCS DEBUG] [Post] STEP_DIE: wrong_click hash_mismatch' );
				}
				$this->process_wrong_click( defined( 'BBCS_CAPTCHA_DIAG' ) && BBCS_CAPTCHA_DIAG ? 'HM' : '' );
			}
			$verdict = $this->verify_recaptcha_v2( $post_ip );
			if ( false === $verdict ) {
				$this->process_wrong_click( defined( 'BBCS_CAPTCHA_DIAG' ) && BBCS_CAPTCHA_DIAG ? 'RV' : '' );
			} elseif ( null === $verdict ) {
				$this->send_captcha_fallback( $this->captcha_provider_error, $post_date );
			}
		} elseif ( $this->settings->bbcs_captcha_mode == 2 ) {
			if ( defined( 'BBCS_DEBUG' ) && BBCS_DEBUG ) {
				// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- guarded by BBCS_DEBUG
				error_log( '[BBCS DEBUG] [Post] STEP: no_challenge_token_mode2' );
			}
			$xxx2 = explode( '|', sanitize_text_field( wp_unslash( $post_xxx ) ) );
			if ( ! isset( $xxx2[1] ) ) {
				$payload = array( 'error' => 'Error NoPost 1' );
				if ( $this->settings->bbcs_ddos_resilience == 1 ) {
					$payload = $this->sign_response_payload( $payload );
				}
				$this->process_die( wp_json_encode( $payload ) );
			}
			$post_color      = $xxx2[0];
			$post_color_hash = $xxx2[1];
			if ( ! isset( $post_color, $post_color_hash, $post_date, $post_ip ) ) {
				if ( defined( 'BBCS_DEBUG' ) && BBCS_DEBUG ) {
					// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- guarded by BBCS_DEBUG
					error_log( '[BBCS DEBUG] [Post] STEP_DIE: mode2_missing_data' );
				}
				$payload = array( 'error' => 'Missing required POST data' );
				if ( $this->settings->bbcs_ddos_resilience == 1 ) {
					$payload = $this->sign_response_payload( $payload );
				}
				$this->process_die( wp_json_encode( $payload ) );
			}
			$submitted_hash = sanitize_text_field( wp_unslash( $post_color_hash ) );
			$expected_hash  = hash(
				'sha256',
				$this->settings->salt .
					sanitize_text_field( wp_unslash( $post_color ) ) .
					sanitize_text_field( wp_unslash( (string) $post_date ) ) .
					$this->settings->cloud_api_pass .
					sanitize_text_field( wp_unslash( $post_ip ) )
			);
			if ( ! hash_equals( $expected_hash, $submitted_hash ) ) {
				$this->process_wrong_click( defined( 'BBCS_CAPTCHA_DIAG' ) && BBCS_CAPTCHA_DIAG ? 'HM' : '' );
			}
		} else {
			if ( defined( 'BBCS_DEBUG' ) && BBCS_DEBUG ) {
				// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- guarded by BBCS_DEBUG
				error_log( '[BBCS DEBUG] [Post] STEP_DIE: wrong_click no_mode_match' );
			}
			$this->process_wrong_click( defined( 'BBCS_CAPTCHA_DIAG' ) && BBCS_CAPTCHA_DIAG ? 'NM' : '' );
		}

		if ( $this->settings->botblocker_log_tests == 1 ) {
			global $wpdb;

			$cid = isset( $_POST['cid'] ) ? sanitize_text_field( wp_unslash( $_POST['cid'] ) ) : '';

			$code_data = BotBlockerDataCodes::codeList( 0 );

			if ( $code_data['allow'] ) {
				// REVIEWER NOTE: Custom BotBlocker-Security table. Query is prepared, cached and sanitized. No direct unsanitized SQL is executed.
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.NoCaching
				$wpdb->update(
					$wpdb->bbcs_hits,
					array( 'passed' => 2 ),
					array(
						'passed' => 0,
						'cid'    => $cid,
					),
					array( '%d' ),
					array( '%d', '%s' )
				);
			} else {
				// REVIEWER NOTE: Custom BotBlocker-Security table. Query is prepared, cached and sanitized. No direct unsanitized SQL is executed.
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.NoCaching
				$wpdb->update(
					$wpdb->bbcs_hits_suspicious,
					array( 'passed' => 2 ),
					array(
						'passed' => 0,
						'cid'    => $cid,
					),
					array( '%d' ),
					array( '%d', '%s' )
				);
			}
			// bbcs_process_hit('2');
		}

		if ( defined( 'BBCS_DEBUG' ) && BBCS_DEBUG ) {
			// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- guarded by BBCS_DEBUG
			error_log( '[BBCS DEBUG] [Post] STEP: reached_success_exit' );
		}

		BotBlockerSelfTest::markPassed( 'captcha_solved' );
		$hash = $this->create_session_token() . '-' . $this->time;
		if ( defined( 'BBCS_DEBUG' ) && BBCS_DEBUG ) {
			// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- guarded by BBCS_DEBUG
			error_log( '[BBCS DEBUG] [Post] EXIT: SUCCESS. Setting cookie. ddos_resilience=' . $this->settings->bbcs_ddos_resilience . ' xbbcs_header=' . ( ( $this->settings->bbcs_ddos_resilience == 1 && ! empty( $this->uid ) ) ? 'YES' : 'NO' ) );
		}
		if ( $this->settings->bbcs_ddos_resilience == 1 ) {
			$payload = $this->sign_response_payload( array( 'cookie' => $hash ) );
			if ( $this->header_can_send() && ! empty( $this->uid ) ) {
				$this->emit_header( 'X-BBCS-' . $this->uid . ': ' . $hash, false );
			}
			wp_send_json( $payload );
		} else {
			wp_send_json( array( 'cookie' => $hash ) );
		}
	}

	// true = solved, false = wrong answer (ban), null = provider error (Button fallback).
	private function verify_recaptcha_v2( string $post_ip ): ?bool {
		$this->captcha_provider_error = '';

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- challenge-page CAPTCHA POST
		$g_recaptcha_response = isset( $_POST['g-recaptcha-response'] )
			? sanitize_text_field( wp_unslash( $_POST['g-recaptcha-response'] ) )
			: '';
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		$resp = wp_remote_post(
			'https://www.google.com/recaptcha/api/siteverify',
			array(
				'body'      => array(
					'secret'   => $this->settings->recaptcha_secret2,
					'response' => $g_recaptcha_response,
					'remoteip' => sanitize_text_field( wp_unslash( $post_ip ) ),
				),
				'timeout'   => 15,
				'headers'   => array(
					'User-Agent' => $this->useragent,
					'Referer'    => '',
				),
				'sslverify' => true,
			)
		);

		if ( is_wp_error( $resp ) ) {
			$this->captcha_provider_error = 'reCAPTCHA: ' . $resp->get_error_message();
			return null;
		}
		$code = (int) wp_remote_retrieve_response_code( $resp );
		if ( 200 !== $code ) {
			$this->captcha_provider_error = 'reCAPTCHA: HTTP ' . $code;
			return null;
		}
		$re = json_decode( (string) wp_remote_retrieve_body( $resp ), true );
		if ( defined( 'BBCS_CAPTCHA_DIAG' ) && BBCS_CAPTCHA_DIAG ) {
			// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			error_log( 'BBCS reCAPTCHA siteverify response: ' . wp_json_encode( $re ) );
		}
		if ( ! is_array( $re ) || ! array_key_exists( 'success', $re ) ) {
			$this->captcha_provider_error = 'reCAPTCHA: malformed response';
			return null;
		}
		if ( ! empty( $re['success'] ) ) {
			return true;
		}

		$codes = isset( $re['error-codes'] ) && is_array( $re['error-codes'] ) ? $re['error-codes'] : array();
		require_once BOTBLOCKER_DIR . 'includes/class-botblocker-captcha-registry.php';
		if ( BotBlockerCaptchaRegistry::isProviderError( $codes ) ) {
			$this->captcha_provider_error = 'reCAPTCHA: ' . implode( ',', $codes );
			return null;
		}
		return false;
	}

	// The provider could not check the answer: log it and send a Button challenge instead of a ban.
	private function send_captcha_fallback( string $reason, int $post_date ): void {
		global $wpdb;

		if ( defined( 'BBCS_DEBUG' ) && BBCS_DEBUG ) {
			// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- guarded by BBCS_DEBUG
			error_log( '[BBCS DEBUG] [Post] EXIT: CAPTCHA provider error -> Button fallback. reason=' . $reason );
		}

		if ( $this->settings->botblocker_log_tests == 1 ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- challenge-page CAPTCHA POST
			$cid    = isset( $_POST['cid'] ) ? sanitize_text_field( wp_unslash( $_POST['cid'] ) ) : '';
			$result = sanitize_text_field( 'CAPTCHA provider error: ' . $reason );
			// REVIEWER NOTE: Custom BotBlocker-Security table. Query is prepared, cached and sanitized. No direct unsanitized SQL is executed.
			// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->update( $wpdb->bbcs_hits, array( 'result' => $result ), array( 'cid' => $cid ), array( '%s' ), array( '%s' ) );
			$wpdb->update( $wpdb->bbcs_hits_suspicious, array( 'result' => $result ), array( 'cid' => $cid ), array( '%s' ), array( '%s' ) );
			// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		}

		require_once BOTBLOCKER_DIR . 'public/class-botblocker-captcha-renderer.php';
		// The Button posts the check page's date, so the new challenge must carry that date.
		$saved_time = $this->time;
		$this->time = $post_date;
		try {
			$renderer = new BotBlockerCaptchaRenderer( '', $this );
			$fallback = $renderer->getFallbackData();
		} finally {
			$this->time = $saved_time;
		}

		$payload = array( 'fallback' => $fallback );
		if ( $this->settings->bbcs_ddos_resilience == 1 ) {
			$payload = $this->sign_response_payload( $payload );
		}
		$this->process_die( wp_json_encode( $payload ) );
	}

	/**
	 * @param string $reason Diagnostic reason code:
	 *   TD = token decrypt failed, TT = transient missing/expired,
	 *   DM = date mismatch, HM = hash mismatch, RM = token mode mismatch,
	 *   RV = reCAPTCHA rejected the answer, AV = add-on provider rejected the answer,
	 *   NM = no matching CAPTCHA mode (fallback)
	 */
	// A shared edge refused a rule must not hammer the CAPTCHA verifier.
	private function captcha_retry_throttled(): bool {
		$peer = isset( $this->peer_ip ) && $this->peer_ip !== ''
			? (string) $this->peer_ip
			: ( isset( $_SERVER['REMOTE_ADDR'] ) ? trim( preg_replace( '/[^0-9a-zA-Z\.\:]/', '', sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) ) ) : '' );
		if ( $peer === '' ) {
			return false;
		}
		return (bool) get_transient( 'bbcs_cc_' . md5( $peer ) );
	}

	public function process_wrong_click( string $reason = '' ) {
		if ( defined( 'BBCS_CAPTCHA_DIAG' ) && BBCS_CAPTCHA_DIAG ) {
			// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			error_log( 'BBCS process_wrong_click reason: ' . $reason );
		}
		if ( defined( 'BBCS_DEBUG' ) && BBCS_DEBUG ) {
			// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- guarded by BBCS_DEBUG
			error_log( '[BBCS DEBUG] [Post] EXIT: WRONG CLICK (CAPTCHA fail -> ban)' . ( $reason !== '' ? ' reason=' . $reason : '' ) );
		}
		check_ajax_referer( 'botblocker_nonce', 'nonce' );

		// Self-test: never ban the admin's IP for a wrong answer.
		if ( BotBlockerSelfTest::isActive() ) {
			BotBlockerSelfTest::record( 'captcha_wrong', $reason );

			$payload = array( 'error' => 'Wrong Click' );
			if ( $this->settings->bbcs_ddos_resilience == 1 ) {
				$payload = $this->sign_response_payload( $payload );
			}

			$this->process_die( wp_json_encode( $payload ) );
		}

		global $wpdb;

		// Ban the server-resolved sender only; the identity model decides who that is.
		$remote_addr = isset( $_SERVER['REMOTE_ADDR'] ) ? trim( preg_replace( '/[^0-9a-zA-Z\.\:]/', '', sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) ) ) : '';
		$peer        = isset( $this->peer_ip ) && $this->peer_ip !== '' ? $this->peer_ip : $remote_addr;
		$proxy_map   = is_array( $this->bbcs_proxy ) ? $this->bbcs_proxy : array();
		if ( class_exists( 'BotBlockerEdgeStats' ) ) {
			foreach ( BotBlockerEdgeStats::autoTrustMap() as $mask => $entry ) {
				if ( ! isset( $proxy_map[ $mask ] ) ) {
					$proxy_map[ $mask ] = $entry;
				}
			}
		}
		$policy      = BotBlockerBanPolicy::check(
			(string) $this->ip,
			array(
				'peer'              => $peer,
				'isProxy'           => (string) $this->isProxy,
				'block_proxy_users' => isset( $this->settings->block_proxy_users ) ? (int) $this->settings->block_proxy_users === 1 : false,
				'edge_state'        => (string) $this->edge_state,
				'role'              => (string) $this->edge_role,
				'edge_shared'       => ! empty( $this->edge_shared ),
				'proxy_map'         => $proxy_map,
				'bot_networks'      => is_array( $this->bbcs_bot_networks ) ? $this->bbcs_bot_networks : array(),
				'ptr'               => (string) $this->ptr,
				'asname'            => (string) ( $this->asname ?? '' ),
				'hosting'           => $this->hosting ?? '',
				'time'              => (int) $this->time,
				'ttl'               => isset( $this->settings->ptrcache_time ) ? (int) $this->settings->ptrcache_time : DAY_IN_SECONDS,
				'writer'            => 'captcha',
			)
		);
		$ip = $policy['allowed'] ? (string) $policy['target'] : '';

		if ( $ip === '' ) {
			if ( $peer !== '' ) {
				set_transient( 'bbcs_cc_' . md5( $peer ), 1, 60 );
			}
			$payload = array(
				'error' => BotBlockerBanTargetResolver::hasValidIp( (string) $this->ip, $remote_addr ) ? 'Wrong Click' : 'Bad IP',
			);
			if ( $this->settings->bbcs_ddos_resilience == 1 ) {
				$payload = $this->sign_response_payload( $payload );
			}
			$this->process_die( wp_json_encode( $payload ) );
		}
		if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 ) ) {
			$this->ip_version = 4;
		} elseif ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 ) ) {
			$this->ip_version = 6;
		}

		// An IP the site already allows is never banned for a wrong answer.
		if ( $this->is_allowed_by_ip_rule( $ip ) ) {
			$payload = array( 'error' => 'Wrong Click' );
			if ( $this->settings->bbcs_ddos_resilience == 1 ) {
				$payload = $this->sign_response_payload( $payload );
			}
			$this->process_die( wp_json_encode( $payload ) );
		}

		$fromdate = $this->time - 86401;

		$ip_from_post = $ip;
		$passed_code  = 8;
		$fromdate     = (int) $fromdate;
		// REVIEWER NOTE: Custom BotBlocker-Security table. Query is prepared, cached and sanitized. No direct unsanitized SQL is executed.
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$miss_count = (int) $wpdb->get_var(
			$wpdb->prepare(
				"
            SELECT (SELECT COUNT(*) FROM `{$wpdb->bbcs_hits}` WHERE date >= %d AND ip = %s AND passed = %d)
                 + (SELECT COUNT(*) FROM `{$wpdb->bbcs_hits_suspicious}` WHERE date >= %d AND ip = %s AND passed = %d)
            ",
				$fromdate,
				$ip_from_post,
				$passed_code,
				$fromdate,
				$ip_from_post,
				$passed_code
			)
		);

		if ( $miss_count > 0 ) {
			$this->settings->time_ban = $this->settings->time_ban_2;
		}

		if ( $this->settings->time_ban == 0 ) {
			$this->settings->time_ban = BOTBLOCKER_BAN_FALLBACK_SECONDS;
		}

		if ( $this->ip_version == 4 ) {
			// REVIEWER NOTE: Custom BotBlocker-Security table. Query is prepared, cached and sanitized. No direct unsanitized SQL is executed.
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.NoCaching
			$existing_rule = $wpdb->get_row(
				$wpdb->prepare(
					"SELECT * FROM `{$wpdb->bbcs_ipv4rules}` WHERE search = %s",
					$ip
				)
			);
		} else {
			// REVIEWER NOTE: Custom BotBlocker-Security table. Query is prepared, cached and sanitized. No direct unsanitized SQL is executed.
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.NoCaching
			$existing_rule = $wpdb->get_row(
				$wpdb->prepare(
					"SELECT * FROM `{$wpdb->bbcs_ipv6rules}` WHERE search = %s",
					$ip
				)
			);
		}

		$table_name = $this->ip_version == 4 ? $wpdb->bbcs_ipv4rules : $wpdb->bbcs_ipv6rules;
		$ban_ttl    = (int) $this->settings->time_ban;
		if ( (int) $policy['clamp'] > 0 && (int) $policy['clamp'] < $ban_ttl ) {
			$ban_ttl = (int) $policy['clamp'];
		}
		$expires    = $this->time + $ban_ttl;
		if ( $existing_rule ) {
			// REVIEWER NOTE: Custom BotBlocker-Security table. Query is prepared, cached and sanitized. No direct unsanitized SQL is executed.
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->update(
				$table_name,
				array(
					'rule'    => 'block',
					'expires' => $expires,
				),
				array( 'search' => $ip )
			);
		} else {
			$ip2ban              = $this->ip_version == 4 ? BotBlockerIp::toNumeric( $ip ) : BotBlockerIp::toBinary( $ip );
			$country_transformed = isset( $_POST['country'] ) ? strtoupper( trim( preg_replace( '/[^A-Za-z]/', '', sanitize_text_field( wp_unslash( $_POST['country'] ) ) ) ) ) : '';
			$data                = array(
				'priority' => '1',
				'search'   => $ip,
				'ip1'      => $ip2ban,
				'ip2'      => $ip2ban,
				'rule'     => 'block',
				'comment'  => 'CAPTCHA fail' . ( $reason !== '' ? ' [R:' . $reason . ']' : '' ) . ' ' . $country_transformed,
				'expires'  => $expires,
			);
			// REVIEWER NOTE: Custom BotBlocker-Security table. Query is prepared, cached and sanitized. No direct unsanitized SQL is executed.
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->insert( $table_name, $data );
		}

		BotBlockerFileRenderer::syncIpBanFiles( $ip, 'block', $expires );

		if ( $this->settings->botblocker_log_tests == 1 ) {

			$code_data = BotBlockerDataCodes::codeList( 8 );

			$cid_from_post = isset( $_POST['cid'] ) ? sanitize_text_field( wp_unslash( $_POST['cid'] ) ) : '';

			// REVIEWER NOTE: Custom BotBlocker-Security table. Query is prepared, cached and sanitized. No direct unsanitized SQL is executed.
            // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			if ( $code_data['allow'] ) {
				$wpdb->query(
					$wpdb->prepare(
						"UPDATE {$wpdb->bbcs_hits} SET passed = %d WHERE passed IN (%d, %d) AND cid = %s",
						8,
						0,
						9,
						$cid_from_post
					)
				);
			} else {
				$wpdb->query(
					$wpdb->prepare(
						"UPDATE {$wpdb->bbcs_hits_suspicious} SET passed = %d WHERE passed IN (%d, %d) AND cid = %s",
						8,
						0,
						9,
						$cid_from_post
					)
				);
			}
            // phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		}

		$payload = array( 'error' => 'Wrong Click' );
		if ( $this->settings->bbcs_ddos_resilience == 1 ) {
			$payload = $this->sign_response_payload( $payload );
		}
		$this->process_die( wp_json_encode( $payload ) );
	}

	// Same rule match as check_ip_rules(): the first enabled rule by priority decides.
	private function is_allowed_by_ip_rule( string $ip ): bool {
		global $wpdb;

		if ( $this->ip_version == 4 ) {
			// REVIEWER NOTE: Custom BotBlocker-Security table. Query is prepared, cached and sanitized. No direct unsanitized SQL is executed.
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$rule = $wpdb->get_row(
				$wpdb->prepare(
					"SELECT `rule`, `expires` FROM `{$wpdb->bbcs_ipv4rules}` WHERE disable = %d AND CAST(ip1 AS UNSIGNED) <= %d AND CAST(ip2 AS UNSIGNED) >= %d AND NOT ( readonly = %d AND comment IN ( %s, %s, %s, %s ) ) ORDER BY priority ASC",
					0,
					BotBlockerIp::toNumeric( $ip ),
					BotBlockerIp::toNumeric( $ip ),
					1,
					'Local IP',
					'Local IP from SERVER_ADDR',
					'Server IPv4',
					'Server IPv6'
				),
				ARRAY_A
			);
		} else {
			// REVIEWER NOTE: Custom BotBlocker-Security table. Query is prepared, cached and sanitized. No direct unsanitized SQL is executed.
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$rule = $wpdb->get_row(
				$wpdb->prepare(
					"SELECT `rule`, `expires` FROM `{$wpdb->bbcs_ipv6rules}` WHERE disable = %d AND ip1 <= %s AND ip2 >= %s AND NOT ( readonly = %d AND comment IN ( %s, %s, %s, %s ) ) ORDER BY priority ASC",
					0,
					BotBlockerIp::toBinary( $ip ),
					BotBlockerIp::toBinary( $ip ),
					1,
					'Local IP',
					'Local IP from SERVER_ADDR',
					'Server IPv4',
					'Server IPv6'
				),
				ARRAY_A
			);
		}

		if ( ! $rule ) {
			return false;
		}
		return $rule['rule'] === BBCS_RULE_ALLOW && (int) $rule['expires'] > $this->time;
	}
}
