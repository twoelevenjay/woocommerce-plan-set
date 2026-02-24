<?php
/**
 * Progress bar partial.
 *
 * @package PlanSet\Admin
 */

defined( 'ABSPATH' ) || exit;
?>

<div id="ps-progress" class="ps-progress" style="display: none;">
	<div class="ps-progress-header">
		<span class="ps-progress-label"></span>
		<span class="ps-progress-percent">0%</span>
	</div>
	<div class="ps-progress-bar-wrap">
		<div class="ps-progress-bar" style="width: 0%;"></div>
	</div>
	<div class="ps-progress-steps"></div>
	<div class="ps-progress-messages"></div>
</div>
