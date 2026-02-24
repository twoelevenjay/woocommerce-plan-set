<?php
/**
 * Blueprint Step: setProductAttributes.
 *
 * @package PlanSet\Blueprint\Steps
 */

namespace PlanSet\Blueprint\Steps;

defined( 'ABSPATH' ) || exit;

use Automattic\WooCommerce\Blueprint\Steps\Step;

/**
 * Blueprint step for product attributes.
 */
class Set_Product_Attributes extends Step {

	/**
	 * Step data.
	 *
	 * @var array
	 */
	private $data;

	/**
	 * Constructor.
	 *
	 * @param array $data Step data.
	 */
	public function __construct( $data = array() ) {
		$this->data = $data;
	}

	/**
	 * Get the step name.
	 *
	 * @return string
	 */
	public static function get_step_name(): string {
		return 'setProductAttributes';
	}

	/**
	 * Get the JSON schema.
	 *
	 * @param int $version Schema version.
	 * @return array
	 */
	public static function get_schema( int $version = 1 ): array {
		return array(
			'type'       => 'object',
			'properties' => array(
				'step'       => array( 'type' => 'string', 'const' => 'setProductAttributes' ),
				'attributes' => array( 'type' => 'array' ),
			),
			'required'   => array( 'step', 'attributes' ),
		);
	}

	/**
	 * Prepare the JSON array.
	 *
	 * @return array
	 */
	public function prepare_json_array(): array {
		return $this->data;
	}
}
