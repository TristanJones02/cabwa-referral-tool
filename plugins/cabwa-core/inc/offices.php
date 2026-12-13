<?php
/**
 * Organisations that use the workspace, and the office each person works from.
 *
 *  - "Uses the workspace only" (field workspace_only): an organisation that
 *    refers people but does not take referrals. It is hidden wherever
 *    listings are offered as services (finder, workspace results, CLC chart,
 *    Home, due checks, check-in emails), so its staff can still be linked to
 *    it and pick one of its offices. Lists that must include it pass
 *    'cabwa_all' => true.
 *  - Offices: an organisation's offices (locations of kind "office") are what
 *    its staff choose from in the workspace. CABWA's staff use CABWA's own
 *    listing (Settings, Referral tool), whose offices are its branches.
 */

defined( 'ABSPATH' ) || exit;

/** Hides workspace-only organisations from every listing query that does not ask for them. */
add_action(
	'pre_get_posts',
	static function ( WP_Query $q ) {
		if ( 'cabwa_org' !== $q->get( 'post_type' ) || $q->get( 'cabwa_all' ) ) {
			return;
		}
		// The Organisations screen lists everything, marked (see display_post_states below).
		if ( is_admin() && $q->is_main_query() ) {
			return;
		}
		$meta   = (array) $q->get( 'meta_query' );
		$meta[] = array(
			'relation' => 'OR',
			array( 'key' => 'workspace_only', 'compare' => 'NOT EXISTS' ),
			array( 'key' => 'workspace_only', 'value' => '1', 'compare' => '!=' ),
		);
		$q->set( 'meta_query', $meta ); // phpcs:ignore WordPress.DB.SlowDBQuery -- tens of listings
	}
);

add_filter(
	'display_post_states',
	static function ( array $states, WP_Post $post ): array {
		if ( 'cabwa_org' === $post->post_type && get_post_meta( $post->ID, 'workspace_only', true ) ) {
			$states['cabwa_workspace_only'] = 'Workspace only';
		}
		return $states;
	},
	10,
	2
);

/** A workspace-only listing's own page is not public. */
add_action(
	'template_redirect',
	static function () {
		if ( is_singular( 'cabwa_org' ) && get_post_meta( get_queried_object_id(), 'workspace_only', true ) && ! current_user_can( 'edit_posts' ) ) {
			global $wp_query;
			$wp_query->set_404();
			status_header( 404 );
		}
	}
);

/** CABWA's own listing: chosen in Settings, else the one named "Citizens Advice Bureau". */
function cabwa_home_org_id(): int {
	$id = (int) cabwa_settings()['cabwa_org'];
	if ( $id && 'cabwa_org' === get_post_type( $id ) ) {
		return $id;
	}
	static $found = null;
	if ( null === $found ) {
		global $wpdb;
		$found = (int) $wpdb->get_var( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'cabwa_org' AND post_status = 'publish' AND post_title LIKE 'Citizens Advice Bureau%' ORDER BY ID LIMIT 1" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}
	return $found;
}

/** The listing whose offices a person picks from: their organisation's, or CABWA's for CABWA staff. */
function cabwa_user_office_org( int $user_id ): int {
	return cabwa_user_org_id( $user_id ) ?: cabwa_home_org_id();
}

/**
 * An organisation's office names, in the listing's order. Places they only
 * visit are left out.
 *
 * @return list<string>
 */
function cabwa_offices( int $org_id ): array {
	if ( ! $org_id ) {
		return array();
	}
	$names = array();
	foreach ( cabwa_clean_locations( get_post_meta( $org_id, 'locations', true ) ) as $loc ) {
		if ( 'office' === $loc['kind'] ) {
			$names[] = $loc['name'];
		}
	}
	return array_values( array_unique( $names ) );
}
