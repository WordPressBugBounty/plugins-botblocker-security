<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return static function ( Botblocker_SetupWizard_ViewModel $d ): void {
	$previews = BotBlockerUI::captcha_mode_previews( $d->captcha_img_pack );
	$titles   = array(
		8 => __( 'Silent Auto-Verify (No Captcha)', 'botblocker-security' ),
		1 => __( 'Color Buttons', 'botblocker-security' ),
		2 => __( 'BotBlocker Image Captcha', 'botblocker-security' ),
		5 => __( 'Dynamic Shape Captcha', 'botblocker-security' ),
		6 => __( 'Dynamic Digit Captcha', 'botblocker-security' ),
		7 => __( 'Hold Button Captcha', 'botblocker-security' ),
		3 => __( 'Google reCAPTCHA v2 with Button', 'botblocker-security' ),
		4 => __( 'Google reCAPTCHA v2', 'botblocker-security' ),
	);
	$captcha_options = array();
	foreach ( $titles as $mode_id => $mode_title ) {
		$captcha_options[] = array(
			'id'          => $mode_id,
			'title'       => $mode_title,
			'description' => $previews[ $mode_id ]['description'],
			'image'       => $previews[ $mode_id ]['image'],
			'video'       => $previews[ $mode_id ]['video'],
			'recommended' => 8 === $mode_id,
		);
	}

	?>
	<div class="bbcs-wizstep" data-step="3">
		<h2 class="bbcs-wiztitle"><?php esc_html_e( 'Choose primary BotBlocker verification', 'botblocker-security' ); ?></h2>
		<p class="bbcs-wizsub"><?php esc_html_e( 'Select the challenge visitors see when BotBlocker needs extra proof.', 'botblocker-security' ); ?></p>

		<div class="bbcs-wizcaptcha-layout">
			<div class="bbcs-wizcaptcha-options" role="radiogroup" aria-label="<?php esc_attr_e( 'CAPTCHA type', 'botblocker-security' ); ?>">
				<?php foreach ( $captcha_options as $option ) : ?>
					<label class="bbcs-wizcaptcha-option<?php echo 8 === (int) $option['id'] ? ' is-sel' : ''; ?>" data-captcha="<?php echo (int) $option['id']; ?>">
						<input class="bbcs-wizcaptcha-radio" type="radio" name="bbcs_wizard_captcha_mode" value="<?php echo (int) $option['id']; ?>" data-captcha="<?php echo (int) $option['id']; ?>"<?php checked( 8, (int) $option['id'] ); ?> />
						<span class="bbcs-wizcaptcha-option-copy">
							<span class="bbcs-wizcaptcha-option-title"><?php echo esc_html( $option['title'] ); ?></span>
						</span>
					</label>
				<?php endforeach; ?>
			</div>

			<div class="bbcs-wizcaptcha-detail-panel">
				<?php foreach ( $captcha_options as $option ) : ?>
					<div class="bbcs-wizcaptcha-detail" data-captcha-detail="<?php echo (int) $option['id']; ?>"<?php echo 8 === (int) $option['id'] ? '' : ' hidden'; ?>>
						<div class="bbcs-wizcaptcha-media">
							<?php if ( '' !== $option['video'] ) : ?>
								<video class="bbcs-wizcaptcha-video" autoplay muted loop playsinline preload="metadata">
									<source src="<?php echo esc_url( $option['video'] ); ?>" type="video/mp4">
								</video>
							<?php elseif ( '' !== $option['image'] ) : ?>
								<img class="bbcs-wizcaptcha-image" src="<?php echo esc_url( $option['image'] ); ?>" alt="<?php echo esc_attr( $option['title'] ); ?>" />
								<?php if ( 3 === (int) $option['id'] ) : ?>
								<div class="bbcs-wizcaptcha-keys" data-recaptcha-fields="v2" hidden>
										<div class="bbcs-field">
											<div class="bbcs-field-label"><?php esc_html_e( 'Google reCAPTCHA v2 site key', 'botblocker-security' ); ?></div>
											<div class="bbcs-field-box"><input type="text" class="bbcs-input bbcs-input--mono" id="bbcs-wiz-recaptcha-key2" value="<?php echo esc_attr( $d->recaptcha_key2 ); ?>" autocomplete="off"></div>
										</div>
										<div class="bbcs-field">
											<div class="bbcs-field-label"><?php esc_html_e( 'Secret key', 'botblocker-security' ); ?></div>
											<div class="bbcs-field-box"><input type="text" class="bbcs-input bbcs-input--mono" id="bbcs-wiz-recaptcha-secret2" value="<?php echo esc_attr( $d->recaptcha_secret2 ); ?>" autocomplete="off"></div>
										</div>
								</div>
								<?php endif; ?>
							<?php else : ?>
								<svg class="bbcs-wizcaptcha-placeholder bbcs-ico"><use href="#bbcs-i-captcha"></use></svg>
							<?php endif; ?>
						</div>
						<div class="bbcs-wizcaptcha-detail-copy">
							<h3>
								<span><?php echo esc_html( $option['title'] ); ?></span>
							<?php if ( $option['recommended'] ) : ?>
								<span class="bbcs-wizcaptcha-detail-recommended"><?php esc_html_e( 'Recommended for most sites', 'botblocker-security' ); ?></span>
							<?php endif; ?>
							</h3>
							<p><?php echo esc_html( $option['description'] ); ?></p>
						</div>
					</div>
				<?php endforeach; ?>
				<p class="bbcs-wizcaptcha-detail-help"><?php esc_html_e( 'You can change this choice later in Settings.', 'botblocker-security' ); ?></p>
			</div>
		</div>

		<div class="bbcs-card bbcs-wizv3">
			<div class="bbcs-wizv3-head">
				<button class="bbcs-toggle<?php echo $d->recaptcha_check ? ' is-on' : ''; ?>" role="switch" type="button" aria-checked="<?php echo $d->recaptcha_check ? 'true' : 'false'; ?>" data-recaptcha-toggle="enable"><span class="bbcs-toggle-knob"></span></button>
				<div>
					<div class="bbcs-wizv3-title"><?php esc_html_e( 'Add Google reCAPTCHA v3 as an extra check', 'botblocker-security' ); ?></div>
					<div class="bbcs-wizv3-desc"><?php esc_html_e( 'Invisible risk score that runs together with the verification selected above.', 'botblocker-security' ); ?></div>
				</div>
			</div>
			<div class="bbcs-wizv3-fields" data-recaptcha-fields="v3"<?php echo $d->recaptcha_check ? '' : ' hidden'; ?>>
				<div class="bbcs-field">
					<div class="bbcs-field-label"><?php esc_html_e( 'Google reCAPTCHA v3 site key', 'botblocker-security' ); ?></div>
					<div class="bbcs-field-box"><input type="text" class="bbcs-input bbcs-input--mono" id="bbcs-wiz-recaptcha-key3" value="<?php echo esc_attr( $d->recaptcha_key3 ); ?>" autocomplete="off"></div>
				</div>
				<div class="bbcs-field">
					<div class="bbcs-field-label"><?php esc_html_e( 'Secret key', 'botblocker-security' ); ?></div>
					<div class="bbcs-field-box"><input type="text" class="bbcs-input bbcs-input--mono" id="bbcs-wiz-recaptcha-secret3" value="<?php echo esc_attr( $d->recaptcha_secret3 ); ?>" autocomplete="off"></div>
				</div>
				<div class="bbcs-field" title="<?php esc_attr_e( 'Lower scores block more traffic; higher scores are more permissive.', 'botblocker-security' ); ?>">
					<div class="bbcs-field-label"><?php esc_html_e( 'Score threshold', 'botblocker-security' ); ?> - <span id="bbcs-wiz-recaptcha-threshold-value"><?php echo esc_html( $d->recaptcha_tresshold ); ?></span></div>
					<div class="bbcs-field-box"><input type="range" class="bbcs-range bbcs-fill" id="bbcs-wiz-recaptcha-threshold" min="0.1" max="1" step="0.1" value="<?php echo esc_attr( $d->recaptcha_tresshold ); ?>"></div>
				</div>
				<div class="bbcs-option"><button class="bbcs-toggle<?php echo $d->recaptcha_v3_ipv6_block ? ' is-on' : ''; ?>" role="switch" type="button" aria-checked="<?php echo $d->recaptcha_v3_ipv6_block ? 'true' : 'false'; ?>" data-recaptcha-toggle="ipv6"><span class="bbcs-toggle-knob"></span></button><span class="bbcs-option-label"><?php esc_html_e( 'Disable reCAPTCHA for IPv6 visitors', 'botblocker-security' ); ?></span></div>
			</div>
		</div>

		<div class="bbcs-card bbcs-card-pad bbcs-mb-3h bbcs-blue-card">
			<div class="bbcs-fs-xs bbcs-dim"><svg class="bbcs-ico bbcs-ico--sm"><use href="#bbcs-i-bolt"></use></svg> <b><?php esc_html_e( 'Tip:', 'botblocker-security' ); ?></b> <?php printf( /* translators: %s: URL to Integrations settings page */ esc_html__( 'Google reCaptcha keys can also be changed later in %s.', 'botblocker-security' ), '<a class="bbcs-link" href="' . esc_url( $d->integrations_url ) . '">' . esc_html__( 'Integrations', 'botblocker-security' ) . '</a>' ); ?></div>
		</div>

		<div class="bbcs-wizcta">
			<button class="bbcs-btn bbcs-btn--lg" id="bbcs-wiz-back3"><svg class="bbcs-ico bbcs-ico--sm"><use href="#bbcs-i-arrowL"></use></svg> <?php esc_html_e( 'Back', 'botblocker-security' ); ?></button>
			<button class="bbcs-btn bbcs-btn--pri bbcs-btn--lg" id="bbcs-wiz-next3"><?php esc_html_e( 'Continue', 'botblocker-security' ); ?> <svg class="bbcs-ico bbcs-ico--sm"><use href="#bbcs-i-arrowR"></use></svg></button>
		</div>
	</div>
<?php };
