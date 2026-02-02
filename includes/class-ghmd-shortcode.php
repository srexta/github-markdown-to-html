<?php
/**
 * Shortcode handler for [github_docs].
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class GHMD_Shortcode {

	private $api;

	public function __construct() {
		$this->api = new GHMD_GitHub_API();
	}

	/**
	 * Render [github_docs repo="owner/repo" path="" branch="main"].
	 */
	public function render( $atts ): string {
		$saved = get_option( 'ghmd_settings', array() );
		$atts  = shortcode_atts( array(
			'repo'   => isset( $saved['github_repo'] ) ? $saved['github_repo'] : '',
			'path'   => isset( $saved['github_path'] ) ? $saved['github_path'] : '',
			'branch' => isset( $saved['github_branch'] ) ? $saved['github_branch'] : 'main',
		), $atts, 'github_docs' );

		$repo   = sanitize_text_field( $atts['repo'] );
		$path   = sanitize_text_field( $atts['path'] );
		$branch = sanitize_text_field( $atts['branch'] );

		// Validate branch name (alphanumeric, dots, hyphens, underscores, slashes).
		if ( ! preg_match( '#^[\w.\-/]+$#', $branch ) ) {
			return '<div class="ghmd-error">Invalid <code>branch</code> attribute.</div>';
		}

		if ( empty( $repo ) || ! preg_match( '#^[\w.\-]+/[\w.\-]+$#', $repo ) ) {
			return '<div class="ghmd-error">Invalid or missing <code>repo</code> attribute. Use format: <code>owner/repo</code></div>';
		}

		// Determine which file to display.
		// No nonce on this GET param: it is a read-only, public shortcode and nonce
		// verification would break bookmarkable/shareable URLs. The value is sanitized
		// and validated via validate_filepath() below.
		$active_file = '';
		if ( isset( $_GET['ghmd_file'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$active_file = sanitize_text_field( wp_unslash( $_GET['ghmd_file'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( ! self::validate_filepath( $active_file ) ) {
				$active_file = '';
			}
		}

		// Fetch directory tree (cached).
		$ttl       = GHMD_Cache::get_ttl();
		$tree_key  = GHMD_Cache::build_key( 'tree', $repo, $branch, $path );
		$tree      = GHMD_Cache::get( $tree_key );

		if ( false === $tree ) {
			$tree = $this->api->get_tree( $repo, $path, $branch );
			if ( is_wp_error( $tree ) ) {
				return '<div class="ghmd-error">' . esc_html( $tree->get_error_message() ) . '</div>';
			}
			GHMD_Cache::set( $tree_key, $tree, $ttl );
		}

		// If no file selected, try to find README.md.
		if ( empty( $active_file ) ) {
			$active_file = $this->find_readme( $tree, $path );
		}

		// Render file content.
		$content_html = '';
		if ( ! empty( $active_file ) ) {
			$content_html = $this->render_file( $repo, $active_file, $branch, $path );
		} else {
			$content_html = '<p class="ghmd-placeholder">Select a file from the sidebar to view its content.</p>';
		}

		// Build output.
		ob_start();
		?>
		<div class="ghmd-container" data-repo="<?php echo esc_attr( $repo ); ?>" data-branch="<?php echo esc_attr( $branch ); ?>" data-path="<?php echo esc_attr( $path ); ?>">
			<nav class="ghmd-sidebar">
				<div class="ghmd-sidebar-header">
					<strong><?php echo esc_html( $repo ); ?></strong>
					<?php if ( ! empty( $path ) ) : ?>
						<span class="ghmd-path">/<?php echo esc_html( $path ); ?></span>
					<?php endif; ?>
					<span class="ghmd-branch"><?php echo esc_html( $branch ); ?></span>
				</div>
				<ul class="ghmd-tree">
					<?php echo $this->render_tree( $tree, $active_file ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</ul>
			</nav>
			<article class="ghmd-content">
				<?php echo $content_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</article>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Build the directory tree HTML.
	 */
	private function render_tree( array $tree, string $active_file ): string {
		$html = '';

		foreach ( $tree as $item ) {
			if ( 'dir' === $item['type'] ) {
				$is_open = $this->tree_contains_file( $item, $active_file );
				$class   = $is_open ? 'ghmd-dir open' : 'ghmd-dir';

				$html .= '<li class="' . esc_attr( $class ) . '">';
				$html .= '<a href="#" class="ghmd-dir-toggle" data-dir="' . esc_attr( $item['path'] ) . '">';
				$html .= '<span class="ghmd-icon ghmd-icon-dir"></span>';
				$html .= esc_html( $item['name'] );
				$html .= '</a>';

				if ( ! empty( $item['children'] ) ) {
					$html .= '<ul class="ghmd-subtree">';
					$html .= $this->render_tree( $item['children'], $active_file );
					$html .= '</ul>';
				}

				$html .= '</li>';
			} else {
				$is_active = ( $item['path'] === $active_file );
				$class     = $is_active ? 'ghmd-file active' : 'ghmd-file';

				$html .= '<li class="' . esc_attr( $class ) . '">';
				$html .= '<a href="#" data-file="' . esc_attr( $item['path'] ) . '">';
				$html .= '<span class="ghmd-icon ghmd-icon-file"></span>';
				$html .= esc_html( $item['name'] );
				$html .= '</a>';
				$html .= '</li>';
			}
		}

		return $html;
	}

	/**
	 * Fetch and render a single markdown file.
	 */
	private function render_file( string $repo, string $filepath, string $branch, string $base_path = '' ): string {
		$ttl      = GHMD_Cache::get_ttl();
		$html_key = GHMD_Cache::build_key( 'html', $repo, $branch, $filepath );
		$html     = GHMD_Cache::get( $html_key );

		if ( false === $html ) {
			$raw = $this->api->get_raw_file( $repo, $filepath, $branch );

			if ( is_wp_error( $raw ) ) {
				return '<div class="ghmd-error">' . esc_html( $raw->get_error_message() ) . '</div>';
			}

			$html = $this->api->render_markdown( $raw, $repo );

			if ( is_wp_error( $html ) ) {
				return '<div class="ghmd-error">' . esc_html( $html->get_error_message() ) . '</div>';
			}

			$html = $this->rewrite_urls( $html, $repo, $branch, dirname( $filepath ) );

			GHMD_Cache::set( $html_key, $html, $ttl );
		}

		return '<div class="ghmd-rendered">' . wp_kses_post( $html ) . '</div>';
	}

	/**
	 * Rewrite relative URLs in rendered HTML.
	 */
	private function rewrite_urls( string $html, string $repo, string $branch, string $base_path ): string {
		// Rewrite relative image sources to raw.githubusercontent.com.
		$html = preg_replace_callback(
			'/(src=["\'])(?!https?:\/\/)([^"\']+)(["\'])/i',
			function ( $matches ) use ( $repo, $branch, $base_path ) {
				$img_path = ltrim( $base_path . '/' . $matches[2], '/' );
				$url      = 'https://raw.githubusercontent.com/' . $repo . '/' . $branch . '/' . $img_path;
				return $matches[1] . esc_url( $url ) . $matches[3];
			},
			$html
		);

		// Rewrite relative .md links to AJAX-navigable links.
		$html = preg_replace_callback(
			'/(href=["\'])(?!https?:\/\/|#)([^"\']+\.md)(["\'])/i',
			function ( $matches ) use ( $base_path ) {
				$file_path = $matches[2];
				// Resolve relative path.
				if ( ! empty( $base_path ) && '.' !== $base_path && strpos( $file_path, '/' ) === false ) {
					$file_path = $base_path . '/' . $file_path;
				}
				return 'href="#" data-file="' . esc_attr( $file_path ) . '"';
			},
			$html
		);

		return $html;
	}

	/**
	 * AJAX handler for browsing files.
	 */
	public static function ajax_browse(): void {
		check_ajax_referer( 'ghmd_browse_nonce', 'nonce' );

		$repo     = isset( $_POST['repo'] ) ? sanitize_text_field( wp_unslash( $_POST['repo'] ) ) : '';
		$branch   = isset( $_POST['branch'] ) ? sanitize_text_field( wp_unslash( $_POST['branch'] ) ) : 'main';
		$filepath = isset( $_POST['filepath'] ) ? sanitize_text_field( wp_unslash( $_POST['filepath'] ) ) : '';

		if ( empty( $repo ) || ! preg_match( '#^[\w.\-]+/[\w.\-]+$#', $repo ) ) {
			wp_send_json_error( array( 'message' => 'Invalid repository.' ) );
		}

		if ( empty( $filepath ) || ! self::validate_filepath( $filepath ) ) {
			wp_send_json_error( array( 'message' => 'Invalid file path.' ) );
		}

		$instance = new self();
		$html     = $instance->render_file( $repo, $filepath, $branch );

		wp_send_json_success( array( 'html' => $html ) );
	}

	/**
	 * Validate a file path to prevent traversal.
	 */
	private static function validate_filepath( string $filepath ): bool {
		// Reject null bytes.
		if ( strpos( $filepath, "\0" ) !== false ) {
			return false;
		}

		// Reject backslashes.
		if ( strpos( $filepath, '\\' ) !== false ) {
			return false;
		}

		// Reject path traversal.
		if ( strpos( $filepath, '..' ) !== false ) {
			return false;
		}

		$ext = strtolower( pathinfo( $filepath, PATHINFO_EXTENSION ) );
		if ( ! in_array( $ext, array( 'md', 'markdown', 'mdown', 'mkd' ), true ) ) {
			return false;
		}

		// Reject absolute paths.
		if ( isset( $filepath[0] ) && '/' === $filepath[0] ) {
			return false;
		}

		// Allow only safe characters (alphanumeric, dots, hyphens, underscores, slashes).
		if ( ! preg_match( '#^[\w.\-/]+$#', $filepath ) ) {
			return false;
		}

		// Reject excessively deep paths.
		if ( substr_count( $filepath, '/' ) > 20 ) {
			return false;
		}

		return true;
	}

	/**
	 * Find README.md in the tree root.
	 */
	private function find_readme( array $tree, string $base_path ): string {
		foreach ( $tree as $item ) {
			if ( 'file' === $item['type'] && strtolower( $item['name'] ) === 'readme.md' ) {
				return $item['path'];
			}
		}
		return '';
	}

	/**
	 * Check if a directory subtree contains the active file.
	 */
	private function tree_contains_file( array $dir_item, string $active_file ): bool {
		if ( empty( $active_file ) || empty( $dir_item['children'] ) ) {
			return false;
		}

		foreach ( $dir_item['children'] as $child ) {
			if ( 'file' === $child['type'] && $child['path'] === $active_file ) {
				return true;
			}
			if ( 'dir' === $child['type'] && $this->tree_contains_file( $child, $active_file ) ) {
				return true;
			}
		}

		return false;
	}
}
