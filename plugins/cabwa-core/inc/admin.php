<?php
/**
 * wp-admin for CABWA staff: the Organisations list, and the small
 * edit-screen styles and helpers.
 */

defined( 'ABSPATH' ) || exit;

/* ---------- Menu ----------
 * Organisations, Information links, Legal areas, Reports: one item each.
 * Legal areas are shared by organisations and information links, so they get
 * their own item rather than a copy under each.
 */

const CABWA_AREAS_MENU = 'edit-tags.php?taxonomy=cabwa_area&post_type=cabwa_org';

add_action(
	'admin_menu',
	static function () {
		add_menu_page( 'Legal areas and topics', 'Legal areas', 'manage_categories', CABWA_AREAS_MENU, '', 'dashicons-category', '7.2' ); // WordPress moves Organisations (5) to 6 and Information links to 7
		foreach ( cabwa_post_types() as $type ) {
			remove_submenu_page( 'edit.php?post_type=' . $type, 'edit-tags.php?taxonomy=cabwa_area&amp;post_type=' . $type );
		}
	},
	20
);

// On the legal areas screens, highlight the Legal areas item, whichever post type the link came from.
add_filter( 'parent_file', static fn( $file ) => 'cabwa_area' === ( get_current_screen()->taxonomy ?? '' ) ? CABWA_AREAS_MENU : $file );
add_filter( 'submenu_file', static fn( $file ) => 'cabwa_area' === ( get_current_screen()->taxonomy ?? '' ) ? CABWA_AREAS_MENU : $file );

/* ---------- What CABWA does not use ----------
 * The site is the finder, the workspace and the listings: no blog posts or
 * comments, and its two pages are laid out by the theme. Their menus, "New"
 * links and the Quick Draft box are hidden. Nothing is deleted, and an admin
 * can still reach a screen by its address.
 */

add_action(
	'admin_menu',
	static function () {
		remove_menu_page( 'edit.php' );
		remove_menu_page( 'edit.php?post_type=page' );
		remove_menu_page( 'edit-comments.php' );
	},
	99
);

add_action(
	'admin_bar_menu',
	static function ( WP_Admin_Bar $bar ) {
		$bar->remove_node( 'comments' );
		$bar->remove_node( 'new-post' );
		$bar->remove_node( 'new-page' );
		$new = $bar->get_node( 'new-content' );
		if ( $new ) {
			$new->href = admin_url( 'post-new.php?post_type=cabwa_org' );
			$bar->add_node( (array) $new );
		}
	},
	99
);

// WordPress's dashboard is only seen by people who cannot manage listings (the rest get Home, inc/dashboard.php).
add_action(
	'wp_dashboard_setup',
	static function () {
		remove_meta_box( 'dashboard_quick_press', 'dashboard', 'side' );
		remove_meta_box( 'dashboard_right_now', 'dashboard', 'normal' );
		remove_meta_box( 'dashboard_activity', 'dashboard', 'normal' );
		remove_meta_box( 'dashboard_primary', 'dashboard', 'side' );
	}
);
add_action( 'admin_init', static fn() => remove_action( 'welcome_panel', 'wp_welcome_panel' ) ); // core adds it after plugins load

// No comment forms anywhere, so nothing can come in to moderate.
add_filter( 'comments_open', '__return_false' );
add_filter( 'pings_open', '__return_false' );

/* ---------- No Quick Edit ---------- */

add_filter(
	'post_row_actions',
	static function ( array $actions, WP_Post $post ) {
		if ( in_array( $post->post_type, cabwa_post_types(), true ) ) {
			unset( $actions['inline hide-if-no-js'] );
		}
		return $actions;
	},
	5,
	2
);
add_filter(
	'tag_row_actions',
	static function ( array $actions, WP_Term $term ) {
		if ( 'cabwa_area' === $term->taxonomy ) {
			unset( $actions['inline hide-if-no-js'] );
		}
		return $actions;
	},
	10,
	2
);

/* ---------- Legal areas screen ---------- */

// All 81 on one page so the areas and their topics read as one list.
add_filter( 'edit_cabwa_area_per_page', static fn( $n ) => 20 === (int) $n ? 200 : $n );

add_filter( 'screen_options_show_screen', static fn( $show, $screen ) => 'edit-cabwa_area' === $screen->id ? false : $show, 10, 2 );

// Staff never need the slug: WordPress makes it from the name.
add_filter(
	'manage_edit-cabwa_area_columns',
	static function ( array $cols ) {
		unset( $cols['slug'] );
		return $cols;
	}
);

add_action(
	'admin_head-edit-tags.php',
	static function () {
		if ( 'cabwa_area' !== ( get_current_screen()->taxonomy ?? '' ) ) {
			return;
		}
		?>
		<style>
			.taxonomy-cabwa_area .search-form .search-box { margin: -42px 0 0; } /* beside the heading, not on its own row */
			.taxonomy-cabwa_area #addtag .term-slug-wrap { display: none; }
			.taxonomy-cabwa_area .form-wrap h2 { margin-top: 4px; }
		</style>
		<?php
	}
);

/* ---------- The Organisations list ----------
 * Five short columns: name, status (only when it is not the usual), legal
 * areas (top level only; topics are on the edit screen), last checked and
 * last edited. Filters: due for a check, never confirmed, and legal area.
 */

add_filter(
	'manage_cabwa_org_posts_columns',
	static fn( array $cols ) => array(
		'cb'           => $cols['cb'] ?? '',
		'cabwa_logo'   => '<span class="screen-reader-text">Logo</span>',
		'title'        => 'Organisation',
		'cabwa_status' => 'Status',
		'cabwa_areas'  => 'Legal areas',
		'cabwa_check'  => 'Last checked',
		'cabwa_edited' => 'Last edited',
		'cabwa_view'   => '<span class="screen-reader-text">Preview</span>',
	)
);

/** "Today", "Yesterday", "5 days ago", "3 weeks ago", "4 months ago" or "2 years ago", in Perth days. */
function cabwa_ago( string $ymd ): string {
	$then = date_create_immutable( $ymd, wp_timezone() );
	$now  = date_create_immutable( wp_date( 'Y-m-d' ), wp_timezone() );
	if ( ! $then || $then > $now ) {
		return cabwa_date( $ymd );
	}
	$d    = (int) $then->diff( $now )->days;
	$plur = static fn( int $n, string $unit ) => $n . ' ' . $unit . ( 1 === $n ? '' : 's' ) . ' ago';
	return match ( true ) {
		0 === $d  => 'Today',
		1 === $d  => 'Yesterday',
		$d < 14   => $plur( $d, 'day' ),
		$d < 60   => $plur( intdiv( $d, 7 ), 'week' ),
		$d < 360  => $plur( intdiv( $d, 30 ), 'month' ),
		default   => $plur( max( 1, intdiv( $d, 365 ) ), 'year' ),
	};
}

/** The relative date, with the date itself in a tooltip and in the markup for screen readers. */
function cabwa_ago_html( string $ymd ): string {
	$date = cabwa_date( $ymd );
	return sprintf( '<time class="cabwa-when" datetime="%s" data-tip="%s">%s<span class="screen-reader-text"> (%s)</span></time>', esc_attr( $ymd ), esc_attr( $date ), esc_html( cabwa_ago( $ymd ) ), esc_html( $date ) );
}

add_action(
	'manage_cabwa_org_posts_custom_column',
	static function ( string $col, int $id ) {
		switch ( $col ) {
			case 'cabwa_logo':
				// The logo, small; a listing without one gets its first letter, so the names still line up.
				echo has_post_thumbnail( $id )
					? get_the_post_thumbnail( $id, array( 64, 64 ), array( 'class' => 'cabwa-logo', 'alt' => '' ) ) // phpcs:ignore WordPress.Security.EscapeOutput
					: '<span class="cabwa-logo cabwa-logo--none" aria-hidden="true">' . esc_html( mb_strtoupper( mb_substr( ltrim( preg_replace( '/^the\s+/i', '', get_the_title( $id ) ) ), 0, 1 ) ) ) . '</span>';
				break;
			case 'cabwa_status':
				$s = cabwa_effective_status( $id );
				if ( 'open' !== $s['key'] ) {
					// The status as a small label, and its end date underneath like the other columns' second lines.
					printf( '<span class="cabwa-pill cabwa-pill--%s">%s</span>', esc_attr( $s['key'] ), esc_html( str_replace( ' until a date', '', cabwa_statuses()[ $s['key'] ]['label'] ) ) );
					if ( $s['until'] ) {
						echo '<br><span class="cabwa-muted">Until ' . esc_html( cabwa_date( $s['until'] ) ) . '</span>';
					}
				}
				break;
			case 'cabwa_areas':
				echo implode( '<br>', array_map( static fn( $g ) => cabwa_area_html( $id, $g ), cabwa_area_groups( $id ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside
				break;
			case 'cabwa_check':
				$checked   = (string) get_post_meta( $id, 'reviewed_on', true );
				$confirmed = (string) get_post_meta( $id, 'confirmed_on', true );
				if ( ! $checked && ! $confirmed ) {
					echo '<span class="cabwa-muted">Never</span>';
				} else {
					echo cabwa_ago_html( max( $checked, $confirmed ) ) . '<br><span class="cabwa-muted">' // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside
						 . ( $confirmed >= $checked ? 'Confirmed by them' : 'Checked by CABWA' ) . '</span>';
				}
				if ( 'publish' === get_post_status( $id ) && cabwa_is_due( $id ) ) {
					echo '<br><span class="cabwa-pill cabwa-pill--due">Due</span>';
				}
				break;
			case 'cabwa_view':
				// Opens the preview pop-up (admin-preview.php, assets/admin-list.js).
				printf(
					'<button type="button" class="cabwa-eye" data-cabwa-preview="%d" aria-haspopup="dialog" aria-label="%s"><span class="dashicons dashicons-visibility" aria-hidden="true"></span></button>',
					(int) $id,
					esc_attr( 'Preview ' . get_the_title( $id ) )
				);
				break;
			case 'cabwa_edited':
				$e = cabwa_last_edit( $id );
				echo $e['at'] ? cabwa_ago_html( wp_date( 'Y-m-d', $e['at'] ) ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside
				if ( $e['who'] ) {
					echo '<br><span class="cabwa-muted">' . esc_html( $e['who'] ) . '</span>';
				}
				break;
		}
	},
	10,
	2
);

/**
 * The listing's legal areas, A to Z, each with the topics it has under it.
 *
 * @return list<array{id:int,name:string,topics:list<string>}>
 */
function cabwa_area_groups( int $id ): array {
	$groups = array();
	foreach ( get_the_terms( $id, 'cabwa_area' ) ?: array() as $t ) {
		$up  = get_ancestors( $t->term_id, 'cabwa_area', 'taxonomy' ); // nearest first
		$top = $up ? get_term( (int) $up[ count( $up ) - 1 ], 'cabwa_area' ) : $t;
		if ( ! $top instanceof WP_Term ) {
			continue;
		}
		$groups[ $top->term_id ] ??= array( 'id' => $top->term_id, 'name' => $top->name, 'topics' => array() );
		if ( $top->term_id !== $t->term_id ) {
			$groups[ $top->term_id ]['topics'][] = $t->name;
		}
	}
	foreach ( $groups as &$g ) {
		natcasesort( $g['topics'] );
		$g['topics'] = array_values( $g['topics'] );
	}
	unset( $g );
	uasort( $groups, static fn( $a, $b ) => strnatcasecmp( $a['name'], $b['name'] ) );
	return array_values( $groups );
}

/** One area in the list. Hover or focus shows its topics (assets/admin-list.js lets Escape close it). */
function cabwa_area_html( int $post_id, array $g ): string {
	if ( ! $g['topics'] ) {
		return '<span class="cabwa-area">' . esc_html( $g['name'] ) . '</span>';
	}
	$tip = 'cabwa-tip-' . $post_id . '-' . $g['id'];
	return '<span class="cabwa-area has-tip" tabindex="0" aria-describedby="' . esc_attr( $tip ) . '">' . esc_html( $g['name'] )
		. '<span class="cabwa-tip" id="' . esc_attr( $tip ) . '" role="tooltip"><span class="cabwa-tip__h">' . count( $g['topics'] ) . ( 1 === count( $g['topics'] ) ? ' topic' : ' topics' ) . '</span>'
		. '<span class="cabwa-tip__list">' . implode( '', array_map( static fn( $t ) => '<span>' . esc_html( $t ) . '</span>', $g['topics'] ) ) . '</span></span></span>';
}

add_filter(
	'manage_edit-cabwa_org_sortable_columns',
	static fn( array $cols ) => $cols + array(
		'cabwa_check'  => 'cabwa_check',
		'cabwa_edited' => array( 'cabwa_edited', true ), // newest first on the first click
	)
);

// Views: drop "Mine" (every listing belongs to CABWA), add the two check views.
add_filter(
	'views_edit-cabwa_org',
	static function ( array $views ) {
		unset( $views['mine'] );
		$current = sanitize_key( $_GET['cabwa_view'] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification
		foreach ( array( 'due' => 'Due for a check', 'never' => 'Never confirmed by them' ) as $view => $label ) {
			$views[ 'cabwa_' . $view ] = sprintf(
				'<a href="%s"%s>%s <span class="count">(%d)</span></a>',
				esc_url( admin_url( 'edit.php?post_type=cabwa_org&post_status=publish&cabwa_view=' . $view . '&orderby=cabwa_check&order=asc' ) ),
				$current === $view ? ' class="current" aria-current="page"' : '',
				esc_html( $label ),
				cabwa_count_view( $view )
			);
		}
		if ( $current ) {
			// WordPress marks "Published" current too, because the view filters by it.
			$views = array_map( static fn( $v ) => str_contains( $v, 'cabwa_view=' ) ? $v : str_replace( array( ' class="current"', ' aria-current="page"' ), '', $v ), $views );
		}
		return $views;
	}
);

// The month filter means nothing for listings; a legal area filter does.
add_filter( 'disable_months_dropdown', static fn( bool $off, string $type ) => 'cabwa_org' === $type ? true : $off, 10, 2 );
add_action(
	'restrict_manage_posts',
	static function ( string $type ) {
		if ( 'cabwa_org' !== $type ) {
			return;
		}
		echo '<label class="screen-reader-text" for="cabwa-area-filter">Filter by legal area</label>';
		wp_dropdown_categories(
			array(
				'taxonomy'        => 'cabwa_area',
				'name'            => 'cabwa_area_filter',
				'id'              => 'cabwa-area-filter',
				'value_field'     => 'slug',
				'show_option_all' => 'All legal areas',
				'depth'           => 0, // areas, with their topics indented under them
				'hierarchical'    => true,
				'hide_empty'      => false,
				'orderby'         => 'name',
				'selected'        => sanitize_title( wp_unslash( $_GET['cabwa_area_filter'] ?? '' ) ), // phpcs:ignore WordPress.Security.NonceVerification
			)
		);
	}
);

add_action(
	'pre_get_posts',
	static function ( WP_Query $q ) {
		if ( ! is_admin() || ! $q->is_main_query() || 'cabwa_org' !== $q->get( 'post_type' ) ) {
			return;
		}
		// phpcs:disable WordPress.Security.NonceVerification -- read-only list filters
		$view = sanitize_key( $_GET['cabwa_view'] ?? '' );
		if ( in_array( $view, array( 'due', 'never' ), true ) ) {
			$q->set( 'meta_query', cabwa_due_meta_query( $view ) );
		}
		$area = sanitize_title( wp_unslash( $_GET['cabwa_area_filter'] ?? '' ) );
		if ( $area && '0' !== $area ) {
			$q->set( 'tax_query', array( array( 'taxonomy' => 'cabwa_area', 'field' => 'slug', 'terms' => $area, 'include_children' => true ) ) );
		}
		// phpcs:enable
	}
);

/*
 * Sorting by date. Joined here rather than through meta_query, because
 * "last checked" is whichever of two dates is later, and a listing with no
 * date at all must still be listed.
 */
add_filter(
	'posts_clauses',
	static function ( array $c, WP_Query $q ) {
		global $wpdb;
		$by = $q->get( 'orderby' );
		if ( ! is_admin() || ! $q->is_main_query() || 'cabwa_org' !== $q->get( 'post_type' ) || ! in_array( $by, array( 'cabwa_check', 'cabwa_edited' ), true ) ) {
			return $c;
		}
		$dir = 'DESC' === strtoupper( (string) $q->get( 'order' ) ) ? 'DESC' : 'ASC';
		if ( 'cabwa_check' === $by ) {
			$c['join']   .= " LEFT JOIN {$wpdb->postmeta} cabwa_r ON cabwa_r.post_id = {$wpdb->posts}.ID AND cabwa_r.meta_key = 'reviewed_on'"
				. " LEFT JOIN {$wpdb->postmeta} cabwa_c ON cabwa_c.post_id = {$wpdb->posts}.ID AND cabwa_c.meta_key = 'confirmed_on'";
			$c['orderby'] = "GREATEST( COALESCE( cabwa_r.meta_value, '' ), COALESCE( cabwa_c.meta_value, '' ) ) $dir, {$wpdb->posts}.post_title ASC";
		} else {
			// Listings changed before the history began sort by WordPress's last-saved time.
			$c['join']   .= " LEFT JOIN {$wpdb->postmeta} cabwa_e ON cabwa_e.post_id = {$wpdb->posts}.ID AND cabwa_e.meta_key = '_cabwa_last_change'";
			$c['orderby'] = "COALESCE( CAST( cabwa_e.meta_value AS UNSIGNED ), UNIX_TIMESTAMP( {$wpdb->posts}.post_modified_gmt ) ) $dir, {$wpdb->posts}.post_title ASC";
		}
		return $c;
	},
	10,
	2
);

add_action(
	'admin_enqueue_scripts',
	static function ( string $hook ) {
		if ( in_array( $hook, array( 'post.php', 'post-new.php' ), true ) && 'cabwa_org' === get_current_screen()->post_type ) {
			wp_enqueue_script( 'cabwa-admin-fields', CABWA_CORE_URL . 'assets/admin-fields.js', array(), (string) filemtime( CABWA_CORE_DIR . 'assets/admin-fields.js' ), true );
		}
	}
);

add_action(
	'admin_head',
	static function () {
		$screen = get_current_screen();
		if ( ! $screen || ! in_array( $screen->post_type, cabwa_post_types(), true ) ) {
			return;
		}
		?>
		<script>
			document.addEventListener( 'click', ( e ) => {
				const b = e.target.closest( '[data-cabwa-today]' );
				if ( b ) document.getElementById( b.dataset.cabwaToday ).value = new Date().toLocaleDateString( 'en-CA', { timeZone: 'Australia/Perth' } );
			} );
		</script>
		<?php
	}
);
