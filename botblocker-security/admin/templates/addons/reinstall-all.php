<?php
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( $data->addons_local_mode || ! $data->reinstall_needed || ! current_user_can( BotBlockerMultisite::canManage() ) ) {
	return;
}
?>
<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="bbcs-inline m-0">
	<input type="hidden" name="action" value="bbcs_update_addon">
	<input type="hidden" name="bbcs_reinstall_all" value="1">
	<?php wp_nonce_field( 'bbcs_update_addon', 'bbcs_update_addon_nonce' ); ?>
	<button type="submit" class="bbcs-btn bbcs-btn--pri"><svg class="bbcs-ico bbcs-ico--sm"><use href="#bbcs-i-reinstall"></use></svg><?php esc_html_e( 'Reinstall broken', 'botblocker-security' ); ?></button>
</form>
