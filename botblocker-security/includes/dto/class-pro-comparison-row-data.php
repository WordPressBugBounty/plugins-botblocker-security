<?php
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Botblocker_ProComparisonRowData {
	/** @var string */
	public $feature;
	/** @var bool */
	public $free;
	/** @var bool */
	public $pro;
	/** @var string */
	public $tier_label;

	public function __construct( string $feature, bool $free, bool $pro, string $tier_label = '' ) {
		$this->feature    = $feature;
		$this->free       = $free;
		$this->pro        = $pro;
		$this->tier_label = $tier_label;
	}
}
