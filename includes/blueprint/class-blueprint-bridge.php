<?php
/**
 * Blueprint integration bridge.
 *
 * Detects WooCommerce Blueprint and registers Plan Set exporters/importers.
 *
 * @package PlanSet\Blueprint
 */

namespace PlanSet\Blueprint;

defined( 'ABSPATH' ) || exit;

/**
 * Hooks into Blueprint's filter system to register Plan Set steps.
 */
class Blueprint_Bridge {

	/**
	 * Constructor — register hooks.
	 */
	public function __construct() {
		add_filter( 'wooblueprint_exporters', array( $this, 'register_exporters' ) );
		add_filter( 'wooblueprint_importers', array( $this, 'register_importers' ) );
	}

	/**
	 * Register Plan Set exporters with Blueprint.
	 *
	 * @param array $exporters Existing exporters.
	 * @return array
	 */
	public function register_exporters( $exporters ) {
		$exporters[] = new Blueprint_Exporter();
		return $exporters;
	}

	/**
	 * Register Plan Set importers/processors with Blueprint.
	 *
	 * @param array $importers Existing importers.
	 * @return array
	 */
	public function register_importers( $importers ) {
		$importers[] = new Blueprint_Importer( Steps\Set_Product_Attributes::class );
		$importers[] = new Blueprint_Importer( Steps\Set_Shipping_Classes::class );
		$importers[] = new Blueprint_Importer( Steps\Set_Product_Categories::class );
		$importers[] = new Blueprint_Importer( Steps\Set_Product_Tags::class );
		$importers[] = new Blueprint_Importer( Steps\Set_Products::class );
		$importers[] = new Blueprint_Importer( Steps\Set_Product_Reviews::class );
		$importers[] = new Blueprint_Importer( Steps\Set_Coupons::class );
		return $importers;
	}
}
