<?php
/**
 * Export step: setProductTags.
 *
 * @package PlanSet\Export
 */

namespace PlanSet\Export;

defined( 'ABSPATH' ) || exit;

/**
 * Exports product tags.
 */
class Export_Tags extends Export_Step {

	/**
	 * Get the step name.
	 *
	 * @return string
	 */
	public function get_step_name() {
		return 'setProductTags';
	}

	/**
	 * Get the data key.
	 *
	 * @return string
	 */
	public function get_data_key() {
		return 'tags';
	}

	/**
	 * Export all product tags.
	 *
	 * @return array
	 */
	public function export() {
		$terms = get_terms( array(
			'taxonomy'   => 'product_tag',
			'hide_empty' => false,
		) );
		$tags  = array();

		if ( is_wp_error( $terms ) ) {
			return $tags;
		}

		foreach ( $terms as $term ) {
			$tag_data = array(
				'name' => $term->name,
				'slug' => $term->slug,
			);
			if ( ! empty( $term->description ) ) {
				$tag_data['description'] = $term->description;
			}
			$tags[] = $tag_data;
		}

		return $tags;
	}
}
