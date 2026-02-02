<?php
/**
 * GitHub API client for fetching repo contents and rendering markdown.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class GHMD_GitHub_API {

	private $token = '';

	public function __construct() {
		$settings    = get_option( 'ghmd_settings', array() );
		$this->token = isset( $settings['github_token'] ) ? $settings['github_token'] : '';
	}

	/**
	 * Validate repo format (owner/repo with safe characters).
	 */
	private function validate_repo( string $repo ): bool {
		return (bool) preg_match( '#^[\w.\-]+/[\w.\-]+$#', $repo );
	}

	/**
	 * Fetch directory contents from GitHub Contents API.
	 *
	 * @return array|WP_Error Array of items or error.
	 */
	public function get_contents( string $repo, string $path = '', string $branch = 'main' ) {
		if ( ! $this->validate_repo( $repo ) ) {
			return new WP_Error( 'ghmd_invalid_repo', 'Invalid repository format. Use owner/repo.' );
		}

		$url = sprintf(
			'https://api.github.com/repos/%s/contents/%s',
			$repo,
			ltrim( $path, '/' )
		);

		$url = add_query_arg( 'ref', $branch, $url );

		$response = wp_remote_get( $url, $this->get_request_args() );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = wp_remote_retrieve_response_code( $response );

		if ( 200 !== $code ) {
			return $this->api_error( $code, $response );
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( ! is_array( $body ) ) {
			return new WP_Error( 'ghmd_parse_error', 'Failed to parse GitHub API response.' );
		}

		return $body;
	}

	/**
	 * Recursively build a directory tree of .md files.
	 *
	 * @return array|WP_Error Nested array of items.
	 */
	public function get_tree( string $repo, string $path = '', string $branch = 'main' ) {
		$contents = $this->get_contents( $repo, $path, $branch );

		if ( is_wp_error( $contents ) ) {
			return $contents;
		}

		$tree = array();

		foreach ( $contents as $item ) {
			if ( 'dir' === $item['type'] ) {
				$children = $this->get_tree( $repo, $item['path'], $branch );

				if ( is_wp_error( $children ) ) {
					continue;
				}

				// Only include directories that contain .md files.
				if ( ! empty( $children ) ) {
					$tree[] = array(
						'name'     => $item['name'],
						'path'     => $item['path'],
						'type'     => 'dir',
						'children' => $children,
					);
				}
			} elseif ( 'file' === $item['type'] && $this->is_markdown( $item['name'] ) ) {
				$tree[] = array(
					'name' => $item['name'],
					'path' => $item['path'],
					'type' => 'file',
				);
			}
		}

		// Sort: directories first, then files, alphabetical within each.
		usort( $tree, function ( $a, $b ) {
			if ( $a['type'] !== $b['type'] ) {
				return 'dir' === $a['type'] ? -1 : 1;
			}
			return strcasecmp( $a['name'], $b['name'] );
		});

		return $tree;
	}

	/**
	 * Fetch raw content of a single file.
	 *
	 * @return string|WP_Error Raw file content or error.
	 */
	public function get_raw_file( string $repo, string $filepath, string $branch = 'main' ) {
		if ( ! $this->validate_repo( $repo ) ) {
			return new WP_Error( 'ghmd_invalid_repo', 'Invalid repository format. Use owner/repo.' );
		}

		$url = sprintf(
			'https://api.github.com/repos/%s/contents/%s',
			$repo,
			ltrim( $filepath, '/' )
		);

		$url = add_query_arg( 'ref', $branch, $url );

		$args = $this->get_request_args( array(
			'Accept' => 'application/vnd.github.raw+json',
		) );

		$response = wp_remote_get( $url, $args );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = wp_remote_retrieve_response_code( $response );

		if ( 200 !== $code ) {
			return $this->api_error( $code, $response );
		}

		return wp_remote_retrieve_body( $response );
	}

	/**
	 * Render markdown to HTML via the GitHub Markdown API.
	 *
	 * @return string|WP_Error Rendered HTML or error.
	 */
	public function render_markdown( string $markdown, string $repo ) {
		if ( ! $this->validate_repo( $repo ) ) {
			return new WP_Error( 'ghmd_invalid_repo', 'Invalid repository format. Use owner/repo.' );
		}

		$args = $this->get_request_args( array(
			'Content-Type' => 'application/json',
		) );

		$args['body'] = wp_json_encode( array(
			'text'    => $markdown,
			'mode'    => 'gfm',
			'context' => $repo,
		) );

		$response = wp_remote_post( 'https://api.github.com/markdown', $args );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = wp_remote_retrieve_response_code( $response );

		if ( 200 !== $code ) {
			return $this->api_error( $code, $response );
		}

		return wp_remote_retrieve_body( $response );
	}

	/**
	 * Build HTTP request args with optional auth header.
	 */
	private function get_request_args( array $extra_headers = array() ): array {
		$headers = array(
			'Accept'     => 'application/vnd.github+json',
			'User-Agent' => 'WordPress-GHMD-Plugin/1.0',
		);

		if ( ! empty( $this->token ) ) {
			$headers['Authorization'] = 'Bearer ' . $this->token;
		}

		return array(
			'headers' => array_merge( $headers, $extra_headers ),
			'timeout' => 15,
		);
	}

	/**
	 * Create a WP_Error from an API response.
	 */
	private function api_error( int $code, $response ): WP_Error {
		$body    = json_decode( wp_remote_retrieve_body( $response ), true );
		$message = isset( $body['message'] ) ? $body['message'] : 'GitHub API error.';

		if ( 403 === $code ) {
			$message = 'GitHub API rate limit exceeded. Please configure a personal access token in Settings > GitHub Markdown.';
		} elseif ( 404 === $code ) {
			$message = 'Repository or path not found. Please check the repo name and path.';
		}

		return new WP_Error( 'ghmd_api_error_' . $code, $message );
	}

	/**
	 * Check if a filename is a markdown file.
	 */
	private function is_markdown( string $name ): bool {
		$ext = strtolower( pathinfo( $name, PATHINFO_EXTENSION ) );
		return in_array( $ext, array( 'md', 'markdown', 'mdown', 'mkd' ), true );
	}
}
