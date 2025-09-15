<?php
/**
 * Broken Links Redirector class.
 *
 * @package Clenex
 */

namespace Clenex\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class BrokenLinksRedirector
 * Manages 404 redirects and broken link handling.
 */
class BrokenLinksRedirector {

	/**
	 * Option name for storing redirect rules.
	 *
	 * @var string
	 */
	private $option_name = 'clenex_redirect_rules';

	/**
	 * Option name for redirect settings.
	 *
	 * @var string
	 */
	private $settings_option_name = 'clenex_redirect_settings';

	/**
	 * Option name for 404 logs.
	 *
	 * @var string
	 */
	private $logs_option_name = 'clenex_404_logs';

	/**
	 * Default redirect settings.
	 *
	 * @var array
	 */
	private $default_settings = array(
		'redirect_mode'     => 'custom_404', // Options: 'homepage', 'custom_url', 'custom_404'
		'custom_url'        => '',
		'auto_redirect'     => false,
		'log_404s'          => true,
		'max_logs'          => 100,
		'exclude_patterns'  => array(
			'/wp-content/uploads/.*\.(jpg|jpeg|png|gif|webp|svg|pdf)$',
			'/favicon\.ico$',
			'/robots\.txt$',
			'/wp-json/',
		),
	);

	/**
	 * Constructor.
	 */
	public function __construct() {
		// Initialize hooks.
		add_action( 'template_redirect', array( $this, 'handle_404' ) );
	}

	/**
	 * Handle 404 errors.
	 */
	public function handle_404() {
		// Only process if it's a 404 page.
		if ( ! is_404() ) {
			return;
		}

		// Get current URL.
		$current_url = $this->get_current_url();
		
		// Get settings.
		$settings = $this->get_settings();

		// Check if URL should be excluded.
		if ( $this->is_excluded( $current_url, $settings['exclude_patterns'] ) ) {
			return;
		}

		// Log the 404 if enabled.
		if ( $settings['log_404s'] ) {
			$this->log_404( $current_url );
		}

		// Get redirect rules.
		$redirect_rules = $this->get_redirect_rules();

		// Check if we have a specific rule for this URL.
		if ( isset( $redirect_rules[ $current_url ] ) ) {
			$target_url = $redirect_rules[ $current_url ];
			
			// Prevent redirect loops.
			if ( $target_url !== $current_url ) {
				wp_redirect( $target_url, 301 );
				exit;
			}
		}

		// If auto-redirect is enabled, handle according to settings.
		if ( $settings['auto_redirect'] ) {
			switch ( $settings['redirect_mode'] ) {
				case 'homepage':
					wp_redirect( home_url(), 302 );
					exit;
				case 'custom_url':
					if ( ! empty( $settings['custom_url'] ) ) {
						wp_redirect( $settings['custom_url'], 302 );
						exit;
					}
					break;
				case 'custom_404':
				default:
					// Do nothing, let WordPress handle the 404.
					break;
			}
		}
	}

	/**
	 * Get the current URL.
	 *
	 * @return string The current URL.
	 */
	private function get_current_url() {
			return isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
	}

	/**
	 * Check if a URL should be excluded from processing.
	 *
	 * @param string $url      The URL to check.
	 * @param array  $patterns Array of regex patterns to exclude.
	 * @return bool Whether the URL should be excluded.
	 */
	private function is_excluded( $url, $patterns ) {
		foreach ( $patterns as $pattern ) {
			if ( preg_match( '#' . $pattern . '#i', $url ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Log a 404 error.
	 *
	 * @param string $url The URL that caused the 404.
	 */
	private function log_404( $url ) {
		$logs = $this->get_404_logs();
		$settings = $this->get_settings();
		
		// Create log entry.
		$log_entry = array(
			'url'       => $url,
			'referer'   => isset( $_SERVER['HTTP_REFERER'] ) ? esc_url_raw( wp_unslash( $_SERVER['HTTP_REFERER'] ) ) : '',
			'user_agent' => isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '',
			'ip'        => $this->get_client_ip(),
			'timestamp' => current_time( 'timestamp' ),
		);
		
		// Add to the beginning of the array.
		array_unshift( $logs, $log_entry );
		
		// Limit the number of logs.
		if ( count( $logs ) > $settings['max_logs'] ) {
			$logs = array_slice( $logs, 0, $settings['max_logs'] );
		}
		
		// Save logs.
		update_option( $this->logs_option_name, $logs );
	}

	/**
	 * Get client IP address.
	 *
	 * @return string The client IP address.
	 */
	private function get_client_ip() {
		$ip = '';
		
		if ( ! empty( $_SERVER['HTTP_CLIENT_IP'] ) ) {
			$ip = sanitize_text_field( wp_unslash( $_SERVER['HTTP_CLIENT_IP'] ) );
		} elseif ( ! empty( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) {
			$ip = sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_FORWARDED_FOR'] ) );
		} else {
			$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		}
		
		return sanitize_text_field( $ip );
	}

	/**
	 * Get all redirect rules.
	 *
	 * @return array Array of redirect rules.
	 */
	public function get_redirect_rules() {
		$rules = get_option( $this->option_name, array() );
		
		// Ensure we always return an array
		if (!is_array($rules)) {
			$rules = array();
			update_option( $this->option_name, $rules );
		}
		
		return $rules;
	}

	/**
	 * Add or update a redirect rule.
	 *
	 * @param string $from_url The URL to redirect from.
	 * @param string $to_url   The URL to redirect to.
	 * @return bool Whether the rule was added or updated.
	 */
	public function add_redirect_rule( $from_url, $to_url ) {
		$rules = $this->get_redirect_rules();
		
		// Normalize URLs.
		$from_url = $this->normalize_url( $from_url );
		$to_url = $this->normalize_url( $to_url );
		
		// Don't allow redirect loops.
		if ( $from_url === $to_url ) {
			return false;
		}
		
		// Add or update rule.
		$rules[ $from_url ] = $to_url;
		
		// Save rules.
		return update_option( $this->option_name, $rules );
	}

	/**
	 * Delete a redirect rule.
	 *
	 * @param string $from_url The URL to delete the rule for.
	 * @return bool Whether the rule was deleted.
	 */
	public function delete_redirect_rule( $from_url ) {
		$rules = $this->get_redirect_rules();
		
		// Normalize URL.
		$from_url = $this->normalize_url( $from_url );
		
		// Check if rule exists.
		if ( ! isset( $rules[ $from_url ] ) ) {
			return false;
		}
		
		// Remove rule.
		unset( $rules[ $from_url ] );
		
		// Save rules.
		return update_option( $this->option_name, $rules );
	}

	/**
	 * Normalize a URL for consistent storage.
	 *
	 * @param string $url The URL to normalize.
	 * @return string The normalized URL.
	 */
	private function normalize_url( $url ) {
		// Ensure URL starts with a slash if it's a relative URL.
		if ( strpos( $url, 'http' ) !== 0 && strpos( $url, '/' ) !== 0 ) {
			$url = '/' . $url;
		}
		
		// Remove trailing slash for consistency.
		$url = rtrim( $url, '/' );
		
		return $url;
	}

	/**
	 * Get redirect settings.
	 *
	 * @return array The redirect settings.
	 */
	public function get_settings() {
		$settings = get_option( $this->settings_option_name, $this->default_settings );
		
		// Ensure we always return an array
		if (!is_array($settings)) {
			$settings = $this->default_settings;
			update_option( $this->settings_option_name, $settings );
		}
		
		return wp_parse_args( $settings, $this->default_settings );
	}

	/**
	 * Update redirect settings.
	 *
	 * @param array $settings The settings to update.
	 * @return bool Whether the settings were updated.
	 */
	public function update_settings( $settings ) {
		$current_settings = $this->get_settings();
		$new_settings = wp_parse_args( $settings, $current_settings );
		
		return update_option( $this->settings_option_name, $new_settings );
	}

	/**
	 * Get 404 logs.
	 *
	 * @param int $limit Optional. Number of logs to return. Default 0 (all).
	 * @return array Array of 404 logs.
	 */
	public function get_404_logs( $limit = 0 ) {
		$logs = get_option( $this->logs_option_name, array() );
		
		if ( ! is_array( $logs ) ) {
			$logs = array();
			update_option( $this->logs_option_name, $logs );
		}
		
		if ( $limit > 0 && count( $logs ) > $limit ) {
			$logs = array_slice( $logs, 0, $limit );
		}
		
		return $logs;
	}

	/**
	 * Clear 404 logs.
	 *
	 * @return bool Whether the logs were cleared.
	 */
	public function clear_404_logs() {
		return update_option( $this->logs_option_name, array() );
	}

	/**
	 * Get suggested redirects based on 404 logs.
	 *
	 * @param int $limit Optional. Number of suggestions to return. Default 10.
	 * @return array Array of suggested redirects.
	 */
	public function get_suggested_redirects( $limit = 10 ) {
		$logs = $this->get_404_logs();
		$suggestions = array();
		$url_counts = array();
		
		// Count occurrences of each URL.
		foreach ( $logs as $log ) {
			if (!isset($log['url'])) {
				continue;
			}
			
			$url = $log['url'];
			
			if ( ! isset( $url_counts[ $url ] ) ) {
				$url_counts[ $url ] = 0;
			}
			
			$url_counts[ $url ]++;
		}
		
		// Sort by count (descending).
		arsort( $url_counts );
		
		// Get top URLs.
		$top_urls = array_slice( $url_counts, 0, $limit, true );
		
		// Generate suggestions.
		foreach ( $top_urls as $url => $count ) {
			// Try to find a similar post or page.
			$suggested_target = $this->find_similar_content( $url );
			
			$suggestions[] = array(
				'from_url'   => $url,
				'to_url'     => $suggested_target ? $suggested_target : '',
				'confidence' => 0.7,
				'reason'     => 'Based on URL similarity',
				'hits'       => $count
			);
		}
		
		return $suggestions;
	}

	/**
	 * Find similar content for a 404 URL.
	 *
	 * @param string $url The URL to find similar content for.
	 * @return string|null The URL of similar content, or null if none found.
	 */
	private function find_similar_content( $url ) {
		// Extract potential slug from URL.
		$path = wp_parse_url( $url, PHP_URL_PATH );
		$slug = basename( $path );
		
		// Remove common file extensions.
		$slug = preg_replace( '/\.(html|php|aspx?)$/', '', $slug );
		
		// Search for posts with similar slug.
		$args = array(
			'name'        => $slug,
			'post_type'   => array( 'post', 'page' ),
			'post_status' => 'publish',
			'numberposts' => 1,
		);
		
		$posts = get_posts( $args );
		
		if ( ! empty( $posts ) ) {
			return get_permalink( $posts[0]->ID );
		}
		
		// If no exact match, try a search.
		$search_terms = str_replace( array( '-', '_' ), ' ', $slug );
		
		$args = array(
			's'           => $search_terms,
			'post_type'   => array( 'post', 'page' ),
			'post_status' => 'publish',
			'numberposts' => 1,
		);
		
		$posts = get_posts( $args );
		
		if ( ! empty( $posts ) ) {
			return get_permalink( $posts[0]->ID );
		}
		
		return null;
	}
}
