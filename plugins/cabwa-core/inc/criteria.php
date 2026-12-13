<?php
/**
 * The Eligibility screen: what CABWA changes about the finder's questions
 * without a developer.
 *
 * Standard questions (vocab.php): their wording, and the ages the age groups
 * start at, kept in the option "cabwa_standard_questions". Their answers stay
 * in code because the matching depends on them.
 *
 * CABWA's own questions: yes/no only, kept in the option "cabwa_criteria".
 * Each one becomes:
 *   - a tick box in "Who they help" on every listing (meta rule_{key})
 *   - a question in the finder and the workspace, asked only when a listing
 *     in the results has the box ticked, with "Prefer not to say"
 *   - a rule in assets/match.js: "Yes" fits, "No" rules the listing out
 *
 * A key is made from the tick box wording when it is added and never changes,
 * so rewording a question keeps every listing's ticks. Removing a question
 * leaves the ticks stored: adding the same wording back brings them back.
 */

defined( 'ABSPATH' ) || exit;

const CABWA_CRITERIA_OPTION = 'cabwa_criteria';
const CABWA_STANDARD_OPTION = 'cabwa_standard_questions';
const CABWA_AGE_STARTS      = array( 18, 25, 60 );

function cabwa_standard_settings(): array {
	$s = get_option( CABWA_STANDARD_OPTION, array() );
	return is_array( $s ) ? $s : array();
}

/** key => array( label, ask ): changed wording only. */
function cabwa_standard_wording(): array {
	return (array) ( cabwa_standard_settings()['wording'] ?? array() );
}

/** The ages each age group starts at, lowest first, e.g. 18, 25, 60. */
function cabwa_age_starts(): array {
	$starts = cabwa_clean_age_starts( (string) implode( ',', (array) ( cabwa_standard_settings()['age_starts'] ?? array() ) ) );
	return $starts ?: CABWA_AGE_STARTS;
}

/** "18, 25, 60" => array( 18, 25, 60 ). Ages 1 to 110, each once, in order. */
function cabwa_clean_age_starts( string $text ): array {
	preg_match_all( '/\d+/', $text, $m );
	$ages = array_unique( array_filter( array_map( 'intval', $m[0] ), static fn( $n ) => $n >= 1 && $n <= 110 ) );
	sort( $ages );
	return array_values( $ages );
}

/** key => array( label, question, ask, short ), in the order added. */
function cabwa_custom_criteria(): array {
	$all = get_option( CABWA_CRITERIA_OPTION, array() );
	return is_array( $all ) ? $all : array();
}

/** Tick boxes for the listing edit screen, added to cabwa_fields(). */
function cabwa_custom_rule_fields(): array {
	$out = array();
	foreach ( cabwa_custom_criteria() as $key => $c ) {
		$out[ 'rule_' . $key ] = array( 'label' => $c['label'], 'type' => 'checkbox', 'group' => 'rules' );
	}
	return $out;
}

/** Finder and workspace questions, added to cabwa_questions(). */
function cabwa_custom_questions(): array {
	$out = array();
	foreach ( cabwa_custom_criteria() as $key => $c ) {
		$out[ $key ] = array(
			'label'   => $c['question'],
			'short'   => $c['short'] ?: $c['label'],
			'ask'     => $c['ask'] ?: $c['question'],
			'rule'    => $key,
			'options' => array( 'yes' => 'Yes', 'no' => 'No', 'skip' => 'Prefer not to say' ),
			'match'   => array( 'yes' ),
		);
	}
	return $out;
}

/** The matching rules assets/match.js adds to its built-in ones. */
function cabwa_custom_rules(): array {
	$out = array();
	foreach ( cabwa_custom_criteria() as $key => $c ) {
		$out[ $key ] = array( 'question' => $key, 'match' => array( 'yes' ), 'label' => $c['label'], 'short' => $c['short'] ?: $c['label'] );
	}
	return $out;
}

/* ---------- The screen ---------- */

const CABWA_CRITERIA_CAP = 'manage_categories';

add_action(
	'admin_menu',
	static function () {
		add_menu_page( 'Eligibility questions', 'Eligibility', CABWA_CRITERIA_CAP, 'cabwa-criteria', 'cabwa_render_criteria_page', 'dashicons-groups', '7.25' ); // after Legal areas
	}
);

/** How many listings have each question's box ticked. */
function cabwa_criteria_counts(): array {
	global $wpdb;
	$keys = array_map( static fn( $k ) => 'rule_' . $k, array_keys( cabwa_custom_criteria() ) );
	if ( ! $keys ) {
		return array();
	}
	$in   = implode( ',', array_fill( 0, count( $keys ), '%s' ) );
	$rows = $wpdb->get_results( $wpdb->prepare( "SELECT m.meta_key, COUNT(*) n FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE p.post_type = 'cabwa_org' AND p.post_status NOT IN ('trash','auto-draft') AND m.meta_value = '1' AND m.meta_key IN ($in) GROUP BY m.meta_key", ...$keys ) ); // phpcs:ignore WordPress.DB
	$out  = array();
	foreach ( $rows as $r ) {
		$out[ substr( $r->meta_key, 5 ) ] = (int) $r->n;
	}
	return $out;
}

/** The four inputs for one question. */
function cabwa_criteria_inputs( string $name, array $c, bool $required ): string {
	$rows = array(
		'label'    => array( 'Tick box on a listing', 'Only veterans and their families', 'Shown on the listing edit screen and with results.', $required ),
		'question' => array( 'Question for the public', 'Have you, or someone in your family, served in the Australian Defence Force?', 'Answers: Yes, No, Prefer not to say.', $required ),
		'ask'      => array( 'Question for staff', 'Has the client, or someone in their family, served in the Defence Force?', 'Optional.', false ),
		'short'    => array( 'Short name', 'Veteran or family', 'Optional. Shown in the answer summary and workspace results.', false ),
	);
	$out = '';
	foreach ( $rows as $f => [ $label, $eg, $help, $req ] ) {
		$id   = sanitize_html_class( $name . '-' . $f );
		$out .= sprintf(
			'<tr><th scope="row"><label for="%1$s">%2$s</label></th><td><input type="text" class="large-text" id="%1$s" name="%3$s[%4$s]" value="%5$s" placeholder="%6$s"%7$s aria-describedby="%1$s-help"><p class="description" id="%1$s-help">%8$s</p></td></tr>',
			esc_attr( $id ),
			esc_html( $label ),
			esc_attr( $name ),
			esc_attr( $f ),
			esc_attr( $c[ $f ] ?? '' ),
			esc_attr( 'e.g. ' . $eg ),
			$req ? ' required' : '',
			esc_html( $help )
		);
	}
	return '<table class="form-table" role="presentation"><tbody>' . $out . '</tbody></table>';
}

function cabwa_render_criteria_page(): void {
	$custom = cabwa_custom_criteria();
	$counts = cabwa_criteria_counts();
	$done   = sanitize_key( $_GET['done'] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification
	$notes  = array(
		'added'   => 'Question added.',
		'saved'   => 'Changes saved.',
		'removed' => 'Question removed.',
	);
	?>
	<div class="wrap">
		<h1>Eligibility questions</h1>
		<?php if ( isset( $notes[ $done ] ) ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php echo esc_html( $notes[ $done ] ); ?></p></div>
		<?php endif; ?>

		<h2>Standard questions</h2>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="max-width: 1200px">
			<input type="hidden" name="action" value="cabwa_criteria">
			<input type="hidden" name="do" value="standard">
			<?php wp_nonce_field( 'cabwa_criteria' ); ?>
			<p>An empty box uses the original wording.</p>
			<table class="widefat striped cabwa-standard">
				<thead><tr><th scope="col" style="width: 38%">Question for the public</th><th scope="col" style="width: 38%">Question for staff</th><th scope="col">Answers</th></tr></thead>
				<tbody>
					<?php
					$now = cabwa_questions();
					foreach ( cabwa_standard_questions() as $key => $q ) :
						$opts = array_diff_key( $now[ $key ]['options'], array( 'skip' => 1 ) );
						?>
						<tr>
							<td><textarea class="widefat" rows="2" name="std[<?php echo esc_attr( $key ); ?>][label]" placeholder="<?php echo esc_attr( $q['label'] ); ?>" aria-label="<?php echo esc_attr( 'Question for the public: ' . $q['short'] ); ?>"><?php echo esc_textarea( $now[ $key ]['label'] ); ?></textarea></td>
							<td><textarea class="widefat" rows="2" name="std[<?php echo esc_attr( $key ); ?>][ask]" placeholder="<?php echo esc_attr( $q['ask'] ); ?>" aria-label="<?php echo esc_attr( 'Question for staff: ' . $q['short'] ); ?>"><?php echo esc_textarea( $now[ $key ]['ask'] ); ?></textarea></td>
							<td><?php echo esc_html( 'region' === $key ? 'A WA region' : implode( ', ', $opts ) ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="cabwa-age-starts">Age groups start at</label></th>
					<td>
						<input type="text" class="regular-text" id="cabwa-age-starts" name="age_starts" value="<?php echo esc_attr( implode( ', ', cabwa_age_starts() ) ); ?>" aria-describedby="cabwa-age-starts-help">
						<p class="description" id="cabwa-age-starts-help"><?php echo esc_html( 'e.g. 18, 25, 60 gives Under 18, 18 to 24, 25 to 59, 60 or over.' ); ?></p>
					</td>
				</tr>
			</table>
			<p class="submit"><button type="submit" class="button button-primary">Save changes</button></p>
		</form>

		<h2>Your questions</h2>
		<p>Each question adds a tick box to every listing. The finder and workspace ask it when a listing in the results has the box ticked.</p>
		<?php if ( ! $custom ) : ?>
			<p>None yet.</p>
		<?php endif; ?>
		<?php foreach ( $custom as $key => $c ) : ?>
			<?php $n = $counts[ $key ] ?? 0; ?>
			<div class="postbox" style="max-width: 960px">
				<div class="postbox-header"><h3 class="hndle" style="cursor: default"><?php echo esc_html( $c['label'] ); ?></h3></div>
				<div class="inside">
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="cabwa_criteria">
						<input type="hidden" name="key" value="<?php echo esc_attr( $key ); ?>">
						<?php wp_nonce_field( 'cabwa_criteria' ); ?>
						<p><?php echo esc_html( 1 === $n ? 'Ticked on 1 listing.' : sprintf( 'Ticked on %d listings.', $n ) ); ?></p>
						<?php echo cabwa_criteria_inputs( 'c-' . $key, $c, true ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside ?>
						<p class="submit">
							<button type="submit" name="do" value="save" class="button button-primary">Save changes</button>
							<button type="submit" name="do" value="remove" class="button-link button-link-delete" style="margin-left: 12px" formnovalidate
								onclick="return confirm(<?php echo esc_attr( wp_json_encode( $n ? sprintf( 'Remove this question? It is ticked on %d %s.', $n, 1 === $n ? 'listing' : 'listings' ) : 'Remove this question?' ) ); ?>)">Remove question</button>
						</p>
					</form>
				</div>
			</div>
		<?php endforeach; ?>

		<h2>Add a question</h2>
		<div class="postbox" style="max-width: 960px">
			<div class="inside">
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="cabwa_criteria">
					<input type="hidden" name="do" value="add">
					<?php wp_nonce_field( 'cabwa_criteria' ); ?>
					<?php echo cabwa_criteria_inputs( 'c-new', array(), true ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside ?>
					<p class="submit"><button type="submit" class="button button-primary">Add question</button></p>
				</form>
			</div>
		</div>
	</div>
	<?php
}

add_action(
	'admin_post_cabwa_criteria',
	static function () {
		if ( ! current_user_can( CABWA_CRITERIA_CAP ) ) {
			wp_die( 'You cannot change eligibility questions.', 403 );
		}
		check_admin_referer( 'cabwa_criteria' );
		if ( 'standard' === sanitize_key( wp_unslash( $_POST['do'] ?? '' ) ) ) {
			cabwa_save_standard_questions();
		}
		$all  = cabwa_custom_criteria();
		$do   = sanitize_key( wp_unslash( $_POST['do'] ?? '' ) );
		$key  = sanitize_key( wp_unslash( $_POST['key'] ?? '' ) );
		$name = 'add' === $do ? 'c-new' : 'c-' . $key;
		$in   = (array) wp_unslash( $_POST[ $name ] ?? array() ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- each value is cleaned below
		$c    = array();
		foreach ( array( 'label', 'question', 'ask', 'short' ) as $f ) {
			$c[ $f ] = sanitize_text_field( (string) ( $in[ $f ] ?? '' ) );
		}
		$back = admin_url( 'admin.php?page=cabwa-criteria' );

		if ( 'remove' === $do && isset( $all[ $key ] ) ) {
			unset( $all[ $key ] );
			update_option( CABWA_CRITERIA_OPTION, $all, false );
			wp_safe_redirect( add_query_arg( 'done', 'removed', $back ) );
			exit;
		}
		if ( '' === $c['label'] || '' === $c['question'] ) {
			wp_die( 'A question needs its tick box wording and its question for the public.', 400, array( 'back_link' => true ) );
		}
		if ( 'save' === $do && isset( $all[ $key ] ) ) {
			$all[ $key ] = $c;
			update_option( CABWA_CRITERIA_OPTION, $all, false );
			wp_safe_redirect( add_query_arg( 'done', 'saved', $back ) );
			exit;
		}
		if ( 'add' === $do ) {
			// A short, stable key from the wording, never one a built-in question or another field uses.
			$base = 'c_' . substr( str_replace( '-', '_', sanitize_title( $c['label'] ) ), 0, 40 );
			$new  = $base;
			for ( $i = 2; isset( $all[ $new ] ) || isset( cabwa_questions()[ $new ] ); $i++ ) {
				$new = $base . '_' . $i;
			}
			$all[ $new ] = $c;
			update_option( CABWA_CRITERIA_OPTION, $all, false );
			wp_safe_redirect( add_query_arg( 'done', 'added', $back ) );
			exit;
		}
		wp_safe_redirect( $back );
		exit;
	}
);

/** Saves the Standard questions form. Wording equal to the original, or empty, is not stored. */
function cabwa_save_standard_questions(): void {
	$in      = (array) wp_unslash( $_POST['std'] ?? array() ); // phpcs:ignore WordPress.Security -- nonce checked by the caller; each value is cleaned below
	$wording = array();
	foreach ( cabwa_standard_questions() as $key => $q ) {
		foreach ( array( 'label', 'ask' ) as $f ) {
			$v = sanitize_text_field( (string) ( $in[ $key ][ $f ] ?? '' ) );
			if ( '' !== $v && $v !== $q[ $f ] ) {
				$wording[ $key ][ $f ] = $v;
			}
		}
	}
	$starts = cabwa_clean_age_starts( sanitize_text_field( wp_unslash( $_POST['age_starts'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
	if ( ! $starts ) {
		wp_die( 'Age groups need at least one age between 1 and 110.', 400, array( 'back_link' => true ) );
	}
	$settings = array_filter(
		array(
			'wording'    => $wording,
			'age_starts' => CABWA_AGE_STARTS === $starts ? array() : $starts,
		)
	);
	if ( $settings ) {
		update_option( CABWA_STANDARD_OPTION, $settings, false );
	} else {
		delete_option( CABWA_STANDARD_OPTION );
	}
	wp_safe_redirect( add_query_arg( 'done', 'saved', admin_url( 'admin.php?page=cabwa-criteria' ) ) );
	exit;
}
