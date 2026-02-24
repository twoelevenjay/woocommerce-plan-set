<?php
/**
 * Import step: setProducts.
 *
 * Handles all product types: simple, variable, grouped, external, downloadable.
 *
 * @package PlanSet\Import
 */

namespace PlanSet\Import;

defined( 'ABSPATH' ) || exit;

/**
 * Creates/updates products via WC CRUD.
 */
class Import_Products extends Import_Step {

	/**
	 * Get the step name.
	 *
	 * @return string
	 */
	public function get_step_name() {
		return 'products';
	}

	/**
	 * Process products data.
	 *
	 * @param array $products Array of product data.
	 */
	public function process( $products ) {
		if ( 'replace' === $this->mode ) {
			$this->delete_all_products();
		}

		foreach ( $products as $product_data ) {
			$this->import_product( $product_data );
		}
	}

	/**
	 * Import a single product.
	 *
	 * @param array $data Product data from JSON.
	 */
	private function import_product( $data ) {
		$name = $data['name'] ?? '';
		if ( empty( $name ) ) {
			$this->result->error( $this->get_step_name(), 'Product missing name.' );
			return;
		}

		$slug = $data['slug'] ?? sanitize_title( $name );
		$sku  = $data['sku'] ?? '';
		$type = $data['type'] ?? 'simple';

		// Check for existing product.
		$existing = null;
		if ( ! empty( $sku ) ) {
			$existing = $this->find_product_by_sku( $sku );
		}
		if ( ! $existing && ! empty( $slug ) ) {
			$existing = $this->find_product_by_slug( $slug );
		}

		if ( $existing && 'create_only' === $this->mode ) {
			// Register ref even for skipped products.
			if ( ! empty( $data['ref'] ) ) {
				$this->ref_resolver->register( $data['ref'], $existing->get_id() );
			}
			$this->result->skipped( $this->get_step_name() );
			return;
		}

		// Create or get the product object.
		if ( $existing && 'merge' === $this->mode ) {
			$product = $existing;
			$is_new  = false;
		} else {
			$product = $this->create_product_by_type( $type );
			$is_new  = true;
		}

		if ( ! $product ) {
			$this->result->error( $this->get_step_name(), sprintf( 'Unsupported product type: %s', $type ) );
			return;
		}

		// Set basic properties.
		$product->set_name( $name );
		if ( ! empty( $slug ) ) {
			$product->set_slug( $slug );
		}
		$product->set_status( $data['status'] ?? 'publish' );
		$product->set_featured( ! empty( $data['featured'] ) );
		$product->set_catalog_visibility( $data['catalog_visibility'] ?? 'visible' );
		$product->set_description( $data['description'] ?? '' );
		$product->set_short_description( $data['short_description'] ?? '' );

		if ( ! empty( $sku ) ) {
			$product->set_sku( $sku );
		}

		// Pricing (not for grouped/external without price).
		if ( isset( $data['regular_price'] ) ) {
			$product->set_regular_price( $data['regular_price'] );
		}
		if ( isset( $data['sale_price'] ) ) {
			$product->set_sale_price( $data['sale_price'] );
		}

		// Tax.
		$product->set_tax_status( $data['tax_status'] ?? 'taxable' );
		if ( isset( $data['tax_class'] ) ) {
			$product->set_tax_class( $data['tax_class'] );
		}

		// Inventory.
		if ( method_exists( $product, 'set_virtual' ) ) {
			$product->set_virtual( ! empty( $data['virtual'] ) );
		}
		$product->set_manage_stock( ! empty( $data['manage_stock'] ) );
		if ( isset( $data['stock_quantity'] ) ) {
			$product->set_stock_quantity( $data['stock_quantity'] );
		}
		$product->set_stock_status( $data['stock_status'] ?? 'instock' );
		$product->set_backorders( $data['backorders'] ?? 'no' );
		$product->set_sold_individually( ! empty( $data['sold_individually'] ) );

		// Shipping.
		if ( isset( $data['weight'] ) ) {
			$product->set_weight( $data['weight'] );
		}
		if ( ! empty( $data['dimensions'] ) ) {
			if ( isset( $data['dimensions']['length'] ) ) {
				$product->set_length( $data['dimensions']['length'] );
			}
			if ( isset( $data['dimensions']['width'] ) ) {
				$product->set_width( $data['dimensions']['width'] );
			}
			if ( isset( $data['dimensions']['height'] ) ) {
				$product->set_height( $data['dimensions']['height'] );
			}
		}
		if ( ! empty( $data['shipping_class_slug'] ) ) {
			$product->set_shipping_class_id( $this->get_shipping_class_id( $data['shipping_class_slug'] ) );
		}

		// Reviews.
		$product->set_reviews_allowed( $data['reviews_allowed'] ?? true );

		// Purchase note.
		if ( isset( $data['purchase_note'] ) ) {
			$product->set_purchase_note( $data['purchase_note'] );
		}

		// Menu order.
		$product->set_menu_order( $data['menu_order'] ?? 0 );

		// Downloadable.
		if ( ! empty( $data['downloadable'] ) && method_exists( $product, 'set_downloadable' ) ) {
			$product->set_downloadable( true );
			if ( ! empty( $data['downloads'] ) ) {
				$downloads = array();
				foreach ( $data['downloads'] as $dl ) {
					$download = new \WC_Product_Download();
					$download->set_name( $dl['name'] ?? '' );
					$download->set_file( $dl['file'] ?? '' );
					$downloads[] = $download;
				}
				$product->set_downloads( $downloads );
			}
			if ( isset( $data['download_limit'] ) ) {
				$product->set_download_limit( $data['download_limit'] );
			}
			if ( isset( $data['download_expiry'] ) ) {
				$product->set_download_expiry( $data['download_expiry'] );
			}
		}

		// External product.
		if ( 'external' === $type && $product instanceof \WC_Product_External ) {
			$product->set_product_url( $data['external_url'] ?? '' );
			$product->set_button_text( $data['button_text'] ?? '' );
		}

		// Categories.
		if ( ! empty( $data['category_slugs'] ) ) {
			$cat_ids = $this->resolve_term_ids( $data['category_slugs'], 'product_cat' );
			$product->set_category_ids( $cat_ids );
		}

		// Tags.
		if ( ! empty( $data['tag_slugs'] ) ) {
			$tag_ids = $this->resolve_term_ids( $data['tag_slugs'], 'product_tag' );
			$product->set_tag_ids( $tag_ids );
		}

		// Attributes.
		if ( ! empty( $data['attributes'] ) ) {
			$product_attributes = $this->build_product_attributes( $data['attributes'] );
			$product->set_attributes( $product_attributes );
		}

		// Default attributes (for variable products).
		if ( ! empty( $data['default_attributes'] ) && $product instanceof \WC_Product_Variable ) {
			$defaults = array();
			foreach ( $data['default_attributes'] as $da ) {
				$attr_name              = sanitize_title( $da['name'] ?? '' );
				$defaults[ $attr_name ] = $da['option'] ?? '';
			}
			$product->set_default_attributes( $defaults );
		}

		// Meta data.
		if ( ! empty( $data['meta_data'] ) ) {
			foreach ( $data['meta_data'] as $meta ) {
				$product->update_meta_data( $meta['key'], $meta['value'] );
			}
		}

		// Save the product to get an ID.
		$product_id = $product->save();

		// Images (need product ID for attachment).
		if ( ! empty( $data['images'] ) ) {
			$image_ids = $this->image_handler->process_images( $data['images'], $product_id );
			if ( ! empty( $image_ids ) ) {
				$product->set_image_id( $image_ids[0] );
				if ( count( $image_ids ) > 1 ) {
					$product->set_gallery_image_ids( array_slice( $image_ids, 1 ) );
				}
				$product->save();
			}
		}

		// Register ref.
		if ( ! empty( $data['ref'] ) ) {
			$this->ref_resolver->register( $data['ref'], $product_id );
		}

		// Defer cross-references for pass 2.
		if ( ! empty( $data['upsell_refs'] ) ) {
			$this->ref_resolver->defer( $product_id, 'upsell_ids', $data['upsell_refs'] );
		}
		if ( ! empty( $data['cross_sell_refs'] ) ) {
			$this->ref_resolver->defer( $product_id, 'cross_sell_ids', $data['cross_sell_refs'] );
		}
		if ( ! empty( $data['grouped_product_refs'] ) && $product instanceof \WC_Product_Grouped ) {
			$this->ref_resolver->defer( $product_id, 'children', $data['grouped_product_refs'] );
		}

		// Variations (for variable products).
		if ( 'variable' === $type && ! empty( $data['variations'] ) ) {
			$this->import_variations( $product, $data['variations'] );
		}

		if ( $is_new ) {
			$this->result->created( $this->get_step_name() );
			$this->log( sprintf( 'Created product: %s (ID %d)', $name, $product_id ) );
		} else {
			$this->result->updated( $this->get_step_name() );
			$this->log( sprintf( 'Updated product: %s (ID %d)', $name, $product_id ) );
		}
	}

	/**
	 * Create a WC_Product instance based on type.
	 *
	 * @param string $type Product type.
	 * @return \WC_Product|null
	 */
	private function create_product_by_type( $type ) {
		switch ( $type ) {
			case 'simple':
				return new \WC_Product_Simple();
			case 'variable':
				return new \WC_Product_Variable();
			case 'grouped':
				return new \WC_Product_Grouped();
			case 'external':
				return new \WC_Product_External();
			default:
				return null;
		}
	}

	/**
	 * Import variations for a variable product.
	 *
	 * @param \WC_Product_Variable $parent     Parent product.
	 * @param array                $variations Array of variation data.
	 */
	private function import_variations( $parent, $variations ) {
		$parent_id = $parent->get_id();

		foreach ( $variations as $var_data ) {
			$variation = new \WC_Product_Variation();
			$variation->set_parent_id( $parent_id );

			// Attributes.
			if ( ! empty( $var_data['attributes'] ) ) {
				$attrs = array();
				foreach ( $var_data['attributes'] as $attr ) {
					$key           = sanitize_title( $attr['name'] ?? '' );
					$attrs[ $key ] = $attr['option'] ?? '';
				}
				$variation->set_attributes( $attrs );
			}

			// SKU.
			if ( ! empty( $var_data['sku'] ) ) {
				$variation->set_sku( $var_data['sku'] );
			}

			// Status.
			$variation->set_status( $var_data['status'] ?? 'publish' );

			// Pricing.
			if ( isset( $var_data['regular_price'] ) ) {
				$variation->set_regular_price( $var_data['regular_price'] );
			}
			if ( isset( $var_data['sale_price'] ) ) {
				$variation->set_sale_price( $var_data['sale_price'] );
			}

			// Virtual/downloadable.
			$variation->set_virtual( ! empty( $var_data['virtual'] ) );
			if ( ! empty( $var_data['downloadable'] ) ) {
				$variation->set_downloadable( true );
				if ( ! empty( $var_data['downloads'] ) ) {
					$downloads = array();
					foreach ( $var_data['downloads'] as $dl ) {
						$download = new \WC_Product_Download();
						$download->set_name( $dl['name'] ?? '' );
						$download->set_file( $dl['file'] ?? '' );
						$downloads[] = $download;
					}
					$variation->set_downloads( $downloads );
				}
				if ( isset( $var_data['download_limit'] ) ) {
					$variation->set_download_limit( $var_data['download_limit'] );
				}
				if ( isset( $var_data['download_expiry'] ) ) {
					$variation->set_download_expiry( $var_data['download_expiry'] );
				}
			}

			// Stock.
			$variation->set_manage_stock( ! empty( $var_data['manage_stock'] ) );
			if ( isset( $var_data['stock_quantity'] ) ) {
				$variation->set_stock_quantity( $var_data['stock_quantity'] );
			}
			$variation->set_stock_status( $var_data['stock_status'] ?? 'instock' );
			$variation->set_backorders( $var_data['backorders'] ?? 'no' );

			// Shipping.
			if ( isset( $var_data['weight'] ) ) {
				$variation->set_weight( $var_data['weight'] );
			}
			if ( ! empty( $var_data['dimensions'] ) ) {
				if ( isset( $var_data['dimensions']['length'] ) ) {
					$variation->set_length( $var_data['dimensions']['length'] );
				}
				if ( isset( $var_data['dimensions']['width'] ) ) {
					$variation->set_width( $var_data['dimensions']['width'] );
				}
				if ( isset( $var_data['dimensions']['height'] ) ) {
					$variation->set_height( $var_data['dimensions']['height'] );
				}
			}
			if ( ! empty( $var_data['shipping_class_slug'] ) ) {
				$variation->set_shipping_class_id( $this->get_shipping_class_id( $var_data['shipping_class_slug'] ) );
			}

			// Menu order.
			$variation->set_menu_order( $var_data['menu_order'] ?? 0 );

			// Meta data.
			if ( ! empty( $var_data['meta_data'] ) ) {
				foreach ( $var_data['meta_data'] as $meta ) {
					$variation->update_meta_data( $meta['key'], $meta['value'] );
				}
			}

			$variation_id = $variation->save();

			// Variation image.
			if ( ! empty( $var_data['image'] ) ) {
				$img_id = $this->image_handler->sideload_or_reuse(
					$var_data['image']['url'] ?? '',
					$variation_id,
					$var_data['image']['alt'] ?? '',
					$var_data['image']['name'] ?? ''
				);
				if ( $img_id ) {
					$variation->set_image_id( $img_id );
					$variation->save();
				}
			}
		}

		// Sync the variable product after all variations are added.
		\WC_Product_Variable::sync( $parent_id );
	}

	/**
	 * Build WC product attribute objects from JSON data.
	 *
	 * @param array $attributes_data Array of attribute data.
	 * @return \WC_Product_Attribute[]
	 */
	private function build_product_attributes( $attributes_data ) {
		$product_attributes = array();

		foreach ( $attributes_data as $attr_data ) {
			$attribute = new \WC_Product_Attribute();
			$name      = $attr_data['name'] ?? '';
			$slug      = $attr_data['slug'] ?? sanitize_title( $name );
			$is_global = $attr_data['global'] ?? true;

			if ( $is_global ) {
				$taxonomy = wc_attribute_taxonomy_name( $slug );
				$attr_id  = wc_attribute_taxonomy_id_by_name( $slug );

				if ( $attr_id ) {
					$attribute->set_id( $attr_id );
					$attribute->set_name( $taxonomy );

					// Ensure terms exist and get their IDs.
					$options = $attr_data['options'] ?? array();
					$term_ids = array();
					foreach ( $options as $option ) {
						$term = get_term_by( 'name', $option, $taxonomy );
						if ( ! $term ) {
							$term = get_term_by( 'slug', sanitize_title( $option ), $taxonomy );
						}
						if ( $term ) {
							$term_ids[] = $term->term_id;
						}
					}
					$attribute->set_options( $term_ids );
				} else {
					// Global attribute doesn't exist, treat as custom.
					$attribute->set_name( $name );
					$attribute->set_options( $attr_data['options'] ?? array() );
				}
			} else {
				$attribute->set_name( $name );
				$attribute->set_options( $attr_data['options'] ?? array() );
			}

			$attribute->set_visible( $attr_data['visible'] ?? true );
			$attribute->set_variation( $attr_data['variation'] ?? false );
			$attribute->set_position( 0 );

			$product_attributes[] = $attribute;
		}

		return $product_attributes;
	}

	/**
	 * Resolve an array of term slugs to term IDs.
	 *
	 * @param string[] $slugs    Term slugs.
	 * @param string   $taxonomy Taxonomy.
	 * @return int[]
	 */
	private function resolve_term_ids( $slugs, $taxonomy ) {
		$ids = array();
		foreach ( $slugs as $slug ) {
			$term = get_term_by( 'slug', $slug, $taxonomy );
			if ( $term ) {
				$ids[] = $term->term_id;
			}
		}
		return $ids;
	}

	/**
	 * Get shipping class term ID by slug.
	 *
	 * @param string $slug Shipping class slug.
	 * @return int Term ID or 0.
	 */
	private function get_shipping_class_id( $slug ) {
		$term = get_term_by( 'slug', $slug, 'product_shipping_class' );
		return $term ? $term->term_id : 0;
	}

	/**
	 * Delete all products (for replace mode).
	 */
	private function delete_all_products() {
		$products = wc_get_products( array(
			'limit'  => -1,
			'status' => 'any',
			'return' => 'ids',
		) );

		foreach ( $products as $product_id ) {
			$product = wc_get_product( $product_id );
			if ( $product ) {
				$product->delete( true );
			}
		}

		$this->log( 'Deleted all existing products (replace mode).' );
	}
}
