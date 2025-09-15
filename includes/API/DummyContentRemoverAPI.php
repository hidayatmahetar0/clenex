<?php
/**
 * Dummy Content Remover API registration class.
 *
 * @package Clenex
 */

namespace Clenex\API;

use Clenex\Core\DummyContentRemover;
use WP_REST_Server;
use WP_REST_Response;
use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DummyContentRemoverAPI
 */
class DummyContentRemoverAPI {
	/**
	 * Routes Namespace.
	 *
	 * @var $namespace
	 */
	private $namespace = CLENEX_SLUG;

	/**
	 * Dummy Content Remover instance.
	 *
	 * @var DummyContentRemover
	 */
	private $remover;

	/**
	 * Class constructor.
	 */
	public function __construct() {
		$this->remover = new DummyContentRemover();

		// Register REST routes.
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Register the REST API routes.
	 */
	public function register_routes() {
		// Register dummy content endpoint
		register_rest_route(
			"{$this->namespace}/v1",
			'/dummy-content-remover/content',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_dummy_content' ),
				'permission_callback' => array( $this, 'get_items_permissions_check' ),
				'args'                => array(
					'post_types'      => array(
						'default'     => array( 'post', 'page' ),
						'type'        => 'array',
						'items'       => array(
							'type'    => 'string',
						),
					),
					'min_word_count'  => array(
						'default'     => 0,
						'type'        => 'integer',
					),
					'max_word_count'  => array(
						'default'     => 50,
						'type'        => 'integer',
					),
					'check_titles'    => array(
						'default'     => true,
						'type'        => 'boolean',
					),
					'check_content'   => array(
						'default'     => true,
						'type'        => 'boolean',
					),
					'check_lorem'     => array(
						'default'     => true,
						'type'        => 'boolean',
					),
					'date_before'     => array(
						'default'     => '',
						'type'        => 'string',
					),
					'include_trashed' => array(
						'default'     => false,
						'type'        => 'boolean',
					),
				),
			)
		);

		// Register post types endpoint
		register_rest_route(
			"{$this->namespace}/v1",
			'/dummy-content-remover/post-types',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_post_types' ),
				'permission_callback' => array( $this, 'get_items_permissions_check' ),
			)
		);

		// Register delete posts endpoint
		register_rest_route(
			"{$this->namespace}/v1",
			'/dummy-content-remover/delete',
			array(
				'methods'             => WP_REST_Server::DELETABLE,
				'callback'            => array( $this, 'delete_posts' ),
				'permission_callback' => array( $this, 'get_items_permissions_check' ),
				'args'                => array(
					'post_ids'      => array(
						'required'   => true,
						'type'       => 'array',
						'items'      => array(
							'type'   => 'integer',
						),
					),
					'force_delete'  => array(
						'default'    => false,
						'type'       => 'boolean',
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
		return current_user_can( 'delete_posts' );
	}

	/**
	 * Get dummy content.
	 *
	 * @param \WP_REST_Request $request The request.
	 * @return \WP_REST_Response The response.
	 */
	public function get_dummy_content( $request ) {
		$args = array(
			'post_types'      => $request->get_param( 'post_types' ),
			'min_word_count'  => $request->get_param( 'min_word_count' ),
			'max_word_count'  => $request->get_param( 'max_word_count' ),
			'check_titles'    => $request->get_param( 'check_titles' ),
			'check_content'   => $request->get_param( 'check_content' ),
			'check_lorem'     => $request->get_param( 'check_lorem' ),
			'date_before'     => $request->get_param( 'date_before' ),
			'include_trashed' => $request->get_param( 'include_trashed' ),
		);

		$dummy_content = $this->remover->get_dummy_content( $args );
		
		return new WP_REST_Response( $dummy_content, 200 );
	}

	/**
	 * Get available post types.
	 *
	 * @param \WP_REST_Request $request The request.
	 * @return \WP_REST_Response The response.
	 */
	public function get_post_types( $request ) {
		$post_types = $this->remover->get_post_types();
		
		return new WP_REST_Response( $post_types, 200 );
	}

	/**
	 * Delete posts.
	 *
	 * @param \WP_REST_Request $request The request.
	 * @return \WP_REST_Response The response.
	 */
	public function delete_posts( $request ) {
		$post_ids = $request->get_param( 'post_ids' );
		$force_delete = $request->get_param( 'force_delete' );
		
		$results = $this->remover->delete_posts( $post_ids, $force_delete );
		
		return new WP_REST_Response( $results, 200 );
	}
}
