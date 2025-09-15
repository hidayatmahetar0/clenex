<?php
/**
 * File Tweaker API registration class.
 *
 * @package Clenex
 */

namespace Clenex\API;

use Clenex\Core\FileTweaker;
use WP_REST_Server;
use WP_REST_Response;
use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class FileTweakerAPI
 */
class FileTweakerAPI {
	/**
	 * Routes Namespace.
	 *
	 * @var $namespace
	 */
	private $namespace = CLENEX_SLUG;

	/**
	 * File Tweaker instance.
	 *
	 * @var FileTweaker
	 */
	private $tweaker;

	/**
	 * Class constructor.
	 */
	public function __construct() {
		$this->tweaker = new FileTweaker();

		// Register REST routes.
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Register the REST API routes.
	 */
	public function register_routes() {
		// Register htaccess endpoints
		register_rest_route(
			"{$this->namespace}/v1",
			'/file-tweaker/htaccess',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_htaccess' ),
				'permission_callback' => array( $this, 'get_items_permissions_check' ),
			)
		);

		register_rest_route(
			"{$this->namespace}/v1",
			'/file-tweaker/htaccess',
			array(
				'methods'             => WP_REST_Server::EDITABLE,
				'callback'            => array( $this, 'update_htaccess' ),
				'permission_callback' => array( $this, 'get_items_permissions_check' ),
				'args'                => array(
					'content' => array(
						'required'    => true,
						'type'        => 'string',
						'description' => 'The new content for the .htaccess file',
					),
				),
			)
		);

		// Register robots.txt endpoints
		register_rest_route(
			"{$this->namespace}/v1",
			'/file-tweaker/robots',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_robots' ),
				'permission_callback' => array( $this, 'get_items_permissions_check' ),
			)
		);

		register_rest_route(
			"{$this->namespace}/v1",
			'/file-tweaker/robots',
			array(
				'methods'             => WP_REST_Server::EDITABLE,
				'callback'            => array( $this, 'update_robots' ),
				'permission_callback' => array( $this, 'get_items_permissions_check' ),
				'args'                => array(
					'content' => array(
						'required'    => true,
						'type'        => 'string',
						'description' => 'The new content for the robots.txt file',
					),
				),
			)
		);

		// Register suggestions endpoints
		register_rest_route(
			"{$this->namespace}/v1",
			'/file-tweaker/suggestions/htaccess',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_htaccess_suggestions' ),
				'permission_callback' => array( $this, 'get_items_permissions_check' ),
			)
		);

		register_rest_route(
			"{$this->namespace}/v1",
			'/file-tweaker/suggestions/robots',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_robots_suggestions' ),
				'permission_callback' => array( $this, 'get_items_permissions_check' ),
			)
		);

		// Register backup endpoints
		register_rest_route(
			"{$this->namespace}/v1",
			'/file-tweaker/backups/(?P<type>htaccess|robots)',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_backups' ),
				'permission_callback' => array( $this, 'get_items_permissions_check' ),
				'args'                => array(
					'type' => array(
						'required'    => true,
						'type'        => 'string',
						'enum'        => array( 'htaccess', 'robots' ),
						'description' => 'The type of file backups to retrieve',
					),
				),
			)
		);

		register_rest_route(
			"{$this->namespace}/v1",
			'/file-tweaker/restore',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'restore_backup' ),
				'permission_callback' => array( $this, 'get_items_permissions_check' ),
				'args'                => array(
					'file' => array(
						'required'    => true,
						'type'        => 'string',
						'description' => 'The backup file to restore',
					),
					'type' => array(
						'required'    => true,
						'type'        => 'string',
						'enum'        => array( 'htaccess', 'robots' ),
						'description' => 'The type of file to restore',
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
	 * Get .htaccess file content.
	 *
	 * @param \WP_REST_Request $request The request.
	 * @return \WP_REST_Response The response.
	 */
	public function get_htaccess( $request ) {
		$htaccess = $this->tweaker->get_htaccess_content();
		
		return new WP_REST_Response( $htaccess, 200 );
	}

	/**
	 * Update .htaccess file content.
	 *
	 * @param \WP_REST_Request $request The request.
	 * @return \WP_REST_Response|\WP_Error The response or error.
	 */
	public function update_htaccess( $request ) {
		$content = $request->get_param( 'content' );
		
		$result = $this->tweaker->update_htaccess( $content );
		
		if ( ! $result['success'] ) {
			return new WP_Error( 'update_failed', $result['message'], array( 'status' => 400 ) );
		}
		
		return new WP_REST_Response( $result, 200 );
	}

	/**
	 * Get robots.txt file content.
	 *
	 * @param \WP_REST_Request $request The request.
	 * @return \WP_REST_Response The response.
	 */
	public function get_robots( $request ) {
		$robots = $this->tweaker->get_robots_content();
		
		return new WP_REST_Response( $robots, 200 );
	}

	/**
	 * Update robots.txt file content.
	 *
	 * @param \WP_REST_Request $request The request.
	 * @return \WP_REST_Response|\WP_Error The response or error.
	 */
	public function update_robots( $request ) {
		$content = $request->get_param( 'content' );
		
		$result = $this->tweaker->update_robots( $content );
		
		if ( ! $result['success'] ) {
			return new WP_Error( 'update_failed', $result['message'], array( 'status' => 400 ) );
		}
		
		return new WP_REST_Response( $result, 200 );
	}

	/**
	 * Get .htaccess suggestions.
	 *
	 * @param \WP_REST_Request $request The request.
	 * @return \WP_REST_Response The response.
	 */
	public function get_htaccess_suggestions( $request ) {
		$suggestions = $this->tweaker->get_htaccess_suggestions();
		
		return new WP_REST_Response( $suggestions, 200 );
	}

	/**
	 * Get robots.txt suggestions.
	 *
	 * @param \WP_REST_Request $request The request.
	 * @return \WP_REST_Response The response.
	 */
	public function get_robots_suggestions( $request ) {
		$suggestions = $this->tweaker->get_robots_suggestions();
		
		return new WP_REST_Response( $suggestions, 200 );
	}

	/**
	 * Get file backups.
	 *
	 * @param \WP_REST_Request $request The request.
	 * @return \WP_REST_Response The response.
	 */
	public function get_backups( $request ) {
		$type = $request->get_param( 'type' );
		
		$backups = $this->tweaker->get_backups( $type );
		
		return new WP_REST_Response( $backups, 200 );
	}

	/**
	 * Restore from backup.
	 *
	 * @param \WP_REST_Request $request The request.
	 * @return \WP_REST_Response|\WP_Error The response or error.
	 */
	public function restore_backup( $request ) {
		$file = $request->get_param( 'file' );
		$type = $request->get_param( 'type' );
		
		$result = $this->tweaker->restore_backup( $file, $type );
		
		if ( ! $result['success'] ) {
			return new WP_Error( 'restore_failed', $result['message'], array( 'status' => 400 ) );
		}
		
		return new WP_REST_Response( $result, 200 );
	}
}
