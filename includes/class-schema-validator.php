<?php
/**
 * JSON schema validation for plan-set files.
 *
 * @package PlanSet
 */

namespace PlanSet;

defined( 'ABSPATH' ) || exit;

/**
 * Validates plan-set JSON data against structural requirements.
 *
 * Uses a lightweight PHP validation approach rather than a full JSON Schema
 * library to keep dependencies at zero.
 */
class Schema_Validator {

	/**
	 * Valid step names.
	 *
	 * @var string[]
	 */
	const VALID_STEPS = array(
		'setProductAttributes',
		'setShippingClasses',
		'setProductCategories',
		'setProductTags',
		'setProducts',
		'setProductReviews',
		'setCoupons',
	);

	/**
	 * Step name => required data key mapping.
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
	 * Validate a plan-set data array.
	 *
	 * @param array $data Decoded JSON data.
	 * @return string[] Array of error messages. Empty if valid.
	 */
	public function validate( $data ) {
		$errors = array();

		if ( ! is_array( $data ) ) {
			return array( __( 'Data must be a JSON object.', 'plan-set' ) );
		}

		// Check version.
		if ( empty( $data['version'] ) ) {
			$errors[] = __( 'Missing required field: version.', 'plan-set' );
		} elseif ( '1.0.0' !== $data['version'] ) {
			$errors[] = sprintf(
				/* translators: %s: version string */
				__( 'Unsupported version: %s. Expected 1.0.0.', 'plan-set' ),
				$data['version']
			);
		}

		// Check steps.
		if ( ! isset( $data['steps'] ) || ! is_array( $data['steps'] ) ) {
			$errors[] = __( 'Missing required field: steps (must be an array).', 'plan-set' );
			return $errors;
		}

		if ( empty( $data['steps'] ) ) {
			$errors[] = __( 'Steps array is empty.', 'plan-set' );
			return $errors;
		}

		foreach ( $data['steps'] as $index => $step ) {
			$step_errors = $this->validate_step( $step, $index );
			$errors      = array_merge( $errors, $step_errors );
		}

		return $errors;
	}

	/**
	 * Validate a single step.
	 *
	 * @param mixed $step  Step data.
	 * @param int   $index Step index.
	 * @return string[] Errors.
	 */
	private function validate_step( $step, $index ) {
		$errors = array();
		$prefix = sprintf( 'Step %d: ', $index + 1 );

		if ( ! is_array( $step ) ) {
			return array( $prefix . __( 'Must be an object.', 'plan-set' ) );
		}

		if ( empty( $step['step'] ) ) {
			return array( $prefix . __( 'Missing required field: step.', 'plan-set' ) );
		}

		$step_name = $step['step'];
		if ( ! in_array( $step_name, self::VALID_STEPS, true ) ) {
			return array( $prefix . sprintf(
				/* translators: %s: step name */
				__( 'Unknown step type: %s.', 'plan-set' ),
				$step_name
			) );
		}

		// Check that the step has its required data key.
		$data_key = self::STEP_DATA_KEYS[ $step_name ];
		if ( ! isset( $step[ $data_key ] ) || ! is_array( $step[ $data_key ] ) ) {
			$errors[] = $prefix . sprintf(
				/* translators: %s: data key name */
				__( 'Missing or invalid required field: %s.', 'plan-set' ),
				$data_key
			);
			return $errors;
		}

		// Validate individual items.
		foreach ( $step[ $data_key ] as $item_index => $item ) {
			$item_errors = $this->validate_step_item( $step_name, $item, $item_index );
			foreach ( $item_errors as $err ) {
				$errors[] = $prefix . $err;
			}
		}

		return $errors;
	}

	/**
	 * Validate a single item within a step.
	 *
	 * @param string $step_name Step type.
	 * @param mixed  $item      Item data.
	 * @param int    $index     Item index.
	 * @return string[] Errors.
	 */
	private function validate_step_item( $step_name, $item, $index ) {
		$errors = array();
		$prefix = sprintf( 'Item %d: ', $index + 1 );

		if ( ! is_array( $item ) ) {
			return array( $prefix . __( 'Must be an object.', 'plan-set' ) );
		}

		switch ( $step_name ) {
			case 'setProductAttributes':
				if ( empty( $item['name'] ) ) {
					$errors[] = $prefix . __( 'Attribute missing required field: name.', 'plan-set' );
				}
				if ( empty( $item['slug'] ) ) {
					$errors[] = $prefix . __( 'Attribute missing required field: slug.', 'plan-set' );
				}
				break;

			case 'setShippingClasses':
				if ( empty( $item['name'] ) ) {
					$errors[] = $prefix . __( 'Shipping class missing required field: name.', 'plan-set' );
				}
				if ( empty( $item['slug'] ) ) {
					$errors[] = $prefix . __( 'Shipping class missing required field: slug.', 'plan-set' );
				}
				break;

			case 'setProductCategories':
				if ( empty( $item['name'] ) ) {
					$errors[] = $prefix . __( 'Category missing required field: name.', 'plan-set' );
				}
				if ( empty( $item['slug'] ) ) {
					$errors[] = $prefix . __( 'Category missing required field: slug.', 'plan-set' );
				}
				break;

			case 'setProductTags':
				if ( empty( $item['name'] ) ) {
					$errors[] = $prefix . __( 'Tag missing required field: name.', 'plan-set' );
				}
				if ( empty( $item['slug'] ) ) {
					$errors[] = $prefix . __( 'Tag missing required field: slug.', 'plan-set' );
				}
				break;

			case 'setProducts':
				if ( empty( $item['name'] ) ) {
					$errors[] = $prefix . __( 'Product missing required field: name.', 'plan-set' );
				}
				break;

			case 'setProductReviews':
				if ( empty( $item['reviewer'] ) ) {
					$errors[] = $prefix . __( 'Review missing required field: reviewer.', 'plan-set' );
				}
				if ( empty( $item['review'] ) ) {
					$errors[] = $prefix . __( 'Review missing required field: review.', 'plan-set' );
				}
				if ( ! isset( $item['rating'] ) || ! is_numeric( $item['rating'] ) ) {
					$errors[] = $prefix . __( 'Review missing required field: rating (must be numeric).', 'plan-set' );
				}
				break;

			case 'setCoupons':
				if ( empty( $item['code'] ) ) {
					$errors[] = $prefix . __( 'Coupon missing required field: code.', 'plan-set' );
				}
				if ( ! isset( $item['amount'] ) ) {
					$errors[] = $prefix . __( 'Coupon missing required field: amount.', 'plan-set' );
				}
				if ( empty( $item['discount_type'] ) ) {
					$errors[] = $prefix . __( 'Coupon missing required field: discount_type.', 'plan-set' );
				}
				break;
		}

		return $errors;
	}
}
