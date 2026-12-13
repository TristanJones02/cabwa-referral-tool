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
		<style>
			/* Even gaps: each column about as wide as its longest line; the name takes what is left. */
			.post-type-cabwa_org .column-cabwa_logo { width: 32px; }
			.cabwa-logo { display: block; width: 32px; height: 32px; border-radius: 6px; object-fit: contain; background: #fff; box-shadow: inset 0 0 0 1px #dcdcde; }
			.cabwa-logo--none { display: grid; place-items: center; background: #f0f0f1; color: #50575e; font-weight: 600; font-size: 14px; box-shadow: none; }
			.post-type-cabwa_org .column-cabwa_status { width: 170px; }
			.post-type-cabwa_org .column-cabwa_areas { width: 240px; }
			.post-type-cabwa_org .column-cabwa_check { width: 150px; }
			.post-type-cabwa_org .column-cabwa_edited { width: 110px; }
			.cabwa-when { position: relative; }
			.cabwa-when::after { content: attr(data-tip); position: absolute; left: 0; top: calc(100% + 4px); z-index: 20; padding: 4px 8px; border-radius: 2px; background: #1e1e1e; color: #fff; font-size: 12px; line-height: 1.4; white-space: nowrap; pointer-events: none; opacity: 0; visibility: hidden; transition: opacity .12s ease, visibility 0s linear .12s; }
			.cabwa-when:hover::after { opacity: 1; visibility: visible; transition-delay: 0s; }
			@media (prefers-reduced-motion: reduce) { .cabwa-when::after { transition: none; } }
			.post-type-cabwa_org .column-cabwa_view { width: 48px; padding-right: 12px; text-align: center; }
			.cabwa-eye { position: relative; display: inline-flex; align-items: center; justify-content: center; width: 32px; height: 32px; margin: -4px 0 0; padding: 0; border: 0; border-radius: 2px; background: none; color: #50575e; cursor: pointer; }
			.cabwa-eye:hover { color: #2271b1; background: #f0f0f1; }
			.cabwa-eye:focus-visible { outline: 2px solid #2271b1; outline-offset: 0; }
			.cabwa-eye::after { content: "Preview"; position: absolute; right: -4px; top: calc(100% + 4px); z-index: 20; padding: 4px 8px; border-radius: 2px; background: #1e1e1e; color: #fff; font-size: 12px; line-height: 1.4; white-space: nowrap; pointer-events: none; opacity: 0; visibility: hidden; transition: opacity .12s ease, visibility 0s linear .12s; }
			.cabwa-eye:hover::after, .cabwa-eye:focus-visible::after { opacity: 1; visibility: visible; transition-delay: 0s; }
			@media (prefers-reduced-motion: reduce) { .cabwa-eye::after { transition: none; } }
			.cabwa-muted { color: #50575e; }
			.cabwa-pill { display: inline-block; padding: 1px 6px; border-radius: 3px; font-size: 12px; font-weight: 600; line-height: 1.6; background: #f0f0f1; color: #1d2327; }
			.cabwa-pill--limited { background: #fcf3d6; color: #6e4e00; }
			.cabwa-pill--full, .cabwa-pill--closed, .cabwa-pill--due { background: #fcf0f1; color: #8a2424; }
			.cabwa-pill--due { margin-top: 4px; }
			/* Topic tooltip, in the style of WordPress's own (dark, small, square-ish), touching the name so the pointer can move onto it. */
			.cabwa-area.has-tip { position: relative; display: inline-block; cursor: default; text-decoration: underline dotted #8c8f94; text-underline-offset: 3px; }
			.cabwa-tip { position: absolute; top: 100%; left: 0; z-index: 50; visibility: hidden; opacity: 0; transform: translateY(-2px); transition: opacity .12s ease, transform .12s ease, visibility 0s linear .12s; width: max-content; max-width: 280px; margin-top: 4px; padding: 6px 10px 6px 8px; border-radius: 2px; background: #1e1e1e; color: #fff; font-size: 12px; line-height: 1.4; }
			.cabwa-tip::before { content: ""; position: absolute; bottom: 100%; left: 0; right: 0; height: 4px; } /* bridges the gap so the tip stays open */
			.cabwa-tip::after { content: ""; position: absolute; bottom: 100%; left: 10px; border: 4px solid transparent; border-top: 0; border-bottom-color: #1e1e1e; } /* the small arrow, pointing at the area name */
			.cabwa-area.has-tip:hover > .cabwa-tip, .cabwa-area.has-tip:focus-visible > .cabwa-tip { visibility: visible; opacity: 1; transform: none; transition-delay: 0s; }
			.cabwa-area.has-tip.is-quiet > .cabwa-tip { visibility: hidden; opacity: 0; transition: none; }
			.cabwa-tip__h { display: none; }
			.cabwa-tip__list { display: grid; gap: 1px; }
			.cabwa-tip__list > span { position: relative; padding-left: 12px; }
			.cabwa-tip__list > span::before { content: ""; position: absolute; left: 2px; top: .62em; width: 4px; height: 4px; border-radius: 50%; background: currentColor; }
			@media (prefers-reduced-motion: reduce) { .cabwa-tip { transition: none; transform: none; } }
			/* Preview: a WordPress-style modal; the listing in boxes like the edit screen's. */
			.cabwa-modal { width: 820px; max-width: calc(100vw - 32px); max-height: calc(100vh - 64px); padding: 0; border: 0; border-radius: 8px; background: #fff; color: #1e1e1e; box-shadow: 0 7px 21px rgba(0,0,0,.2); }
			.cabwa-modal[open] { display: flex; flex-direction: column; }
			.cabwa-modal::backdrop { background: rgba(0,0,0,.35); }
			.cabwa-modal__head { display: flex; align-items: center; gap: 12px; padding: 20px 24px 16px 32px; border-bottom: 1px solid #ddd; }
			.cabwa-modal__head h1 { flex: 1; margin: 0; padding: 0; font-size: 20px; font-weight: 600; line-height: 1.4; }
			.cabwa-modal__close { display: grid; place-items: center; width: 36px; height: 36px; border: 0; border-radius: 2px; background: none; color: #1e1e1e; cursor: pointer; }
			.cabwa-modal__close:hover { background: #f0f0f0; }
			.cabwa-modal__close:focus-visible { outline: 2px solid var(--wp-admin-theme-color, #2271b1); outline-offset: 0; }
			.cabwa-modal__close .dashicons { font-size: 24px; width: 24px; height: 24px; }
			.cabwa-modal__body { flex: 1; min-height: 0; overflow: auto; overscroll-behavior: contain; padding: 20px 32px 8px; background: #f0f0f1; }
			.cabwa-modal__foot { display: flex; justify-content: flex-end; gap: 8px; padding: 14px 24px; border-top: 1px solid #ddd; }
			.cabwa-preview .postbox { margin-bottom: 16px; }
			.cabwa-preview .postbox-header .hndle { margin: 0; padding: 8px 12px; font-size: 14px; line-height: 1.4; cursor: default; } /* WordPress only sizes .hndle inside its edit screens */
			.cabwa-preview .postbox .inside { margin: 0; padding: 4px 12px 8px; }
			.cabwa-preview__row { display: grid; grid-template-columns: 200px minmax(0, 1fr); gap: 12px; padding: 8px 0; border-top: 1px solid #f0f0f1; }
			.cabwa-preview__row:first-child { border-top: 0; }
			.cabwa-preview__row dt { font-weight: 600; }
			.cabwa-preview__row dd { margin: 0; overflow-wrap: anywhere; }
			.cabwa-preview__area + .cabwa-preview__area { margin-top: 6px; }
			.cabwa-preview__area span { display: block; color: #50575e; }
			.cabwa-preview__none { color: #646970; font-style: italic; }
			@media (max-width: 782px) { .cabwa-preview__row { grid-template-columns: 1fr; gap: 2px; } .cabwa-modal__body { padding: 16px; } }
			.cabwa-fields { display: grid; gap: 16px; max-width: 760px; }
			.cabwa-field > label, .cabwa-field legend { display: block; font-weight: 600; margin-bottom: 4px; }
			.cabwa-field fieldset label { display: inline-block; margin: 2px 14px 2px 0; }
			.cabwa-field .description { margin-top: 4px; }
			.cabwa-log { margin-top: 18px; border-top: 1px solid #dcdcde; padding-top: 10px; }
			.cabwa-log li { margin-bottom: 6px; }
			.cabwa-rows__grid { display: grid; gap: 6px; }
			.cabwa-rows__grid > p { margin: 2px 0 0; }
			.cabwa-rows__line { display: grid; grid-template-columns: 1.2fr 1fr 1fr auto; gap: 8px; align-items: end; }
			.cabwa-rows__line--phone { grid-template-columns: 1fr 1fr auto; }
			.cabwa-rows__f { display: grid; gap: 2px; font-size: 12px; color: #50575e; }
			.cabwa-rows__f input, .cabwa-rows__f textarea { width: 100%; }
			.cabwa-rows__f.is-short { max-width: 90px; }
			.cabwa-loc { display: grid; gap: 8px; margin: 0 0 14px; padding: 10px 14px 14px; border: 1px solid #c3c4c7; border-radius: 4px; background: #f6f7f7; }
			.cabwa-loc legend { font-weight: 600; padding: 0 4px; }
			.cabwa-loc h4 { margin: 6px 0 0; }
			.cabwa-loc__tools { display: flex; gap: 10px; align-items: center; }
			.cabwa-loc__cols { display: grid; grid-template-columns: 1fr 1fr 90px; gap: 8px; }
		</style>
		<script>
			document.addEventListener( 'click', ( e ) => {
				const b = e.target.closest( '[data-cabwa-today]' );
				if ( b ) document.getElementById( b.dataset.cabwaToday ).value = new Date().toLocaleDateString( 'en-CA', { timeZone: 'Australia/Perth' } );
			} );
		</script>
		<?php
	}
);
