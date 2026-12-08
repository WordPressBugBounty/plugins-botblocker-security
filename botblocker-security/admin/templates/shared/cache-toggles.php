<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use BotBlocker\Component\Botblocker_StatusToggles;

return static function ( Botblocker_StatusToggles $toggles ): void {
	$statline     = require BOTBLOCKER_DIR . 'admin/templates/shared/statline.php';
	$integrations = BotBlockerMultisite::getAdminPageUrl( 'bbcs_integrations' );
	$labels       = array(
		'redis'     => array( __( 'Redis', 'botblocker-security' ), __( 'Speeds up visitor processing via Redis', 'botblocker-security' ) ),
		'memcached' => array( __( 'Memcached', 'botblocker-security' ), __( 'Speeds up visitor processing via Memcached', 'botblocker-security' ) ),
		'apcu'      => array( __( 'APCu', 'botblocker-security' ), __( 'Speeds up visitor processing via APCu', 'botblocker-security' ) ),
	);
	?>
	<div class="bbcs-col">
		<?php
		foreach ( $labels as $tab => list( $label, $tooltip ) ) {
			$setting = $tab . '_enable';
			$backend = $toggles->cache_backends[ $setting ];
			$badge   = '';
			if ( $backend['missing'] ) {
				$badge = __( 'Extension Missing', 'botblocker-security' );
			} elseif ( ! empty( $backend['unreachable'] ) ) {
				$badge = __( 'Not reachable', 'botblocker-security' );
			} elseif ( $backend['disabled'] ) {
				$badge = __( 'Set apc.enabled=1', 'botblocker-security' );
			} elseif ( $backend['outage'] ) {
				$badge = __( 'Unavailable (retrying)', 'botblocker-security' );
			}
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- component renderer returns safe HTML
			echo $statline( $label, $backend['checked'], $backend['disabled'], $tooltip, '', 'bbcs_toggle_redis_and_memcached', $setting, false, $badge, $integrations . '#' . $tab );
		}
		?>
	</div>
	<?php
};
