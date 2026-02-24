<?php
/**
 * Core plugin orchestration.
 *
 * @package PlanSet
 */

namespace PlanSet;

defined( 'ABSPATH' ) || exit;

/**
 * Main plugin class (singleton).
 */
class Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var Plugin|null
	 */
	private static $instance = null;

	/**
	 * Get the singleton instance.
	 *
	 * @return Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		$this->init_hooks();
	}

	/**
	 * Register hooks.
	 */
	private function init_hooks() {
		if ( is_admin() ) {
			new Admin\Admin_Page();
		}

		// Register CLI commands when WP-CLI is available.
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			\WP_CLI::add_command( 'planset', CLI\CLI_Commands::class );
		}

		// Blueprint integration.
		add_action( 'init', array( $this, 'maybe_init_blueprint' ) );
	}

	/**
	 * Initialize Blueprint integration if available.
	 */
	public function maybe_init_blueprint() {
		if ( class_exists( '\Automattic\WooCommerce\Blueprint\ExportSchema' ) ) {
			new Blueprint\Blueprint_Bridge();
		}
	}
}
