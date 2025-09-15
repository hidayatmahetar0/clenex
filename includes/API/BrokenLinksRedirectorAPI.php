<?php
/**
 * Broken Links Redirector API registration class.
 *
 * @package Clenex
 */

namespace Clenex\API;

use Clenex\Core\BrokenLinksRedirector;
use WP_REST_Server;
use WP_REST_Response;
use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class BrokenLinksRedirectorAPI
 */
class BrokenLinksRedirectorAPI {
	/**
	 * Routes Namespace.
	 *
	 * @var $namespace
	 */
	private $namespace = CLENEX_SLUG;

	/**
	 * Broken Links Redirector instance.
	 *
	 * @var BrokenLinksRedirector
	 */
	private $redirector;

	/**
	 * Class constructor.
	 */
	public function __construct() {
		$this->redirector = new BrokenLinksRedirector();

		// Register REST routes.
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Register the REST API routes.
	 */
	public function register_routes() {
		// Register redirect rules endpoint
		register_rest_route(
			"{$this->namespace}/v1",
			'/broken-links/rules',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_redirect_rules' ),
				'permission_callback' => array( $this, 'get_items_permissions_check' ),
			)
		);

		// Register add/update redirect rule endpoint
		register_rest_route(
			"{$this->namespace}/v1",
			'/broken-links/rules',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'add_redirect_rule' ),
				'permission_callback' => array( $this, 'get_items_permissions_check' ),
				'args'                => array(
					'from_url' => array(
						'required'    => true,
						'type'        => 'string',
						'description' => 'The URL to redirect from',
					),
					'to_url'   => array(
						'required'    => true,
						'type'        => 'string',
						'description' => 'The URL to redirect to',
					),
				),
			)
		);

		// Register delete redirect rule endpoint
		register_rest_route(
			"{$this->namespace}/v1",
			'/broken-links/rules/delete',
			array(
				'methods'             => WP_REST_Server::CREATABLE, // Using POST for delete operation
				'callback'            => array( $this, 'delete_redirect_rule' ),
				'permission_callback' => array( $this, 'get_items_permissions_check' ),
				'args'                => array(
					'from_url' => array(
						'required'    => true,
						'type'        => 'string',
						'description' => 'The URL to delete the rule for',
					),
				),
			)
		);

		// Register settings endpoint
		register_rest_route(
			"{$this->namespace}/v1",
			'/broken-links/settings',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_settings' ),
				'permission_callback' => array( $this, 'get_items_permissions_check' ),
			)
		);

		// Register update settings endpoint
		register_rest_route(
			"{$this->namespace}/v1",
			'/broken-links/settings',
			array(
				'methods'             => WP_REST_Server::EDITABLE,
				'callback'            => array( $this, 'update_settings' ),
				'permission_callback' => array( $this, 'get_items_permissions_check' ),
				'args'                => array(
					'redirect_mode' => array(
						'type'        => 'string',
						'enum'        => array( 'homepage', 'custom_url', 'custom_404' ),
						'description' => 'The redirect mode',
					),
					'custom_url'    => array(
						'type'        => 'string',
						'description' => 'The custom URL to redirect to',
					),
					'auto_redirect' => array(
						'type'        => 'boolean',
						'description' => 'Whether to automatically redirect 404s',
					),
					'log_404s'      => array(
						'type'        => 'boolean',
						'description' => 'Whether to log 404 errors',
					),
					'max_logs'      => array(
						'type'        => 'integer',
						'description' => 'Maximum number of logs to keep',
					),
					'exclude_patterns' => array(
						'type'        => 'array',
						'items'       => array(
							'type'    => 'string',
						),
						'description' => 'Patterns to exclude from processing',
					),
				),
			)
		);

		// Register 404 logs endpoint
		register_rest_route(
			"{$this->namespace}/v1",
			'/broken-links/logs',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_404_logs' ),
				'permission_callback' => array( $this, 'get_items_permissions_check' ),
				'args'                => array(
					'limit' => array(
						'type'        => 'integer',
						'default'     => 0,
						'description' => 'Number of logs to return (0 for all)',
					),
				),
			)
		);

		// Register clear logs endpoint
		register_rest_route(
			"{$this->namespace}/v1",
			'/broken-links/logs',
			array(
				'methods'             => WP_REST_Server::DELETABLE,
				'callback'            => array( $this, 'clear_404_logs' ),
				'permission_callback' => array( $this, 'get_items_permissions_check' ),
			)
		);

		// Register suggested redirects endpoint
		register_rest_route(
			"{$this->namespace}/v1",
			'/broken-links/suggestions',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_suggested_redirects' ),
				'permission_callback' => array( $this, 'get_items_permissions_check' ),
				'args'                => array(
					'limit' => array(
						'type'        => 'integer',
						'default'     => 10,
						'description' => 'Number of suggestions to return',
					),
				),
			)
		);
	}

	/**
	 * Checks if a request has access to read the data.
	 *
	 * @return bool
	 */
	public function get_items_permissions_check() {
		return current_user_can( 'manage_options' );
	}

	/**
	 * Get redirect rules.
	 *
	 * @param \WP_REST_Request $request The request.
	 * @return \WP_REST_Response The response.
	 */
	public function get_redirect_rules( $request ) {
		$rules = $this->redirector->get_redirect_rules();
		
		// Format rules for API response.
		$formatted_rules = array();
		foreach ( $rules as $from_url => $to_url ) {
			$formatted_rules[] = array(
				'from_url' => $from_url,
				'to_url'   => $to_url,
			);
		}
		
		return new WP_REST_Response( $formatted_rules, 200 );
	}

	/**
	 * Add or update a redirect rule.
	 *
	 * @param \WP_REST_Request $request The request.
	 * @return \WP_REST_Response|\WP_Error The response or error.
	 */
	public function add_redirect_rule( $request ) {
		$from_url = $request->get_param( 'from_url' );
		$to_url = $request->get_param( 'to_url' );
		
		$result = $this->redirector->add_redirect_rule( $from_url, $to_url );
		
		if ( ! $result ) {
			return new WP_Error( 'invalid_rule', 'Could not add redirect rule. Check that the URLs are valid and not creating a redirect loop.', array( 'status' => 400 ) );
		}
		
		return new WP_REST_Response( array(
			'success'  => true,
			'from_url' => $from_url,
			'to_url'   => $to_url,
		), 201 );
	}

	/**
	 * Delete a redirect rule.
	 *
	 * @param \WP_REST_Request $request The request.
	 * @return \WP_REST_Response|\WP_Error The response or error.
	 */
	public function delete_redirect_rule( $request ) {
		try {
			$from_url = $request->get_param( 'from_url' );
			
			if ( empty( $from_url ) ) {
				return new WP_Error( 'missing_url', 'The from_url parameter is required.', array( 'status' => 400 ) );
			}
			
			$result = $this->redirector->delete_redirect_rule( $from_url );
			
			if ( ! $result ) {
				return new WP_Error( 'rule_not_found', 'Redirect rule not found.', array( 'status' => 404 ) );
			}
			
			return new WP_REST_Response( array(
				'success'  => true,
				'from_url' => $from_url,
			), 200 );
		} catch ( \Exception $e ) {
			return new WP_Error( 'delete_rule_exception', $e->getMessage(), array( 'status' => 500 ) );
		}
	}

	/**
	 * Get redirect settings.
	 *
	 * @param \WP_REST_Request $request The request.
	 * @return \WP_REST_Response The response.
	 */
	public function get_settings( $request ) {
		$settings = $this->redirector->get_settings();
		
		return new WP_REST_Response( $settings, 200 );
	}

	/**
	 * Update redirect settings.
	 *
	 * @param \WP_REST_Request $request The request.
	 * @return \WP_REST_Response|\WP_Error The response or error.
	 */
	public function update_settings( $request ) {
		$settings = array();
		
		// Get parameters.
		if ( $request->has_param( 'redirect_mode' ) ) {
			$settings['redirect_mode'] = $request->get_param( 'redirect_mode' );
		}
		
		if ( $request->has_param( 'custom_url' ) ) {
			$settings['custom_url'] = $request->get_param( 'custom_url' );
		}
		
		if ( $request->has_param( 'auto_redirect' ) ) {
			$settings['auto_redirect'] = (bool) $request->get_param( 'auto_redirect' );
		}
		
		if ( $request->has_param( 'log_404s' ) ) {
			$settings['log_404s'] = (bool) $request->get_param( 'log_404s' );
		}
		
		if ( $request->has_param( 'max_logs' ) ) {
			$settings['max_logs'] = (int) $request->get_param( 'max_logs' );
		}
		
		if ( $request->has_param( 'exclude_patterns' ) ) {
			$settings['exclude_patterns'] = $request->get_param( 'exclude_patterns' );
		}
		
		$result = $this->redirector->update_settings( $settings );
		
		if ( ! $result ) {
			return new WP_Error( 'settings_update_failed', 'Failed to update settings.', array( 'status' => 500 ) );
		}
		
		return new WP_REST_Response( array(
			'success'  => true,
			'settings' => $this->redirector->get_settings(),
		), 200 );
	}

	/**
	 * Get 404 logs.
	 *
	 * @param \WP_REST_Request $request The request.
	 * @return \WP_REST_Response The response.
	 */
	public function get_404_logs( $request ) {
		$limit = (int) $request->get_param( 'limit' );
		
		$logs = $this->redirector->get_404_logs( $limit );
		
		return new WP_REST_Response( $logs, 200 );
	}

	/**
	 * Clear 404 logs.
	 *
	 * @param \WP_REST_Request $request The request.
	 * @return \WP_REST_Response|\WP_Error The response or error.
	 */
	public function clear_404_logs( $request ) {
		try {
			$result = $this->redirector->clear_404_logs();
			
			if ( ! $result ) {
				return new WP_Error( 'clear_logs_failed', 'Failed to clear logs.', array( 'status' => 500 ) );
			}
			
			return new WP_REST_Response( array(
				'success' => true,
			), 200 );
		} catch ( \Exception $e ) {
			return new WP_Error( 'clear_logs_exception', $e->getMessage(), array( 'status' => 500 ) );
		}
	}

	/**
	 * Get suggested redirects.
	 *
	 * @param \WP_REST_Request $request The request.
	 * @return \WP_REST_Response The response.
	 */
	public function get_suggested_redirects( $request ) {
		$limit = (int) $request->get_param( 'limit' );
		
		$suggestions = $this->redirector->get_suggested_redirects( $limit );
		
		return new WP_REST_Response( $suggestions, 200 );
	}
}
