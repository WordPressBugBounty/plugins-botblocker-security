<?php
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Botblocker_AddonMarketItemData {
	/** @var string */
	public $name;
	/** @var string */
	public $slug;
	/** @var string */
	public $icon;
	/** @var string */
	public $remote_ver;
	/** @var string */
	public $description;
	/** @var string */
	public $url;
	/** @var string */
	public $requires_core;
	/** @var bool */
	public $is_active;
	/** @var bool */
	public $show_installed;
	/** @var bool */
	public $is_incompatible;
	/** @var bool */
	public $is_installed;
	public $is_broken;
	/** @var string */
	public $license_mode;
	/** @var string */
	public $license_tier;
	/** @var string */
	public $tagline;
	/** @var string[] */
	public $highlights;

	public function __construct( array $raw ) {
		$this->name           = (string) ( $raw['name'] ?? $raw['slug'] ?? '' );
		$this->slug           = (string) ( $raw['slug'] ?? '' );
		$this->icon           = (string) ( $raw['icon'] ?? '' );
		$this->remote_ver     = (string) ( $raw['remote_ver'] ?? '' );
		$this->description    = (string) ( $raw['description'] ?? '' );
		$this->url            = (string) ( $raw['url'] ?? '' );
		$this->requires_core  = (string) ( $raw['requires_core'] ?? '' );
		$this->is_active      = (bool) ( $raw['is_active'] ?? false );
		$this->show_installed = (bool) ( $raw['show_installed'] ?? false );
		$this->is_incompatible = (bool) ( $raw['is_incompatible'] ?? false );
		$this->is_installed    = (bool) ( $raw['is_installed'] ?? false );
		$license              = BotBlockerAddons::normalizeLicense( $raw, $this->slug );
		$this->is_broken       = ! $this->is_installed && $license === null;
		$this->license_mode    = $license['mode'] ?? '';
		$this->license_tier    = $license['tier'] ?? '';
		$this->tagline         = self::cardTagline( $raw );
		$this->highlights      = self::cardHighlights( $raw );
	}

	public static function cardTagline( array $raw ): string {
		if ( isset( $raw['ui']['tagline'] ) && is_scalar( $raw['ui']['tagline'] ) ) {
			return trim( (string) $raw['ui']['tagline'] );
		}
		return '';
	}

	public static function cardHighlights( array $raw ): array {
		$highlights = array();
		if ( ! isset( $raw['ui']['highlights'] ) || ! is_array( $raw['ui']['highlights'] ) ) {
			return $highlights;
		}
		foreach ( $raw['ui']['highlights'] as $highlight ) {
			if ( ! is_scalar( $highlight ) ) {
				continue;
			}
			$highlight = trim( (string) $highlight );
			if ( $highlight !== '' ) {
				$highlights[] = $highlight;
			}
		}
		return $highlights;
	}
}
