<?php

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return static function (Botblocker_AddonsViewModel $data, bool $isActive): void {
	$render_card = require BOTBLOCKER_DIR . 'admin/templates/addons/marketplace-card.php';
	$render_group = static function ( string $id, string $title ): void {
		?>
		<h3 class="bbcs-addon-group" id="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $title ); ?></h3>
		<?php
	};
?>
	<?php if (! empty($data->market_lazy)) : ?>
		<div class="bbcs-market-notice" id="bbcs-market-notice" hidden></div>
	<?php endif; ?>
	<div class="bbcs-addon-legend" aria-label="<?php esc_attr_e( 'Add-on pricing legend', 'botblocker-security' ); ?>">
		<span class="bbcs-addon-legend-item"><span class="bbcs-price bbcs-price--free"><svg class="bbcs-ico bbcs-ico--xs" aria-hidden="true"><use href="#bbcs-i-check"></use></svg><?php esc_html_e( 'Free', 'botblocker-security' ); ?></span> <?php esc_html_e( 'All features free', 'botblocker-security' ); ?></span>
		<span class="bbcs-addon-legend-item"><span class="bbcs-price bbcs-price--split"><span class="bbcs-price-seg bbcs-price-seg--free"><?php esc_html_e( 'Free', 'botblocker-security' ); ?></span><span class="bbcs-price-seg bbcs-price-seg--pro"><?php esc_html_e( 'PRO', 'botblocker-security' ); ?></span></span> <?php esc_html_e( 'Core free, marked options need PRO', 'botblocker-security' ); ?></span>
		<span class="bbcs-addon-legend-item"><span class="bbcs-price bbcs-price--pro"><?php esc_html_e( 'PRO', 'botblocker-security' ); ?></span> <?php esc_html_e( 'Requires PRO', 'botblocker-security' ); ?></span>
	</div>
	<div class="bbcs-grid bbcs-grid--3" id="bbcs-market-grid"<?php echo ! empty($data->market_lazy) ? ' data-bbcs-market-lazy="1"' : ''; ?>>
		<?php if (! empty($data->market_lazy)) : ?>
			<?php
			if ( ! empty( $data->marketplace_installed_cards ) ) {
				$render_group( 'bbcs-addon-group-installed', __( 'Installed', 'botblocker-security' ) );
			}
			?>
			<?php foreach ($data->marketplace_installed_cards as $bbcs_card) : ?>
				<?php
				$slug      = $bbcs_card->slug;
				$bbcs_item = isset($data->marketBySlug[$slug]) ? $data->marketBySlug[$slug] : null;
				$local     = isset($data->addons[$slug]) ? $data->addons[$slug] : null;
				$render_card($data, $slug, $bbcs_item, $local);
				?>
			<?php endforeach; ?>
			<?php $render_group( 'bbcs-addon-group-available', __( 'Available', 'botblocker-security' ) ); ?>
			<?php for ($i = 0; $i < 6; $i++) : ?>
				<div class="bbcs-card bbcs-addon bbcs-addon-skeleton"<?php echo 0 === $i ? ' id="bbcs-market-catalog-pending"' : ''; ?> aria-hidden="true">
					<div class="bbcs-addon-head">
						<span class="bbcs-tile bbcs-skel-tile"></span>
						<div class="bbcs-addon-info">
							<div class="bbcs-skel-line bbcs-skel-line--name"></div>
							<div class="bbcs-skel-line bbcs-skel-line--ver"></div>
						</div>
					</div>
					<div class="bbcs-addon-body">
						<div class="bbcs-skel-line bbcs-skel-line--desc"></div>
						<div class="bbcs-skel-line bbcs-skel-line--desc-short"></div>
					</div>
					<div class="bbcs-addon-divider"></div>
					<div class="bbcs-addon-footer">
						<div class="bbcs-skel-line bbcs-skel-line--btn"></div>
					</div>
				</div>
			<?php endfor; ?>
			<span class="bbcs-sr-only" aria-live="polite"><?php esc_html_e('Loading add-on catalog…', 'botblocker-security'); ?></span>
		<?php else : ?>
			<?php
			if ( ! empty( $data->marketplace_installed_cards ) ) {
				$render_group( 'bbcs-addon-group-installed', __( 'Installed', 'botblocker-security' ) );
			}
			foreach ($data->marketplace_installed_cards as $bbcs_card) :
				$slug  = $bbcs_card->slug;
				$bbcs_item = isset($data->marketBySlug[$slug]) ? $data->marketBySlug[$slug] : null;
				$local     = isset($data->addons[$slug]) ? $data->addons[$slug] : null;
				$render_card($data, $slug, $bbcs_item, $local);
			endforeach;

			if ( ! empty( $data->marketplace_available_cards ) ) {
				$render_group( 'bbcs-addon-group-available', __( 'Available', 'botblocker-security' ) );
			}
			foreach ($data->marketplace_available_cards as $bbcs_card) :
				$slug  = $bbcs_card->slug;
				$bbcs_item = isset($data->marketBySlug[$slug]) ? $data->marketBySlug[$slug] : null;
				$render_card($data, $slug, $bbcs_item, null);
			endforeach;
			?>
		<?php endif; ?>
	</div>
	<?php
};
