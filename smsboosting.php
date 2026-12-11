<?php
/**
 * Plugin Name:       SMSBoosting
 * Plugin URI:        https://smsboosting.com
 * Description:       Send transactional SMS and WooCommerce order notices through the SMSBoosting REST API. Point it at your gateway endpoint and key in Settings → SMSBoosting.
 * Version:           0.3.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            SMSBoosting
 * Author URI:        https://profiles.wordpress.org/echo1251/
 * License:           MIT
 * License URI:       https://opensource.org/license/mit
 * Text Domain:       smsboosting
 * Domain Path:       /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SMSBOOSTING_VERSION', '0.3.0' );
define( 'SMSBOOSTING_PLUGIN_FILE', __FILE__ );
define( 'SMSBOOSTING_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'SMSBOOSTING_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

require_once SMSBOOSTING_PLUGIN_DIR . 'includes/class-smsboosting-api.php';
require_once SMSBOOSTING_PLUGIN_DIR . 'includes/class-smsboosting-admin.php';

/** True when WooCommerce is active (handles cases where REST/CLI loads us first). */
function smsboosting_woocommerce_active() {
	if ( class_exists( 'WooCommerce' ) ) {
		return true;
	}
	$active = get_option( 'active_plugins', array() );
	if ( ! is_array( $active ) ) {
		$active = array();
	}
	foreach ( $active as $plugin ) {
		if ( is_string( $plugin ) && 0 === stripos( $plugin, 'woocommerce/woocommerce.php' ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Shared gateway client instance.
 */
function smsboosting_api() {
	static $api = null;
	if ( null === $api ) {
		$api = new SMSBoosting_API(
			get_option( 'smsboosting_base_url', '' ),
			get_option( 'smsboosting_api_key', '' ),
			get_option( 'smsboosting_timeout', 10 )
		);
	}
	return $api;
}

/**
 * Bootstrap admin and WooCommerce modules.
 */
function smsboosting_init() {
	if ( is_admin() ) {
		SMSBoosting_Admin::instance();
	}
	if ( smsboosting_woocommerce_active() ) {
		require_once SMSBOOSTING_PLUGIN_DIR . 'includes/class-smsboosting-woocommerce.php';
		SMSBoosting_WooCommerce::instance();
	}
}
add_action( 'plugins_loaded', 'smsboosting_init' );

/**
 * Activation: seed defaults only, never overwrite.
 */
function smsboosting_activate() {
	if ( false === get_option( 'smsboosting_base_url', false ) ) {
		add_option( 'smsboosting_base_url', '' );
	}
	if ( false === get_option( 'smsboosting_api_key', false ) ) {
		add_option( 'smsboosting_api_key', '' );
	}
	if ( false === get_option( 'smsboosting_timeout', false ) ) {
		add_option( 'smsboosting_timeout', 10 );
	}
}
register_activation_hook( __FILE__, 'smsboosting_activate' );
