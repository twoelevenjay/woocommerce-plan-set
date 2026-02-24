<?php
/**
 * Export step: setProductReviews.
 *
 * @package PlanSet\Export
 */

namespace PlanSet\Export;

defined( 'ABSPATH' ) || exit;

/**
 * Exports product reviews.
 */
class Export_Reviews extends Export_Step {

	/**
	 * Get the step name.
	 *
	 * @return string
	 */
	public function get_step_name() {
		return 'setProductReviews';
	}

	/**
	 * Get the data key.
	 *
	 * @return string
	 */
	public function get_data_key() {
		return 'reviews';
	}

	/**
	 * Export all product reviews.
	 *
	 * @return array
	 */
	public function export() {
		$comments = get_comments( array(
			'type'   => 'review',
			'status' => 'approve',
			'number' => 0,
		) );

		$reviews = array();

		foreach ( $comments as $comment ) {
			$product_id = $comment->comment_post_ID;
			$product    = wc_get_product( $product_id );
			if ( ! $product ) {
				continue;
			}

			$review = array(
				'product_slug'   => $product->get_slug(),
				'reviewer'       => $comment->comment_author,
				'reviewer_email' => $comment->comment_author_email,
				'review'         => $comment->comment_content,
				'rating'         => (int) get_comment_meta( $comment->comment_ID, 'rating', true ),
				'date'           => $comment->comment_date_gmt,
			);

			$verified = get_comment_meta( $comment->comment_ID, 'verified', true );
			if ( $verified ) {
				$review['verified'] = true;
			}

			$reviews[] = $review;
		}

		return $reviews;
	}
}
