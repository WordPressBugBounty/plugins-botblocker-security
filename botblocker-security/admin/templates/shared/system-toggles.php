<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use BotBlocker\Component\Botblocker_StatusToggles;

return static function ( Botblocker_StatusToggles $toggles ): void {
	$t        = $toggles;
	$statline = require BOTBLOCKER_DIR . 'admin/templates/shared/statline.php';
	?>
	<div class="bbcs-col">
		<?php // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- component renderer returns safe HTML ?>
		<?php echo $statline( __( 'Rate Limit', 'botblocker-security' ), (int) $t->rate_limit_checked, false, __( 'Captcha or block for IPs that send requests too fast', 'botblocker-security' ), '', 'bbcs_switch_protection_setting', 'bbcs_rate_check_enabled', false, '', class_exists( 'BotBlockerSnav' ) ? BotBlockerSnav::getSettingLink( 'bbcs_rate_check_enabled' ) : '' ); ?>
		<?php echo $statline( __( 'Brute Force', 'botblocker-security' ), (int) $t->brute_force_checked, false, __( 'Blocks IPs after too many failed login attempts', 'botblocker-security' ), '', 'bbcs_switch_protection_setting', 'login_brutforce_enabled', false, '', class_exists( 'BotBlockerSnav' ) ? BotBlockerSnav::getSettingLink( 'login_brutforce_enabled' ) : '' ); ?>
		<?php echo $statline( __( 'Early Init', 'botblocker-security' ), (int) $t->early_init_checked, false, __( 'Loads black/white IP lists via wp-config before WordPress core starts', 'botblocker-security' ), 'bbcs-toggle--amber', 'bbcs_toggle_early_phase_in_db', 'early_init_enable', true, '', '', (bool) $t->early_init_disabled, (bool) $t->early_init_disabled ); ?>
		<?php echo $statline( __( 'MU-plugin', 'botblocker-security' ), (int) $t->mu_checked, false, __( 'MU mode loads black/white IP lists before regular plugins and WordPress core', 'botblocker-security' ), '', 'bbcs_toggle_early_phase_in_db', 'mu_enable' ); ?>
		<?php echo $statline( __( 'PTR cache', 'botblocker-security' ) . ' (' . esc_html( $t->ptrcache_time_label ) . ')', (int) $t->ptr_cache_checked, false, __( 'Caches PTR lookups to speed up repeat visitor checks', 'botblocker-security' ), '', 'bbcs_switch_ptr_cache_in_db', 'ptr_cache_in_db', false, '', class_exists( 'BotBlockerSnav' ) ? BotBlockerSnav::getSettingLink( 'ptr_cache_in_db' ) : '' ); ?>
		<?php echo $statline( __( 'UI Cache', 'botblocker-security' ) . ' (' . esc_html( $t->cache_ui_duration_label ) . ')', (int) $t->cache_ui_checked, false, __( 'Cache the admin interface for faster loading', 'botblocker-security' ), '', 'bbcs_switch_ui_cache_in_db', 'cache_ui_data', false, '', class_exists( 'BotBlockerSnav' ) ? BotBlockerSnav::getSettingLink( 'cache_ui_data' ) : '' ); ?>
		<?php // phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	</div>
	<?php
};
