<?php
/**
 * Site Size Analyzer class.
 *
 * @package Clenex
 */

namespace Clenex\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * File type mapping for categorization.
 */
define( 'CLENEX_FILE_TYPES', [
	'images' => ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'ico', 'bmp'],
	'documents' => ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'txt', 'rtf', 'odt', 'ods', 'odp'],
	'archives' => ['zip', 'rar', 'tar', 'gz', '7z', 'bz2'],
	'audio' => ['mp3', 'wav', 'ogg', 'flac', 'm4a', 'aac'],
	'video' => ['mp4', 'avi', 'mov', 'wmv', 'flv', 'webm', 'mkv'],
	'code' => ['php', 'js', 'css', 'html', 'htm', 'xml', 'json', 'yml', 'yaml', 'md', 'sql'],
	'fonts' => ['ttf', 'otf', 'woff', 'woff2', 'eot'],
] );

/**
 * Class SizeAnalyzer
 * Analyzes the size of various WordPress components.
 */
class SizeAnalyzer {
	/**
	 * Store historical size data for monitoring
	 *
	 * @var array
	 */
	private $history_option_name = 'clenex_disk_usage_history';


	/**
	 * Get the total size of a directory.
	 *
	 * @param string $directory Directory path.
	 * @param array  $exclude   Optional. Array of directory/file paths to exclude.
	 * @param array  $file_data Optional. Reference to an array to store file data for additional analysis.
	 * @return int Size in bytes.
	 */
	public function get_directory_size( $directory, $exclude = array(), &$file_data = null ) {
		$size = 0;

		if ( ! is_dir( $directory ) || ! is_readable( $directory ) ) {
			return $size;
		}

		$iterator = new \RecursiveIteratorIterator(
			new \RecursiveDirectoryIterator( $directory, \RecursiveDirectoryIterator::SKIP_DOTS )
		);

		foreach ( $iterator as $file ) {
			// Skip excluded paths
			foreach ( $exclude as $excluded_path ) {
				if ( strpos( $file->getPathname(), $excluded_path ) === 0 ) {
					continue 2; // Skip to the next file
				}
			}

			if ( $file->isFile() ) {
				$file_size = $file->getSize();
				$size += $file_size;

				// If file_data array is provided, collect additional information
				if ( is_array( $file_data ) ) {
					$file_path = $file->getPathname();
					$extension = strtolower( pathinfo( $file_path, PATHINFO_EXTENSION ) );
					
					// For duplicate detection, calculate MD5 hash of image files
					if ( isset( $file_data['file_checksums'] ) && in_array( $extension, CLENEX_FILE_TYPES['images'] ) ) {
						// Only process files under a certain size to avoid performance issues
						if ( $file_size < 10 * 1024 * 1024 ) { // 10MB max
							$md5 = md5_file( $file_path );
							if ( $md5 ) {
								$file_data['file_checksums'][] = [
									'path' => str_replace( trailingslashit( get_home_path() ), '', $file_path ),
									'size' => $file_size,
									'md5' => $md5,
									'extension' => $extension
								];
							}
						}
					}
					
					// Add to file type breakdown
					if ( isset( $file_data['file_types'] ) ) {
						$type_found = false;
						foreach ( CLENEX_FILE_TYPES as $type => $extensions ) {
							if ( in_array( $extension, $extensions ) ) {
								if ( ! isset( $file_data['file_types'][$type] ) ) {
									$file_data['file_types'][$type] = [
										'count' => 0,
										'size' => 0,
									];
								}
								$file_data['file_types'][$type]['count']++;
								$file_data['file_types'][$type]['size'] += $file_size;
								$type_found = true;
								break;
							}
						}
						
						// If no type found, add to 'other' category
						if ( ! $type_found ) {
							if ( ! isset( $file_data['file_types']['other'] ) ) {
								$file_data['file_types']['other'] = [
									'count' => 0,
									'size' => 0,
								];
							}
							$file_data['file_types']['other']['count']++;
							$file_data['file_types']['other']['size'] += $file_size;
						}
					}
					
					// Add to largest files list if it's large enough
					if ( isset( $file_data['largest_files'] ) && $file_size > 1024 * 1024 ) { // Only track files larger than 1MB
						$file_data['largest_files'][] = [
							'path' => str_replace( trailingslashit( get_home_path() ), '', $file_path ), // Store relative path
							'size' => $file_size,
							'modified' => $file->getMTime(),
						];
					}
				}
			}
		}

		return $size;
	}

	/**
	 * Get the size of the database.
	 *
	 * @return int Size in bytes.
	 */
	public function get_database_size() {
		global $wpdb;

		// Try to get cached size first
		$size = wp_cache_get( 'clenex_database_size', 'clenex' );

		if ( false === $size ) {
			$size = 0;
			// Get list of WordPress tables
			$size = (int) $wpdb->get_var($wpdb->prepare("SELECT SUM(data_length + index_length) AS size FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name LIKE %s", $wpdb->prefix . '%'));

			// Cache the result for 1 hour
			wp_cache_set( 'clenex_database_size', $size, 'clenex', HOUR_IN_SECONDS );
		}

		return $size;
	}

	/**
	 * Get the size of the uploads directory.
	 *
	 * @param array $exclude Optional. Array of directory/file paths to exclude.
	 * @param array $file_data Optional. Reference to an array to store file data for additional analysis.
	 * @return int Size in bytes.
	 */
	public function get_uploads_size( $exclude = array(), &$file_data = null ) {
		$upload_dir = wp_upload_dir();
		return $this->get_directory_size( $upload_dir['basedir'], $exclude, $file_data );
	}

	/**
	 * Get the size of the plugins directory.
	 *
	 * @param array $exclude Optional. Array of directory/file paths to exclude.
	 * @param array $file_data Optional. Reference to an array to store file data for additional analysis.
	 * @return int Size in bytes.
	 */
	public function get_plugins_size( $exclude = array(), &$file_data = null ) {
		$plugins_dir = plugin_dir_path(CLENEX_ROOT_FILE) . '../';
		return $this->get_directory_size( $plugins_dir, $exclude, $file_data );
	}

	/**
	 * Get the size of the themes directory.
	 *
	 * @param array $exclude Optional. Array of directory/file paths to exclude.
	 * @param array $file_data Optional. Reference to an array to store file data for additional analysis.
	 * @return int Size in bytes.
	 */
	public function get_themes_size( $exclude = array(), &$file_data = null ) {
		return $this->get_directory_size( get_theme_root(), $exclude, $file_data );
	}

	/**
	 * Get the size of WordPress core files.
	 *
	 * @return int Size in bytes.
	 */
	public function get_wordpress_size() {
		$size = 0;
		
		// Get size of WordPress core files (excluding wp-content)
		// Use content_url() and wp_normalize_path() to get the proper content directory path
		$wp_content_path = wp_normalize_path( WP_CONTENT_DIR );
		$size += $this->get_directory_size( trailingslashit( get_home_path() ), array( $wp_content_path ) );
		
		return $size;
	}

	/**
	 * Get the complete site size analysis.
	 *
	 * @param bool $include_file_types Whether to include file type breakdown.
	 * @param bool $include_largest_files Whether to include largest files list.
	 * @param bool $include_duplicates Whether to include duplicate media detection.
	 * @param bool $include_history Whether to include disk usage history.
	 * @return array Analysis results.
	 */
	public function get_site_size_analysis( $include_file_types = false, $include_largest_files = false, $include_duplicates = false, $include_history = false ) {
		// Initialize file data collection array if needed
		$file_data = null;
		if ( $include_file_types || $include_largest_files || $include_duplicates ) {
			$file_data = [];
			
			if ( $include_file_types ) {
				$file_data['file_types'] = [];
			}
			
			if ( $include_largest_files ) {
				$file_data['largest_files'] = [];
			}
			
			if ( $include_duplicates ) {
				$file_data['file_checksums'] = [];
			}
		}
		
		// Get sizes with file data collection
		$uploads_size = $this->get_uploads_size( [], $file_data );
		$plugins_size = $this->get_plugins_size( [], $file_data );
		$themes_size = $this->get_themes_size( [], $file_data );
		$database_size = $this->get_database_size();
		$wordpress_size = $this->get_wordpress_size();
		
		$total_size = $uploads_size + $plugins_size + $themes_size + $database_size + $wordpress_size;
		
		$result = array(
			'uploads'   => $uploads_size,
			'plugins'   => $plugins_size,
			'themes'    => $themes_size,
			'database'  => $database_size,
			'wordpress' => $wordpress_size,
			'total'     => $total_size,
		);
		
		// Add file type breakdown if requested
		if ( $include_file_types && isset( $file_data['file_types'] ) ) {
			$result['file_types'] = $file_data['file_types'];
		}
		
		// Add largest files if requested
		if ( $include_largest_files && isset( $file_data['largest_files'] ) ) {
			// Sort by size descending
			usort( $file_data['largest_files'], function( $a, $b ) {
				return $b['size'] - $a['size'];
			});
			
			// Limit to top 20
			$result['largest_files'] = array_slice( $file_data['largest_files'], 0, 20 );
		}
		
		// Add duplicate files if requested
		if ( $include_duplicates && isset( $file_data['file_checksums'] ) ) {
			$result['duplicate_files'] = $this->find_duplicate_files( $file_data['file_checksums'] );
		}
		
		// Add disk usage history if requested
		if ( $include_history ) {
			$result['disk_usage_history'] = $this->get_disk_usage_history();
			
			// Update history with current total
			$this->update_disk_usage_history( $total_size );
		}
		
		return $result;
	}

	/**
	 * Format bytes to human-readable format.
	 *
	 * @param int $bytes     The size in bytes.
	 * @param int $precision The number of decimal places to include.
	 * @return string Human-readable size.
	 */
	public function format_size( $bytes, $precision = 2 ) {
		$units = array( 'B', 'KB', 'MB', 'GB', 'TB' );
		
		$bytes = max( $bytes, 0 );
		$pow = floor( ( $bytes ? log( $bytes ) : 0 ) / log( 1024 ) );
		$pow = min( $pow, count( $units ) - 1 );
		
		$bytes /= pow( 1024, $pow );
		
		return round( $bytes, $precision ) . ' ' . $units[ $pow ];
	}
	
	/**
	 * Find duplicate files based on MD5 checksums
	 *
	 * @param array $file_checksums Array of file data with MD5 checksums
	 * @return array Array of duplicate file groups
	 */
	public function find_duplicate_files( $file_checksums ) {
		$md5_groups = [];
		$duplicates = [];
		$total_wasted_space = 0;
		
		// Group files by MD5 hash
		foreach ( $file_checksums as $file ) {
			$md5_groups[$file['md5']][] = $file;
		}
		
		// Find groups with more than one file (duplicates)
		foreach ( $md5_groups as $md5 => $files ) {
			if ( count( $files ) > 1 ) {
				// Calculate wasted space (size of all duplicates except one original)
				$group_size = $files[0]['size'] * (count($files) - 1);
				$total_wasted_space += $group_size;
				
				$duplicates[] = [
					'files' => $files,
					'count' => count($files),
					'wasted_bytes' => $group_size,
					'wasted_formatted' => $this->format_size($group_size)
				];
			}
		}
		
		// Sort by wasted space (largest first)
		usort( $duplicates, function( $a, $b ) {
			return $b['wasted_bytes'] - $a['wasted_bytes'];
		});
		
		return [
			'groups' => array_slice( $duplicates, 0, 10 ), // Limit to top 10 groups
			'total_groups' => count( $duplicates ),
			'total_duplicates' => array_sum( array_map( function($group) { return $group['count'] - 1; }, $duplicates ) ),
			'total_wasted_bytes' => $total_wasted_space,
			'total_wasted_formatted' => $this->format_size( $total_wasted_space )
		];
	}
	
	/**
	 * Get disk usage history
	 *
	 * @return array Disk usage history data
	 */
	public function get_disk_usage_history() {
		$history = get_option( $this->history_option_name, [] );
		
		// If empty, initialize with current size
		if ( empty( $history ) ) {
			$current_size = $this->get_site_size_analysis()['total'];
			$history = [
				[
					'timestamp' => time(),
					'size' => $current_size
				]
			];
			update_option( $this->history_option_name, $history );
		}
		
		// Calculate growth rates
		$result = [
			'data_points' => $history,
			'growth' => []
		];
		
		// Only calculate if we have at least 2 data points
		if ( count( $history ) >= 2 ) {
			$last = end( $history );
			$intervals = [
				'hour' => 3600,
				'day' => 86400,
				'week' => 604800,
				'month' => 2592000
			];
			
			foreach ( $intervals as $label => $seconds ) {
				// Find a data point approximately that far back
				$target_time = $last['timestamp'] - $seconds;
				$closest_point = null;
				$closest_diff = PHP_INT_MAX;
				
				foreach ( $history as $point ) {
					$diff = abs( $point['timestamp'] - $target_time );
					if ( $diff < $closest_diff ) {
						$closest_diff = $diff;
						$closest_point = $point;
					}
				}
				
				// Only include if we found a point and it's reasonably close to our target time
				if ( $closest_point && $closest_diff < $seconds * 0.5 ) {
					$size_diff = $last['size'] - $closest_point['size'];
					$time_diff = $last['timestamp'] - $closest_point['timestamp'];
					
					$result['growth'][$label] = [
						'bytes' => $size_diff,
						'formatted' => $this->format_size( $size_diff ),
						'percentage' => $closest_point['size'] > 0 ? round( ($size_diff / $closest_point['size']) * 100, 1 ) : 0,
						'is_growth' => $size_diff > 0
					];
				}
			}
		}
		
		return $result;
	}
	
	/**
	 * Update disk usage history with current size
	 *
	 * @param int $current_size Current total disk usage in bytes
	 * @return bool Whether the update was successful
	 */
	public function update_disk_usage_history( $current_size ) {
		$history = get_option( $this->history_option_name, [] );
		$current_time = time();
		
		// Only add a new data point if it's been at least 1 hour since the last one
		if ( empty( $history ) || ( $current_time - end( $history )['timestamp'] ) > 3600 ) {
			$history[] = [
				'timestamp' => $current_time,
				'size' => $current_size
			];
			
			// Keep only the last 30 data points
			if ( count( $history ) > 30 ) {
				$history = array_slice( $history, -30 );
			}
			
			return update_option( $this->history_option_name, $history );
		}
		
		return false;
	}

	/**
	 * Get the hosting storage quota and usage information.
	 * 
	 * @param int $quota_bytes The hosting storage quota in bytes. If not provided, will try to get from options.
	 * @return array The quota information.
	 */
	public function get_hosting_quota_info( $quota_bytes = null ) {
		// Get the quota from options if not provided
		if ( $quota_bytes === null ) {
			$quota_bytes = get_option( 'clenex_hosting_quota', 0 );
		}
		
		// Get the total site size
		$site_size = $this->get_total_site_size();
		
		// Calculate percentage used
		$percentage_used = $quota_bytes > 0 ? min( round( ( $site_size / $quota_bytes ) * 100, 1 ), 100 ) : 0;
		
		// Calculate remaining space
		$remaining_bytes = $quota_bytes > 0 ? max( $quota_bytes - $site_size, 0 ) : 0;
		
		return array(
			'quota_bytes' => $quota_bytes,
			'quota_formatted' => $this->format_size( $quota_bytes ),
			'used_bytes' => $site_size,
			'used_formatted' => $this->format_size( $site_size ),
			'remaining_bytes' => $remaining_bytes,
			'remaining_formatted' => $this->format_size( $remaining_bytes ),
			'percentage_used' => $percentage_used,
			'status' => $this->get_quota_status( $percentage_used ),
		);
	}
	
	/**
	 * Get the quota status based on percentage used.
	 * 
	 * @param float $percentage_used The percentage of quota used.
	 * @return string The status: 'good', 'warning', or 'critical'.
	 */
	private function get_quota_status( $percentage_used ) {
		if ( $percentage_used >= 90 ) {
			return 'critical';
		} elseif ( $percentage_used >= 75 ) {
			return 'warning';
		} else {
			return 'good';
		}
	}
	
	/**
	 * Save the hosting quota to the options table.
	 * 
	 * @param int $quota_bytes The hosting quota in bytes.
	 * @return bool True if the quota was saved, false otherwise.
	 */
	public function save_hosting_quota( $quota_bytes ) {
		return update_option( 'clenex_hosting_quota', intval( $quota_bytes ) );
	}
	
	/**
	 * Get image optimization report.
	 * 
	 * @return array The image optimization report.
	 */
	public function get_image_optimization_report() {
		$upload_dir = wp_upload_dir();
		$upload_path = $upload_dir['basedir'];
		
		// Initialize report data
		$report = array(
			'total_images' => 0,
			'large_images' => array(),
			'uncompressed_images' => array(),
			'non_web_friendly' => array(),
			'total_savings_potential' => 0,
		);
		
		// Get all image attachments from the media library
		$args = array(
			'post_type' => 'attachment',
			'post_mime_type' => array('image/jpeg', 'image/png', 'image/gif', 'image/bmp', 'image/tiff'),
			'post_status' => 'inherit',
			'posts_per_page' => -1,
		);
		
		$query = new \WP_Query( $args );
		
		if ( $query->have_posts() ) {
			while ( $query->have_posts() ) {
				$query->the_post();
				$attachment_id = get_the_ID();
				$file_path = get_attached_file( $attachment_id );
				
				// Skip if file doesn't exist
				if ( ! file_exists( $file_path ) ) {
					continue;
				}
				
				$report['total_images']++;
				$file_size = filesize( $file_path );
				$mime_type = get_post_mime_type( $attachment_id );
				$file_url = wp_get_attachment_url( $attachment_id );
				$file_name = basename( $file_path );
				
				// Check for large images (> 1MB)
				if ( $file_size > 1048576 ) { // 1MB in bytes
					$report['large_images'][] = array(
						'id' => $attachment_id,
						'name' => $file_name,
						'path' => $file_path,
						'url' => $file_url,
						'size_bytes' => $file_size,
						'size_formatted' => $this->format_size( $file_size ),
						'mime_type' => $mime_type,
					);
					
					// Estimate potential savings (assume 60% reduction for large images)
					$potential_savings = $file_size * 0.6;
					$report['total_savings_potential'] += $potential_savings;
				}
				
				// Check for uncompressed JPEGs
				if ( $mime_type === 'image/jpeg' ) {
					$is_compressed = $this->is_jpeg_compressed( $file_path );
					if ( ! $is_compressed ) {
						$report['uncompressed_images'][] = array(
							'id' => $attachment_id,
							'name' => $file_name,
							'path' => $file_path,
							'url' => $file_url,
							'size_bytes' => $file_size,
							'size_formatted' => $this->format_size( $file_size ),
							'mime_type' => $mime_type,
						);
						
						// Estimate potential savings (assume 40% reduction for uncompressed JPEGs)
						$potential_savings = $file_size * 0.4;
						$report['total_savings_potential'] += $potential_savings;
					}
				}
				
				// Check for non-web-friendly formats (BMP, TIFF, CMYK JPEGs)
				if ( $mime_type === 'image/bmp' || $mime_type === 'image/tiff' || $this->is_cmyk_image( $file_path ) ) {
					$report['non_web_friendly'][] = array(
						'id' => $attachment_id,
						'name' => $file_name,
						'path' => $file_path,
						'url' => $file_url,
						'size_bytes' => $file_size,
						'size_formatted' => $this->format_size( $file_size ),
						'mime_type' => $mime_type,
						'issue' => $this->get_image_issue_type( $file_path, $mime_type ),
					);
					
					// Estimate potential savings (assume 50% reduction for non-web-friendly formats)
					$potential_savings = $file_size * 0.5;
					$report['total_savings_potential'] += $potential_savings;
				}
			}
			
			wp_reset_postdata();
		}
		
		// Format total potential savings
		$report['total_savings_potential_formatted'] = $this->format_size( $report['total_savings_potential'] );
		
		// Sort large images by size (descending)
		usort( $report['large_images'], function( $a, $b ) {
			return $b['size_bytes'] - $a['size_bytes'];
		});
		
		// Limit to top 20 largest images
		$report['large_images'] = array_slice( $report['large_images'], 0, 20 );
		
		return $report;
	}
	
	/**
	 * Check if a JPEG image is compressed.
	 * 
	 * @param string $file_path The path to the image file.
	 * @return bool True if the image is compressed, false otherwise.
	 */
	private function is_jpeg_compressed( $file_path ) {
		// Simple heuristic: if file size / dimensions ratio is low, it's likely compressed
		if ( function_exists( 'getimagesize' ) ) {
			$image_info = getimagesize( $file_path );
			if ( $image_info && isset( $image_info[0] ) && isset( $image_info[1] ) ) {
				$width = $image_info[0];
				$height = $image_info[1];
				$file_size = filesize( $file_path );
				
				// Calculate bytes per pixel
				$bytes_per_pixel = $file_size / ( $width * $height );
				
				// If less than 1 byte per pixel, consider it compressed
				return $bytes_per_pixel < 1;
			}
		}
		
		// Default to true if we can't determine
		return true;
	}
	
	/**
	 * Check if an image is in CMYK color space.
	 * 
	 * @param string $file_path The path to the image file.
	 * @return bool True if the image is CMYK, false otherwise.
	 */
	private function is_cmyk_image( $file_path ) {
		if ( function_exists( 'exif_imagetype' ) && function_exists( 'exif_read_data' ) ) {
			$image_type = exif_imagetype( $file_path );
			
			// Only JPEGs can be CMYK
			if ( $image_type === IMAGETYPE_JPEG ) {
				try {
					$exif = @exif_read_data( $file_path );
					if ( $exif && isset( $exif['ComponentsConfiguration'] ) ) {
						// CMYK typically has 4 components
						return strpos( $exif['ComponentsConfiguration'], 'CMYK' ) !== false;
					}
				} catch ( \Exception $e ) {
					// Ignore errors
				}
			}
		}
		
		return false;
	}
	
	/**
	 * Get the issue type for a problematic image.
	 * 
	 * @param string $file_path The path to the image file.
	 * @param string $mime_type The MIME type of the image.
	 * @return string The issue type.
	 */
	private function get_image_issue_type( $file_path, $mime_type ) {
		if ( $mime_type === 'image/bmp' ) {
			return 'BMP format';
		} elseif ( $mime_type === 'image/tiff' ) {
			return 'TIFF format';
		} elseif ( $this->is_cmyk_image( $file_path ) ) {
			return 'CMYK color space';
		}
		
		return 'Unknown issue';
	}
}
