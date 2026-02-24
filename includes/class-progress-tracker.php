<?php
/**
 * Transient-based progress tracking with AJAX polling.
 *
 * @package PlanSet
 */

namespace PlanSet;

defined( 'ABSPATH' ) || exit;

/**
 * Tracks import/export progress via transients.
 */
class Progress_Tracker {

	/**
	 * Transient key.
	 */
	const TRANSIENT_KEY = 'ps_import_progress';

	/**
	 * Transient TTL in seconds.
	 */
	const TTL = 600;

	/**
	 * Initialize progress tracking for a new operation.
	 *
	 * @param string[] $step_labels Ordered array of step labels.
	 */
	public function start( $step_labels ) {
		$steps = array();
		foreach ( $step_labels as $label ) {
			$steps[] = array(
				'label'  => $label,
				'status' => 'pending',
			);
		}

		$data = array(
			'percent'      => 0,
			'current_step' => '',
			'steps'        => $steps,
			'messages'     => array(),
			'started_at'   => time(),
		);

		set_transient( self::TRANSIENT_KEY, $data, self::TTL );
	}

	/**
	 * Mark a step as active.
	 *
	 * @param int    $step_index Step index.
	 * @param string $label      Optional label override.
	 */
	public function set_step_active( $step_index, $label = '' ) {
		$data = $this->get_progress();
		if ( ! $data ) {
			return;
		}

		// Mark previous steps as done.
		for ( $i = 0; $i < $step_index; $i++ ) {
			if ( isset( $data['steps'][ $i ] ) ) {
				$data['steps'][ $i ]['status'] = 'done';
			}
		}

		if ( isset( $data['steps'][ $step_index ] ) ) {
			$data['steps'][ $step_index ]['status'] = 'active';
			$data['current_step'] = $label ?: $data['steps'][ $step_index ]['label'];
		}

		set_transient( self::TRANSIENT_KEY, $data, self::TTL );
	}

	/**
	 * Mark a step as done.
	 *
	 * @param int $step_index Step index.
	 */
	public function set_step_done( $step_index ) {
		$data = $this->get_progress();
		if ( ! $data ) {
			return;
		}

		if ( isset( $data['steps'][ $step_index ] ) ) {
			$data['steps'][ $step_index ]['status'] = 'done';
		}

		// Calculate percent.
		$total = count( $data['steps'] );
		$done  = 0;
		foreach ( $data['steps'] as $step ) {
			if ( 'done' === $step['status'] ) {
				++$done;
			}
		}
		$data['percent'] = $total > 0 ? round( ( $done / $total ) * 100 ) : 0;

		set_transient( self::TRANSIENT_KEY, $data, self::TTL );
	}

	/**
	 * Update the percentage directly.
	 *
	 * @param int $percent 0-100.
	 */
	public function set_percent( $percent ) {
		$data = $this->get_progress();
		if ( ! $data ) {
			return;
		}

		$data['percent'] = max( 0, min( 100, $percent ) );
		set_transient( self::TRANSIENT_KEY, $data, self::TTL );
	}

	/**
	 * Add a message.
	 *
	 * @param string $text  Message text.
	 * @param string $level info|warning|error.
	 */
	public function add_message( $text, $level = 'info' ) {
		$data = $this->get_progress();
		if ( ! $data ) {
			return;
		}

		$data['messages'][] = array(
			'text'  => $text,
			'level' => $level,
			'time'  => time(),
		);

		set_transient( self::TRANSIENT_KEY, $data, self::TTL );
	}

	/**
	 * Get the current progress data.
	 *
	 * @return array|false
	 */
	public function get_progress() {
		return get_transient( self::TRANSIENT_KEY );
	}

	/**
	 * Clear progress data.
	 */
	public function clear() {
		delete_transient( self::TRANSIENT_KEY );
	}
}
