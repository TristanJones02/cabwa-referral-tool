<?php
/**
 * One-time local setup: theme, permalinks, pages, roles and area terms.
 * Run with `npm run setup`. Safe to run again.
 */

switch_theme( 'cabwa' );
update_option( 'permalink_structure', '/%postname%/' );
update_option( 'blogname', 'Find legal help' );
update_option( 'blogdescription', 'Citizens Advice Bureau of WA' );
update_option( 'timezone_string', 'Australia/Perth' );
update_option( 'date_format', 'd/m/Y' );

$pages = array(
	'home'      => 'Find legal help',
	'workspace' => 'Referral workspace',
);
foreach ( $pages as $slug => $title ) {
	$page = get_page_by_path( $slug );
	$id   = $page ? $page->ID : wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => $slug, 'post_title' => $title ) );
	if ( 'home' === $slug ) {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $id );
	}
}

cabwa_register_roles();
cabwa_ensure_area_terms();
flush_rewrite_rules();
echo "Setup done.\n";
