<?php
/**
 * Import step: setProductReviews.
 *
 * @package PlanSet\Import
 */

namespace PlanSet\Import;

defined( 'ABSPATH' ) || exit;

/**
 * Creates product reviews via wp_insert_comment + rating meta.
 */
class Import_Reviews extends Import_Step {

	/**
	 * Get the step name.
	 *
	 * @return string
	 */
	public function get_step_name() {
		return 'reviews';
	}

	/**
	 * Process reviews data.
	 *
	 * @param array $reviews Array of review data.
	 */
	public function process( $reviews ) {
		if ( 'replace' === $this->mode ) {
			$this->delete_all_reviews();
		}

		foreach ( $reviews as $review_data ) {
			$this->import_review( $review_data );
		}
	}

	/**
	 * Import a single review.
	 *
	 * @param array $data Review data.
	 */
	private function import_review( $data ) {
		// Resolve the product.
		$product_id = 0;

		if ( ! empty( $data['product_ref'] ) ) {
			$product_id = $this->ref_resolver->resolve( $data['product_ref'] );
		}

		if ( ! $product_id && ! empty( $data['product_slug'] ) ) {
			$product = $this->find_product_by_slug( $data['product_slug'] );
			if ( $product ) {
				$product_id = $product->get_id();
			}
		}

		if ( ! $product_id ) {
			$this->result->error( $this->get_step_name(), sprintf(
				'Could not resolve product for review by %s (ref: %s, slug: %s)',
				$data['reviewer'] ?? 'unknown',
				$data['product_ref'] ?? 'none',
				$data['product_slug'] ?? 'none'
			) );
			return;
		}

		$comment_data = array(
			'comment_post_ID'      => $product_id,
			'comment_author'       => $data['reviewer'] ?? '',
			'comment_author_email' => $data['reviewer_email'] ?? '',
			'comment_content'      => $data['review'] ?? '',
			'comment_type'         => 'review',
			'comment_approved'     => 1,
			'comment_parent'       => 0,
		);

		if ( ! empty( $data['date'] ) ) {
			$comment_data['comment_date']     = gmdate( 'Y-m-d H:i:s', strtotime( $data['date'] ) );
			$comment_data['comment_date_gmt'] = gmdate( 'Y-m-d H:i:s', strtotime( $data['date'] ) );
		}

		$comment_id = wp_insert_comment( $comment_data );

		if ( ! $comment_id ) {
			$this->result->error( $this->get_step_name(), sprintf( 'Failed to create review for product %d', $product_id ) );
			return;
		}

		// Set rating meta.
		$rating = isset( $data['rating'] ) ? absint( $data['rating'] ) : 0;
		update_comment_meta( $comment_id, 'rating', $rating );

		// Set verified status.
		if ( ! empty( $data['verified'] ) ) {
			update_comment_meta( $comment_id, 'verified', 1 );
		}

		// Update product average rating.
		\WC_Comments::clear_transients( $product_id );

		$this->result->created( $this->get_step_name() );
		$this->log( sprintf( 'Created review for product %d by %s', $product_id, $data['reviewer'] ?? 'unknown' ) );
	}

	/**
	 * Delete all product reviews (for replace mode).
	 */
	private function delete_all_reviews() {
		$comments = get_comments( array(
			'type'   => 'review',
			'number' => 0,
		) );

		foreach ( $comments as $comment ) {
			wp_delete_comment( $comment->comment_ID, true );
		}

		$this->log( 'Deleted all existing reviews (replace mode).' );
	}
}
