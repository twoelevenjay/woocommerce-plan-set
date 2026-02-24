<?php
/**
 * Abstract base for all export steps.
 *
 * @package PlanSet\Export
 */

namespace PlanSet\Export;

defined( 'ABSPATH' ) || exit;

use PlanSet\Settings;

/**
 * Base class for export steps.
 */
abstract class Export_Step {

	/**
	 * Get the step name for the JSON output.
	 *
	 * @return string
	 */
	abstract public function get_step_name();

	/**
	 * Get the data key for the step.
	 *
	 * @return string
	 */
	abstract public function get_data_key();

	/**
	 * Export the data.
	 *
	 * @return array Exported items.
	 */
	abstract public function export();

	/**
	 * Build the full step array for JSON output.
	 *
	 * @return array
	 */
	public function to_step() {
		$data = $this->export();
		if ( empty( $data ) ) {
			return null;
		}

		return array(
			'step'              => $this->get_step_name(),
			$this->get_data_key() => $data,
		);
	}

	/**
	 * Log a message.
	 *
	 * @param string $message Message.
	 * @param string $level   Level.
	 */
	protected function log( $message, $level = 'info' ) {
		Settings::log( sprintf( '[Export:%s] %s', $this->get_step_name(), $message ), $level );
	}
}
