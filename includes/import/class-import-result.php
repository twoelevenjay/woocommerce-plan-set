<?php
/**
 * Import result container.
 *
 * @package PlanSet\Import
 */

namespace PlanSet\Import;

defined( 'ABSPATH' ) || exit;

/**
 * Collects created/updated/skipped/error counts and messages per step.
 */
class Import_Result {

	/**
	 * Per-step counts.
	 *
	 * @var array<string, array{ created: int, updated: int, skipped: int, errors: int }>
	 */
	private $steps = array();

	/**
	 * Messages.
	 *
	 * @var array<array{ text: string, level: string }>
	 */
	private $messages = array();

	/**
	 * Record a created item.
	 *
	 * @param string $step Step name.
	 */
	public function created( $step ) {
		$this->ensure_step( $step );
		++$this->steps[ $step ]['created'];
	}

	/**
	 * Record an updated item.
	 *
	 * @param string $step Step name.
	 */
	public function updated( $step ) {
		$this->ensure_step( $step );
		++$this->steps[ $step ]['updated'];
	}

	/**
	 * Record a skipped item.
	 *
	 * @param string $step Step name.
	 */
	public function skipped( $step ) {
		$this->ensure_step( $step );
		++$this->steps[ $step ]['skipped'];
	}

	/**
	 * Record an error.
	 *
	 * @param string $step    Step name.
	 * @param string $message Error message.
	 */
	public function error( $step, $message ) {
		$this->ensure_step( $step );
		++$this->steps[ $step ]['errors'];
		$this->messages[] = array(
			'text'  => sprintf( '[%s] %s', $step, $message ),
			'level' => 'error',
		);
	}

	/**
	 * Add an informational message.
	 *
	 * @param string $text  Message.
	 * @param string $level info|warning|error.
	 */
	public function message( $text, $level = 'info' ) {
		$this->messages[] = array(
			'text'  => $text,
			'level' => $level,
		);
	}

	/**
	 * Get the total number of items created across all steps.
	 *
	 * @return int
	 */
	public function total_created() {
		return array_sum( array_column( $this->steps, 'created' ) );
	}

	/**
	 * Get the total number of errors across all steps.
	 *
	 * @return int
	 */
	public function total_errors() {
		return array_sum( array_column( $this->steps, 'errors' ) );
	}

	/**
	 * Convert to array for JSON response.
	 *
	 * @return array
	 */
	public function to_array() {
		return array(
			'steps'    => $this->steps,
			'messages' => $this->messages,
		);
	}

	/**
	 * Ensure a step exists in the results.
	 *
	 * @param string $step Step name.
	 */
	private function ensure_step( $step ) {
		if ( ! isset( $this->steps[ $step ] ) ) {
			$this->steps[ $step ] = array(
				'created' => 0,
				'updated' => 0,
				'skipped' => 0,
				'errors'  => 0,
			);
		}
	}
}
