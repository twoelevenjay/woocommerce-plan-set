<?php
/**
 * Image sideloading with deduplication.
 *
 * @package PlanSet
 */

namespace PlanSet;

defined( 'ABSPATH' ) || exit;

/**
 * Handles media_sideload_image with dedup via _ps_source_url meta.
 */
class Image_Handler {

	/**
	 * In-memory cache of URL => attachment ID for the current import.
	 *
	 * @var array<string, int>
	 */
	private $cache = array();

	/**
	 * Sideload an image or reuse an existing one if already imported.
	 *
	 * @param string $url  Image URL.
	 * @param int    $post_id Post to attach the image to (0 for unattached).
	 * @param string $alt  Alt text.
	 * @param string $name Image name/title.
	 * @return int|false Attachment ID or false on failure.
	 */
	public function sideload_or_reuse( $url, $post_id = 0, $alt = '', $name = '' ) {
		if ( empty( $url ) ) {
			return false;
		}

		// Check in-memory cache first.
		if ( isset( $this->cache[ $url ] ) ) {
			return $this->cache[ $url ];
		}

		// Check if we've already imported this URL.
		$existing = $this->find_by_source_url( $url );
		if ( $existing ) {
			$this->cache[ $url ] = $existing;
			return $existing;
		}

		// Sideload the image.
		if ( ! function_exists( 'media_sideload_image' ) ) {
			require_once ABSPATH . 'wp-admin/includes/media.php';
			require_once ABSPATH . 'wp-admin/includes/file.php';
			require_once ABSPATH . 'wp-admin/includes/image.php';
		}

		$desc          = ! empty( $name ) ? $name : '';
		$attachment_id = media_sideload_image( $url, $post_id, $desc, 'id' );

		if ( is_wp_error( $attachment_id ) ) {
			Settings::log( sprintf( 'Image sideload failed for %s: %s', $url, $attachment_id->get_error_message() ), 'warning' );
			return false;
		}

		// Store the source URL for dedup.
		update_post_meta( $attachment_id, '_ps_source_url', $url );

		// Set alt text if provided.
		if ( ! empty( $alt ) ) {
			update_post_meta( $attachment_id, '_wp_attachment_image_alt', $alt );
		}

		$this->cache[ $url ] = $attachment_id;
		return $attachment_id;
	}

	/**
	 * Find an existing attachment by its source URL meta.
	 *
	 * @param string $url Source URL.
	 * @return int|false Attachment ID or false.
	 */
	private function find_by_source_url( $url ) {
		global $wpdb;

		$id = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_ps_source_url' AND meta_value = %s LIMIT 1",
				$url
			)
		);

		return $id ? (int) $id : false;
	}

	/**
	 * Process an array of image data and return attachment IDs.
	 *
	 * @param array $images Array of image data with url, alt, name keys.
	 * @param int   $post_id Post to attach images to.
	 * @return int[] Array of attachment IDs.
	 */
	public function process_images( $images, $post_id = 0 ) {
		$ids = array();
		foreach ( $images as $image ) {
			$url  = $image['url'] ?? '';
			$alt  = $image['alt'] ?? '';
			$name = $image['name'] ?? '';
			$id   = $this->sideload_or_reuse( $url, $post_id, $alt, $name );
			if ( $id ) {
				$ids[] = $id;
			}
		}
		return $ids;
	}
}
