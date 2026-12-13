<?php
/**
 * Anonymous usage counts for CABWA: legal type, location and referral result.
 *
 * Nothing here can identify a person. Each visit gets a random id that
 * lives only in the browser tab (sessionStorage) and is replaced for every
 * new client, so people can be counted without IP addresses, cookies or
 * accounts. Only the region is kept, never the suburb or postcode.
 *
 * One row per outcome:
 *   Public finder  one row per visit and problem, updated as answers change,
 *                  so it holds where that person ended up.
 *   Workspace      one row per service on a printout that was printed or
 *                  downloaded, or a "none" row when staff moved on to the
 *                  next client without giving a referral.
 *
 * Its own table rather than posts or meta: thousands of small rows a month
 * that are only ever counted, never edited, and would bloat wp_posts.
 */

defined( 'ABSPATH' ) || exit;

const CABWA_EVENTS_DB = 3; // 2: branch and channel (interview or telephone). 3: branch holds an office name

function cabwa_events_table(): string {
	global $wpdb;
	return $wpdb->prefix . 'cabwa_events';
}

add_action(
	'init',
	static function () {
		if ( (int) get_option( 'cabwa_events_db' ) === CABWA_EVENTS_DB ) {
			return;
		}
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta(
			'CREATE TABLE ' . cabwa_events_table() . " (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				created_at datetime NOT NULL,
				updated_at datetime NOT NULL,
				dedupe char(40) NOT NULL,
				visit char(16) NOT NULL,
				source varchar(10) NOT NULL,
				area varchar(80) NOT NULL DEFAULT '',
				topic varchar(80) NOT NULL DEFAULT '',
				region varchar(40) NOT NULL DEFAULT '',
				result varchar(10) NOT NULL,
				org_id bigint(20) unsigned NOT NULL DEFAULT 0,
				staff_org bigint(20) unsigned NOT NULL DEFAULT 0,
				branch varchar(80) NOT NULL DEFAULT '',
				channel varchar(10) NOT NULL DEFAULT '',
				PRIMARY KEY  (id),
				UNIQUE KEY dedupe (dedupe),
				KEY created_at (created_at)
			) {$wpdb->get_charset_collate()};"
		);
		update_option( 'cabwa_events_db', CABWA_EVENTS_DB, false );
	}
);

add_action(
	'rest_api_init',
	static function () {
		register_rest_route(
			'cabwa/v1',
			'/event',
			array(
				'methods'             => 'POST',
				'permission_callback' => static fn( WP_REST_Request $r ) => 'workspace' !== $r['source'] || cabwa_is_staff(),
				'callback'            => 'cabwa_record_event',
				'args'                => array(
					'visit'  => array( 'type' => 'string', 'required' => true, 'pattern' => '^[a-f0-9]{16}$' ),
					'source' => array( 'type' => 'string', 'required' => true, 'enum' => array( 'finder', 'workspace' ) ),
					'area'   => array( 'type' => 'string', 'default' => '' ),
					'topic'  => array( 'type' => 'string', 'default' => '' ),
					'region' => array( 'type' => 'string', 'default' => '' ),
					'result' => array( 'type' => 'string', 'required' => true, 'enum' => array( 'org', 'info', 'none' ) ),
					'orgs'   => array( 'type' => 'array', 'items' => array( 'type' => 'integer' ), 'default' => array(), 'maxItems' => 30 ),
					'channel' => array( 'type' => 'string', 'default' => '', 'enum' => array( '', 'interview', 'phone' ) ),
					'office'  => array( 'type' => 'string', 'default' => '' ),
				),
			)
		);
	}
);

/** Stores one outcome. Unknown values are dropped rather than trusted. */
function cabwa_record_event( WP_REST_Request $r ): WP_REST_Response {
	global $wpdb;
	// Per address, not per visit (a visit id is made by the browser): high enough for a busy shared office, low enough to stop a flood.
	if ( ! cabwa_rate_ok( 'event|' . cabwa_visitor(), 600 ) ) {
		return new WP_REST_Response( null, 204 );
	}
	$visit  = (string) $r['visit'];
	$source = (string) $r['source'];
	$area   = cabwa_known_area( (string) $r['area'] );
	$topic  = $area ? cabwa_known_area( (string) $r['topic'], $area ) : '';
	$region = (string) $r['region'];
	$region = 'skip' === $region || isset( cabwa_regions()[ $region ] ) ? $region : '';
	$result = (string) $r['result'];
	$orgs   = 'org' === $result ? array_values( array_filter( array_map( 'absint', (array) $r['orgs'] ), static fn( $id ) => 'cabwa_org' === get_post_type( $id ) ) ) : array( 0 );
	if ( ! $orgs ) {
		return new WP_REST_Response( null, 204 );
	}
	$staff_org = 'workspace' === $source ? cabwa_user_org_id( get_current_user_id() ) : 0;
	// The office they chose, if it is one of their organisation's (CABWA's branches for CABWA staff).
	$branch  = 'workspace' === $source && in_array( (string) $r['office'], cabwa_offices( cabwa_user_office_org( get_current_user_id() ) ), true ) ? (string) $r['office'] : '';
	$channel = 'workspace' === $source && cabwa_track_channel() ? (string) $r['channel'] : '';
	$now       = current_time( 'mysql', true );

	foreach ( $orgs as $org ) {
		// Finder: one row per person and problem, kept up to date. Workspace: one per referral given.
		$key = 'finder' === $source ? "f|$visit|$area|$topic" : "w|$visit|$org";
		$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				'INSERT INTO ' . cabwa_events_table() . ' (created_at, updated_at, dedupe, visit, source, area, topic, region, result, org_id, staff_org, branch, channel)
				VALUES (%s, %s, %s, %s, %s, %s, %s, %s, %s, %d, %d, %s, %s)
				ON DUPLICATE KEY UPDATE updated_at = VALUES(updated_at), area = VALUES(area), topic = VALUES(topic), region = VALUES(region), result = VALUES(result), org_id = VALUES(org_id), channel = VALUES(channel), branch = VALUES(branch)',
				$now, $now, sha1( $key ), $visit, $source, $area, $topic, $region, $result, $org, $staff_org, $branch, $channel
			)
		);
	}
	// A referral replaces an earlier "none" for the same client.
	if ( 'workspace' === $source && 'org' === $result ) {
		$wpdb->delete( cabwa_events_table(), array( 'dedupe' => sha1( "w|$visit|0" ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}
	return new WP_REST_Response( null, 204 );
}

/** The slug back if it is a legal area (or a topic under $parent), else ''. */
function cabwa_known_area( string $slug, string $parent = '' ): string {
	if ( ! $slug || 'any' === $slug ) {
		return '';
	}
	$t = get_term_by( 'slug', $slug, 'cabwa_area' );
	if ( ! $t ) {
		return '';
	}
	if ( $parent ) {
		$p = get_term_by( 'slug', $parent, 'cabwa_area' );
		return $p && $t->parent === $p->term_id ? $slug : '';
	}
	return 0 === $t->parent ? $slug : '';
}

