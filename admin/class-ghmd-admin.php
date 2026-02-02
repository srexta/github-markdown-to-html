<?php
/**
 * Admin settings page and REST API endpoints.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class GHMD_Admin {

	/**
	 * Add settings page under the Settings menu.
	 */
	public function add_settings_page(): void {
		add_options_page(
			'GitHub Markdown to HTML',
			'GitHub Markdown',
			'manage_options',
			'ghmd-settings',
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Render the settings page with a React mount point.
	 */
	public function render_settings_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		echo '<div class="wrap">';
		echo '<h1>' . esc_html( get_admin_page_title() ) . '</h1>';
		echo '<div id="ghmd-settings-root"></div>';
		echo '</div>';
	}

	/**
	 * Enqueue the React settings app on the settings page only.
	 */
	public function enqueue_admin_scripts( string $hook ): void {
		if ( 'settings_page_ghmd-settings' !== $hook ) {
			return;
		}

		$asset_file = GHMD_PLUGIN_DIR . 'build/index.asset.php';

		if ( ! file_exists( $asset_file ) ) {
			return;
		}

		$asset = include $asset_file;

		wp_enqueue_script(
			'ghmd-settings',
			GHMD_PLUGIN_URL . 'build/index.js',
			$asset['dependencies'],
			$asset['version'],
			true
		);

		wp_enqueue_style(
			'ghmd-settings-components',
			includes_url( 'css/dist/components/style.min.css' ),
			array(),
			$asset['version']
		);

		if ( file_exists( GHMD_PLUGIN_DIR . 'build/index.css' ) ) {
			wp_enqueue_style(
				'ghmd-settings',
				GHMD_PLUGIN_URL . 'build/index.css',
				array( 'ghmd-settings-components' ),
				$asset['version']
			);
		}
	}

	/**
	 * Register REST API routes.
	 */
	public function register_rest_routes(): void {
		register_rest_route( 'ghmd/v1', '/settings', array(
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'rest_get_settings' ),
				'permission_callback' => array( $this, 'rest_permissions_check' ),
			),
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'rest_update_settings' ),
				'permission_callback' => array( $this, 'rest_permissions_check' ),
			),
		) );

		register_rest_route( 'ghmd/v1', '/sync', array(
			'methods'             => 'POST',
			'callback'            => array( $this, 'rest_sync' ),
			'permission_callback' => array( $this, 'rest_permissions_check' ),
		) );
	}

	/**
	 * Permission check for REST routes.
	 */
	public function rest_permissions_check(): bool {
		return current_user_can( 'manage_options' );
	}

	/**
	 * GET /ghmd/v1/settings
	 */
	public function rest_get_settings(): WP_REST_Response {
		$settings = get_option( 'ghmd_settings', array() );

		return new WP_REST_Response( array(
			'github_repo'   => isset( $settings['github_repo'] ) ? $settings['github_repo'] : '',
			'github_path'   => isset( $settings['github_path'] ) ? $settings['github_path'] : '',
			'github_branch' => isset( $settings['github_branch'] ) ? $settings['github_branch'] : 'main',
			'has_token'     => ! empty( $settings['github_token'] ),
			'cache_ttl'     => isset( $settings['cache_ttl'] ) ? absint( $settings['cache_ttl'] ) : 3600,
		), 200 );
	}

	/**
	 * POST /ghmd/v1/settings
	 */
	public function rest_update_settings( WP_REST_Request $request ): WP_REST_Response {
		$params   = $request->get_json_params();
		$current  = get_option( 'ghmd_settings', array() );
		$sanitized = array();

		// Validate repo format before saving.
		$repo = isset( $params['github_repo'] )
			? sanitize_text_field( $params['github_repo'] )
			: ( isset( $current['github_repo'] ) ? $current['github_repo'] : '' );

		if ( ! empty( $repo ) && ! preg_match( '#^[\w.\-]+/[\w.\-]+$#', $repo ) ) {
			return new WP_REST_Response( array(
				'success' => false,
				'message' => 'Invalid repository format. Use owner/repo.',
			), 400 );
		}

		$sanitized['github_repo'] = $repo;

		$sanitized['github_path'] = isset( $params['github_path'] )
			? sanitize_text_field( $params['github_path'] )
			: ( isset( $current['github_path'] ) ? $current['github_path'] : '' );

		$sanitized['github_branch'] = isset( $params['github_branch'] )
			? sanitize_text_field( $params['github_branch'] )
			: ( isset( $current['github_branch'] ) ? $current['github_branch'] : 'main' );

		// Token: only update if a non-empty value is provided.
		if ( ! empty( $params['github_token'] ) ) {
			$sanitized['github_token'] = sanitize_text_field( $params['github_token'] );
		} else {
			$sanitized['github_token'] = isset( $current['github_token'] ) ? $current['github_token'] : '';
		}

		$sanitized['cache_ttl'] = isset( $params['cache_ttl'] )
			? max( 60, absint( $params['cache_ttl'] ) )
			: ( isset( $current['cache_ttl'] ) ? absint( $current['cache_ttl'] ) : 3600 );

		update_option( 'ghmd_settings', $sanitized );

		return new WP_REST_Response( array( 'success' => true ), 200 );
	}

	/**
	 * POST /ghmd/v1/sync
	 */
	public function rest_sync(): WP_REST_Response {
		$user_id       = get_current_user_id();
		$transient_key = 'ghmd_sync_limit_' . $user_id;

		if ( get_transient( $transient_key ) ) {
			return new WP_REST_Response( array(
				'success' => false,
				'message' => 'Please wait at least 60 seconds between sync requests.',
			), 429 );
		}

		$count = GHMD_Cache::flush_all();
		set_transient( $transient_key, 1, 60 );

		return new WP_REST_Response( array(
			'success' => true,
			'message' => sprintf( 'Cache cleared. %d cached items removed.', $count ),
		), 200 );
	}
}
