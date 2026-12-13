<?php
/**
 * Dynamic blocks the theme's templates place:
 *   cabwa/finder      the public step-by-step finder
 *   cabwa/workspace   the signed-in staff workspace
 *   cabwa/org-detail  an organisation's own page
 *   cabwa/partner     the partner update pages
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'init',
	static function () {
		$dir = CABWA_CORE_URL . 'assets/';
		$ver = static fn( string $f ) => (string) filemtime( CABWA_CORE_DIR . 'assets/' . $f );

		wp_register_style( 'cabwa-app', $dir . 'app.css', array(), $ver( 'app.css' ) );
		wp_register_style( 'cabwa-print', $dir . 'print.css', array(), $ver( 'print.css' ), 'print' );

		// Modules import each other by id ("cabwa-match"), not "./match.js", so
		// WordPress's import map adds each file's version and an edit is never
		// served from a stale browser cache.
		$modules = array(
			'match'     => array(),
			'events'    => array(),
			'render'    => array(),
			'combo'     => array( 'cabwa-render' ),
			'finder'    => array( 'cabwa-match', 'cabwa-render', 'cabwa-events' ),
			'understand' => array(),
			'modal'      => array( 'cabwa-render' ),
			'pdf'        => array(),
			'store'      => array(),
			'find'       => array(),
			'workspace' => array( 'cabwa-match', 'cabwa-render', 'cabwa-combo', 'cabwa-understand', 'cabwa-modal', 'cabwa-pdf', 'cabwa-events', 'cabwa-store', 'cabwa-find' ),
		);
		foreach ( $modules as $m => $deps ) {
			wp_register_script_module( 'cabwa-' . $m, $dir . $m . '.js', $deps, $ver( $m . '.js' ) );
		}

		register_block_type( 'cabwa/finder', array( 'render_callback' => 'cabwa_render_finder_block' ) );
		register_block_type( 'cabwa/workspace', array( 'render_callback' => 'cabwa_render_workspace_block' ) );
		register_block_type( 'cabwa/org-detail', array( 'render_callback' => 'cabwa_render_org_detail_block' ) );
		register_block_type( 'cabwa/partner', array( 'render_callback' => 'cabwa_render_partner_block' ) );
	}
);

/** Data both the finder and the workspace start from. */
function cabwa_front_data( bool $staff ): array {
	$questions = array();
	foreach ( cabwa_questions() as $key => $q ) {
		$questions[ $key ] = array( 'label' => $q['label'], 'short' => $q['short'] ?? '', 'ask' => $q['ask'] ?? '', 'options' => $q['options'] );
	}
	$s = cabwa_settings();
	return array(
		'areas'         => cabwa_area_tree(),
		'orgs'          => cabwa_all_orgs( $staff ),
		'resources'     => cabwa_all_resources(),
		'questions'     => $questions,
		'criteria'      => cabwa_custom_rules(), // CABWA's own yes/no rules, for match.js
		'ageBands'      => cabwa_age_bands(), // for match.js
		'regions'       => cabwa_regions(),
		'postcodes'     => cabwa_postcodes(), // suburb or postcode -> region
		'sa2'           => cabwa_sa2(), // suburb or postcode -> ABS SA2, for nearest first
		'cabwa'         => array(
			'phone' => $s['phone'],
			'tel'   => preg_replace( '/[^\d+]/', '', $s['phone'] ),
			'hours' => $s['phone_hours'],
		),
		'emailEndpoint' => rest_url( 'cabwa/v1/email' ),
		// The workspace sends its nonce so the event is tied to a signed-in staff member's organisation.
		'events'        => array( 'url' => rest_url( 'cabwa/v1/event' ), 'nonce' => $staff ? wp_create_nonce( 'wp_rest' ) : '' ),
		'logo'          => get_theme_file_uri( 'assets/images/cabwa-logo.svg' ),
	);
}

/** ABS SA2 code per suburb and postcode, from data/areas.json. Null when it is not there. */
function cabwa_sa2(): ?array {
	$file = CABWA_CORE_DIR . 'data/areas.json';
	$map  = is_readable( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null;
	return is_array( $map ) && $map ? $map : null;
}

function cabwa_json_script( string $id, array $data ): string {
	return '<script type="application/json" id="' . esc_attr( $id ) . '">' . wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES ) . '</script>';
}

function cabwa_render_finder_block(): string {
	wp_enqueue_style( 'cabwa-app' );
	wp_enqueue_style( 'cabwa-print' );
	wp_enqueue_script_module( 'cabwa-finder' );
	$data = cabwa_front_data( false );

	ob_start();
	?>
	<div class="cab-finder" data-cab-finder>
		<?php echo cabwa_json_script( 'cab-finder-data', $data ); // phpcs:ignore ?>
		<div class="cab-print-head" aria-hidden="true">
			<img src="<?php echo esc_url( get_theme_file_uri( 'assets/images/cabwa-logo.svg' ) ); ?>" alt="" width="72" height="72">
			<div><strong>Citizens Advice Bureau of WA</strong><span>Printed <?php echo esc_html( wp_date( 'd/m/Y' ) ); ?>. Check details with the service before you go.</span></div>
		</div>
		<nav class="cab-finder__progress" aria-label="Steps" data-cab-progress></nav>
		<div class="cab-finder__body" data-cab-body aria-live="polite">
			<noscript>
				<h2>Legal help in Western Australia</h2>
				<p>Turn on JavaScript to use the step-by-step finder, or choose from every service below.</p>
				<?php echo cabwa_render_org_az( $data['orgs'] ); // phpcs:ignore ?>
			</noscript>
		</div>
		<?php echo cabwa_render_org_templates( $data['orgs'] ); // phpcs:ignore ?>
	</div>
	<?php
	return (string) ob_get_clean();
}

function cabwa_render_org_detail_block(): string {
	$id = (int) get_the_ID();
	if ( 'cabwa_org' !== get_post_type( $id ) ) {
		return '';
	}
	wp_enqueue_style( 'cabwa-app' );
	$org = cabwa_org_data( $id, cabwa_is_staff() );
	return '<div class="cab-org-page">'
		. '<p class="cab-back"><a href="' . esc_url( home_url( '/' ) ) . '">' . cabwa_icon( 'back' ) . 'Find legal help</a></p>'
		. str_replace( 'class="cab-org"', 'class="cab-org cab-org--page"', cabwa_render_org( $org, array( 'heading' => 'h1', 'link' => false ) ) )
		. '</div>';
}

function cabwa_render_workspace_block(): string {
	wp_enqueue_style( 'cabwa-app' );
	wp_enqueue_style( 'cabwa-print' );
	if ( ! cabwa_is_staff() ) {
		return cabwa_render_sign_in();
	}
	wp_enqueue_script_module( 'cabwa-workspace' );
	$data          = cabwa_front_data( true );
	$user          = wp_get_current_user();
	$since         = cabwa_session_started();
	$data['user']  = array(
		'name' => $user->display_name,
		'org'   => cabwa_user_org_name( $user->ID ),
		'email' => $user->user_email,
		'since' => $since ? wp_date( 'g:ia', $since ) . ( wp_date( 'Ymd', $since ) === wp_date( 'Ymd' ) ? '' : ' on ' . wp_date( 'd/m/Y', $since ) ) : '', // site time (Perth)
	);
	$data['logout']   = cabwa_logout_url();
	$data['password'] = cabwa_password_link_url();
	// phpcs:ignore WordPress.Security.NonceVerification
	$data['notice']   = array( 'sent' => 'We have emailed you a link to set a new password.', 'failed' => 'We could not send the password email. Please try again, or ask CABWA.' )[ sanitize_key( $_GET['password'] ?? '' ) ] ?? '';
	$data['chart']  = home_url( '/chart/' );
	$data['chartVersion'] = cabwa_chart_version( cabwa_chart_rows( cabwa_all_orgs() ) ); // matches the copy kept on the device, or not
	wp_enqueue_style( 'cabwa-chart', CABWA_CORE_URL . 'assets/chart.css', array(), (string) filemtime( CABWA_CORE_DIR . 'assets/chart.css' ) );
	$data['understand'] = cabwa_understand_data();
	$data['pdf'] = cabwa_pdf_config();
	$data['askChannel'] = cabwa_track_channel();
	// The offices this person can say they are at: their organisation's, or CABWA's branches.
	$data['officeOrg'] = cabwa_user_office_org( $user->ID );
	$data['offices']   = cabwa_offices( $data['officeOrg'] );
	$data['admin']  = current_user_can( 'edit_posts' ) ? admin_url( 'edit.php?post_type=cabwa_org' ) : '';

	ob_start();
	?>
	<div class="cab-ws" data-cab-workspace>
		<?php echo cabwa_json_script( 'cab-ws-data', $data ); // phpcs:ignore ?>
		<?php echo cabwa_render_org_templates( $data['orgs'] ); // phpcs:ignore ?>
		<div class="cab-ws__app" data-cab-app>
			<p class="cab-ws__loading">Loading the workspace...</p>
		</div>
	</div>
	<?php
	return (string) ob_get_clean();
}

/**
 * Postcode and suburb to region, from data/postcodes.json when it is there
 * ({"6000": "perth-metro", "midland": "perth-metro", ...}). Null hides the box.
 */
function cabwa_postcodes(): ?array {
	$file = CABWA_CORE_DIR . 'data/postcodes.json';
	if ( ! is_readable( $file ) ) {
		return null;
	}
	$map = json_decode( (string) file_get_contents( $file ), true );
	return is_array( $map ) && $map ? $map : null;
}

/**
 * What assets/pdf.js needs to make a PDF: pdfmake (loaded only when a PDF is
 * made), the theme's fonts and the logo. Used by the workspace and Reports.
 */
function cabwa_pdf_config(): array {
	// The theme's fonts as TTF: pdfmake drops text set in WOFF2. Same files, unpacked.
	$fonts = CABWA_CORE_URL . 'assets/vendor/pdfmake/fonts/';
	return array(
		'lib'    => CABWA_CORE_URL . 'assets/vendor/pdfmake/pdfmake.min.js?ver=0.3.16',
		'module' => CABWA_CORE_URL . 'assets/pdf.js?ver=' . filemtime( CABWA_CORE_DIR . 'assets/pdf.js' ),
		'fonts'  => array(
			'regular' => $fonts . 'AtkinsonHyperlegible-400.ttf',
			'bold'    => $fonts . 'AtkinsonHyperlegible-700.ttf',
			'heading' => $fonts . 'Poppins-600.ttf',
		),
		'logo'   => get_theme_file_uri( 'assets/images/cab-logo.png' ),
	);
}
