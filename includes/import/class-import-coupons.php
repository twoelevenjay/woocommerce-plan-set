<?php
/**
 * Import step: setCoupons.
 *
 * @package PlanSet\Import
 */

namespace PlanSet\Import;

defined( 'ABSPATH' ) || exit;

/**
 * Creates/updates coupons via WC_Coupon CRUD.
 */
class Import_Coupons extends Import_Step {

	/**
	 * Get the step name.
	 *
	 * @return string
	 */
	public function get_step_name() {
		return 'coupons';
	}

	/**
	 * Process coupons data.
	 *
	 * @param array $coupons Array of coupon data.
	 */
	public function process( $coupons ) {
		if ( 'replace' === $this->mode ) {
			$this->delete_all_coupons();
		}

		foreach ( $coupons as $coupon_data ) {
			$this->import_coupon( $coupon_data );
		}
	}

	/**
	 * Import a single coupon.
	 *
	 * @param array $data Coupon data.
	 */
	private function import_coupon( $data ) {
		$code = $data['code'] ?? '';
		if ( empty( $code ) ) {
			$this->result->error( $this->get_step_name(), 'Coupon missing code.' );
			return;
		}

		// Check for existing.
		$existing_id = wc_get_coupon_id_by_code( $code );
		$is_new      = false;

		if ( $existing_id && 'create_only' === $this->mode ) {
			$this->result->skipped( $this->get_step_name() );
			return;
		}

		if ( $existing_id ) {
			$coupon = new \WC_Coupon( $existing_id );
		} else {
			$coupon = new \WC_Coupon();
			$coupon->set_code( $code );
			$is_new = true;
		}

		// Set properties.
		$coupon->set_description( $data['description'] ?? '' );
		$coupon->set_discount_type( $data['discount_type'] ?? 'percent' );
		$coupon->set_amount( $data['amount'] ?? '0' );
		$coupon->set_free_shipping( ! empty( $data['free_shipping'] ) );
		$coupon->set_individual_use( ! empty( $data['individual_use'] ) );
		$coupon->set_exclude_sale_items( ! empty( $data['exclude_sale_items'] ) );

		if ( ! empty( $data['expiry_date'] ) ) {
			$coupon->set_date_expires( strtotime( $data['expiry_date'] ) );
		}

		if ( isset( $data['minimum_amount'] ) ) {
			$coupon->set_minimum_amount( $data['minimum_amount'] );
		}
		if ( isset( $data['maximum_amount'] ) ) {
			$coupon->set_maximum_amount( $data['maximum_amount'] );
		}
		if ( isset( $data['usage_limit'] ) ) {
			$coupon->set_usage_limit( $data['usage_limit'] );
		}
		if ( isset( $data['usage_limit_per_user'] ) ) {
			$coupon->set_usage_limit_per_user( $data['usage_limit_per_user'] );
		}
		if ( isset( $data['limit_usage_to_x_items'] ) ) {
			$coupon->set_limit_usage_to_x_items( $data['limit_usage_to_x_items'] );
		}

		// Email restrictions.
		if ( ! empty( $data['email_restrictions'] ) ) {
			$coupon->set_email_restrictions( $data['email_restrictions'] );
		}

		// Product refs → IDs.
		if ( ! empty( $data['product_refs'] ) ) {
			$product_ids = $this->ref_resolver->resolve_many( $data['product_refs'] );
			if ( ! empty( $product_ids ) ) {
				$coupon->set_product_ids( $product_ids );
			}
		}
		if ( ! empty( $data['excluded_product_refs'] ) ) {
			$excluded_ids = $this->ref_resolver->resolve_many( $data['excluded_product_refs'] );
			if ( ! empty( $excluded_ids ) ) {
				$coupon->set_excluded_product_ids( $excluded_ids );
			}
		}

		// Category slugs → IDs.
		if ( ! empty( $data['product_category_slugs'] ) ) {
			$cat_ids = $this->resolve_category_ids( $data['product_category_slugs'] );
			$coupon->set_product_categories( $cat_ids );
		}
		if ( ! empty( $data['excluded_category_slugs'] ) ) {
			$excluded_cats = $this->resolve_category_ids( $data['excluded_category_slugs'] );
			$coupon->set_excluded_product_categories( $excluded_cats );
		}

		// Meta data.
		if ( ! empty( $data['meta_data'] ) ) {
			foreach ( $data['meta_data'] as $meta ) {
				$coupon->update_meta_data( $meta['key'], $meta['value'] );
			}
		}

		$coupon->save();

		if ( $is_new ) {
			$this->result->created( $this->get_step_name() );
			$this->log( sprintf( 'Created coupon: %s', $code ) );
		} else {
			$this->result->updated( $this->get_step_name() );
			$this->log( sprintf( 'Updated coupon: %s', $code ) );
		}
	}

	/**
	 * Resolve category slugs to term IDs.
	 *
	 * @param string[] $slugs Category slugs.
	 * @return int[]
	 */
	private function resolve_category_ids( $slugs ) {
		$ids = array();
		foreach ( $slugs as $slug ) {
			$term = get_term_by( 'slug', $slug, 'product_cat' );
			if ( $term ) {
				$ids[] = $term->term_id;
			}
		}
		return $ids;
	}

	/**
	 * Delete all coupons (for replace mode).
	 */
	private function delete_all_coupons() {
		$coupons = get_posts( array(
			'post_type'   => 'shop_coupon',
			'numberposts' => -1,
			'post_status' => 'any',
			'fields'      => 'ids',
		) );

		foreach ( $coupons as $coupon_id ) {
			$coupon = new \WC_Coupon( $coupon_id );
			$coupon->delete( true );
		}

		$this->log( 'Deleted all existing coupons (replace mode).' );
	}
}
