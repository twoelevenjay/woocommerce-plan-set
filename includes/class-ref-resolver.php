<?php
/**
 * Maps ref strings to WordPress post/term IDs.
 *
 * @package PlanSet
 */

namespace PlanSet;

defined( 'ABSPATH' ) || exit;

/**
 * Two-pass ref resolution for cross-references between products.
 */
class Ref_Resolver {

	/**
	 * Map of ref string => WP post ID.
	 *
	 * @var array<string, int>
	 */
	private $refs = array();

	/**
	 * Deferred resolutions: post_id => [ meta_key => [ ref, ref, ... ] ].
	 *
	 * @var array<int, array<string, string[]>>
	 */
	private $deferred = array();

	/**
	 * Register a ref string with its corresponding post ID.
	 *
	 * @param string $ref     Ref string.
	 * @param int    $post_id WordPress post ID.
	 */
	public function register( $ref, $post_id ) {
		$this->refs[ $ref ] = $post_id;
	}

	/**
	 * Resolve a ref string to a post ID.
	 *
	 * @param string $ref Ref string.
	 * @return int|null Post ID or null if not found.
	 */
	public function resolve( $ref ) {
		return $this->refs[ $ref ] ?? null;
	}

	/**
	 * Resolve an array of ref strings to post IDs.
	 *
	 * @param string[] $refs Array of ref strings.
	 * @return int[] Array of resolved post IDs (unresolved refs omitted).
	 */
	public function resolve_many( $refs ) {
		$ids = array();
		foreach ( $refs as $ref ) {
			$id = $this->resolve( $ref );
			if ( null !== $id ) {
				$ids[] = $id;
			}
		}
		return $ids;
	}

	/**
	 * Store a deferred resolution to be processed in pass 2.
	 *
	 * @param int      $post_id  The product post ID that needs refs resolved.
	 * @param string   $meta_key The meta key to store resolved IDs in.
	 * @param string[] $refs     Array of ref strings.
	 */
	public function defer( $post_id, $meta_key, $refs ) {
		if ( empty( $refs ) ) {
			return;
		}
		$this->deferred[ $post_id ][ $meta_key ] = $refs;
	}

	/**
	 * Process all deferred resolutions (pass 2).
	 *
	 * Resolves refs to IDs and stores them as product meta.
	 *
	 * @return array{ resolved: int, unresolved: string[] }
	 */
	public function resolve_deferred() {
		$resolved_count = 0;
		$unresolved     = array();

		foreach ( $this->deferred as $post_id => $meta_entries ) {
			$product = wc_get_product( $post_id );
			if ( ! $product ) {
				continue;
			}

			foreach ( $meta_entries as $meta_key => $refs ) {
				$ids = array();
				foreach ( $refs as $ref ) {
					$id = $this->resolve( $ref );
					if ( null !== $id ) {
						$ids[] = $id;
						++$resolved_count;
					} else {
						$unresolved[] = $ref;
					}
				}

				if ( ! empty( $ids ) ) {
					switch ( $meta_key ) {
						case 'upsell_ids':
							$product->set_upsell_ids( $ids );
							break;
						case 'cross_sell_ids':
							$product->set_cross_sell_ids( $ids );
							break;
						case 'children':
							// Grouped products.
							$product->set_children( $ids );
							break;
					}
				}
			}

			$product->save();
		}

		return array(
			'resolved'   => $resolved_count,
			'unresolved' => array_unique( $unresolved ),
		);
	}

	/**
	 * Get all registered refs.
	 *
	 * @return array<string, int>
	 */
	public function get_all() {
		return $this->refs;
	}

	/**
	 * Check if there are deferred resolutions pending.
	 *
	 * @return bool
	 */
	public function has_deferred() {
		return ! empty( $this->deferred );
	}

	/**
	 * Get unresolved ref strings from the current registry.
	 *
	 * @param string[] $refs Refs to check.
	 * @return string[] Unresolved refs.
	 */
	public function get_unresolved( $refs ) {
		$unresolved = array();
		foreach ( $refs as $ref ) {
			if ( ! isset( $this->refs[ $ref ] ) ) {
				$unresolved[] = $ref;
			}
		}
		return $unresolved;
	}
}
