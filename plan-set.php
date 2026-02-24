<?php
/**
 * Plugin Name: Plan Set for WooCommerce
 * Plugin URI:  https://github.com/twoelevenjay/woocommerce-plan-set
 * Description: Import and export WooCommerce store content (products, categories, attributes, coupons) using a portable JSON format. Integrates with WooCommerce Blueprint for complete store provisioning.
 * Version:     1.0.0
 * Author:      flavflavor
 * Author URI:  https://flavflavor.com
 * License:     GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: plan-set
 * Domain Path: /languages
 * Requires at least: 6.4
 * Tested up to: 6.9
 * Requires PHP: 8.0
 * WC requires at least: 9.0
 * WC tested up to: 10.5
 *
 * @package PlanSet
 */

defined( 'ABSPATH' ) || exit;

// Plugin constants.
define( 'PS_VERSION', '1.0.0' );
define( 'PS_PLUGIN_FILE', __FILE__ );
define( 'PS_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'PS_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'PS_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

/**
 * PSR-4 autoloader for PlanSet classes.
 *
 * Maps PlanSet\Sub\ClassName to includes/sub/class-classname.php
 */
spl_autoload_register(
	function ( $class ) {
		$prefix = 'PlanSet\\';
		if ( 0 !== strpos( $class, $prefix ) ) {
			return;
		}

		$relative = substr( $class, strlen( $prefix ) );
		$parts    = explode( '\\', $relative );
		$filename = 'class-' . strtolower( str_replace( '_', '-', array_pop( $parts ) ) ) . '.php';
		$path     = PS_PLUGIN_DIR . 'includes/';

		if ( ! empty( $parts ) ) {
			$path .= strtolower( implode( '/', $parts ) ) . '/';
		}

		$file = $path . $filename;
		if ( file_exists( $file ) ) {
			require_once $file;
		}
	}
);

/**
 * Check requirements and boot the plugin.
 */
function ps_init() {
	if ( ! class_exists( 'WooCommerce' ) ) {
		add_action( 'admin_notices', 'ps_woocommerce_missing_notice' );
		return;
	}

	// Declare HPOS compatibility.
	add_action(
		'before_woocommerce_init',
		function () {
			if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
				\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
			}
		}
	);

	\PlanSet\Plugin::instance();
}
add_action( 'plugins_loaded', 'ps_init', 10 );

/**
 * Admin notice when WooCommerce is not active.
 */
function ps_woocommerce_missing_notice() {
	printf(
		'<div class="notice notice-error"><p>%s</p></div>',
		esc_html__( 'Plan Set for WooCommerce requires WooCommerce to be installed and active.', 'plan-set' )
	);
}

/**
 * Activation hook.
 */
function ps_activate() {
	update_option( 'ps_version', PS_VERSION );

	$defaults = array(
		'ps_import_mode'    => 'merge',
		'ps_batch_size'     => 50,
		'ps_enable_logging' => 'no',
	);

	foreach ( $defaults as $key => $value ) {
		if ( false === get_option( $key ) ) {
			update_option( $key, $value );
		}
	}
}
register_activation_hook( __FILE__, 'ps_activate' );

/**
 * Deactivation hook.
 */
function ps_deactivate() {
	wp_clear_scheduled_hook( 'ps_batch_import' );
}
register_deactivation_hook( __FILE__, 'ps_deactivate' );
