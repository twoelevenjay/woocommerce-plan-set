<?php
/**
 * Import step: setProductTags.
 *
 * @package PlanSet\Import
 */

namespace PlanSet\Import;

defined( 'ABSPATH' ) || exit;

/**
 * Creates/updates product tags.
 */
class Import_Tags extends Import_Step {

	/**
	 * Get the step name.
	 *
	 * @return string
	 */
	public function get_step_name() {
		return 'tags';
	}

	/**
	 * Process tags data.
	 *
	 * @param array $tags Array of tag data.
	 */
	public function process( $tags ) {
		if ( 'replace' === $this->mode ) {
			$this->delete_all_tags();
		}

		foreach ( $tags as $tag_data ) {
			$this->import_tag( $tag_data );
		}
	}

	/**
	 * Import a single tag.
	 *
	 * @param array $data Tag data.
	 */
	private function import_tag( $data ) {
		$name = $data['name'] ?? '';
		$slug = $data['slug'] ?? sanitize_title( $name );

		if ( empty( $name ) || empty( $slug ) ) {
			$this->result->error( $this->get_step_name(), 'Tag missing name or slug.' );
			return;
		}

		$existing = $this->find_term_by_slug( $slug, 'product_tag' );

		if ( $existing && 'create_only' === $this->mode ) {
			$this->result->skipped( $this->get_step_name() );
			return;
		}

		if ( $existing ) {
			wp_update_term( $existing->term_id, 'product_tag', array(
				'name'        => $name,
				'description' => $data['description'] ?? '',
			) );
			$this->result->updated( $this->get_step_name() );
			$this->log( sprintf( 'Updated tag: %s', $slug ) );
		} else {
			$result = wp_insert_term( $name, 'product_tag', array(
				'slug'        => $slug,
				'description' => $data['description'] ?? '',
			) );

			if ( is_wp_error( $result ) ) {
				$this->result->error( $this->get_step_name(), sprintf( 'Failed to create tag %s: %s', $slug, $result->get_error_message() ) );
				return;
			}

			$this->result->created( $this->get_step_name() );
			$this->log( sprintf( 'Created tag: %s', $slug ) );
		}
	}

	/**
	 * Delete all product tags (for replace mode).
	 */
	private function delete_all_tags() {
		$terms = get_terms( array(
			'taxonomy'   => 'product_tag',
			'hide_empty' => false,
		) );

		if ( is_array( $terms ) ) {
			foreach ( $terms as $term ) {
				wp_delete_term( $term->term_id, 'product_tag' );
			}
		}

		$this->log( 'Deleted all existing tags (replace mode).' );
	}
}
