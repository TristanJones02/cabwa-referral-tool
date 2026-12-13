<?php
/**
 * Reports on the anonymous counts in inc/analytics.php.
 *
 * One page (Reports in the admin menu) with:
 *  - date ranges: presets in Perth time (this month, last quarter, financial
 *    year and so on) or any two dates, compared with the period before;
 *  - filters: one organisation (a report on the referrals it was given, which
 *    can be printed or sent to it), the staff member's organisation, legal
 *    area, location, and finder or workspace;
 *  - people over time, then legal type, location, referral result and where
 *    it was used;
 *  - Download PDF (assets/pdf.js) and Download CSV, both for exactly what is on screen.
 *
 * The filters live in the URL, so a report can be bookmarked or linked.
 * The dashboard (inc/dashboard.php) uses the same numbers.
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'admin_menu',
	static function () {
		// Its own menu item, after Legal areas (see admin.php for the order).
		add_menu_page( 'Reports', 'Reports', 'edit_posts', 'cabwa-reports', 'cabwa_render_reports_page', 'dashicons-chart-bar', '7.3' );
	}
);

/* ---------- Date ranges ---------- */

/**
 * The preset ranges, as Perth dates (Y-m-d, both ends included).
 *
 * @return array<string, array{label:string, from:string, to:string}>
 */
function cabwa_report_ranges(): array {
	$now   = new DateTimeImmutable( 'now', wp_timezone() );
	$d     = static fn( DateTimeImmutable $x ) => $x->format( 'Y-m-d' );
	$today = $now->setTime( 0, 0 );
	$q     = intdiv( (int) $today->format( 'n' ) - 1, 3 ); // calendar quarter, 0-3
	$qs    = $today->setDate( (int) $today->format( 'Y' ), $q * 3 + 1, 1 );
	$fy    = (int) $today->format( 'n' ) >= 7 ? (int) $today->format( 'Y' ) : (int) $today->format( 'Y' ) - 1; // year the financial year starts
	$fys   = $today->setDate( $fy, 7, 1 );
	$ys    = $today->setDate( (int) $today->format( 'Y' ), 1, 1 );
	$ms    = $today->modify( 'first day of this month' );

	return array(
		'today'        => array( 'label' => 'Today', 'from' => $d( $today ), 'to' => $d( $today ) ),
		'yesterday'    => array( 'label' => 'Yesterday', 'from' => $d( $today->modify( '-1 day' ) ), 'to' => $d( $today->modify( '-1 day' ) ) ),
		'7d'           => array( 'label' => 'Last 7 days', 'from' => $d( $today->modify( '-6 days' ) ), 'to' => $d( $today ) ),
		'30d'          => array( 'label' => 'Last 30 days', 'from' => $d( $today->modify( '-29 days' ) ), 'to' => $d( $today ) ),
		'90d'          => array( 'label' => 'Last 90 days', 'from' => $d( $today->modify( '-89 days' ) ), 'to' => $d( $today ) ),
		'this_month'   => array( 'label' => 'This month', 'from' => $d( $ms ), 'to' => $d( $today ) ),
		'last_month'   => array( 'label' => 'Last month', 'from' => $d( $ms->modify( '-1 month' ) ), 'to' => $d( $ms->modify( '-1 day' ) ) ),
		'this_quarter' => array( 'label' => 'This quarter', 'from' => $d( $qs ), 'to' => $d( $today ) ),
		'last_quarter' => array( 'label' => 'Last quarter', 'from' => $d( $qs->modify( '-3 months' ) ), 'to' => $d( $qs->modify( '-1 day' ) ) ),
		'this_fy'      => array( 'label' => 'This financial year', 'from' => $d( $fys ), 'to' => $d( $today ) ),
		'last_fy'      => array( 'label' => 'Last financial year', 'from' => $d( $fys->modify( '-1 year' ) ), 'to' => $d( $fys->modify( '-1 day' ) ) ),
		'this_year'    => array( 'label' => 'This calendar year', 'from' => $d( $ys ), 'to' => $d( $today ) ),
		'last_year'    => array( 'label' => 'Last calendar year', 'from' => $d( $ys->modify( '-1 year' ) ), 'to' => $d( $ys->modify( '-1 day' ) ) ),
		'all'          => array( 'label' => 'All time', 'from' => cabwa_first_event_date() ?: $d( $today ), 'to' => $d( $today ) ),
	);
}

/** The Perth date of the first thing ever recorded, or '' if nothing has been. */
function cabwa_first_event_date(): string {
	global $wpdb;
	$first = $wpdb->get_var( 'SELECT MIN(created_at) FROM ' . cabwa_events_table() ); // phpcs:ignore
	return $first ? get_date_from_gmt( $first, 'Y-m-d' ) : '';
}

/**
 * The period to compare with. Months, quarters and years compare with the
 * same stretch of the one before (this month so far against the same days
 * of last month; last quarter against the quarter before). Anything else
 * compares with the same number of days just before it. All time has none.
 *
 * @return array{0:string, 1:string} from and to, or two empty strings
 */
function cabwa_report_previous( string $range, string $from, string $to ): array {
	if ( 'all' === $range ) {
		return array( '', '' );
	}
	$tz     = wp_timezone();
	$months = array( 'month' => 1, 'quarter' => 3, 'fy' => 12, 'year' => 12 )[ preg_replace( '/^(this|last)_/', '', $range ) ] ?? 0;
	if ( $months ) {
		// Back a whole number of months, keeping the day but never running into the next month (31/03 back one is 28/02).
		$back = static function ( string $ymd ) use ( $months, $tz ): string {
			$d     = new DateTimeImmutable( $ymd, $tz );
			$first = $d->modify( 'first day of this month' )->modify( "-$months months" );
			return $first->setDate( (int) $first->format( 'Y' ), (int) $first->format( 'n' ), min( (int) $d->format( 'j' ), (int) $first->format( 't' ) ) )->format( 'Y-m-d' );
		};
		$prev_from = $back( $from );
		// A whole period ends the day before this one starts; a part period ends the same distance in.
		$prev_to = str_starts_with( $range, 'last_' ) ? ( new DateTimeImmutable( $from, $tz ) )->modify( '-1 day' )->format( 'Y-m-d' ) : $back( $to );
		return array( $prev_from, $prev_to );
	}
	$days    = (int) ( new DateTimeImmutable( $from, $tz ) )->diff( new DateTimeImmutable( $to, $tz ) )->days + 1;
	$prev_to = ( new DateTimeImmutable( $from, $tz ) )->modify( '-1 day' );
	return array( $prev_to->modify( '-' . ( $days - 1 ) . ' days' )->format( 'Y-m-d' ), $prev_to->format( 'Y-m-d' ) );
}

/** A UTC "created_at" condition for Perth days $from to $to, both included. */
function cabwa_report_date_where( string $from, string $to ): string {
	global $wpdb;
	$tz  = wp_timezone();
	$utc = static fn( string $d ) => ( new DateTimeImmutable( $d . ' 00:00:00', $tz ) )->setTimezone( new DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i:s' );
	$end = ( new DateTimeImmutable( $to, $tz ) )->modify( '+1 day' )->format( 'Y-m-d' );
	return $wpdb->prepare( 'created_at >= %s AND created_at < %s', $utc( $from ), $utc( $end ) );
}

/* ---------- Filters ---------- */

/**
 * The report's filters from the request.
 *
 * @return array{range:string, from:string, to:string, prev_from:string, prev_to:string, source:string, org:int, staff:string, area:string, region:string, where:string, prev_where:string, all_where:string}
 */
function cabwa_report_filters( array $in = array() ): array {
	global $wpdb;
	// phpcs:ignore WordPress.Security.NonceVerification -- read-only filters
	$in     = $in ?: wp_unslash( $_GET );
	$get    = static fn( string $k ) => sanitize_text_field( (string) ( $in[ $k ] ?? '' ) );
	$valid  = static fn( string $d ) => (bool) preg_match( '/^\d{4}-\d{2}-\d{2}$/', $d ) && strtotime( $d );
	$ranges = cabwa_report_ranges();

	$range = $get( 'range' );
	$from  = $get( 'from' );
	$to    = $get( 'to' );
	if ( isset( $ranges[ $range ] ) ) {
		$from = $ranges[ $range ]['from'];
		$to   = $ranges[ $range ]['to'];
	} elseif ( $valid( $from ) && $valid( $to ) ) {
		$range = 'custom';
		if ( $from > $to ) {
			list( $from, $to ) = array( $to, $from );
		}
	} else {
		$range = '30d';
		$from  = $ranges['30d']['from'];
		$to    = $ranges['30d']['to'];
	}

	list( $prev_from, $prev_to ) = cabwa_report_previous( $range, $from, $to );

	// Who and what.
	$source = in_array( $get( 'source' ), array( 'finder', 'workspace' ), true ) ? $get( 'source' ) : '';
	$org    = absint( $get( 'org' ) );
	$org    = $org && 'cabwa_org' === get_post_type( $org ) ? $org : 0;
	$staff  = $get( 'staff' );
	$staff  = 'cabwa' === $staff || ( absint( $staff ) && 'cabwa_org' === get_post_type( absint( $staff ) ) ) ? $staff : '';
	$area   = cabwa_known_area( $get( 'area' ) ) ? $get( 'area' ) : '';
	$region = 'skip' === $get( 'region' ) || 'none' === $get( 'region' ) || isset( cabwa_regions()[ $get( 'region' ) ] ) ? $get( 'region' ) : '';
	// An office as "organisation id:office name" (0 is CABWA), as cabwa_report_offices() lists them.
	$branch = isset( cabwa_report_offices()[ $get( 'branch' ) ] ) ? $get( 'branch' ) : '';
	$how    = cabwa_track_channel() && ( isset( cabwa_channels()[ $get( 'how' ) ] ) || 'online' === $get( 'how' ) ) ? $get( 'how' ) : '';
	$dims   = cabwa_report_dims();
	$group  = isset( $dims[ $get( 'group' ) ] ) ? $get( 'group' ) : '';
	$split  = $group && isset( $dims[ $get( 'split' ) ] ) && $get( 'split' ) !== $group ? $get( 'split' ) : '';

	$who = '';
	if ( $source ) {
		$who .= $wpdb->prepare( ' AND source = %s', $source );
	}
	if ( $staff ) {
		$who .= $wpdb->prepare( " AND source = 'workspace' AND staff_org = %d", 'cabwa' === $staff ? 0 : absint( $staff ) );
	}
	if ( $area ) {
		$who .= $wpdb->prepare( ' AND area = %s', $area );
	}
	if ( $region ) {
		$who .= $wpdb->prepare( ' AND region = %s', 'none' === $region ? '' : $region );
	}
	if ( $branch ) {
		list( $office_org, $office ) = explode( ':', $branch, 2 );
		$who .= $wpdb->prepare( " AND source = 'workspace' AND staff_org = %d AND branch = %s", (int) $office_org, $office );
	}
	if ( $how ) {
		$who .= 'online' === $how ? " AND source = 'finder'" : $wpdb->prepare( " AND source = 'workspace' AND channel = %s", $how );
	}
	// "All" is everything matching the other filters, so an organisation's share can be shown.
	$all_who = $who;
	if ( $org ) {
		$who .= $wpdb->prepare( " AND result = 'org' AND org_id = %d", $org );
	}

	return array(
		'range'      => $range,
		'from'       => $from,
		'to'         => $to,
		'prev_from'  => $prev_from,
		'prev_to'    => $prev_to,
		'source'     => $source,
		'org'        => $org,
		'staff'      => $staff,
		'area'       => $area,
		'region'     => $region,
		'branch'     => $branch,
		'how'        => $how,
		'group'      => $group,
		'split'      => $split,
		'where'      => cabwa_report_date_where( $from, $to ) . $who,
		'prev_where' => $prev_from ? cabwa_report_date_where( $prev_from, $prev_to ) . $who : '',
		'all_where'  => cabwa_report_date_where( $from, $to ) . $all_who,
	);
}

/** The filter values to carry into links (CSV, print, presets). */
function cabwa_report_args( array $f ): array {
	$args = 'custom' === $f['range'] ? array( 'from' => $f['from'], 'to' => $f['to'] ) : array( 'range' => $f['range'] );
	foreach ( array( 'source', 'org', 'staff', 'area', 'region', 'branch', 'how', 'group', 'split' ) as $k ) {
		if ( $f[ $k ] ) {
			$args[ $k ] = $f[ $k ];
		}
	}
	return $args;
}

/* ---------- Group by and split by ---------- */

/**
 * What a report can be grouped or split by. Each gives a row its group as
 * [ key, label ], plus the filter that opens just that group (none for the
 * annual report category, which has no filter). Groups in a fixed order keep
 * it ("order"); the rest are sorted largest first. "many": one person can be
 * in more than one group, so the groups add up to more than the total.
 */
function cabwa_report_dims(): array {
	$perth = static fn( array $r, string $fmt ) => get_date_from_gmt( $r['created_at'], $fmt );
	$dims  = array(
		'region'  => array(
			'label' => 'Location',
			'of'    => static fn( $r ) => array( $r['region'] ?: 'none', cabwa_region_label( $r['region'] ) ),
			'link'  => static fn( $k ) => array( 'region' => $k ),
			'order' => array_merge( array_keys( cabwa_regions() ), array( 'skip', 'none' ) ),
		),
		'branch'  => array(
			'label' => 'Office',
			'of'    => static function ( $r ) {
				if ( 'workspace' !== $r['source'] ) {
					return array( '~', 'Public finder' );
				}
				$k = (int) $r['staff_org'] . ':' . $r['branch'];
				return '' === $r['branch'] ? array( '-' . (int) $r['staff_org'], cabwa_org_name( (int) $r['staff_org'] ) . ', no office chosen' ) : array( $k, cabwa_report_offices()[ $k ] ?? cabwa_office_label( (int) $r['staff_org'], $r['branch'] ) );
			},
			'link'  => static fn( $k ) => isset( cabwa_report_offices()[ $k ] ) ? array( 'branch' => $k ) : null,
			'order' => array_keys( cabwa_report_offices() ),
		),
		'area'    => array(
			'label' => 'Legal area',
			'of'    => static fn( $r ) => array( $r['area'] ?: '-', cabwa_area_label( $r['area'] ) ),
			'link'  => static fn( $k ) => '-' === $k ? null : array( 'area' => $k ),
			'many'  => true,
		),
		'return'  => array(
			'label' => 'Annual report category',
			'of'    => static function ( $r ) {
				$cat = strtok( cabwa_return_of( $r['area'], $r['topic'] ) ?: 'unsure.', '.' );
				return array( $cat, cabwa_returns()[ $cat ]['label'] ?? 'Not sure of the legal area' );
			},
			'link'  => static fn() => null,
			'order' => array_merge( array_keys( cabwa_returns() ), array( 'unsure' ) ),
			'many'  => true,
		),
		'org'     => array(
			'label' => 'Referred to',
			'of'    => static fn( $r ) => 'org' === $r['result'] ? array( (string) $r['org_id'], cabwa_org_name( (int) $r['org_id'] ) ) : array( $r['result'], cabwa_result_label( $r['result'], 0 ) ),
			'link'  => static fn( $k ) => ctype_digit( $k ) ? array( 'org' => $k ) : null,
			'many'  => true,
		),
		'how'     => array(
			'label' => 'How',
			'of'    => static fn( $r ) => array( cabwa_how( $r ) ?: '-', cabwa_how_label( cabwa_how( $r ) ) ),
			'link'  => static fn( $k ) => '-' === $k ? null : array( 'how' => $k ),
			'order' => array( 'interview', 'phone', 'online', '-' ),
		),
		'source'  => array(
			'label' => 'Used in',
			'of'    => static fn( $r ) => array( $r['source'], 'finder' === $r['source'] ? 'Public finder' : 'Staff workspace' ),
			'link'  => static fn( $k ) => array( 'source' => $k ),
			'order' => array( 'finder', 'workspace' ),
		),
		'staff'   => array(
			'label' => 'Staff from',
			'of'    => static fn( $r ) => 'workspace' === $r['source'] ? array( (int) $r['staff_org'] ? (string) $r['staff_org'] : 'cabwa', cabwa_org_name( (int) $r['staff_org'] ) ) : array( '~', 'Public finder' ),
			'link'  => static fn( $k ) => '~' === $k ? null : array( 'staff' => $k ),
		),
		'month'   => array(
			'label' => 'Month',
			'of'    => static fn( $r ) => array( $perth( $r, 'Y-m' ), $perth( $r, 'M Y' ) ),
			'span'  => static fn( $k ) => array( $k . '-01', gmdate( 'Y-m-t', strtotime( $k . '-01' ) ) ),
			'time'  => true,
		),
		'quarter' => array(
			'label' => 'Quarter',
			'of'    => static function ( $r ) use ( $perth ) {
				$y = (int) $perth( $r, 'Y' );
				$q = intdiv( (int) $perth( $r, 'n' ) - 1, 3 );
				$m = array( 'Jan to Mar', 'Apr to Jun', 'Jul to Sep', 'Oct to Dec' );
				return array( sprintf( '%d-%02d', $y, 3 * $q + 1 ), $m[ $q ] . ' ' . $y );
			},
			'span'  => static fn( $k ) => array( $k . '-01', gmdate( 'Y-m-t', strtotime( $k . '-01 +2 months' ) ) ),
			'time'  => true,
		),
		'fy'      => array(
			'label' => 'Financial year',
			'of'    => static function ( $r ) use ( $perth ) {
				$y = (int) $perth( $r, 'Y' ) - ( (int) $perth( $r, 'n' ) < 7 ? 1 : 0 );
				return array( (string) $y, sprintf( '%d-%02d', $y, ( $y + 1 ) % 100 ) );
			},
			'span'  => static fn( $k ) => array( $k . '-07-01', ( (int) $k + 1 ) . '-06-30' ),
			'time'  => true,
		),
		'weekday' => array(
			'label' => 'Day of the week',
			'of'    => static fn( $r ) => array( $perth( $r, 'N' ), $perth( $r, 'l' ) ),
			'link'  => static fn() => null,
			'time'  => true,
		),
	);
	if ( ! cabwa_track_channel() ) {
		unset( $dims['how'] ); // Used in says the same
	}
	return $dims;
}

/**
 * Splits rows into groups: key => [ label, link args or null, rows ], in the
 * dimension's order (time in date order, fixed lists as listed, the rest
 * largest first by people).
 */
function cabwa_report_groups( array $rows, string $dim, array $f ): array {
	$d   = cabwa_report_dims()[ $dim ];
	$out = array();
	foreach ( $rows as $r ) {
		list( $k, $label ) = $d['of']( $r );
		$out[ $k ]       ??= array( 'label' => $label, 'rows' => array() );
		$out[ $k ]['rows'][] = $r;
	}
	if ( ! empty( $d['time'] ) ) {
		ksort( $out, SORT_STRING );
	} elseif ( isset( $d['order'] ) ) {
		$at = array_flip( $d['order'] );
		uksort( $out, static fn( $a, $b ) => ( $at[ $a ] ?? 999 ) <=> ( $at[ $b ] ?? 999 ) );
	} else {
		uasort( $out, static fn( $a, $b ) => count( array_unique( array_column( $b['rows'], 'visit' ) ) ) <=> count( array_unique( array_column( $a['rows'], 'visit' ) ) ) );
	}
	foreach ( $out as $k => &$g ) {
		$g['link'] = null;
		if ( isset( $d['span'] ) ) {
			// A month, quarter or year, kept inside the report's own dates.
			list( $a, $b ) = $d['span']( (string) $k );
			$g['link']     = array( 'from' => max( $a, $f['from'] ), 'to' => min( $b, $f['to'] ) );
		} elseif ( isset( $d['link'] ) ) {
			$g['link'] = $d['link']( (string) $k );
		}
	}
	return $out;
}

/** The URL for one group: this report, narrowed to it. */
function cabwa_report_group_url( array $f, ?array $narrow ): string {
	if ( null === $narrow ) {
		return '';
	}
	$args = array_merge( cabwa_report_args( $f ), $narrow );
	unset( $args['group'], $args['split'] );
	if ( isset( $narrow['from'] ) ) {
		unset( $args['range'] );
	}
	return add_query_arg( array( 'page' => 'cabwa-reports' ) + $args, admin_url( 'admin.php' ) );
}

/**
 * The grouped table, shared by the page and the PDF.
 *
 * Without a split: people, referrals, information only, no referral, share of
 * people and the change on the earlier period. With one: people in each
 * group and split, the largest eight splits shown and the rest together.
 */
function cabwa_report_grouped( array $f, array $rows, array $prev_rows, array $now ): array {
	$dims   = cabwa_report_dims();
	$groups = cabwa_report_groups( $rows, $f['group'], $f );
	$people = static fn( array $rs ) => count( array_unique( array_column( $rs, 'visit' ) ) );
	$main   = $f['org'] ? 'org' : 'people';
	$out    = array(
		'title' => 'By ' . strtolower( $dims[ $f['group'] ]['label'] ) . ( $f['split'] ? ' and ' . strtolower( $dims[ $f['split'] ]['label'] ) : '' ),
		'by'    => $dims[ $f['group'] ]['label'],
		'many'  => ! empty( $dims[ $f['group'] ]['many'] ) || ( $f['split'] && ! empty( $dims[ $f['split'] ]['many'] ) ),
		'rows'  => array(),
	);

	if ( ! $f['split'] ) {
		$compare      = (bool) $f['prev_where'];
		$before       = $prev_rows ? cabwa_report_groups( $prev_rows, $f['group'], $f ) : array();
		$out['cols']  = array( 'People', 'Referrals', 'Information only', 'No referral', 'Share', $compare ? 'Change' : '' );
		$out['cols']  = array_values( array_filter( $out['cols'] ) );
		$out['total'] = array( 'Total', $now['people'], $now['org'], $now['info'], $now['none'], '', '' );
		foreach ( $groups as $k => $g ) {
			$sum  = cabwa_report_summary( $g['rows'] );
			$row  = array( $g['label'], $sum['people'], $sum['org'], $sum['info'], $sum['none'], $now['people'] ? round( 100 * $sum['people'] / $now['people'] ) . '%' : '' );
			if ( $compare ) {
				$was   = isset( $before[ $k ] ) ? cabwa_report_summary( $before[ $k ]['rows'] )[ $main ] : 0;
				$row[] = cabwa_report_change_text( $sum[ $main ], $was );
			}
			$out['rows'][] = array( 'cells' => $row, 'url' => cabwa_report_group_url( $f, $g['link'] ) );
		}
		if ( ! $compare ) {
			array_pop( $out['total'] );
		}
		return $out;
	}

	// Split: the largest eight columns, then the rest together.
	$cols  = cabwa_report_groups( $rows, $f['split'], $f );
	$keep  = $cols;
	$fixed = ! empty( $dims[ $f['split'] ]['time'] ) || isset( $dims[ $f['split'] ]['order'] );
	if ( count( $cols ) > 9 ) {
		$by_size = $cols;
		uasort( $by_size, static fn( $a, $b ) => $people( $b['rows'] ) <=> $people( $a['rows'] ) );
		$top  = array_slice( array_keys( $by_size ), 0, 8 );
		$keep = array_filter( $cols, static fn( $k ) => in_array( $k, $top, true ), ARRAY_FILTER_USE_KEY );
		if ( ! $fixed ) {
			$keep = array_replace( array_flip( $top ), $keep );
		}
	}
	$rest        = count( $keep ) < count( $cols );
	$out['cols'] = array_merge( array_column( $keep, 'label' ), $rest ? array( 'Everything else' ) : array(), array( 'Total' ) );
	$split_of    = $dims[ $f['split'] ]['of'];
	$cells       = static function ( array $rs ) use ( $keep, $rest, $split_of, $people ): array {
		$by = array();
		foreach ( $rs as $r ) {
			$k                          = (string) $split_of( $r )[0];
			$by[ isset( $keep[ $k ] ) ? $k : '~rest' ][ $r['visit'] ] = true;
		}
		$nums = array_map( static fn( $k ) => count( $by[ $k ] ?? array() ), array_map( 'strval', array_keys( $keep ) ) );
		if ( $rest ) {
			$nums[] = count( $by['~rest'] ?? array() );
		}
		$nums[] = $people( $rs );
		return $nums;
	};
	foreach ( $groups as $g ) {
		$out['rows'][] = array( 'cells' => array_merge( array( $g['label'] ), $cells( $g['rows'] ) ), 'url' => cabwa_report_group_url( $f, $g['link'] ) );
	}
	$out['total'] = array_merge( array( 'Total' ), $cells( $rows ) );
	return $out;
}

function cabwa_report_grouped_html( array $g ): void {
	$num = static fn( $v ) => is_int( $v ) ? number_format_i18n( $v ) : $v;
	?>
	<section class="cab-a-card cab-a-grouped">
		<h2><?php echo esc_html( $g['title'] ); ?></h2>
		<div class="cab-a-grouped__scroll">
			<table>
				<thead><tr><th scope="col"><?php echo esc_html( $g['by'] ); ?></th><?php foreach ( $g['cols'] as $c ) : ?><th scope="col"><?php echo esc_html( $c ); ?></th><?php endforeach; ?></tr></thead>
				<tbody>
					<?php foreach ( $g['rows'] as $row ) : ?>
						<tr>
							<th scope="row"><?php echo $row['url'] ? '<a href="' . esc_url( $row['url'] ) . '">' . esc_html( $row['cells'][0] ) . '</a>' : esc_html( $row['cells'][0] ); ?></th>
							<?php foreach ( array_slice( $row['cells'], 1 ) as $i => $v ) : ?>
								<?php if ( 'Change' === ( $g['cols'][ $i ] ?? '' ) ) : ?>
									<td><span class="cab-a-pill<?php echo '+' === $v[0] ? ' is-up' : ( '-' === $v[0] ? ' is-down' : '' ); ?>"><?php echo esc_html( $v ); ?></span></td>
								<?php else : ?>
									<td<?php echo 0 === $v ? ' class="is-zero"' : ''; ?>><?php echo esc_html( $num( $v ) ); ?></td>
								<?php endif; ?>
							<?php endforeach; ?>
						</tr>
					<?php endforeach; ?>
				</tbody>
				<tfoot><tr><th scope="row"><?php echo esc_html( $g['total'][0] ); ?></th><?php foreach ( array_slice( $g['total'], 1 ) as $v ) : ?><td><?php echo esc_html( $num( $v ) ); ?></td><?php endforeach; ?></tr></tfoot>
			</table>
		</div>
		<?php if ( $g['many'] ) : ?>
			<p class="cab-a__muted">One person can be in more than one group, so the groups can add up to more than the total.</p>
		<?php endif; ?>
	</section>
	<?php
}

/* ---------- Offices ---------- */

/** "Armadale" for a CABWA branch, "Legal Aid WA: Bunbury" for another organisation's office. */
function cabwa_office_label( int $org, string $office ): string {
	return $org ? cabwa_org_name( $org ) . ': ' . $office : $office;
}

/**
 * Every office a report can pick: CABWA's branches in its listing's order,
 * then any other office that has been used, as "org id:office" => label.
 */
function cabwa_report_offices(): array {
	static $out = null;
	if ( null !== $out ) {
		return $out;
	}
	global $wpdb;
	$out = array();
	foreach ( cabwa_offices( cabwa_home_org_id() ) as $name ) {
		$out[ '0:' . $name ] = $name;
	}
	$used = $wpdb->get_results( 'SELECT DISTINCT staff_org, branch FROM ' . cabwa_events_table() . " WHERE source = 'workspace' AND branch <> '' ORDER BY staff_org, branch", ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	foreach ( $used as $u ) {
		$out[ (int) $u['staff_org'] . ':' . $u['branch'] ] ??= cabwa_office_label( (int) $u['staff_org'], $u['branch'] );
	}
	return $out;
}

/* ---------- Labels ---------- */

function cabwa_area_label( string $slug ): string {
	if ( ! $slug ) {
		return 'Not sure';
	}
	$t = get_term_by( 'slug', $slug, 'cabwa_area' );
	return $t ? html_entity_decode( $t->name, ENT_QUOTES ) : $slug;
}

function cabwa_region_label( string $region ): string {
	if ( 'skip' === $region ) {
		return 'Not provided';
	}
	return $region ? ( cabwa_regions()[ $region ] ?? $region ) : 'Not asked';
}

function cabwa_org_name( int $id ): string {
	return $id ? html_entity_decode( get_the_title( $id ), ENT_QUOTES ) : 'CABWA';
}

function cabwa_result_label( string $result, int $org ): string {
	if ( 'info' === $result ) {
		return 'Information only';
	}
	if ( 'none' === $result ) {
		return 'No referral';
	}
	return $org ? cabwa_org_name( $org ) : 'Unknown service';
}

/* ---------- Numbers ---------- */

/** Rows matching a where clause, oldest first. */
function cabwa_report_rows( string $where ): array {
	global $wpdb;
	return $wpdb->get_results( 'SELECT created_at, visit, source, area, topic, region, result, org_id, staff_org, branch, channel FROM ' . cabwa_events_table() . ' WHERE ' . $where . ' ORDER BY created_at', ARRAY_A ); // phpcs:ignore
}

/**
 * The headline numbers for some rows.
 *
 * Legal type and location count once per person and problem: a printout with
 * three services is still one client with one problem.
 *
 * @return array{people:int, org:int, info:int, none:int, problems:array}
 */
function cabwa_report_summary( array $rows ): array {
	$problems = array();
	foreach ( $rows as $r ) {
		$problems[ $r['visit'] . '|' . $r['area'] . '|' . $r['topic'] ] = $r;
	}
	$results = array_count_values( array_column( $rows, 'result' ) );
	return array(
		'people'   => count( array_unique( array_column( $rows, 'visit' ) ) ),
		'org'      => $results['org'] ?? 0,
		'info'     => $results['info'] ?? 0,
		'none'     => $results['none'] ?? 0,
		'problems' => $problems,
	);
}

/** Counts per label, largest first. */
function cabwa_report_counts( array $rows, callable $label ): array {
	$out = array();
	foreach ( $rows as $r ) {
		$k         = $label( $r );
		$out[ $k ] = ( $out[ $k ] ?? 0 ) + 1;
	}
	arsort( $out );
	return $out;
}

function cabwa_type_label( array $r ): string {
	return cabwa_area_label( $r['area'] ) . ( $r['topic'] ? ': ' . cabwa_area_label( $r['topic'] ) : '' );
}

/**
 * People per day, week or month across the range, with empty periods kept.
 *
 * @return array{unit:string, buckets:array<string, array{label:string, people:int, referrals:int}>}
 */
function cabwa_report_series( array $rows, string $from, string $to ): array {
	$tz    = wp_timezone();
	$start = new DateTimeImmutable( $from, $tz );
	$end   = new DateTimeImmutable( $to, $tz );
	$days  = (int) $start->diff( $end )->days + 1;
	$unit  = $days <= 45 ? 'day' : ( $days <= 210 ? 'week' : 'month' );

	$key = static function ( DateTimeImmutable $d ) use ( $unit ): string {
		if ( 'day' === $unit ) {
			return $d->format( 'Y-m-d' );
		}
		if ( 'week' === $unit ) {
			return $d->modify( 'monday this week' )->format( 'Y-m-d' );
		}
		return $d->format( 'Y-m' );
	};
	$label = static function ( string $k ) use ( $unit, $tz ): string {
		$d = new DateTimeImmutable( 'month' === $unit ? $k . '-01' : $k, $tz );
		return 'month' === $unit ? $d->format( 'M Y' ) : ( 'week' === $unit ? 'Week of ' . $d->format( 'd/m/Y' ) : $d->format( 'D d/m/Y' ) );
	};

	$buckets = array();
	// Step from the start of the first week or month, so no month is skipped (31 Jan + 1 month is 3 Mar).
	$first = 'week' === $unit ? $start->modify( 'monday this week' ) : ( 'month' === $unit ? $start->modify( 'first day of this month' ) : $start );
	for ( $d = $first; $d <= $end; $d = $d->modify( '+1 ' . $unit ) ) {
		$k = $key( $d );
		$buckets[ $k ] ??= array( 'label' => $label( $k ), 'people' => array(), 'referrals' => 0 );
	}
	// A week or month that starts before the range is still the same bucket as its first day.
	foreach ( $rows as $r ) {
		$k = $key( new DateTimeImmutable( get_date_from_gmt( $r['created_at'], 'Y-m-d' ), $tz ) );
		if ( ! isset( $buckets[ $k ] ) ) {
			continue;
		}
		$buckets[ $k ]['people'][ $r['visit'] ] = true;
		if ( 'org' === $r['result'] ) {
			++$buckets[ $k ]['referrals'];
		}
	}
	foreach ( $buckets as &$b ) {
		$b['people'] = count( $b['people'] );
	}
	return array( 'unit' => $unit, 'buckets' => $buckets );
}

/* ---------- Interview, telephone or online ---------- */

/** How a person was helped: interview or phone (workspace), online (finder), or '' when staff did not say. */
function cabwa_how( array $r ): string {
	return 'finder' === $r['source'] ? 'online' : (string) $r['channel'];
}

function cabwa_how_label( string $how ): string {
	return cabwa_channels()[ $how ] ?? ( 'online' === $how ? 'Online (public finder)' : 'Not recorded' );
}

/* ---------- Statistical returns ---------- */

/** [ category, item ] labels for a returns key, for the CSV. */
function cabwa_return_parts( string $key ): array {
	list( $cat, $item ) = explode( '.', $key ?: '.', 2 ) + array( '', '' );
	$c                  = cabwa_returns()[ $cat ] ?? null;
	return $c ? array( $c['label'], $c['items'][ $item ] ?? 'Other or not specified' ) : array( 'Not sure', '' );
}

/**
 * The annual report's Statistical Returns table, from these people's problems:
 * each category with its items, split into interview, telephone and online.
 * Categories nobody came about are left out; within a category every item is
 * listed, so it reads like the annual report. Shared by the page and the PDF.
 *
 * @return array{cols:string[], groups:array<int, array<int, array{label:string, nums:int[], total:int, kind:string}>>, total:array}
 */
function cabwa_report_returns_data( array $problems ): array {
	$track = cabwa_track_channel();
	$cols  = $track ? array( 'interview' => 'Interview', 'phone' => 'Telephone', 'online' => 'Online', '' => 'Not recorded' ) : array( '' => 'Staff workspace', 'online' => 'Public finder' );
	$count = array();
	foreach ( $problems as $r ) {
		$key = cabwa_return_of( $r['area'], $r['topic'] ) ?: 'unsure.';
		$how = $track ? cabwa_how( $r ) : ( 'finder' === $r['source'] ? 'online' : '' );
		$count[ $key ][ $how ] = ( $count[ $key ][ $how ] ?? 0 ) + 1;
	}
	// The "Not recorded" column only when there is something in it.
	$used = array_filter( $cols, static fn( $k ) => ! $track || '' !== $k || array_filter( array_column( $count, '' ) ), ARRAY_FILTER_USE_KEY );
	$sum  = static function ( array $keys ) use ( $count ): array {
		$out = array();
		foreach ( $keys as $k ) {
			foreach ( $count[ $k ] ?? array() as $how => $n ) {
				$out[ $how ] = ( $out[ $how ] ?? 0 ) + $n;
			}
		}
		return $out;
	};
	$row = static function ( string $label, array $n, string $kind = '' ) use ( $used ): array {
		$nums = array_map( static fn( $k ) => (int) ( $n[ $k ] ?? 0 ), array_keys( $used ) );
		return array( 'label' => $label, 'nums' => $nums, 'total' => array_sum( $nums ), 'kind' => $kind );
	};
	$groups = array();
	foreach ( cabwa_returns() as $cat => $c ) {
		$keys = array_merge( array_map( static fn( $i ) => "$cat.$i", array_keys( $c['items'] ) ), array( "$cat." ) );
		if ( ! array_intersect( $keys, array_keys( $count ) ) ) {
			continue;
		}
		$g      = array( $row( strtoupper( $c['label'] ), $sum( $keys ), 'cat' ) );
		$letter = 'a';
		foreach ( $c['items'] as $item => $label ) {
			$g[] = $row( '(' . $letter++ . ') ' . $label, $count[ "$cat.$item" ] ?? array() );
		}
		if ( isset( $count[ "$cat." ] ) ) {
			$g[] = $row( 'Other or not specified', $count[ "$cat." ] );
		}
		$groups[] = $g;
	}
	if ( isset( $count['unsure.'] ) ) {
		$groups[] = array( $row( 'NOT SURE OF THE LEGAL AREA', $count['unsure.'], 'cat' ) );
	}
	return array( 'cols' => array_values( $used ), 'groups' => $groups, 'total' => $row( 'GRAND TOTAL', $sum( array_keys( $count ) ), 'total' ) );
}

function cabwa_report_returns( array $data ): void {
	$tr = static function ( array $r ): void {
		printf( '<tr class="%s"><th scope="row">%s</th>', esc_attr( $r['kind'] ? 'is-' . $r['kind'] : '' ), esc_html( $r['label'] ) );
		foreach ( $r['nums'] as $v ) {
			printf( '<td>%s</td>', $v ? esc_html( number_format_i18n( $v ) ) : '<span class="cab-a__muted">0</span>' );
		}
		printf( '<td><strong>%s</strong></td></tr>', esc_html( number_format_i18n( $r['total'] ) ) );
	};
	?>
	<section class="cab-a-card cab-a-returns">
		<h2>Statistical returns</h2>
		<p class="cab-a__muted">Grouped as in the annual report. Each person counts once per problem. Change where a topic is counted on its Legal areas screen.</p>
		<table>
			<thead><tr><th scope="col">Category</th><?php foreach ( $data['cols'] as $label ) : ?><th scope="col"><?php echo esc_html( $label ); ?></th><?php endforeach; ?><th scope="col">Total</th></tr></thead>
			<?php
			foreach ( $data['groups'] as $g ) {
				echo '<tbody>';
				array_map( $tr, $g );
				echo '</tbody>';
			}
			echo '<tfoot>';
			$tr( $data['total'] );
			echo '</tfoot>';
			?>
		</table>
	</section>
	<?php
}

/* ---------- The page ---------- */

function cabwa_render_reports_page(): void {
	$f       = cabwa_report_filters();
	$rows    = cabwa_report_rows( $f['where'] );
	$now     = cabwa_report_summary( $rows );
	$prev    = $f['prev_where'] ? cabwa_report_rows( $f['prev_where'] ) : array();
	$before  = $f['prev_where'] ? cabwa_report_summary( $prev ) : null;
	$dims    = cabwa_report_dims();
	$grouped = $rows && $f['group'] ? cabwa_report_grouped( $f, $rows, $prev, $now ) : null;
	$ranges  = cabwa_report_ranges();
	$orgs    = get_posts( array( 'post_type' => 'cabwa_org', 'post_status' => 'publish', 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC', 'cabwa_all' => true ) );
	$listed  = array_filter( $orgs, static fn( $o ) => ! get_post_meta( $o->ID, 'workspace_only', true ) ); // "Referred to": services only
	$areas   = get_terms( array( 'taxonomy' => 'cabwa_area', 'parent' => 0, 'hide_empty' => false ) );
	$args    = cabwa_report_args( $f );
	$csv     = wp_nonce_url( add_query_arg( array( 'action' => 'cabwa_report_csv' ) + $args, admin_url( 'admin-post.php' ) ), 'cabwa_report_csv' );
	$span    = static fn( string $a, string $b ) => cabwa_date( $a ) . ( $a !== $b ? ' to ' . cabwa_date( $b ) : '' );
	$extra   = count( array_filter( array( $f['area'], $f['region'], $f['source'], $f['staff'], $f['branch'], $f['how'] ) ) );
	$custom  = 'custom' === $f['range'];
	$changed = $extra || $f['org'] || $f['group'] || '30d' !== $f['range'];

	// What the report is about, as a heading.
	$about = array();
	if ( $f['org'] ) {
		$about[] = 'Referrals to ' . cabwa_org_name( $f['org'] );
	}
	if ( $f['staff'] ) {
		$about[] = cabwa_org_name( 'cabwa' === $f['staff'] ? 0 : (int) $f['staff'] ) . ' staff';
	}
	if ( $f['area'] ) {
		$about[] = cabwa_area_label( $f['area'] );
	}
	if ( $f['region'] ) {
		$about[] = cabwa_region_label( 'none' === $f['region'] ? '' : $f['region'] );
	}
	if ( $f['source'] ) {
		$about[] = 'finder' === $f['source'] ? 'Public finder' : 'Staff workspace';
	}
	if ( $f['branch'] ) {
		$about[] = cabwa_report_offices()[ $f['branch'] ];
	}
	if ( $f['how'] ) {
		$about[] = cabwa_how_label( $f['how'] );
	}

	if ( $f['org'] ) {
		$all   = cabwa_report_summary( cabwa_report_rows( $f['all_where'] ) )['org'];
		$tiles = array(
			array( 'Referrals', $now['org'], $before['org'] ?? null ),
			array( 'People', $now['people'], $before['people'] ?? null ),
			array( 'Share of all referrals', ( $all ? round( 100 * $now['org'] / $all ) : 0 ) . '%', null ),
		);
	} else {
		$tiles = array(
			array( 'People', $now['people'], $before['people'] ?? null ),
			array( 'Referrals', $now['org'], $before['org'] ?? null ),
			array( 'Information only', $now['info'], $before['info'] ?? null ),
			array( 'No referral', $now['none'], $before['none'] ?? null ),
		);
	}
	?>
	<div class="wrap cab-a">
		<div class="cab-a-top">
			<h1>Reports</h1>
			<div class="cab-a-top__actions">
				<button type="button" class="cab-a-btn" data-cabwa-report-pdf<?php echo $rows ? '' : ' disabled'; ?>><span class="dashicons dashicons-pdf" aria-hidden="true"></span><span data-label>Download PDF</span></button>
				<a class="cab-a-btn" href="<?php echo esc_url( $csv ); ?>"><span class="dashicons dashicons-download" aria-hidden="true"></span>Download CSV</a>
			</div>
		</div>

		<form method="get" class="cab-a-filters" data-cabwa-report>
			<input type="hidden" name="page" value="cabwa-reports">
			<div class="cab-a-filters__row">
				<label>Period
					<select name="range" data-cabwa-range>
						<?php foreach ( $ranges as $k => $r ) : ?>
							<option value="<?php echo esc_attr( $k ); ?>"<?php selected( $f['range'], $k ); ?>><?php echo esc_html( $r['label'] ); ?></option>
						<?php endforeach; ?>
						<option value="custom"<?php selected( $custom ); ?>>Choose dates</option>
					</select>
				</label>
				<span class="cab-a-filters__row" data-cabwa-dates<?php echo $custom ? '' : ' hidden'; ?>>
					<label>From <input type="date" name="from" value="<?php echo esc_attr( $f['from'] ); ?>" max="<?php echo esc_attr( wp_date( 'Y-m-d' ) ); ?>"></label>
					<label>To <input type="date" name="to" value="<?php echo esc_attr( $f['to'] ); ?>" max="<?php echo esc_attr( wp_date( 'Y-m-d' ) ); ?>"></label>
					<button class="cab-a-btn">Show</button>
				</span>
				<label>Referred to
					<select name="org">
						<option value="">Any service</option>
						<?php foreach ( $listed as $o ) : ?>
							<option value="<?php echo esc_attr( (string) $o->ID ); ?>"<?php selected( $f['org'], $o->ID ); ?>><?php echo esc_html( html_entity_decode( $o->post_title, ENT_QUOTES ) ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
				<label>Group by
					<select name="group">
						<option value="">Nothing</option>
						<?php foreach ( $dims as $k => $d ) : ?>
							<option value="<?php echo esc_attr( $k ); ?>"<?php selected( $f['group'], $k ); ?>><?php echo esc_html( $d['label'] ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
				<?php if ( $f['group'] ) : ?>
					<label>Split by
						<select name="split">
							<option value="">Nothing</option>
							<?php foreach ( $dims as $k => $d ) : ?>
								<?php if ( $k !== $f['group'] ) : ?>
									<option value="<?php echo esc_attr( $k ); ?>"<?php selected( $f['split'], $k ); ?>><?php echo esc_html( $d['label'] ); ?></option>
								<?php endif; ?>
							<?php endforeach; ?>
						</select>
					</label>
				<?php endif; ?>
				<?php if ( $changed ) : ?>
					<a class="cab-a-clear" href="<?php echo esc_url( admin_url( 'admin.php?page=cabwa-reports' ) ); ?>">Clear</a>
				<?php endif; ?>
				<button type="button" class="cab-a-toggle cab-a-filters__more" aria-expanded="<?php echo $extra ? 'true' : 'false'; ?>" aria-controls="cab-a-extra">
					<span class="cab-a-toggle__icon" aria-hidden="true"></span>More filters<?php echo $extra ? ' <span class="cab-a-toggle__count">' . esc_html( (string) $extra ) . '</span>' : ''; ?>
				</button>
			</div>
			<div class="cab-a-filters__row cab-a-filters__extra" id="cab-a-extra"<?php echo $extra ? '' : ' hidden'; ?>>
				<label>Legal area
					<select name="area">
						<option value="">Any</option>
						<?php foreach ( is_array( $areas ) ? $areas : array() as $t ) : ?>
							<option value="<?php echo esc_attr( $t->slug ); ?>"<?php selected( $f['area'], $t->slug ); ?>><?php echo esc_html( html_entity_decode( $t->name, ENT_QUOTES ) ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
				<label>Location
					<select name="region">
						<option value="">Any</option>
						<?php foreach ( cabwa_regions() as $k => $label ) : ?>
							<option value="<?php echo esc_attr( $k ); ?>"<?php selected( $f['region'], $k ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
						<option value="skip"<?php selected( $f['region'], 'skip' ); ?>>Not provided</option>
						<option value="none"<?php selected( $f['region'], 'none' ); ?>>Not asked</option>
					</select>
				</label>
				<label>Used in
					<select name="source">
						<option value="">Finder and workspace</option>
						<option value="finder"<?php selected( $f['source'], 'finder' ); ?>>Public finder</option>
						<option value="workspace"<?php selected( $f['source'], 'workspace' ); ?>>Staff workspace</option>
					</select>
				</label>
				<label>Office
					<select name="branch">
						<option value="">Any</option>
						<?php foreach ( cabwa_report_offices() as $k => $label ) : ?>
							<option value="<?php echo esc_attr( $k ); ?>"<?php selected( $f['branch'], $k ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
				<?php if ( cabwa_track_channel() ) : ?>
				<label>How
					<select name="how">
						<option value="">Any</option>
						<option value="interview"<?php selected( $f['how'], 'interview' ); ?>>Interview</option>
						<option value="phone"<?php selected( $f['how'], 'phone' ); ?>>Telephone</option>
						<option value="online"<?php selected( $f['how'], 'online' ); ?>>Online (public finder)</option>
					</select>
				</label>
				<?php endif; ?>
				<label>Staff from
					<select name="staff">
						<option value="">Anyone</option>
						<option value="cabwa"<?php selected( $f['staff'], 'cabwa' ); ?>>CABWA</option>
						<?php foreach ( $orgs as $o ) : ?>
							<option value="<?php echo esc_attr( (string) $o->ID ); ?>"<?php selected( $f['staff'], (string) $o->ID ); ?>><?php echo esc_html( html_entity_decode( $o->post_title, ENT_QUOTES ) ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
			</div>
		</form>

		<div class="cab-a-about">
			<h2><?php echo esc_html( $about ? implode( ', ', $about ) : 'Everyone' ); ?></h2>
			<p><?php echo esc_html( $span( $f['from'], $f['to'] ) . ( $before ? ', compared with ' . $span( $f['prev_from'], $f['prev_to'] ) : '' ) ); ?></p>
		</div>

		<div class="cab-a-tiles">
			<?php foreach ( $tiles as list( $label, $n, $was ) ) : ?>
				<div class="cab-a-tile">
					<span class="cab-a-tile__label"><?php echo esc_html( $label ); ?></span>
					<span class="cab-a-tile__row">
						<strong><?php echo esc_html( is_int( $n ) ? number_format_i18n( $n ) : $n ); ?></strong>
						<?php echo null !== $was ? cabwa_report_change( $n, $was ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside ?>
					</span>
				</div>
			<?php endforeach; ?>
		</div>

		<?php if ( ! $rows ) : ?>
			<div class="cab-a-sec"><p>Nothing recorded for this report.</p></div>
		<?php else : ?>
			<?php if ( $grouped ) : ?>
				<div class="cab-a-sec"></div>
				<?php cabwa_report_grouped_html( $grouped ); ?>
			<?php endif; ?>
			<div class="cab-a-sec"></div>
			<?php cabwa_report_chart( cabwa_report_series( $rows, $f['from'], $f['to'] ), (bool) $f['org'] ); ?>
			<div class="cab-a-sec"></div>
			<div class="cab-a-grid cab-a-grid--auto">
				<?php
				$problems = $now['problems'];
				// Each table is drawn here and kept for the PDF.
				$tables             = array();
				$cabwa_report_table = static function ( string $title, array $counts ) use ( &$tables ): void {
					cabwa_report_table( $title, $counts );
					if ( $counts ) {
						$tables[] = array( 'title' => $title, 'rows' => array_map( null, array_map( 'strval', array_keys( $counts ) ), array_values( $counts ) ) );
					}
				};
				$cabwa_report_table( 'Legal type', cabwa_report_counts( $problems, 'cabwa_type_label' ) );
				$cabwa_report_table( 'Location', cabwa_report_counts( $problems, static fn( $r ) => cabwa_region_label( $r['region'] ) ) );
				if ( ! $f['org'] ) {
					$cabwa_report_table( 'Referral result', cabwa_report_counts( $rows, static fn( $r ) => cabwa_result_label( $r['result'], (int) $r['org_id'] ) ) );
				}
				if ( ! $f['source'] && ! $f['staff'] ) {
					$cabwa_report_table( 'Used in', cabwa_report_counts( $problems, static fn( $r ) => 'finder' === $r['source'] ? 'Public finder' : 'Staff workspace' ) );
				}
				if ( ! $f['how'] && cabwa_track_channel() ) {
					$cabwa_report_table( 'How', cabwa_report_counts( $problems, static fn( $r ) => cabwa_how_label( cabwa_how( $r ) ) ) );
				}
				$ws = array_filter( $problems, static fn( $r ) => 'workspace' === $r['source'] );
				if ( $ws && ! $f['branch'] ) {
					$cabwa_report_table( 'Office', cabwa_report_counts( $ws, static fn( $r ) => cabwa_report_dims()['branch']['of']( $r )[1] ) );
				}
				if ( $ws && ! $f['staff'] ) {
					$cabwa_report_table( 'Staff from', cabwa_report_counts( $ws, static fn( $r ) => cabwa_org_name( (int) $r['staff_org'] ) ) );
				}
				?>
			</div>
			<div class="cab-a-sec"></div>
			<?php
			$returns = cabwa_report_returns_data( $problems );
			cabwa_report_returns( $returns );
			$series = cabwa_report_series( $rows, $f['from'], $f['to'] );
			$key    = $f['org'] ? 'referrals' : 'people';
			echo cabwa_json_script( // phpcs:ignore WordPress.Security.EscapeOutput -- JSON, escaped inside
				'cabwa-report-pdf',
				array(
					'pdf'     => cabwa_pdf_config(),
					'title'   => $about ? implode( ', ', $about ) : 'Everyone',
					'period'  => $span( $f['from'], $f['to'] ) . ( $before ? ', compared with ' . $span( $f['prev_from'], $f['prev_to'] ) : '' ),
					'printed' => wp_date( 'd/m/Y g:i a' ),
					'file'    => 'CABWA report ' . str_replace( '/', '-', $span( $f['from'], $f['to'] ) ),
					'tiles'   => array_map( static fn( $t ) => array( $t[0], is_int( $t[1] ) ? number_format_i18n( $t[1] ) : $t[1], null !== $t[2] ? cabwa_report_change_text( $t[1], $t[2] ) : '' ), $tiles ),
					'chart'   => array(
						'title' => ( $f['org'] ? 'Referrals' : 'People' ) . ' by ' . $series['unit'],
						'bars'  => array_map( static fn( $b ) => array( cabwa_report_short_label( $b['label'], $series['unit'] ), $b[ $key ] ), array_values( $series['buckets'] ) ),
					),
					'tables'  => $tables,
					'grouped' => $grouped,
					'returns' => $returns,
					'note'    => 'Legal type and location count each person once per problem. A printout with three services counts as three referrals. Not provided: they chose not to say. Not asked: no service needed to know.',
				)
			);
			?>
			<p class="cab-a-foot">Legal type and location count each person once per problem. A printout with three services counts as three referrals. Not provided: they chose not to say. Not asked: no service needed to know.</p>
		<?php endif; ?>
		<p class="cab-a-printed">Printed <?php echo esc_html( wp_date( 'd/m/Y g:i a' ) ); ?> from the CABWA referral tool. No names, IP addresses or suburbs are kept.</p>
	</div>
	<script>
		// Download PDF: made in the browser by assets/pdf.js, like the printout and the CLC chart.
		( () => {
			const btn = document.querySelector( '[data-cabwa-report-pdf]' );
			const src = document.getElementById( 'cabwa-report-pdf' );
			if ( ! btn || ! src ) return;
			const r = JSON.parse( src.textContent );
			let blob = null;
			btn.addEventListener( 'click', async () => {
				const label = btn.querySelector( '[data-label]' );
				if ( ! blob ) {
					btn.style.minWidth = btn.offsetWidth + 'px';
					btn.disabled = true;
					btn.setAttribute( 'aria-busy', 'true' );
					label.textContent = 'Making PDF';
					try {
						const pdf = await import( r.pdf.module );
						blob = await pdf.pdfBlob( r.pdf, pdf.reportDoc( r ) );
					} catch ( e ) {
						label.textContent = 'Try again';
						return;
					} finally {
						btn.disabled = false;
						btn.removeAttribute( 'aria-busy' );
					}
					label.textContent = 'Download PDF';
					btn.style.minWidth = '';
				}
				const a = document.createElement( 'a' );
				a.href = URL.createObjectURL( blob );
				a.download = r.file + '.pdf';
				document.body.append( a );
				a.click();
				a.remove();
				setTimeout( () => URL.revokeObjectURL( a.href ), 10000 );
			} );
		} )();
		( () => {
			const form = document.querySelector( '[data-cabwa-report]' );
			const range = form.querySelector( '[data-cabwa-range]' );
			const dates = form.querySelector( '[data-cabwa-dates]' );
			const more = form.querySelector( '.cab-a-toggle' );
			const extra = form.querySelector( '#cab-a-extra' );
			// Send only what was chosen, so the address stays short and can be shared.
			const send = () => {
				const custom = range.value === 'custom';
				form.from.disabled = form.to.disabled = ! custom;
				form.querySelectorAll( 'select' ).forEach( ( s ) => ( s.disabled = s === range ? custom : ! s.value ) );
				form.submit();
			};
			// A choice applies straight away; "Choose dates" waits for the dates and Show.
			form.addEventListener( 'change', ( e ) => {
				if ( e.target === range && range.value === 'custom' ) {
					dates.hidden = false;
					form.from.focus();
				} else if ( e.target.tagName === 'SELECT' ) {
					send();
				}
			} );
			form.addEventListener( 'submit', ( e ) => {
				e.preventDefault();
				send();
			} );
			more.addEventListener( 'click', () => {
				const open = more.getAttribute( 'aria-expanded' ) !== 'true';
				more.setAttribute( 'aria-expanded', String( open ) );
				extra.hidden = ! open;
			} );
		} )();
	</script>
	<?php
}

/** A small pill: "+13%", "-4", or "No change", with the words for screen readers. */
/** "+13%", "+4" (when there were none before), "-20%" or "No change". */
function cabwa_report_change_text( int $now, int $was ): string {
	$diff = $now - $was;
	if ( ! $diff ) {
		return 'No change';
	}
	return $was ? ( $diff > 0 ? '+' : '-' ) . abs( round( 100 * $diff / $was ) ) . '%' : '+' . number_format_i18n( $diff );
}

function cabwa_report_change( int $now, int $was ): string {
	$diff = $now - $was;
	if ( ! $diff ) {
		return '<span class="cab-a-pill">No change</span>';
	}
	$text = cabwa_report_change_text( $now, $was );
	return sprintf(
		'<span class="cab-a-pill %s"><span aria-hidden="true">%s</span><span class="screen-reader-text">%s %s than the period before</span></span>',
		$diff > 0 ? 'is-up' : 'is-down',
		esc_html( $text ),
		esc_html( number_format_i18n( abs( $diff ) ) ),
		$diff > 0 ? 'more' : 'fewer'
	);
}

/** People (or referrals, for one organisation) over time, with the numbers as a table for screen readers. */
function cabwa_report_chart( array $series, bool $referrals, string $link = '' ): void {
	$key     = $referrals ? 'referrals' : 'people';
	$buckets = $series['buckets'];
	$max     = max( 1, ...array_column( $buckets, $key ) );
	$title   = ( $referrals ? 'Referrals' : 'People' ) . ' by ' . $series['unit'];
	$n       = count( $buckets );
	$every   = max( 1, (int) ceil( $n / 12 ) ); // label at most about 12 bars
	?>
	<section class="cab-a-card">
		<h2><?php echo esc_html( $title ); ?><?php echo $link ? '<a href="' . esc_url( $link ) . '">Open reports</a>' : ''; ?></h2>
		<div class="cab-a-bars" style="--n: <?php echo esc_attr( (string) $n ); ?>" aria-hidden="true">
			<?php
			$i = 0;
			foreach ( $buckets as $b ) :
				$v = $b[ $key ];
				?>
				<div class="cab-a-bars__col<?php echo $v ? '' : ' is-empty'; ?>">
					<span class="cab-a-bars__val"><?php echo $v && $n <= 31 ? esc_html( number_format_i18n( $v ) ) : ''; ?></span>
					<span class="cab-a-bars__fill" style="height: <?php echo esc_attr( (string) round( 100 * $v / $max, 1 ) ); ?>%"></span>
					<span class="cab-a-bars__x"><?php echo 0 === $i % $every ? esc_html( cabwa_report_short_label( $b['label'], $series['unit'] ) ) : ''; ?></span>
				</div>
				<?php
				++$i;
			endforeach;
			?>
		</div>
		<table class="screen-reader-text">
			<caption><?php echo esc_html( $title ); ?></caption>
			<thead><tr><th scope="col">Period</th><th scope="col"><?php echo esc_html( $referrals ? 'Referrals' : 'People' ); ?></th></tr></thead>
			<tbody>
				<?php foreach ( $buckets as $b ) : ?>
					<tr><td><?php echo esc_html( $b['label'] ); ?></td><td><?php echo esc_html( number_format_i18n( $b[ $key ] ) ); ?></td></tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</section>
	<?php
}

function cabwa_report_short_label( string $label, string $unit ): string {
	if ( 'day' === $unit ) {
		return substr( $label, 4, 5 ); // "Mon 01/12/2026" to "01/12"
	}
	if ( 'week' === $unit ) {
		return substr( $label, 8, 5 ); // "Week of 01/12/2026" to "01/12"
	}
	return $label;
}

/** A card with a ranked list: label, count, share, and a bar. */
function cabwa_report_table( string $title, array $counts, int $limit = 0, string $link = '' ): void {
	if ( ! $counts ) {
		return;
	}
	$total = array_sum( $counts ) ?: 1;
	$max   = max( $counts ) ?: 1;
	$shown = $limit ? array_slice( $counts, 0, $limit, true ) : $counts;
	?>
	<section class="cab-a-card">
		<h2><?php echo esc_html( $title ); ?><?php echo $link ? '<a href="' . esc_url( $link ) . '">See all</a>' : ''; ?></h2>
		<ol class="cab-a-rank">
			<?php foreach ( $shown as $label => $n ) : ?>
				<li>
					<span><?php echo esc_html( (string) $label ); ?></span>
					<span class="cab-a-rank__n"><?php echo esc_html( number_format_i18n( $n ) ); ?><small><?php echo esc_html( round( 100 * $n / $total ) . '%' ); ?></small></span>
					<span class="cab-a-rank__bar" aria-hidden="true"><span style="width: <?php echo esc_attr( (string) round( 100 * $n / $max ) ); ?>%"></span></span>
				</li>
			<?php endforeach; ?>
			<?php if ( ! $limit ) : ?>
				<li class="cab-a-rank__total"><span>Total</span><span class="cab-a-rank__n"><?php echo esc_html( number_format_i18n( array_sum( $counts ) ) ); ?></span></li>
			<?php endif; ?>
		</ol>
	</section>
	<?php
}

/** The shared stylesheet, on the CABWA home page and Reports. */
add_action(
	'admin_enqueue_scripts',
	static function ( string $hook ) {
		if ( in_array( $hook, array( 'toplevel_page_cabwa-reports', 'toplevel_page_cabwa-home' ), true ) ) {
			wp_enqueue_style( 'cabwa-admin', CABWA_CORE_URL . 'assets/admin.css', array(), (string) filemtime( CABWA_CORE_DIR . 'assets/admin.css' ) );
			wp_enqueue_style( 'dashicons' );
		}
	}
);
add_action(
	'admin_head',
	static function () {
		$screen = get_current_screen();
		if ( $screen && in_array( $screen->id, array( 'toplevel_page_cabwa-reports', 'toplevel_page_cabwa-home' ), true ) ) {
			wp_print_font_faces(); // the theme's Poppins, for headings and numbers
		}
	}
);

/* ---------- CSV ---------- */

add_action(
	'admin_post_cabwa_report_csv',
	static function () {
		if ( ! current_user_can( 'edit_posts' ) || ! check_admin_referer( 'cabwa_report_csv' ) ) {
			wp_die( 'Not allowed.' );
		}
		$f    = cabwa_report_filters();
		$rows = cabwa_report_rows( $f['where'] );
		$name = 'referral-tool-' . ( $f['org'] ? sanitize_title( cabwa_org_name( $f['org'] ) ) . '-' : '' ) . $f['from'] . '-to-' . $f['to'];
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $name . '.csv"' );
		$out = fopen( 'php://output', 'w' );
		fwrite( $out, "\xEF\xBB\xBF" ); // so Excel reads it as UTF-8
		// How (interview, phone or online) only when the workspace asks for it.
		$cols = static fn( array $c ) => cabwa_track_channel() ? $c : array_merge( array_slice( $c, 0, 3 ), array_slice( $c, 4 ) );
		fputcsv( $out, $cols( array( 'Date', 'Time', 'Used in', 'How', 'Legal type', 'Topic', 'Annual report category', 'Annual report item', 'Location', 'Referral result', 'Staff from', 'Office' ) ) );
		foreach ( $rows as $r ) {
			fputcsv(
				$out,
				$cols( array_merge(
					explode( '|', get_date_from_gmt( $r['created_at'], 'd/m/Y|g:ia' ) ),
					array(
						'finder' === $r['source'] ? 'Public finder' : 'Staff workspace',
						cabwa_how_label( cabwa_how( $r ) ),
						cabwa_area_label( $r['area'] ),
						$r['topic'] ? cabwa_area_label( $r['topic'] ) : '',
					),
					cabwa_return_parts( cabwa_return_of( $r['area'], $r['topic'] ) ),
					array(
						cabwa_region_label( $r['region'] ),
						cabwa_result_label( $r['result'], (int) $r['org_id'] ),
						'workspace' === $r['source'] ? cabwa_org_name( (int) $r['staff_org'] ) : '',
						'workspace' === $r['source'] ? $r['branch'] : '',
					)
				) )
			);
		}
		exit;
	}
);
