<?php
/**
 * Shared data helpers. The finder, the workspace, the organisation page, the
 * printout and the email all read an organisation through cabwa_org_data(),
 * so they always say the same thing.
 */

defined( 'ABSPATH' ) || exit;

/** DD/MM/YYYY, the format CABWA uses. */
function cabwa_date( string $ymd ): string {
	$ts = strtotime( $ymd );
	return $ts ? wp_date( 'd/m/Y', $ts ) : '';
}

/** Today in Perth time, as Y-m-d. */
function cabwa_today(): string {
	return wp_date( 'Y-m-d' );
}

/** Splits a "one per line" field into clean lines. */
function cabwa_lines( string $text ): array {
	return array_values( array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', $text ) ) ) );
}

/**
 * "Label: number" lines into pairs. A line with no label keeps an empty one.
 *
 * @return list<array{label:string, number:string, tel:string}>
 */
function cabwa_phones( string $text ): array {
	$out = array();
	foreach ( cabwa_lines( $text ) as $line ) {
		$label  = '';
		$number = $line;
		if ( preg_match( '/^(.*?):\s*([\d\s()+]{6,}.*)$/u', $line, $m ) ) {
			$label  = trim( $m[1] );
			$number = trim( $m[2] );
		}
		$out[] = array( 'label' => $label, 'number' => $number, 'tel' => cabwa_tel( $number ) );
	}
	return $out;
}

/** Digits for a tel: link, from the first run of digits in a number. */
function cabwa_tel( string $number ): string {
	preg_match( '/[\d\s()+]{6,}/', $number, $digits );
	return preg_replace( '/[^\d+]/', '', $digits[0] ?? '' );
}

/**
 * Structured contact details, stored as JSON in post meta ("hours" and
 * "locations"). These clean whatever arrives (the edit screen, the seed)
 * into one shape and drop empty rows, so every reader can trust it.
 */
function cabwa_json_list( $value ): array {
	if ( is_string( $value ) ) {
		$value = json_decode( $value, true );
	}
	return is_array( $value ) ? array_values( array_filter( $value, 'is_array' ) ) : array();
}

/** @return list<array{label:string, days:string, times:string}> */
function cabwa_clean_hours( $rows ): array {
	$out = array();
	foreach ( cabwa_json_list( $rows ) as $r ) {
		$row = array(
			'label' => sanitize_text_field( (string) ( $r['label'] ?? '' ) ),
			'days'  => sanitize_text_field( (string) ( $r['days'] ?? '' ) ),
			'times' => sanitize_text_field( (string) ( $r['times'] ?? '' ) ),
		);
		if ( $row['days'] . $row['times'] !== '' ) {
			$out[] = $row;
		}
	}
	return $out;
}

/** @return list<array{label:string, number:string}> */
function cabwa_clean_phone_rows( $rows ): array {
	$out = array();
	foreach ( cabwa_json_list( $rows ) as $r ) {
		$number = sanitize_text_field( (string) ( $r['number'] ?? '' ) );
		if ( '' !== $number ) {
			$out[] = array( 'label' => sanitize_text_field( (string) ( $r['label'] ?? '' ) ), 'number' => $number );
		}
	}
	return $out;
}

/**
 * Offices (kind "office") and places they visit (kind "outreach").
 *
 * @return list<array{kind:string, name:string, street:string, town:string, postcode:string, phones:list<array>, hours:list<array>, note:string}>
 */
function cabwa_clean_locations( $rows ): array {
	$out = array();
	foreach ( cabwa_json_list( $rows ) as $r ) {
		$loc = array(
			'kind'     => 'outreach' === ( $r['kind'] ?? '' ) ? 'outreach' : 'office',
			'name'     => sanitize_text_field( (string) ( $r['name'] ?? '' ) ),
			'street'   => sanitize_textarea_field( (string) ( $r['street'] ?? '' ) ),
			'town'     => sanitize_text_field( (string) ( $r['town'] ?? '' ) ),
			'postcode' => preg_match( '/^\d{4}$/', trim( (string) ( $r['postcode'] ?? '' ) ) ) ? trim( (string) $r['postcode'] ) : '',
			'phones'   => cabwa_clean_phone_rows( $r['phones'] ?? array() ),
			'hours'    => cabwa_clean_hours( $r['hours'] ?? array() ),
			'note'     => sanitize_text_field( (string) ( $r['note'] ?? '' ) ),
		);
		if ( '' === $loc['name'] ) {
			$loc['name'] = $loc['town'];
		}
		if ( '' !== $loc['name'] ) {
			$out[] = $loc;
		}
	}
	return $out;
}

/** Adds the tel: digits to phone rows for the front end. */
function cabwa_with_tel( array $phones ): array {
	return array_map( static fn( $p ) => $p + array( 'tel' => cabwa_tel( $p['number'] ) ), $phones );
}

/** "12 Main St, Bunbury WA 6230" style lines for a location: street lines, then the town line. */
function cabwa_address_lines( array $loc ): array {
	$lines = cabwa_lines( $loc['street'] );
	if ( $lines && $loc['town'] ) {
		$lines[] = trim( $loc['town'] . ( $loc['postcode'] ? ' WA ' . $loc['postcode'] : '' ) );
	}
	return $lines;
}

/** A location as plain text lines (the email, the chart, the change history): address, phones, hours, note. */
function cabwa_location_text_lines( array $loc, bool $phones = true ): array {
	return array_values( array_filter( array_merge(
		cabwa_address_lines( $loc ),
		$phones ? array_map( static fn( $p ) => trim( $p['label'] . ' ' . $p['number'] ), $loc['phones'] ) : array(),
		cabwa_hours_lines( $loc['hours'] ),
		array( $loc['note'] )
	) ) );
}

/** A JSON file from data/, decoded; null when it is missing or unreadable. */
function cabwa_data_json( string $name ): ?array {
	static $cache = array();
	if ( ! array_key_exists( $name, $cache ) ) {
		$file           = CABWA_CORE_DIR . 'data/' . $name . '.json';
		$data           = is_readable( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null;
		$cache[ $name ] = is_array( $data ) ? $data : null;
	}
	return $cache[ $name ];
}

/** <option>s for every published organisation (workspace-only ones too), after $first (value => label). */
function cabwa_org_options( $selected, array $first = array() ): string {
	$ids  = get_posts( array( 'post_type' => 'cabwa_org', 'post_status' => 'publish', 'numberposts' => 500, 'orderby' => 'title', 'order' => 'ASC', 'fields' => 'ids', 'cabwa_all' => true ) );
	$out  = '';
	$opts = $first + array_combine( $ids, array_map( 'cabwa_org_name', $ids ) );
	foreach ( $opts as $value => $label ) {
		$out .= '<option value="' . esc_attr( (string) $value ) . '"' . selected( (string) $selected, (string) $value, false ) . '>' . esc_html( $label ) . '</option>';
	}
	return $out;
}

/** "Office: Mon-Fri 9am-4pm" lines, for plain text (the email and the chart). */
function cabwa_hours_lines( array $rows ): array {
	return array_map( static fn( $r ) => trim( ( $r['label'] ? $r['label'] . ': ' : '' ) . trim( $r['days'] . ' ' . $r['times'] ) ), $rows );
}

/**
 * Services text into groups: a line ending in ":" starts a group.
 *
 * @return list<array{heading:string, items:list<string>}>
 */
function cabwa_service_groups( string $text ): array {
	$groups = array();
	$i      = -1;
	foreach ( cabwa_lines( $text ) as $line ) {
		$line = ltrim( $line, "-•* \t" );
		if ( str_ends_with( $line, ':' ) ) {
			$groups[] = array( 'heading' => rtrim( $line, ':' ), 'items' => array() );
			$i        = count( $groups ) - 1;
			continue;
		}
		if ( $i < 0 ) {
			$groups[] = array( 'heading' => '', 'items' => array() );
			$i        = 0;
		}
		$groups[ $i ]['items'][] = $line;
	}
	return $groups;
}

/** Adds https:// to bare domains for links, keeps the printed text. */
function cabwa_web_url( string $site ): string {
	return preg_match( '#^https?://#i', $site ) ? $site : 'https://' . ltrim( $site, '/' );
}

/**
 * The status that applies today: an expired alert counts as open.
 *
 * @return array{key:string, label:string, note:string, until:string}
 */
function cabwa_effective_status( int $id ): array {
	$key   = (string) get_post_meta( $id, 'status', true ) ?: 'open';
	$until = (string) get_post_meta( $id, 'status_until', true );
	if ( 'open' !== $key && $until && $until < cabwa_today() ) {
		$key = 'open';
	}
	$statuses = cabwa_statuses();
	if ( ! isset( $statuses[ $key ] ) || 'open' === $key ) {
		return array( 'key' => 'open', 'label' => '', 'note' => '', 'until' => '' );
	}
	$label = $statuses[ $key ]['public'];
	if ( $until ) {
		$label .= ( 'closed' === $key ? ' until ' : ', until ' ) . cabwa_date( $until );
	}
	return array( 'key' => $key, 'label' => $label, 'note' => (string) get_post_meta( $id, 'status_note', true ), 'until' => $until );
}

/** Area and topic slugs on a post. */
function cabwa_area_slugs( int $id ): array {
	$terms = get_the_terms( $id, 'cabwa_area' );
	return is_array( $terms ) ? wp_list_pluck( $terms, 'slug' ) : array();
}

/**
 * Everything the front end needs about one organisation.
 *
 * @param bool $staff Include the staff-only fields.
 */
function cabwa_org_data( int $id, bool $staff = false ): array {
	$meta = static fn( string $key ) => get_post_meta( $id, $key, true );
	$data = array(
		'id'          => $id,
		'name'        => get_post_field( 'post_title', $id, 'raw' ),
		'url'         => get_permalink( $id ),
		'logo'        => (string) get_the_post_thumbnail_url( $id, 'full' ), // a square, ~128px; '' when none
		'formerly'    => (string) $meta( 'formerly' ),
		'summary'     => (string) $meta( 'summary' ),
		'areas'       => cabwa_area_slugs( $id ),
		'services'    => cabwa_service_groups( (string) $meta( 'services' ) ),
		'excludes'    => cabwa_lines( (string) $meta( 'excludes' ) ),
		'fees'        => (string) $meta( 'fees' ),
		'comments'    => (string) $meta( 'comments' ),
		'phones'      => cabwa_phones( (string) $meta( 'phones' ) ),
		'websites'    => cabwa_lines( (string) $meta( 'websites' ) ),
		'emails'      => cabwa_lines( (string) $meta( 'emails' ) ),
		'intakeForm'  => (string) $meta( 'intake_form' ),
		'hours'       => cabwa_clean_hours( $meta( 'hours' ) ),
		'contactNote' => (string) $meta( 'contact_note' ),
		'locations'   => array_map(
			static fn( $l ) => array( 'phones' => cabwa_with_tel( $l['phones'] ) ) + $l,
			cabwa_clean_locations( $meta( 'locations' ) )
		),
		'referralOnly' => (string) $meta( 'referral_only' ),
		'eligibility' => (string) $meta( 'eligibility_text' ),
		'rules'       => array(
			'regions'         => array_values( (array) ( $meta( 'rule_regions' ) ?: array() ) ),
			'aboriginal'      => (bool) $meta( 'rule_aboriginal' ),
			'women'           => (bool) $meta( 'rule_women' ),
			'men'             => (bool) $meta( 'rule_men' ),
			'family_violence' => (bool) $meta( 'rule_family_violence' ),
			'disability'      => (bool) $meta( 'rule_disability' ),
			'low_income'      => (bool) $meta( 'rule_low_income' ),
			...array_map( static fn( $c ) => (bool) $meta( 'rule_' . $c ), array_combine( array_keys( cabwa_custom_criteria() ), array_keys( cabwa_custom_criteria() ) ) ),
			'ageMin'          => '' === $meta( 'rule_age_min' ) ? null : (int) $meta( 'rule_age_min' ),
			'ageMax'          => '' === $meta( 'rule_age_max' ) ? null : (int) $meta( 'rule_age_max' ),
			'other'           => (string) $meta( 'rule_other' ),
		),
		'status'      => cabwa_effective_status( $id ),
	);
	// The number to show when there is room for one: a line for the whole
	// organisation, else the first office's, named after the office when there are several.
	$offices      = array_values( array_filter( $data['locations'], static fn( $l ) => 'office' === $l['kind'] ) );
	$data['lead'] = $data['phones'][0] ?? null;
	foreach ( $offices as $o ) {
		if ( ! $data['lead'] && $o['phones'] ) {
			$data['lead'] = array( 'label' => count( $offices ) > 1 ? $o['name'] : $o['phones'][0]['label'] ) + $o['phones'][0];
		}
	}
	if ( $staff ) {
		$data['staffPhone'] = (string) $meta( 'staff_phone' );
		$data['staffNotes'] = (string) $meta( 'staff_notes' );
		$data['reviewedOn'] = cabwa_date( (string) $meta( 'reviewed_on' ) );
		$data['editUrl']    = current_user_can( 'edit_post', $id ) ? get_edit_post_link( $id, 'raw' ) : '';
	}
	return $data;
}

/** Every published organisation, sorted by name. */
function cabwa_all_orgs( bool $staff = false ): array {
	$ids = get_posts(
		array(
			'post_type'      => 'cabwa_org',
			'post_status'    => 'publish',
			'posts_per_page' => 500,
			'orderby'        => 'title',
			'order'          => 'ASC',
			'fields'         => 'ids',
		)
	);
	return array_map( static fn( int $id ) => cabwa_org_data( $id, $staff ), $ids );
}

/** Every information link. */
function cabwa_all_resources(): array {
	$posts = get_posts(
		array(
			'post_type'      => 'cabwa_resource',
			'post_status'    => 'publish',
			'posts_per_page' => 500,
			'orderby'        => 'title',
			'order'          => 'ASC',
		)
	);
	return array_map(
		static fn( WP_Post $p ) => array(
			'id'        => $p->ID,
			'title'     => $p->post_title,
			'url'       => (string) get_post_meta( $p->ID, 'url', true ),
			'publisher' => (string) get_post_meta( $p->ID, 'publisher', true ),
			'summary'   => (string) get_post_meta( $p->ID, 'summary', true ),
			'areas'     => cabwa_area_slugs( $p->ID ),
		),
		$posts
	);
}

/** Areas with their topics, from the live terms, for the finder steps. */
function cabwa_area_tree(): array {
	$tree  = array();
	$terms = get_terms( array( 'taxonomy' => 'cabwa_area', 'hide_empty' => false, 'orderby' => 'term_id' ) );
	if ( is_wp_error( $terms ) ) {
		return array();
	}
	foreach ( $terms as $t ) {
		if ( 0 === $t->parent ) {
			$tree[ $t->term_id ] = array( 'slug' => $t->slug, 'label' => $t->name, 'hint' => $t->description, 'topics' => array() );
		}
	}
	foreach ( $terms as $t ) {
		if ( $t->parent && isset( $tree[ $t->parent ] ) ) {
			$tree[ $t->parent ]['topics'][] = array( 'slug' => $t->slug, 'label' => $t->name );
		}
	}
	return array_values( $tree );
}

/** Can the current visitor use the staff workspace? */
function cabwa_is_staff(): bool {
	return is_user_logged_in() && current_user_can( 'cabwa_use_workspace' );
}

/**
 * The icon shapes, 24 grid, stroke in currentColor. The one copy: PHP and the
 * scripts (assets/render.js icon()) both point at the sprite made from these.
 */
function cabwa_icons(): array {
	return array(
		'alert'    => '<path d="M12 3 2 20h20zM12 10v4M12 17h.01"/>',
		'back'     => '<path d="M15 18l-6-6 6-6"/>',
		'building' => '<path d="M4 21V5a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v16M16 9h2a2 2 0 0 1 2 2v10M8 7h4M8 11h4M8 15h4M3 21h18"/>',
		'check'    => '<path d="m5 12 5 5 9-10"/>',
		'clock'    => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
		'close'    => '<path d="M6 6l12 12M18 6 6 18"/>',
		'doc'      => '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5M9 13h6M9 17h6"/>',
		'down'     => '<path d="m6 9 6 6 6-6"/>',
		'download' => '<path d="M12 4v11M7 10l5 5 5-5M5 20h14"/>',
		'edit'     => '<path d="M4 20h4L19 9l-4-4L4 16z"/><path d="m13.5 6.5 4 4"/>',
		'grid'     => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
		'grip'     => '<circle cx="9" cy="6" r="1"/><circle cx="15" cy="6" r="1"/><circle cx="9" cy="12" r="1"/><circle cx="15" cy="12" r="1"/><circle cx="9" cy="18" r="1"/><circle cx="15" cy="18" r="1"/>',
		'info'     => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/>',
		'key'      => '<circle cx="8" cy="15" r="4"/><path d="M10.8 12.2 20 3M16 7l3 3M14 9l2 2"/>',
		'list'     => '<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>',
		'lock'     => '<rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
		'mail'     => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
		'next'     => '<path d="M9 18l6-6-6-6"/>',
		'out'      => '<path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4M10 17l5-5-5-5M15 12H3"/>',
		'person'   => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
		'phone'    => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"/>',
		'pin'      => '<path d="M12 21s-7-6.2-7-12a7 7 0 0 1 14 0c0 5.8-7 12-7 12z"/><circle cx="12" cy="9" r="2.5"/>',
		'plus'     => '<path d="M12 5v14M5 12h14"/>',
		'print'    => '<path d="M7 9V3h10v6M7 17H5a2 2 0 0 1-2-2v-4a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v4a2 2 0 0 1-2 2h-2"/><rect x="7" y="14" width="10" height="7"/>',
		'restart'  => '<path d="M4 12a8 8 0 1 0 2.4-5.7L4 8.6"/><path d="M4 4v4.6h4.6"/>',
		'search'   => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
		'up'       => '<path d="m6 15 6-6 6 6"/>',
		'web'      => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/>',
	);
}

/** An icon from the sprite (cabwa_icon_sprite()). */
function cabwa_icon( string $name ): string {
	return '<svg class="cab-icon" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><use href="#cab-i-' . esc_attr( $name ) . '"></use></svg>';
}

/** Every icon as a <symbol>, printed once at the foot of any page that loads the plugin's styles. */
function cabwa_icon_sprite(): string {
	$out = '';
	foreach ( cabwa_icons() as $name => $paths ) {
		$out .= '<symbol id="cab-i-' . esc_attr( $name ) . '" viewBox="0 0 24 24">' . $paths . '</symbol>';
	}
	return '<svg xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false" style="position:absolute;width:0;height:0;overflow:hidden">' . $out . '</svg>';
}
add_action(
	'wp_footer',
	static function () {
		if ( wp_style_is( 'cabwa-app' ) ) {
			echo cabwa_icon_sprite(); // phpcs:ignore WordPress.Security.EscapeOutput -- fixed markup
		}
	}
);
