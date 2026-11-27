<?php
/**
 * Uninstall: removes every piece of data created by the plugin.
 *
 * Only executed when the plugin is deleted from the admin screen. Block content
 * lives in the posts themselves and is deliberately left untouched. The only
 * data the plugin stores belong to the review notice: the installation
 * timestamp per site, the per-user decisions and the cached answer to "is a
 * block in use". On multisite every site of the network is cleaned.
 *
 * @package Gorres_Scrollytelling
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/*
 * The review notice class knows its own option and user meta keys; the
 * file_exists() check keeps a partial deployment from fataling the uninstall.
 */
$jgor_st_review_notice_file = __DIR__ . '/includes/class-jgor-st-review-notice.php';
if ( file_exists( $jgor_st_review_notice_file ) ) {
	require_once $jgor_st_review_notice_file;
}

/**
 * Removes the data of the current site.
 *
 * Called once on single sites and once per site inside the switch_to_blog()
 * loop on multisite. Any future key that starts with jgor_st_ has to be
 * deleted here as well.
 *
 * @return void
 */
function jgor_st_uninstall_site() {
	if ( class_exists( 'JGOR_ST_Review_Notice' ) ) {
		JGOR_ST_Review_Notice::uninstall();
	}

	delete_transient( 'jgor_st_review_notice_in_use' );
}

if ( is_multisite() ) {
	// 'number' => 0 lifts the default limit of 100 sites.
	$jgor_st_sites = get_sites(
		array(
			'fields'     => 'ids',
			'number'     => 0,
			'network_id' => get_current_network_id(),
		)
	);

	foreach ( $jgor_st_sites as $jgor_st_site_id ) {
		switch_to_blog( (int) $jgor_st_site_id );
		jgor_st_uninstall_site();
		restore_current_blog();
	}
} else {
	jgor_st_uninstall_site();
}
