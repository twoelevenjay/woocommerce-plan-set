<?php
/**
 * Admin page: Import, Export, Settings tabs.
 *
 * @package PlanSet\Admin
 */

namespace PlanSet\Admin;

defined( 'ABSPATH' ) || exit;

use PlanSet\Settings;
use PlanSet\Schema_Validator;
use PlanSet\Import\Importer;
use PlanSet\Export\Exporter;
use PlanSet\Progress_Tracker;

/**
 * WooCommerce submenu page with 3 tabs.
 */
class Admin_Page {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_init', array( Settings::class, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );

		// AJAX handlers.
		add_action( 'wp_ajax_ps_import', array( $this, 'handle_import' ) );
		add_action( 'wp_ajax_ps_import_progress', array( $this, 'handle_progress' ) );
		add_action( 'wp_ajax_ps_export', array( $this, 'handle_export' ) );
	}

	/**
	 * Add submenu under WooCommerce.
	 */
	public function add_menu() {
		add_submenu_page(
			'woocommerce',
			__( 'Plan Set', 'plan-set' ),
			__( 'Plan Set', 'plan-set' ),
			'manage_woocommerce',
			'plan-set',
			array( $this, 'render_page' )
		);
	}

	/**
	 * Enqueue admin assets on our page only.
	 *
	 * @param string $hook_suffix Current admin page.
	 */
	public function enqueue_assets( $hook_suffix ) {
		if ( 'woocommerce_page_plan-set' !== $hook_suffix ) {
			return;
		}

		wp_enqueue_style(
			'ps-admin',
			PS_PLUGIN_URL . 'admin/css/admin.css',
			array(),
			PS_VERSION
		);

		wp_enqueue_script(
			'ps-admin',
			PS_PLUGIN_URL . 'admin/js/admin.js',
			array( 'jquery' ),
			PS_VERSION,
			true
		);

		wp_localize_script( 'ps-admin', 'psAdmin', array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'ps_admin' ),
			'i18n'    => array(
				'importing'    => __( 'Importing...', 'plan-set' ),
				'exporting'    => __( 'Exporting...', 'plan-set' ),
				'complete'     => __( 'Complete!', 'plan-set' ),
				'error'        => __( 'An error occurred.', 'plan-set' ),
				'selectFile'   => __( 'Please select a file.', 'plan-set' ),
				'selectType'   => __( 'Please select at least one content type to export.', 'plan-set' ),
				'confirmReplace' => __( 'Replace mode will DELETE existing items before importing. Are you sure?', 'plan-set' ),
			),
		) );
	}

	/**
	 * Render the admin page.
	 */
	public function render_page() {
		$active_tab = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : 'import';
		?>
		<div class="wrap ps-wrap">
			<h1><?php esc_html_e( 'Plan Set for WooCommerce', 'plan-set' ); ?></h1>

			<nav class="nav-tab-wrapper">
				<a href="?page=plan-set&tab=import" class="nav-tab <?php echo 'import' === $active_tab ? 'nav-tab-active' : ''; ?>">
					<?php esc_html_e( 'Import', 'plan-set' ); ?>
				</a>
				<a href="?page=plan-set&tab=export" class="nav-tab <?php echo 'export' === $active_tab ? 'nav-tab-active' : ''; ?>">
					<?php esc_html_e( 'Export', 'plan-set' ); ?>
				</a>
				<a href="?page=plan-set&tab=settings" class="nav-tab <?php echo 'settings' === $active_tab ? 'nav-tab-active' : ''; ?>">
					<?php esc_html_e( 'Settings', 'plan-set' ); ?>
				</a>
			</nav>

			<div class="tab-content" style="margin-top: 20px;">
				<?php
				switch ( $active_tab ) {
					case 'export':
						include PS_PLUGIN_DIR . 'admin/views/export.php';
						break;
					case 'settings':
						$this->render_settings_tab();
						break;
					default:
						include PS_PLUGIN_DIR . 'admin/views/import.php';
						break;
				}
				?>
			</div>
		</div>
		<?php
	}

	/**
	 * Render the settings tab.
	 */
	private function render_settings_tab() {
		?>
		<form method="post" action="options.php">
			<?php settings_fields( 'ps_settings' ); ?>

			<table class="form-table">
				<tr>
					<th scope="row"><?php esc_html_e( 'Default Import Mode', 'plan-set' ); ?></th>
					<td>
						<select name="ps_import_mode">
							<option value="merge" <?php selected( Settings::get_import_mode(), 'merge' ); ?>>
								<?php esc_html_e( 'Merge (update existing, create new)', 'plan-set' ); ?>
							</option>
							<option value="replace" <?php selected( Settings::get_import_mode(), 'replace' ); ?>>
								<?php esc_html_e( 'Replace (delete existing, then import)', 'plan-set' ); ?>
							</option>
							<option value="create_only" <?php selected( Settings::get_import_mode(), 'create_only' ); ?>>
								<?php esc_html_e( 'Create Only (skip existing)', 'plan-set' ); ?>
							</option>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Batch Size', 'plan-set' ); ?></th>
					<td>
						<input type="number" name="ps_batch_size" value="<?php echo esc_attr( Settings::get_batch_size() ); ?>" min="10" max="500" class="small-text" />
						<p class="description"><?php esc_html_e( 'Number of items to process per batch. Lower values use less memory.', 'plan-set' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Debug Logging', 'plan-set' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="ps_enable_logging" value="yes" <?php checked( Settings::is_logging_enabled() ); ?> />
							<?php esc_html_e( 'Log import/export operations to WooCommerce logs.', 'plan-set' ); ?>
						</label>
					</td>
				</tr>
			</table>

			<?php submit_button(); ?>
		</form>
		<?php
	}

	/**
	 * AJAX handler: import a plan-set JSON file.
	 */
	public function handle_import() {
		check_ajax_referer( 'ps_admin', 'nonce' );

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized.', 'plan-set' ) ) );
		}

		if ( empty( $_FILES['file'] ) || UPLOAD_ERR_OK !== $_FILES['file']['error'] ) {
			wp_send_json_error( array( 'message' => __( 'File upload failed.', 'plan-set' ) ) );
		}

		$file_path = $_FILES['file']['tmp_name'];
		$contents  = file_get_contents( $file_path );
		$data      = json_decode( $contents, true );

		if ( null === $data ) {
			wp_send_json_error( array( 'message' => __( 'Invalid JSON file.', 'plan-set' ) ) );
		}

		// Validate against schema.
		$validator = new Schema_Validator();
		$errors    = $validator->validate( $data );
		if ( ! empty( $errors ) ) {
			wp_send_json_error( array(
				'message' => __( 'Schema validation failed.', 'plan-set' ),
				'errors'  => $errors,
			) );
		}

		$mode     = isset( $_POST['mode'] ) ? sanitize_key( $_POST['mode'] ) : Settings::get_import_mode();
		$importer = new Importer();
		$result   = $importer->import( $data, $mode );

		wp_send_json_success( $result->to_array() );
	}

	/**
	 * AJAX handler: get import progress.
	 */
	public function handle_progress() {
		check_ajax_referer( 'ps_admin', 'nonce' );

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized.', 'plan-set' ) ) );
		}

		$tracker = new Progress_Tracker();
		wp_send_json_success( $tracker->get_progress() );
	}

	/**
	 * AJAX handler: export store content.
	 */
	public function handle_export() {
		check_ajax_referer( 'ps_admin', 'nonce' );

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized.', 'plan-set' ) ) );
		}

		$types    = isset( $_POST['types'] ) ? array_map( 'sanitize_key', (array) $_POST['types'] ) : array();
		$exporter = new Exporter();
		$json     = $exporter->export( $types );

		wp_send_json_success( array( 'data' => $json ) );
	}
}
