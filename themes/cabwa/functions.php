<?php
/**
 * CABWA Referral Tool theme. Presentation only: the data, the finder and the
 * workspace live in the CABWA Core plugin.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'after_setup_theme', static fn() => add_theme_support( 'editor-styles' ) );

add_action(
	'wp_enqueue_scripts',
	static fn() => wp_enqueue_style( 'cabwa-theme', get_theme_file_uri( 'assets/css/theme.css' ), array(), (string) filemtime( get_theme_file_path( 'assets/css/theme.css' ) ) )
);

// The favicon is the WordPress Site Icon (set by seed/setup.php); this tints the phone browser bar.
add_action( 'wp_head', static fn() => print( '<meta name="theme-color" content="#0b2a3f">' . "\n" ) );

/** Header and footer are blocks so the phone number comes from Settings, once. */
add_action(
	'init',
	static function () {
		register_block_type( 'cabwa/site-header', array( 'render_callback' => 'cabwa_theme_header' ) );
		register_block_type( 'cabwa/site-footer', array( 'render_callback' => 'cabwa_theme_footer' ) );
	}
);

function cabwa_theme_setting( string $key ): string {
	return function_exists( 'cabwa_settings' ) ? (string) cabwa_settings()[ $key ] : '';
}

function cabwa_theme_header(): string {
	$phone = cabwa_theme_setting( 'phone' );
	ob_start();
	?>
	<a class="cab-skip" href="#main">Skip to content</a>
	<header class="cab-header">
		<a class="cab-header__brand" href="<?php echo esc_url( home_url( '/' ) ); ?>">
			<img src="<?php echo esc_url( get_theme_file_uri( 'assets/images/cabwa-logo.svg' ) ); ?>" alt="" width="52" height="52">
			<span>Find legal help<small>Citizens Advice Bureau of WA</small></span>
		</a>
		<?php if ( $phone ) : ?>
			<a class="cab-header__call" href="tel:<?php echo esc_attr( cabwa_tel( $phone ) ); ?>"><span>Need to talk?</span> <?php echo esc_html( $phone ); ?></a>
		<?php endif; ?>
	</header>
	<?php
	return (string) ob_get_clean();
}

function cabwa_theme_footer(): string {
	$phone = cabwa_theme_setting( 'phone' );
	$hours = cabwa_theme_setting( 'phone_hours' );
	ob_start();
	?>
	<footer class="cab-footer is-dark">
		<div class="cab-footer__inner">
			<div>
				<p class="cab-footer__name">Citizens Advice Bureau of WA</p>
				<?php if ( $phone ) : ?><p><?php echo esc_html( $phone ); ?><?php echo $hours ? ', ' . esc_html( $hours ) : ''; ?></p><?php endif; ?>
				<p><a href="https://cabwa.com.au/">cabwa.com.au</a></p>
			</div>
			<div class="cab-footer__small">
				<p>This tool gives information and referrals, not legal advice. Details can change: please check with a service before you visit.</p>
				<p><a href="<?php echo esc_url( home_url( '/partners/' ) ); ?>">Referral partners: update your listing</a> <span aria-hidden="true">&middot;</span> <a href="<?php echo esc_url( home_url( '/workspace/' ) ); ?>">Staff and partner sign-in</a></p>
			</div>
		</div>
	</footer>
	<?php
	return (string) ob_get_clean();
}
