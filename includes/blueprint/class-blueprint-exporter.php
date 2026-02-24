<?php
/**
 * Blueprint exporter: wraps Plan Set export classes.
 *
 * @package PlanSet\Blueprint
 */

namespace PlanSet\Blueprint;

defined( 'ABSPATH' ) || exit;

use Automattic\WooCommerce\Blueprint\Exporters\StepExporter;
use PlanSet\Export\Exporter;

/**
 * Implements WC Blueprint StepExporter interface.
 *
 * Exports all Plan Set content types as Blueprint steps.
 */
class Blueprint_Exporter implements StepExporter {

	/**
	 * Export Plan Set data as Blueprint Step objects.
	 *
	 * @return \Automattic\WooCommerce\Blueprint\Steps\Step[]
	 */
	public function export() {
		$exporter = new Exporter();
		$data     = $exporter->export();
		$steps    = array();

		foreach ( $data['steps'] ?? array() as $step_data ) {
			$step_name = $step_data['step'] ?? '';
			$step_obj  = $this->create_step_object( $step_name, $step_data );
			if ( $step_obj ) {
				$steps[] = $step_obj;
			}
		}

		return $steps;
	}

	/**
	 * Get the step name this exporter handles.
	 *
	 * Returns the first step name since Blueprint expects a single name,
	 * but we register multiple steps.
	 *
	 * @return string
	 */
	public function get_step_name() {
		return 'setProducts';
	}

	/**
	 * Check user capabilities.
	 *
	 * @return bool
	 */
	public function check_step_capabilities(): bool {
		return current_user_can( 'manage_woocommerce' );
	}

	/**
	 * Create a Blueprint Step object from plan-set step data.
	 *
	 * @param string $step_name Step name.
	 * @param array  $step_data Step data.
	 * @return \Automattic\WooCommerce\Blueprint\Steps\Step|null
	 */
	private function create_step_object( $step_name, $step_data ) {
		$class_map = array(
			'setProductAttributes' => Steps\Set_Product_Attributes::class,
			'setShippingClasses'   => Steps\Set_Shipping_Classes::class,
			'setProductCategories' => Steps\Set_Product_Categories::class,
			'setProductTags'       => Steps\Set_Product_Tags::class,
			'setProducts'          => Steps\Set_Products::class,
			'setProductReviews'    => Steps\Set_Product_Reviews::class,
			'setCoupons'           => Steps\Set_Coupons::class,
		);

		if ( ! isset( $class_map[ $step_name ] ) ) {
			return null;
		}

		$class = $class_map[ $step_name ];
		return new $class( $step_data );
	}
}
