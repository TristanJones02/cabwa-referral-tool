<?php
/**
 * Settings > Referral tool. CABWA's own contact line, who hears about partner
 * changes, and how often partners are asked to check their listing.
 */

defined( 'ABSPATH' ) || exit;

function cabwa_settings(): array {
	return wp_parse_args(
		(array) get_option( 'cabwa_settings', array() ),
		array(
			'phone'         => '(08) 9221 5711',
			'phone_hours'   => 'Monday to Friday, 9.30am to 4pm',
			'notify_email'  => get_option( 'admin_email' ),
			'checkin_days'  => 90,
			'ask_channel'   => false,
			'cabwa_org'     => 0,
		)
	);
}

add_action(
	'admin_menu',
	static function () {
		add_options_page( 'Referral tool', 'Referral tool', 'manage_options', 'cabwa-settings', 'cabwa_render_settings_page' );
	}
);

add_action(
	'admin_init',
	static function () {
		register_setting(
			'cabwa_settings',
			'cabwa_settings',
			array(
				'type'              => 'array',
				'sanitize_callback' => static function ( $in ) {
					$in = (array) $in;
					return array(
						'phone'        => sanitize_text_field( $in['phone'] ?? '' ),
						'phone_hours'  => sanitize_text_field( $in['phone_hours'] ?? '' ),
						'notify_email' => sanitize_email( $in['notify_email'] ?? '' ),
						'checkin_days' => max( 30, (int) ( $in['checkin_days'] ?? 90 ) ),
						'ask_channel'  => ! empty( $in['ask_channel'] ),
						'cabwa_org'    => absint( $in['cabwa_org'] ?? 0 ),
					);
				},
			)
		);
	}
);

function cabwa_render_settings_page(): void {
	$s = cabwa_settings();
	$f = static function ( string $key, string $label, string $help = '', string $type = 'text' ) use ( $s ) {
		printf( '<tr><th scope="row"><label for="cabwa-%1$s">%2$s</label></th><td>', esc_attr( $key ), esc_html( $label ) );
		if ( 'textarea' === $type ) {
			printf( '<textarea id="cabwa-%1$s" name="cabwa_settings[%1$s]" rows="6" class="large-text code">%2$s</textarea>', esc_attr( $key ), esc_textarea( (string) $s[ $key ] ) );
		} else {
			printf( '<input id="cabwa-%1$s" name="cabwa_settings[%1$s]" type="%3$s" value="%2$s" class="regular-text">', esc_attr( $key ), esc_attr( (string) $s[ $key ] ), esc_attr( $type ) );
		}
		if ( $help ) {
			printf( '<p class="description">%s</p>', esc_html( $help ) );
		}
		echo '</td></tr>';
	};
	?>
	<div class="wrap">
		<h1>Referral tool</h1>
		<form method="post" action="options.php">
			<?php settings_fields( 'cabwa_settings' ); ?>
			<h2>CABWA contact</h2>
			<p>Shown when the finder has no match.</p>
			<table class="form-table" role="presentation">
				<?php
				$f( 'phone', 'Phone' );
				$f( 'phone_hours', 'Phone hours' );
				$f( 'notify_email', 'Send partner updates to', 'Every status change and "please update" request is emailed here.', 'email' );
				$f( 'checkin_days', 'Check-in every (days)', 'How often each organisation is asked to confirm its listing.', 'number' );
				?>
			</table>
			<h2>Reports</h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="cabwa-cabwa_org">CABWA's listing</label></th>
					<td>
						<select id="cabwa-cabwa_org" name="cabwa_settings[cabwa_org]">
							<option value="0">Find it by name (Citizens Advice Bureau)</option>
							<?php foreach ( get_posts( array( 'post_type' => 'cabwa_org', 'post_status' => 'publish', 'numberposts' => 500, 'orderby' => 'title', 'order' => 'ASC', 'fields' => 'ids', 'cabwa_all' => true ) ) as $id ) : ?>
								<option value="<?php echo (int) $id; ?>"<?php selected( (int) $s['cabwa_org'], $id ); ?>><?php echo esc_html( html_entity_decode( get_the_title( $id ), ENT_QUOTES ) ); ?></option>
							<?php endforeach; ?>
						</select>
						<p class="description">Its offices are the branches CABWA staff choose from in the workspace.</p>
					</td>
				</tr>
				<tr>
					<th scope="row">In person or phone</th>
					<td>
						<label><input type="checkbox" name="cabwa_settings[ask_channel]" value="1"<?php checked( $s['ask_channel'] ); ?>> Ask staff in the workspace whether they are helping the client in person or on the phone</label>
						<p class="description">Adds Interview and Telephone to Reports and the Statistical returns table.</p>
					</td>
				</tr>
			</table>
			<h2>Workspace sign-in</h2>
			<p>People sign in with a WordPress account. Add them under <a href="<?php echo esc_url( admin_url( 'users.php' ) ); ?>">Users</a>: choose <strong>Editor</strong> for CABWA staff who edit listings, or <strong>Partner staff</strong> for the workspace only, and set their organisation.</p>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}
