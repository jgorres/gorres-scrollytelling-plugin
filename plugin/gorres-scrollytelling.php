<?php
/**
 * Plugin Name:       Gorres Scrollytelling
 * Plugin URI:        https://github.com/jgorres/gorres-scrollytelling-plugin
 * Description:       Full-screen media that stay in place while text boxes scroll across them.
 * Version:           2.13.0
 * Requires at least: 6.7
 * Requires PHP:      8.1
 * Author:            Jörn Gorres
 * Author URI:        https://joern.gorres.com
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       gorres-scrollytelling
 * Domain Path:       /languages
 *
 * @package Gorres_Scrollytelling
 */

defined( 'ABSPATH' ) || exit;

/**
 * Plugin constants.
 *
 * JGOR_ST_VERSION must be kept in sync with the "Version" header above on
 * every release. The block assets take their cache-busting version from the
 * "version" field of each block.json, which has to be raised as well.
 */
define( 'JGOR_ST_VERSION', '2.13.0' );
define( 'JGOR_ST_MIN_PHP', '8.1' );
define( 'JGOR_ST_FILE', __FILE__ );
define( 'JGOR_ST_PATH', plugin_dir_path( __FILE__ ) );
define( 'JGOR_ST_URL', plugin_dir_url( __FILE__ ) );

/**
 * Address of the online help. The short address redirects to a help site
 * that runs in WordPress Playground, built from the public repository
 * jgorres/gorres-scrollytelling-help.
 */
define( 'JGOR_ST_HELP_URL', 'https://joern.gorres.com/gorres-scrollytelling-help/' );

/**
 * Includes the module files from includes/.
 *
 * Add new modules here; every file covers exactly one area of responsibility.
 * The file_exists() check keeps a partial deployment from fataling the site.
 *
 * @return void
 */
function jgor_st_includes() {
	$files = array(
		'blocks.php',
		'admin.php',
		'class-jgor-st-review-notice.php',
	);

	foreach ( $files as $file ) {
		$path = JGOR_ST_PATH . 'includes/' . $file;
		if ( file_exists( $path ) ) {
			require_once $path;
		}
	}
}
jgor_st_includes();

/*
 * Review notice (shared module): asks administrators for a review on
 * WordPress.org once the plugin has been active for 14 days. The plugin has
 * no admin page of its own, so the notice appears on the dashboard and the
 * plugin list only, and only once at least one published post contains a
 * Scrollytelling block (jgor_st_is_in_use() in includes/admin.php).
 */
if ( class_exists( 'JGOR_ST_Review_Notice' ) && function_exists( 'jgor_st_is_in_use' ) ) {
	JGOR_ST_Review_Notice::init(
		array(
			'name'      => 'Gorres Scrollytelling',
			'screens'   => array(),
			'is_in_use' => 'jgor_st_is_in_use',
		)
	);
}

/**
 * Runs on plugin activation.
 *
 * WordPress already honours the "Requires PHP" header, the explicit check is a
 * second layer for installations that bypass the plugin screen (WP-CLI, code).
 * After that the installation timestamp of the review notice is stored; an
 * existing timestamp is kept, so reactivating does not restart its waiting
 * period.
 *
 * @return void
 */
function jgor_st_activate() {
	if ( version_compare( PHP_VERSION, JGOR_ST_MIN_PHP, '<' ) ) {
		deactivate_plugins( plugin_basename( __FILE__ ) );
		wp_die(
			esc_html(
				sprintf(
					/* translators: %s: required PHP version */
					__( 'This plugin requires PHP %s or newer.', 'gorres-scrollytelling' ),
					JGOR_ST_MIN_PHP
				)
			),
			esc_html__( 'Plugin activation stopped', 'gorres-scrollytelling' ),
			array( 'back_link' => true )
		);
	}

	if ( class_exists( 'JGOR_ST_Review_Notice' ) ) {
		JGOR_ST_Review_Notice::activate();
	}
}
register_activation_hook( __FILE__, 'jgor_st_activate' );
