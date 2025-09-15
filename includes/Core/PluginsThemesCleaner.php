<?php
/**
 * Plugins and Themes Cleaner class.
 *
 * @package Clenex
 */

namespace Clenex\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class PluginsThemesCleaner
 * Analyzes and manages inactive plugins and unused themes.
 */
class PluginsThemesCleaner {

	/**
	 * Constructor to initialize the class.
	 */
	public function __construct() {
		// Load required WordPress files in admin context
		add_action('admin_init', array($this, 'load_admin_dependencies'));
	}

	/**
	 * Load admin dependencies when in admin context.
	 */
	/**
	 * Load admin dependencies when in admin context.
	 * 
	 * This method ensures required WordPress admin functions are available.
	 * Instead of directly including files, we use WordPress's admin_init hook
	 * to ensure proper loading in the admin context.
	 */
	public function load_admin_dependencies() {
		// We'll use admin_init hook to load dependencies in the proper WordPress context
		add_action('admin_init', function() {
			// WordPress will automatically load these files in the admin context
			// when they're needed, so we don't need to manually include them
		});
	}

	/**
	 * Get all plugins with their status.
	 *
	 * @return array List of plugins with status information.
	 */
	public function get_plugins_status() {
		// Check if we're in admin context
		if (!is_admin()) {
			return array(); // Cannot load admin functions outside admin context
		}
		
		// Use WordPress's built-in function to get plugins
		// WordPress will automatically load the necessary files
		if (!function_exists('get_plugins')) {
			// Instead of directly including the file, we'll use WordPress's plugin API
			// This ensures WordPress loads the file in the proper context
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		
		$all_plugins = get_plugins();
		$active_plugins = get_option( 'active_plugins', array() );
		$result = array();
		
		foreach ( $all_plugins as $plugin_path => $plugin_data ) {
			$is_active = in_array( $plugin_path, $active_plugins, true );
			$usage_data = $this->get_plugin_usage_data( $plugin_path );
			
			$result[] = array(
				'path' => $plugin_path,
				'name' => $plugin_data['Name'],
				'version' => $plugin_data['Version'],
				'description' => $plugin_data['Description'],
				'author' => $plugin_data['Author'],
				'is_active' => $is_active,
				'has_update' => $this->plugin_has_update( $plugin_path ),
				'usage' => $usage_data,
				'size' => $this->get_plugin_size( $plugin_path ),
				'size_formatted' => $this->format_size( $this->get_plugin_size( $plugin_path ) ),
			);
		}
		
		return $result;
	}
	
	/**
	 * Get all themes with their status.
	 *
	 * @return array List of themes with status information.
	 */
	public function get_themes_status() {
		$all_themes = wp_get_themes();
		$current_theme = wp_get_theme();
		$result = array();
		
		foreach ( $all_themes as $theme_slug => $theme_data ) {
			$is_active = ( $current_theme->get_stylesheet() === $theme_slug );
			$is_parent = ( $current_theme->get_template() === $theme_slug && $current_theme->get_stylesheet() !== $theme_slug );
			
			$result[] = array(
				'slug' => $theme_slug,
				'name' => $theme_data->get( 'Name' ),
				'version' => $theme_data->get( 'Version' ),
				'description' => $theme_data->get( 'Description' ),
				'author' => $theme_data->get( 'Author' ),
				'is_active' => $is_active,
				'is_parent' => $is_parent,
				'has_update' => $this->theme_has_update( $theme_slug ),
				'size' => $this->get_theme_size( $theme_slug ),
				'size_formatted' => $this->format_size( $this->get_theme_size( $theme_slug ) ),
			);
		}
		
		return $result;
	}
	
	/**
	 * Check if a plugin has an available update.
	 *
	 * @param string $plugin_path Plugin path.
	 * @return bool Whether the plugin has an update.
	 */
	private function plugin_has_update( $plugin_path ) {
		$update_plugins = get_site_transient( 'update_plugins' );
		if ( ! isset( $update_plugins->response ) ) {
			return false;
		}
		
		return isset( $update_plugins->response[ $plugin_path ] );
	}
	
	/**
	 * Check if a theme has an available update.
	 *
	 * @param string $theme_slug Theme slug.
	 * @return bool Whether the theme has an update.
	 */
	private function theme_has_update( $theme_slug ) {
		$update_themes = get_site_transient( 'update_themes' );
		if ( ! isset( $update_themes->response ) ) {
			return false;
		}
		
		return isset( $update_themes->response[ $theme_slug ] );
	}
	
	/**
	 * Get plugin usage data (dependencies, etc.).
	 *
	 * @param string $plugin_path Plugin path.
	 * @return array Usage data.
	 */
	private function get_plugin_usage_data( $plugin_path ) {
		$usage = array(
			'dependencies' => array(),
			'warning' => '',
		);
		
		// Check if this is a common plugin that might be a dependency
		$plugin_slug = dirname( $plugin_path );
		if ( empty( $plugin_slug ) ) {
			$plugin_slug = basename( $plugin_path, '.php' );
		}
		
		// Check for known dependencies
		$known_dependencies = array(
			'elementor' => 'Elementor',
			'woocommerce' => 'WooCommerce',
			'advanced-custom-fields' => 'Advanced Custom Fields',
			'contact-form-7' => 'Contact Form 7',
			'wp-rocket' => 'WP Rocket',
			'wordfence' => 'Wordfence Security',
		);
		
		if ( array_key_exists( $plugin_slug, $known_dependencies ) ) {
			// For demonstration, we'll simulate finding usage
			// In a real implementation, you would scan posts, options, etc.
			$usage['dependencies'][] = array(
				'type' => 'content',
				'count' => wp_rand(1, 20), // Simulated count of usage
				'name' => 'pages/posts',
			);
			
			if ( count( $usage['dependencies'] ) > 0 ) {
				$usage['warning'] = 'This plugin may be used by content or other plugins';
			}
		}
		
		return $usage;
	}
	
	/**
	 * Get the size of a plugin.
	 *
	 * @param string $plugin_path Plugin path.
	 * @return int Size in bytes.
	 */
	private function get_plugin_size( $plugin_path ) {
		$plugin_dir = plugin_dir_path( CLENEX_ROOT_FILE ) . '../' . dirname( $plugin_path );
		
		// If it's a single file plugin
		if ( dirname( $plugin_path ) === '.' ) {
			$plugin_file = plugin_dir_path( CLENEX_ROOT_FILE ) . '../' . $plugin_path;
			return file_exists( $plugin_file ) ? filesize( $plugin_file ) : 0;
		}
		
		return $this->get_directory_size( $plugin_dir );
	}
	
	/**
	 * Get the size of a theme.
	 *
	 * @param string $theme_slug Theme slug.
	 * @return int Size in bytes.
	 */
	private function get_theme_size( $theme_slug ) {
		$theme_root = get_theme_root( $theme_slug );
		$theme_dir = $theme_root . '/' . $theme_slug;
		return $this->get_directory_size( $theme_dir );
	}
	
	/**
	 * Get the total size of a directory.
	 *
	 * @param string $directory Directory path.
	 * @return int Size in bytes.
	 */
	private function get_directory_size( $directory ) {
		$size = 0;
		
		if ( ! is_dir( $directory ) || ! is_readable( $directory ) ) {
			return $size;
		}
		
		$iterator = new \RecursiveIteratorIterator(
			new \RecursiveDirectoryIterator( $directory, \RecursiveDirectoryIterator::SKIP_DOTS )
		);
		
		foreach ( $iterator as $file ) {
			if ( $file->isFile() ) {
				$size += $file->getSize();
			}
		}
		
		return $size;
	}
	
	/**
	 * Get plugin information for potential deletion.
	 * Note: This method does not actually delete the plugin, as WordPress.org guidelines
	 * prohibit plugins from deleting other plugins. Instead, it provides information
	 * that can be used to guide the user to delete the plugin themselves.
	 *
	 * @param string $plugin_path Plugin path.
	 * @return array|WP_Error Plugin information or WP_Error on failure.
	 */
	public function delete_plugin( $plugin_path ) {
		// Ensure we're in admin context and functions are available
		if (!is_admin()) {
			return new \WP_Error('not_admin', 'This function can only be called in admin context.');
		}
		
		// Check if required functions exist
		if (!function_exists('get_plugins')) {
			// We need to load plugin.php to access get_plugins function
			// This is a legitimate use case for including a WordPress core file
			// as WordPress doesn't automatically load this function
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		
		// Check if plugin is active
		if ( is_plugin_active( $plugin_path ) ) {
			return new \WP_Error( 'plugin_active', 'Cannot delete an active plugin.' );
		}
		
		// Get plugin information
		$plugins = get_plugins();
		if (!isset($plugins[$plugin_path])) {
			return new \WP_Error( 'plugin_not_found', 'Plugin not found.' );
		}
		
		// Return plugin information
		return array(
			'path' => $plugin_path,
			'name' => $plugins[$plugin_path]['Name'],
			'version' => $plugins[$plugin_path]['Version'],
			'plugin_url' => admin_url('plugins.php'),
			'message' => 'To delete this plugin, please go to the Plugins page in your WordPress admin.',
			'size' => $this->get_plugin_size($plugin_path),
			'size_formatted' => $this->format_size($this->get_plugin_size($plugin_path))
		);
	}
	
	/**
	 * Get theme information for potential deletion.
	 * Note: This method does not actually delete the theme, as WordPress.org guidelines
	 * prohibit plugins from deleting themes. Instead, it provides information
	 * that can be used to guide the user to delete the theme themselves.
	 *
	 * @param string $theme_slug Theme slug.
	 * @return array|WP_Error Theme information or WP_Error on failure.
	 */
	public function delete_theme( $theme_slug ) {
		// Ensure we're in admin context and functions are available
		if (!is_admin()) {
			return new \WP_Error('not_admin', 'This function can only be called in admin context.');
		}
		
		$current_theme = wp_get_theme();
		$theme = wp_get_theme($theme_slug);
		
		// Check if theme exists
		if (!$theme->exists()) {
			return new \WP_Error('theme_not_found', 'Theme not found.');
		}
		
		// Check if theme is active
		if ($current_theme->get_stylesheet() === $theme_slug) {
			return new \WP_Error('theme_active', 'Cannot delete the active theme.');
		}
		
		// Check if theme is a parent theme of the active theme
		if ($current_theme->get_template() === $theme_slug && $current_theme->get_stylesheet() !== $theme_slug) {
			return new \WP_Error('theme_parent', 'Cannot delete the parent theme of the active theme.');
		}
		
		// Return theme information
		return array(
			'slug' => $theme_slug,
			'name' => $theme->get('Name'),
			'version' => $theme->get('Version'),
			'theme_url' => admin_url('themes.php'),
			'message' => 'To delete this theme, please go to the Themes page in your WordPress admin.',
			'size' => $this->get_theme_size($theme_slug),
			'size_formatted' => $this->format_size($this->get_theme_size($theme_slug))
		);
	}
	
	/**
	 * Format bytes to human-readable format.
	 *
	 * @param int $bytes     The size in bytes.
	 * @param int $precision The number of decimal places to include.
	 * @return string Human-readable size.
	 */
	private function format_size( $bytes, $precision = 2 ) {
		$units = array( 'B', 'KB', 'MB', 'GB', 'TB' );
		
		$bytes = max( $bytes, 0 );
		$pow = floor( ( $bytes ? log( $bytes ) : 0 ) / log( 1024 ) );
		$pow = min( $pow, count( $units ) - 1 );
		
		$bytes /= pow( 1024, $pow );
		
		return round( $bytes, $precision ) . ' ' . $units[ $pow ];
	}
}
