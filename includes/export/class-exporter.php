<?php
/**
 * Export orchestrator: collects steps, assembles JSON.
 *
 * @package PlanSet\Export
 */

namespace PlanSet\Export;

defined( 'ABSPATH' ) || exit;

use PlanSet\Settings;

/**
 * Orchestrates the full export process.
 */
class Exporter {

	/**
	 * Type => handler class mapping.
	 *
	 * @var array<string, string>
	 */
	const TYPE_HANDLERS = array(
		'attributes'       => Export_Attributes::class,
		'shipping_classes' => Export_Shipping_Classes::class,
		'categories'       => Export_Categories::class,
		'tags'             => Export_Tags::class,
		'products'         => Export_Products::class,
		'reviews'          => Export_Reviews::class,
		'coupons'          => Export_Coupons::class,
	);

	/**
	 * Export order (matches import dependency order).
	 *
	 * @var string[]
	 */
	const TYPE_ORDER = array(
		'attributes',
		'shipping_classes',
		'categories',
		'tags',
		'products',
		'reviews',
		'coupons',
	);

	/**
	 * Run the export.
	 *
	 * @param string[] $types Content types to export. Empty = all.
	 * @return array Plan-set JSON data structure.
	 */
	public function export( $types = array() ) {
		if ( empty( $types ) ) {
			$types = self::TYPE_ORDER;
		}

		$steps = array();

		foreach ( self::TYPE_ORDER as $type ) {
			if ( ! in_array( $type, $types, true ) ) {
				continue;
			}
			if ( ! isset( self::TYPE_HANDLERS[ $type ] ) ) {
				continue;
			}

			$handler_class = self::TYPE_HANDLERS[ $type ];
			$handler       = new $handler_class();
			$step          = $handler->to_step();

			if ( null !== $step ) {
				$steps[] = $step;
			}
		}

		Settings::log( sprintf( '[Exporter] Exported %d steps for types: %s', count( $steps ), implode( ', ', $types ) ) );

		return array(
			'version' => '1.0.0',
			'name'    => get_bloginfo( 'name' ) . ' Plan Set',
			'steps'   => $steps,
		);
	}
}
