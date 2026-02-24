<?php
/**
 * Import tab view.
 *
 * @package PlanSet\Admin
 */

defined( 'ABSPATH' ) || exit;

use PlanSet\Settings;
?>

<div class="ps-import-tab">
	<h2><?php esc_html_e( 'Import Plan Set', 'plan-set' ); ?></h2>
	<p><?php esc_html_e( 'Upload a Plan Set JSON file to import products, categories, attributes, and other store content.', 'plan-set' ); ?></p>

	<form id="ps-import-form" enctype="multipart/form-data">
		<table class="form-table">
			<tr>
				<th scope="row"><label for="ps-import-file"><?php esc_html_e( 'JSON File', 'plan-set' ); ?></label></th>
				<td>
					<input type="file" id="ps-import-file" name="file" accept=".json,application/json" />
					<p class="description"><?php esc_html_e( 'Select a .json file in Plan Set format.', 'plan-set' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="ps-import-mode"><?php esc_html_e( 'Import Mode', 'plan-set' ); ?></label></th>
				<td>
					<select id="ps-import-mode" name="mode">
						<option value="merge" <?php selected( Settings::get_import_mode(), 'merge' ); ?>>
							<?php esc_html_e( 'Merge — Update existing, create new, leave unmatched alone', 'plan-set' ); ?>
						</option>
						<option value="replace" <?php selected( Settings::get_import_mode(), 'replace' ); ?>>
							<?php esc_html_e( 'Replace — Delete all existing items, then import', 'plan-set' ); ?>
						</option>
						<option value="create_only" <?php selected( Settings::get_import_mode(), 'create_only' ); ?>>
							<?php esc_html_e( 'Create Only — Skip anything that matches existing entries', 'plan-set' ); ?>
						</option>
					</select>
				</td>
			</tr>
		</table>

		<p class="submit">
			<button type="submit" class="button button-primary" id="ps-import-btn">
				<?php esc_html_e( 'Import', 'plan-set' ); ?>
			</button>
		</p>
	</form>

	<?php include PS_PLUGIN_DIR . 'admin/views/progress.php'; ?>

	<div id="ps-import-results" class="ps-results" style="display: none;">
		<h3><?php esc_html_e( 'Import Results', 'plan-set' ); ?></h3>
		<div class="ps-results-body"></div>
	</div>
</div>
