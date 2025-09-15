<?php
/**
 * Primary class file for the Clenex.
 *
 * @package Clenex
 */

namespace Clenex;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Clenex\Core\Options;
use Clenex\API\OptionsAPI;
use Clenex\API\SizeAnalyzerAPI;
use Clenex\API\PluginsThemesCleanerAPI;
use Clenex\API\DummyContentRemoverAPI;
use Clenex\API\BrokenLinksRedirectorAPI;
use Clenex\API\FileTweakerAPI;
use Clenex\Blocks\RegisterBlocks;
use Clenex\Admin\RegisterAdmin;

/**
 * Class Plugin
 */
class Plugin {
	/**
	 * Options manager.
	 *
	 * @var Options
	 */
	public $options_manager;

	/**
	 * Options API manager.
	 *
	 * @var OptionsAPI
	 */
	public $options_api_manager;

	/**
	 * Size Analyzer API manager.
	 *
	 * @var SizeAnalyzerAPI
	 */
	public $size_analyzer_api_manager;
	
	/**
	 * Plugins Themes Cleaner API manager.
	 *
	 * @var PluginsThemesCleanerAPI
	 */
	public $plugins_themes_cleaner_api_manager;
	
	/**
	 * Dummy Content Remover API manager.
	 *
	 * @var DummyContentRemoverAPI
	 */
	public $dummy_content_remover_api_manager;
	
	/**
	 * Broken Links Redirector API manager.
	 *
	 * @var BrokenLinksRedirectorAPI
	 */
	public $broken_links_redirector_api_manager;

	/**
	 * File Tweaker API manager.
	 *
	 * @var FileTweakerAPI
	 */
	public $file_tweaker_api_manager;

	/**
	 * Blocks manager.
	 *
	 * @var RegisterBlocks
	 */
	public $blocks_manager;

	/**
	 * Admin Manager.
	 *
	 * @var RegisterAdmin;
	 */
	public $admin_manager;

	/**
	 * Constructor.
	 */
	public function __construct() {
		// Get options manager instance.
		$this->options_manager = Options::get_instance();

		// Register APIs.
		$this->options_api_manager = new OptionsAPI();
		$this->size_analyzer_api_manager = new SizeAnalyzerAPI();
		$this->plugins_themes_cleaner_api_manager = new PluginsThemesCleanerAPI();
		$this->dummy_content_remover_api_manager = new DummyContentRemoverAPI();
		$this->broken_links_redirector_api_manager = new BrokenLinksRedirectorAPI();
		$this->file_tweaker_api_manager = new FileTweakerAPI();

		// Register Blocks.
		$this->blocks_manager = new RegisterBlocks();

		// Register Admin.
		$this->admin_manager = new RegisterAdmin();

		$this->register_hooks();
	}

	/**
	 * Registers core hooks.
	 */
	public function register_hooks() {
		/**
		 * Add "Dashboard" link to plugins page.
		 */
		add_filter(
			'plugin_action_links_' . CLENEX_FOLDER . '/clenex.php',
			array( $this, 'action_links' )
		);
	}

	/**
	 * Registers plugin action links.
	 *
	 * @param array $actions A list of actions for the plugin.
	 * @return array
	 */
	public function action_links( $actions ) {
		$settings_link = '<a href="' . esc_url( admin_url( 'admin.php?page=clenex' ) ) . '">' . __( 'Dashboard', 'clenex' ) . '</a>';
		array_unshift( $actions, $settings_link );

		return $actions;
	}

	/**
	 * Plugin activation hook.
	 *
	 * @access public
	 * @static
	 */
	public static function plugin_activation() {
		// Clear the permalinks in case any new post types has been registered.
		flush_rewrite_rules();
	}

	/**
	 * Plugin deactivation hook.
	 *
	 * @access public
	 * @static
	 */
	public static function plugin_deactivation() {
	}
}
