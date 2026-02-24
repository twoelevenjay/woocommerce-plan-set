<?php
/**
 * Export step: setCoupons.
 *
 * @package PlanSet\Export
 */

namespace PlanSet\Export;

defined( 'ABSPATH' ) || exit;

/**
 * Exports WooCommerce coupons.
 */
class Export_Coupons extends Export_Step {

	/**
	 * Get the step name.
	 *
	 * @return string
	 */
	public function get_step_name() {
		return 'setCoupons';
	}

	/**
	 * Get the data key.
	 *
	 * @return string
	 */
	public function get_data_key() {
		return 'coupons';
	}

	/**
	 * Export all coupons.
	 *
	 * @return array
	 */
	public function export() {
		$coupon_posts = get_posts( array(
			'post_type'   => 'shop_coupon',
			'numberposts' => -1,
			'post_status' => 'any',
		) );

		$coupons = array();

		foreach ( $coupon_posts as $post ) {
			$coupon = new \WC_Coupon( $post->ID );
			$data   = array(
				'code'          => $coupon->get_code(),
				'discount_type' => $coupon->get_discount_type(),
				'amount'        => $coupon->get_amount(),
			);

			$desc = $coupon->get_description();
			if ( ! empty( $desc ) ) {
				$data['description'] = $desc;
			}

			if ( $coupon->get_free_shipping() ) {
				$data['free_shipping'] = true;
			}

			$expiry = $coupon->get_date_expires();
			if ( $expiry ) {
				$data['expiry_date'] = $expiry->date( 'c' );
			}

			$min = $coupon->get_minimum_amount();
			if ( ! empty( $min ) ) {
				$data['minimum_amount'] = $min;
			}
			$max = $coupon->get_maximum_amount();
			if ( ! empty( $max ) ) {
				$data['maximum_amount'] = $max;
			}

			if ( $coupon->get_individual_use() ) {
				$data['individual_use'] = true;
			}
			if ( $coupon->get_exclude_sale_items() ) {
				$data['exclude_sale_items'] = true;
			}

			// Product refs (convert IDs to slugs/SKUs).
			$product_ids = $coupon->get_product_ids();
			if ( ! empty( $product_ids ) ) {
				$data['product_refs'] = $this->product_ids_to_refs( $product_ids );
			}
			$excluded_ids = $coupon->get_excluded_product_ids();
			if ( ! empty( $excluded_ids ) ) {
				$data['excluded_product_refs'] = $this->product_ids_to_refs( $excluded_ids );
			}

			// Category slugs.
			$cat_ids = $coupon->get_product_categories();
			if ( ! empty( $cat_ids ) ) {
				$data['product_category_slugs'] = $this->term_ids_to_slugs( $cat_ids );
			}
			$excluded_cats = $coupon->get_excluded_product_categories();
			if ( ! empty( $excluded_cats ) ) {
				$data['excluded_category_slugs'] = $this->term_ids_to_slugs( $excluded_cats );
			}

			$usage_limit = $coupon->get_usage_limit();
			if ( $usage_limit > 0 ) {
				$data['usage_limit'] = $usage_limit;
			}
			$per_user = $coupon->get_usage_limit_per_user();
			if ( $per_user > 0 ) {
				$data['usage_limit_per_user'] = $per_user;
			}
			$x_items = $coupon->get_limit_usage_to_x_items();
			if ( $x_items ) {
				$data['limit_usage_to_x_items'] = $x_items;
			}

			$emails = $coupon->get_email_restrictions();
			if ( ! empty( $emails ) ) {
				$data['email_restrictions'] = $emails;
			}

			$coupons[] = $data;
		}

		return $coupons;
	}

	/**
	 * Convert product IDs to ref strings (SKU or slug).
	 *
	 * @param int[] $ids Product IDs.
	 * @return string[]
	 */
	private function product_ids_to_refs( $ids ) {
		$refs = array();
		foreach ( $ids as $id ) {
			$product = wc_get_product( $id );
			if ( $product ) {
				$ref = $product->get_sku() ?: $product->get_slug();
				if ( $ref ) {
					$refs[] = $ref;
				}
			}
		}
		return $refs;
	}

	/**
	 * Convert category term IDs to slugs.
	 *
	 * @param int[] $ids Term IDs.
	 * @return string[]
	 */
	private function term_ids_to_slugs( $ids ) {
		$slugs = array();
		foreach ( $ids as $id ) {
			$term = get_term( $id, 'product_cat' );
			if ( $term && ! is_wp_error( $term ) ) {
				$slugs[] = $term->slug;
			}
		}
		return $slugs;
	}
}
