<?php
/**
 * Export step: setProductCategories.
 *
 * @package PlanSet\Export
 */

namespace PlanSet\Export;

defined( 'ABSPATH' ) || exit;

/**
 * Exports product categories as a nested tree.
 */
class Export_Categories extends Export_Step {

	/**
	 * Get the step name.
	 *
	 * @return string
	 */
	public function get_step_name() {
		return 'setProductCategories';
	}

	/**
	 * Get the data key.
	 *
	 * @return string
	 */
	public function get_data_key() {
		return 'categories';
	}

	/**
	 * Export all product categories as a nested tree.
	 *
	 * @return array
	 */
	public function export() {
		$terms = get_terms( array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => false,
			'orderby'    => 'name',
			'exclude'    => array( get_option( 'default_product_cat', 0 ) ),
		) );

		if ( is_wp_error( $terms ) || empty( $terms ) ) {
			return array();
		}

		// Build a map of parent_id => children.
		$by_parent = array();
		$term_map  = array();
		foreach ( $terms as $term ) {
			$term_map[ $term->term_id ] = $term;
			$by_parent[ $term->parent ][] = $term;
		}

		// Build nested tree starting from root (parent = 0).
		return $this->build_tree( $by_parent, 0 );
	}

	/**
	 * Recursively build a category tree.
	 *
	 * @param array $by_parent Map of parent_id => terms.
	 * @param int   $parent_id Current parent ID.
	 * @return array
	 */
	private function build_tree( $by_parent, $parent_id ) {
		if ( empty( $by_parent[ $parent_id ] ) ) {
			return array();
		}

		$categories = array();

		foreach ( $by_parent[ $parent_id ] as $term ) {
			$cat_data = array(
				'name' => $term->name,
				'slug' => $term->slug,
			);

			if ( ! empty( $term->description ) ) {
				$cat_data['description'] = $term->description;
			}

			// Category image.
			$thumbnail_id = get_term_meta( $term->term_id, 'thumbnail_id', true );
			if ( $thumbnail_id ) {
				$image_url = wp_get_attachment_url( $thumbnail_id );
				if ( $image_url ) {
					$cat_data['image_url'] = $image_url;
				}
			}

			// Children.
			$children = $this->build_tree( $by_parent, $term->term_id );
			if ( ! empty( $children ) ) {
				$cat_data['children'] = $children;
			}

			$categories[] = $cat_data;
		}

		return $categories;
	}
}
