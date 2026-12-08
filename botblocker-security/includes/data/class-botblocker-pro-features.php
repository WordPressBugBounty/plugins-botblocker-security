<?php
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class BotBlockerProFeatures {

	public static function getProFeatures(): array {
		return array(
			__( 'Cloud bot detection (live signatures)', 'botblocker-security' ),
			__( 'Behavioral & AI traffic analysis', 'botblocker-security' ),
			__( 'VPN, Tor and proxy blocking', 'botblocker-security' ),
			__( 'Hide login URL & admin path', 'botblocker-security' ),
			__( 'Security headers management (HSTS, CSP, X-Frame, Permissions-Policy)', 'botblocker-security' ),
			__( 'Early initialization - block before WordPress loads', 'botblocker-security' ),
			__( 'WordPress speed optimizations', 'botblocker-security' ),
			__( 'Threat intelligence & zero-day botnet feeds', 'botblocker-security' ),
			__( 'Daily signature updates (5M+ patterns)', 'botblocker-security' ),
			__( 'Auto-update of PTR and User-Agent databases', 'botblocker-security' ),
			__( 'Advanced reporting, analytics & forensics', 'botblocker-security' ),
			__( 'Custom security rules engine', 'botblocker-security' ),
			__( 'SEO bots whitelist management', 'botblocker-security' ),
			__( 'All premium add-ons included', 'botblocker-security' ),
			__( 'Priority support & emergency help (24h)', 'botblocker-security' ),
		);
	}

	public static function getProComparison(): array {
		return array(
			array(
				'feature' => __( 'Simple bot detection (UA, headers, JS, language)', 'botblocker-security' ),
				'free'    => true,
				'pro'     => true,
			),
			array(
				'feature' => __( 'IP, ASN, GEO and proxy rules', 'botblocker-security' ),
				'free'    => true,
				'pro'     => true,
			),
			array(
				'feature' => __( 'Built-in Captcha', 'botblocker-security' ),
				'free'    => true,
				'pro'     => true,
			),
			array(
				'feature' => __( 'Logs & basic reports', 'botblocker-security' ),
				'free'    => true,
				'pro'     => true,
			),
			array(
				'feature' => __( 'reCaptcha, Redis, Memcached integrations', 'botblocker-security' ),
				'free'    => true,
				'pro'     => true,
			),
			array(
				'feature' => __( 'Two-Factor Authentication (2FA)', 'botblocker-security' ),
				'free'    => true,
				'pro'     => true,
			),
			array(
				'feature' => __( 'Cloud bot verification (live)', 'botblocker-security' ),
				'free'    => false,
				'pro'     => true,
			),
			array(
				'feature' => __( 'Behavioral & AI analysis', 'botblocker-security' ),
				'free'    => false,
				'pro'     => true,
			),
			array(
				'feature' => __( 'VPN / Tor / proxy blocking', 'botblocker-security' ),
				'free'    => false,
				'pro'     => true,
			),
			array(
				'feature' => __( 'Daily signature updates & threat feeds', 'botblocker-security' ),
				'free'    => false,
				'pro'     => true,
			),
			array(
				'feature' => __( 'Advanced analytics & forensics', 'botblocker-security' ),
				'free'    => false,
				'pro'     => true,
			),
			array(
				'feature' => __( 'Priority support (24h response)', 'botblocker-security' ),
				'free'    => false,
				'pro'     => true,
			),
		);
	}

	// One row per add-on: fully PRO, then free with PRO options (label => tier), then free.
	public static function getAddonComparison( array $market ): array {
		$groups = array(
			BotBlockerAddons::LICENSE_MODE_WHOLE_PRO => array(),
			BotBlockerAddons::LICENSE_MODE_FREEMIUM  => array(),
			BotBlockerAddons::LICENSE_MODE_FREE      => array(),
		);
		foreach ( $market as $item ) {
			if ( ! is_array( $item ) || empty( $item['name'] ) ) {
				continue;
			}
			$license = BotBlockerAddons::normalizeLicenseBlock( $item['license'] ?? array( 'mode' => BotBlockerAddons::LICENSE_MODE_FREE ) );
			if ( null === $license ) {
				continue;
			}
			$groups[ $license['mode'] ][] = array(
				'name'    => (string) $item['name'],
				'license' => $license,
			);
		}

		$rows = array();
		foreach ( $groups as $mode => $items ) {
			usort(
				$items,
				static function ( $a, $b ) {
					return strnatcasecmp( $a['name'], $b['name'] );
				}
			);
			foreach ( $items as $item ) {
				$license = $item['license'];
				$tier    = '';
				if ( BotBlockerAddons::LICENSE_MODE_WHOLE_PRO === $mode ) {
					$tier = $license['tier'];
				}
				$pro_options = array();
				if ( BotBlockerAddons::LICENSE_MODE_FREEMIUM === $mode ) {
					$pro_options = self::proOptionTiers( $license );
				}
				$rows[] = array(
					'feature'     => $item['name'],
					'free'        => BotBlockerAddons::LICENSE_MODE_WHOLE_PRO !== $mode,
					'pro'         => true,
					'tier'        => $tier,
					'pro_options' => $pro_options,
				);
			}
		}

		return $rows;
	}

	// Several keys can share one label; the label needs the highest tier among them.
	private static function proOptionTiers( array $license ): array {
		$rank   = array(
			BotBlockerPro::TIER_PREMIUM  => 1,
			BotBlockerPro::TIER_PRO      => 2,
			BotBlockerPro::TIER_ULTIMATE => 3,
		);
		$labels = array();
		foreach ( $license['pro_labels'] as $key => $label ) {
			$tier = $license['tier'];
			if ( isset( $license['pro_tiers'][ $key ] ) ) {
				$tier = $license['pro_tiers'][ $key ];
			}
			if ( ! isset( $labels[ $label ] ) || ( $rank[ $tier ] ?? 0 ) > ( $rank[ $labels[ $label ] ] ?? 0 ) ) {
				$labels[ $label ] = $tier;
			}
		}
		return $labels;
	}
}
