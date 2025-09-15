<?php
/**
 * Admin registration class.
 *
 * @package Clenex
 */

namespace Clenex\Admin;

use \WP_Admin_Bar;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Automattic\Jetpack\Assets;

/**
 * Class RegisterAdmin
 */
class RegisterAdmin {
	/**
	 * Class constructor.
	 */
	public function __construct() {
		// Register Admin Dashboard.
		add_action( 'admin_menu', array( $this, 'register_admin_dashboard' ) );

		// Handles Admin Bar menu setup and actions.
		$this->setup_admin_bar_menu();
	}

	/**
	 * Register admin dashboard.
	 */
	public function register_admin_dashboard() {
		$primary_slug = CLENEX_SLUG;

		$dashboard_page_suffix = add_menu_page(
			_x( 'Clenex Dashboard', 'Page title', 'clenex' ),
			_x( 'Clenex', 'Menu title', 'clenex' ),
			'manage_options',
			$primary_slug,
			array( $this, 'plugin_dashboard_page' ),
			CLENEX_URL . '/assets/img/icon.svg',
			30
		);

		// Register dashboard hooks.
		add_action( 'load-' . $dashboard_page_suffix, array( $this, 'dashboard_admin_init' ) );

		// Register dashboard submenu nav item.
		add_submenu_page( $primary_slug, 'Clenex Dashboard', 'Dashboard', 'manage_options', $primary_slug . '#/dashboard', '__return_null' );

		// Remove duplicate menu hack.
		// Note: It needs to go after the above add_submenu_page call.
		remove_submenu_page( $primary_slug, $primary_slug );

		// Removed Getting Started, Changelog, and Settings submenu items
	}

	/**
	 * Initialize the Dashboard admin resources.
	 */
	public function dashboard_admin_init() {
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_dashboard_admin_scripts' ) );
	}

	/**
	 * Enqueue plugin admin scripts and styles.
	 */
	public function enqueue_dashboard_admin_scripts() {
		$prefix = CLENEX_SLUG;

		Assets::register_script(
			$prefix . '-dashboard',
			'build/dashboard/index.js',
			CLENEX_ROOT_FILE,
			array(
				'in_footer'  => true,
				'textdomain' => 'clenex',
			)
		);

		// Enqueue app script.
		Assets::enqueue_script( $prefix . '-dashboard' );
		// Initial JS state.
		wp_add_inline_script( $prefix . '-dashboard', $this->render_dashboard_initial_state(), 'before' );
	}

	/**
	 * Render the initial state into a JavaScript variable.
	 *
	 * @return string
	 */
	public function render_dashboard_initial_state() {
		// Get the initial state data
		$initial_state = $this->initial_dashboard_state();
		
		// Encode the data as JSON
		$json_data = wp_json_encode($initial_state);
		
		// Check for JSON encoding errors
		if (false === $json_data) {
			// Provide a safe fallback if JSON encoding fails
			$json_data = wp_json_encode(array('error' => true));
			
			// If even this fails, provide an empty object as last resort
			if (false === $json_data) {
				$json_data = '{}';
			}
		}
		
		// Escape the JSON data for use in JavaScript
		// Using wp_json_encode already handles basic escaping, but we need to make it safe for <script> contexts
		// 1. URL encode the JSON string to escape any problematic characters
		// 2. Use esc_js to make it safe for JavaScript contexts
		$escaped_json = esc_js(rawurlencode($json_data));
		
		// Return the JavaScript code with properly escaped data
		return 'var clenexPluginState=JSON.parse(decodeURIComponent("' . $escaped_json . '"));';
	}

	/**
	 * Get the initial state data for hydrating the React UI.
	 *
	 * @return array
	 */
	public function initial_dashboard_state() {
		// Sanitize all data before adding it to the state
		// Even though we're using constants, it's a good practice to sanitize everything
		// This follows the principle of "defense in depth"
		return array(
			'apiRoute'     => sanitize_text_field(CLENEX_SLUG . '/v1'),
			'assetsURL'    => esc_url_raw(CLENEX_URL . '/assets'),
			// You can also replace this changelog URL to something else so that it loads from one source and stays up-to-date always.
			'changelogURL' => esc_url_raw(CLENEX_URL . '/changelog.json?ver=' . 
				( file_exists( CLENEX_DIR . '/changelog.json' ) ? 
					intval(filemtime( CLENEX_DIR . '/changelog.json' )) : 
					sanitize_text_field(CLENEX_VERSION) )
			),
			'version'      => sanitize_text_field(CLENEX_VERSION),
		);
	}

	/**
	 * Plugin Dashboard page.
	 */
	public function plugin_dashboard_page() {
		?>
			<div id="clenex-dashboard-root"></div>
		<?php
	}

	/**
	 * Sets up admin bar and related functions.
	 *
	 * @return void
	 */
	public function setup_admin_bar_menu() {

		// Register admin bar menu.
		// Priority level is 1000 intentionally so that it shows up.
		add_action( 'admin_bar_menu', array( $this, 'register_admin_bar_menu' ), 1000 );

		// AJAX action handler for flushing permalinks.
		$action_key = CLENEX_SLUG . '_flush_rules';
		add_action( 'wp_ajax_' . $action_key, array( $this, 'process_permalinks_flush' ) );
	}

	/**
	 * Register admin bar menu.
	 *
	 * @param WP_Admin_Bar $admin_bar The WP_Admin_Bar instance.
	 *
	 * @return void
	 */
	public function register_admin_bar_menu( WP_Admin_Bar $admin_bar ) {
		$prefix         = CLENEX_SLUG;
		$parent_menu_id = $prefix . '-dashboard';

		$admin_bar->add_menu(
			array(
				'id'     => $parent_menu_id,
				'parent' => null,
				'title'  => __( 'Clenex Tools', 'clenex' ),
				'href'   => esc_url( admin_url( 'admin.php?page=' . $prefix ) ),
			)
		);

		$nonce = wp_create_nonce( $prefix . '_flush_rules' );

		$admin_bar->add_menu(
			array(
				'parent' => $parent_menu_id,
				'id'     => $prefix . '-flush-rewrite-rules',
				'title'  => __( 'Flush Permalinks', 'clenex' ),
				'href'   => esc_url( admin_url( 'admin-ajax.php?action=' . $prefix . '_flush_rules&nonce=' . $nonce ) ),
			)
		);
	}

	/**
	 * Handles flush permalinks AJAX action from admin bar menu.
	 *
	 * @return void
	 */
	public function process_permalinks_flush() {
		$prefix    = CLENEX_SLUG;
		$nonce_key = $prefix . '_flush_rules';

		// Do something.
		if ( ! check_ajax_referer( $nonce_key, 'nonce' ) ) {
			exit( 'Unauthorized' );
		}

		// Clear the permalinks in case any changes in permalinks or CPTs.
		flush_rewrite_rules();

		$referer = '';  // Default to empty string
if ( isset( $_SERVER['HTTP_REFERER'] ) ) {
			$referer = esc_url_raw( wp_unslash( $_SERVER['HTTP_REFERER'] ) );
			// Validate referer is from our admin area
			if ( ! wp_http_validate_url( $referer ) || strpos( $referer, admin_url() ) !== 0 ) {
				$referer = '';
			}
		}
		$redirect_uri = ! empty( $referer ) ? esc_url_raw( wp_unslash( $referer ) ) : admin_url( 'admin.php?page=' . sanitize_key( $prefix ) );

		wp_safe_redirect( esc_url( $redirect_uri ) );
		die();
	}
}
