<?php
/**
 * Post types and taxonomies.
 *
 *  cabwa_org       An organisation people are referred to (a community legal
 *                  centre, Legal Aid, a support service). One per row of the
 *                  CLC Chart.
 *  cabwa_resource  A fact sheet or trusted page for the information pathway.
 *  cabwa_area      Legal area (top level) and topic (child), shared by both.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', 'cabwa_register_content_model' );
add_action( 'after_setup_theme', static fn() => add_theme_support( 'post-thumbnails', array( 'cabwa_org' ) ), 20 );

function cabwa_register_content_model(): void {
	$common = array(
		'show_ui'         => true,
		'show_in_rest'    => true,
		'capability_type' => 'post',
		'map_meta_cap'    => true,
		// Fields only: every record has the same shape, nothing to lay out.
		'supports'        => array( 'title', 'revisions' ),
	);

	register_post_type(
		'cabwa_org',
		$common + array(
			'public'        => true,
			'has_archive'   => false,
			// The featured image is the organisation's logo: a small square, shown beside its name.
			'supports'      => array( 'title', 'revisions', 'thumbnail' ),
			'labels'        => cabwa_labels( 'Organisation', 'Organisations' ) + array(
				'featured_image'        => 'Logo',
				'set_featured_image'    => 'Set logo',
				'remove_featured_image' => 'Remove logo',
				'use_featured_image'    => 'Use as logo',
			),
			'menu_icon'     => 'dashicons-building',
			'menu_position' => 5,
			'rewrite'       => array( 'slug' => 'organisations', 'with_front' => false ),
		)
	);

	register_post_type(
		'cabwa_resource',
		$common + array(
			// Resources are links out; they have no page of their own.
			'public'              => false,
			'publicly_queryable'  => false,
			'exclude_from_search' => true,
			'labels'              => cabwa_labels( 'Information link', 'Information links' ),
			'menu_icon'           => 'dashicons-media-document',
			'menu_position'       => 6,
		)
	);

	register_taxonomy(
		'cabwa_area',
		array( 'cabwa_org', 'cabwa_resource' ),
		array(
			'public'            => false,
			'show_ui'           => true,
			'show_in_rest'      => true,
			'show_admin_column' => true,
			'hierarchical'      => true,
			'labels'            => array(
				'parent_item'              => 'Legal area',
				'parent_item_colon'        => 'Legal area:',
				'name_field_description'   => '',
				'slug_field_description'   => '',
				'parent_field_description' => 'Leave empty for a legal area. Pick one for a topic.',
				'desc_field_description'   => 'Shown under a legal area in the finder.',
			) + cabwa_labels( 'Legal area or topic', 'Legal areas and topics' ),
		)
	);
}

function cabwa_labels( string $singular, string $plural ): array {
	return array(
		'name'          => $plural,
		'singular_name' => $singular,
		'add_new_item'  => "Add $singular",
		'add_new'       => "Add $singular",
		'edit_item'     => "Edit $singular",
		'new_item'      => "New $singular",
		'view_item'     => "View $singular",
		'search_items'  => "Search $plural",
		'not_found'     => 'Nothing found',
		'all_items'     => "All $plural",
		'menu_name'     => $plural,
	);
}

/** Our records use the classic screen with fields; the block editor stays off. */
add_filter(
	'use_block_editor_for_post_type',
	static fn( bool $use, string $post_type ): bool => in_array( $post_type, cabwa_post_types(), true ) ? false : $use,
	10,
	2
);

function cabwa_post_types(): array {
	return array( 'cabwa_org', 'cabwa_resource' );
}

/** Creates the area and topic terms from cabwa_area_vocab() if missing. */
function cabwa_ensure_area_terms(): void {
	foreach ( cabwa_area_vocab() as $slug => $area ) {
		$parent = term_exists( $slug, 'cabwa_area' );
		if ( ! $parent ) {
			$parent = wp_insert_term( $area['label'], 'cabwa_area', array( 'slug' => $slug, 'description' => $area['hint'] ) );
		}
		if ( is_wp_error( $parent ) ) {
			continue;
		}
		$parent_id = (int) $parent['term_id'];
		foreach ( $area['topics'] as $topic_slug => $label ) {
			if ( ! term_exists( $topic_slug, 'cabwa_area' ) ) {
				wp_insert_term( $label, 'cabwa_area', array( 'slug' => $topic_slug, 'parent' => $parent_id ) );
			}
		}
	}
}
