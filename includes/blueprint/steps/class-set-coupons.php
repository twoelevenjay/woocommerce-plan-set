<?php
/**
 * Blueprint Step: setCoupons.
 *
 * @package PlanSet\Blueprint\Steps
 */

namespace PlanSet\Blueprint\Steps;

defined( 'ABSPATH' ) || exit;

use Automattic\WooCommerce\Blueprint\Steps\Step;

/**
 * Blueprint step for coupons.
 */
class Set_Coupons extends Step {

	private $data;

	public function __construct( $data = array() ) {
		$this->data = $data;
	}

	public static function get_step_name(): string {
		return 'setCoupons';
	}

	public static function get_schema( int $version = 1 ): array {
		return array(
			'type'       => 'object',
			'properties' => array(
				'step'    => array( 'type' => 'string', 'const' => 'setCoupons' ),
				'coupons' => array( 'type' => 'array' ),
			),
			'required'   => array( 'step', 'coupons' ),
		);
	}

	public function prepare_json_array(): array {
		return $this->data;
	}
}
