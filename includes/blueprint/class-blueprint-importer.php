<?php
/**
 * Blueprint importer: wraps Plan Set import classes.
 *
 * @package PlanSet\Blueprint
 */

namespace PlanSet\Blueprint;

defined( 'ABSPATH' ) || exit;

use Automattic\WooCommerce\Blueprint\StepProcessor;
use Automattic\WooCommerce\Blueprint\StepProcessorResult;
use PlanSet\Image_Handler;
use PlanSet\Import\Import_Result;
use PlanSet\Import\Import_Attributes;
use PlanSet\Import\Import_Shipping_Classes;
use PlanSet\Import\Import_Categories;
use PlanSet\Import\Import_Tags;
use PlanSet\Import\Import_Products;
use PlanSet\Import\Import_Reviews;
use PlanSet\Import\Import_Coupons;
use PlanSet\Ref_Resolver;
use PlanSet\Settings;

/**
 * Implements WC Blueprint StepProcessor interface.
 *
 * One instance per step type, processing plan-set steps via Blueprint's import system.
 */
class Blueprint_Importer implements StepProcessor {

	/**
	 * The Step class this processor handles.
	 *
	 * @var string
	 */
	private $step_class;

	/**
	 * Constructor.
	 *
	 * @param string $step_class Fully qualified Step class name.
	 */
	public function __construct( $step_class ) {
		$this->step_class = $step_class;
	}

	/**
	 * Process a Blueprint step.
	 *
	 * @param object $schema Step schema data (stdClass from JSON).
	 * @return StepProcessorResult
	 */
	public function process( $schema ): StepProcessorResult {
		$step_name = $this->step_class::get_step_name();
		$result    = StepProcessorResult::success( $step_name );

		$image_handler = new Image_Handler();
		$ref_resolver  = new Ref_Resolver();
		$import_result = new Import_Result();
		$mode          = Settings::get_import_mode();

		// Map step name to handler class and data key.
		$handler_map = array(
			'setProductAttributes' => array( Import_Attributes::class, 'attributes' ),
			'setShippingClasses'   => array( Import_Shipping_Classes::class, 'shippingClasses' ),
			'setProductCategories' => array( Import_Categories::class, 'categories' ),
			'setProductTags'       => array( Import_Tags::class, 'tags' ),
			'setProducts'          => array( Import_Products::class, 'products' ),
			'setProductReviews'    => array( Import_Reviews::class, 'reviews' ),
			'setCoupons'           => array( Import_Coupons::class, 'coupons' ),
		);

		if ( ! isset( $handler_map[ $step_name ] ) ) {
			$result->add_error( sprintf( 'Unknown Plan Set step: %s', $step_name ) );
			return $result;
		}

		list( $handler_class, $data_key ) = $handler_map[ $step_name ];

		// Convert stdClass to array.
		$data = json_decode( wp_json_encode( $schema ), true );
		$items = $data[ $data_key ] ?? array();

		if ( empty( $items ) ) {
			$result->add_info( sprintf( 'No items to import for step: %s', $step_name ) );
			return $result;
		}

		$handler = new $handler_class( $mode, $image_handler, $ref_resolver, $import_result );
		$handler->process( $items );

		// Transfer messages.
		$result_array = $import_result->to_array();
		foreach ( $result_array['messages'] ?? array() as $msg ) {
			if ( 'error' === $msg['level'] ) {
				$result->add_error( $msg['text'] );
			} elseif ( 'warning' === $msg['level'] ) {
				$result->add_warn( $msg['text'] );
			} else {
				$result->add_info( $msg['text'] );
			}
		}

		// Resolve deferred refs if this is the products step.
		if ( 'setProducts' === $step_name && $ref_resolver->has_deferred() ) {
			$ref_result = $ref_resolver->resolve_deferred();
			if ( ! empty( $ref_result['unresolved'] ) ) {
				$result->add_warn( sprintf( 'Unresolved refs: %s', implode( ', ', $ref_result['unresolved'] ) ) );
			}
		}

		return $result;
	}

	/**
	 * Get the Step class this processor handles.
	 *
	 * @return string
	 */
	public function get_step_class(): string {
		return $this->step_class;
	}

	/**
	 * Check user capabilities for import.
	 *
	 * @param object $schema Step schema data.
	 * @return bool
	 */
	public function check_step_capabilities( $schema ): bool {
		return current_user_can( 'manage_woocommerce' );
	}
}
