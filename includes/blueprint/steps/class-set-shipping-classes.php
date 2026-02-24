<?php
/**
 * Blueprint Step: setShippingClasses.
 *
 * @package PlanSet\Blueprint\Steps
 */

namespace PlanSet\Blueprint\Steps;

defined( 'ABSPATH' ) || exit;

use Automattic\WooCommerce\Blueprint\Steps\Step;

/**
 * Blueprint step for shipping classes.
 */
class Set_Shipping_Classes extends Step {

	private $data;

	public function __construct( $data = array() ) {
		$this->data = $data;
	}

	public static function get_step_name(): string {
		return 'setShippingClasses';
	}

	public static function get_schema( int $version = 1 ): array {
		return array(
			'type'       => 'object',
			'properties' => array(
				'step'            => array( 'type' => 'string', 'const' => 'setShippingClasses' ),
				'shippingClasses' => array( 'type' => 'array' ),
			),
			'required'   => array( 'step', 'shippingClasses' ),
		);
	}

	public function prepare_json_array(): array {
		return $this->data;
	}
}
