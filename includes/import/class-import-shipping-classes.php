<?php
/**
 * Import step: setShippingClasses.
 *
 * @package PlanSet\Import
 */

namespace PlanSet\Import;

defined( 'ABSPATH' ) || exit;

/**
 * Creates/updates shipping classes.
 */
class Import_Shipping_Classes extends Import_Step {

	/**
	 * Get the step name.
	 *
	 * @return string
	 */
	public function get_step_name() {
		return 'shipping_classes';
	}

	/**
	 * Process shipping classes data.
	 *
	 * @param array $classes Array of shipping class data.
	 */
	public function process( $classes ) {
		if ( 'replace' === $this->mode ) {
			$this->delete_all_shipping_classes();
		}

		foreach ( $classes as $class_data ) {
			$this->import_shipping_class( $class_data );
		}
	}

	/**
	 * Import a single shipping class.
	 *
	 * @param array $data Shipping class data.
	 */
	private function import_shipping_class( $data ) {
		$name = $data['name'] ?? '';
		$slug = $data['slug'] ?? sanitize_title( $name );

		if ( empty( $name ) || empty( $slug ) ) {
			$this->result->error( $this->get_step_name(), 'Shipping class missing name or slug.' );
			return;
		}

		$existing = $this->find_term_by_slug( $slug, 'product_shipping_class' );

		if ( $existing && 'create_only' === $this->mode ) {
			$this->result->skipped( $this->get_step_name() );
			return;
		}

		if ( $existing ) {
			wp_update_term( $existing->term_id, 'product_shipping_class', array(
				'name'        => $name,
				'description' => $data['description'] ?? '',
			) );
			$this->result->updated( $this->get_step_name() );
			$this->log( sprintf( 'Updated shipping class: %s', $slug ) );
		} else {
			$result = wp_insert_term( $name, 'product_shipping_class', array(
				'slug'        => $slug,
				'description' => $data['description'] ?? '',
			) );

			if ( is_wp_error( $result ) ) {
				$this->result->error( $this->get_step_name(), sprintf( 'Failed to create shipping class %s: %s', $slug, $result->get_error_message() ) );
				return;
			}

			$this->result->created( $this->get_step_name() );
			$this->log( sprintf( 'Created shipping class: %s', $slug ) );
		}
	}

	/**
	 * Delete all shipping classes (for replace mode).
	 */
	private function delete_all_shipping_classes() {
		$terms = get_terms( array(
			'taxonomy'   => 'product_shipping_class',
			'hide_empty' => false,
		) );

		if ( is_array( $terms ) ) {
			foreach ( $terms as $term ) {
				wp_delete_term( $term->term_id, 'product_shipping_class' );
			}
		}

		$this->log( 'Deleted all existing shipping classes (replace mode).' );
	}
}
