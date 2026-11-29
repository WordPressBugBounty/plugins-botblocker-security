<?php
declare(strict_types=1);
if ( ! defined( 'ABSPATH' ) ) {
	exit; }

class BotBlockerAjaxIpv4Rules {
	use BotBlockerAjaxIpRulesTrait;

	protected static function getRuleListName(): string {
		return BotBlockerAuditEvents::RULE_LIST_IPV4;
	}

	protected static function getTableName(): string {
		return 'bbcs_ipv4rules';
	}

	protected static function getIpVersionLabel(): string {
		return 'IPv4';
	}

	protected static function encodeIpForStorage( string $ip ): string {
		$numeric = BotBlockerIp::toNumeric( $ip );
		return (string) $numeric;
	}

	protected static function getOverlapPlaceholder(): string {
		return '%d';
	}

	protected static function decodeImportedIpField( $value ) {
		if ( is_int( $value ) || ( is_string( $value ) && is_numeric( $value ) ) ) {
			return intval( $value );
		}
		if ( is_string( $value ) && filter_var( $value, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 ) !== false ) {
			return BotBlockerIp::toNumeric( $value );
		}
		return intval( $value );
	}
}
