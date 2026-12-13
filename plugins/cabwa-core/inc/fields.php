<?php
/**
 * Structured fields. One definition list drives meta registration, the edit
 * screen boxes and saving, so adding a field is one line.
 *
 * type: text | textarea | url | email | date | number | checkbox | checkboxes | select
 *       | hours | locations (rows stored as JSON, edited in assets/admin-fields.js)
 * group: which box on the edit screen it sits in.
 * private: never sent to the public finder (staff workspace only).
 */

defined( 'ABSPATH' ) || exit;

function cabwa_field_groups(): array {
	return array(
		'details'  => 'What they do',
		'contact'  => 'How to contact them',
		'rules'    => 'Who they help (used by the finder)',
		'status'   => 'Capacity status',
		'staff'    => 'Staff only',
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
		'rule_age_min'     => array( 'label' => 'Youngest age they help', 'type' => 'number', 'group' => 'rules' ),
		'rule_age_max'     => array( 'label' => 'Oldest age they help', 'type' => 'number', 'group' => 'rules' ),
		'rule_other'       => array( 'label' => 'Other conditions', 'type' => 'text', 'group' => 'rules', 'help' => 'Anything the boxes above cannot say. Shown with the result.' ),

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
			$rows = 'hours' === $field['type'] ? cabwa_clean_hours( $value ) : cabwa_clean_locations( $value );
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
		$used = array_unique( array_column( cabwa_fields( $post_type ), 'group' ) );
		foreach ( cabwa_field_groups() as $group => $title ) {
			if ( in_array( $group, $used, true ) ) {
				add_meta_box( 'cabwa-' . $group, $title, 'cabwa_render_meta_box', $post_type, 'normal', 'high', array( 'group' => $group ) );
			}
		}
	}
);

function cabwa_render_meta_box( WP_Post $post, array $box ): void {
	$group = $box['args']['group'];
	if ( 'details' === $group || 'resource' === $group ) {
		wp_nonce_field( 'cabwa_fields', 'cabwa_fields_nonce' );
	}
	echo '<div class="cabwa-fields">';
	do_action( 'cabwa_before_fields', $post, $group );
	foreach ( cabwa_fields( $post->post_type ) as $key => $field ) {
		if ( $field['group'] !== $group ) {
			continue;
		}
		$value = get_post_meta( $post->ID, $key, true );
		$id    = 'cabwa_' . $key;
		$name  = 'cabwa[' . $key . ']';

		echo '<div class="cabwa-field">';
		if ( 'checkbox' === $field['type'] ) {
			printf( '<label><input type="checkbox" name="%s" value="1"%s> %s</label>', esc_attr( $name ), checked( (bool) $value, true, false ), esc_html( $field['label'] ) );
		} elseif ( 'checkboxes' === $field['type'] ) {
			printf( '<fieldset><legend>%s</legend>', esc_html( $field['label'] ) );
			foreach ( $field['options'] as $opt => $label ) {
				printf( '<label><input type="checkbox" name="%s[]" value="%s"%s> %s</label>', esc_attr( $name ), esc_attr( $opt ), checked( in_array( $opt, (array) $value, true ), true, false ), esc_html( $label ) );
			}
			echo '</fieldset>';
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
	if ( 'status' === $group ) {
		cabwa_render_status_log( $post->ID );
	}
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
		$input  = isset( $_POST['cabwa'] ) && is_array( $_POST['cabwa'] ) ? wp_unslash( $_POST['cabwa'] ) : array();
		$before = cabwa_status_snapshot( $post_id );
		foreach ( cabwa_fields( $post->post_type ) as $key => $field ) {
			cabwa_save_field( $post_id, $key, $field, $input[ $key ] ?? '' );
		}
		if ( 'cabwa_org' === $post->post_type && cabwa_status_snapshot( $post_id ) !== $before ) {
			cabwa_log_status( $post_id, $before, wp_get_current_user()->display_name ?: 'CABWA' );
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
		update_post_meta( $post_id, $key, in_array( $field['type'], array( 'hours', 'locations' ), true ) ? wp_slash( $value ) : $value );
	}
}
