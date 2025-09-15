<?php
/**
 * File Tweaker class.
 *
 * @package Clenex
 */

namespace Clenex\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class FileTweaker
 * Manages .htaccess and robots.txt file editing with safety features.
 */
class FileTweaker {
	/**
	 * WP_Filesystem instance
	 *
	 * @var WP_Filesystem_Base
	 */
	private $wp_filesystem;

	/**
	 * Initialize WP_Filesystem
	 *
	 * @return bool Whether filesystem was initialized
	 */
	private function init_filesystem() {
		global $wp_filesystem;

		if ( ! function_exists( 'WP_Filesystem' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}

		if ( ! WP_Filesystem() ) {
			return false;
		}

		$this->wp_filesystem = $wp_filesystem;
		return true;
	}

	/**
	 * Backup directory path.
	 *
	 * @var string
	 */
	private $backup_dir;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$upload_dir = wp_upload_dir();
		$this->backup_dir = $upload_dir['basedir'] . '/clenex-backups';
		
		// Create backup directory if it doesn't exist
		if ( ! file_exists( $this->backup_dir ) ) {
			wp_mkdir_p( $this->backup_dir );
			
			// Create .htaccess to protect backup directory
			$protection_file = $this->backup_dir . '/.htaccess';
			if ( ! file_exists( $protection_file ) ) {
				file_put_contents( $protection_file, "Deny from all\n" );
			}
		}
	}

	/**
	 * Get the content of .htaccess file.
	 *
	 * @return array File content and status.
	 */
	public function get_htaccess_content() {
		$htaccess_path = $this->get_htaccess_path();
		
		if ( ! file_exists( $htaccess_path ) ) {
			return array(
				'content' => '',
				'exists'  => false,
				'writable' => $this->init_filesystem() && $this->wp_filesystem->is_writable( dirname( $htaccess_path ) ),
				'path'    => $htaccess_path,
			);
		}
		
		return array(
			'content'  => $this->init_filesystem() ? $this->wp_filesystem->get_contents( $htaccess_path ) : '',
			'exists'   => true,
			'writable' => $this->init_filesystem() && $this->wp_filesystem->is_writable( $htaccess_path ),
			'path'     => $htaccess_path,
		);
	}

	/**
	 * Get the content of robots.txt file.
	 *
	 * @return array File content and status.
	 */
	public function get_robots_content() {
		$robots_path = $this->get_robots_path();
		
		if ( ! file_exists( $robots_path ) ) {
			return array(
				'content' => $this->get_default_robots_content(),
				'exists'  => false,
				'writable' => $this->init_filesystem() && $this->wp_filesystem->is_writable( dirname( $robots_path ) ),
				'path'    => $robots_path,
			);
		}
		
		return array(
			'content'  => $this->init_filesystem() ? $this->wp_filesystem->get_contents( $robots_path ) : '',
			'exists'   => true,
			'writable' => $this->init_filesystem() && $this->wp_filesystem->is_writable( $robots_path ),
			'path'     => $robots_path,
		);
	}

	/**
	 * Update .htaccess file content.
	 *
	 * @param string $content New content for the file.
	 * @return array Result of the operation.
	 */
	public function update_htaccess( $content ) {
		$htaccess_path = $this->get_htaccess_path();
		
		// Validate the .htaccess content
		$validation = $this->validate_htaccess( $content );
		if ( ! $validation['valid'] ) {
			return array(
				'success' => false,
				'message' => $validation['message'],
			);
		}
		
		// Create backup
		$backup_result = $this->backup_file( $htaccess_path, 'htaccess' );
		if ( ! $backup_result['success'] ) {
			return $backup_result;
		}
		
		// Update the file
		$result = file_put_contents( $htaccess_path, $content );
		
		if ( false === $result ) {
			return array(
				'success' => false,
				'message' => 'Failed to write to .htaccess file.',
			);
		}
		
		return array(
			'success' => true,
			'message' => '.htaccess file updated successfully.',
			'backup'  => $backup_result['backup_file'],
		);
	}

	/**
	 * Update robots.txt file content.
	 *
	 * @param string $content New content for the file.
	 * @return array Result of the operation.
	 */
	public function update_robots( $content ) {
		$robots_path = $this->get_robots_path();
		
		// Validate the robots.txt content
		$validation = $this->validate_robots( $content );
		if ( ! $validation['valid'] ) {
			return array(
				'success' => false,
				'message' => $validation['message'],
			);
		}
		
		// Create backup if file exists
		if ( file_exists( $robots_path ) ) {
			$backup_result = $this->backup_file( $robots_path, 'robots' );
			if ( ! $backup_result['success'] ) {
				return $backup_result;
			}
		}
		
		// Update the file
		$result = file_put_contents( $robots_path, $content );
		
		if ( false === $result ) {
			return array(
				'success' => false,
				'message' => 'Failed to write to robots.txt file.',
			);
		}
		
		return array(
			'success' => true,
			'message' => 'robots.txt file updated successfully.',
			'backup'  => isset( $backup_result ) ? $backup_result['backup_file'] : null,
		);
	}

	/**
	 * Get suggested improvements for .htaccess.
	 *
	 * @return array List of suggested improvements.
	 */
	public function get_htaccess_suggestions() {
		$suggestions = array();
		$htaccess = $this->get_htaccess_content();
		$content = $htaccess['content'];
		
		// Check for HTTPS redirect
		if ( is_ssl() && ! preg_match( '/RewriteCond\s+%\{HTTPS\}\s+!=on/i', $content ) ) {
			$suggestions[] = array(
				'title'       => 'Add HTTP to HTTPS Redirect',
				'description' => 'Force all traffic to use HTTPS for better security.',
				'code'        => "# Force HTTPS\n<IfModule mod_rewrite.c>\nRewriteEngine On\nRewriteCond %{HTTPS} !=on\nRewriteRule ^(.*)$ https://%{HTTP_HOST}/$1 [R=301,L]\n</IfModule>",
				'type'        => 'security',
			);
		}
		
		// Check for browser caching
		if ( ! preg_match( '/ExpiresByType/i', $content ) ) {
			$suggestions[] = array(
				'title'       => 'Enable Browser Caching',
				'description' => 'Improve site speed by enabling browser caching for static assets.',
				'code'        => "# Enable browser caching\n<IfModule mod_expires.c>\nExpiresActive On\nExpiresByType image/jpg \"access plus 1 year\"\nExpiresByType image/jpeg \"access plus 1 year\"\nExpiresByType image/gif \"access plus 1 year\"\nExpiresByType image/png \"access plus 1 year\"\nExpiresByType image/svg+xml \"access plus 1 month\"\nExpiresByType text/css \"access plus 1 month\"\nExpiresByType text/html \"access plus 1 day\"\nExpiresByType application/pdf \"access plus 1 month\"\nExpiresByType application/javascript \"access plus 1 month\"\nExpiresByType application/x-javascript \"access plus 1 month\"\nExpiresByType application/x-shockwave-flash \"access plus 1 month\"\nExpiresByType image/x-icon \"access plus 1 year\"\nExpiresDefault \"access plus 1 month\"\n</IfModule>",
				'type'        => 'performance',
			);
		}
		
		// Check for protection of sensitive files
		if ( ! preg_match( '/wp-config\.php/i', $content ) ) {
			$suggestions[] = array(
				'title'       => 'Protect Sensitive Files',
				'description' => 'Block access to sensitive WordPress files.',
				'code'        => "# Protect sensitive files\n<FilesMatch \"^(wp-config\\.php|readme\\.html|license\\.txt)\">\nOrder Allow,Deny\nDeny from all\n</FilesMatch>",
				'type'        => 'security',
			);
		}
		
		// Check for directory browsing protection
		if ( ! preg_match( '/Options\s+-Indexes/i', $content ) ) {
			$suggestions[] = array(
				'title'       => 'Prevent Directory Browsing',
				'description' => 'Disable directory listing for better security.',
				'code'        => "# Disable directory browsing\nOptions -Indexes",
				'type'        => 'security',
			);
		}
		
		return $suggestions;
	}

	/**
	 * Get suggested improvements for robots.txt.
	 *
	 * @return array List of suggested improvements.
	 */
	public function get_robots_suggestions() {
		$suggestions = array();
		$robots = $this->get_robots_content();
		$content = $robots['content'];
		
		// Check for admin area blocking
		if ( ! preg_match( '/Disallow:\s+\/wp-admin\//i', $content ) ) {
			$suggestions[] = array(
				'title'       => 'Block Admin Area',
				'description' => 'Prevent search engines from indexing admin pages.',
				'code'        => "Disallow: /wp-admin/",
				'type'        => 'seo',
			);
		}
		
		// Check for blocking of WordPress system files
		if ( ! preg_match( '/Disallow:\s+\/wp-includes\//i', $content ) ) {
			$suggestions[] = array(
				'title'       => 'Block WordPress System Files',
				'description' => 'Prevent indexing of WordPress system files and directories.',
				'code'        => "Disallow: /wp-includes/\nDisallow: /wp-content/plugins/\nDisallow: /readme.html\nDisallow: /license.txt",
				'type'        => 'seo',
			);
		}
		
		// Check for XML sitemap
		if ( ! preg_match( '/Sitemap:/i', $content ) ) {
			$sitemap_url = site_url( 'sitemap.xml' );
			$suggestions[] = array(
				'title'       => 'Add XML Sitemap',
				'description' => 'Help search engines find and index your content.',
				'code'        => "Sitemap: $sitemap_url",
				'type'        => 'seo',
			);
		}
		
		// Check for crawl delay
		if ( ! preg_match( '/Crawl-delay:/i', $content ) ) {
			$suggestions[] = array(
				'title'       => 'Add Crawl Delay',
				'description' => 'Prevent server overload from aggressive crawling.',
				'code'        => "Crawl-delay: 10",
				'type'        => 'performance',
			);
		}
		
		return $suggestions;
	}

	/**
	 * Get list of available backups.
	 *
	 * @param string $type File type ('htaccess' or 'robots').
	 * @return array List of backup files.
	 */
	public function get_backups( $type ) {
		$backups = array();
		
		if ( ! in_array( $type, array( 'htaccess', 'robots' ), true ) ) {
			return $backups;
		}
		
		$files = glob( $this->backup_dir . '/' . $type . '_*.txt' );
		
		if ( ! empty( $files ) ) {
			foreach ( $files as $file ) {
				$timestamp = filemtime( $file );
				$backups[] = array(
					'file'      => basename( $file ),
					'timestamp' => $timestamp,
					'date'      => gmdate( 'Y-m-d H:i:s', $timestamp ),
				);
			}
			
			// Sort by timestamp (newest first)
			usort( $backups, function( $a, $b ) {
				return $b['timestamp'] - $a['timestamp'];
			} );
		}
		
		return $backups;
	}

	/**
	 * Restore a file from backup.
	 *
	 * @param string $backup_file Backup file name.
	 * @param string $type        File type ('htaccess' or 'robots').
	 * @return array Result of the operation.
	 */
	public function restore_backup( $backup_file, $type ) {
		if ( ! in_array( $type, array( 'htaccess', 'robots' ), true ) ) {
			return array(
				'success' => false,
				'message' => 'Invalid file type.',
			);
		}
		
		$backup_path = $this->backup_dir . '/' . $backup_file;
		
		if ( ! $this->init_filesystem() || ! $this->wp_filesystem->exists( $backup_path ) ) {
			return array(
				'success' => false,
				'message' => 'Backup file not found.',
			);
		}
		
		$target_path = ( 'htaccess' === $type ) ? $this->get_htaccess_path() : $this->get_robots_path();
		
		// Create a backup of the current file before restoring
		if ( file_exists( $target_path ) ) {
			$this->backup_file( $target_path, $type );
		}
		
		// Restore the backup
		$content = $this->wp_filesystem->get_contents( $backup_path );
		$result = $this->wp_filesystem->put_contents( $target_path, $content );
		
		if ( false === $result ) {
			return array(
				'success' => false,
				'message' => 'Failed to restore from backup.',
			);
		}
		
		return array(
			'success' => true,
			'message' => 'File restored successfully from backup.',
			'content' => $content,
		);
	}

	/**
	 * Create a backup of a file.
	 *
	 * @param string $file_path File path.
	 * @param string $type      File type ('htaccess' or 'robots').
	 * @return array Result of the operation.
	 */
	private function backup_file( $file_path, $type ) {
		if ( ! $this->init_filesystem() || ! $this->wp_filesystem->exists( $file_path ) ) {
			return array(
				'success' => false,
				'message' => 'File does not exist, cannot create backup.',
			);
		}
		
		$content = $this->wp_filesystem->get_contents( $file_path );
		$backup_file = $type . '_' . gmdate( 'Y-m-d_H-i-s' ) . '.txt';
		$backup_path = $this->backup_dir . '/' . $backup_file;
		
		$result = $this->wp_filesystem->put_contents( $backup_path, $content );
		
		if ( false === $result ) {
			return array(
				'success' => false,
				'message' => 'Failed to create backup file.',
			);
		}
		
		// Limit the number of backups to keep (keep last 10)
		$this->cleanup_old_backups( $type );
		
		return array(
			'success'     => true,
			'message'     => 'Backup created successfully.',
			'backup_file' => $backup_file,
		);
	}

	/**
	 * Clean up old backup files.
	 *
	 * @param string $type File type ('htaccess' or 'robots').
	 */
	private function cleanup_old_backups( $type ) {
		$max_backups = 10;
		$backups = $this->get_backups( $type );
		
		if ( count( $backups ) > $max_backups ) {
			$to_delete = array_slice( $backups, $max_backups );
			
			foreach ( $to_delete as $backup ) {
				$file_path = $this->backup_dir . '/' . $backup['file'];
				if ( file_exists( $file_path ) ) {
					wp_delete_file( $file_path );
				}
			}
		}
	}

	/**
	 * Validate .htaccess content.
	 *
	 * @param string $content File content to validate.
	 * @return array Validation result.
	 */
	private function validate_htaccess( $content ) {
		// Basic validation to prevent common mistakes
		
		// Check for unclosed tags
		if ( substr_count( $content, '<IfModule' ) !== substr_count( $content, '</IfModule>' ) ) {
			return array(
				'valid'   => false,
				'message' => 'Unclosed <IfModule> tags detected.',
			);
		}
		
		if ( substr_count( $content, '<Directory' ) !== substr_count( $content, '</Directory>' ) ) {
			return array(
				'valid'   => false,
				'message' => 'Unclosed <Directory> tags detected.',
			);
		}
		
		if ( substr_count( $content, '<Files' ) !== substr_count( $content, '</Files>' ) ) {
			return array(
				'valid'   => false,
				'message' => 'Unclosed <Files> tags detected.',
			);
		}
		
		// Check for RewriteEngine without mod_rewrite
		if ( preg_match( '/RewriteEngine\s+On/i', $content ) && ! preg_match( '/<IfModule\s+mod_rewrite\.c>/i', $content ) ) {
			return array(
				'valid'   => false,
				'message' => 'RewriteEngine used without mod_rewrite check. Wrap rewrite rules in <IfModule mod_rewrite.c> tags.',
			);
		}
		
		return array(
			'valid'   => true,
			'message' => 'Content appears valid.',
		);
	}

	/**
	 * Validate robots.txt content.
	 *
	 * @param string $content File content to validate.
	 * @return array Validation result.
	 */
	private function validate_robots( $content ) {
		// Basic validation for robots.txt
		
		// Check for valid user-agent lines
		$lines = explode( "\n", $content );
		$has_user_agent = false;
		
		foreach ( $lines as $line ) {
			$line = trim( $line );
			
			// Skip empty lines and comments
			if ( empty( $line ) || '#' === substr( $line, 0, 1 ) ) {
				continue;
			}
			
			// Check for User-agent line
			if ( preg_match( '/^User-agent:/i', $line ) ) {
				$has_user_agent = true;
				break;
			}
		}
		
		if ( ! $has_user_agent && ! empty( trim( $content ) ) ) {
			return array(
				'valid'   => false,
				'message' => 'No valid User-agent directive found. robots.txt should contain at least one User-agent line.',
			);
		}
		
		return array(
			'valid'   => true,
			'message' => 'Content appears valid.',
		);
	}

	/**
	 * Get the path to the .htaccess file.
	 *
	 * @return string Path to .htaccess file.
	 */
	private function get_htaccess_path() {
		// Use get_home_path() which is more reliable than ABSPATH for finding .htaccess
		// Make sure the function is available
		if (!function_exists('get_home_path')) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		return get_home_path() . '.htaccess';
	}

	/**
	 * Get the path to the robots.txt file.
	 *
	 * @return string Path to robots.txt file.
	 */
	private function get_robots_path() {
		// Use get_home_path() which is more reliable than ABSPATH for finding robots.txt
		// Make sure the function is available
		if (!function_exists('get_home_path')) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		return get_home_path() . 'robots.txt';
	}

	/**
	 * Get default robots.txt content.
	 *
	 * @return string Default robots.txt content.
	 */
	private function get_default_robots_content() {
		$site_url = wp_parse_url( site_url(), PHP_URL_HOST );
		$ajax_url = wp_parse_url( admin_url( 'admin-ajax.php' ), PHP_URL_PATH );
		
		return "User-agent: *\nDisallow: /wp-admin/\nAllow: {$ajax_url}\n\nUser-agent: *\nDisallow: /wp-includes/\n\nSitemap: " . site_url( 'sitemap.xml' );
	}
}
