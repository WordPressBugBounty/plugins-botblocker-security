<?php

declare(strict_types=1);

if (! defined('ABSPATH')) {
	exit;
}

return static function (
	Botblocker_AddonsViewModel $data,
	string $slug,
	?Botblocker_AddonMarketItemData $bbcs_item,
	?Botblocker_AddonInstalledItemData $local
): void {
	$is_installed = $bbcs_item ? $bbcs_item->is_installed : ( $local !== null );
	$is_active    = $local ? $local->is_active : ( $bbcs_item ? $bbcs_item->is_active : false );
	$bbcs_settings_link = ( $is_active && $local && ! empty( $local->has_settings ) && ! empty( $data->urls->addons ) )
		? esc_url( $data->urls->addons . '#' . $slug )
		: ( ( $is_active && ! empty( $data->urls->addons ) ) ? esc_url( $data->urls->addons . '#' . $slug ) : '' );

	$show_toggle     = $local && ! $local->broken && ! $local->incompatible && ! $local->incompatible_remote && ( ! $bbcs_item || ! $bbcs_item->is_incompatible );
	$feed_broken     = $bbcs_item && $bbcs_item->is_broken;
	$is_broken       = $feed_broken || ( $local && $local->broken );
	$show_install    = $bbcs_item && ! $is_installed && ! $is_broken && ! $bbcs_item->is_incompatible;
	$is_incompatible = ( $bbcs_item && $bbcs_item->is_incompatible ) || ( $local && ( $local->incompatible || $local->incompatible_remote ) );
	$has_update      = $local && ( $local->update_avail || $local->update_url !== '' );
	$settings_link   = $bbcs_settings_link;
	$local_mode      = $data->addons_local_mode;
	// "Requires PRO" stays on the button only for whole_pro add-ons the license cannot open.
	$feed_license_mode = null;
	$feed_license_tier = null;
	if ( $bbcs_item && $bbcs_item->license_mode !== '' ) {
		$feed_license_mode = $bbcs_item->license_mode;
		$feed_license_tier = $bbcs_item->license_tier;
	}
	$requires_pro  = true;
	$pricing_mode  = 'free';
	$pricing_label = 'PRO';
	if ( class_exists( 'BotBlockerAddons' ) ) {
		$requires_pro = ! BotBlockerAddons::canInstall( $slug, $feed_license_mode, $feed_license_tier );
		$pricing_mode = BotBlockerAddons::pricingMode( $slug, $feed_license_mode );
		$tier_label   = BotBlockerAddons::gatedTierLabel( (string) BotBlockerAddons::licenseBlockFor( $slug, $feed_license_mode, $feed_license_tier )['tier'] );
		if ( $tier_label !== '' ) {
			$pricing_label = $tier_label;
		}
	}
	$activation_locked = false;
	$locked_label      = '';
	if ( $show_toggle && ! $is_active && class_exists( 'BotBlockerAddons' ) && ! BotBlockerAddons::canActivate( $slug ) ) {
		$activation_locked = true;
		$locked_block      = BotBlockerAddons::licenseBlockFor( $slug, $feed_license_mode, $feed_license_tier );
		/* translators: %s: license plan name */
		$locked_label      = sprintf( __( 'Requires %s', 'botblocker-security' ), BotBlockerAddons::gatedTierLabel( (string) $locked_block['tier'] ) );
	}
	$item_name       = $bbcs_item ? ( $bbcs_item->name ?: $slug ) : ( $local ? ( $local->name ?: $slug ) : $slug );
	$item_icon       = $bbcs_item && $bbcs_item->icon ? $bbcs_item->icon : ( $local ? $local->icon : '' );
	$item_desc       = $bbcs_item ? $bbcs_item->description : ( $local ? $local->description : '' );
	$item_tagline    = '';
	$item_highlights = array();
	if ( $bbcs_item && $bbcs_item->tagline !== '' ) {
		$item_tagline    = $bbcs_item->tagline;
		$item_highlights = $bbcs_item->highlights;
	} elseif ( $local && $local->tagline !== '' ) {
		$item_tagline    = $local->tagline;
		$item_highlights = $local->highlights;
	}
	if ( $item_tagline !== '' ) {
		$item_tagline        = (string) apply_filters( 'bbcs_addon_tagline', $item_tagline, $slug );
		$filtered_highlights = apply_filters( 'bbcs_addon_highlights', $item_highlights, $slug );
		if ( is_array( $filtered_highlights ) ) {
			$item_highlights = $filtered_highlights;
		}
	}
	$remote_ver      = $bbcs_item ? $bbcs_item->remote_ver : '';
	$state_class     = $is_installed ? ' bbcs-addon--installed' : ' bbcs-addon--available';
	if ( $is_installed && $is_active ) {
		$state_class .= ' bbcs-addon--active';
	} elseif ( $is_installed ) {
		$state_class .= ' bbcs-addon--inactive';
	}
	if ( $is_broken ) {
		$state_class .= ' bbcs-addon--broken bbcs-addon--attention';
	} elseif ( $is_incompatible ) {
		$state_class .= ' bbcs-addon--incompatible bbcs-addon--attention';
	} elseif ( $has_update ) {
		$state_class .= ' bbcs-addon--update';
	}
	if ( ! $feed_broken ) {
		$state_class .= ' bbcs-addon--price-' . $pricing_mode;
	}
	if ( $activation_locked ) {
		$state_class .= ' bbcs-addon--locked';
	}
	if ( $is_broken ) {
		$status_text  = __( 'Broken', 'botblocker-security' );
		$status_class = 'bbcs-tag--red';
	} elseif ( $is_incompatible ) {
		$status_text  = __( 'Incompatible', 'botblocker-security' );
		$status_class = 'bbcs-tag--red';
	} elseif ( $is_installed && $is_active ) {
		$status_text  = __( 'Active', 'botblocker-security' );
		$status_class = 'bbcs-tag--green';
	} elseif ( $is_installed ) {
		$status_text  = __( 'Installed', 'botblocker-security' );
		$status_class = 'bbcs-tag--blue';
	} else {
		$status_text  = __( 'Available', 'botblocker-security' );
		$status_class = 'bbcs-tag--outline';
	}
?>
	<div class="bbcs-card bbcs-addon<?php echo esc_attr( $state_class ); ?>" data-addon-slug="<?php echo esc_attr($slug); ?>">
		<div class="bbcs-addon-head">
			<span class="bbcs-tile <?php echo $is_active ? 'bbcs-acc-green' : 'bbcs-acc-blue'; ?>">
				<?php if ($item_icon) : ?>
					<img src="<?php echo esc_url($item_icon); ?>" alt="" class="bbcs-tile-img">
				<?php else : ?>
					<svg class="bbcs-ico"><use href="#bbcs-i-puzzle"></use></svg>
				<?php endif; ?>
			</span>
			<div class="bbcs-addon-info">
				<div class="bbcs-addon-title-row">
					<span class="bbcs-addon-name"><?php echo esc_html($item_name); ?></span>
					<span class="bbcs-addon-ver">
						<?php if ($local) : ?>
							v<?php echo esc_html($local->version ?: ''); ?>
							<?php if ($remote_ver && $local->version !== $remote_ver) : ?>
								<span class="bbcs-dim"> <span class="bbcs-arrow" aria-hidden="true">→</span> v<?php echo esc_html($remote_ver); ?></span>
							<?php endif; ?>
						<?php else : ?>
							v<?php echo esc_html($remote_ver ?: ''); ?>
						<?php endif; ?>
					</span>
				</div>
				<?php if ( ! $feed_broken && $pricing_mode === 'freemium' ) : ?>
					<span class="bbcs-price bbcs-price--split" role="img" aria-label="<?php esc_attr_e( 'Pricing: Free with PRO options', 'botblocker-security' ); ?>"><span class="bbcs-price-seg bbcs-price-seg--free" aria-hidden="true"><?php esc_html_e( 'Free', 'botblocker-security' ); ?></span><span class="bbcs-price-seg bbcs-price-seg--pro" aria-hidden="true"><?php esc_html_e( 'PRO', 'botblocker-security' ); ?></span></span>
				<?php elseif ( ! $feed_broken && $pricing_mode === 'whole_pro' ) : ?>
					<span class="bbcs-price bbcs-price--pro" role="img" aria-label="<?php echo esc_attr( sprintf( /* translators: %1$s: license plan name */ __( 'Pricing: %1$s, requires the %1$s plan', 'botblocker-security' ), $pricing_label ) ); ?>"><span aria-hidden="true"><?php echo esc_html( $pricing_label ); ?></span></span>
				<?php elseif ( ! $feed_broken ) : ?>
					<span class="bbcs-price bbcs-price--free" role="img" aria-label="<?php esc_attr_e( 'Pricing: Free', 'botblocker-security' ); ?>"><svg class="bbcs-ico bbcs-ico--xs" aria-hidden="true"><use href="#bbcs-i-check"></use></svg><span aria-hidden="true"><?php esc_html_e( 'Free', 'botblocker-security' ); ?></span></span>
				<?php endif; ?>
			</div>
			<div class="bbcs-addon-head-actions">
				<span class="bbcs-tag bbcs-addon-status <?php echo esc_attr( $status_class ); ?>"><?php echo esc_html( $status_text ); ?></span>
				<?php if ($bbcs_item && $bbcs_item->show_installed) : ?>
					<span class="bbcs-pill bbcs-pill--violet bbcs-pill--pro"><?php esc_html_e('PRO', 'botblocker-security'); ?></span>
				<?php endif; ?>
				<?php if ($has_update) : ?>
					<span class="bbcs-tag bbcs-tag--green bbcs-tag--update"><?php esc_html_e('Update', 'botblocker-security'); ?></span>
				<?php endif; ?>
			</div>
		</div>
		<div class="bbcs-addon-body">
			<?php if ( $item_tagline !== '' ) : ?>
				<div class="bbcs-addon-tagline"><?php echo esc_html( $item_tagline ); ?></div>
				<?php if ( ! empty( $item_highlights ) ) : ?>
					<ul class="bbcs-addon-highlights">
						<?php foreach ( $item_highlights as $bbcs_highlight ) : ?>
							<li><?php echo esc_html( $bbcs_highlight ); ?></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			<?php else : ?>
				<div class="bbcs-addon-desc"><?php echo esc_html( apply_filters( 'bbcs_addon_description', $item_desc, $slug ) ); ?></div>
			<?php endif; ?>
		</div>
		<div class="bbcs-addon-divider"></div>
		<div class="bbcs-addon-footer">
			<div class="bbcs-addon-footer-left"<?php echo (! $is_installed) ? ' style="flex:1;"' : ''; ?>>
				<?php if ($local && $is_installed) : ?>
					<?php if ( $activation_locked ) : ?>
						<div class="bbcs-toggle-wrap bbcs-toggle-wrap--locked">
							<button class="bbcs-toggle bbcs-toggle--locked" role="switch" type="button" aria-checked="false" aria-disabled="true" disabled aria-label="<?php echo esc_attr( sprintf( /* translators: %s: required license plan, e.g. "Requires PRO" */ __( 'Activate (%s)', 'botblocker-security' ), $locked_label ) ); ?>"><span class="bbcs-toggle-knob"><svg class="bbcs-ico" aria-hidden="true"><use href="#bbcs-i-lock"></use></svg></span></button>
							<a class="bbcs-lock-link" href="<?php echo esc_url( $data->urls->cloud_api ); ?>" title="<?php esc_attr_e( 'Get BotBlocker PRO', 'botblocker-security' ); ?>"><?php echo esc_html( $locked_label ); ?></a>
						</div>
					<?php elseif ( $show_toggle ) : ?>
						<form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="bbcs-inline m-0">
							<input type="hidden" name="action" value="bbcs_toggle_addon">
							<input type="hidden" name="slug" value="<?php echo esc_attr($slug); ?>">
							<?php wp_nonce_field('bbcs_toggle_addon', 'bbcs_toggle_addon_nonce'); ?>
							<div class="bbcs-toggle-wrap">
								<button class="bbcs-toggle<?php echo $is_active ? ' is-on' : ''; ?>" role="switch" type="submit" aria-checked="<?php echo $is_active ? 'true' : 'false'; ?>" title="<?php echo $is_active ? esc_attr__('Deactivate', 'botblocker-security') : esc_attr__('Activate', 'botblocker-security'); ?>"><span class="bbcs-toggle-knob"></span></button>
								<span class="bbcs-toggle-label"><?php echo $is_active ? esc_html__('Enabled', 'botblocker-security') : esc_html__('Disabled', 'botblocker-security'); ?></span>
							</div>
						</form>
					<?php endif; ?>
				<?php elseif ($show_install && $bbcs_item) : ?>
					<?php if (! $requires_pro) : ?>
						<form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="bbcs-addon-install-form">
							<input type="hidden" name="action" value="bbcs_install_addon">
							<input type="hidden" name="slug" value="<?php echo esc_attr($slug); ?>">
							<input type="hidden" name="url" value="<?php echo esc_attr($bbcs_item->url); ?>">
							<?php wp_nonce_field('bbcs_install_addon', 'bbcs_install_addon_nonce'); ?>
							<button class="bbcs-btn bbcs-btn--icon bbcs-btn--full" type="submit"><?php esc_html_e('Install', 'botblocker-security'); ?></button>
						</form>
					<?php else : ?>
						<a href="<?php echo esc_url($data->urls->cloud_api); ?>" class="bbcs-btn bbcs-btn--icon bbcs-btn--full" title="<?php esc_attr_e('Get BotBlocker PRO', 'botblocker-security'); ?>"><?php echo esc_html( sprintf( /* translators: %s: license plan name */ __( 'Requires %s', 'botblocker-security' ), $pricing_label ) ); ?></a>
					<?php endif; ?>
				<?php endif; ?>
			</div>
			<div class="bbcs-addon-footer-right">
				<?php if ($local && $is_installed) : ?>
					<?php if ($is_broken && $bbcs_item && $bbcs_item->url !== '' && ! $local_mode) : ?>
						<form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="bbcs-inline m-0">
							<input type="hidden" name="action" value="bbcs_update_addon">
							<input type="hidden" name="slug" value="<?php echo esc_attr($slug); ?>">
							<input type="hidden" name="url" value="<?php echo esc_attr($bbcs_item->url); ?>">
							<input type="hidden" name="requires_core" value="<?php echo esc_attr($bbcs_item->requires_core); ?>">
							<?php wp_nonce_field('bbcs_update_addon', 'bbcs_update_addon_nonce'); ?>
							<button type="submit" class="bbcs-btn bbcs-btn--icon bbcs-addon-reinstall"><?php esc_html_e('Reinstall', 'botblocker-security'); ?></button>
						</form>
					<?php elseif ($is_broken) : ?>
						<button class="bbcs-btn bbcs-btn--icon" disabled><?php esc_html_e('Broken', 'botblocker-security'); ?></button>
					<?php elseif ($is_incompatible) : ?>
						<button class="bbcs-btn bbcs-btn--icon" disabled><?php esc_html_e('Incompatible', 'botblocker-security'); ?></button>
					<?php else : ?>
						<?php if ($has_update) : ?>
							<form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="bbcs-inline m-0">
								<input type="hidden" name="action" value="bbcs_update_addon">
								<input type="hidden" name="slug" value="<?php echo esc_attr($slug); ?>">
								<input type="hidden" name="url" value="<?php echo esc_attr($bbcs_item ? $bbcs_item->url : $local->update_url); ?>">
								<input type="hidden" name="requires_core" value="<?php echo esc_attr($bbcs_item ? $bbcs_item->requires_core : $local->update_requires_core); ?>">
								<?php wp_nonce_field('bbcs_update_addon', 'bbcs_update_addon_nonce'); ?>
								<button type="submit" class="bbcs-btn bbcs-btn--icon" title="<?php esc_attr_e('Update', 'botblocker-security'); ?>"><svg class="bbcs-ico bbcs-ico--sm"><use href="#bbcs-i-refresh"></use></svg></button>
							</form>
						<?php endif; ?>

						<?php if ($settings_link) : ?>
							<a href="<?php echo esc_url($settings_link); ?>" class="bbcs-btn bbcs-btn--icon" title="<?php esc_attr_e('Settings', 'botblocker-security'); ?>"><svg class="bbcs-ico bbcs-ico--sm"><use href="#bbcs-i-gear"></use></svg></a>
						<?php endif; ?>

						<form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="bbcs-inline m-0" data-bbcs-confirm="<?php echo esc_attr__('Are you sure you want to delete this add-on?', 'botblocker-security'); ?>">
							<input type="hidden" name="action" value="bbcs_delete_addon">
							<input type="hidden" name="slug" value="<?php echo esc_attr($slug); ?>">
							<?php wp_nonce_field('bbcs_delete_addon', 'bbcs_delete_addon_nonce'); ?>
							<button type="submit" class="bbcs-btn bbcs-btn--icon bbcs-btn--danger" title="<?php esc_attr_e('Delete', 'botblocker-security'); ?>"<?php echo $local_mode ? ' disabled' : ''; ?>><svg class="bbcs-ico bbcs-ico--sm"><use href="#bbcs-i-trash"></use></svg></button>
						</form>
					<?php endif; ?>
				<?php elseif ($settings_link) : ?>
					<a href="<?php echo esc_url($settings_link); ?>" class="bbcs-btn bbcs-btn--icon" title="<?php esc_attr_e('Settings', 'botblocker-security'); ?>"><svg class="bbcs-ico bbcs-ico--sm"><use href="#bbcs-i-gear"></use></svg></a>
				<?php endif; ?>
			</div>
		</div>
	</div>
<?php
};
