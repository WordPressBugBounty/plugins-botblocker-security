<?php
declare(strict_types=1);
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

class BotBlockerSelfTest {

	const PARAM          = 'bbcs_selftest';
	const TTL            = 300;
	const NONCE_ACTION   = 'bbcs_selftest_admin';
	const TRANSIENT_BASE = 'bbcs_selftest_';
	const SKIP_PARAM     = 'bbcs_selftest_skip';
	const SKIP_BASE      = 'bbcs_stskip_';

	private static $active = null;
	private static $token  = '';
	private static $skip   = null;

	public static function register(): void {
		add_action( 'wp_ajax_bbcs_selftest_start', array( self::class, 'ajaxStart' ) );
		add_action( 'wp_ajax_bbcs_selftest_status', array( self::class, 'ajaxStatus' ) );
		add_filter( 'show_admin_bar', array( self::class, 'hideAdminBar' ) );
		add_filter( 'determine_current_user', array( self::class, 'asVisitor' ), 100 );
	}

	// Security-critical: a valid self-test request runs as a logged-out visitor.
	public static function asVisitor( $user_id ) {
		if ( self::$active === null ) {
			self::$active = self::validFor( (int) $user_id );
		}

		if ( self::$active ) {
			return 0;
		}

		return $user_id;
	}

	public static function hideAdminBar( $show ) {
		if ( self::isActive() ) {
			return false;
		}

		return $show;
	}

	public static function issue( int $user_id ): string {
		$token = wp_generate_password( 32, false, false );

		set_transient(
			self::stateKey( $token ),
			array(
				'user'    => $user_id,
				'created' => time(),
				'events'  => array(),
			),
			self::TTL
		);

		return $token;
	}

	public static function issueSkip( string $url ): string {
		global $wpdb;

		$token = wp_generate_password( 32, false, false );
		$path  = wp_parse_url( $url, PHP_URL_PATH );
		$query = wp_parse_url( $url, PHP_URL_QUERY );
		$args  = array();
		if ( is_string( $query ) ) {
			parse_str( $query, $args );
		}

		$route = '';
		if ( isset( $args['rest_route'] ) && is_string( $args['rest_route'] ) ) {
			$route = $args['rest_route'];
		}

		if ( ! is_string( $path ) || $path === '' ) {
			$path = '/';
		}

		self::dropExpiredSkips();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- consumed by an atomic row delete, so it bypasses the options cache.
		$wpdb->insert(
			$wpdb->options,
			array(
				'option_name'  => self::SKIP_BASE . $token,
				'option_value' => wp_json_encode(
					array(
						'path'    => $path,
						'route'   => $route,
						'expires' => time() + self::TTL,
					)
				),
				'autoload'     => 'no',
			)
		);

		return add_query_arg( self::SKIP_PARAM, $token, $url );
	}

	private static function dropExpiredSkips(): void {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- skip tokens live outside the options cache.
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT option_name, option_value FROM {$wpdb->options} WHERE option_name LIKE %s", $wpdb->esc_like( self::SKIP_BASE ) . '%' ) );

		foreach ( (array) $rows as $row ) {
			$state = json_decode( (string) $row->option_value, true );
			if ( ! is_array( $state ) || ! isset( $state['expires'] ) || (int) $state['expires'] < time() ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- skip tokens live outside the options cache.
				$wpdb->delete( $wpdb->options, array( 'option_name' => $row->option_name ) );
			}
		}
	}

	// Security-critical: one plain GET to the exact issued address passes the shield, once.
	public static function consumeSkip(): bool {
		global $wpdb;

		if ( self::$skip !== null ) {
			return self::$skip;
		}

		self::$skip = false;

		// phpcs:disable WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput -- raw values are compared byte for byte; cleaning them would let encoded routes through.
		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? wp_unslash( $_SERVER['REQUEST_METHOD'] ) : '';
		if ( $method !== 'GET' || ! isset( $_GET[ self::SKIP_PARAM ] ) || isset( $_SERVER['HTTP_X_HTTP_METHOD_OVERRIDE'] ) ) {
			return false;
		}

		foreach ( array_keys( $_GET ) as $name ) {
			if ( $name !== self::SKIP_PARAM && $name !== 'rest_route' ) {
				return false;
			}
		}

		$raw   = wp_unslash( $_GET[ self::SKIP_PARAM ] );
		$route = isset( $_GET['rest_route'] ) ? wp_unslash( $_GET['rest_route'] ) : '';
		$uri   = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
		// phpcs:enable WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput

		if ( ! is_string( $raw ) || ! is_string( $route ) || ! is_string( $uri ) ) {
			return false;
		}

		$token = self::sanitizeToken( $raw );
		$cut   = strpos( $uri, '?' );
		$path  = $uri;
		if ( $cut !== false ) {
			$path = substr( $uri, 0, $cut );
		}

		if ( $token === '' || $path === '' ) {
			return false;
		}

		$key = self::SKIP_BASE . $token;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- skip tokens live outside the options cache.
		$value = $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", $key ) );
		$state = null;
		if ( is_string( $value ) ) {
			$state = json_decode( $value, true );
		}

		if ( ! is_array( $state ) || ! isset( $state['path'], $state['route'], $state['expires'] ) ) {
			return false;
		}

		if ( $path !== $state['path'] || $route !== $state['route'] ) {
			return false;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- the row delete is the atomic single-use check.
		$deleted = $wpdb->delete( $wpdb->options, array( 'option_name' => $key ) );
		if ( $deleted !== 1 || (int) $state['expires'] < time() ) {
			return false;
		}

		self::$skip = true;

		return true;
	}

	// Security-critical: active only for the admin session that issued the token.
	public static function isActive(): bool {
		if ( self::$active !== null ) {
			return self::$active;
		}

		if ( ! function_exists( 'get_current_user_id' ) ) {
			return false;
		}

		$user_id = get_current_user_id();
		if ( self::$active === null ) {
			self::$active = self::validFor( $user_id );
			if ( self::$active ) {
				wp_set_current_user( 0 );
			}
		}

		return self::$active;
	}

	private static function validFor( int $user_id ): bool {
		$token = self::requestToken();
		if ( $token === '' || $user_id <= 0 ) {
			return false;
		}

		$state = self::readState( $token );
		if ( $state === null || (int) $state['user'] !== $user_id ) {
			return false;
		}

		if ( ! user_can( $user_id, BotBlockerMultisite::canManage() ) ) {
			return false;
		}

		self::$token = $token;

		return true;
	}

	public static function token(): string {
		if ( self::isActive() ) {
			return self::$token;
		}

		return '';
	}

	public static function record( string $code, string $detail = '' ): void {
		if ( ! self::isActive() ) {
			return;
		}

		$key   = self::stateKey( self::$token );
		$state = get_transient( $key );
		if ( ! is_array( $state ) ) {
			return;
		}

		$events   = isset( $state['events'] ) && is_array( $state['events'] ) ? $state['events'] : array();
		$events[] = array(
			'time'   => time(),
			'code'   => $code,
			'detail' => $detail,
		);

		$state['events'] = $events;
		set_transient( $key, $state, self::TTL );
	}

	public static function markPassed( string $code, string $detail = '' ): void {
		if ( ! self::isActive() ) {
			return;
		}

		self::record( $code, $detail );

		$key   = self::stateKey( self::$token );
		$state = get_transient( $key );
		if ( ! is_array( $state ) ) {
			return;
		}

		$state['passed'] = true;
		set_transient( $key, $state, self::TTL );
	}

	public static function hasPassed(): bool {
		if ( ! self::isActive() ) {
			return false;
		}

		$state = get_transient( self::stateKey( self::$token ) );

		return is_array( $state ) && ! empty( $state['passed'] );
	}

	public static function resetForTests(): void {
		self::$active = null;
		self::$token  = '';
		self::$skip   = null;
	}

	private static function stateKey( string $token ): string {
		return self::TRANSIENT_BASE . $token;
	}

	private static function readState( string $token ): ?array {
		$state = get_transient( self::stateKey( $token ) );

		if ( ! is_array( $state ) || empty( $state['user'] ) ) {
			return null;
		}

		return $state;
	}

	private static function requestToken(): string {
		$raw = '';

		// phpcs:disable WordPress.Security.NonceVerification -- token is bound to the issuing admin session.
		if ( isset( $_POST[ self::PARAM ] ) ) {
			$raw = sanitize_text_field( wp_unslash( $_POST[ self::PARAM ] ) );
		} elseif ( isset( $_GET[ self::PARAM ] ) ) {
			$raw = sanitize_text_field( wp_unslash( $_GET[ self::PARAM ] ) );
		}
		// phpcs:enable WordPress.Security.NonceVerification

		return self::sanitizeToken( $raw );
	}

	private static function sanitizeToken( string $raw ): string {
		$token = preg_replace( '/[^a-zA-Z0-9]/', '', $raw );

		if ( ! is_string( $token ) || strlen( $token ) !== 32 ) {
			return '';
		}

		return $token;
	}

	public static function ajaxStart(): void {
		check_ajax_referer( self::NONCE_ACTION, 'nonce' );

		if ( ! current_user_can( BotBlockerMultisite::canManage() ) ) {
			wp_send_json_error( array( 'message' => 'forbidden' ), 403 );
		}

		$token = self::issue( get_current_user_id() );

		wp_send_json_success(
			array(
				'token' => $token,
				'url'   => add_query_arg( self::PARAM, $token, home_url( '/' ) ),
			)
		);
	}

	public static function ajaxStatus(): void {
		check_ajax_referer( self::NONCE_ACTION, 'nonce' );

		if ( ! current_user_can( BotBlockerMultisite::canManage() ) ) {
			wp_send_json_error( array( 'message' => 'forbidden' ), 403 );
		}

		$token  = isset( $_POST['token'] ) ? self::sanitizeToken( sanitize_text_field( wp_unslash( $_POST['token'] ) ) ) : '';
		$state  = $token !== '' ? get_transient( self::stateKey( $token ) ) : false;
		$events = array();

		if (
			is_array( $state )
			&& isset( $state['user'], $state['events'] )
			&& is_array( $state['events'] )
			&& (int) $state['user'] === get_current_user_id()
		) {
			$events = $state['events'];
			set_transient( self::stateKey( $token ), $state, self::TTL );
		}

		wp_send_json_success(
			array(
				'events'   => $events,
				'verdict'  => self::verdict( $events ),
				'settings' => self::settingsSummary(),
				'bypasses' => self::normalBypasses(),
			)
		);
	}

	public static function verdict( array $events ): string {
		$codes = array();

		foreach ( $events as $event ) {
			if ( isset( $event['code'] ) ) {
				$codes[] = (string) $event['code'];
			}
		}

		$silent = self::settingsSummary()['silent'];

		if ( $silent && ( in_array( 'captcha_solved', $codes, true ) || in_array( 'passed_silently', $codes, true ) ) ) {
			return 'passed_silently';
		}

		if ( in_array( 'captcha_solved', $codes, true ) ) {
			return 'captcha_solved';
		}

		if ( $silent && in_array( 'captcha_required', $codes, true ) ) {
			return 'challenge_page';
		}

		if ( in_array( 'captcha_required', $codes, true ) ) {
			return 'captcha_shown';
		}

		if ( in_array( 'passed_silently', $codes, true ) ) {
			return 'passed_silently';
		}

		if ( in_array( 'challenge_page', $codes, true ) ) {
			return 'challenge_page';
		}

		return 'pending';
	}

	public static function settingsSummary(): array {
		$settings = self::loadSettings();
		$mode     = (int) $settings->bbcs_captcha_mode;
		$modes    = array(
			BOTBLOCKER_CAPTCHA_MODE_BUTTON              => __( 'Button', 'botblocker-security' ),
			BOTBLOCKER_CAPTCHA_MODE_COLOR_BUTTONS       => __( 'Color Buttons', 'botblocker-security' ),
			BOTBLOCKER_CAPTCHA_MODE_IMAGE               => __( 'Image', 'botblocker-security' ),
			BOTBLOCKER_CAPTCHA_MODE_RECAPTCHA_V2_BUTTON => __( 'reCAPTCHA v2 Button', 'botblocker-security' ),
			BOTBLOCKER_CAPTCHA_MODE_RECAPTCHA_V2        => __( 'reCAPTCHA v2', 'botblocker-security' ),
			BOTBLOCKER_CAPTCHA_MODE_SHAPE               => __( 'Shape', 'botblocker-security' ),
			BOTBLOCKER_CAPTCHA_MODE_DIGIT               => __( 'Digit', 'botblocker-security' ),
			BOTBLOCKER_CAPTCHA_MODE_HOLD                => __( 'Hold Button', 'botblocker-security' ),
			BOTBLOCKER_CAPTCHA_MODE_SILENT              => __( 'Silent', 'botblocker-security' ),
		);
		$addon_modes = BotBlockerCaptchaRegistry::allModes();
		if ( isset( $modes[ $mode ] ) ) {
			$label = $modes[ $mode ];
		} elseif ( isset( $addon_modes[ $mode ] ) ) {
			$label = $addon_modes[ $mode ]['name'];
		} else {
			$label = __( 'Unknown', 'botblocker-security' );
		}

		return array(
			'disabled'          => (int) $settings->disable === 1,
			'secure_mode'       => (int) $settings->secure_mode === 2 ? 'full' : 'frontend',
			'captcha_mode'      => $mode,
			'captcha_mode_label' => $label,
			'silent'            => $mode === BOTBLOCKER_CAPTCHA_MODE_SILENT,
			'force_check'       => (int) $settings->botblocker_force_check === 1,
		);
	}

	public static function normalBypasses(): array {
		$settings = self::loadSettings();
		$reasons  = array();
		$user     = wp_get_current_user();
		$roles    = array( 'administrator', 'editor', 'moderator', 'shop_manager' );

		if ( ! empty( array_intersect( $roles, (array) $user->roles ) ) ) {
			$reasons[] = 'admin_role';
		} elseif ( (int) $settings->skip_logged_in_users === 1 ) {
			$reasons[] = 'logged_in';
		}

		$uid = isset( $_COOKIE[ $settings->cookie ] )
			? preg_replace( '/[^a-zA-Z0-9]/', '', sanitize_text_field( wp_unslash( $_COOKIE[ $settings->cookie ] ) ) )
			: '';

		if ( $uid !== '' && isset( $_COOKIE[ $uid ] ) ) {
			$reasons[] = 'pass_cookie';
		}

		if ( self::remoteIpAllowed() ) {
			$reasons[] = 'allowed_ip';
		}

		return $reasons;
	}

	private static function remoteIpAllowed(): bool {
		global $wpdb;

		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';

		if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 ) ) {
			$table = $wpdb->prefix . 'bbcs_ipv4rules';
			$num   = BotBlockerIp::toNumeric( $ip );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- $table is $wpdb->prefix + constant name
			$rule = $wpdb->get_var( $wpdb->prepare( "SELECT rule FROM `{$table}` WHERE disable = %d AND CAST(ip1 AS UNSIGNED) <= %d AND CAST(ip2 AS UNSIGNED) >= %d ORDER BY priority ASC LIMIT 1", 0, $num, $num ) );
		} elseif ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 ) ) {
			$table = $wpdb->prefix . 'bbcs_ipv6rules';
			$num   = BotBlockerIp::toBinary( $ip );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- $table is $wpdb->prefix + constant name
			$rule = $wpdb->get_var( $wpdb->prepare( "SELECT rule FROM `{$table}` WHERE disable = %d AND ip1 <= %s AND ip2 >= %s ORDER BY priority ASC LIMIT 1", 0, $num, $num ) );
		} else {
			return false;
		}

		return $rule === 'allow';
	}

	private static function loadSettings(): BotBlockerSettings {
		if ( ! class_exists( 'BotBlockerSettings' ) ) {
			require_once BOTBLOCKER_DIR . 'includes/botblocker/class-botblocker-settings.php';
		}

		$settings = new BotBlockerSettings();
		$settings->load( BotBlockerMultisite::getDataDir() . 'settings.php' );

		return $settings;
	}
}
