<?php
/**
 * WP-CLI commands for Plan Set.
 *
 * @package PlanSet\CLI
 */

namespace PlanSet\CLI;

defined( 'ABSPATH' ) || exit;

use PlanSet\Export\Exporter;
use PlanSet\Import\Importer;
use PlanSet\Schema_Validator;
use PlanSet\Settings;
use WP_CLI;

/**
 * Manage Plan Set imports and exports.
 *
 * ## EXAMPLES
 *
 *     wp planset import store-content.json
 *     wp planset export --types=products,categories --output=store.json
 *     wp planset validate store-content.json
 */
class CLI_Commands {

	/**
	 * Import a Plan Set JSON file.
	 *
	 * ## OPTIONS
	 *
	 * <file>
	 * : Path to the JSON file to import.
	 *
	 * [--mode=<mode>]
	 * : Import mode. Default from settings.
	 * ---
	 * default: merge
	 * options:
	 *   - merge
	 *   - replace
	 *   - create_only
	 * ---
	 *
	 * ## EXAMPLES
	 *
	 *     wp planset import products.json
	 *     wp planset import products.json --mode=replace
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Named arguments.
	 */
	public function import( $args, $assoc_args ) {
		$file = $args[0];

		if ( ! file_exists( $file ) ) {
			WP_CLI::error( sprintf( 'File not found: %s', $file ) );
		}

		$contents = file_get_contents( $file );
		$data     = json_decode( $contents, true );

		if ( null === $data ) {
			WP_CLI::error( 'Invalid JSON file.' );
		}

		// Validate schema.
		$validator = new Schema_Validator();
		$errors    = $validator->validate( $data );
		if ( ! empty( $errors ) ) {
			WP_CLI::error( "Schema validation failed:\n- " . implode( "\n- ", $errors ) );
		}

		$mode = $assoc_args['mode'] ?? Settings::get_import_mode();

		if ( 'replace' === $mode ) {
			WP_CLI::confirm( 'Replace mode will DELETE existing items before importing. Continue?' );
		}

		WP_CLI::log( sprintf( 'Importing %s in %s mode...', $file, $mode ) );

		$importer = new Importer();
		$result   = $importer->import( $data, $mode );
		$data     = $result->to_array();

		// Display results.
		if ( ! empty( $data['steps'] ) ) {
			$rows = array();
			foreach ( $data['steps'] as $step => $counts ) {
				$rows[] = array(
					'Step'    => $step,
					'Created' => $counts['created'],
					'Updated' => $counts['updated'],
					'Skipped' => $counts['skipped'],
					'Errors'  => $counts['errors'],
				);
			}
			WP_CLI\Utils\format_items( 'table', $rows, array( 'Step', 'Created', 'Updated', 'Skipped', 'Errors' ) );
		}

		// Display messages.
		if ( ! empty( $data['messages'] ) ) {
			foreach ( $data['messages'] as $msg ) {
				$level = $msg['level'] ?? 'info';
				$text  = $msg['text'] ?? '';
				if ( 'error' === $level ) {
					WP_CLI::warning( $text );
				} else {
					WP_CLI::log( $text );
				}
			}
		}

		if ( $result->total_errors() > 0 ) {
			WP_CLI::warning( sprintf( 'Import completed with %d errors.', $result->total_errors() ) );
		} else {
			WP_CLI::success( sprintf( 'Import complete. %d items created.', $result->total_created() ) );
		}
	}

	/**
	 * Export store content to a Plan Set JSON file.
	 *
	 * ## OPTIONS
	 *
	 * [--types=<types>]
	 * : Comma-separated content types. Default: all.
	 * ---
	 * default: all
	 * options:
	 *   - all
	 *   - attributes
	 *   - shipping_classes
	 *   - categories
	 *   - tags
	 *   - products
	 *   - reviews
	 *   - coupons
	 * ---
	 *
	 * [--output=<file>]
	 * : Output file path. Default: stdout.
	 *
	 * [--pretty]
	 * : Pretty-print the JSON output.
	 *
	 * ## EXAMPLES
	 *
	 *     wp planset export --output=store.json
	 *     wp planset export --types=products,categories --output=products.json --pretty
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Named arguments.
	 */
	public function export( $args, $assoc_args ) {
		$types_str = $assoc_args['types'] ?? 'all';
		$types     = 'all' === $types_str ? array() : array_map( 'trim', explode( ',', $types_str ) );
		$output    = $assoc_args['output'] ?? '';
		$pretty    = isset( $assoc_args['pretty'] );

		WP_CLI::log( 'Exporting store content...' );

		$exporter = new Exporter();
		$data     = $exporter->export( $types );

		$flags = $pretty ? JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE : JSON_UNESCAPED_SLASHES;
		$json  = wp_json_encode( $data, $flags );

		if ( ! empty( $output ) ) {
			$written = file_put_contents( $output, $json );
			if ( false === $written ) {
				WP_CLI::error( sprintf( 'Could not write to: %s', $output ) );
			}
			WP_CLI::success( sprintf( 'Exported to %s (%s)', $output, size_format( strlen( $json ) ) ) );
		} else {
			echo $json . "\n";
		}
	}

	/**
	 * Validate a Plan Set JSON file.
	 *
	 * ## OPTIONS
	 *
	 * <file>
	 * : Path to the JSON file to validate.
	 *
	 * ## EXAMPLES
	 *
	 *     wp planset validate store-content.json
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Named arguments.
	 */
	public function validate( $args, $assoc_args ) {
		$file = $args[0];

		if ( ! file_exists( $file ) ) {
			WP_CLI::error( sprintf( 'File not found: %s', $file ) );
		}

		$contents = file_get_contents( $file );
		$data     = json_decode( $contents, true );

		if ( null === $data ) {
			WP_CLI::error( 'Invalid JSON: ' . json_last_error_msg() );
		}

		$validator = new Schema_Validator();
		$errors    = $validator->validate( $data );

		if ( empty( $errors ) ) {
			$step_count = count( $data['steps'] ?? array() );
			$step_types = array();
			foreach ( $data['steps'] ?? array() as $step ) {
				$step_types[] = $step['step'] ?? 'unknown';
			}
			WP_CLI::success( sprintf(
				'Valid Plan Set file. Version: %s, Steps: %d (%s)',
				$data['version'] ?? 'unknown',
				$step_count,
				implode( ', ', $step_types )
			) );
		} else {
			WP_CLI::error( "Validation failed:\n- " . implode( "\n- ", $errors ) );
		}
	}
}
