<?php

declare(strict_types=1);

if (! defined('ABSPATH')) {
	exit;
}

use BotBlocker\Component\InfoColumn;
use BotBlocker\Component\SettingsGroup;
use BotBlocker\Component\ToggleOption;
use BotBlocker\Component\FieldPair;

return static function (Botblocker_SettingsViewModel $data, bool $isActive): void {
?>
	<div role="tabpanel" class="bbcs-tabpanel bbcs-protect-layout" data-tabpanel="simple-detection"<?php echo $isActive ? '' : ' hidden' ?>>
		<?php
		InfoColumn::make()
			->withDocPage( BotBlockerDocs::page( 'bot-detection' ) )
			->withIconImage( BOTBLOCKER_URL . 'public/icons/simple-bot-detection.svg', __( 'Simple Bot Detection', 'botblocker-security' ) )
			->withDescription( __( 'Simple bot detection analyzes basic browser characteristics to catch bots that fail to mimic real browsers.', 'botblocker-security' ) )
			->withDescription( __( 'Each method targets a specific bot weakness. Some privacy tools may trigger false positives.', 'botblocker-security' ) )
			->render();
		?>
		<?php
		FieldPair::make()
			->withItems( static function () use ( $data ): void {
				?>
			<div>
				<?php
				SettingsGroup::make()
					->withTitle( __( 'Simple Bot Detection', 'botblocker-security' ) )
					->withItems( static function () use ( $data ): void {
						ToggleOption::make()->withName( 'block_empty_ua' )->withChecked( $data->is_checked( 'block_empty_ua' ) )->withLabel( __( 'Empty User-Agent', 'botblocker-security' ) )->withTooltip( __( 'Block requests with missing User-Agent header.', 'botblocker-security' ) )->withDocLink( BotBlockerDocs::url( 'block_empty_ua' ) )->render();
						ToggleOption::make()->withName( 'block_simplebot_ua' )->withChecked( $data->is_checked( 'block_simplebot_ua' ) )->withLabel( __( 'User-Agent Anomalies', 'botblocker-security' ) )->withTooltip( __( 'Block known anti-detect and malformed User-Agent strings.', 'botblocker-security' ) )->withDocLink( BotBlockerDocs::url( 'block_simplebot_ua' ) )->render();
						ToggleOption::make()->withName( 'block_empty_lang' )->withChecked( $data->is_checked( 'block_empty_lang' ) )->withLabel( __( 'Empty Accept-Language', 'botblocker-security' ) )->withTooltip( __( 'Block requests with missing Accept-Language header.', 'botblocker-security' ) )->withDocLink( BotBlockerDocs::url( 'block_empty_lang' ) )->render();
						ToggleOption::make()->withName( 'bbcs_allow_empty_accept_lang' )->withChecked( $data->is_checked( 'bbcs_allow_empty_accept_lang' ) )->withLabel( __( 'Allow Empty Accept-Language in Verification', 'botblocker-security' ) )->withTooltip( __( 'Let visitors without Accept-Language skip the empty-language refusal and pass CAPTCHA verification (privacy tools, Tor safest mode, API clients). Falls back to site default locale. Keep disabled unless you serve privacy-focused users or API clients.', 'botblocker-security' ) )->withDocLink( BotBlockerDocs::url( 'bbcs_allow_empty_accept_lang' ) )->render();
						ToggleOption::make()->withName( 'bbcs_hide_user_enumeration' )->withChecked( $data->is_checked( 'bbcs_hide_user_enumeration' ) )->withLabel( __( 'Hide User Enumeration', 'botblocker-security' ) )->withTooltip( __( 'Hide the public user list and author archives from visitors who cannot manage users.', 'botblocker-security' ) )->withDocLink( BotBlockerDocs::url( 'bbcs_hide_user_enumeration' ) )->render();
						ToggleOption::make()->withName( 'block_fake_ref' )->withChecked( $data->is_checked( 'block_fake_ref' ) )->withLabel( __( 'Fake Referer', 'botblocker-security' ) )->withTooltip( __( 'Block requests with spoofed Referer headers.', 'botblocker-security' ) )->withDocLink( BotBlockerDocs::url( 'block_fake_ref' ) )->render();
					} )
					->render();
				?>
			</div>
			<div>
				<?php
				SettingsGroup::make()
					->withTitle( __( 'PTR Options', 'botblocker-security' ) )
					->withItems( static function () use ( $data ): void {
						ToggleOption::make()->withName( 'block_ip_ptr_match' )->withChecked( $data->is_checked( 'block_ip_ptr_match' ) )->withLabel( __( 'PTR / DNS Anomalies', 'botblocker-security' ) )->withTooltip( __( 'Block IPs where forward and reverse DNS records don&#39;t match.', 'botblocker-security' ) )->withDocLink( BotBlockerDocs::url( 'block_ip_ptr_match' ) )->render();
						ToggleOption::make()->withName( 'bbcs_edge_autotrust' )->withChecked( $data->is_checked( 'bbcs_edge_autotrust' ) )->withLabel( __( 'Auto-trust Verified Edges', 'botblocker-security' ) )->withTooltip( __( 'Allow the hourly task to trust an edge that repeatedly forwards PTR-verified bot traffic. On by default. Automatic trust cannot be made spoof-proof; disable it if you do not accept that risk.', 'botblocker-security' ) )->withDocLink( BotBlockerDocs::url( 'bbcs_edge_autotrust' ) )->render();
					} )
					->render();

				SettingsGroup::make()
					->withTitle( __( 'Extra Options', 'botblocker-security' ) )
					->withItems( static function () use ( $data ): void {
						ToggleOption::make()->withName( 'options_preflight' )->withChecked( $data->is_checked( 'options_preflight' ) )->withLabel( __( 'Allow OPTIONS Preflight', 'botblocker-security' ) )->withTooltip( __( 'Allow HTTP OPTIONS requests for CORS preflight (REST API, WooCommerce, external apps).', 'botblocker-security' ) )->withDocLink( BotBlockerDocs::url( 'options_preflight' ) )->render();
						ToggleOption::make()->withName( 'block_incorrect_lang_users' )->withChecked( $data->is_checked( 'block_incorrect_lang_users' ) )->withLabel( __( 'Geo IP / Language Mismatch', 'botblocker-security' ) )->withTooltip( __( 'Flag visitors whose browser language doesn&#39;t match their GeoIP location. May affect travelers and VPN users.', 'botblocker-security' ) )->withDocLink( BotBlockerDocs::url( 'block_incorrect_lang_users' ) )->render();
						ToggleOption::make()->withName( 'whitelist_whatsapp_preview' )->withChecked( $data->is_checked( 'whitelist_whatsapp_preview' ) )->withLabel( __( 'Whitelist WhatsApp Preview', 'botblocker-security' ) )->withTooltip( __( 'Allow WhatsApp to create link previews for shared pages. Warning: this reduces protection across the whole site for matching requests, not just previews. Enable only if really needed.', 'botblocker-security' ) )->withDocLink( BotBlockerDocs::url( 'whitelist_whatsapp_preview' ) )->render();
						ToggleOption::make()->withName( 'block_rkn' )->withChecked( $data->is_checked( 'block_rkn' ) )->withLabel( __( 'Block RKN', 'botblocker-security' ) )->withTooltip( __( 'Block connections from known RKN-listed government IP addresses.', 'botblocker-security' ) )->withDocLink( BotBlockerDocs::url( 'block_rkn' ) )->render();
						ToggleOption::make()->withName( 'bbcs_strip_php_version' )->withChecked( $data->is_checked( 'bbcs_strip_php_version' ) )->withLabel( __( 'Hide PHP Version', 'botblocker-security' ) )->withTooltip( __( 'Remove the X-Powered-By header with the PHP version. Server-level expose_php=Off is still recommended.', 'botblocker-security' ) )->withDocLink( BotBlockerDocs::url( 'bbcs_strip_php_version' ) )->render();
					} )
					->render();
				?>
			</div>
				<?php
			} )
			->render();
		?>
	</div>
<?php
};
