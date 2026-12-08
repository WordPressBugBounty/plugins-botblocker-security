<?php
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'bbcs_wp_ability_addon_slug' ) ) {

	function bbcs_wp_ability_addon_slug( $input ) {
		if ( ! is_array( $input ) || ! isset( $input['slug'] ) || ! is_scalar( $input['slug'] ) ) {
			return new WP_Error( 'ability_invalid_input', __( 'An add-on slug is required.', 'botblocker-security' ) );
		}
		$slug = sanitize_key( (string) $input['slug'] );
		if ( '' === $slug ) {
			return new WP_Error( 'ability_invalid_input', __( 'An add-on slug is required.', 'botblocker-security' ) );
		}
		return $slug;
	}

	function bbcs_wp_ability_addon_installed( string $slug ): array {
		if ( ! class_exists( 'BotBlockerAddons' ) ) {
			return array();
		}
		$addons = BotBlockerAddons::scanAll();
		if ( ! is_array( $addons ) || ! isset( $addons[ $slug ] ) || ! is_array( $addons[ $slug ] ) ) {
			return array();
		}
		return $addons[ $slug ];
	}

	function bbcs_wp_ability_addon_market_item( string $slug ): array {
		if ( ! class_exists( 'BotBlockerAddonsMarket' ) && defined( 'BOTBLOCKER_DIR' ) ) {
			$market_file = BOTBLOCKER_DIR . 'includes/class-botblocker-addons-market.php';
			if ( is_readable( $market_file ) ) {
				require_once $market_file;
			}
		}
		if ( ! class_exists( 'BotBlockerAddonsMarket' ) ) {
			return array();
		}
		$market = BotBlockerAddonsMarket::load();
		if ( ! is_array( $market ) ) {
			return array();
		}
		foreach ( $market as $item ) {
			if ( is_array( $item ) && BotBlockerAddonsMarket::itemSlug( $item ) === $slug ) {
				return $item;
			}
		}
		return array();
	}

	function bbcs_wp_ability_addon_refresh_market(): void {
		if ( ! class_exists( 'BotBlockerAddonsMarket' ) ) {
			return;
		}
		BotBlockerAddonsMarket::flushCache();
		try {
			BotBlockerAddonsMarket::refreshAvailableUpdates( true );
		} catch ( Throwable $bbcs_error ) {
			unset( $bbcs_error );
		}
	}

	function bbcs_wp_ability_addon_refresh_snapshot(): void {
		if ( ! class_exists( 'BotBlockerFileRenderer' ) && defined( 'BOTBLOCKER_DIR' ) ) {
			$renderer = BOTBLOCKER_DIR . 'includes/cache/class-botblocker-file-renderer.php';
			if ( is_readable( $renderer ) ) {
				require_once $renderer;
			}
		}
		if ( class_exists( 'BotBlockerFileRenderer' ) ) {
			BotBlockerFileRenderer::renderAddons();
		}
	}

	function bbcs_wp_ability_addon_file_classes(): bool {
		if ( class_exists( 'BotBlockerAddonFiles' ) ) {
			return true;
		}
		if ( defined( 'BOTBLOCKER_DIR' ) ) {
			$files = BOTBLOCKER_DIR . 'includes/hook/class-botblocker-addon-files.php';
			if ( is_readable( $files ) ) {
				require_once $files;
			}
		}
		return class_exists( 'BotBlockerAddonFiles' );
	}

	function bbcs_wp_ability_execute_list_addon_catalog( $input = null ) {
		$guard = bbcs_wp_ability_guard( 'botblocker/list-addon-catalog', $input );
		if ( is_wp_error( $guard ) ) {
			return $guard;
		}
		if ( ! class_exists( 'BotBlockerAddons' ) ) {
			return new WP_Error( 'ability_unavailable', __( 'The add-on manager is not available.', 'botblocker-security' ) );
		}
		if ( ! class_exists( 'BotBlockerAddonsMarket' ) && defined( 'BOTBLOCKER_DIR' ) ) {
			$market_file = BOTBLOCKER_DIR . 'includes/class-botblocker-addons-market.php';
			if ( is_readable( $market_file ) ) {
				require_once $market_file;
			}
		}
		if ( ! class_exists( 'BotBlockerAddonsMarket' ) ) {
			return new WP_Error( 'ability_unavailable', __( 'The add-on catalog is not available.', 'botblocker-security' ) );
		}

		$query          = bbcs_ability_input_string( $input, 'query', '' );
		$installed_only = bbcs_wp_ability_input_bool( $input, 'installed_only', false );
		$updates_only   = bbcs_wp_ability_input_bool( $input, 'updates_only', false );
		$limit          = bbcs_wp_ability_input_int( $input, 'limit', 50 );
		$limit          = max( 1, min( 200, $limit ) );
		$offset         = max( 0, bbcs_wp_ability_input_int( $input, 'offset', 0 ) );

		$core_version = defined( 'BOTBLOCKER_VERSION' ) ? (string) BOTBLOCKER_VERSION : '';
		$market       = BotBlockerAddonsMarket::load();
		$installed    = BotBlockerAddons::scanAll();
		$installed    = is_array( $installed ) ? $installed : array();
		$rows         = array();

		foreach ( (array) $market as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}
			$slug = BotBlockerAddonsMarket::itemSlug( $item );
			if ( '' === $slug ) {
				continue;
			}
			$requires_core     = isset( $item['requires_core'] ) ? (string) $item['requires_core'] : '';
			$remote_version    = isset( $item['version'] ) ? (string) $item['version'] : '';
			$is_installed      = isset( $installed[ $slug ] );
			$installed_version = $is_installed && isset( $installed[ $slug ]['version'] ) ? (string) $installed[ $slug ]['version'] : '';
			$compatible        = '' === $requires_core || '' === $core_version || version_compare( $core_version, $requires_core, '>=' );
			$update_avail      = $is_installed && '' !== $remote_version && '' !== $installed_version && version_compare( $remote_version, $installed_version, '>' );

			$rows[] = array(
				'slug'              => $slug,
				'name'              => isset( $item['name'] ) && '' !== (string) $item['name'] ? (string) $item['name'] : $slug,
				'version'           => $remote_version,
				'requires_core'     => $requires_core,
				'installed'         => $is_installed,
				'installed_version' => $installed_version,
				'active'            => $is_installed && BotBlockerAddons::isActive( $slug ),
				'compatible'        => $compatible,
				'update_avail'      => $update_avail && $compatible,
				'update_blocked'    => $update_avail && ! $compatible,
			);
		}

		usort(
			$rows,
			static function ( $a, $b ) {
				return strcmp( (string) $a['slug'], (string) $b['slug'] );
			}
		);

		if ( '' !== $query ) {
			$needle = strtolower( $query );
			$rows   = array_values(
				array_filter(
					$rows,
					static function ( $row ) use ( $needle ) {
						return false !== strpos( strtolower( (string) $row['slug'] ), $needle )
							|| false !== strpos( strtolower( (string) $row['name'] ), $needle );
					}
				)
			);
		}
		if ( $installed_only ) {
			$rows = array_values(
				array_filter(
					$rows,
					static function ( $row ) {
						return (bool) $row['installed'];
					}
				)
			);
		}
		if ( $updates_only ) {
			$rows = array_values(
				array_filter(
					$rows,
					static function ( $row ) {
						return (bool) $row['update_avail'] || (bool) $row['update_blocked'];
					}
				)
			);
		}

		$total = count( $rows );
		$rows  = array_slice( $rows, $offset, $limit );

		$status = BotBlockerAddonsMarket::getLoadStatus();
		return array(
			'total'          => $total,
			'catalog_status' => in_array( $status, array( 'local', 'cached', 'fresh', 'last_good', 'unavailable' ), true ) ? $status : 'unknown',
			'addons'         => $rows,
		);
	}

	function bbcs_wp_ability_execute_install_addon( $input = null ) {
		$guard = bbcs_wp_ability_guard( 'botblocker/install-addon', $input, bbcs_ability_confirm_token( 'botblocker/install-addon' ), true );
		if ( is_wp_error( $guard ) ) {
			return $guard;
		}
		$slug = bbcs_wp_ability_addon_slug( $input );
		if ( is_wp_error( $slug ) ) {
			return $slug;
		}
		if ( ! class_exists( 'BotBlockerAddons' ) || ! bbcs_wp_ability_addon_file_classes() ) {
			return new WP_Error( 'ability_unavailable', __( 'The add-on manager is not available.', 'botblocker-security' ) );
		}
		if ( BotBlockerAddons::isLocalMode() ) {
			return new WP_Error( 'ability_forbidden', __( 'Add-on install is disabled in local add-on mode.', 'botblocker-security' ) );
		}
		if ( defined( 'DISALLOW_FILE_MODS' ) && DISALLOW_FILE_MODS ) {
			return new WP_Error( 'ability_forbidden', __( 'File modifications are disabled.', 'botblocker-security' ) );
		}

		$item = bbcs_wp_ability_addon_market_item( $slug );
		if ( empty( $item ) ) {
			return new WP_Error( 'ability_not_found', __( 'The add-on catalog has no entry with this slug.', 'botblocker-security' ) );
		}
		if ( ! BotBlockerAddons::canInstall( $slug ) ) {
			return new WP_Error( 'ability_forbidden', __( 'This add-on requires an active PRO license of the matching tier.', 'botblocker-security' ) );
		}
		$url           = isset( $item['url'] ) && is_string( $item['url'] ) ? $item['url'] : '';
		$requires_core = isset( $item['requires_core'] ) && is_string( $item['requires_core'] ) ? $item['requires_core'] : '';
		$remote_ver    = isset( $item['version'] ) && is_string( $item['version'] ) ? $item['version'] : '';
		if ( '' === $url || ! BotBlockerAddonFiles::isAllowedAddonUrl( $url ) ) {
			return new WP_Error( 'ability_forbidden', __( 'The catalog download URL is not on the BotBlocker allow list.', 'botblocker-security' ) );
		}
		if ( '' !== $requires_core && defined( 'BOTBLOCKER_VERSION' ) && version_compare( BOTBLOCKER_VERSION, $requires_core, '<' ) ) {
			return new WP_Error( 'ability_incompatible', __( 'The add-on requires a newer BotBlocker core version.', 'botblocker-security' ) );
		}

		$existing         = bbcs_wp_ability_addon_installed( $slug );
		$previous_version = isset( $existing['version'] ) ? (string) $existing['version'] : '';
		$dry_run          = bbcs_wp_ability_is_dry_run( $input );
		$changed          = '' === $previous_version || $previous_version !== $remote_ver;

		if ( $dry_run ) {
			return array(
				'slug'             => $slug,
				'name'             => isset( $item['name'] ) ? (string) $item['name'] : $slug,
				'version'          => $remote_ver,
				'previous_version' => $previous_version,
				'requires_core'    => $requires_core,
				'installed'        => false,
				'active'           => ! empty( $existing ) && BotBlockerAddons::isActive( $slug ),
				'changed'          => $changed,
				'applied'          => false,
				'dry_run'          => true,
				'warnings'         => array(),
			);
		}

		if ( ! function_exists( 'download_url' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		$tmp = download_url( $url );
		if ( is_wp_error( $tmp ) ) {
			bbcs_wp_ability_addon_refresh_market();
			return new WP_Error( 'ability_download_failed', __( 'The add-on package could not be downloaded.', 'botblocker-security' ) );
		}

		$installed = BotBlockerAddonFiles::installAddonPackage(
			$tmp,
			array(
				'slug'            => $slug,
				'filename'        => basename( (string) wp_parse_url( $url, PHP_URL_PATH ) ),
				'lifecycle_event' => 'install',
			)
		);
		BotBlockerAddonFiles::cleanupAddonTmp( $tmp );
		bbcs_wp_ability_addon_refresh_market();

		if ( is_wp_error( $installed ) ) {
			return new WP_Error(
				'ability_execution_failed',
				__( 'The add-on package could not be installed.', 'botblocker-security' ),
				array( 'reason' => (string) $installed->get_error_code() )
			);
		}

		$result    = bbcs_wp_ability_addon_installed( $slug );
		$version   = isset( $result['version'] ) ? (string) $result['version'] : $remote_ver;
		$is_active = ! empty( $result ) && BotBlockerAddons::isActive( $slug );
		bbcs_wp_ability_addon_refresh_snapshot();
		bbcs_wp_ability_audit(
			'botblocker/install-addon',
			'addon_installed',
			array(
				'slug'             => $slug,
				'version'          => $version,
				'previous_version' => $previous_version,
			)
		);

		return array(
			'slug'             => $slug,
			'name'             => isset( $result['name'] ) && '' !== (string) $result['name'] ? (string) $result['name'] : ( isset( $item['name'] ) ? (string) $item['name'] : $slug ),
			'version'          => $version,
			'previous_version' => $previous_version,
			'requires_core'    => isset( $result['requires_core'] ) ? (string) $result['requires_core'] : $requires_core,
			'installed'        => true,
			'active'           => $is_active,
			'changed'          => true,
			'applied'          => true,
			'dry_run'          => false,
			'warnings'         => array(),
		);
	}

	function bbcs_wp_ability_execute_set_addon_state( $input = null ) {
		if ( ! is_array( $input ) || ! array_key_exists( 'enabled', $input ) ) {
			return new WP_Error( 'ability_invalid_input', __( 'The enabled flag is required.', 'botblocker-security' ) );
		}
		$enabled = bbcs_wp_ability_input_bool( $input, 'enabled', false );
		$tokens  = bbcs_ability_confirm_tokens();
		$pair    = isset( $tokens['botblocker/set-addon-state'] ) && is_array( $tokens['botblocker/set-addon-state'] )
			? array_values( $tokens['botblocker/set-addon-state'] )
			: array( 'ENABLE', 'DISABLE' );
		$confirm = $enabled ? (string) $pair[0] : (string) ( isset( $pair[1] ) ? $pair[1] : 'DISABLE' );
		$guard   = bbcs_wp_ability_guard( 'botblocker/set-addon-state', $input, $confirm, true );
		if ( is_wp_error( $guard ) ) {
			return $guard;
		}
		$slug = bbcs_wp_ability_addon_slug( $input );
		if ( is_wp_error( $slug ) ) {
			return $slug;
		}
		if ( ! class_exists( 'BotBlockerAddons' ) ) {
			return new WP_Error( 'ability_unavailable', __( 'The add-on manager is not available.', 'botblocker-security' ) );
		}
		$addon = bbcs_wp_ability_addon_installed( $slug );
		if ( empty( $addon ) || empty( $addon['valid'] ) ) {
			return new WP_Error( 'ability_not_found', __( 'No installed add-on has this slug.', 'botblocker-security' ) );
		}
		if ( $enabled && ! BotBlockerAddons::isCompatible( $addon ) ) {
			return new WP_Error( 'ability_incompatible', __( 'The add-on is not compatible with the installed BotBlocker core.', 'botblocker-security' ) );
		}
		if ( $enabled && ! BotBlockerAddons::canActivate( $slug ) ) {
			// Refusal without lifecycle and without an active-option write.
			return new WP_Error( 'ability_forbidden', __( 'Activating this add-on requires an active PRO license of the matching tier.', 'botblocker-security' ) );
		}

		$previous = BotBlockerAddons::isActive( $slug );
		$changed  = $previous !== $enabled;
		$dry_run  = bbcs_wp_ability_is_dry_run( $input );
		$warnings = array();
		$name     = isset( $addon['name'] ) && '' !== (string) $addon['name'] ? (string) $addon['name'] : $slug;
		$version  = isset( $addon['version'] ) ? (string) $addon['version'] : '';

		if ( $dry_run || ! $changed ) {
			return array(
				'slug'     => $slug,
				'name'     => $name,
				'version'  => $version,
				'enabled'  => $enabled,
				'previous' => $previous,
				'changed'  => $changed,
				'applied'  => false,
				'dry_run'  => $dry_run,
				'warnings' => $warnings,
			);
		}

		try {
			if ( $enabled && ! BotBlockerAddons::redeployBuiltin( $slug ) ) {
				return new WP_Error( 'ability_execution_failed', __( 'The add-on files could not be prepared for activation.', 'botblocker-security' ) );
			}
			BotBlockerAddons::loadCore( $addon );
			BotBlockerAddons::includeLifecycleFile( $addon );

			$active = BotBlockerAddons::getActive();
			$active = is_array( $active ) ? array_values( $active ) : array();
			if ( $enabled ) {
				$active[] = $slug;
				$active   = array_values( array_unique( $active ) );
			} else {
				$active = array_values( array_diff( $active, array( $slug ) ) );
			}
			BotBlockerAddons::setActive( $active );

			if ( $enabled ) {
				BotBlockerAddons::dispatchLifecycle( $slug, 'load', $addon );
			}
			BotBlockerAddons::dispatchLifecycle( $slug, $enabled ? 'activate' : 'deactivate', $addon );
			do_action( 'bbcs_addon_toggled', $slug, $enabled );
		} catch ( Throwable $bbcs_error ) {
			$early_slug = defined( 'BBCS_EARLY_INIT_SLUG' ) ? BBCS_EARLY_INIT_SLUG : 'bbcs-early-init';
			if ( $slug === $early_slug ) {
				BotBlockerAddons::panicEarlyInitLayer( $bbcs_error );
			} else {
				BotBlockerAddons::panic(
					array( $slug ),
					array(
						array(
							'name'  => $name,
							'error' => BotBlockerAddons::FAIL_LIFECYCLE_THROW,
						),
					)
				);
			}
			return new WP_Error( 'ability_execution_failed', __( 'The add-on threw while switching and was left off.', 'botblocker-security' ) );
		}

		bbcs_wp_ability_audit(
			'botblocker/set-addon-state',
			$enabled ? 'addon_activated' : 'addon_deactivated',
			array(
				'slug'     => $slug,
				'previous' => $previous ? 'on' : 'off',
				'to'       => $enabled ? 'on' : 'off',
			)
		);

		return array(
			'slug'     => $slug,
			'name'     => $name,
			'version'  => $version,
			'enabled'  => $enabled,
			'previous' => $previous,
			'changed'  => true,
			'applied'  => true,
			'dry_run'  => false,
			'warnings' => $warnings,
		);
	}

	function bbcs_wp_ability_execute_delete_addon( $input = null ) {
		$guard = bbcs_wp_ability_guard( 'botblocker/delete-addon', $input, bbcs_ability_confirm_token( 'botblocker/delete-addon' ), true );
		if ( is_wp_error( $guard ) ) {
			return $guard;
		}
		$slug = bbcs_wp_ability_addon_slug( $input );
		if ( is_wp_error( $slug ) ) {
			return $slug;
		}
		if ( ! class_exists( 'BotBlockerAddons' ) || ! bbcs_wp_ability_addon_file_classes() ) {
			return new WP_Error( 'ability_unavailable', __( 'The add-on manager is not available.', 'botblocker-security' ) );
		}
		if ( BotBlockerAddons::isLocalMode() ) {
			return new WP_Error( 'ability_forbidden', __( 'Add-on delete is disabled in local add-on mode.', 'botblocker-security' ) );
		}
		if ( defined( 'DISALLOW_FILE_MODS' ) && DISALLOW_FILE_MODS ) {
			return new WP_Error( 'ability_forbidden', __( 'File modifications are disabled.', 'botblocker-security' ) );
		}
		$addon = bbcs_wp_ability_addon_installed( $slug );
		if ( empty( $addon ) ) {
			return new WP_Error( 'ability_not_found', __( 'No installed add-on has this slug.', 'botblocker-security' ) );
		}

		$was_active = BotBlockerAddons::isActive( $slug );
		$dry_run    = bbcs_wp_ability_is_dry_run( $input );
		$name       = isset( $addon['name'] ) && '' !== (string) $addon['name'] ? (string) $addon['name'] : $slug;
		$warnings   = array();

		if ( $dry_run ) {
			return array(
				'slug'       => $slug,
				'name'       => $name,
				'deleted'    => 0,
				'was_active' => $was_active,
				'changed'    => true,
				'applied'    => false,
				'dry_run'    => true,
				'warnings'   => $warnings,
			);
		}

		try {
			BotBlockerAddons::loadCore( $addon );
			BotBlockerAddons::includeLifecycleFile( $addon );
			if ( $was_active ) {
				$active = BotBlockerAddons::getActive();
				$active = is_array( $active ) ? array_values( array_diff( $active, array( $slug ) ) ) : array();
				BotBlockerAddons::setActive( $active );
				BotBlockerAddons::dispatchLifecycle( $slug, 'deactivate', $addon, array( 'reason' => 'delete' ) );
				do_action( 'bbcs_addon_toggled', $slug, false );
			}
			BotBlockerAddons::dispatchLifecycle( $slug, 'delete', $addon );
		} catch ( Throwable $bbcs_error ) {
			$warnings[] = 'lifecycle_failed';
			BotBlockerAddons::panic(
				array( $slug ),
				array(
					array(
						'name'  => $name,
						'error' => BotBlockerAddons::FAIL_LIFECYCLE_THROW,
					),
				)
			);
		}

		$folder = trailingslashit( BotBlockerMultisite::getAddonsDir() ) . $slug;
		if ( is_dir( $folder ) ) {
			BotBlockerAddonFiles::rrmdir( $folder );
		}
		BotBlockerAddons::forgetLedgerSlug( $slug );
		bbcs_wp_ability_addon_refresh_snapshot();
		bbcs_wp_ability_addon_refresh_market();
		bbcs_wp_ability_audit(
			'botblocker/delete-addon',
			'addon_deleted',
			array(
				'slug'       => $slug,
				'was_active' => $was_active,
			)
		);

		return array(
			'slug'       => $slug,
			'name'       => $name,
			'deleted'    => 1,
			'was_active' => $was_active,
			'changed'    => true,
			'applied'    => true,
			'dry_run'    => false,
			'warnings'   => $warnings,
		);
	}

	function bbcs_wp_ability_addon_result_schema(): array {
		return array(
			'slug'     => array(
				'type'        => 'string',
				'description' => __( 'Add-on directory slug.', 'botblocker-security' ),
			),
			'name'     => array(
				'type'        => 'string',
				'description' => __( 'Add-on display name from the manifest; the slug when the manifest has no name.', 'botblocker-security' ),
			),
			'version'  => array(
				'type'        => 'string',
				'description' => __( 'Add-on version after the call.', 'botblocker-security' ),
			),
			'changed'  => array(
				'type'        => 'boolean',
				'description' => __( 'Whether the call changed, or would change, the add-on state.', 'botblocker-security' ),
			),
			'applied'  => array(
				'type'        => 'boolean',
				'description' => __( 'True only when the write path ran successfully; false on dry run.', 'botblocker-security' ),
			),
			'dry_run'  => array(
				'type'        => 'boolean',
				'description' => __( 'Mirrors the dry_run input.', 'botblocker-security' ),
			),
			'warnings' => array(
				'type'        => 'array',
				'items'       => array( 'type' => 'string' ),
				'description' => __( 'Warning codes; empty when there are none.', 'botblocker-security' ),
			),
		);
	}

	function bbcs_get_wp_ability_addon_definitions(): array {
		return array(
			array(
				'name'          => 'botblocker/list-addon-catalog',
				'setting_key'   => 'bbcs_ability_list_addon_catalog',
				'label'         => __( 'List the add-on catalog', 'botblocker-security' ),
				'description'   => __( 'Returns the BotBlocker add-on catalog with the slug every other add-on ability needs. Each entry reports the remote version, the required core version, whether the add-on is installed and active, whether it is compatible, and whether an update is available. Filter by text, installed or updates only, with limit and offset. Read-only: it does not download or change anything. When the catalog cannot be refreshed the last known list is returned and catalog_status says last_good or unavailable.', 'botblocker-security' ),
				'annotations'   => array(
					'readonly'    => true,
					'destructive' => false,
					'idempotent'  => true,
				),
				'risk'          => 'read',
				'public'        => true,
				'input_schema'  => array(
					'type'                 => array( 'object', 'null' ),
					'properties'           => array(
						'query'          => array(
							'type'        => 'string',
							'maxLength'   => 191,
							'description' => __( 'Case-insensitive filter over the slug and the display name.', 'botblocker-security' ),
						),
						'installed_only' => array(
							'type'        => 'boolean',
							'default'     => false,
							'description' => __( 'Return only catalog entries that are installed on this site.', 'botblocker-security' ),
						),
						'updates_only'   => array(
							'type'        => 'boolean',
							'default'     => false,
							'description' => __( 'Return only installed entries with a newer catalog version, including ones blocked by a core requirement.', 'botblocker-security' ),
						),
						'limit'          => array(
							'type'        => 'integer',
							'minimum'     => 1,
							'maximum'     => 200,
							'default'     => 50,
							'description' => __( 'Maximum entries to return after filtering.', 'botblocker-security' ),
						),
						'offset'         => array(
							'type'        => 'integer',
							'minimum'     => 0,
							'default'     => 0,
							'description' => __( 'Entries to skip after filtering.', 'botblocker-security' ),
						),
					),
					'additionalProperties' => false,
				),
				'output_schema' => array(
					'type'                 => 'object',
					'properties'           => array(
						'total'          => array(
							'type'        => 'integer',
							'minimum'     => 0,
							'description' => __( 'Entries matching the filters before limit and offset.', 'botblocker-security' ),
						),
						'catalog_status' => array(
							'type'        => 'string',
							'enum'        => array( 'local', 'cached', 'fresh', 'last_good', 'unavailable', 'unknown' ),
							'description' => __( 'Where the catalog came from: local disk, cache, a fresh fetch, the last good fetch, or unavailable.', 'botblocker-security' ),
						),
						'addons'         => array(
							'type'        => 'array',
							'description' => __( 'Catalog entries sorted by slug.', 'botblocker-security' ),
							'items'       => array(
								'type'                 => 'object',
								'properties'           => array(
									'slug'              => array(
										'type'        => 'string',
										'description' => __( 'Add-on slug accepted by install-addon, set-addon-state and delete-addon.', 'botblocker-security' ),
									),
									'name'              => array(
										'type'        => 'string',
										'description' => __( 'Catalog display name; the slug when the feed has no name.', 'botblocker-security' ),
									),
									'version'           => array(
										'type'        => 'string',
										'description' => __( 'Version offered by the catalog; empty when the feed omits it.', 'botblocker-security' ),
									),
									'requires_core'     => array(
										'type'        => 'string',
										'description' => __( 'Minimum BotBlocker core version; empty when unconstrained.', 'botblocker-security' ),
									),
									'installed'         => array(
										'type'        => 'boolean',
										'description' => __( 'Whether the add-on is installed on this site.', 'botblocker-security' ),
									),
									'installed_version' => array(
										'type'        => 'string',
										'description' => __( 'Installed manifest version; empty when not installed.', 'botblocker-security' ),
									),
									'active'            => array(
										'type'        => 'boolean',
										'description' => __( 'Whether the installed add-on is active.', 'botblocker-security' ),
									),
									'compatible'        => array(
										'type'        => 'boolean',
										'description' => __( 'Whether the installed core satisfies requires_core.', 'botblocker-security' ),
									),
									'update_avail'      => array(
										'type'        => 'boolean',
										'description' => __( 'True when the catalog version is newer than the installed one and the core satisfies requires_core.', 'botblocker-security' ),
									),
									'update_blocked'    => array(
										'type'        => 'boolean',
										'description' => __( 'True when a newer catalog version exists but requires a newer core.', 'botblocker-security' ),
									),
								),
								'required'             => array( 'slug', 'name', 'version', 'requires_core', 'installed', 'installed_version', 'active', 'compatible', 'update_avail', 'update_blocked' ),
								'additionalProperties' => false,
							),
						),
					),
					'required'             => array( 'total', 'catalog_status', 'addons' ),
					'additionalProperties' => false,
				),
				'execute'       => 'bbcs_wp_ability_execute_list_addon_catalog',
			),
			array(
				'name'          => 'botblocker/install-addon',
				'setting_key'   => 'bbcs_ability_install_addon',
				'label'         => __( 'Install or update an add-on', 'botblocker-security' ),
				'description'   => __( 'Downloads an add-on package from the BotBlocker catalog by slug, validates the ZIP and manifest, and installs or replaces it in the runtime add-on directory. Requires an active PRO license, confirm "INSTALL" and supports dry_run. Use get-addons-status to see what is already installed. The add-on is not activated; use set-addon-state for that.', 'botblocker-security' ),
				'annotations'   => array(
					'readonly'    => false,
					'destructive' => true,
					'idempotent'  => true,
				),
				'risk'          => 'manage',
				'input_schema'  => array(
					'type'                 => 'object',
					'properties'           => array(
						'slug'    => array(
							'type'        => 'string',
							'maxLength'   => 191,
							'description' => __( 'Add-on slug from the catalog; get-addons-status shows installed slugs.', 'botblocker-security' ),
						),
						'confirm' => array(
							'type'        => 'string',
							'description' => __( 'Confirmation token; must be INSTALL.', 'botblocker-security' ),
						),
						'dry_run' => array(
							'type'        => 'boolean',
							'default'     => false,
							'description' => __( 'When true, nothing is downloaded or written and the answer is a projection.', 'botblocker-security' ),
						),
					),
					'required'             => array( 'slug' ),
					'additionalProperties' => false,
				),
				'output_schema' => array(
					'type'                 => 'object',
					'properties'           => array_merge(
						bbcs_wp_ability_addon_result_schema(),
						array(
							'previous_version' => array(
								'type'        => 'string',
								'description' => __( 'Installed version before the call; empty when the add-on was not installed.', 'botblocker-security' ),
							),
							'requires_core'    => array(
								'type'        => 'string',
								'description' => __( 'Minimum core version declared by the installed manifest.', 'botblocker-security' ),
							),
							'installed'        => array(
								'type'        => 'boolean',
								'description' => __( 'True when the package landed in the runtime add-on directory; false on dry run.', 'botblocker-security' ),
							),
							'active'           => array(
								'type'        => 'boolean',
								'description' => __( 'Whether the add-on is active after the call; unchanged by this ability.', 'botblocker-security' ),
							),
						)
					),
					'required'             => array( 'slug', 'name', 'version', 'previous_version', 'requires_core', 'installed', 'active', 'changed', 'applied', 'dry_run', 'warnings' ),
					'additionalProperties' => false,
				),
				'execute'       => 'bbcs_wp_ability_execute_install_addon',
			),
			array(
				'name'          => 'botblocker/set-addon-state',
				'setting_key'   => 'bbcs_ability_set_addon_state',
				'label'         => __( 'Enable or disable an add-on', 'botblocker-security' ),
				'description'   => __( 'Activates or deactivates an installed add-on through the same lifecycle path as the Add-ons page: files are loaded, lifecycle events fire and bbcs_addon_toggled is emitted. Requires confirm "ENABLE" when enabling and "DISABLE" when disabling. Supports dry_run. Activation of an incompatible add-on is rejected.', 'botblocker-security' ),
				'annotations'   => array(
					'readonly'    => false,
					'destructive' => true,
					'idempotent'  => true,
				),
				'risk'          => 'manage',
				'input_schema'  => array(
					'type'                 => 'object',
					'properties'           => array(
						'slug'    => array(
							'type'        => 'string',
							'maxLength'   => 191,
							'description' => __( 'Installed add-on slug.', 'botblocker-security' ),
						),
						'enabled' => array(
							'type'        => 'boolean',
							'description' => __( 'Target activation state.', 'botblocker-security' ),
						),
						'confirm' => array(
							'type'        => 'string',
							'description' => __( 'ENABLE when enabled is true; DISABLE when enabled is false.', 'botblocker-security' ),
						),
						'dry_run' => array(
							'type'        => 'boolean',
							'default'     => false,
							'description' => __( 'When true, nothing is switched and the answer is a projection.', 'botblocker-security' ),
						),
					),
					'required'             => array( 'slug', 'enabled' ),
					'additionalProperties' => false,
				),
				'output_schema' => array(
					'type'                 => 'object',
					'properties'           => array_merge(
						bbcs_wp_ability_addon_result_schema(),
						array(
							'previous' => array(
								'type'        => 'boolean',
								'description' => __( 'Activation state before the call.', 'botblocker-security' ),
							),
							'enabled'  => array(
								'type'        => 'boolean',
								'description' => __( 'Requested activation state.', 'botblocker-security' ),
							),
						)
					),
					'required'             => array( 'slug', 'name', 'version', 'enabled', 'previous', 'changed', 'applied', 'dry_run', 'warnings' ),
					'additionalProperties' => false,
				),
				'execute'       => 'bbcs_wp_ability_execute_set_addon_state',
			),
			array(
				'name'          => 'botblocker/delete-addon',
				'setting_key'   => 'bbcs_ability_delete_addon',
				'label'         => __( 'Delete an installed add-on', 'botblocker-security' ),
				'description'   => __( 'Deactivates the add-on when it is active, fires the delete lifecycle, removes the add-on folder from the runtime add-on directory and drops any update ledger entry. Requires confirm "DELETE" and supports dry_run. Use dry_run first: deletion cannot be undone by this ability.', 'botblocker-security' ),
				'annotations'   => array(
					'readonly'    => false,
					'destructive' => true,
					'idempotent'  => false,
				),
				'risk'          => 'danger',
				'input_schema'  => array(
					'type'                 => 'object',
					'properties'           => array(
						'slug'    => array(
							'type'        => 'string',
							'maxLength'   => 191,
							'description' => __( 'Installed add-on slug.', 'botblocker-security' ),
						),
						'confirm' => array(
							'type'        => 'string',
							'description' => __( 'Confirmation token; must be DELETE.', 'botblocker-security' ),
						),
						'dry_run' => array(
							'type'        => 'boolean',
							'default'     => false,
							'description' => __( 'When true, nothing is deleted and the answer is a projection.', 'botblocker-security' ),
						),
					),
					'required'             => array( 'slug' ),
					'additionalProperties' => false,
				),
				'output_schema' => array(
					'type'                 => 'object',
					'properties'           => array_merge(
						bbcs_wp_ability_addon_result_schema(),
						array(
							'deleted'    => array(
								'type'        => 'integer',
								'minimum'     => 0,
								'maximum'     => 1,
								'description' => __( '1 when the add-on folder was removed; 0 on dry run.', 'botblocker-security' ),
							),
							'was_active' => array(
								'type'        => 'boolean',
								'description' => __( 'Whether the add-on was active before the call.', 'botblocker-security' ),
							),
						)
					),
					'required'             => array( 'slug', 'name', 'deleted', 'was_active', 'changed', 'applied', 'dry_run', 'warnings' ),
					'additionalProperties' => false,
				),
				'execute'       => 'bbcs_wp_ability_execute_delete_addon',
			),
		);
	}
}
