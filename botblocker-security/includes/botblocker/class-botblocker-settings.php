<?php

declare(strict_types=1);
if (! defined('ABSPATH')) {
	exit; // Exit if accessed directly
}

class BotBlockerSettings
{
	const BACKGROUND_CHECK_WAIT_MIN = 10;
	const BACKGROUND_CHECK_WAIT_MAX = 120;

	public $secure_mode = 1; // 1 = Frontend, 2 = Full

	public $admin_gmt_offset		= 0;
	public $admin_report_period		= 5;
	public $admin_store_period		= 7;
	public $admin_uniq_type			= 'host';
	public $allow_self_ip_req		= 1;
	public $allow_self_call_header	= 1;
	public $allow_app_password_rest	= 1;
	public $autosave_admin_ip		= 0;
	public $skip_logged_in_users	= 0;

	public $bbcs_allow_empty_accept_lang = 1;
	public $bbcs_captcha_img_inline = 1;
	public $bbcs_captcha_img_pack   = 1;
	public $bbcs_captcha_mode       = 8;
	public $bbcs_captcha_wait       = 30;
	public $bbcs_background_check_wait = 30;
	public $bbcs_honeypot_enabled   = 0;
	public $bbcs_cors_strict_headers    = 0;
	public $bbcs_wp_connectors_enabled   = 0;
	public $bbcs_wp_abilities_enabled    = 0;
	public $bbcs_ability_get_firewall_status = 0;
	public $bbcs_ability_check_ip        = 0;
	public $bbcs_ability_get_ip_rules    = 0;
	public $bbcs_ability_get_traffic_summary = 0;
	public $bbcs_ability_run_diagnostics = 0;
	public $bbcs_ability_block_ip        = 0;
	public $bbcs_ability_unblock_ip      = 0;
	public $bbcs_ability_set_protection = 0;
	public $bbcs_ability_set_secure_mode = 0;
	public $bbcs_ability_set_captcha_mode = 0;
	public $bbcs_ability_get_captcha_state = 0;
	public $bbcs_ability_list_ip_rules = 0;
	public $bbcs_ability_get_blocked_ips = 0;
	public $bbcs_ability_get_recent_events = 0;
	public $bbcs_ability_get_settings = 0;
	public $bbcs_ability_run_self_test = 0;
	public $bbcs_ability_upsert_ip_rule = 0;
	public $bbcs_ability_delete_ip_rule = 0;
	public $bbcs_ability_check_ips = 0;
	public $bbcs_ability_clear_cache = 0;
	public $bbcs_ability_get_health_score = 0;
	public $bbcs_ability_get_protection_snapshot = 0;
	public $bbcs_ability_get_addons_status = 0;
	public $bbcs_ability_get_license_status = 0;
	public $bbcs_ability_get_capabilities = 0;
	public $bbcs_ability_validate_config = 0;
	public $bbcs_ability_get_cron_jobs = 0;
	public $bbcs_ability_get_db_health = 0;
	public $bbcs_ability_get_top_entities = 0;
	public $bbcs_ability_get_2fa_summary = 0;
	public $bbcs_ability_get_audit_log = 0;
	public $bbcs_ability_get_event_details = 0;
	public $bbcs_ability_get_top_ips = 0;
	public $bbcs_ability_get_login_attempts = 0;
	public $bbcs_ability_get_visitor_log = 0;
	public $bbcs_ability_get_user_risk = 0;
	public $bbcs_ability_get_ability_calls = 0;
	public $bbcs_ability_delete_ip_rules = 0;
	public $bbcs_ability_set_country_rule = 0;
	public $bbcs_ability_set_asn_rule = 0;
	public $bbcs_ability_update_threat_data = 0;
	public $bbcs_ability_export_settings = 0;
	public $bbcs_ability_apply_preset = 0;
	public $bbcs_ability_simulate_request = 0;
	public $bbcs_ability_get_decision_trace = 0;
	public $bbcs_ability_get_rate_limit_state = 0;
	public $bbcs_ability_get_request_fingerprint = 0;
	public $bbcs_ability_get_data_integrity = 0;
	public $bbcs_ability_get_bot_signature_match = 0;
	public $bbcs_ability_get_tls_match = 0;
	public $bbcs_ability_get_geo = 0;
	public $bbcs_ability_get_pass_state = 0;
	public $bbcs_ability_get_challenge_state = 0;
	public $bbcs_ability_get_rule_match = 0;
	public $bbcs_ability_get_layer_state = 0;
	public $bbcs_ability_export_diagnostics = 0;
	public $bbcs_ability_reset_rate_limit = 0;
	public $bbcs_ability_reset_ptr_cache = 0;
	public $bbcs_ability_seed_test_rule = 0;
	public $bbcs_ability_clear_test_rules = 0;
	public $bbcs_ability_set_setting   = 0;
	public $bbcs_ability_load_license_from_cloud = 0;
	public $bbcs_ability_get_edge_trust = 0;
	public $bbcs_ability_get_edge_evidence = 0;
	public $bbcs_ability_explain_ban_decision = 0;
	public $bbcs_ability_remove_edge_trust = 0;
	public $bbcs_ability_install_addon = 0;
	public $bbcs_ability_list_addon_catalog = 0;
	public $bbcs_ability_set_addon_state = 0;
	public $bbcs_ability_delete_addon = 0;
	public $bbcs_ddos_resilience    = 0;
	public $bbcs_edge_autotrust     = 1;

	public $block_adblocker_users      = 0;
	public $block_cf_users             = 0;
	public $block_device_options       = 0;
	public $block_empty_lang           = 0;
	public $bbcs_hide_user_enumeration = 1;
	public $block_empty_ua             = 1;
	public $block_fake_ref             = 0;
	public $block_http10_users         = 0;
	public $block_incognito_users      = 0;
	public $block_incorrect_lang_users = 0;
	public $block_ipv6_users           = 0;
	public $block_ip_ptr_match         = 0;
	public $block_override             = 0;
	public $block_proxy_users          = 0;
	public $block_rkn                  = 0;
	public $block_simple_antidetect    = 0;
	public $block_simplebot_ua         = 1;
	public $block_tor_users            = 0;
	public $block_vpn_users            = 0;
	public $block_web_engine_options   = 0;
	public $options_preflight          = 1;
	public $whitelist_whatsapp_preview = 0;


	public $botblocker_force_check = 0;
	public $force_cloud_validation = 0;

	public $botblocker_log_error    = 1;
	public $botblocker_log_admin    = 0;
	public $botblocker_log_allow    = 1;
	public $botblocker_log_bbcs     = 0;
	public $botblocker_log_block    = 1;
	public $botblocker_log_cli      = 0;
	public $botblocker_log_disabled = 0;
	public $botblocker_log_fake     = 1;
	public $botblocker_log_goodip   = 1;
	public $botblocker_log_local    = 1;
	public $botblocker_log_tests    = 1;
	public $botblocker_log_wp       = 0;
	public $audit_log_enable        = 1;
	public $audit_log_retention_days = 7;
	public $audit_log_roles         = '';

	public $payment_bypass_enable	= 0;
	public $payment_bypass_log		= 1;
	public $payment_strict_method	= 0;
	public $payment_keep_ip_rules	= 0;
	public $payment_endpoint_only	= 0;

	public $cache_ui_data     = 0;
	public $cache_ui_duration = 1800;
	public $check             = 0;
	public $check_get_ref     = 0;

	public $cloud_api_timeout = 5;

	public $cookie          		= 'BotBlocker';
	public $cookie_lifetime 		= 604800;
	public $session_token_enabled 	= 1;
	public $vary_cookie     		= 0;

	public $daylight_saving_time = 0;
	public $disable              = 0;
	public $get_browser_type     = 1;
	public $get_device_type      = 1;
	public $get_os_type          = 1;
	public $header_error_code    = 400;
	public $header_test_code     = 200;
	public $hits_per_user        = 500;
	public $hosting_block        = 0;
	public $iframe_stop          = 0;
	public $last_rule            = '';

	public $cloud_api_type   = '';
	public $cloud_api_email  = '';
	public $cloud_api_key    = '';
	public $cloud_api_pass   = '';
	public $cloud_api_secret = '';
	public $cloud_api_tier   = '';

	public $memcached_enable = 0;
	public $memcached_host   = '127.0.0.1';
	public $memcached_port   = 11211;
	public $memcached_prefix = BOTBLOCKER_PREFIX;

	public $noarchive          = 0;
	public $ptr_cache_in_db    = 1;
	public $ptrcache_time      = DAY_IN_SECONDS;
	public $ptrcache_subnet    = '32-128';
	public $ptrcache_rule_ttl  = 90;

	public $recaptcha_check         = 0;
	public $recaptcha_key2          = '';
	public $recaptcha_key3          = '';
	public $recaptcha_secret2       = '';
	public $recaptcha_secret3       = '';
	public $recaptcha_tresshold     = 0.5;
	public $recaptcha_v3_ipv6_block = 0;

	public $login_brutforce_enabled              = 1;
	public $login_brutforce_attempts             = 5;
	public $login_brutforce_period               = 900;
	public $login_brutforce_primary_block_time   = 900;
	public $login_brutforce_secondary_block_time = 1800;

	public $redis_enable   = 0;
	public $transients_enable = 1;
	public $file_cache_max_files = BotBlockerCache::FILE_CAP_DEFAULT;
	public $redis_host     = '127.0.0.1';
	public $redis_password = '';
	public $redis_port     = 6379;
	public $redis_prefix   = BOTBLOCKER_PREFIX;
	public $redis_database = 0;

	public $apcu_enable = 0;
	public $apcu_prefix = BOTBLOCKER_PREFIX;

	public $mu_enable = 0;
	public $mu_geo_enable = 0;

	public $early_init_enable 	= 0;
	public $early_cache_gate = 1;
	public $early_cache_pass_ttl = 900;
	public $early_geo_enable 	= 0;

	public $x_robots_directives = array();

	public $salt     = '';

	public $samesite                    = 'Lax';
	public $secret_botblocker_get_param = '';
	public $action_disable              = '';
	public $action_off                  = '';
	public $action_on                   = '';

	public $time_ban   = 50;
	public $time_ban_2 = 100;

	public $unresponsive            = 0;
	public $cloud_fallback_block	= 0;
	public $utm_noindex             = 0;
	public $utm_referrer            = 1;

	public $bbcs_2fa_enable = 0;
	public $bbcs_2fa_roles = array();
	public $bbcs_2fa_xmlrpc_block = 0;

	public $tls_fingerprint_check 			= 0;
	public $tls_fingerprint_header_ja3		= 'X-TLS-JA3';
	public $tls_fingerprint_header_ja4 		= 'X-TLS-JA4';
	public $tls_fingerprint_trusted_proxy	= '';

	public $bbcs_strip_php_version = 1;

	public $bbcs_rate_check_enabled     = 1;
	public $bbcs_rate_captcha_rpm       = 60;
	public $bbcs_rate_block_rpm         = 120;
	public $bbcs_rate_passed_rpm        = 300;
	public $bbcs_rate_passed_captcha_rpm = 150;
	public $bbcs_rate_window_minutes    = 5;
	public $bbcs_rate_subnet_enabled    = 0;
	public $bbcs_rate_subnet_multiplier = 3.0;
	public $bbcs_rate_floor_percent     = 0.2;
	public $bbcs_rate_subnet_mask       = '24-64';
	public $bbcs_rate_block_duration    = 300;

	public $fingerprint_sticky_block = 0;

	public function load(string $settingsFile): bool
	{
		$settings = BotBlockerDataFile::safeLoadWithRecovery($settingsFile);
		if (is_array($settings) && ! empty($settings)) {
			$this->assignSettings($settings);
			return true;
		}

		$settings = BotBlockerFileRenderer::generateSettingsFile(true);
		if (is_array($settings)) {
			$this->assignSettings($settings);
			return true;
		}
		return false;
	}

	public function assignSettings(array $settings): void
	{
		$defaults = get_class_vars(__CLASS__);
		foreach ($settings as $key => $value) {
			if (! property_exists($this, $key)) {
				continue;
			}
			if (array_key_exists($key, $defaults) && is_scalar($defaults[$key]) && is_scalar($value)) {
				settype($value, gettype($defaults[$key]));
			}
			$this->$key = $value;
		}
	}

	public static function clampBackgroundCheckWait($seconds): int
	{
		return max(self::BACKGROUND_CHECK_WAIT_MIN, min(self::BACKGROUND_CHECK_WAIT_MAX, (int) $seconds));
	}
}
