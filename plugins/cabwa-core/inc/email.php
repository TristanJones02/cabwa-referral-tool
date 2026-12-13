<?php
/**
 * "Email this to me": sends the results on screen to the address given, once.
 * Nothing is stored: not the address, not the answers.
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'rest_api_init',
	static function () {
		register_rest_route(
			'cabwa/v1',
			'/email',
			array(
				'methods'             => 'POST',
				'permission_callback' => '__return_true',
				'callback'            => 'cabwa_email_results',
				'args'                => array(
					'email'     => array( 'type' => 'string', 'required' => true ),
					'orgs'      => array( 'type' => 'array', 'items' => array( 'type' => 'integer' ), 'default' => array() ),
					'resources' => array( 'type' => 'array', 'items' => array( 'type' => 'string' ), 'default' => array() ),
					'link'      => array( 'type' => 'string', 'default' => '' ),
				),
			)
		);
	}
);

function cabwa_email_results( WP_REST_Request $req ) {
	$email = sanitize_email( (string) $req['email'] );
	if ( ! is_email( $email ) ) {
		return new WP_Error( 'cabwa_email', 'Please check the email address.', array( 'status' => 400 ) );
	}
	if ( ! cabwa_rate_ok( 'results-ip:' . cabwa_visitor(), 5 ) || ! cabwa_rate_ok( 'results-mail:' . strtolower( $email ) ) ) {
		return new WP_Error( 'cabwa_email', 'Too many emails sent. Please try again in an hour, or print the page.', array( 'status' => 429 ) );
	}

	$org_ids = array_slice( array_filter( array_map( 'absint', (array) $req['orgs'] ) ), 0, 12 );
	$lines   = array( 'Hello,', '', 'Here are the services you found on the Citizens Advice Bureau of WA referral tool.', '' );

	foreach ( $org_ids as $i => $id ) {
		if ( 'cabwa_org' !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) ) {
			continue;
		}
		$org     = cabwa_org_data( $id );
		$lines[] = ( 0 === $i ? 'BEST PLACE TO START: ' : '' ) . $org['name'];
		if ( 'open' !== $org['status']['key'] ) {
			$lines[] = $org['status']['label'] . ( $org['status']['note'] ? '. ' . $org['status']['note'] : '' );
		}
		if ( $org['referralOnly'] ) {
			$lines[] = $org['referralOnly'];
		}
		foreach ( $org['phones'] as $p ) {
			$lines[] = 'Phone' . ( $p['label'] ? ' (' . $p['label'] . ')' : '' ) . ': ' . $p['number'];
		}
		foreach ( $org['websites'] as $w ) {
			$lines[] = 'Website: ' . cabwa_web_url( $w );
		}
		foreach ( $org['emails'] as $m ) {
			$lines[] = 'Email: ' . $m;
		}
		if ( $org['intakeForm'] ) {
			$lines[] = 'Online enquiry form: ' . $org['intakeForm'];
		}
		if ( $org['contactNote'] ) {
			$lines[] = $org['contactNote'];
		}
		if ( $org['hours'] ) {
			$lines[] = 'Hours: ' . implode( '; ', cabwa_hours_lines( $org['hours'] ) );
		}
		foreach ( $org['locations'] as $l ) {
			if ( 'office' !== $l['kind'] ) {
				continue;
			}
			$lines[] = $l['name'] . ' office: ' . implode( ', ', array_filter( array_merge(
				cabwa_address_lines( $l ),
				array_map( static fn( $p ) => ( $p['label'] ? $p['label'] . ' ' : '' ) . $p['number'], $l['phones'] ),
				cabwa_hours_lines( $l['hours'] ),
				array( $l['note'] )
			) ) );
		}
		if ( $org['fees'] ) {
			$lines[] = 'Cost: ' . $org['fees'];
		}
		if ( $org['eligibility'] ) {
			$lines[] = 'Who they help: ' . cabwa_one_line( $org['eligibility'] );
		}
		$lines[] = 'Full details: ' . $org['url'];
		$lines[] = '';
	}

	// Only links that are really information links on this site.
	$known = wp_list_pluck( cabwa_all_resources(), 'title', 'url' );
	$res   = array_values( array_intersect( array_slice( (array) $req['resources'], 0, 10 ), array_keys( $known ) ) );
	if ( $res ) {
		$lines[] = 'READ MORE';
		foreach ( $res as $url ) {
			$lines[] = $known[ $url ] . ': ' . $url;
		}
		$lines[] = '';
	}
	if ( count( $lines ) <= 4 ) {
		return new WP_Error( 'cabwa_email', 'There is nothing to send yet.', array( 'status' => 400 ) );
	}

	$link = (string) $req['link'];
	if ( $link && str_starts_with( $link, home_url( '/' ) ) ) {
		$lines[] = 'See these results again: ' . esc_url_raw( $link );
	}
	$s       = cabwa_settings();
	$lines[] = 'Not sure where to go? Call the Citizens Advice Bureau on ' . $s['phone'] . ' (' . $s['phone_hours'] . ').';
	$lines[] = '';
	$lines[] = 'Details can change. Please check with the service before you visit.';
	$lines[] = 'We sent this once because you asked. We have not kept your email address.';

	$ok = cabwa_mail( $email, 'Your legal help results from the Citizens Advice Bureau of WA', implode( "\n", $lines ) );
	return $ok
		? new WP_REST_Response( array( 'sent' => true ), 200 )
		: new WP_Error( 'cabwa_email', 'That did not send. Please print the page instead.', array( 'status' => 500 ) );
}

/** Joins lines with commas, without doubling punctuation already there. */
function cabwa_one_line( string $text ): string {
	$lines = cabwa_lines( $text );
	$out   = '';
	foreach ( $lines as $i => $line ) {
		$out .= ( 0 === $i ? '' : ( preg_match( '/[,:.;]$/', $out ) ? ' ' : ', ' ) ) . $line;
	}
	return $out;
}
