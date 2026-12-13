<?php
/**
 * Workspace sign-in with ordinary WordPress accounts, and who may use the
 * workspace.
 *
 * CABWA adds people under Users in wp-admin and picks their role and
 * organisation. They sign in at /workspace/ with their email and password,
 * and can reset a forgotten password by email. Nothing outside WordPress is
 * involved, so there is no other account or key to look after.
 *
 * Roles:
 *   Editor        CABWA staff: the workspace, plus editing listings.
 *   Partner staff Workspace only, never wp-admin.
 *
 * Each person's organisation is stored as user meta (cabwa_user_org, the id
 * of an organisation listing; empty means CABWA), so use of the workspace
 * can be reported by organisation.
 */

defined( 'ABSPATH' ) || exit;

/** Roles: partner staff can only use the workspace. */
function cabwa_register_roles(): void {
	add_role( 'cabwa_partner', 'Partner staff', array( 'read' => true, 'cabwa_use_workspace' => true ) );
	foreach ( array( 'administrator', 'editor' ) as $role ) {
		$r = get_role( $role );
		if ( $r && ! $r->has_cap( 'cabwa_use_workspace' ) ) {
			$r->add_cap( 'cabwa_use_workspace' );
		}
	}
}
add_action( 'init', static fn() => get_role( 'cabwa_partner' ) || cabwa_register_roles() );

function cabwa_workspace_url( array $args = array() ): string {
	return add_query_arg( $args, home_url( '/workspace/' ) );
}

function cabwa_logout_url(): string {
	return home_url( '/workspace/sign-out/' );
}

add_action(
	'init',
	static function () {
		add_rewrite_rule( '^workspace/sign-in/?$', 'index.php?cabwa_auth=in', 'top' );
		add_rewrite_rule( '^workspace/sign-out/?$', 'index.php?cabwa_auth=out', 'top' );
		add_rewrite_rule( '^workspace/password/?$', 'index.php?cabwa_auth=password', 'top' );
	}
);
add_filter( 'query_vars', static fn( array $v ) => array_merge( $v, array( 'cabwa_auth' ) ) );

add_action(
	'template_redirect',
	static function () {
		$action = get_query_var( 'cabwa_auth' );
		if ( ! $action ) {
			return;
		}
		nocache_headers();
		match ( $action ) {
			'in'       => cabwa_sign_in(),
			'out'      => cabwa_sign_out(),
			'password' => cabwa_send_password_link(),
			default    => wp_safe_redirect( cabwa_workspace_url() ),
		};
		exit;
	}
);

/** The sign-in form posts here. */
function cabwa_sign_in(): void {
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || ! wp_verify_nonce( sanitize_key( $_POST['_cabwa_nonce'] ?? '' ), 'cabwa_sign_in' ) ) {
		wp_safe_redirect( cabwa_workspace_url( array( 'signin' => 'expired' ) ) );
		return;
	}
	$login = sanitize_text_field( wp_unslash( $_POST['log'] ?? '' ) );
	$user  = wp_signon(
		array(
			'user_login'    => $login,
			'user_password' => (string) wp_unslash( $_POST['pwd'] ?? '' ), // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- passwords are not sanitised
			'remember'      => false,
		),
		is_ssl()
	);
	if ( is_wp_error( $user ) ) {
		wp_safe_redirect( cabwa_workspace_url( array( 'signin' => 'wrong' ) ) );
		return;
	}
	if ( ! user_can( $user, 'cabwa_use_workspace' ) ) {
		wp_logout();
		wp_safe_redirect( cabwa_workspace_url( array( 'signin' => 'no-access' ) ) );
		return;
	}
	wp_safe_redirect( cabwa_workspace_url() );
}

function cabwa_sign_out(): void {
	wp_logout();
	wp_safe_redirect( cabwa_workspace_url( array( 'signin' => 'out' ) ) );
}

/** "Change password" in the account menu: emails the signed-in person a reset link. */
function cabwa_send_password_link(): void {
	$user = wp_get_current_user();
	if ( ! $user->exists() || ! wp_verify_nonce( sanitize_key( $_GET['_wpnonce'] ?? '' ), 'cabwa_password' ) ) {
		wp_safe_redirect( cabwa_workspace_url() );
		return;
	}
	$sent = retrieve_password( $user->user_login );
	wp_safe_redirect( cabwa_workspace_url( array( 'password' => true === $sent ? 'sent' : 'failed' ) ) );
}

function cabwa_password_link_url(): string {
	return wp_nonce_url( home_url( '/workspace/password/' ), 'cabwa_password' );
}

/** After a reset, send people back to the workspace sign-in, not wp-login.php. */
add_action(
	'after_password_reset',
	static function () {
		add_filter( 'login_url', static fn() => cabwa_workspace_url(), 20 );
	}
);

/** When this browser's session started, as a Unix time; 0 if unknown. */
function cabwa_session_started(): int {
	$token = wp_get_session_token();
	$s     = $token ? WP_Session_Tokens::get_instance( get_current_user_id() )->get( $token ) : null;
	return (int) ( $s['login'] ?? 0 );
}

/** The organisation listing a person belongs to; 0 means CABWA. */
function cabwa_user_org_id( int $user_id ): int {
	$id = (int) get_user_meta( $user_id, 'cabwa_user_org', true );
	return $id && 'cabwa_org' === get_post_type( $id ) ? $id : 0;
}

function cabwa_user_org_name( int $user_id ): string {
	$id = cabwa_user_org_id( $user_id );
	return $id ? html_entity_decode( get_the_title( $id ), ENT_QUOTES ) : 'CABWA';
}

/** Organisation picker on the user screens in wp-admin. */
function cabwa_render_user_org_field( $user ): void {
	if ( ! current_user_can( 'edit_users' ) ) {
		return;
	}
	$current = $user instanceof WP_User ? cabwa_user_org_id( $user->ID ) : 0;
	$orgs    = get_posts( array( 'post_type' => 'cabwa_org', 'post_status' => 'publish', 'numberposts' => 500, 'orderby' => 'title', 'order' => 'ASC', 'fields' => 'ids', 'cabwa_all' => true ) );
	wp_nonce_field( 'cabwa_user_org', '_cabwa_user_org_nonce' );
	?>
	<h2>Referral workspace</h2>
	<table class="form-table" role="presentation">
		<tr>
			<th scope="row"><label for="cabwa-user-org">Organisation</label></th>
			<td>
				<select id="cabwa-user-org" name="cabwa_user_org">
					<option value="0"<?php selected( $current, 0 ); ?>>CABWA</option>
					<?php foreach ( $orgs as $id ) : ?>
						<option value="<?php echo (int) $id; ?>"<?php selected( $current, $id ); ?>><?php echo esc_html( html_entity_decode( get_the_title( $id ), ENT_QUOTES ) ); ?></option>
					<?php endforeach; ?>
				</select>
				<p class="description">Who this person works for. They choose one of its offices in the workspace (CABWA staff choose a CABWA branch).</p>
			</td>
		</tr>
	</table>
	<?php
}
add_action( 'show_user_profile', 'cabwa_render_user_org_field' );
add_action( 'edit_user_profile', 'cabwa_render_user_org_field' );
add_action( 'user_new_form', 'cabwa_render_user_org_field' );

function cabwa_save_user_org( int $user_id ): void {
	if ( ! current_user_can( 'edit_users' ) || ! wp_verify_nonce( sanitize_key( $_POST['_cabwa_user_org_nonce'] ?? '' ), 'cabwa_user_org' ) ) {
		return;
	}
	$id = absint( $_POST['cabwa_user_org'] ?? 0 );
	if ( $id && 'cabwa_org' === get_post_type( $id ) ) {
		update_user_meta( $user_id, 'cabwa_user_org', $id );
	} else {
		delete_user_meta( $user_id, 'cabwa_user_org' );
	}
}
add_action( 'personal_options_update', 'cabwa_save_user_org' );
add_action( 'edit_user_profile_update', 'cabwa_save_user_org' );
add_action( 'user_register', 'cabwa_save_user_org' );

/** Organisation column on Users. */
add_filter( 'manage_users_columns', static fn( array $cols ) => array_slice( $cols, 0, 4, true ) + array( 'cabwa_org' => 'Organisation' ) + array_slice( $cols, 4, null, true ) );
add_filter(
	'manage_users_custom_column',
	static fn( string $out, string $col, int $user_id ) => 'cabwa_org' === $col ? esc_html( user_can( $user_id, 'cabwa_use_workspace' ) ? cabwa_user_org_name( $user_id ) : '' ) : $out,
	10,
	3
);

/** Partner staff never see wp-admin. */
add_action(
	'admin_init',
	static function () {
		if ( wp_doing_ajax() || current_user_can( 'edit_posts' ) || ! current_user_can( 'cabwa_use_workspace' ) ) {
			return;
		}
		wp_safe_redirect( cabwa_workspace_url() );
		exit;
	}
);
// The workspace and chart are full-screen tools: no admin bar there, and none for partner staff anywhere.
add_filter( 'show_admin_bar', static fn( bool $show ) => $show && current_user_can( 'edit_posts' ) && ! is_page( 'workspace' ) && ! get_query_var( 'cabwa_chart' ) );

function cabwa_render_sign_in(): string {
	// phpcs:disable WordPress.Security.NonceVerification
	$why = sanitize_key( $_GET['signin'] ?? '' );
	// phpcs:enable
	$messages = array(
		'out'       => array( 'ok', 'You are signed out.' ),
		'wrong'     => array( 'error', 'That email or password is not right. Check them and try again, or reset your password.' ),
		'expired'   => array( 'error', 'The page was open too long. Please sign in again.' ),
		'no-access' => array( 'error', 'Your account cannot use the workspace yet. Ask CABWA to give you access.' ),
		'reset'     => array( 'ok', 'If that email has an account, we have sent it a link to set a new password. It can take a few minutes, so check your junk folder too.' ),
	);
	ob_start();
	?>
	<div class="cab-signin">
		<?php echo cabwa_signin_brand( 'h1' ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside ?>
		<main class="cab-signin__panel">
			<div class="cab-signin__card">
				<h2>Sign in</h2>
				<p class="cab-signin__lead">For CABWA staff and volunteers, and the organisations we work with.</p>
				<?php if ( isset( $messages[ $why ] ) ) : ?>
					<p class="cab-notice" data-tone="<?php echo esc_attr( $messages[ $why ][0] ); ?>" role="<?php echo 'error' === $messages[ $why ][0] ? 'alert' : 'status'; ?>"><?php echo esc_html( $messages[ $why ][1] ); ?></p>
				<?php endif; ?>
				<form class="cab-signin__form" method="post" action="<?php echo esc_url( home_url( '/workspace/sign-in/' ) ); ?>">
					<?php wp_nonce_field( 'cabwa_sign_in', '_cabwa_nonce', false ); ?>
					<div class="cab-signin__field">
						<label for="cab-signin-log">Email</label>
						<input id="cab-signin-log" type="text" name="log" autocomplete="username" autocapitalize="off" spellcheck="false" required autofocus>
					</div>
					<div class="cab-signin__field">
						<div class="cab-signin__row">
							<label for="cab-signin-pwd">Password</label>
							<a href="<?php echo esc_url( wp_lostpassword_url( cabwa_workspace_url( array( 'signin' => 'reset' ) ) ) ); ?>">Forgot your password?</a>
						</div>
						<div class="cab-signin__pw">
							<input id="cab-signin-pwd" type="password" name="pwd" autocomplete="current-password" required>
							<button type="button" class="cab-signin__show" aria-controls="cab-signin-pwd" aria-pressed="false">Show</button>
						</div>
					</div>
					<button type="submit" class="cab-btn cab-btn--primary cab-btn--lg">Sign in</button>
				</form>
				<p class="cab-signin__help">No account yet? Ask CABWA to add you.</p>
			</div>
		</main>
	</div>
	<script>
		document.querySelector( '.cab-signin__show' )?.addEventListener( 'click', ( e ) => {
			const b = e.currentTarget, i = document.getElementById( b.getAttribute( 'aria-controls' ) ), show = i.type === 'password';
			i.type = show ? 'text' : 'password';
			b.textContent = show ? 'Hide' : 'Show';
			b.setAttribute( 'aria-pressed', String( show ) );
		} );
	</script>
	<?php
	return (string) ob_get_clean();
}

/**
 * The navy brand panel shared by the workspace sign-in and the wp-login.php
 * screens. $tag is h1 on the workspace page; wp-login.php has its own h1.
 */
function cabwa_signin_brand( string $tag = 'p' ): string {
	$tag = 'h1' === $tag ? 'h1' : 'p';
	ob_start();
	?>
	<section class="cab-signin__brand is-dark" aria-label="Citizens Advice Bureau of WA">
		<a class="cab-signin__mark" href="<?php echo esc_url( home_url( '/' ) ); ?>">
			<img src="<?php echo esc_url( get_theme_file_uri( 'assets/images/cabwa-logo.svg' ) ); ?>" alt="" width="56" height="56">
			<span>Citizens Advice Bureau of WA</span>
		</a>
		<div class="cab-signin__intro">
			<<?php echo $tag; // phpcs:ignore ?> class="cab-signin__name">Referral workspace</<?php echo $tag; // phpcs:ignore ?>>
			<p>Find the right service for each client, check who it helps, and print a list for them to take away.</p>
		</div>
		<a class="cab-signin__public" href="<?php echo esc_url( home_url( '/' ) ); ?>"><span class="cab-signin__public-tag">Are you a client?</span>Use our self-service experience instead</a>
	</section>
	<?php
	return (string) ob_get_clean();
}

/*
 * wp-login.php (forgotten password, setting a new one, administrator sign-in)
 * in the same split layout as the workspace sign-in. WordPress still draws
 * the forms, so core updates keep working; only the look and wording change.
 */
add_action(
	'login_enqueue_scripts',
	static function () {
		// The theme's colours and fonts (wp-login.php does not load them), then the shared styles.
		wp_register_style( 'cabwa-login-globals', false, array(), CABWA_CORE_VERSION );
		wp_add_inline_style( 'cabwa-login-globals', wp_get_global_stylesheet( array( 'variables', 'presets', 'styles' ) ) );
		wp_enqueue_style( 'cabwa-login-globals' );
		wp_enqueue_style( 'cabwa-app' );
	}
);
add_action( 'login_head', static fn() => function_exists( 'wp_print_font_faces' ) && wp_print_font_faces() );
add_filter( 'login_body_class', static fn( array $c ) => array_merge( $c, array( 'cab-login' ) ) );
add_filter( 'login_display_language_dropdown', '__return_false' );
add_action( 'login_header', static fn() => print( cabwa_signin_brand() ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside
add_filter( 'login_headerurl', static fn() => cabwa_workspace_url() );
add_filter( 'login_headertext', static fn() => 'Citizens Advice Bureau of WA' );
// "Log in" links on the reset screens go to the workspace sign-in.
add_filter( 'login_site_html_link', static fn() => '<a href="' . esc_url( cabwa_workspace_url() ) . '">Back to the workspace sign-in</a>' );

/** A visible heading for each wp-login.php screen (WordPress only gives a hidden one). */
add_filter(
	'login_message',
	static function ( $message ) {
		// phpcs:ignore WordPress.Security.NonceVerification
		$action = sanitize_key( $_REQUEST['action'] ?? 'login' );
		$titles = array(
			'lostpassword'  => array( 'Reset your password', '' ),
			'retrievepassword' => array( 'Reset your password', '' ),
			'rp'            => array( 'Set a new password', '' ),
			'resetpass'     => array( 'Set a new password', '' ),
			'login'         => array( 'Administrator sign-in', 'For people who look after the site. Everyone else signs in on the <a href="' . esc_url( cabwa_workspace_url() ) . '">referral workspace</a>.' ),
		);
		if ( isset( $_GET['checkemail'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$titles[ $action ] = array( 'Check your email', '' );
		}
		[ $title, $lead ] = $titles[ $action ] ?? array( '', '' );
		$head = $title ? '<h2 class="cab-login__title">' . esc_html( $title ) . '</h2>' . ( $lead ? '<p class="cab-login__lead">' . $lead . '</p>' : '' ) : '';
		return $head . $message;
	}
);

/** Plainer words on the wp-login.php screens only. */
add_action(
	'login_init',
	static function () {
		$words = array(
			'Username or Email Address' => 'Email',
			'Please enter your username or email address. You will receive an email message with instructions on how to reset your password.' => 'Enter the email address on your account and we will send you a link to set a new password.',
			'Get New Password'          => 'Email me a link',
			'Log In'                    => 'Sign in',
			'Lost your password?'       => 'Forgot your password?',
			'Remember Me'               => 'Keep me signed in',
			'Save Password'             => 'Save password',
			'Generate Password'         => 'Suggest a strong password',
			'Enter your new password below or generate one.' => 'Choose a new password for your account.',
			'Check your email for the confirmation link, then visit the <a href="%s">login page</a>.' => 'We have emailed you a link to set a new password. It can take a few minutes, so check your junk folder too.',
			'New password'              => 'New password',
			'Confirm new password'      => 'Type it again',
			'Your password has been reset.' => 'Your password has been changed. You can sign in with it now.',
		);
		add_filter( 'gettext', static fn( string $t, string $text, string $domain ) => 'default' === $domain && isset( $words[ $text ] ) ? $words[ $text ] : $t, 10, 3 );
	}
);
