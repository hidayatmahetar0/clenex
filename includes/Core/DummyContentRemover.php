<?php
/**
 * Dummy Content Remover class.
 *
 * @package Clenex
 */

namespace Clenex\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DummyContentRemover
 * Scans and manages dummy content in WordPress.
 */
class DummyContentRemover {

	/**
	 * Default dummy content titles.
	 *
	 * @var array
	 */
	private $default_titles = array(
		'Hello World',
		'Sample Page',
		'Just another WordPress site',
		'Welcome to WordPress',
		'Test Page',
		'Test Post',
		'Lorem Ipsum',
		'Sample Post',
	);

	/**
	 * Lorem ipsum patterns to detect.
	 *
	 * @var array
	 */
	private $lorem_patterns = array(
		'lorem ipsum',
		'dolor sit amet',
		'consectetur adipiscing',
		'sed do eiusmod',
		'tempor incididunt',
	);

	/**
	 * Get potential dummy content.
	 *
	 * @param array $args Arguments for the search.
	 * @return array List of potential dummy content.
	 */
	public function get_dummy_content( $args = array() ) {
		$defaults = array(
			'post_types'        => array( 'post', 'page' ),
			'min_word_count'    => 0,
			'max_word_count'    => 50,
			'check_titles'      => true,
			'check_content'     => true,
			'check_lorem'       => true,
			'date_before'       => '', // Format: Y-m-d
			'include_trashed'   => false,
		);

		$args = wp_parse_args( $args, $defaults );
		$results = array();

		// Set up post status based on include_trashed
		$post_status = array( 'publish', 'draft', 'pending', 'private', 'future' );
		if ( $args['include_trashed'] ) {
			$post_status[] = 'trash';
		}

		// Build query args
		$query_args = array(
			'post_type'      => $args['post_types'],
			'post_status'    => $post_status,
			'posts_per_page' => -1,
			'orderby'        => 'date',
			'order'          => 'DESC',
		);

		// Add date filter if specified
		if ( ! empty( $args['date_before'] ) ) {
			$query_args['date_query'] = array(
				array(
					'before'    => $args['date_before'],
					'inclusive' => true,
				),
			);
		}

		// Get posts
		$posts = get_posts( $query_args );

		foreach ( $posts as $post ) {
			$is_dummy = false;
			$reasons = array();

			// Check title against default titles
			if ( $args['check_titles'] && $this->is_default_title( $post->post_title ) ) {
				$is_dummy = true;
				$reasons[] = 'Default title';
			}

			// Check content word count
			$word_count = str_word_count( wp_strip_all_tags( $post->post_content ) );
			if ( $word_count >= $args['min_word_count'] && $word_count <= $args['max_word_count'] ) {
				$is_dummy = true;
				$reasons[] = 'Short content (' . $word_count . ' words)';
			}

			// Check for lorem ipsum content
			if ( $args['check_lorem'] && $this->contains_lorem_ipsum( $post->post_content ) ) {
				$is_dummy = true;
				$reasons[] = 'Contains lorem ipsum text';
			}

			if ( $is_dummy ) {
				$results[] = array(
					'ID'           => $post->ID,
					'title'        => $post->post_title,
					'post_type'    => $post->post_type,
					'date'         => $post->post_date,
					'status'       => $post->post_status,
					'word_count'   => $word_count,
					'excerpt'      => $this->get_short_excerpt( $post->post_content ),
					'reasons'      => $reasons,
					'edit_url'     => get_edit_post_link( $post->ID, 'raw' ),
					'view_url'     => get_permalink( $post->ID ),
				);
			}
		}

		return $results;
	}

	/**
	 * Check if a title matches default dummy content titles.
	 *
	 * @param string $title The post title.
	 * @return bool Whether the title matches default titles.
	 */
	private function is_default_title( $title ) {
		// Check exact matches
		if ( in_array( $title, $this->default_titles, true ) ) {
			return true;
		}

		// Check partial matches (case insensitive)
		foreach ( $this->default_titles as $default_title ) {
			if ( stripos( $title, $default_title ) !== false ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Check if content contains lorem ipsum text.
	 *
	 * @param string $content The post content.
	 * @return bool Whether the content contains lorem ipsum.
	 */
	private function contains_lorem_ipsum( $content ) {
		$content = strtolower( $content );

		foreach ( $this->lorem_patterns as $pattern ) {
			if ( stripos( $content, $pattern ) !== false ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Get a short excerpt from content.
	 *
	 * @param string $content The post content.
	 * @param int    $length  The excerpt length.
	 * @return string The excerpt.
	 */
	private function get_short_excerpt( $content, $length = 100 ) {
		$content = wp_strip_all_tags( $content );
		$content = str_replace( array( "\n", "\r" ), ' ', $content );
		
		if ( strlen( $content ) > $length ) {
			$content = substr( $content, 0, $length ) . '...';
		}
		
		return $content;
	}

	/**
	 * Delete or trash posts.
	 *
	 * @param array $post_ids  Array of post IDs to delete.
	 * @param bool  $force_delete Whether to bypass trash and delete permanently.
	 * @return array Results of the operation.
	 */
	public function delete_posts( $post_ids, $force_delete = false ) {
		$results = array(
			'success' => array(),
			'failed'  => array(),
		);

		foreach ( $post_ids as $post_id ) {
			$post = get_post( $post_id );
			
			if ( ! $post ) {
				$results['failed'][] = array(
					'ID'    => $post_id,
					'error' => 'Post not found',
				);
				continue;
			}

			$result = wp_delete_post( $post_id, $force_delete );

			if ( $result ) {
				$results['success'][] = array(
					'ID'    => $post_id,
					'title' => $post->post_title,
				);
			} else {
				$results['failed'][] = array(
					'ID'    => $post_id,
					'title' => $post->post_title,
					'error' => 'Failed to delete',
				);
			}
		}

		return $results;
	}

	/**
	 * Get available post types.
	 *
	 * @return array List of post types.
	 */
	public function get_post_types() {
		$post_types = get_post_types( array( 'public' => true ), 'objects' );
		$result = array();

		foreach ( $post_types as $post_type ) {
			// Skip attachments
			if ( $post_type->name === 'attachment' ) {
				continue;
			}

			$result[] = array(
				'name'  => $post_type->name,
				'label' => $post_type->label,
			);
		}

		return $result;
	}
}
