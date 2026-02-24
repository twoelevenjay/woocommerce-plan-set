<?php
/**
 * Export step: setProductAttributes.
 *
 * @package PlanSet\Export
 */

namespace PlanSet\Export;

defined( 'ABSPATH' ) || exit;

/**
 * Exports product attributes and their terms.
 */
class Export_Attributes extends Export_Step {

	/**
	 * Get the step name.
	 *
	 * @return string
	 */
	public function get_step_name() {
		return 'setProductAttributes';
	}

	/**
	 * Get the data key.
	 *
	 * @return string
	 */
	public function get_data_key() {
		return 'attributes';
	}

	/**
	 * Export all product attributes.
	 *
	 * @return array
	 */
	public function export() {
		$attribute_taxonomies = wc_get_attribute_taxonomies();
		$attributes           = array();

		foreach ( $attribute_taxonomies as $attribute ) {
			$attr_data = array(
				'name'         => $attribute->attribute_name,
				'slug'         => $attribute->attribute_name,
				'type'         => $attribute->attribute_type,
				'order_by'     => $attribute->attribute_orderby,
				'has_archives' => (bool) $attribute->attribute_public,
			);

			// Get terms.
			$taxonomy = wc_attribute_taxonomy_name( $attribute->attribute_name );
			$terms    = get_terms( array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => false,
				'orderby'    => $attribute->attribute_orderby === 'name' ? 'name' : 'menu_order',
			) );

			if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
				$attr_data['terms'] = array();
				foreach ( $terms as $term ) {
					$term_data = array(
						'name' => $term->name,
						'slug' => $term->slug,
					);
					if ( ! empty( $term->description ) ) {
						$term_data['description'] = $term->description;
					}
					$attr_data['terms'][] = $term_data;
				}
			}

			$attributes[] = $attr_data;
		}

		return $attributes;
	}
}
