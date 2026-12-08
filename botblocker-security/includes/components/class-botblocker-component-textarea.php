<?php
declare(strict_types=1);

namespace BotBlocker\Component;

use BotBlockerAddons;
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Textarea extends Base {
	protected $name = '';
	protected $id = '';
	protected $value = '';
	protected $input_class = '';
	protected $rows;
	protected $placeholder = '';
	protected $required = false;
	protected $disabled = false;
	protected $readonly = false;
	protected $label = '';
	protected $tooltip = '';
	protected $after = '';

	public function withName( string $name ): self {
		$this->name = $name;
		return $this;
	}

	public function withId( $id ): self {
		$this->id = $id;
		return $this;
	}

	public function withValue( $value ): self {
		$this->value = $value;
		return $this;
	}

	public function withInputClass( string $input_class ): self {
		$this->input_class = $input_class;
		return $this;
	}

	public function withRows( $rows ): self {
		$this->rows = $rows;
		return $this;
	}

	public function withPlaceholder( string $placeholder ): self {
		$this->placeholder = $placeholder;
		return $this;
	}

	public function withRequired( bool $required ): self {
		$this->required = $required;
		return $this;
	}

	public function withDisabled( bool $disabled ): self {
		$this->disabled = $disabled;
		return $this;
	}

	public function withReadonly( bool $readonly ): self {
		$this->readonly = $readonly;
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

	public function withAfter( $after ): self {
		$this->after = $after;
		return $this;
	}

	public function toHtmlAttrs(): array {
		$attrs = array(
			'name'        => $this->name,
			'id'          => $this->id,
			'rows'        => $this->rows,
			'placeholder' => $this->placeholder !== '' ? $this->placeholder : null,
			'required'    => $this->required,
			'disabled'    => $this->disabled,
			'readonly'    => $this->readonly,
		);
		return array_merge(
			array_filter( $attrs, function ( $v ) { return $v !== null; } ),
			parent::toHtmlAttrs()
		);
	}

	public function cssClasses( string $base = '' ): array {
		return array_merge(
			parent::cssClasses( $base ),
			$this->class !== '' ? array( $this->class ) : array()
		);
	}

	public function render( bool $return = false ): string {
		$gated_tier = '';
		if ( class_exists( 'BotBlockerAddons' ) ) {
			$gated_tier = BotBlockerAddons::isGatedField( $this->name );
		}
		if ( $gated_tier !== '' ) {
			$this->disabled = true;
			$stored         = BotBlockerAddons::storedValue( $this->name );
			if ( is_array( $stored ) ) {
				$this->value = implode( "\n", $stored );
			} elseif ( is_scalar( $stored ) ) {
				$this->value = (string) $stored;
			}
		}
		$attrs = $this->toHtmlAttrs();
		if ( $gated_tier !== '' ) {
			$attrs['title'] = BotBlockerAddons::gatedTierLabel( $gated_tier );
		}
		$attrs['class'] = self::classes( array( 'bbcs-input', 'bbcs-input--textarea', $this->input_class ) );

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

		$html .= '<div class="bbcs-field-box bbcs-field-box--textarea">';
		$html .= '<textarea' . self::attrs( $attrs ) . '>' . self::escape( $this->value ) . '</textarea>';
		$html .= self::content( $this->after );
		$html .= '</div>';
		$html .= '</div>';

		return self::output( $html, $return );
	}
}
