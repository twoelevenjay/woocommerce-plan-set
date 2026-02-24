<?php
/**
 * Settings API registration and static getters.
 *
 * @package PlanSet
 */

namespace PlanSet;

defined( 'ABSPATH' ) || exit;

/**
 * Plugin settings.
 */
class Settings {

	/**
	 * Register settings with WordPress.
	 */
	public static function register() {
		register_setting( 'ps_settings', 'ps_import_mode' );
		register_setting( 'ps_settings', 'ps_batch_size', array( 'type' => 'integer', 'default' => 50 ) );
		register_setting( 'ps_settings', 'ps_enable_logging' );
	}

	/**
	 * Get the import mode.
	 *
	 * @return string merge|replace|create_only
	 */
	public static function get_import_mode() {
		return get_option( 'ps_import_mode', 'merge' );
	}

	/**
	 * Get the batch size for large imports.
	 *
	 * @return int
	 */
	public static function get_batch_size() {
		return (int) get_option( 'ps_batch_size', 50 );
	}

	/**
	 * Check if logging is enabled.
	 *
	 * @return bool
	 */
	public static function is_logging_enabled() {
		return 'yes' === get_option( 'ps_enable_logging', 'no' );
	}

	/**
	 * Log a message if logging is enabled.
	 *
	 * @param string $message Log message.
	 * @param string $level   Log level (info, warning, error).
	 */
	public static function log( $message, $level = 'info' ) {
		if ( ! self::is_logging_enabled() ) {
			return;
		}

		if ( function_exists( 'wc_get_logger' ) ) {
			wc_get_logger()->log( $level, $message, array( 'source' => 'plan-set' ) );
		}
	}
}
