<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return static function ( Botblocker_SetupWizard_ViewModel $d ): void {
	$tests = array(
		'homepage' => array( __( 'Homepage', 'botblocker-security' ), true ),
		'login'    => array( __( 'Login page', 'botblocker-security' ), true ),
		'rest'     => array( __( 'REST API', 'botblocker-security' ), false ),
		'admin'    => array( __( 'Admin panel', 'botblocker-security' ), false ),
	);
	?>
	<div class="bbcs-wizstep" data-step="6">
		<h2 class="bbcs-wiztitle"><?php esc_html_e( 'Compatibility check', 'botblocker-security' ); ?></h2>
		<p class="bbcs-wizsub"><?php esc_html_e( 'Opening key pages of your site the way a new visitor sees them, with your new settings', 'botblocker-security' ); ?></p>

		<div class="bbcs-wiztests" id="bbcs-wiz-tests">
			<?php foreach ( $tests as $key => $test ) : ?>
				<div class="bbcs-wiztest" data-test="<?php echo esc_attr( $key ); ?>">
					<span class="bbcs-wiztest-name"><?php echo esc_html( $test[0] ); ?></span>
					<span class="bbcs-wiztest-status">
						<svg class="bbcs-ico bbcs-dim"><use href="#bbcs-i-clock"></use></svg>
						<span class="bbcs-wiztest-text"><?php esc_html_e( 'Waiting', 'botblocker-security' ); ?></span>
						<?php if ( $test[1] ) : ?>
							<button type="button" class="bbcs-btn bbcs-btn--ghost bbcs-btn--sm bbcs-wiztest-show" hidden><?php esc_html_e( 'Show', 'botblocker-security' ); ?></button>
						<?php endif; ?>
					</span>
					<?php if ( $test[1] ) : ?>
						<div class="bbcs-wiztest-frame"><iframe title="<?php echo esc_attr( $test[0] ); ?>" sandbox="allow-scripts allow-same-origin allow-forms"></iframe></div>
					<?php endif; ?>
					<?php if ( 'rest' === $key ) : ?>
						<div class="bbcs-wiztest-hint" hidden>
							<p><?php echo wp_kses( __( 'Apps and services that use your API without logging in can\'t pass a verification. Let each one through with an <b>Allow</b> rule: for its IP address, or for the exact API path it calls. Open <b>Reports</b>, find its blocked request and press the gear button on that row: the rule form opens already filled in.', 'botblocker-security' ), array( 'b' => array() ) ); ?></p>
							<p class="bbcs-wiztest-links">
								<a href="<?php echo esc_url( admin_url( 'admin.php?page=bbcs_reports' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Open Reports', 'botblocker-security' ); ?></a>
								<a href="https://docs.botblocker.top/en/coverage/#services-that-must-always-get-through" target="_blank" rel="noopener"><?php esc_html_e( 'How allow rules work', 'botblocker-security' ); ?></a>
								<a href="https://docs.botblocker.top/en/log-and-reports/#investigating-one-visitor-step-by-step" target="_blank" rel="noopener"><?php esc_html_e( 'Investigating a blocked request', 'botblocker-security' ); ?></a>
							</p>
						</div>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
		</div>

		<div id="bbcs-wiz-test-warn" hidden>
			<div class="bbcs-card bbcs-card-pad bbcs-mb-4h bbcs-amber-card">
				<div class="bbcs-row bbcs-g-2h bbcs-mb-3"><svg class="bbcs-ico bbcs-ico--md bbcs-tx-amber"><use href="#bbcs-i-warning"></use></svg><b><?php esc_html_e( 'Some pages did not open as expected', 'botblocker-security' ); ?></b></div>
				<div class="bbcs-dim bbcs-fs-xs bbcs-mb-3h"><?php esc_html_e( 'Review the failed check and adjust the related settings, then run the check again.', 'botblocker-security' ); ?></div>
				<div class="bbcs-row bbcs-g-2h">
					<button class="bbcs-btn" id="bbcs-wiz-fix-manual"><svg class="bbcs-ico bbcs-ico--sm"><use href="#bbcs-i-gear"></use></svg> <?php esc_html_e( 'Adjust settings', 'botblocker-security' ); ?></button>
					<button class="bbcs-btn" id="bbcs-wiz-test-retry"><svg class="bbcs-ico bbcs-ico--sm"><use href="#bbcs-i-refresh"></use></svg> <?php esc_html_e( 'Check again', 'botblocker-security' ); ?></button>
				</div>
			</div>
		</div>

		<div id="bbcs-wiz-test-ok" hidden>
			<div class="bbcs-card bbcs-card-pad bbcs-mb-4h bbcs-green-card">
				<div class="bbcs-row bbcs-g-2h"><svg class="bbcs-ico bbcs-ico--md bbcs-tx-green"><use href="#bbcs-i-check"></use></svg><b><?php esc_html_e( 'All checks passed. Your site is ready for protection.', 'botblocker-security' ); ?></b></div>
			</div>
		</div>

		<div class="bbcs-wizcta">
			<button class="bbcs-btn bbcs-btn--lg" id="bbcs-wiz-back6"><svg class="bbcs-ico bbcs-ico--sm"><use href="#bbcs-i-arrowL"></use></svg> <?php esc_html_e( 'Back', 'botblocker-security' ); ?></button>
			<button class="bbcs-btn bbcs-btn--pri bbcs-btn--lg" id="bbcs-wiz-next6" disabled><span class="bbcs-wiz-next6-label"><?php esc_html_e( 'Continue', 'botblocker-security' ); ?></span> <svg class="bbcs-ico bbcs-ico--sm"><use href="#bbcs-i-arrowR"></use></svg></button>
		</div>
	</div>
<?php };
