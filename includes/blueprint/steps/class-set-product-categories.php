<?php
/**
 * Blueprint Step: setProductCategories.
 *
 * @package PlanSet\Blueprint\Steps
 */

namespace PlanSet\Blueprint\Steps;

defined( 'ABSPATH' ) || exit;

use Automattic\WooCommerce\Blueprint\Steps\Step;

/**
 * Blueprint step for product categories.
 */
class Set_Product_Categories extends Step {

	private $data;

	public function __construct( $data = array() ) {
		$this->data = $data;
	}

	public static function get_step_name(): string {
		return 'setProductCategories';
	}

	public static function get_schema( int $version = 1 ): array {
		return array(
			'type'       => 'object',
			'properties' => array(
				'step'       => array( 'type' => 'string', 'const' => 'setProductCategories' ),
				'categories' => array( 'type' => 'array' ),
			),
			'required'   => array( 'step', 'categories' ),
		);
	}

	public function prepare_json_array(): array {
		return $this->data;
	}
}
