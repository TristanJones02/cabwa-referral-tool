<?php
/**
 * The eye on each row of the Organisations list opens a WordPress-style pop-up with
 * everything a listing says, laid out in boxes like its edit screen. It is
 * built from the same field list (cabwa_fields), so a new field shows up here
 * on its own. assets/admin-list.js opens it.
 *
 * Each row's preview is printed into the page as a <template>, so opening one
 * is instant and needs no request. A list page shows 20 rows.
 */

defined( 'ABSPATH' ) || exit;

function cabwa_is_org_list(): bool {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	return $screen && 'edit-cabwa_org' === $screen->id;
}

add_action(
	'admin_enqueue_scripts',
	static function () {
		if ( cabwa_is_org_list() ) {
			wp_enqueue_script( 'cabwa-admin-list', CABWA_CORE_URL . 'assets/admin-list.js', array(), (string) filemtime( CABWA_CORE_DIR . 'assets/admin-list.js' ), true );
		}
	}
);

/** One box of label and value rows, or '' when every value is empty. */
function cabwa_preview_box( string $title, array $rows ): string {
	$rows = array_filter( $rows, static fn( $html ) => '' !== $html );
	if ( ! $rows ) {
		return '';
	}
	$out = '';
	foreach ( $rows as $label => $html ) {
		$out .= '<div class="cabwa-preview__row"><dt>' . esc_html( $label ) . '</dt><dd>' . $html . '</dd></div>';
	}
	return '<div class="postbox"><div class="postbox-header"><h2 class="hndle">' . esc_html( $title ) . '</h2></div><div class="inside"><dl>' . $out . '</dl></div></div>';
}

function cabwa_preview_html( int $id ): string {
	$none      = static fn( string $t ) => '<span class="cabwa-preview__none">' . esc_html( $t ) . '</span>';
	$checked   = (string) get_post_meta( $id, 'reviewed_on', true );
	$confirmed = (string) get_post_meta( $id, 'confirmed_on', true );
	$edit      = cabwa_last_edit( $id );
	$status    = cabwa_effective_status( $id );

	$areas = '';
	foreach ( cabwa_area_groups( $id ) as $g ) {
		$areas .= '<div class="cabwa-preview__area"><strong>' . esc_html( $g['name'] ) . '</strong>' . ( $g['topics'] ? '<span>' . esc_html( implode( ', ', $g['topics'] ) ) . '</span>' : '' ) . '</div>';
	}

	$next = 'publish' !== get_post_status( $id ) ? '' : ( cabwa_is_due( $id )
		? '<strong>Due now</strong>'
		: esc_html( cabwa_date( wp_date( 'Y-m-d', strtotime( max( $checked, $confirmed ) ) + (int) cabwa_settings()['checkin_days'] * DAY_IN_SECONDS ) ) ) );

	$out = cabwa_preview_box(
		'At a glance',
		array(
			'Status'                   => esc_html( 'open' === $status['key'] ? 'Taking referrals' : cabwa_statuses()[ $status['key'] ]['label'] . ( $status['until'] ? ' until ' . cabwa_date( $status['until'] ) : '' ) ),
			'Legal areas and topics'   => $areas ?: $none( 'None chosen' ),
			'Details checked by CABWA' => $checked ? esc_html( cabwa_date( $checked ) ) : $none( 'Never' ),
			'Confirmed by them'        => $confirmed ? esc_html( cabwa_date( $confirmed ) ) : $none( 'Never' ),
			'Next check'               => $next,
			'Last edited'              => $edit['at'] ? esc_html( wp_date( 'd/m/Y g:i a', $edit['at'] ) . ( $edit['who'] ? ' by ' . $edit['who'] : '' ) ) : '',
		)
	);

	// Then every field, box by box, as on the edit screen. Those already shown above are left out.
	$shown  = array( 'status', 'status_until', 'reviewed_on', 'confirmed_on' );
	$fields = cabwa_fields( 'cabwa_org' );
	foreach ( cabwa_field_groups() as $group => $title ) {
		$rows = array();
		foreach ( $fields as $key => $f ) {
			if ( $group === $f['group'] && ! in_array( $key, $shown, true ) ) {
				$text                = cabwa_field_text( $f, get_post_meta( $id, $key, true ) );
				$rows[ $f['label'] ] = '' === $text ? '' : nl2br( esc_html( $text ) );
			}
		}
		$out .= cabwa_preview_box( $title, $rows );
	}
	return '<div class="cabwa-preview">' . $out . '</div>';
}

add_action(
	'admin_footer',
	static function () {
		global $wp_query;
		if ( ! cabwa_is_org_list() || empty( $wp_query->posts ) ) {
			return;
		}
		foreach ( $wp_query->posts as $post ) {
			$id = (int) $post->ID;
			printf(
				'<template id="cabwa-preview-%1$d" data-edit="%2$s" data-view="%3$s" data-title="%4$s">%5$s</template>',
				$id, // phpcs:ignore WordPress.Security.EscapeOutput
				esc_url( (string) get_edit_post_link( $id, 'raw' ) ),
				esc_url( 'publish' === $post->post_status ? (string) get_permalink( $id ) : (string) get_preview_post_link( $id ) ),
				esc_attr( get_the_title( $id ) ),
				cabwa_preview_html( $id ) // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside
			);
		}
		// One pop-up, filled from the template of the row that opened it.
		?>
		<dialog class="cabwa-modal" aria-labelledby="cabwa-preview-h">
			<div class="cabwa-modal__head">
				<h1 id="cabwa-preview-h"></h1>
				<button type="button" class="cabwa-modal__close" aria-label="Close" autofocus><span class="dashicons dashicons-no-alt" aria-hidden="true"></span></button>
			</div>
			<div class="cabwa-modal__body"></div>
			<div class="cabwa-modal__foot">
				<a class="button" data-cabwa-preview-view target="_blank" rel="noopener">View page<span class="screen-reader-text"> (opens in a new tab)</span></a>
				<a class="button button-primary" data-cabwa-preview-edit>Edit</a>
			</div>
		</dialog>
		<?php
	}
);
