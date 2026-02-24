<?php
/**
 * Export step: setShippingClasses.
 *
 * @package PlanSet\Export
 */

namespace PlanSet\Export;

defined( 'ABSPATH' ) || exit;

/**
 * Exports shipping classes.
 */
class Export_Shipping_Classes extends Export_Step {

	/**
	 * Get the step name.
	 *
	 * @return string
	 */
	public function get_step_name() {
		return 'setShippingClasses';
	}

	/**
	 * Get the data key.
	 *
	 * @return string
	 */
	public function get_data_key() {
		return 'shippingClasses';
	}

	/**
	 * Export all shipping classes.
	 *
	 * @return array
	 */
	public function export() {
		$terms   = get_terms( array(
			'taxonomy'   => 'product_shipping_class',
			'hide_empty' => false,
		) );
		$classes = array();

		if ( is_wp_error( $terms ) ) {
			return $classes;
		}

		foreach ( $terms as $term ) {
			$class_data = array(
				'name' => $term->name,
				'slug' => $term->slug,
			);
			if ( ! empty( $term->description ) ) {
				$class_data['description'] = $term->description;
			}
			$classes[] = $class_data;
		}

		return $classes;
	}
}
