<?php
/**
 * Plugin Name:       Media Usage Checker
 * Plugin URI:        https://github.com/Michele64/wp-media-usage-checker
 * Update URI:        https://github.com/Michele64/wp-media-usage-checker
 * Description:       Lists unattached media and shows where they are used anyway (content, meta, options, Enfold). The scan is read-only; files can optionally be moved to quarantine, also automatically when the last access is more than X months ago; an access log shows whether media are still requested.
 * Version:           1.11.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Michele Chesi
 * License:           GPL-2.0-or-later
 * Text Domain:       wp-media-usage-checker
 * Domain Path:       /languages
 *
 * Versioning (SemVer): MAJOR.MINOR.PATCH
 *   major x.0.0 – incompatible changes
 *   minor 0.x.0 – new features, backward compatible
 *   patch 0.0.x – bug fixes
 *
 * @package WP_Media_Usage_Checker
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MVP_VERSION', '1.11.0' );
define( 'MVP_FILE', __FILE__ );
define( 'MVP_DIR', plugin_dir_path( __FILE__ ) );
define( 'MVP_URL', plugin_dir_url( __FILE__ ) );

/**
 * Automatic updates via GitHub releases (Plugin Update Checker 6.x, bundled in lib/).
 *
 * Only initialised in the backend and on cron, so the frontend is not slowed down.
 * Optional: define( 'MVP_GITHUB_TOKEN', 'github_pat_...' ) in wp-config.php (rate limit / private repo).
 */
function mvp_init_updater() {
	if ( ! is_admin() && ! wp_doing_cron() && ! ( defined( 'WP_CLI' ) && WP_CLI ) ) {
		return;
	}
	$loader = __DIR__ . '/lib/plugin-update-checker/plugin-update-checker.php';
	if ( ! is_readable( $loader ) ) {
		return;
	}
	require_once $loader;

	$checker = \YahnisElsts\PluginUpdateChecker\v6\PucFactory::buildUpdateChecker(
		'https://github.com/Michele64/wp-media-usage-checker/',
		__FILE__,
		'wp-media-usage-checker'
	);
	$checker->setBranch( 'main' );
	$checker->getVcsApi()->enableReleaseAssets();
	if ( defined( 'MVP_GITHUB_TOKEN' ) && MVP_GITHUB_TOKEN ) {
		$checker->setAuthentication( MVP_GITHUB_TOKEN );
	}
	// "View details" popup: replace the sections with the localized readme-<locale>.txt.
	$checker->addResultFilter( 'mvp_localize_plugin_info' );
}
add_action( 'init', 'mvp_init_updater', 20 );

/**
 * Replaces the plugin-info sections with those of readme-<locale>.txt (same-language fallback).
 *
 * @param object      $info     Plugin info from the update checker.
 * @param object|null $response Raw API response (unused).
 * @return object
 */
function mvp_localize_plugin_info( $info, $response = null ) {
	if ( ! is_object( $info ) || ! isset( $info->sections ) ) {
		return $info;
	}
	$locale = determine_locale();
	$file   = __DIR__ . '/readme-' . $locale . '.txt';
	if ( ! is_readable( $file ) ) {
		$same = glob( __DIR__ . '/readme-' . substr( $locale, 0, 2 ) . '_*.txt' );
		if ( empty( $same ) ) {
			return $info;
		}
		$file = $same[0];
	}
	$names = array(
		'description'    => 'description',
		'installation'   => 'installation',
		'changelog'      => 'changelog',
		'upgrade notice' => 'upgrade_notice',
	);
	$key   = '';
	$buf   = array();
	$out   = array();
	foreach ( preg_split( '/\R/', (string) file_get_contents( $file ) ) as $line ) {
		if ( preg_match( '/^==\s*(.+?)\s*==$/', $line, $m ) ) {
			$name = strtolower( $m[1] );
			$key  = isset( $names[ $name ] ) ? $names[ $name ] : '';
			if ( $key ) {
				$buf[ $key ] = array();
			}
			continue;
		}
		if ( $key ) {
			$buf[ $key ][] = $line;
		}
	}
	foreach ( $buf as $k => $lines ) {
		$html = '';
		$list = false;
		foreach ( $lines as $l ) {
			$l = trim( $l );
			if ( preg_match( '/^(?:\*|\d+\.)\s+(.*)$/', $l, $m ) ) {
				if ( ! $list ) {
					$html .= '<ul>';
					$list  = true;
				}
				$html .= '<li>' . mvp_readme_inline( $m[1] ) . '</li>';
				continue;
			}
			if ( $list ) {
				$html .= '</ul>';
				$list  = false;
			}
			if ( preg_match( '/^=\s*(.+?)\s*=$/', $l, $m ) ) {
				$html .= '<h4>' . esc_html( $m[1] ) . '</h4>';
			} elseif ( '' !== $l ) {
				$html .= '<p>' . mvp_readme_inline( $l ) . '</p>';
			}
		}
		if ( $list ) {
			$html .= '</ul>';
		}
		$out[ $k ] = $html;
	}
	$info->sections = array_merge( (array) $info->sections, $out );
	return $info;
}

/**
 * Escapes a readme line and turns [text](https://url) into links.
 *
 * @param string $text Readme line.
 * @return string
 */
function mvp_readme_inline( $text ) {
	return preg_replace_callback(
		'/\[([^\]]+)\]\((https:\/\/[^)\s]+)\)/',
		function ( $m ) {
			return '<a href="' . esc_url( $m[2] ) . '">' . esc_html( $m[1] ) . '</a>';
		},
		esc_html( $text )
	);
}

require_once MVP_DIR . 'includes/class-mvp-scanner.php';
require_once MVP_DIR . 'includes/class-mvp-quarantine.php';
require_once MVP_DIR . 'includes/class-mvp-log.php';
require_once MVP_DIR . 'includes/class-mvp-access.php';
require_once MVP_DIR . 'includes/class-mvp-auto.php';
require_once MVP_DIR . 'includes/class-mvp-admin.php';

/**
 * Load translations (DE, DA, IT, FR; the source language is English).
 */
function mvp_load_textdomain() {
	load_plugin_textdomain( 'wp-media-usage-checker', false, dirname( plugin_basename( MVP_FILE ) ) . '/languages' );
}
add_action( 'init', 'mvp_load_textdomain' );

/**
 * Start the admin interface in the backend only.
 */
function mvp_boot() {
	if ( is_admin() ) {
		new MVP_Admin();
	}
}
add_action( 'plugins_loaded', 'mvp_boot' );

/**
 * Automatischer Lauf (WP-Cron), siehe MVP_Auto.
 */
add_action( MVP_Auto::HOOK, array( 'MVP_Auto', 'run' ) );
add_action( MVP_Auto::HOOK_STEP, array( 'MVP_Auto', 'step' ) );
add_action( MVP_Admin::BACKUP_HOOK, array( 'MVP_Admin', 'run_updraft_backup' ) );
register_activation_hook( __FILE__, array( 'MVP_Auto', 'reschedule' ) );
register_deactivation_hook( __FILE__, array( 'MVP_Auto', 'unschedule' ) );

/**
 * Remember the version (for later migrations on minor/major updates).
 */
function mvp_maybe_upgrade() {
	$stored = get_option( 'mvp_version', '' );
	if ( MVP_VERSION !== $stored ) {
		update_option( 'mvp_version', MVP_VERSION, false );
		// Make sure the event is scheduled (e.g. after a plugin update).
		$settings = MVP_Access::settings();
		if ( $settings['auto'] && ! wp_next_scheduled( MVP_Auto::HOOK ) ) {
			MVP_Auto::reschedule();
		}
	}
}
add_action( 'admin_init', 'mvp_maybe_upgrade' );
