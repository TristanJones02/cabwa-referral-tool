<?php
/**
 * Pick a page from the CABWA website for an Information link. Searches the
 * site's public WordPress search (no sign-in), from this server so the
 * browser never talks to it directly. The picked title and address are
 * saved on the link, so links keep working if the site is slow or down.
 */

defined( 'ABSPATH' ) || exit;

const CABWA_SITE_URL = 'https://cabwa.com.au';

add_action(
	'rest_api_init',
	static function () {
		register_rest_route(
			'cabwa/v1',
			'/site-pages',
			array(
				'methods'             => 'GET',
				'permission_callback' => static fn() => current_user_can( 'edit_posts' ),
				'callback'            => 'cabwa_site_pages',
				'args'                => array(
					'q' => array( 'type' => 'string', 'required' => true, 'minLength' => 2, 'maxLength' => 80 ),
				),
			)
		);
	}
);

function cabwa_site_pages( WP_REST_Request $r ) {
	$q     = sanitize_text_field( (string) $r['q'] );
	$cache = 'cabwa_site_' . md5( strtolower( $q ) );
	$found = get_transient( $cache );
	if ( false !== $found ) {
		return rest_ensure_response( $found );
	}

	$url = add_query_arg(
		array(
			'search'   => rawurlencode( $q ),
			'type'     => 'post',
			'per_page' => 10,
			'_fields'  => 'title,url,subtype',
		),
		CABWA_SITE_URL . '/wp-json/wp/v2/search'
	);
	$res = wp_remote_get( $url, array( 'timeout' => 8 ) );
	if ( is_wp_error( $res ) || 200 !== wp_remote_retrieve_response_code( $res ) ) {
		return new WP_Error( 'cabwa_site_down', 'Could not reach cabwa.com.au.', array( 'status' => 502 ) );
	}

	$found = array();
	foreach ( (array) json_decode( wp_remote_retrieve_body( $res ), true ) as $row ) {
		$link = esc_url_raw( (string) ( $row['url'] ?? '' ) );
		if ( ! $link || 0 !== strpos( $link, CABWA_SITE_URL . '/' ) ) {
			continue;
		}
		$found[] = array(
			'title' => preg_replace( '/^[\s\x{00a0}]+|[\s\x{00a0}]+$/u', '', html_entity_decode( wp_strip_all_tags( (string) ( $row['title'] ?? '' ) ), ENT_QUOTES, 'UTF-8' ) ),
			'url'   => $link,
			'kind'  => 'page' === ( $row['subtype'] ?? '' ) ? 'Page' : 'Article',
		);
	}
	set_transient( $cache, $found, 10 * MINUTE_IN_SECONDS );
	return rest_ensure_response( $found );
}

/** The search box at the top of the Link details box. */
add_action(
	'cabwa_before_fields',
	static function ( WP_Post $post, string $group ) {
		if ( 'resource' !== $group ) {
			return;
		}
		?>
		<div class="cabwa-field cabwa-site">
			<label for="cabwa-site-q">Find a page on cabwa.com.au</label>
			<input id="cabwa-site-q" type="search" class="widefat" autocomplete="off" placeholder="e.g. tenancy" aria-controls="cabwa-site-list">
			<p class="cabwa-site__status" aria-live="polite"></p>
			<ul id="cabwa-site-list" class="cabwa-site__list"></ul>
		</div>
		<?php
	},
	10,
	2
);

add_action(
	'admin_enqueue_scripts',
	static function ( string $hook ) {
		if ( in_array( $hook, array( 'post.php', 'post-new.php' ), true ) && 'cabwa_resource' === get_current_screen()->post_type ) {
			wp_enqueue_script( 'cabwa-site-pages', CABWA_CORE_URL . 'assets/site-pages.js', array( 'wp-api-fetch' ), (string) filemtime( CABWA_CORE_DIR . 'assets/site-pages.js' ), true );
		}
	}
);

add_action(
	'admin_head',
	static function () {
		$screen = get_current_screen();
		if ( ! $screen || 'cabwa_resource' !== $screen->post_type || 'post' !== $screen->base ) {
			return;
		}
		?>
		<style>
			.cabwa-site { padding-bottom: 12px; border-bottom: 1px solid #f0f0f1; }
			.cabwa-site__status { margin: 6px 0 0; color: #646970; }
			.cabwa-site__status:empty { display: none; }
			.cabwa-site__list { margin: 6px 0 0; border: 1px solid #dcdcde; border-radius: 2px; }
			.cabwa-site__list:empty { display: none; }
			.cabwa-site__list li { margin: 0; border-top: 1px solid #f0f0f1; }
			.cabwa-site__list li:first-child { border-top: 0; }
			.cabwa-site__list button { display: block; width: 100%; padding: 8px 10px; border: 0; background: none; text-align: left; cursor: pointer; }
			.cabwa-site__list button:hover, .cabwa-site__list button:focus { background: #f0f6fc; outline: none; box-shadow: inset 2px 0 0 #2271b1; }
			.cabwa-site__title { display: block; color: #1d2327; font-weight: 600; }
			.cabwa-site__url { display: block; color: #646970; font-size: 12px; overflow-wrap: anywhere; }
		</style>
		<?php
	}
);
