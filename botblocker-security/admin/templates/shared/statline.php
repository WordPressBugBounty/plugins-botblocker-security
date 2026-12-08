<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use BotBlocker\Component\Base;

return static function ( string $label, int $checked, bool $disabled = false, string $tooltip = '', string $color_class = '', string $action = '', string $setting = '', bool $pro_badge = false, string $warning_badge = '', string $settings_link = '', bool $addon_badge = false, bool $soft_disabled = false ): string {
	$on         = $checked ? ' is-on' : '';
	$color_cls  = $color_class !== '' ? ' ' . $color_class : '';
	$dis        = $disabled ? ' disabled' : '';
	$soft       = $soft_disabled ? ' aria-disabled="true"' : '';
	$lock_cls   = $soft_disabled ? ' bbcs-toggle--locked' : '';
	$aria       = $checked ? 'true' : 'false';
	$data_attrs = $action !== '' ? ' data-bbcs-toggle="1" data-action="' . esc_attr( $action ) . '" data-setting="' . esc_attr( $setting ) . '" data-value="' . (int) $checked . '"' : '';
	$tip_html   = $tooltip !== '' ? Base::help( $tooltip, BotBlockerDocs::url( $setting ) ) : '';
	$badge_html = $pro_badge ? ' <span class="bbcs-pill bbcs-pill--violet bbcs-pill--pro">' . esc_html__( 'PRO', 'botblocker-security' ) . '</span>' : '';
	$addon_html = $addon_badge ? ' <span class="bbcs-pill bbcs-pill--addon bbcs-pill--pro">' . esc_html__( 'Add-on', 'botblocker-security' ) . '</span>' : '';
	$warn_html  = $warning_badge !== '' ? ' <span class="bbcs-pill bbcs-pill--amber bbcs-pill--pro">' . esc_html( $warning_badge ) . '</span>' : '';
	
	$settings_html = '';
	if ( $settings_link !== '' ) {
		$settings_html = ' <a class="bbcs-dim bbcs-pointer" href="' . esc_url( $settings_link ) . '" style="display:inline-flex; align-items:center; margin-inline-start:var(--bbcs-sp-1);" title="' . esc_attr__( 'Settings', 'botblocker-security' ) . '">'
			. '<svg class="bbcs-ico bbcs-ico--sm"><use href="#bbcs-i-gear"></use></svg>'
			. '</a>';
	}

	return '<div class="bbcs-statline">'
		. '<button type="button" class="bbcs-toggle' . $color_cls . $on . $lock_cls . '" role="switch" aria-checked="' . $aria . '" aria-label="' . esc_attr( $label ) . '"' . $dis . $soft . $data_attrs . '><span class="bbcs-toggle-knob"></span></button>'
		. '<span class="bbcs-statline-label">' . esc_html( $label ) . '</span>'
		. $badge_html
		. $addon_html
		. $warn_html
		. $settings_html
		. $tip_html
		. '</div>';
};
