<?php
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return static function ( Botblocker_Addons_View $view, Botblocker_Layout_View $layout ): void {
	$layout->icons_sprite();
	$data = $view->getData();
	$is_addon_tab = isset( $data->addon_tabs[ $data->active_tab_id ] );
	?>
<div class="bbcs-app">

	<?php $layout->header(); ?>

	<div class="bbcs-content">
			<div class="bbcs-wrap">

				<section class="bbcs-page" data-page="addons">
					<div class="bbcs-pagehead">
						<div data-bbcs-pagehead-for="Marketplace"<?php echo $is_addon_tab ? ' hidden' : ''; ?>><div class="bbcs-pagehead-title"><?php esc_html_e( 'Addons', 'botblocker-security' ); ?></div><div class="bbcs-pagehead-sub"><?php esc_html_e( 'Modules that enhance BotBlocker', 'botblocker-security' ); ?></div><a class="bbcs-link bbcs-pagehead-doc" href="<?php echo esc_url( BotBlockerDocs::page( 'addons' ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Read the documentation', 'botblocker-security' ); ?> &#8599;</a></div>
						<?php foreach ( $data->addon_tabs as $slug => $addon ) : ?>
						<div data-bbcs-pagehead-for="<?php echo esc_attr( $slug ); ?>"<?php echo $slug === $data->active_tab_id ? '' : ' hidden'; ?>><div class="bbcs-pagehead-title"><?php echo esc_html( $addon->name ); ?></div><div class="bbcs-pagehead-sub"><?php esc_html_e( 'Add-on settings', 'botblocker-security' ); ?></div><a class="bbcs-link bbcs-pagehead-doc" href="<?php echo esc_url( BotBlockerDocs::page( 'addon-' . preg_replace( '/^bbcs-/', '', (string) $slug ) ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Read the documentation', 'botblocker-security' ); ?> &#8599;</a></div>
						<?php endforeach; ?>
						<div class="bbcs-pagehead-actions">
							<?php foreach ( $data->addon_tabs as $slug => $addon ) : ?>
							<div class="bbcs-pagehead-actions" data-bbcs-pagehead-for="<?php echo esc_attr( $slug ); ?>"<?php echo $slug === $data->active_tab_id ? '' : ' hidden'; ?>>
								<button class="bbcs-btn" type="button" data-bbcs-back-to-marketplace>
									<svg class="bbcs-ico bbcs-ico--sm"><use href="#bbcs-i-arrowL"></use></svg>
									<?php esc_html_e( 'Back to Marketplace', 'botblocker-security' ); ?>
								</button>
								<span class="bbcs-unsaved-label" data-bbcs-unsaved-for="<?php echo esc_attr( 'bbcs-addon-form-' . $slug ); ?>" style="display:none"><?php echo esc_html( _x( 'Not saved!', 'unsaved changes indicator', 'botblocker-security' ) ); ?></span>
								<button class="bbcs-btn bbcs-btn--pri" type="submit" name="save_settings" form="<?php echo esc_attr( 'bbcs-addon-form-' . $slug ); ?>"><svg class="bbcs-ico bbcs-ico--sm"><use href="#bbcs-i-check"></use></svg><?php esc_html_e( 'Save', 'botblocker-security' ); ?></button>
							</div>
							<?php endforeach; ?>
							<button class="bbcs-btn" id="bbcs-toggle-upload"<?php echo $data->addons_local_mode ? ' disabled' : ''; ?>><svg class="bbcs-ico bbcs-ico--sm"><use href="#bbcs-i-upload"></use></svg><?php esc_html_e( 'Upload ZIP', 'botblocker-security' ); ?></button>
							<?php require BOTBLOCKER_DIR . 'admin/templates/addons/reinstall-all.php'; ?>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="bbcs-inline m-0">
								<input type="hidden" name="action" value="bbcs_update_all_addons">
								<?php wp_nonce_field( 'bbcs_update_all_addons', 'bbcs_update_all_addons_nonce' ); ?>
								<button type="submit" class="bbcs-btn bbcs-btn--pri" id="bbcs-update-all"<?php echo $view->updates_count() > 0 ? '' : ' hidden'; ?>><svg class="bbcs-ico bbcs-ico--sm"><use href="#bbcs-i-refresh"></use></svg><?php echo esc_html( sprintf( /* translators: %d: number of available addon updates */ __( 'Update All (%d)', 'botblocker-security' ), $view->updates_count() ) ); ?></button>
							</form>
						</div>
					</div>
					<?php $view->addons_content(); ?>
				</section>

			</div>
	</div>
	<?php $layout->command_palette(); ?>
</div>
<?php
};
