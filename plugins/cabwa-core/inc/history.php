<?php
/**
 * Keeping listings current, in wp-admin.
 *
 *  - Change history: every save records who changed which field, from what to
 *    what. WordPress revisions only cover the title, and a listing is almost
 *    all fields, so this is the record of what a listing used to say.
 *  - When a listing last actually changed, and by whom (cabwa_last_edit).
 *  - Which listings are due for a check (used by the list in admin.php), and
 *    the Home page (inc/dashboard.php).
 *
 * A listing is due for a check when neither CABWA ("Details checked") nor the
 * organisation ("Last confirmed") has looked at it within the check-in period
 * in Settings.
 */

defined( 'ABSPATH' ) || exit;

const CABWA_HISTORY_KEEP = 200; // entries kept per listing, newest first

/* ---------- What a listing says, as plain text per field ---------- */

/** Readable text for one stored field value, so changes read as words, not JSON. */
function cabwa_field_text( array $field, $raw ): string {
	switch ( $field['type'] ) {
		case 'checkbox':
			return $raw ? 'Yes' : '';
		case 'checkboxes':
			return implode( ', ', array_map( static fn( $k ) => $field['options'][ $k ] ?? $k, (array) $raw ) );
		case 'select':
			// Nothing chosen means the first option, e.g. "Taking referrals".
			return (string) ( $field['options'][ (string) $raw ] ?? ( '' === (string) $raw ? reset( $field['options'] ) : $raw ) );
		case 'date':
			return cabwa_date( (string) $raw );
		case 'hours':
			return implode( "\n", cabwa_hours_lines( cabwa_clean_hours( $raw ) ) );
		case 'locations':
			$out = array();
			foreach ( cabwa_clean_locations( $raw ) as $l ) {
				$lines = array_merge(
					array( ( 'outreach' === $l['kind'] ? 'Visits: ' : 'Office: ' ) . $l['name'] ),
					cabwa_address_lines( $l ),
					array_map( static fn( $p ) => trim( ( $p['label'] ?? '' ) . ' ' . ( $p['number'] ?? '' ) ), $l['phones'] ),
					cabwa_hours_lines( $l['hours'] ),
					$l['note'] ? array( $l['note'] ) : array()
				);
				$out[] = implode( "\n", array_filter( $lines ) );
			}
			return implode( "\n\n", $out );
		default:
			// Browsers send textarea lines as \r\n; stored text may have \n. Same words, same text.
			return trim( str_replace( "\r\n", "\n", (string) $raw ) );
	}
}

/** Everything a person could change on a listing: label => text. */
function cabwa_listing_snapshot( int $id ): array {
	$post = get_post( $id );
	$snap = array( 'Name' => $post ? $post->post_title : '' );
	if ( $post && 'cabwa_org' === $post->post_type ) {
		$terms                           = wp_get_object_terms( $id, 'cabwa_area', array( 'fields' => 'names' ) );
		$snap['Legal areas and topics'] = is_wp_error( $terms ) ? '' : implode( ', ', $terms );
	}
	foreach ( cabwa_fields( (string) get_post_type( $id ) ) as $key => $field ) {
		$snap[ $field['label'] ] = cabwa_field_text( $field, get_post_meta( $id, $key, true ) );
	}
	return $snap;
}

/* ---------- Recording changes ---------- */

$GLOBALS['cabwa_history_before'] = array();

// Before WordPress writes the title and areas, note what the listing said.
add_action(
	'pre_post_update',
	static function ( int $id ) {
		if ( in_array( get_post_type( $id ), cabwa_post_types(), true ) && ! isset( $GLOBALS['cabwa_history_before'][ $id ] ) ) {
			$GLOBALS['cabwa_history_before'][ $id ] = cabwa_listing_snapshot( $id );
		}
	}
);

// After the fields are saved (they save at priority 10), compare and record.
add_action(
	'save_post',
	static function ( int $id, WP_Post $post ) {
		if ( wp_is_post_revision( $id ) || wp_is_post_autosave( $id ) || ! isset( $GLOBALS['cabwa_history_before'][ $id ] ) ) {
			return;
		}
		$before = $GLOBALS['cabwa_history_before'][ $id ];
		unset( $GLOBALS['cabwa_history_before'][ $id ] );
		if ( 'auto-draft' === $post->post_status ) {
			return;
		}
		$after   = cabwa_listing_snapshot( $id );
		$changes = array();
		foreach ( $after as $label => $to ) {
			$from = $before[ $label ] ?? '';
			if ( $from !== $to ) {
				$changes[] = array( 'field' => $label, 'from' => $from, 'to' => $to );
			}
		}
		if ( $changes ) {
			cabwa_record_change( $id, $changes );
		}
	},
	20,
	2
);

function cabwa_record_change( int $id, array $changes ): void {
	$user = wp_get_current_user();
	$log  = cabwa_history( $id );
	array_unshift(
		$log,
		array(
			'at'      => time(),
			'user'    => $user->ID,
			'who'     => $user->display_name ?: 'CABWA',
			'changes' => $changes,
		)
	);
	update_post_meta( $id, '_cabwa_history', wp_slash( (string) wp_json_encode( array_slice( $log, 0, CABWA_HISTORY_KEEP ), JSON_UNESCAPED_UNICODE ) ) );
	update_post_meta( $id, '_cabwa_last_change', time() );
}

/** @return list<array{at:int,user:int,who:string,changes:list<array{field:string,from:string,to:string}>}> */
function cabwa_history( int $id ): array {
	$log = json_decode( (string) get_post_meta( $id, '_cabwa_history', true ), true );
	return is_array( $log ) ? $log : array();
}

/** When the listing last changed and who did it; older listings fall back to WordPress's own record. */
function cabwa_last_edit( int $id ): array {
	$last = cabwa_history( $id )[0] ?? null;
	if ( $last ) {
		return array( 'at' => (int) $last['at'], 'who' => $last['who'] );
	}
	$by = get_userdata( (int) get_post_meta( $id, '_edit_last', true ) );
	return array( 'at' => (int) get_post_modified_time( 'U', true, $id ), 'who' => $by ? $by->display_name : '' );
}

function cabwa_when( int $ts ): string {
	return wp_date( 'd/m/Y g:i a', $ts );
}

/* ---------- The history box on the edit screen ---------- */

add_action(
	'add_meta_boxes',
	static function ( string $post_type ) {
		if ( in_array( $post_type, cabwa_post_types(), true ) ) {
			add_meta_box( 'cabwa-history', 'Change history', 'cabwa_render_history_box', $post_type, 'normal', 'low' );
		}
	}
);

function cabwa_render_history_box( WP_Post $post ): void {
	$log = cabwa_history( $post->ID );
	if ( ! $log ) {
		$last = cabwa_last_edit( $post->ID );
		echo '<p>No changes recorded yet. From now on, every save that changes something is listed here: who, when, and what it said before.</p>';
		if ( $last['at'] && 'auto-draft' !== $post->post_status ) {
			printf( '<p class="description">Last saved %s%s, before the history started.</p>', esc_html( cabwa_when( $last['at'] ) ), $last['who'] ? ' by ' . esc_html( $last['who'] ) : '' );
		}
		return;
	}
	echo '<ol class="cabwa-history">';
	foreach ( $log as $i => $entry ) {
		printf( '<li%s><p class="cabwa-history__when"><strong>%s</strong> by %s</p><table class="cabwa-history__table"><thead><tr><th scope="col">Field</th><th scope="col">Before</th><th scope="col">After</th></tr></thead><tbody>', $i >= 10 ? ' hidden' : '', esc_html( cabwa_when( (int) $entry['at'] ) ), esc_html( $entry['who'] ) );
		foreach ( $entry['changes'] as $c ) {
			printf(
				'<tr><th scope="row">%s</th><td>%s</td><td>%s</td></tr>',
				esc_html( $c['field'] ),
				cabwa_history_cell( $c['from'], $c['to'], 'del' ), // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside
				cabwa_history_cell( $c['to'], $c['from'], 'ins' ) // phpcs:ignore WordPress.Security.EscapeOutput
			);
		}
		echo '</tbody></table></li>';
	}
	echo '</ol>';
	if ( count( $log ) > 10 ) {
		printf( '<p><button type="button" class="button" data-cabwa-history-all>Show all %d changes</button></p>', count( $log ) );
	}
	printf( '<p class="description">The last %d saves are kept. Capacity status changes are also in the Capacity status box.</p>', CABWA_HISTORY_KEEP );
}

/**
 * One side of a change. In a list (lines, or "a, b, c") the items that are
 * not on the other side are marked, so a one-line change in a long list shows.
 */
function cabwa_history_cell( string $text, string $other, string $tag ): string {
	if ( '' === $text ) {
		return '<span class="cabwa-history__empty">Empty</span>';
	}
	$sep = str_contains( $text . $other, "\n" ) ? "\n" : ', ';
	$mine  = explode( $sep, $text );
	$theirs = '' === $other ? array() : explode( $sep, $other );
	if ( count( $mine ) < 2 && count( $theirs ) < 2 ) {
		return nl2br( esc_html( $text ) );
	}
	$out = array();
	foreach ( $mine as $item ) {
		$out[] = '' !== trim( $item ) && ! in_array( $item, $theirs, true ) ? "<$tag>" . esc_html( $item ) . "</$tag>" : esc_html( $item );
	}
	return implode( "\n" === $sep ? '<br>' : ', ', $out );
}

/* ---------- Due for a check ---------- */

function cabwa_due_cutoff(): string {
	return wp_date( 'Y-m-d', time() - (int) cabwa_settings()['checkin_days'] * DAY_IN_SECONDS );
}

/** Not checked by CABWA and not confirmed by the organisation within the check-in period. */
function cabwa_is_due( int $id ): bool {
	$cut = cabwa_due_cutoff();
	return max( (string) get_post_meta( $id, 'reviewed_on', true ), (string) get_post_meta( $id, 'confirmed_on', true ) ) < $cut;
}

/** Meta query clauses for the two views. */
function cabwa_due_meta_query( string $view ): array {
	$older = static fn( string $key, string $cut ) => array(
		'relation' => 'OR',
		array( 'key' => $key, 'compare' => 'NOT EXISTS' ),
		array( 'key' => $key, 'value' => $cut, 'compare' => '<' ),
	);
	if ( 'never' === $view ) {
		return array( array( 'key' => 'confirmed_on', 'compare' => 'NOT EXISTS' ) );
	}
	$cut = cabwa_due_cutoff();
	return array( 'relation' => 'AND', $older( 'reviewed_on', $cut ), $older( 'confirmed_on', $cut ) );
}

/** Published listings that are due, oldest check first. */
function cabwa_due_ids(): array {
	$ids = get_posts(
		array(
			'post_type'      => 'cabwa_org',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'meta_query'     => cabwa_due_meta_query( 'due' ), // phpcs:ignore WordPress.DB.SlowDBQuery -- tens of listings
		)
	);
	usort( $ids, static fn( $a, $b ) => strcmp( cabwa_last_check( $a ), cabwa_last_check( $b ) ) );
	return $ids;
}

/** The later of the two check dates, Y-m-d, or '' for never. */
function cabwa_last_check( int $id ): string {
	return max( (string) get_post_meta( $id, 'reviewed_on', true ), (string) get_post_meta( $id, 'confirmed_on', true ) );
}

function cabwa_count_view( string $view ): int {
	$q = new WP_Query(
		array(
			'post_type'      => 'cabwa_org',
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'meta_query'     => cabwa_due_meta_query( $view ), // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
	return (int) $q->found_posts;
}

/* ---------- Styles and the "Show all" button ---------- */

add_action(
	'admin_head',
	static function () {
		$screen = get_current_screen();
		if ( ! $screen || ! in_array( $screen->base, array( 'dashboard', 'edit', 'post' ), true ) ) {
			return;
		}
		?>
		<style>
			.cabwa-muted { color: #50575e; }
			.cabwa-due-list { margin: 0 0 12px; }
			.cabwa-due-list li { margin-bottom: 6px; }
			.cabwa-due-h { font-weight: 600; margin: 16px 0 8px !important; }
			.cabwa-history { list-style: none; margin: 0; }
			.cabwa-history > li { margin: 0 0 16px; }
			.cabwa-history__when { margin: 0 0 6px; }
			.cabwa-history__table { width: 100%; border-collapse: collapse; table-layout: fixed; }
			.cabwa-history__table th, .cabwa-history__table td { border: 1px solid #dcdcde; padding: 6px 8px; vertical-align: top; text-align: left; overflow-wrap: anywhere; }
			.cabwa-history__table thead th { background: #f6f7f7; }
			.cabwa-history__table tbody th { width: 22%; font-weight: 600; }
			.cabwa-history__empty { color: #646970; font-style: italic; }
			.cabwa-history del { background: #fcf0f1; color: #8a2424; }
			.cabwa-history ins { background: #edfaef; color: #1d6b2a; text-decoration: none; font-weight: 600; }
		</style>
		<script>
			document.addEventListener( 'click', ( e ) => {
				const b = e.target.closest( '[data-cabwa-history-all]' );
				if ( ! b ) return;
				document.querySelectorAll( '.cabwa-history > li[hidden]' ).forEach( ( li ) => ( li.hidden = false ) );
				b.closest( 'p' ).remove();
			} );
		</script>
		<?php
	}
);
