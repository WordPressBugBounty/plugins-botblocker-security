<?php
declare(strict_types=1);
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function bbcs_migration_2_15_0(): bool {
	bbcs_migration_2_15_0_add_expires();
	bbcs_migration_2_15_0_drop_rule();
	if ( class_exists( 'BotBlockerFileRenderer' ) && method_exists( 'BotBlockerFileRenderer', 'renderCountries' ) ) {
		BotBlockerFileRenderer::renderCountries();
		if ( class_exists( 'BotBlockerCache' ) ) {
			BotBlockerCache::clearFileCache();
		}
	}
	return true;
}

function bbcs_migration_2_15_0_add_expires(): void {
	global $wpdb;
	if ( empty( $wpdb->bbcs_countries ) ) {
		return;
	}
	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	if ( ! $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $wpdb->bbcs_countries ) ) ) ) {
		return;
	}
	if ( ! empty( $wpdb->get_col( "SHOW COLUMNS FROM `{$wpdb->bbcs_countries}` LIKE 'expires'" ) ) ) {
		return;
	}
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange
	$wpdb->query( $wpdb->prepare( "ALTER TABLE `{$wpdb->bbcs_countries}` ADD COLUMN `expires` BIGINT NOT NULL DEFAULT %d", BOTBLOCKER_EXP_INF ) );
	// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
}

function bbcs_migration_2_15_0_drop_rule(): void {
	global $wpdb;
	if ( empty( $wpdb->bbcs_countries ) ) {
		return;
	}
	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	if ( ! $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $wpdb->bbcs_countries ) ) ) ) {
		return;
	}
	if ( empty( $wpdb->get_col( "SHOW COLUMNS FROM `{$wpdb->bbcs_countries}` LIKE 'rule'" ) ) ) {
		return;
	}
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange
	$wpdb->query( "ALTER TABLE `{$wpdb->bbcs_countries}` DROP COLUMN `rule`" );
	// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
}
