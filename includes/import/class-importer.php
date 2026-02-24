<?php
/**
 * Import orchestrator: step ordering, two-pass ref resolution.
 *
 * @package PlanSet\Import
 */

namespace PlanSet\Import;

defined( 'ABSPATH' ) || exit;

use PlanSet\Image_Handler;
use PlanSet\Progress_Tracker;
use PlanSet\Ref_Resolver;
use PlanSet\Settings;

/**
 * Orchestrates the full import process.
 */
class Importer {

	/**
	 * Step ordering by dependency.
	 *
	 * @var string[]
	 */
	const STEP_ORDER = array(
		'setProductAttributes',
		'setShippingClasses',
		'setProductCategories',
		'setProductTags',
		'setProducts',
		'setProductReviews',
		'setCoupons',
	);

	/**
	 * Step name => handler class mapping.
	 *
	 * @var array<string, string>
	 */
	const STEP_HANDLERS = array(
		'setProductAttributes' => Import_Attributes::class,
		'setShippingClasses'   => Import_Shipping_Classes::class,
		'setProductCategories' => Import_Categories::class,
		'setProductTags'       => Import_Tags::class,
		'setProducts'          => Import_Products::class,
		'setProductReviews'    => Import_Reviews::class,
		'setCoupons'           => Import_Coupons::class,
	);

	/**
	 * Step name => data key mapping.
	 *
	 * @var array<string, string>
	 */
	const STEP_DATA_KEYS = array(
		'setProductAttributes' => 'attributes',
		'setShippingClasses'   => 'shippingClasses',
		'setProductCategories' => 'categories',
		'setProductTags'       => 'tags',
		'setProducts'          => 'products',
		'setProductReviews'    => 'reviews',
		'setCoupons'           => 'coupons',
	);

	/**
	 * Run the import.
	 *
	 * @param array  $data Plan-set data.
	 * @param string $mode Import mode: merge, replace, create_only.
	 * @return Import_Result
	 */
	public function import( $data, $mode = 'merge' ) {
		$image_handler = new Image_Handler();
		$ref_resolver  = new Ref_Resolver();
		$result        = new Import_Result();
		$tracker       = new Progress_Tracker();

		// Reorder steps by dependency.
		$ordered_steps = $this->reorder_steps( $data['steps'] ?? array() );

		// Initialize progress.
		$step_labels = array();
		foreach ( $ordered_steps as $step_data ) {
			$step_labels[] = $this->get_step_label( $step_data['step'] );
		}
		if ( $ref_resolver ) {
			$step_labels[] = __( 'Resolving cross-references', 'plan-set' );
		}
		$tracker->start( $step_labels );

		// Pass 1: Process all steps.
		foreach ( $ordered_steps as $step_index => $step_data ) {
			$step_name = $step_data['step'];
			$tracker->set_step_active( $step_index );

			if ( ! isset( self::STEP_HANDLERS[ $step_name ] ) ) {
				$result->message(
					sprintf( __( 'Unknown step type: %s, skipping.', 'plan-set' ), $step_name ),
					'warning'
				);
				$tracker->set_step_done( $step_index );
				continue;
			}

			$handler_class = self::STEP_HANDLERS[ $step_name ];
			$handler       = new $handler_class( $mode, $image_handler, $ref_resolver, $result );
			$data_key      = self::STEP_DATA_KEYS[ $step_name ];

			$this->log( sprintf( 'Processing step: %s (%d items)', $step_name, count( $step_data[ $data_key ] ?? array() ) ) );
			$tracker->add_message(
				sprintf( __( 'Processing %s...', 'plan-set' ), $this->get_step_label( $step_name ) )
			);

			$handler->process( $step_data[ $data_key ] ?? array() );

			$tracker->set_step_done( $step_index );

			// Flush caches periodically to prevent memory bloat.
			if ( function_exists( 'wp_cache_flush' ) ) {
				wp_cache_flush();
			}
		}

		// Pass 2: Resolve cross-references (upsells, cross-sells, grouped).
		if ( $ref_resolver->has_deferred() ) {
			$ref_step_index = count( $ordered_steps );
			$tracker->set_step_active( $ref_step_index );
			$tracker->add_message( __( 'Resolving product cross-references...', 'plan-set' ) );

			$ref_result = $ref_resolver->resolve_deferred();

			if ( ! empty( $ref_result['unresolved'] ) ) {
				$result->message(
					sprintf(
						__( 'Unresolved refs: %s', 'plan-set' ),
						implode( ', ', $ref_result['unresolved'] )
					),
					'warning'
				);
			}

			$result->message(
				sprintf(
					__( 'Resolved %d cross-references.', 'plan-set' ),
					$ref_result['resolved']
				)
			);

			$tracker->set_step_done( $ref_step_index );
		}

		$tracker->set_percent( 100 );
		$tracker->add_message( __( 'Import complete.', 'plan-set' ) );

		$this->log( sprintf(
			'Import complete: %d created, %d errors',
			$result->total_created(),
			$result->total_errors()
		) );

		return $result;
	}

	/**
	 * Reorder steps according to dependency order.
	 *
	 * @param array $steps Raw steps from JSON.
	 * @return array Reordered steps.
	 */
	private function reorder_steps( $steps ) {
		$indexed = array();
		foreach ( $steps as $step ) {
			$name = $step['step'] ?? '';
			$indexed[ $name ] = $step;
		}

		$ordered = array();
		foreach ( self::STEP_ORDER as $step_name ) {
			if ( isset( $indexed[ $step_name ] ) ) {
				$ordered[] = $indexed[ $step_name ];
			}
		}

		// Append any unknown steps at the end.
		foreach ( $steps as $step ) {
			$name = $step['step'] ?? '';
			if ( ! in_array( $name, self::STEP_ORDER, true ) ) {
				$ordered[] = $step;
			}
		}

		return $ordered;
	}

	/**
	 * Get a human-readable label for a step.
	 *
	 * @param string $step_name Step name.
	 * @return string
	 */
	private function get_step_label( $step_name ) {
		$labels = array(
			'setProductAttributes' => __( 'Product Attributes', 'plan-set' ),
			'setShippingClasses'   => __( 'Shipping Classes', 'plan-set' ),
			'setProductCategories' => __( 'Product Categories', 'plan-set' ),
			'setProductTags'       => __( 'Product Tags', 'plan-set' ),
			'setProducts'          => __( 'Products', 'plan-set' ),
			'setProductReviews'    => __( 'Product Reviews', 'plan-set' ),
			'setCoupons'           => __( 'Coupons', 'plan-set' ),
		);

		return $labels[ $step_name ] ?? $step_name;
	}

	/**
	 * Log a message.
	 *
	 * @param string $message Message.
	 * @param string $level   Level.
	 */
	private function log( $message, $level = 'info' ) {
		Settings::log( '[Importer] ' . $message, $level );
	}
}
