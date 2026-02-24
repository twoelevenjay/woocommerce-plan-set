<?php
/**
 * Export step: setProducts.
 *
 * @package PlanSet\Export
 */

namespace PlanSet\Export;

defined( 'ABSPATH' ) || exit;

/**
 * Exports all products with variations, images as URLs, and ref mapping.
 */
class Export_Products extends Export_Step {

	/**
	 * Map of product ID => ref string.
	 *
	 * @var array<int, string>
	 */
	private $ref_map = array();

	/**
	 * Get the step name.
	 *
	 * @return string
	 */
	public function get_step_name() {
		return 'setProducts';
	}

	/**
	 * Get the data key.
	 *
	 * @return string
	 */
	public function get_data_key() {
		return 'products';
	}

	/**
	 * Export all products.
	 *
	 * @return array
	 */
	public function export() {
		// First pass: build ref map for all products.
		$all_ids = wc_get_products( array(
			'limit'  => -1,
			'status' => 'any',
			'type'   => array( 'simple', 'variable', 'grouped', 'external' ),
			'return' => 'ids',
		) );

		foreach ( $all_ids as $id ) {
			$product = wc_get_product( $id );
			if ( ! $product ) {
				continue;
			}
			$ref = $product->get_sku() ?: $product->get_slug();
			if ( empty( $ref ) ) {
				$ref = 'product-' . $id;
			}
			$this->ref_map[ $id ] = $ref;
		}

		// Second pass: export each product.
		$products = array();
		foreach ( $all_ids as $id ) {
			$product = wc_get_product( $id );
			if ( ! $product ) {
				continue;
			}
			$exported = $this->export_product( $product );
			if ( $exported ) {
				$products[] = $exported;
			}
		}

		return $products;
	}

	/**
	 * Export a single product.
	 *
	 * @param \WC_Product $product WC product.
	 * @return array|null
	 */
	private function export_product( $product ) {
		$id   = $product->get_id();
		$type = $product->get_type();

		$data = array(
			'ref'  => $this->ref_map[ $id ] ?? '',
			'name' => $product->get_name(),
			'slug' => $product->get_slug(),
			'type' => $type,
		);

		if ( 'publish' !== $product->get_status() ) {
			$data['status'] = $product->get_status();
		}

		if ( $product->get_featured() ) {
			$data['featured'] = true;
		}

		if ( 'visible' !== $product->get_catalog_visibility() ) {
			$data['catalog_visibility'] = $product->get_catalog_visibility();
		}

		$desc = $product->get_description();
		if ( ! empty( $desc ) ) {
			$data['description'] = $desc;
		}

		$short = $product->get_short_description();
		if ( ! empty( $short ) ) {
			$data['short_description'] = $short;
		}

		$sku = $product->get_sku();
		if ( ! empty( $sku ) ) {
			$data['sku'] = $sku;
		}

		// Pricing.
		$regular = $product->get_regular_price();
		if ( '' !== $regular ) {
			$data['regular_price'] = $regular;
		}
		$sale = $product->get_sale_price();
		if ( '' !== $sale ) {
			$data['sale_price'] = $sale;
		}

		// Virtual/downloadable.
		if ( $product->is_virtual() ) {
			$data['virtual'] = true;
		}
		if ( $product->is_downloadable() ) {
			$data['downloadable'] = true;
			$downloads = $product->get_downloads();
			if ( ! empty( $downloads ) ) {
				$data['downloads'] = array();
				foreach ( $downloads as $dl ) {
					$data['downloads'][] = array(
						'name' => $dl->get_name(),
						'file' => $dl->get_file(),
					);
				}
			}
			$limit = $product->get_download_limit();
			if ( -1 !== $limit ) {
				$data['download_limit'] = $limit;
			}
			$expiry = $product->get_download_expiry();
			if ( -1 !== $expiry ) {
				$data['download_expiry'] = $expiry;
			}
		}

		// Tax.
		if ( 'taxable' !== $product->get_tax_status() ) {
			$data['tax_status'] = $product->get_tax_status();
		}
		$tax_class = $product->get_tax_class();
		if ( ! empty( $tax_class ) ) {
			$data['tax_class'] = $tax_class;
		}

		// Inventory.
		if ( $product->get_manage_stock() ) {
			$data['manage_stock']   = true;
			$data['stock_quantity'] = $product->get_stock_quantity();
		}
		if ( 'instock' !== $product->get_stock_status() ) {
			$data['stock_status'] = $product->get_stock_status();
		}
		if ( 'no' !== $product->get_backorders() ) {
			$data['backorders'] = $product->get_backorders();
		}
		if ( $product->get_sold_individually() ) {
			$data['sold_individually'] = true;
		}

		// Shipping.
		$weight = $product->get_weight();
		if ( ! empty( $weight ) ) {
			$data['weight'] = $weight;
		}
		$length = $product->get_length();
		$width  = $product->get_width();
		$height = $product->get_height();
		if ( ! empty( $length ) || ! empty( $width ) || ! empty( $height ) ) {
			$data['dimensions'] = array();
			if ( ! empty( $length ) ) {
				$data['dimensions']['length'] = $length;
			}
			if ( ! empty( $width ) ) {
				$data['dimensions']['width'] = $width;
			}
			if ( ! empty( $height ) ) {
				$data['dimensions']['height'] = $height;
			}
		}
		$shipping_class = $product->get_shipping_class();
		if ( ! empty( $shipping_class ) ) {
			$data['shipping_class_slug'] = $shipping_class;
		}

		if ( ! $product->get_reviews_allowed() ) {
			$data['reviews_allowed'] = false;
		}

		// Purchase note.
		$note = $product->get_purchase_note();
		if ( ! empty( $note ) ) {
			$data['purchase_note'] = $note;
		}

		// Menu order.
		$menu_order = $product->get_menu_order();
		if ( 0 !== $menu_order ) {
			$data['menu_order'] = $menu_order;
		}

		// Cross-references as refs.
		$upsell_ids = $product->get_upsell_ids();
		if ( ! empty( $upsell_ids ) ) {
			$data['upsell_refs'] = $this->ids_to_refs( $upsell_ids );
		}
		$cross_sell_ids = $product->get_cross_sell_ids();
		if ( ! empty( $cross_sell_ids ) ) {
			$data['cross_sell_refs'] = $this->ids_to_refs( $cross_sell_ids );
		}

		// External.
		if ( $product instanceof \WC_Product_External ) {
			$data['external_url'] = $product->get_product_url();
			$data['button_text']  = $product->get_button_text();
		}

		// Grouped.
		if ( $product instanceof \WC_Product_Grouped ) {
			$children = $product->get_children();
			if ( ! empty( $children ) ) {
				$data['grouped_product_refs'] = $this->ids_to_refs( $children );
			}
		}

		// Categories.
		$cat_ids = $product->get_category_ids();
		if ( ! empty( $cat_ids ) ) {
			$data['category_slugs'] = $this->term_ids_to_slugs( $cat_ids, 'product_cat' );
		}

		// Tags.
		$tag_ids = $product->get_tag_ids();
		if ( ! empty( $tag_ids ) ) {
			$data['tag_slugs'] = $this->term_ids_to_slugs( $tag_ids, 'product_tag' );
		}

		// Images.
		$images = $this->export_images( $product );
		if ( ! empty( $images ) ) {
			$data['images'] = $images;
		}

		// Attributes.
		$attributes = $this->export_attributes( $product );
		if ( ! empty( $attributes ) ) {
			$data['attributes'] = $attributes;
		}

		// Default attributes.
		if ( $product instanceof \WC_Product_Variable ) {
			$defaults = $product->get_default_attributes();
			if ( ! empty( $defaults ) ) {
				$data['default_attributes'] = array();
				foreach ( $defaults as $name => $option ) {
					$data['default_attributes'][] = array(
						'name'   => $name,
						'option' => $option,
					);
				}
			}
		}

		// Variations (inline).
		if ( $product instanceof \WC_Product_Variable ) {
			$variations = $this->export_variations( $product );
			if ( ! empty( $variations ) ) {
				$data['variations'] = $variations;
			}
		}

		return $data;
	}

	/**
	 * Export product images as URL arrays.
	 *
	 * @param \WC_Product $product Product.
	 * @return array
	 */
	private function export_images( $product ) {
		$images   = array();
		$image_id = $product->get_image_id();

		if ( $image_id ) {
			$images[] = $this->attachment_to_image( $image_id );
		}

		$gallery_ids = $product->get_gallery_image_ids();
		foreach ( $gallery_ids as $gid ) {
			$images[] = $this->attachment_to_image( $gid );
		}

		return array_filter( $images );
	}

	/**
	 * Convert an attachment ID to image data.
	 *
	 * @param int $attachment_id Attachment ID.
	 * @return array|null
	 */
	private function attachment_to_image( $attachment_id ) {
		$url = wp_get_attachment_url( $attachment_id );
		if ( ! $url ) {
			return null;
		}

		$image = array( 'url' => $url );
		$alt   = get_post_meta( $attachment_id, '_wp_attachment_image_alt', true );
		if ( ! empty( $alt ) ) {
			$image['alt'] = $alt;
		}
		$post = get_post( $attachment_id );
		if ( $post && ! empty( $post->post_title ) ) {
			$image['name'] = $post->post_title;
		}

		return $image;
	}

	/**
	 * Export product attributes.
	 *
	 * @param \WC_Product $product Product.
	 * @return array
	 */
	private function export_attributes( $product ) {
		$attributes      = $product->get_attributes();
		$exported        = array();

		foreach ( $attributes as $attribute ) {
			if ( ! $attribute instanceof \WC_Product_Attribute ) {
				continue;
			}

			$attr_data = array(
				'name'      => $attribute->get_name(),
				'visible'   => $attribute->get_visible(),
				'variation' => $attribute->get_variation(),
			);

			if ( $attribute->is_taxonomy() ) {
				// Global attribute.
				$taxonomy   = $attribute->get_taxonomy();
				$attr_slug  = str_replace( 'pa_', '', $taxonomy );
				$attr_data['slug']   = $attr_slug;
				$attr_data['global'] = true;

				$term_ids = $attribute->get_options();
				$options  = array();
				foreach ( $term_ids as $term_id ) {
					$term = get_term( $term_id );
					if ( $term && ! is_wp_error( $term ) ) {
						$options[] = $term->name;
					}
				}
				$attr_data['options'] = $options;
			} else {
				// Custom attribute.
				$attr_data['global']  = false;
				$attr_data['options'] = $attribute->get_options();
			}

			$exported[] = $attr_data;
		}

		return $exported;
	}

	/**
	 * Export variations for a variable product.
	 *
	 * @param \WC_Product_Variable $product Parent product.
	 * @return array
	 */
	private function export_variations( $product ) {
		$variation_ids = $product->get_children();
		$variations    = array();

		foreach ( $variation_ids as $var_id ) {
			$variation = wc_get_product( $var_id );
			if ( ! $variation || ! $variation instanceof \WC_Product_Variation ) {
				continue;
			}

			$var_data = array();

			// Attributes.
			$attrs = $variation->get_attributes();
			if ( ! empty( $attrs ) ) {
				$var_data['attributes'] = array();
				foreach ( $attrs as $name => $option ) {
					$var_data['attributes'][] = array(
						'name'   => $name,
						'option' => $option,
					);
				}
			}

			$sku = $variation->get_sku();
			if ( ! empty( $sku ) ) {
				$var_data['sku'] = $sku;
			}

			if ( 'publish' !== $variation->get_status() ) {
				$var_data['status'] = $variation->get_status();
			}

			$regular = $variation->get_regular_price();
			if ( '' !== $regular ) {
				$var_data['regular_price'] = $regular;
			}
			$sale = $variation->get_sale_price();
			if ( '' !== $sale ) {
				$var_data['sale_price'] = $sale;
			}

			if ( $variation->is_virtual() ) {
				$var_data['virtual'] = true;
			}
			if ( $variation->is_downloadable() ) {
				$var_data['downloadable'] = true;
			}

			if ( $variation->get_manage_stock() ) {
				$var_data['manage_stock']   = true;
				$var_data['stock_quantity'] = $variation->get_stock_quantity();
			}
			if ( 'instock' !== $variation->get_stock_status() ) {
				$var_data['stock_status'] = $variation->get_stock_status();
			}

			$weight = $variation->get_weight();
			if ( ! empty( $weight ) ) {
				$var_data['weight'] = $weight;
			}

			// Variation image.
			$img_id = $variation->get_image_id();
			if ( $img_id ) {
				$img = $this->attachment_to_image( $img_id );
				if ( $img ) {
					$var_data['image'] = $img;
				}
			}

			$menu_order = $variation->get_menu_order();
			if ( 0 !== $menu_order ) {
				$var_data['menu_order'] = $menu_order;
			}

			$variations[] = $var_data;
		}

		return $variations;
	}

	/**
	 * Convert product IDs to ref strings.
	 *
	 * @param int[] $ids Product IDs.
	 * @return string[]
	 */
	private function ids_to_refs( $ids ) {
		$refs = array();
		foreach ( $ids as $id ) {
			if ( isset( $this->ref_map[ $id ] ) ) {
				$refs[] = $this->ref_map[ $id ];
			}
		}
		return $refs;
	}

	/**
	 * Convert term IDs to slugs.
	 *
	 * @param int[]  $ids      Term IDs.
	 * @param string $taxonomy Taxonomy.
	 * @return string[]
	 */
	private function term_ids_to_slugs( $ids, $taxonomy ) {
		$slugs = array();
		foreach ( $ids as $id ) {
			$term = get_term( $id, $taxonomy );
			if ( $term && ! is_wp_error( $term ) ) {
				$slugs[] = $term->slug;
			}
		}
		return $slugs;
	}
}
