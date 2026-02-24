<?php
/**
 * Import step: setProductCategories.
 *
 * @package PlanSet\Import
 */

namespace PlanSet\Import;

defined( 'ABSPATH' ) || exit;

/**
 * Creates/updates product categories with hierarchy and images.
 */
class Import_Categories extends Import_Step {

	/**
	 * Get the step name.
	 *
	 * @return string
	 */
	public function get_step_name() {
		return 'categories';
	}

	/**
	 * Process categories data.
	 *
	 * @param array $categories Array of category data.
	 */
	public function process( $categories ) {
		if ( 'replace' === $this->mode ) {
			$this->delete_all_categories();
		}

		// Process top-level categories first, then recurse into children.
		foreach ( $categories as $cat_data ) {
			$this->import_category( $cat_data, 0 );
		}
	}

	/**
	 * Import a single category (recursively handles children).
	 *
	 * @param array $data      Category data.
	 * @param int   $parent_id Parent term ID (0 for top-level).
	 */
	private function import_category( $data, $parent_id ) {
		$name = $data['name'] ?? '';
		$slug = $data['slug'] ?? sanitize_title( $name );

		if ( empty( $name ) || empty( $slug ) ) {
			$this->result->error( $this->get_step_name(), 'Category missing name or slug.' );
			return;
		}

		// Resolve parent from parent_slug if provided and no explicit parent_id.
		if ( 0 === $parent_id && ! empty( $data['parent_slug'] ) ) {
			$parent_term = $this->find_term_by_slug( $data['parent_slug'], 'product_cat' );
			if ( $parent_term ) {
				$parent_id = $parent_term->term_id;
			}
		}

		$existing = $this->find_term_by_slug( $slug, 'product_cat' );

		if ( $existing && 'create_only' === $this->mode ) {
			$this->result->skipped( $this->get_step_name() );
			$term_id = $existing->term_id;
		} elseif ( $existing ) {
			wp_update_term( $existing->term_id, 'product_cat', array(
				'name'        => $name,
				'description' => $data['description'] ?? '',
				'parent'      => $parent_id,
			) );
			$term_id = $existing->term_id;
			$this->result->updated( $this->get_step_name() );
			$this->log( sprintf( 'Updated category: %s', $slug ) );
		} else {
			$result = wp_insert_term( $name, 'product_cat', array(
				'slug'        => $slug,
				'description' => $data['description'] ?? '',
				'parent'      => $parent_id,
			) );

			if ( is_wp_error( $result ) ) {
				$this->result->error( $this->get_step_name(), sprintf( 'Failed to create category %s: %s', $slug, $result->get_error_message() ) );
				return;
			}

			$term_id = $result['term_id'];
			$this->result->created( $this->get_step_name() );
			$this->log( sprintf( 'Created category: %s', $slug ) );
		}

		// Handle category image.
		if ( ! empty( $data['image_url'] ) ) {
			$attachment_id = $this->image_handler->sideload_or_reuse( $data['image_url'] );
			if ( $attachment_id ) {
				update_term_meta( $term_id, 'thumbnail_id', $attachment_id );
			}
		}

		// Recursively process children.
		if ( ! empty( $data['children'] ) ) {
			foreach ( $data['children'] as $child ) {
				$this->import_category( $child, $term_id );
			}
		}
	}

	/**
	 * Delete all product categories (for replace mode).
	 */
	private function delete_all_categories() {
		$terms = get_terms( array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => false,
			'exclude'    => array( get_option( 'default_product_cat', 0 ) ),
		) );

		if ( is_array( $terms ) ) {
			foreach ( $terms as $term ) {
				wp_delete_term( $term->term_id, 'product_cat' );
			}
		}

		$this->log( 'Deleted all existing categories (replace mode).' );
	}
}
