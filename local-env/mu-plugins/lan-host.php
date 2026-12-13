<?php
/**
 * Local dev only: serve the site on whatever host it was opened from, so a
 * phone or another computer on the same network can use http://<lan-ip>:8892.
 * wp-env pins WP_HOME/WP_SITEURL to localhost in wp-config.php, so links are
 * rewritten instead. Only private network addresses are trusted.
 */
if ( ! defined( 'WP_ENVIRONMENT_TYPE' ) || WP_ENVIRONMENT_TYPE !== 'local' ) {
	return;
}
$cabwa_host = $_SERVER['HTTP_HOST'] ?? '';
if ( ! preg_match( '/^(10\.\d+\.\d+\.\d+|192\.168\.\d+\.\d+|172\.(1[6-9]|2\d|3[01])\.\d+\.\d+)(:\d+)?$/', $cabwa_host ) ) {
	return;
}
$cabwa_from = [ 'http://localhost:8892', 'http:\/\/localhost:8892', 'localhost:8892' ];
$cabwa_to   = [ 'http://' . $cabwa_host, 'http:\/\/' . $cabwa_host, $cabwa_host ];
$cabwa_swap = fn( $s ) => is_string( $s ) ? str_replace( $cabwa_from, $cabwa_to, $s ) : $s;
foreach ( [ 'home_url', 'site_url', 'content_url', 'plugins_url', 'includes_url', 'wp_redirect', 'login_url', 'logout_url' ] as $cabwa_f ) {
	add_filter( $cabwa_f, $cabwa_swap, 999 );
}
ob_start( $cabwa_swap );
