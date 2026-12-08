<?php
declare(strict_types=1);

namespace BotBlocker\Component;

use BotBlockerAddons;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CustomSelect - Renders the bbcs-select custom dropdown used in settings tabs.
 *
 * Generates the trigger + dropdown menu + hidden input, wrapped in a bbcs-field with label and optional tooltip.
 * JS interactivity is handled by bbcs-multipage.js which binds to the .bbcs-select DOM structure.
 */
final class CustomSelect extends Base {

	/** @var string Input name attribute. */
	private $name = '';

	/** @var string Selected option value. */
	private $value = '';

	/** @var array<string, string|array{label: string, disabled?: bool}> Options as value => label pairs; an option may also be an array with a "disabled" flag. */
	private $options = array();

	/** @var string Field label text (already translated). */
	private $label = '';

	/** @var string Tooltip text (already translated). */
	private $tooltip = '';

	/** @var string Optional field description shown below the control. */
	private $description = '';

	/** @var bool Whether the field is disabled. */
	private $disabled = false;

	public function withName( string $name ): self {
		$this->name = $name;
		return $this;
	}

	public function withValue( $value ): self {
		$this->value = $value;
		return $this;
	}

	/**
	 * @param array<string, string|array{label: string, disabled?: bool}> $options Value => Label map. An option value may map to an array with "label" and optional "disabled" keys.
	 */
	public function withOptions( array $options ): self {
		$this->options = $options;
		return $this;
	}

	public function withLabel( string $label ): self {
		$this->label = $label;
		return $this;
	}

	public function withTooltip( string $tooltip ): self {
		$this->tooltip = $tooltip;
		return $this;
	}

	public function withDocLink( string $url ): self {
		$this->doc_url = $url;
		return $this;
	}

	public function withDescription( string $description ): self {
		$this->description = $description;
		return $this;
	}

	public function withDisabled( bool $disabled = true ): self {
		$this->disabled = $disabled;
		return $this;
	}

	/**
	 * Resolve an option entry to its label and disabled state.
	 *
	 * @param string|array $opt Option value from the options map.
	 * @return array{label: string, disabled: bool}
	 */
	private static function option( $opt ): array {
		if ( is_array( $opt ) ) {
			return array(
				'label'    => isset( $opt['label'] ) ? (string) $opt['label'] : '',
				'disabled' => ! empty( $opt['disabled'] ),
			);
		}
		return array(
			'label'    => (string) $opt,
			'disabled' => false,
		);
	}

	public function render( bool $return = false ): string {
		$gated_tier = '';
		$disabled = $this->disabled;
		$value = $this->value;
		if ( class_exists( 'BotBlockerAddons' ) ) {
			$gated_tier = BotBlockerAddons::isGatedField( $this->name );
		}
		if ( $gated_tier !== '' ) {
			$disabled = true;
			$stored = BotBlockerAddons::storedValue( $this->name );
			if ( is_scalar( $stored ) ) {
				$value = (string) $stored;
			}
		}
		$html = '<div class="bbcs-field"' . $this->anchor_attr() . '>';

		if ( $this->label !== '' || $gated_tier !== '' ) {
			$html .= '<div class="bbcs-field-label">';
			if ( $this->label !== '' ) {
				$html .= '<span>' . self::escape( $this->label ) . '</span>';
			}
			if ( $gated_tier !== '' ) {
				$html .= ' <span class="bbcs-pill bbcs-pill--pro">' . self::escape( BotBlockerAddons::gatedTierLabel( $gated_tier ) ) . '</span>';
			}
			$html .= self::help( $this->tooltip, $this->doc_url );
			$html .= '</div>';
		}

		$selected_label = $value;
		if ( isset( $this->options[ $value ] ) ) {
			$selected_label = self::option( $this->options[ $value ] )['label'];
		}
		$select_class = 'bbcs-select';
		$input_disabled = '';
		if ( $disabled ) {
			$select_class .= ' is-disabled';
			$input_disabled = ' disabled';
		}

		$html .= '<div class="' . $select_class . '">';
		$html .= '<div class="bbcs-select-trigger">';

		$html .= '<span class="bbcs-select-value">' . self::escape( $selected_label ) . '</span>';
		$html .= '<span class="bbcs-select-caret">' . self::svg_icon( 'chevron', 'sm' ) . '</span>';
		$html .= '</div>';

		$html .= '<div class="bbcs-select-menu">';
		foreach ( $this->options as $val => $entry ) {
			$opt            = self::option( $entry );
			$selected_class = (string) $val === $value ? ' is-sel' : '';
			$disabled_class = $opt['disabled'] ? ' is-disabled' : '';
			$html .= '<div class="bbcs-select-opt' . $selected_class . $disabled_class . '" data-value="' . self::escape( $val, 'attr' ) . '"'
				. ( $opt['disabled'] ? ' data-disabled="1"' : '' )
				. '>'
				. self::escape( $opt['label'] )
				. '</div>';
		}
		$html .= '</div>';
		$html .= '</div>';

		$html .= '<input type="hidden" name="' . self::escape( $this->name, 'attr' ) . '" value="' . self::escape( $value, 'attr' ) . '"'
			. $input_disabled
			. '>';

		if ( $this->description !== '' ) {
			$html .= '<div class="bbcs-field-desc">' . self::escape( $this->description ) . '</div>';
		}

		$html .= '</div>';

		return self::output( $html, $return );
	}
}
