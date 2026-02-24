<?php
/**
 * Export tab view.
 *
 * @package PlanSet\Admin
 */

defined( 'ABSPATH' ) || exit;
?>

<div class="ps-export-tab">
	<h2><?php esc_html_e( 'Export Plan Set', 'plan-set' ); ?></h2>
	<p><?php esc_html_e( 'Select the content types to include in the export file.', 'plan-set' ); ?></p>

	<form id="ps-export-form">
		<table class="form-table">
			<tr>
				<th scope="row"><?php esc_html_e( 'Content Types', 'plan-set' ); ?></th>
				<td>
					<fieldset>
						<label><input type="checkbox" name="types[]" value="attributes" checked /> <?php esc_html_e( 'Product Attributes', 'plan-set' ); ?></label><br />
						<label><input type="checkbox" name="types[]" value="shipping_classes" checked /> <?php esc_html_e( 'Shipping Classes', 'plan-set' ); ?></label><br />
						<label><input type="checkbox" name="types[]" value="categories" checked /> <?php esc_html_e( 'Product Categories', 'plan-set' ); ?></label><br />
						<label><input type="checkbox" name="types[]" value="tags" checked /> <?php esc_html_e( 'Product Tags', 'plan-set' ); ?></label><br />
						<label><input type="checkbox" name="types[]" value="products" checked /> <?php esc_html_e( 'Products', 'plan-set' ); ?></label><br />
						<label><input type="checkbox" name="types[]" value="reviews" /> <?php esc_html_e( 'Product Reviews', 'plan-set' ); ?></label><br />
						<label><input type="checkbox" name="types[]" value="coupons" /> <?php esc_html_e( 'Coupons', 'plan-set' ); ?></label>
					</fieldset>
				</td>
			</tr>
		</table>

		<p class="submit">
			<button type="submit" class="button button-primary" id="ps-export-btn">
				<?php esc_html_e( 'Export', 'plan-set' ); ?>
			</button>
		</p>
	</form>

	<div id="ps-export-results" class="ps-results" style="display: none;">
		<h3><?php esc_html_e( 'Export Complete', 'plan-set' ); ?></h3>
		<div class="ps-results-body"></div>
	</div>
</div>
