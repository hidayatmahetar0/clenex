<?php
/**
 * Size Analyzer API registration class.
 *
 * @package Clenex
 */

namespace Clenex\API;

use Clenex\Core\SizeAnalyzer;
use WP_REST_Server;
use WP_REST_Response;
use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class SizeAnalyzerAPI
 */
class SizeAnalyzerAPI {
	/**
	 * Routes Namespace.
	 *
	 * @var $namespace
	 */
	private $namespace = CLENEX_SLUG;

	/**
	 * Size Analyzer instance.
	 *
	 * @var SizeAnalyzer
	 */
	private $analyzer;

	/**
	 * Class constructor.
	 */
	public function __construct() {
		$this->analyzer = new SizeAnalyzer();

		// Register REST routes.
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Registers REST routes.
	 *
	 * @return void
	 */
	public function register_routes() {
		register_rest_route(
			"{$this->namespace}/v1",
			'/size-analyzer',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_analysis' ),
				'permission_callback' => array( $this, 'get_items_permissions_check' ),
				'args'                => array(
					'file_types' => array(
						'type'    => 'string',
						'default' => 'false',
					),
					'largest_files' => array(
						'type'    => 'string',
						'default' => 'false',
					),
					'duplicate_media' => array(
						'type'    => 'string',
						'default' => 'false',
					),
					'disk_history' => array(
						'type'    => 'string',
						'default' => 'false',
					),
					'hosting_quota' => array(
						'type'    => 'string',
						'default' => 'false',
					),
					'image_optimization' => array(
						'type'    => 'string',
						'default' => 'false',
					),
				),
			)
		);

		// Register file deletion endpoint
		register_rest_route(
			"{$this->namespace}/v1",
			'/size-analyzer/delete-file',
			array(
				'methods'             => WP_REST_Server::DELETABLE,
				'callback'            => array( $this, 'delete_file' ),
				'permission_callback' => array( $this, 'get_items_permissions_check' ),
				'args'                => array(
					'file_path' => array(
						'description' => 'Path to the file to delete (relative to ABSPATH)',
						'type'        => 'string',
						'required'    => true,
					),
				),
			)
		);

		// Register quota update endpoint
		register_rest_route(
			"{$this->namespace}/v1",
			'/size-analyzer/update-quota',
			array(
				'methods'             => WP_REST_Server::EDITABLE,
				'callback'            => array( $this, 'update_quota' ),
				'permission_callback' => array( $this, 'get_items_permissions_check' ),
				'args'                => array(
					'quota_bytes' => array(
						'description' => 'New quota value in bytes',
						'type'        => 'integer',
						'required'    => true,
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
	 * Get the site size analysis.
	 *
	 * @param WP_REST_Request $request The request object.
	 * @return WP_REST_Response
	 */
	public function get_analysis( $request ) {
		// This might take some time for large sites
		// Use WordPress's built-in function to raise memory limit
		wp_raise_memory_limit( 'admin' );

		// Add a filter to extend max execution time through WordPress hooks
		add_filter( 'http_request_timeout', function() {
			return 300; // 5 minutes
		} );

		// Get parameters
		$include_file_types = $request->get_param( 'file_types' ) === 'true';
		$include_largest_files = $request->get_param( 'largest_files' ) === 'true';
		$include_duplicate_media = $request->get_param( 'duplicate_media' ) === 'true';
		$include_disk_history = $request->get_param( 'disk_history' ) === 'true';
		$include_hosting_quota = $request->get_param( 'hosting_quota' ) === 'true';
		$include_image_optimization = $request->get_param( 'image_optimization' ) === 'true';

		// Get analysis with additional data if requested
		$analysis = $this->analyzer->get_site_size_analysis( 
			$include_file_types, 
			$include_largest_files,
			$include_duplicate_media,
			$include_disk_history
		);

		// Format the sizes to be human-readable
		$formatted_analysis = array();
		
		// Format main components
		foreach ( array( 'uploads', 'plugins', 'themes', 'database', 'wordpress', 'total' ) as $key ) {
			if ( isset( $analysis[$key] ) ) {
				$formatted_analysis[ $key ] = array(
					'bytes' => $analysis[$key],
					'formatted' => $this->analyzer->format_size( $analysis[$key] ),
				);
			}
		}

		// Format file types if included
		if ( $include_file_types && isset( $analysis['file_types'] ) ) {
			$formatted_analysis['file_types'] = array();
			foreach ( $analysis['file_types'] as $type => $data ) {
				$formatted_analysis['file_types'][$type] = array(
					'count' => $data['count'],
					'size_bytes' => $data['size'],
					'size_formatted' => $this->analyzer->format_size( $data['size'] ),
				);
			}
		}

		// Format largest files if included
		if ( $include_largest_files && isset( $analysis['largest_files'] ) ) {
			$formatted_analysis['largest_files'] = array();
			foreach ( $analysis['largest_files'] as $file ) {
				$formatted_analysis['largest_files'][] = array(
					'path' => $file['path'],
					'size_bytes' => $file['size'],
					'size_formatted' => $this->analyzer->format_size( $file['size'] ),
					'modified' => gmdate( 'Y-m-d', $file['modified'] ),
					'modified_timestamp' => $file['modified'],
					'is_deletable' => $this->is_file_deletable( $file['path'] ),
				);
			}
		}
		
		// Format duplicate media files if included
		if ( $include_duplicate_media && isset( $analysis['duplicate_files'] ) ) {
			$formatted_analysis['duplicate_files'] = array(
				'total_groups' => $analysis['duplicate_files']['total_groups'],
				'total_duplicates' => $analysis['duplicate_files']['total_duplicates'],
				'total_wasted_bytes' => $analysis['duplicate_files']['total_wasted_bytes'],
				'total_wasted_formatted' => $analysis['duplicate_files']['total_wasted_formatted'],
				'groups' => array()
			);
			
			foreach ( $analysis['duplicate_files']['groups'] as $group ) {
				$formatted_group = array(
					'count' => $group['count'],
					'wasted_bytes' => $group['wasted_bytes'],
					'wasted_formatted' => $group['wasted_formatted'],
					'files' => array()
				);
				
				foreach ( $group['files'] as $file ) {
					$formatted_group['files'][] = array(
						'path' => $file['path'],
						'size_bytes' => $file['size'],
						'size_formatted' => $this->analyzer->format_size( $file['size'] ),
						'extension' => $file['extension'],
						'is_deletable' => $this->is_file_deletable( $file['path'] ),
					);
				}
				
				$formatted_analysis['duplicate_files']['groups'][] = $formatted_group;
			}
		}
		
		// Format disk usage history if included
		if ( $include_disk_history && isset( $analysis['disk_usage_history'] ) ) {
			$formatted_analysis['disk_usage_history'] = array(
				'data_points' => array(),
				'growth' => array()
			);
			
			// Format data points
			foreach ( $analysis['disk_usage_history']['data_points'] as $point ) {
				$formatted_analysis['disk_usage_history']['data_points'][] = array(
					'timestamp' => $point['timestamp'],
					'date' => gmdate( 'Y-m-d H:i', $point['timestamp'] ),
					'size_bytes' => $point['size'],
					'size_formatted' => $this->analyzer->format_size( $point['size'] )
				);
			}
			
			// Format growth data
			foreach ( $analysis['disk_usage_history']['growth'] as $interval => $growth ) {
				$formatted_analysis['disk_usage_history']['growth'][$interval] = array(
					'bytes' => $growth['bytes'],
					'formatted' => $growth['formatted'],
					'percentage' => $growth['percentage'],
					'is_growth' => $growth['is_growth'],
					'alert_level' => $this->get_growth_alert_level( $growth['bytes'], $interval )
				);
			}
		}

		// Add hosting quota info if requested
		if ( $include_hosting_quota ) {
			$quota_info = $this->analyzer->get_hosting_quota_info();
			$formatted_analysis['hosting_quota'] = $quota_info;
		}

		// Add image optimization report if requested
		if ( $include_image_optimization ) {
			$image_report = $this->analyzer->get_image_optimization_report();
			$formatted_analysis['image_optimization'] = $image_report;
		}

		return new WP_REST_Response( $formatted_analysis, 200 );
	}

	/**
	 * Delete a file from the filesystem.
	 *
	 * @param WP_REST_Request $request The request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function delete_file( $request ) {
		$file_path = $request->get_param( 'file_path' );
		// Use path_join() to safely join path segments
		$full_path = path_join( ABSPATH, $file_path );

		// Security checks
		if ( ! $this->is_file_deletable( $file_path ) ) {
			return new WP_Error(
				'clenex_file_delete_forbidden',
				__( 'This file cannot be deleted for security reasons.', 'clenex' ),
				array( 'status' => 403 )
			);
		}

		// Check if file exists
		if ( ! file_exists( $full_path ) ) {
			return new WP_Error(
				'clenex_file_not_found',
				__( 'The specified file does not exist.', 'clenex' ),
				array( 'status' => 404 )
			);
		}

		// Get file size before deletion for reporting
		$file_size = filesize( $full_path );
		$formatted_size = $this->analyzer->format_size( $file_size );

		// Attempt to delete the file
		if ( ! @wp_delete_file( $full_path ) ) {
			return new WP_Error(
				'clenex_file_delete_failed',
				__( 'Failed to delete the file. Please check permissions.', 'clenex' ),
				array( 'status' => 500 )
			);
		}

		// Return success response
		return new WP_REST_Response(
			array(
				'success' => true,
				/* translators: %s: Formatted size of the deleted file */
				'message' => sprintf( __( 'File deleted successfully. Freed up %s of space.', 'clenex' ), $formatted_size ),
				'file_path' => $file_path,
				'size_bytes' => $file_size,
				'size_formatted' => $formatted_size,
			),
			200
		);
	}

	/**
	 * Update the hosting quota.
	 *
	 * @param WP_REST_Request $request The request.
	 * @return WP_REST_Response The response.
	 */
	public function update_quota( $request ) {
		$quota_bytes = $request->get_param( 'quota_bytes' );
		
		if ( ! $quota_bytes || ! is_numeric( $quota_bytes ) ) {
			return new WP_Error(
				'invalid_quota',
				__( 'Invalid quota value. Please provide a valid number.', 'clenex' ),
				array( 'status' => 400 )
			);
		}
		
		$success = $this->analyzer->save_hosting_quota( intval( $quota_bytes ) );
		
		if ( ! $success ) {
			return new WP_Error(
				'quota_update_failed',
				__( 'Failed to update hosting quota.', 'clenex' ),
				array( 'status' => 500 )
			);
		}
		
		$quota_info = $this->analyzer->get_hosting_quota_info();
		
		return rest_ensure_response( array(
			'success' => true,
			'message' => __( 'Hosting quota updated successfully.', 'clenex' ),
			'quota_info' => $quota_info,
		) );
	}

	/**
	 * Check if a request has access to read the analysis.
	 *
	 * @return bool
	 */
	public function permission_check() {
		return current_user_can( 'manage_options' );
	}

	/**
	 * Get alert level for disk growth
	 *
	 * @param int $bytes_growth Growth in bytes
	 * @param string $interval Time interval (hour, day, week, month)
	 * @return string Alert level (none, low, medium, high)
	 */
	private function get_growth_alert_level( $bytes_growth, $interval ) {
		// Only alert on positive growth
		if ( $bytes_growth <= 0 ) {
			return 'none';
		}
		
		// Define thresholds for different intervals (in MB)
		$thresholds = array(
			'hour' => array(
				'low' => 10 * 1024 * 1024, // 10MB
				'medium' => 50 * 1024 * 1024, // 50MB
				'high' => 100 * 1024 * 1024 // 100MB
			),
			'day' => array(
				'low' => 50 * 1024 * 1024, // 50MB
				'medium' => 200 * 1024 * 1024, // 200MB
				'high' => 500 * 1024 * 1024 // 500MB
			),
			'week' => array(
				'low' => 200 * 1024 * 1024, // 200MB
				'medium' => 500 * 1024 * 1024, // 500MB
				'high' => 1024 * 1024 * 1024 // 1GB
			),
			'month' => array(
				'low' => 500 * 1024 * 1024, // 500MB
				'medium' => 1024 * 1024 * 1024, // 1GB
				'high' => 2 * 1024 * 1024 * 1024 // 2GB
			)
		);
		
		// Default to day thresholds if interval not found
		$interval_thresholds = isset( $thresholds[$interval] ) ? $thresholds[$interval] : $thresholds['day'];
		
		if ( $bytes_growth >= $interval_thresholds['high'] ) {
			return 'high';
		} elseif ( $bytes_growth >= $interval_thresholds['medium'] ) {
			return 'medium';
		} elseif ( $bytes_growth >= $interval_thresholds['low'] ) {
			return 'low';
		}
		
		return 'none';
	}

	/**
	 * Check if a file is safe to delete
	 *
	 * @param string $file_path Relative path to the file
	 * @return bool Whether the file can be safely deleted
	 */
	private function is_file_deletable( $file_path ) {
		// Get the home path for WordPress installation
		if (!function_exists('get_home_path')) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		$home_path = get_home_path();
		
		// Get the full server path
		$full_path = $home_path . $file_path;

		// Basic security checks
		$unsafe_paths = array(
			// WordPress core files
			$home_path . 'wp-config.php',
			$home_path . 'wp-settings.php',
			$home_path . 'wp-load.php',
			$home_path . 'index.php',
			// Plugin and theme main files
			plugin_dir_path(CLENEX_ROOT_FILE) . '../index.php',
			get_theme_root() . '/index.php',
			// This plugin's files
			plugin_dir_path(CLENEX_ROOT_FILE) . 'clenex.php',
		);

		// Check if file is in the unsafe paths list
		if ( in_array( $full_path, $unsafe_paths ) ) {
			return false;
		}

		// Check if file is in uploads directory (these are generally safe to delete)
		$upload_dir = wp_upload_dir();
		if ( strpos( $full_path, $upload_dir['basedir'] ) === 0 ) {
			return true;
		}

		// Don't allow deletion of PHP files outside uploads directory
		$extension = strtolower( pathinfo( $full_path, PATHINFO_EXTENSION ) );
		if ( $extension === 'php' && strpos( $full_path, $upload_dir['basedir'] ) !== 0 ) {
			return false;
		}

		// Additional checks could be added here

		// Default to allowing deletion
		return true;
	}
}
