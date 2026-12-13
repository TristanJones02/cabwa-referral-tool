<?php
/**
 * Partner status updates, with no logins.
 *
 * Access belongs to the listing's "Email for listing updates" address (ideally
 * a shared inbox), never to a person. /partners/ asks for that address and
 * emails a link that works once, for one day, for that listing only. The
 * link opens a page with three things: status, a short note, an end date.
 *
 * Every change is logged on the listing and emailed to CABWA, which can put
 * the previous status back with one click. Alerts end on their own date.
 * Each listing also gets a check-in email every few months: one click to say
 * "all correct", or a link to update.
 */

defined( 'ABSPATH' ) || exit;

const CABWA_LINK_TTL = DAY_IN_SECONDS;

add_action(
	'init',
	static function () {
		add_rewrite_rule( '^partners/?$', 'index.php?cabwa_partner=request', 'top' );
		add_rewrite_rule( '^partners/update/?$', 'index.php?cabwa_partner=update', 'top' );
	}
);
add_filter( 'query_vars', static fn( array $v ) => array_merge( $v, array( 'cabwa_partner' ) ) );

/** /partners/ pages use the theme's "partner" template. */
add_filter(
	'template_include',
	static function ( string $template ) {
		if ( get_query_var( 'cabwa_partner' ) ) {
			status_header( 200 );
			nocache_headers();
			$block = locate_block_template( $template, 'page-partners', array( 'page-partners', 'page' ) );
			return $block ?: $template;
		}
		return $template;
	}
);
add_filter(
	'pre_get_document_title',
	static fn( string $t ) => get_query_var( 'cabwa_partner' ) ? 'Update your listing | ' . get_bloginfo( 'name' ) : $t
);

/* ---------- Tokens ---------- */

/** Makes a one-time link for an organisation. Only a hash is stored. */
function cabwa_make_link( int $org_id, string $purpose = 'update' ): string {
	$token = wp_generate_password( 40, false );
	set_transient( 'cabwa_tok_' . hash( 'sha256', $token ), array( 'org' => $org_id, 'purpose' => $purpose ), CABWA_LINK_TTL );
	return add_query_arg( 't', $token, home_url( '/partners/update/' ) );
}

/** @return array{org:int,purpose:string}|null */
function cabwa_read_token( string $token ): ?array {
	if ( ! preg_match( '/^[A-Za-z0-9]{40}$/', $token ) ) {
		return null;
	}
	$data = get_transient( 'cabwa_tok_' . hash( 'sha256', $token ) );
	return is_array( $data ) && 'cabwa_org' === get_post_type( $data['org'] ) ? $data : null;
}

function cabwa_spend_token( string $token ): void {
	delete_transient( 'cabwa_tok_' . hash( 'sha256', $token ) );
}

/** A few requests an hour per address and per visitor, so nobody can flood an inbox. */
function cabwa_rate_ok( string $bucket, int $max = 3 ): bool {
	$key   = 'cabwa_rate_' . hash( 'sha256', $bucket . wp_salt() );
	$count = (int) get_transient( $key );
	if ( $count >= $max ) {
		return false;
	}
	set_transient( $key, $count + 1, HOUR_IN_SECONDS );
	return true;
}

function cabwa_visitor(): string {
	return (string) ( $_SERVER['REMOTE_ADDR'] ?? '' ); // phpcs:ignore
}

/* ---------- Status log ---------- */

function cabwa_status_snapshot( int $id ): array {
	return array(
		'status' => (string) get_post_meta( $id, 'status', true ) ?: 'open',
		'note'   => (string) get_post_meta( $id, 'status_note', true ),
		'until'  => (string) get_post_meta( $id, 'status_until', true ),
	);
}

function cabwa_status_text( array $s ): string {
	$label = cabwa_statuses()[ $s['status'] ]['label'] ?? $s['status'];
	if ( 'open' !== $s['status'] && $s['until'] ) {
		$label .= ' until ' . cabwa_date( $s['until'] );
	}
	return $label . ( $s['note'] ? ': "' . $s['note'] . '"' : '' );
}

/** Records a change: who, when, before and after. Keeps the last 50. */
function cabwa_log_status( int $id, array $before, string $who ): void {
	$log   = (array) get_post_meta( $id, 'status_log', true );
	$log[] = array( 'at' => time(), 'who' => $who, 'before' => $before, 'after' => cabwa_status_snapshot( $id ) );
	update_post_meta( $id, 'status_log', array_slice( array_filter( $log ), -50 ) );
}

function cabwa_render_status_log( int $id ): void {
	$log = array_reverse( array_filter( (array) get_post_meta( $id, 'status_log', true ) ) );
	echo '<div class="cabwa-log"><h4>Recent changes</h4>';
	if ( ! $log ) {
		echo '<p class="description">No changes yet.</p></div>';
		return;
	}
	echo '<ul>';
	foreach ( array_slice( $log, 0, 8 ) as $i => $e ) {
		printf(
			'<li><strong>%s</strong> by %s: %s (was %s)',
			esc_html( wp_date( 'd/m/Y g:ia', $e['at'] ) ),
			esc_html( $e['who'] ),
			esc_html( cabwa_status_text( $e['after'] ) ),
			esc_html( cabwa_status_text( $e['before'] ) )
		);
		if ( 0 === $i ) {
			printf(
				' <a class="button button-small" href="%s">Put back</a>',
				esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=cabwa_undo_status&org=' . $id ), 'cabwa_undo_' . $id ) )
			);
		}
		echo '</li>';
	}
	echo '</ul></div>';
}

add_action(
	'admin_post_cabwa_undo_status',
	static function () {
		$id = absint( $_GET['org'] ?? 0 ); // phpcs:ignore
		check_admin_referer( 'cabwa_undo_' . $id );
		if ( ! current_user_can( 'edit_post', $id ) ) {
			wp_die( 'Not allowed.' );
		}
		$log  = array_filter( (array) get_post_meta( $id, 'status_log', true ) );
		$last = end( $log );
		if ( $last ) {
			$before = cabwa_status_snapshot( $id );
			cabwa_apply_status( $id, $last['before'] );
			cabwa_log_status( $id, $before, wp_get_current_user()->display_name . ' (put back)' );
		}
		wp_safe_redirect( get_edit_post_link( $id, 'raw' ) );
		exit;
	}
);

function cabwa_apply_status( int $id, array $s ): void {
	$fields = cabwa_fields( 'cabwa_org' );
	cabwa_save_field( $id, 'status', $fields['status'], 'open' === $s['status'] ? '' : $s['status'] );
	cabwa_save_field( $id, 'status_note', $fields['status_note'], 'open' === $s['status'] ? '' : mb_substr( $s['note'], 0, 140 ) );
	cabwa_save_field( $id, 'status_until', $fields['status_until'], 'open' === $s['status'] ? '' : $s['until'] );
}

/* ---------- Emails ---------- */

function cabwa_mail( string $to, string $subject, string $text ): bool {
	return wp_mail( $to, $subject, $text, array( 'Content-Type: text/plain; charset=UTF-8' ) );
}

function cabwa_notify_cabwa( int $org_id, string $what ): void {
	$to = cabwa_settings()['notify_email'];
	if ( ! $to ) {
		return;
	}
	cabwa_mail(
		$to,
		'Referral tool: ' . get_post_field( 'post_title', $org_id, 'raw' ) . ' ' . $what,
		get_post_field( 'post_title', $org_id, 'raw' ) . ' ' . $what . ".\n\nNow: " . cabwa_status_text( cabwa_status_snapshot( $org_id ) )
		. "\n\nSee the change, or put the previous status back:\n" . get_edit_post_link( $org_id, 'raw' ) . "\n"
	);
}

function cabwa_send_update_link( int $org_id ): void {
	$to = (string) get_post_meta( $org_id, 'contact_email', true );
	if ( ! $to ) {
		return;
	}
	cabwa_mail(
		$to,
		'Update your listing on the CABWA referral tool',
		"Hello,\n\nHere is your link to update " . get_post_field( 'post_title', $org_id, 'raw' ) . "'s listing on the Citizens Advice Bureau of WA referral tool:\n\n"
		. cabwa_make_link( $org_id ) . "\n\nIt works once, for the next 24 hours. If you did not ask for it, you can ignore this email.\n\nCitizens Advice Bureau of WA\n"
	);
}

/** Quarterly check-in: one link confirms, the other opens the update page. */
function cabwa_send_checkin( int $org_id ): void {
	$to = (string) get_post_meta( $org_id, 'contact_email', true );
	if ( ! $to ) {
		return;
	}
	$name = get_post_field( 'post_title', $org_id, 'raw' );
	cabwa_mail(
		$to,
		'Is your listing still right? ' . $name,
		"Hello,\n\nCABWA lists " . $name . " in its referral tool, so people with legal problems can find you.\n\n"
		. 'Right now your listing says: ' . cabwa_status_text( cabwa_status_snapshot( $org_id ) ) . ".\n\n"
		. "Yes, all correct (one click):\n" . cabwa_make_link( $org_id, 'confirm' ) . "\n\n"
		. "Something has changed:\n" . cabwa_make_link( $org_id ) . "\n\n"
		. "These links work for 24 hours. Need a new one later? Go to " . home_url( '/partners/' ) . "\n\nCitizens Advice Bureau of WA\n"
	);
	update_post_meta( $org_id, 'checkin_sent', time() );
}

/* ---------- Check-in schedule ---------- */

add_action(
	'init',
	static function () {
		if ( ! wp_next_scheduled( 'cabwa_daily' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'cabwa_daily' );
		}
	}
);

add_action(
	'cabwa_daily',
	static function () {
		$days = (int) cabwa_settings()['checkin_days'];
		$ids  = get_posts( array( 'post_type' => 'cabwa_org', 'post_status' => 'publish', 'posts_per_page' => 500, 'fields' => 'ids' ) );
		$sent = 0;
		foreach ( $ids as $id ) {
			$last = max( (int) get_post_meta( $id, 'checkin_sent', true ), (int) strtotime( (string) get_post_meta( $id, 'confirmed_on', true ) ) );
			// A few a day, so check-ins spread out rather than all arriving at once.
			if ( $sent < 5 && get_post_meta( $id, 'contact_email', true ) && time() - $last > $days * DAY_IN_SECONDS ) {
				cabwa_send_checkin( $id );
				++$sent;
			}
		}
	}
);

/* ---------- The pages ---------- */

function cabwa_render_partner_block(): string {
	wp_enqueue_style( 'cabwa-app' );
	$view = get_query_var( 'cabwa_partner' ) ?: 'request';
	return '<div class="cab-partner">' . ( 'update' === $view ? cabwa_partner_update_view() : cabwa_partner_request_view() ) . '</div>';
}

function cabwa_partner_request_view(): string {
	$msg  = '';
	$tone = 'ok';
	// phpcs:disable WordPress.Security.NonceVerification -- public form, works on cached pages; protected by rate limits and a hidden field.
	if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) && empty( $_POST['website'] ) ) {
		$kind = sanitize_key( $_POST['kind'] ?? '' );
		if ( 'link' === $kind ) {
			$email = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
			if ( is_email( $email ) && cabwa_rate_ok( 'mail:' . strtolower( $email ) ) && cabwa_rate_ok( 'ip:' . cabwa_visitor(), 6 ) ) {
				$orgs = get_posts( array( 'post_type' => 'cabwa_org', 'post_status' => 'publish', 'posts_per_page' => 20, 'fields' => 'ids', 'meta_query' => array( array( 'key' => 'contact_email', 'value' => $email, 'compare' => '=' ) ) ) ); // phpcs:ignore
				foreach ( $orgs as $id ) {
					cabwa_send_update_link( $id );
				}
			}
			// The same answer either way, so the page never reveals which addresses are on file.
			$msg = 'If that address is on a listing, we have sent it a link. It works once, for 24 hours. Check the junk folder too.';
		} elseif ( 'ask' === $kind && cabwa_rate_ok( 'ip:' . cabwa_visitor(), 6 ) ) {
			$org     = sanitize_text_field( wp_unslash( $_POST['org'] ?? '' ) );
			$change  = sanitize_textarea_field( wp_unslash( $_POST['change'] ?? '' ) );
			$contact = sanitize_text_field( wp_unslash( $_POST['contact'] ?? '' ) );
			if ( $org && $change && $contact ) {
				cabwa_mail(
					cabwa_settings()['notify_email'],
					'Referral tool: please update ' . $org,
					"Someone asked CABWA to update a listing. Nothing changes until CABWA does it.\n\nOrganisation: $org\nWhat has changed:\n$change\n\nContact: $contact\n"
				);
				$msg = 'Thank you. CABWA will check the change and update your listing.';
			} else {
				$msg  = 'Please fill in all three boxes.';
				$tone = 'error';
			}
		}
	}
	// phpcs:enable
	ob_start();
	?>
	<h1>Update your listing</h1>
	<p class="cab-lead">For organisations that take referrals from the CABWA referral tool. You can tell people if you are at capacity, or closed for a while, without a password.</p>
	<?php if ( $msg ) : ?>
		<p class="cab-notice" data-tone="<?php echo esc_attr( $tone ); ?>" role="status"><?php echo esc_html( $msg ); ?></p>
	<?php endif; ?>
	<div class="cab-partner__grid">
		<form method="post" class="cab-panel">
			<h2>Get an update link</h2>
			<p>Enter your organisation's email address, the one CABWA has for your listing. We will email a link that opens your listing's update page.</p>
			<input type="hidden" name="kind" value="link">
			<p class="cab-hp" aria-hidden="true"><label>Leave empty <input name="website" tabindex="-1" autocomplete="off"></label></p>
			<label for="cab-p-email">Organisation email</label>
			<input id="cab-p-email" type="email" name="email" required autocomplete="email">
			<button class="cab-btn cab-btn--primary" type="submit">Email me a link</button>
		</form>
		<form method="post" class="cab-panel">
			<h2>Not on file? Ask CABWA</h2>
			<p>Using a different address, or need to change something else, such as a phone number or services? Tell us and CABWA will update it.</p>
			<input type="hidden" name="kind" value="ask">
			<p class="cab-hp" aria-hidden="true"><label>Leave empty <input name="website" tabindex="-1" autocomplete="off"></label></p>
			<label for="cab-p-org">Organisation</label>
			<input id="cab-p-org" name="org" required>
			<label for="cab-p-change">What has changed</label>
			<textarea id="cab-p-change" name="change" rows="4" required></textarea>
			<label for="cab-p-contact">Your name and phone or email</label>
			<input id="cab-p-contact" name="contact" required>
			<button class="cab-btn cab-btn--secondary" type="submit">Send to CABWA</button>
		</form>
	</div>
	<?php
	return (string) ob_get_clean();
}

function cabwa_partner_update_view(): string {
	// phpcs:disable WordPress.Security.NonceVerification -- the one-time token is the check.
	$token = sanitize_text_field( wp_unslash( $_REQUEST['t'] ?? '' ) );
	$data  = cabwa_read_token( $token );
	if ( ! $data ) {
		return '<h1>This link has expired</h1><p class="cab-lead">Update links work once, for 24 hours.</p><p><a class="cab-btn cab-btn--primary" href="' . esc_url( home_url( '/partners/' ) ) . '">Get a new link</a></p>';
	}
	$id   = $data['org'];
	$name = get_post_field( 'post_title', $id, 'raw' );

	// One-click "all correct" from the check-in email.
	if ( 'confirm' === $data['purpose'] ) {
		cabwa_spend_token( $token );
		update_post_meta( $id, 'confirmed_on', cabwa_today() );
		return '<h1>Thank you</h1><p class="cab-lead">' . esc_html( $name ) . '\'s listing is confirmed as correct. We will check in again in a few months.</p>';
	}

	if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
		$status = sanitize_key( $_POST['status'] ?? 'open' );
		$status = isset( cabwa_statuses()[ $status ] ) ? $status : 'open';
		$note   = mb_substr( sanitize_text_field( wp_unslash( $_POST['note'] ?? '' ) ), 0, 140 );
		$until  = sanitize_text_field( wp_unslash( $_POST['until'] ?? '' ) );
		$max    = wp_date( 'Y-m-d', strtotime( '+6 months' ) );
		if ( 'open' !== $status && ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $until ) || $until <= cabwa_today() || $until > $max ) ) {
			$error = 'Choose an end date between tomorrow and ' . cabwa_date( $max ) . '.';
		} else {
			cabwa_spend_token( $token );
			$before = cabwa_status_snapshot( $id );
			cabwa_apply_status( $id, array( 'status' => $status, 'note' => $note, 'until' => $until ) );
			update_post_meta( $id, 'confirmed_on', cabwa_today() );
			cabwa_log_status( $id, $before, 'The organisation (emailed link)' );
			cabwa_notify_cabwa( $id, 'updated its status' );
			$now = cabwa_effective_status( $id );
			return '<h1>Saved</h1><p class="cab-lead">' . esc_html( $name ) . ' now shows as: <strong>' . esc_html( $now['label'] ?: 'Taking referrals' ) . '</strong>.</p>'
				. ( 'open' !== $status ? '<p>On ' . esc_html( cabwa_date( $until ) ) . ' it goes back to Taking referrals by itself. We will email you the day before in case you want to extend it.</p>' : '' )
				. '<p><a href="' . esc_url( get_permalink( $id ) ) . '">See your listing</a></p>';
		}
	}
	// phpcs:enable

	$now     = cabwa_status_snapshot( $id );
	$default = wp_date( 'Y-m-d', strtotime( '+14 days' ) );
	ob_start();
	?>
	<h1><?php echo esc_html( $name ); ?></h1>
	<p class="cab-lead">Let people know if you cannot take new clients for a while. Everything else on your listing stays as it is.</p>
	<?php if ( ! empty( $error ) ) : ?>
		<p class="cab-notice" data-tone="error" role="alert"><?php echo esc_html( $error ); ?></p>
	<?php endif; ?>
	<form method="post" class="cab-panel cab-status-form">
		<input type="hidden" name="t" value="<?php echo esc_attr( $token ); ?>">
		<fieldset class="cab-q">
			<legend>Your status</legend>
			<div class="cab-q__opts cab-q__opts--stack">
				<?php foreach ( cabwa_statuses() as $key => $s ) : ?>
					<label class="cab-radio"><input type="radio" name="status" value="<?php echo esc_attr( $key ); ?>" <?php checked( $now['status'], $key ); ?>><span><?php echo esc_html( $s['label'] ); ?></span></label>
				<?php endforeach; ?>
			</div>
		</fieldset>
		<div class="cab-status-form__extra">
			<label for="cab-s-note">Short note <span class="cab-optional">Optional</span></label>
			<input id="cab-s-note" name="note" maxlength="140" value="<?php echo esc_attr( $now['note'] ); ?>" aria-describedby="cab-s-note-h">
			<p id="cab-s-note-h" class="cab-hint">Up to 140 characters, e.g. "Family law only until March".</p>
			<label for="cab-s-until">Until</label>
			<input id="cab-s-until" type="date" name="until" value="<?php echo esc_attr( $now['until'] ?: $default ); ?>" min="<?php echo esc_attr( wp_date( 'Y-m-d', strtotime( '+1 day' ) ) ); ?>" max="<?php echo esc_attr( wp_date( 'Y-m-d', strtotime( '+6 months' ) ) ); ?>" aria-describedby="cab-s-until-h">
			<p id="cab-s-until-h" class="cab-hint">After this date your listing goes back to Taking referrals by itself.</p>
		</div>
		<button class="cab-btn cab-btn--primary" type="submit">Save</button>
	</form>
	<?php
	return (string) ob_get_clean();
}

/** The day before an alert ends, offer to extend it. */
add_action(
	'cabwa_daily',
	static function () {
		$tomorrow = wp_date( 'Y-m-d', strtotime( '+1 day' ) );
		$ids      = get_posts( array( 'post_type' => 'cabwa_org', 'posts_per_page' => 500, 'fields' => 'ids', 'meta_key' => 'status_until', 'meta_value' => $tomorrow ) ); // phpcs:ignore
		foreach ( $ids as $id ) {
			$to = (string) get_post_meta( $id, 'contact_email', true );
			if ( $to && 'open' !== cabwa_effective_status( $id )['key'] ) {
				cabwa_mail(
					$to,
					'Your alert ends tomorrow: ' . get_post_field( 'post_title', $id, 'raw' ),
					"Hello,\n\nTomorrow your listing goes back to Taking referrals.\n\nNeed longer? Extend it here (works for 24 hours):\n" . cabwa_make_link( $id ) . "\n\nCitizens Advice Bureau of WA\n"
				);
			}
		}
	}
);
