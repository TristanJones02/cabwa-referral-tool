<?php
/**
 * Imports the CLC Chart (providers.json) and CABWA's guides (resources.json).
 * Updates in place by slug, so it is safe to run again. Run with `npm run seed`.
 *
 * Only the data in the chart is imported. Contact emails for status links,
 * staff lines and notes are left for CABWA to fill in.
 */

$dir = __DIR__;
cabwa_ensure_area_terms();

$area_id = static function ( string $slug ): int {
	$t = get_term_by( 'slug', $slug, 'cabwa_area' );
	return $t ? (int) $t->term_id : 0;
};

$upsert = static function ( string $type, string $slug, string $title ): int {
	$found = get_posts( array( 'post_type' => $type, 'name' => $slug, 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids' ) );
	// The chart marks this clinic "NOT AVAILABLE UNTIL FURTHER NOTICE": kept as a draft so CABWA can bring it back.
	$status = 'sussex-street-night-clinic' === $slug ? 'draft' : 'publish';
	$args   = array( 'post_type' => $type, 'post_name' => $slug, 'post_title' => $title, 'post_status' => $status );
	if ( $found ) {
		$args['ID'] = $found[0];
	}
	return (int) wp_insert_post( wp_slash( $args ) );
};

$set = static function ( int $id, string $key, $value ): void {
	$field = cabwa_fields( get_post_type( $id ) )[ $key ];
	cabwa_save_field( $id, $key, $field, $value );
};

/* Organisations */
$orgs = json_decode( file_get_contents( $dir . '/providers.json' ), true );
$n    = 0;
$logos = 0;
foreach ( $orgs as $o ) {
	$id = $upsert( 'cabwa_org', $o['slug'], $o['name'] );

	$services = array();
	foreach ( $o['services'] as $g ) {
		if ( $g['heading'] ) {
			$services[] = rtrim( $g['heading'], ':' ) . ':';
		}
		foreach ( $g['items'] as $item ) {
			$services[] = '- ' . $item;
		}
	}
	$phones = array_map( static fn( $p ) => ( $p['label'] ? $p['label'] . ': ' : '' ) . $p['number'], $o['phones'] );

	$set( $id, 'formerly', $o['formerly'] );
	$set( $id, 'eligibility_text', $o['eligibility_text'] );
	$set( $id, 'services', implode( "\n", $services ) );
	$set( $id, 'excludes', implode( "\n", $o['excludes'] ) );
	$set( $id, 'fees', $o['fees'] );
	$set( $id, 'comments', $o['comments'] );
	$set( $id, 'phones', implode( "\n", $phones ) );
	$set( $id, 'websites', implode( "\n", $o['websites'] ) );
	$set( $id, 'emails', implode( "\n", $o['emails'] ) );
	$set( $id, 'contact_note', $o['contact_note'] );
	$set( $id, 'hours', $o['hours'] );
	$set( $id, 'locations', $o['locations'] );
	delete_post_meta( $id, 'address' ); // replaced by locations
	delete_post_meta( $id, 'outreach' );
	$set( $id, 'referral_only', $o['referral_only_via'] );
	$set( $id, 'area_rules', $o['area_rules'] ?? array() );

	$r = $o['rules'];
	$set( $id, 'rule_regions', $r['regions'] );
	foreach ( array( 'aboriginal', 'women', 'family_violence', 'disability', 'low_income' ) as $flag ) {
		$set( $id, 'rule_' . $flag, ! empty( $r[ $flag ] ) );
	}
	$men = (bool) preg_match( '/\bmen only\b/i', $r['other'] . ' ' . $o['eligibility_text'] );
	$set( $id, 'rule_men', $men );
	$set( $id, 'rule_age_min', $r['age_min'] ?? '' );
	$set( $id, 'rule_age_max', $r['age_max'] ?? '' );
	$set( $id, 'rule_other', $men ? trim( preg_replace( '/\bmen only\.?/i', '', $r['other'] ) ) : $r['other'] );

	$terms = array_filter( array_map( $area_id, array_merge( $o['areas'], $o['topics'] ) ) );
	wp_set_object_terms( $id, array_values( $terms ), 'cabwa_area' );

	// Logo: the site icon from the organisation's own website (seed/logos), kept once set.
	$logo = __DIR__ . '/logos/' . $o['slug'] . '.png';
	if ( is_readable( $logo ) && ! get_post_thumbnail_id( $id ) ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$tmp = wp_tempnam( $o['slug'] . '.png' );
		copy( $logo, $tmp ); // sideloading moves the file
		$att = media_handle_sideload( array( 'name' => $o['slug'] . '-logo.png', 'tmp_name' => $tmp ), $id, $o['name'] . ' logo' );
		if ( ! is_wp_error( $att ) ) {
			set_post_thumbnail( $id, $att );
			++$logos;
		}
	}
	++$n;
}
echo "Organisations: $n, logos added: $logos\n";

/* Information links */
$res = json_decode( file_get_contents( $dir . '/resources.json' ), true );
foreach ( $res as $r ) {
	$id = $upsert( 'cabwa_resource', sanitize_title( $r['title'] ), $r['title'] );
	$set( $id, 'url', $r['url'] );
	$set( $id, 'publisher', $r['publisher'] );
	$set( $id, 'summary', $r['summary'] );
	wp_set_object_terms( $id, array_values( array_filter( array_map( $area_id, $r['areas'] ) ) ), 'cabwa_area' );
}
echo 'Information links: ' . count( $res ) . "\n";
