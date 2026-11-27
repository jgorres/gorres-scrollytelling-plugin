<?php
/**
 * Additions to the admin screens.
 *
 * @package Gorres_Scrollytelling
 */

defined( 'ABSPATH' ) || exit;

/**
 * Adds the documentation and donation links to the row of the plugin in the
 * plugin list.
 *
 * The links follow version, author and details. Both leave the site and open
 * in a new tab, which is why they carry rel="noopener noreferrer". The
 * documentation is a help site that runs in WordPress Playground.
 *
 * The list of links passes through the filters of other plugins first, so it
 * is only touched when it still is an array.
 *
 * @param mixed $links Meta links of the row, an array of HTML strings.
 * @param mixed $file  Path of the plugin file, relative to the plugins directory.
 * @return mixed Links, for this plugin with the two links at the end.
 */
function jgor_st_plugin_row_meta( $links, $file ) {
	if ( ! is_array( $links ) || plugin_basename( JGOR_ST_FILE ) !== $file ) {
		return $links;
	}

	$links[] = sprintf(
		'<a href="%1$s" target="_blank" rel="noopener noreferrer">%2$s</a>',
		esc_url( JGOR_ST_HELP_URL ),
		esc_html__( 'Documentation', 'gorres-scrollytelling' )
	);

	$links[] = sprintf(
		'<a href="%1$s" target="_blank" rel="noopener noreferrer">%2$s</a>',
		esc_url( 'https://ko-fi.com/joerngorres/' ),
		esc_html__( 'Buy the plugin author a Mercedes-Benz 😉', 'gorres-scrollytelling' )
	);

	return $links;
}
add_filter( 'plugin_row_meta', 'jgor_st_plugin_row_meta', 10, 2 );

/**
 * Tells whether the plugin is in use on the current site.
 *
 * In use means: at least one published post of any post type (posts, pages,
 * synced patterns, templates) contains a block of this plugin. The review
 * notice calls this as its last condition, so the lookup only runs for
 * administrators whose request would otherwise be due.
 *
 * The result is cached in a transient for twelve hours, so the dashboard and
 * the plugin list trigger at most one LIKE query on the posts table in that
 * time. The transient stores 'yes' or 'no', because get_transient() returns
 * false for a missing value.
 *
 * @return bool True when a published post contains a Scrollytelling block.
 */
function jgor_st_is_in_use() {
	$cached = get_transient( 'jgor_st_review_notice_in_use' );

	if ( 'yes' === $cached || 'no' === $cached ) {
		return 'yes' === $cached;
	}

	global $wpdb;

	/*
	 * Every block of the plugin is serialised with this comment prefix.
	 * esc_like() escapes the wildcard characters of the fixed string, the
	 * value itself goes through prepare().
	 */
	$like = '%' . $wpdb->esc_like( '<!-- wp:gorres-scrollytelling/' ) . '%';

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- WP_Query cannot search the raw block markup; the result is cached in a transient right below.
	$post_id = $wpdb->get_var(
		$wpdb->prepare(
			"SELECT ID FROM {$wpdb->posts} WHERE post_status = %s AND post_content LIKE %s LIMIT 1",
			'publish',
			$like
		)
	);

	$in_use = null !== $post_id && (int) $post_id > 0;

	set_transient( 'jgor_st_review_notice_in_use', $in_use ? 'yes' : 'no', 12 * HOUR_IN_SECONDS );

	return $in_use;
}
