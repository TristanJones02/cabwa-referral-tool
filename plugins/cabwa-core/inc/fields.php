<?php
/**
 * Structured fields. One definition list drives meta registration, the edit
 * screen boxes and saving, so adding a field is one line.
 *
 * type: text | textarea | url | email | date | number | checkbox | checkboxes | select
 *       | hours | locations (rows stored as JSON, edited in assets/admin-fields.js)
 *       | area_rules (rows stored as JSON, plain form fields, one blank row to add)
 * group: which box on the edit screen it sits in.
 * private: never sent to the public finder (staff workspace only).
 */

defined( 'ABSPATH' ) || exit;

function cabwa_field_groups(): array {
	return array(
		'details'  => 'What they do',
		'contact'  => 'How to contact them',
		'rules'    => 'Who they help',
		'status'   => 'Capacity status',
		'staff'    => 'Non-Public Info (Internal)',
		'resource' => 'Link details',
	);
}

function cabwa_fields( string $post_type ): array {
	if ( 'cabwa_resource' === $post_type ) {
		return array(
			'url'       => array( 'label' => 'Link', 'type' => 'url', 'group' => 'resource' ),
			'publisher' => array( 'label' => 'Published by', 'type' => 'text', 'group' => 'resource', 'placeholder' => 'Citizens Advice Bureau of WA' ),
			'summary'   => array( 'label' => 'What it covers', 'type' => 'textarea', 'rows' => 2, 'group' => 'resource', 'help' => 'One or two plain sentences.' ),
		);
	}
	if ( 'cabwa_org' !== $post_type ) {
		return array();
	}

	$regions = array( 'statewide' => 'All of WA' ) + cabwa_regions();

	return array(
		// What they do.
		'summary'          => array( 'label' => 'Summary', 'type' => 'text', 'group' => 'details', 'help' => 'One line shown in results. Optional.' ),
		'formerly'         => array( 'label' => 'Formerly or also known as', 'type' => 'text', 'group' => 'details' ),
		'services'         => array( 'label' => 'Services', 'type' => 'textarea', 'rows' => 10, 'group' => 'details', 'help' => 'One per line. A line ending in a colon is a heading, e.g. "Family law:".' ),
		'excludes'         => array( 'label' => 'What they do not help with', 'type' => 'textarea', 'rows' => 2, 'group' => 'details', 'help' => 'One per line, e.g. "No criminal law".' ),
		'fees'             => array( 'label' => 'Fees', 'type' => 'text', 'group' => 'details', 'placeholder' => 'No fee' ),
		'comments'         => array( 'label' => 'Comments', 'type' => 'textarea', 'rows' => 3, 'group' => 'details' ),

		// Contact.
		'phones'           => array( 'label' => 'Phone numbers for the whole organisation', 'type' => 'textarea', 'rows' => 3, 'group' => 'contact', 'help' => 'Lines that are not one office\'s, one per line as "Label: number", e.g. "Freecall: 1800 469 246". The first one is shown first. An office\'s own number goes with the office below.' ),
		'websites'         => array( 'label' => 'Websites', 'type' => 'textarea', 'rows' => 2, 'group' => 'contact', 'help' => 'One per line.' ),
		'emails'           => array( 'label' => 'Public email', 'type' => 'textarea', 'rows' => 2, 'group' => 'contact', 'help' => 'One per line.' ),
		'intake_form'      => array( 'label' => 'Online enquiry form', 'type' => 'url', 'group' => 'contact', 'help' => 'Only when the organisation is happy to take enquiries this way.' ),
		'contact_note'     => array( 'label' => 'How to reach them, in a line', 'type' => 'text', 'group' => 'contact', 'help' => 'Optional, e.g. "Online, email and telephone service only."' ),
		'hours'            => array( 'label' => 'Hours for the whole organisation', 'type' => 'hours', 'group' => 'contact', 'help' => 'When every office keeps the same hours, or for a phone line. An office\'s own hours go with the office below.' ),
		'locations'        => array( 'label' => 'Offices and places they visit', 'type' => 'locations', 'group' => 'contact', 'help' => 'An office has its own address, numbers and hours. A place they visit can be just a town. Nearby services are found from each town and postcode.' ),
		'referral_only'    => array( 'label' => 'Only through a referral', 'type' => 'text', 'group' => 'contact', 'help' => 'e.g. "CABWA can provide a referral." Leave empty when people can contact them directly.' ),

		// Rules the finder matches on.
		'eligibility_text' => array( 'label' => 'Eligibility, as they word it', 'type' => 'textarea', 'rows' => 3, 'group' => 'rules', 'help' => 'Shown to people as written.' ),
		'rule_regions'     => array( 'label' => 'Areas they cover', 'type' => 'checkboxes', 'options' => $regions, 'group' => 'rules', 'help' => 'Leave all empty if not known: the finder then never rules anyone out by place.' ),
		'rule_aboriginal'  => array( 'label' => 'Only Aboriginal and Torres Strait Islander people', 'type' => 'checkbox', 'group' => 'rules' ),
		'rule_women'       => array( 'label' => 'Only women', 'type' => 'checkbox', 'group' => 'rules' ),
		'rule_men'         => array( 'label' => 'Only men', 'type' => 'checkbox', 'group' => 'rules' ),
		'rule_family_violence' => array( 'label' => 'Only people who have experienced family violence or sexual assault', 'type' => 'checkbox', 'group' => 'rules' ),
		'rule_disability'  => array( 'label' => 'Only people living with disability', 'type' => 'checkbox', 'group' => 'rules' ),
		'rule_low_income'  => array( 'label' => 'Only people on a low income (means tested)', 'type' => 'checkbox', 'group' => 'rules' ),
		...cabwa_custom_rule_fields(), // CABWA's own, from Organisations > Eligibility questions (criteria.php)
		'rule_age_min'     => array( 'label' => 'Youngest age they help', 'type' => 'number', 'group' => 'rules', 'suffix' => 'years' ),
		'rule_age_max'     => array( 'label' => 'Oldest age they help', 'type' => 'number', 'group' => 'rules', 'suffix' => 'years' ),
		'rule_other'       => array( 'label' => 'Other conditions', 'type' => 'textarea', 'rows' => 2, 'group' => 'rules', 'help' => 'Anything the boxes above cannot say. Shown with the result.' ),
		'area_rules'       => array( 'label' => 'Different rules for one legal area', 'type' => 'area_rules', 'group' => 'rules', 'help' => 'Only when the rules change for one legal area or topic. For that area, areas covered and ages set here replace the ones above, and each "Only" ticked here is added to them.' ),

		// Capacity, set by CABWA or by the organisation through its emailed link.
		'contact_email'    => array( 'label' => 'Email for listing updates', 'type' => 'email', 'group' => 'status', 'private' => true, 'help' => 'A shared inbox such as intake@ is best. Update links and the quarterly check-in go here.' ),
		'status'           => array( 'label' => 'Status', 'type' => 'select', 'options' => wp_list_pluck( cabwa_statuses(), 'label' ), 'group' => 'status' ),
		'status_note'      => array( 'label' => 'Short note', 'type' => 'text', 'group' => 'status', 'help' => 'Up to 140 characters, e.g. "Family law only until March".' ),
		'status_until'     => array( 'label' => 'Until', 'type' => 'date', 'group' => 'status', 'help' => 'After this date the listing goes back to Taking referrals on its own.' ),
		'confirmed_on'     => array( 'label' => 'Last confirmed by the organisation', 'type' => 'date', 'group' => 'status', 'private' => true ),

		// Staff only.
		'staff_phone'      => array( 'label' => 'Direct referral line', 'type' => 'text', 'group' => 'staff', 'private' => true, 'help' => 'Not published. Shown to signed-in staff and partners.' ),
		'staff_notes'      => array( 'label' => 'Notes for staff', 'type' => 'textarea', 'rows' => 3, 'group' => 'staff', 'private' => true ),
		'reviewed_on'      => array( 'label' => 'Details last checked', 'type' => 'date', 'group' => 'staff', 'private' => true ),
		'workspace_only'   => array( 'label' => 'Uses the workspace only', 'type' => 'checkbox', 'group' => 'staff', 'private' => true, 'help' => 'For an organisation that refers people but does not take referrals. It is not shown as a service anywhere; its staff can still sign in and choose one of its offices.' ),
	);
}

add_action(
	'init',
	static function () {
		foreach ( cabwa_post_types() as $post_type ) {
			foreach ( cabwa_fields( $post_type ) as $key => $field ) {
				register_post_meta(
					$post_type,
					$key,
					array(
						'type'              => match ( $field['type'] ) {
							'number' => 'integer',
							'checkbox' => 'boolean',
							'checkboxes' => 'array',
							default => 'string',
						},
						'single'            => true,
						'show_in_rest'      => empty( $field['private'] ) && 'checkboxes' !== $field['type'],
						'sanitize_callback' => static fn( $value ) => cabwa_sanitize_field( $field, $value ),
						'auth_callback'     => static fn() => current_user_can( 'edit_posts' ),
					)
				);
			}
		}
	}
);

function cabwa_sanitize_field( array $field, $value ) {
	switch ( $field['type'] ) {
		case 'number':
			return '' === $value || null === $value ? '' : max( 0, (int) $value );
		case 'checkbox':
			return $value ? 1 : '';
		case 'checkboxes':
			return array_values( array_intersect( (array) $value, array_keys( $field['options'] ) ) );
		case 'select':
			return array_key_exists( (string) $value, $field['options'] ) ? (string) $value : '';
		case 'url':
			return esc_url_raw( trim( (string) $value ) );
		case 'email':
			return sanitize_email( (string) $value );
		case 'textarea':
			return sanitize_textarea_field( (string) $value );
		case 'hours':
		case 'locations':
		case 'area_rules':
			$rows = match ( $field['type'] ) {
				'hours' => cabwa_clean_hours( $value ),
				'locations' => cabwa_clean_locations( $value ),
				default => cabwa_clean_area_rules( $value ),
			};
			return $rows ? (string) wp_json_encode( $rows, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) : '';
		case 'date':
			return preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $value ) ? $value : '';
		default:
			return sanitize_text_field( (string) $value );
	}
}

add_action(
	'add_meta_boxes',
	static function ( string $post_type ) {
		if ( ! in_array( $post_type, cabwa_post_types(), true ) ) {
			return;
		}
		$used   = array_unique( array_column( cabwa_fields( $post_type ), 'group' ) );
		$groups = array_intersect_key( cabwa_field_groups(), array_flip( $used ) );
		if ( count( $groups ) > 1 ) {
			// Tabs sit straight under the title, not in a box (edit_form_after_title below).
			add_action( 'edit_form_after_title', static fn( WP_Post $post ) => cabwa_render_tabs( $post, array( 'args' => array( 'groups' => $groups ) ) ) );
		} else {
			add_meta_box( 'cabwa-' . key( $groups ), current( $groups ), 'cabwa_render_meta_box', $post_type, 'normal', 'high', array( 'group' => key( $groups ) ) );
		}
		remove_meta_box( 'pageparentdiv', $post_type, 'side' ); // Template picker: the theme sets one layout.
	}
);

/** All the field groups in one box, one tab each (tabs switched in assets/admin-fields.js). */
function cabwa_render_tabs( WP_Post $post, array $box ): void {
	$groups = $box['args']['groups'];
	echo '<nav class="nav-tab-wrapper cabwa-tabs" role="tablist">';
	foreach ( $groups as $group => $title ) {
		printf( '<a href="#cabwa-tab-%1$s" class="nav-tab" role="tab" data-cabwa-tab="%1$s">%2$s</a>', esc_attr( $group ), esc_html( $title ) );
	}
	echo '</nav>';
	foreach ( array_keys( $groups ) as $i => $group ) {
		printf( '<div class="cabwa-tab" id="cabwa-tab-%s" role="tabpanel"%s>', esc_attr( $group ), $i ? ' hidden' : '' );
		cabwa_render_meta_box( $post, array( 'args' => array( 'group' => $group ) ) );
		echo '</div>';
	}
}

function cabwa_render_meta_box( WP_Post $post, array $box ): void {
	static $nonce = false;
	$group = $box['args']['group'];
	if ( ! $nonce ) {
		wp_nonce_field( 'cabwa_fields', 'cabwa_fields_nonce' );
		$nonce = true;
	}
	echo '<div class="cabwa-fields">';
	do_action( 'cabwa_before_fields', $post, $group );
	$flags = 'rules' === $group ? cabwa_flag_rules() : array();
	foreach ( cabwa_fields( $post->post_type ) as $key => $field ) {
		if ( $field['group'] !== $group ) {
			continue;
		}
		// The yes/no "Only ..." rules show together as one table, where the first of them sits.
		if ( $flags && isset( $flags[ substr( $key, 5 ) ] ) && str_starts_with( $key, 'rule_' ) ) {
			if ( array_key_first( $flags ) === substr( $key, 5 ) ) {
				$on = array_values( array_filter( array_keys( $flags ), static fn( $f ) => (bool) get_post_meta( $post->ID, 'rule_' . $f, true ) ) );
				echo '<div class="cabwa-field"><fieldset><legend>Only for</legend>';
				echo cabwa_check_table( 'cabwa', array_combine( array_map( static fn( $f ) => 'rule_' . $f, array_keys( $flags ) ), array_map( static fn( $l ) => ucfirst( preg_replace( '/^Only /', '', $l ) ), $flags ) ), array_map( static fn( $f ) => 'rule_' . $f, $on ), true ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
				echo '<p class="description">Leave all empty when anyone can use them.</p></fieldset></div>';
			}
			continue;
		}
		$value = get_post_meta( $post->ID, $key, true );
		$id    = 'cabwa_' . $key;
		$name  = 'cabwa[' . $key . ']';

		echo '<div class="cabwa-field">';
		if ( 'checkbox' === $field['type'] ) {
			printf( '<label><input type="checkbox" name="%s" value="1"%s> %s</label>', esc_attr( $name ), checked( (bool) $value, true, false ), esc_html( $field['label'] ) );
		} elseif ( 'checkboxes' === $field['type'] ) {
			printf( '<fieldset><legend>%s</legend>%s</fieldset>', esc_html( $field['label'] ), cabwa_check_table( $name, $field['options'], (array) $value ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
		} else {
			printf( '<label for="%s">%s</label>', esc_attr( $id ), esc_html( $field['label'] ) );
			switch ( $field['type'] ) {
				case 'textarea':
					printf( '<textarea id="%s" name="%s" rows="%d" class="widefat">%s</textarea>', esc_attr( $id ), esc_attr( $name ), (int) ( $field['rows'] ?? 3 ), esc_textarea( (string) $value ) );
					break;
				case 'hours':
				case 'locations':
					// Rows edited by assets/admin-fields.js, which keeps this hidden input up to date.
					printf( '<input type="hidden" id="%s" name="%s" value="%s"><div data-cabwa-rows="%s" data-for="%s"></div>', esc_attr( $id ), esc_attr( $name ), esc_attr( (string) $value ), esc_attr( $field['type'] ), esc_attr( $id ) );
					break;
				case 'area_rules':
					cabwa_render_area_rules( $name, cabwa_clean_area_rules( $value ) );
					break;
				case 'select':
					printf( '<select id="%s" name="%s">', esc_attr( $id ), esc_attr( $name ) );
					foreach ( $field['options'] as $opt => $label ) {
						printf( '<option value="%s"%s>%s</option>', esc_attr( $opt ), selected( (string) $value, $opt, false ), esc_html( $label ) );
					}
					echo '</select>';
					break;
				default:
					printf(
						'<input id="%s" name="%s" type="%s" value="%s" placeholder="%s" class="%s">',
						esc_attr( $id ),
						esc_attr( $name ),
						esc_attr( $field['type'] ),
						esc_attr( (string) $value ),
						esc_attr( $field['placeholder'] ?? '' ),
						in_array( $field['type'], array( 'date', 'number' ), true ) ? 'small-text' : 'widefat'
					);
					if ( ! empty( $field['suffix'] ) ) {
						echo ' ' . esc_html( $field['suffix'] );
					}
					if ( 'reviewed_on' === $key ) {
						printf( ' <button type="button" class="button" data-cabwa-today="%s">Checked today</button>', esc_attr( $id ) );
					}
			}
		}
		if ( ! empty( $field['help'] ) ) {
			printf( '<p class="description">%s</p>', esc_html( $field['help'] ) );
		}
		echo '</div>';
	}
	echo '</div>';
}

add_action(
	'save_post',
	static function ( int $post_id, WP_Post $post ) {
		if ( ! in_array( $post->post_type, cabwa_post_types(), true )
			|| ! isset( $_POST['cabwa_fields_nonce'] )
			|| ! wp_verify_nonce( sanitize_key( $_POST['cabwa_fields_nonce'] ), 'cabwa_fields' )
			|| ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE )
			|| ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$input = isset( $_POST['cabwa'] ) && is_array( $_POST['cabwa'] ) ? wp_unslash( $_POST['cabwa'] ) : array();
		foreach ( cabwa_fields( $post->post_type ) as $key => $field ) {
			cabwa_save_field( $post_id, $key, $field, $input[ $key ] ?? '' );
		}
	},
	10,
	2
);

function cabwa_save_field( int $post_id, string $key, array $field, $raw ): void {
	$value = cabwa_sanitize_field( $field, $raw );
	if ( '' === $value || array() === $value ) {
		delete_post_meta( $post_id, $key );
	} else {
		// update_post_meta() unslashes, which would eat the backslashes in JSON.
		update_post_meta( $post_id, $key, in_array( $field['type'], array( 'hours', 'locations', 'area_rules' ), true ) ? wp_slash( $value ) : $value );
	}
}

/* ---------- Different rules for one legal area ---------- */

/** The yes/no "Only ..." rules a listing can set: flag => label (built in and CABWA's own). */
function cabwa_flag_rules(): array {
	$out = array();
	foreach ( cabwa_fields( 'cabwa_org' ) as $key => $f ) {
		if ( str_starts_with( $key, 'rule_' ) && 'checkbox' === $f['type'] ) {
			$out[ substr( $key, 5 ) ] = $f['label'];
		}
	}
	return $out;
}

/** @return list<array{area:string, regions:list<string>, flags:list<string>, ageMin:?int, ageMax:?int, note:string}> */
function cabwa_clean_area_rules( $rows ): array {
	$regions = array_keys( array( 'statewide' => '' ) + cabwa_regions() );
	$flags   = array_keys( cabwa_flag_rules() );
	$age     = static fn( $v ) => is_numeric( $v ) ? max( 0, (int) $v ) : null;
	$out     = array();
	foreach ( cabwa_json_list( $rows ) as $r ) {
		$area = sanitize_title( (string) ( $r['area'] ?? '' ) );
		if ( ! $area || ! term_exists( $area, 'cabwa_area' ) ) {
			continue;
		}
		$out[] = array(
			'area'    => $area,
			'regions' => array_values( array_intersect( (array) ( $r['regions'] ?? array() ), $regions ) ),
			'flags'   => array_values( array_intersect( (array) ( $r['flags'] ?? array() ), $flags ) ),
			'ageMin'  => $age( $r['ageMin'] ?? null ),
			'ageMax'  => $age( $r['ageMax'] ?? null ),
			'note'    => sanitize_text_field( (string) ( $r['note'] ?? '' ) ),
		);
	}
	return $out;
}

/**
 * Each saved row as one line in words, with its form fields hidden until Edit,
 * and a hidden empty row behind "Add rules for a legal area" (assets/admin-fields.js).
 * Remove clears the row's area, which saving drops.
 */
function cabwa_render_area_rules( string $name, array $rows ): void {
	$regions = array( 'statewide' => 'All of WA' ) + cabwa_regions();
	$flags   = cabwa_flag_rules();
	$rows[]  = array( 'area' => '', 'regions' => array(), 'flags' => array(), 'ageMin' => null, 'ageMax' => null, 'note' => '' );
	echo '<div class="cabwa-ar-list">';
	foreach ( $rows as $i => $r ) {
		$n = $name . '[' . $i . ']';
		echo '<div class="cabwa-ar" data-cabwa-ar>';
		if ( $r['area'] ) {
			printf( '<p class="cabwa-ar__sum"><span>%s</span> <button type="button" class="button-link" data-ar="edit">Edit</button> <button type="button" class="button-link button-link-delete" data-ar="remove">Remove</button></p>', esc_html( cabwa_area_rules_text( $r ) ) );
		} else {
			echo '<p><button type="button" class="button" data-ar="add">Add rules for a legal area</button></p>';
		}
		echo '<fieldset class="cabwa-area-rules" hidden>';
		printf( '<label>Legal area or topic <select name="%s[area]" data-ar-area><option value="">Choose an area</option>', esc_attr( $n ) );
		foreach ( cabwa_area_tree() as $a ) {
			printf( '<option value="%s"%s>%s</option>', esc_attr( $a['slug'] ), selected( $r['area'], $a['slug'], false ), esc_html( $a['label'] ) );
			foreach ( $a['topics'] as $t ) {
				printf( '<option value="%s"%s>&nbsp;&nbsp;&nbsp;%s</option>', esc_attr( $t['slug'] ), selected( $r['area'], $t['slug'], false ), esc_html( $t['label'] ) );
			}
		}
		echo '</select></label>';
		echo '<p class="cabwa-area-rules__h">Areas they cover for it</p>' . cabwa_check_table( $n . '[regions]', $regions, $r['regions'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
		echo '<p class="cabwa-area-rules__h">Also only for</p>' . cabwa_check_table( $n . '[flags]', array_map( static fn( $l ) => ucfirst( preg_replace( '/^Only /', '', $l ) ), $flags ), $r['flags'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
		printf(
			'<p class="cabwa-area-rules__ages"><label>Youngest age <input type="number" min="0" class="small-text" name="%1$s[ageMin]" value="%2$s"> years</label><label>Oldest age <input type="number" min="0" class="small-text" name="%1$s[ageMax]" value="%3$s"> years</label></p><label class="cabwa-area-rules__note">Other conditions for it <input type="text" class="widefat" name="%1$s[note]" value="%4$s"></label>',
			esc_attr( $n ),
			esc_attr( (string) ( $r['ageMin'] ?? '' ) ),
			esc_attr( (string) ( $r['ageMax'] ?? '' ) ),
			esc_attr( $r['note'] )
		);
		echo '</fieldset></div>';
	}
	echo '</div>';
}

/** One row in words, e.g. "Wills, estates and guardianship: also only people on a low income". */
function cabwa_area_rules_text( array $r ): string {
	$term   = get_term_by( 'slug', $r['area'], 'cabwa_area' );
	$flags  = cabwa_flag_rules();
	$region = array( 'statewide' => 'All of WA' ) + cabwa_regions();
	$parts  = array();
	if ( $r['regions'] ) {
		$parts[] = 'covers ' . implode( ', ', array_map( static fn( $k ) => $region[ $k ] ?? $k, $r['regions'] ) );
	}
	foreach ( $r['flags'] as $f ) {
		$parts[] = 'also ' . strtolower( $flags[ $f ] ?? $f );
	}
	if ( null !== $r['ageMin'] || null !== $r['ageMax'] ) {
		$parts[] = 'ages ' . ( $r['ageMin'] ?? 0 ) . ( null !== $r['ageMax'] ? ' to ' . $r['ageMax'] : ' and over' );
	}
	if ( $r['note'] ) {
		$parts[] = $r['note'];
	}
	return ( $term ? $term->name : $r['area'] ) . ': ' . ( $parts ? implode( '; ', $parts ) : 'no changes' );
}

/**
 * Checkboxes as a bordered table, three to a row. $options: value => label.
 * One list field posts name[] = value; separate yes/no fields ($separate) post name[value] = 1.
 */
function cabwa_check_table( string $name, array $options, array $checked, bool $separate = false ): string {
	$cells = array();
	foreach ( $options as $value => $label ) {
		$cells[] = sprintf(
			'<td><label><input type="checkbox" name="%s" value="%s"%s> %s</label></td>',
			esc_attr( $separate ? $name . '[' . $value . ']' : $name . '[]' ),
			esc_attr( $separate ? '1' : $value ),
			checked( in_array( $value, $checked, true ), true, false ),
			esc_html( $label )
		);
	}
	$rows = array_chunk( $cells, 3 );
	return '<table class="widefat striped cabwa-checks"><tbody>' . implode( '', array_map( static fn( $r ) => '<tr>' . implode( '', $r ) . str_repeat( '<td></td>', 3 - count( $r ) ) . '</tr>', $rows ) ) . '</tbody></table>';
}
