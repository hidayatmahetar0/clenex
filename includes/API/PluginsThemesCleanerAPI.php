<?php
/**
 * Plugins and Themes Cleaner API registration class.
 *
 * @package Clenex
 */

namespace Clenex\API;

use Clenex\Core\PluginsThemesCleaner;
use WP_REST_Server;
use WP_REST_Response;
use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class PluginsThemesCleanerAPI
 */
class PluginsThemesCleanerAPI {
	/**
	 * Routes Namespace.
	 *
	 * @var $namespace
	 */
	private $namespace = CLENEX_SLUG;

	/**
	 * Plugins Themes Cleaner instance.
	 *
	 * @var PluginsThemesCleaner
	 */
	private $cleaner;

	/**
	 * Class constructor.
	 */
	public function __construct() {
		$this->cleaner = new PluginsThemesCleaner();

		// Register REST routes.
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Register the REST API routes.
	 */
	public function register_routes() {
		// Register plugins status endpoint
		register_rest_route(
			"{$this->namespace}/v1",
			'/plugins-themes-cleaner/plugins',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_plugins_status' ),
				'permission_callback' => array( $this, 'get_items_permissions_check' ),
			)
		);

		// Register themes status endpoint
		register_rest_route(
			"{$this->namespace}/v1",
			'/plugins-themes-cleaner/themes',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_themes_status' ),
				'permission_callback' => array( $this, 'get_items_permissions_check' ),
			)
		);

		// Register plugin deletion endpoint
		register_rest_route(
			"{$this->namespace}/v1",
			'/plugins-themes-cleaner/delete-plugin',
			array(
				'methods'             => WP_REST_Server::DELETABLE,
				'callback'            => array( $this, 'delete_plugin' ),
				'permission_callback' => array( $this, 'get_items_permissions_check' ),
				'args'                => array(
					'plugin_path' => array(
						'description' => 'Path to the plugin to delete',
						'type'        => 'string',
						'required'    => true,
					),
				),
			)
		);

		// Register theme deletion endpoint
		register_rest_route(
			"{$this->namespace}/v1",
			'/plugins-themes-cleaner/delete-theme',
			array(
				'methods'             => WP_REST_Server::DELETABLE,
				'callback'            => array( $this, 'delete_theme' ),
				'permission_callback' => array( $this, 'get_items_permissions_check' ),
				'args'                => array(
					'theme_slug' => array(
						'description' => 'Slug of the theme to delete',
						'type'        => 'string',
						'required'    => true,
					),
				),
			)
		);

		// Register bulk deletion endpoint
		register_rest_route(
			"{$this->namespace}/v1",
			'/plugins-themes-cleaner/bulk-delete',
			array(
				'methods'             => WP_REST_Server::DELETABLE,
				'callback'            => array( $this, 'bulk_delete' ),
				'permission_callback' => array( $this, 'get_items_permissions_check' ),
				'args'                => array(
					'plugins' => array(
						'description' => 'Array of plugin paths to delete',
						'type'        => 'array',
						'items'       => array(
							'type' => 'string',
						),
						'default'     => array(),
					),
					'themes' => array(
						'description' => 'Array of theme slugs to delete',
						'type'        => 'array',
						'items'       => array(
							'type' => 'string',
						),
						'default'     => array(),
					),
				),
			)
		);
	}

	/**
	 * Checks if a request has access to read the analysis.
	 *
	 * @return bool
	 */
	public function get_items_permissions_check() {
		return current_user_can( 'manage_options' );
	}

	/**
	 * Get plugins status.
	 *
	 * @param \WP_REST_Request $request The request.
	 * @return \WP_REST_Response The response.
	 */
	public function get_plugins_status( $request ) {
		$plugins = $this->cleaner->get_plugins_status();
		
		return new WP_REST_Response( $plugins, 200 );
	}

	/**
	 * Get themes status.
	 *
	 * @param \WP_REST_Request $request The request.
	 * @return \WP_REST_Response The response.
	 */
	public function get_themes_status( $request ) {
		$themes = $this->cleaner->get_themes_status();
		
		return new WP_REST_Response( $themes, 200 );
	}

	/**
	 * Delete a plugin.
	 *
	 * @param \WP_REST_Request $request The request.
	 * @return \WP_REST_Response|\WP_Error The response or error.
	 */
	public function delete_plugin( $request ) {
		$plugin_path = $request->get_param( 'plugin_path' );
		
		$result = $this->cleaner->delete_plugin( $plugin_path );
		
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		
		return new WP_REST_Response( array(
			'success' => true,
			/* translators: %s: Plugin path/name that was deleted */
			'message' => sprintf( __( 'Plugin "%s" deleted successfully.', 'clenex' ), $plugin_path ),
		), 200 );
	}

	/**
	 * Delete a theme.
	 *
	 * @param \WP_REST_Request $request The request.
	 * @return \WP_REST_Response|\WP_Error The response or error.
	 */
	public function delete_theme( $request ) {
		$theme_slug = $request->get_param( 'theme_slug' );
		
		$result = $this->cleaner->delete_theme( $theme_slug );
		
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		
		return new WP_REST_Response( array(
			'success' => true,
			/* translators: %s: Theme slug/name that was deleted */
			'message' => sprintf( __( 'Theme "%s" deleted successfully.', 'clenex' ), $theme_slug ),
		), 200 );
	}

	/**
	 * Bulk delete plugins and themes.
	 *
	 * @param \WP_REST_Request $request The request.
	 * @return \WP_REST_Response The response.
	 */
	public function bulk_delete( $request ) {
		$plugins = $request->get_param( 'plugins' );
		$themes = $request->get_param( 'themes' );
		
		$results = array(
			'plugins' => array(
				'success' => array(),
				'failed' => array(),
			),
			'themes' => array(
				'success' => array(),
				'failed' => array(),
			),
		);
		
		// Delete plugins
		foreach ( $plugins as $plugin_path ) {
			$result = $this->cleaner->delete_plugin( $plugin_path );
			
			if ( is_wp_error( $result ) ) {
				$results['plugins']['failed'][] = array(
					'path' => $plugin_path,
					'error' => $result->get_error_message(),
				);
			} else {
				$results['plugins']['success'][] = $plugin_path;
			}
		}
		
		// Delete themes
		foreach ( $themes as $theme_slug ) {
			$result = $this->cleaner->delete_theme( $theme_slug );
			
			if ( is_wp_error( $result ) ) {
				$results['themes']['failed'][] = array(
					'slug' => $theme_slug,
					'error' => $result->get_error_message(),
				);
			} else {
				$results['themes']['success'][] = $theme_slug;
			}
		}
		
		return new WP_REST_Response( $results, 200 );
	}
}
