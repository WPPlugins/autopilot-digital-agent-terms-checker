<?php
/**
 * Plugin Name:       Autopilot Digital Agent Terms Checker for WooCommerce
 * Plugin URI:        https://checker.getautopilotdigital.com/
 * Description:       Helps make the terms pages that WooCommerce links ready for AI shopping agents: checks five points about agent purchases on your own store pages. Runs on your site. Contacts no outside server.
 * Version:           0.1.1
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * Author:            Autopilot Digital LLC
 * Author URI:        https://getautopilotdigital.com/
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       autopilot-digital-agent-terms-checker
 * WC requires at least: 8.0
 * WC tested up to:   11.3
 *
 * @package AgentTermsCheckerForWooCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'ATCW_VERSION', '0.1.1' );
define( 'ATCW_FILE', __FILE__ );
define( 'ATCW_DIR', plugin_dir_path( __FILE__ ) );
define( 'ATCW_URL', plugin_dir_url( __FILE__ ) );

require_once ATCW_DIR . 'includes/class-atcw-rules.php';
require_once ATCW_DIR . 'includes/class-atcw-text.php';
require_once ATCW_DIR . 'includes/class-atcw-analyzer.php';
require_once ATCW_DIR . 'includes/class-atcw-collector.php';
require_once ATCW_DIR . 'includes/class-atcw-admin.php';

// This plugin does not read or write orders, so it is compatible with the order-table and block-checkout features.
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( '\\Automattic\\WooCommerce\\Utilities\\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', ATCW_FILE, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', ATCW_FILE, true );
		}
	}
);

ATCW_Admin::init();
