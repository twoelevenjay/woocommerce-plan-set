<?php
/**
 * Abstract base for all import steps.
 *
 * @package PlanSet\Import
 */

namespace PlanSet\Import;

defined( 'ABSPATH' ) || exit;

use PlanSet\Image_Handler;
use PlanSet\Ref_Resolver;
use PlanSet\Settings;

/**
 * Base class for import steps.
 */
abstract class Import_Step {

	/**
	 * Import mode: merge, replace, or create_only.
	 *
	 * @var string
	 */
	protected $mode;

	/**
	 * Image handler instance.
	 *
	 * @var Image_Handler
	 */
	protected $image_handler;

	/**
	 * Ref resolver instance.
	 *
	 * @var Ref_Resolver
	 */
	protected $ref_resolver;

	/**
	 * Import result collector.
	 *
	 * @var Import_Result
	 */
	protected $result;

	/**
	 * Constructor.
	 *
	 * @param string        $mode          Import mode.
	 * @param Image_Handler $image_handler Image handler.
	 * @param Ref_Resolver  $ref_resolver  Ref resolver.
	 * @param Import_Result $result        Result collector.
	 */
	public function __construct( $mode, Image_Handler $image_handler, Ref_Resolver $ref_resolver, Import_Result $result ) {
		$this->mode          = $mode;
		$this->image_handler = $image_handler;
		$this->ref_resolver  = $ref_resolver;
		$this->result        = $result;
	}

	/**
	 * Get the step name for display/logging.
	 *
	 * @return string
	 */
	abstract public function get_step_name();

	/**
	 * Process the step data.
	 *
	 * @param array $data Step data array.
	 */
	abstract public function process( $data );

	/**
	 * Check if this step should be skipped.
	 *
	 * @param array $step_data Raw step data from JSON.
	 * @return bool
	 */
	public function should_skip( $step_data ) {
		return false;
	}

	/**
	 * Find an existing term by slug in the given taxonomy.
	 *
	 * @param string $slug     Term slug.
	 * @param string $taxonomy Taxonomy name.
	 * @return \WP_Term|false
	 */
	protected function find_term_by_slug( $slug, $taxonomy ) {
		$term = get_term_by( 'slug', $slug, $taxonomy );
		return $term instanceof \WP_Term ? $term : false;
	}

	/**
	 * Find an existing product by slug.
	 *
	 * @param string $slug Product slug.
	 * @return \WC_Product|false
	 */
	protected function find_product_by_slug( $slug ) {
		$posts = get_posts( array(
			'post_type'   => 'product',
			'name'        => $slug,
			'numberposts' => 1,
			'post_status' => 'any',
		) );

		if ( empty( $posts ) ) {
			return false;
		}

		return wc_get_product( $posts[0]->ID );
	}

	/**
	 * Find an existing product by SKU.
	 *
	 * @param string $sku Product SKU.
	 * @return \WC_Product|false
	 */
	protected function find_product_by_sku( $sku ) {
		$product_id = wc_get_product_id_by_sku( $sku );
		if ( ! $product_id ) {
			return false;
		}
		return wc_get_product( $product_id );
	}

	/**
	 * Log a message.
	 *
	 * @param string $message Message.
	 * @param string $level   Log level.
	 */
	protected function log( $message, $level = 'info' ) {
		Settings::log( sprintf( '[%s] %s', $this->get_step_name(), $message ), $level );
	}
}
