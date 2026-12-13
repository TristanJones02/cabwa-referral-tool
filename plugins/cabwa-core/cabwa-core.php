<?php
/**
 * Plugin Name:       CABWA Core
 * Description:       Data model and dynamic blocks for the CABWA Information and Referral Tool: organisations, information links, the public finder, the staff workspace, partner status links and workspace sign-in.
 * Version:           0.1.0
 * Requires at least: 6.6
 * Requires PHP:      8.1
 * Text Domain:       cabwa
 *
 * Content lives in this plugin, presentation lives in the theme. Switching
 * the theme never loses a service, field or taxonomy.
 */

defined( 'ABSPATH' ) || exit;

define( 'CABWA_CORE_VERSION', '0.1.0' );
define( 'CABWA_CORE_DIR', plugin_dir_path( __FILE__ ) );
define( 'CABWA_CORE_URL', plugin_dir_url( __FILE__ ) );

require_once CABWA_CORE_DIR . 'inc/vocab.php';
require_once CABWA_CORE_DIR . 'inc/criteria.php';
require_once CABWA_CORE_DIR . 'inc/phrases.php';
require_once CABWA_CORE_DIR . 'inc/content-model.php';
require_once CABWA_CORE_DIR . 'inc/fields.php';
require_once CABWA_CORE_DIR . 'inc/helpers.php';
require_once CABWA_CORE_DIR . 'inc/render.php';
require_once CABWA_CORE_DIR . 'inc/settings.php';
require_once CABWA_CORE_DIR . 'inc/accounts.php';
require_once CABWA_CORE_DIR . 'inc/status.php';
require_once CABWA_CORE_DIR . 'inc/email.php';
require_once CABWA_CORE_DIR . 'inc/offices.php';
require_once CABWA_CORE_DIR . 'inc/returns.php';
require_once CABWA_CORE_DIR . 'inc/analytics.php';
require_once CABWA_CORE_DIR . 'inc/reports.php';
require_once CABWA_CORE_DIR . 'inc/blocks.php';
require_once CABWA_CORE_DIR . 'inc/chart.php';
require_once CABWA_CORE_DIR . 'inc/admin.php';
require_once CABWA_CORE_DIR . 'inc/history.php';
require_once CABWA_CORE_DIR . 'inc/dashboard.php';
require_once CABWA_CORE_DIR . 'inc/admin-preview.php';
require_once CABWA_CORE_DIR . 'inc/site-pages.php';

register_activation_hook(
	__FILE__,
	static function () {
		cabwa_register_content_model();
		cabwa_register_roles();
		cabwa_ensure_area_terms();
		flush_rewrite_rules();
	}
);
