<?php
/**
 * Import step: setProductAttributes.
 *
 * @package PlanSet\Import
 */

namespace PlanSet\Import;

defined( 'ABSPATH' ) || exit;

/**
 * Creates/updates product attributes and their terms.
 */
class Import_Attributes extends Import_Step {

	/**
	 * Get the step name.
	 *
	 * @return string
	 */
	public function get_step_name() {
		return 'attributes';
	}

	/**
	 * Process attributes data.
	 *
	 * @param array $attributes Array of attribute data.
	 */
	public function process( $attributes ) {
		if ( 'replace' === $this->mode ) {
			$this->delete_all_attributes();
		}

		foreach ( $attributes as $attr_data ) {
			$this->import_attribute( $attr_data );
		}
	}

	/**
	 * Import a single attribute.
	 *
	 * @param array $data Attribute data.
	 */
	private function import_attribute( $data ) {
		$slug = sanitize_title( $data['slug'] ?? '' );
		$name = $data['name'] ?? '';

		if ( empty( $name ) || empty( $slug ) ) {
			$this->result->error( $this->get_step_name(), sprintf( 'Attribute missing name or slug: %s', wp_json_encode( $data ) ) );
			return;
		}

		// Check if attribute exists.
		$existing_id = wc_attribute_taxonomy_id_by_name( $slug );

		if ( $existing_id && 'create_only' === $this->mode ) {
			$this->result->skipped( $this->get_step_name() );
			$this->log( sprintf( 'Skipped existing attribute: %s', $slug ) );
			// Still import terms for existing attribute.
			if ( ! empty( $data['terms'] ) ) {
				$this->import_attribute_terms( $slug, $data['terms'] );
			}
			return;
		}

		$args = array(
			'name'         => $name,
			'slug'         => $slug,
			'type'         => $data['type'] ?? 'select',
			'order_by'     => $data['order_by'] ?? 'menu_order',
			'has_archives' => ! empty( $data['has_archives'] ),
		);

		if ( $existing_id ) {
			// Update existing.
			$result = wc_update_attribute( $existing_id, $args );
			if ( is_wp_error( $result ) ) {
				$this->result->error( $this->get_step_name(), sprintf( 'Failed to update attribute %s: %s', $slug, $result->get_error_message() ) );
				return;
			}
			$this->result->updated( $this->get_step_name() );
			$this->log( sprintf( 'Updated attribute: %s', $slug ) );
		} else {
			// Create new.
			$result = wc_create_attribute( $args );
			if ( is_wp_error( $result ) ) {
				$this->result->error( $this->get_step_name(), sprintf( 'Failed to create attribute %s: %s', $slug, $result->get_error_message() ) );
				return;
			}

			// Register the taxonomy so terms can be added immediately.
			$taxonomy_name = wc_attribute_taxonomy_name( $slug );
			register_taxonomy( $taxonomy_name, 'product' );

			$this->result->created( $this->get_step_name() );
			$this->log( sprintf( 'Created attribute: %s', $slug ) );
		}

		// Import terms.
		if ( ! empty( $data['terms'] ) ) {
			$this->import_attribute_terms( $slug, $data['terms'] );
		}
	}

	/**
	 * Import terms for an attribute.
	 *
	 * @param string $attr_slug Attribute slug.
	 * @param array  $terms     Array of term data.
	 */
	private function import_attribute_terms( $attr_slug, $terms ) {
		$taxonomy = wc_attribute_taxonomy_name( $attr_slug );

		// Ensure taxonomy is registered.
		if ( ! taxonomy_exists( $taxonomy ) ) {
			register_taxonomy( $taxonomy, 'product' );
		}

		foreach ( $terms as $term_data ) {
			$term_name = $term_data['name'] ?? '';
			$term_slug = $term_data['slug'] ?? sanitize_title( $term_name );

			if ( empty( $term_name ) ) {
				continue;
			}

			$existing = $this->find_term_by_slug( $term_slug, $taxonomy );

			if ( $existing ) {
				if ( 'create_only' !== $this->mode ) {
					wp_update_term( $existing->term_id, $taxonomy, array(
						'name'        => $term_name,
						'description' => $term_data['description'] ?? '',
					) );
				}
			} else {
				wp_insert_term( $term_name, $taxonomy, array(
					'slug'        => $term_slug,
					'description' => $term_data['description'] ?? '',
				) );
			}
		}
	}

	/**
	 * Delete all product attributes (for replace mode).
	 */
	private function delete_all_attributes() {
		$attribute_taxonomies = wc_get_attribute_taxonomies();
		foreach ( $attribute_taxonomies as $attribute ) {
			wc_delete_attribute( $attribute->attribute_id );
		}
		$this->log( 'Deleted all existing attributes (replace mode).' );
	}
}
