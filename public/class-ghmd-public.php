<?php
/**
 * Frontend asset enqueue.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class GHMD_Public {

	/**
	 * Enqueue frontend styles.
	 */
	public function enqueue_styles(): void {
		global $post;

		if ( ! $this->should_enqueue( $post ) ) {
			return;
		}

		wp_enqueue_style(
			'ghmd-frontend',
			GHMD_PLUGIN_URL . 'public/css/ghmd-frontend.css',
			array(),
			GHMD_VERSION
		);
	}

	/**
	 * Enqueue frontend scripts.
	 */
	public function enqueue_scripts(): void {
		global $post;

		if ( ! $this->should_enqueue( $post ) ) {
			return;
		}

		wp_enqueue_script(
			'ghmd-frontend',
			GHMD_PLUGIN_URL . 'public/js/ghmd-frontend.js',
			array( 'jquery' ),
			GHMD_VERSION,
			true
		);

		wp_localize_script( 'ghmd-frontend', 'ghmd_ajax', array(
			'ajax_url' => admin_url( 'admin-ajax.php' ),
			'nonce'    => wp_create_nonce( 'ghmd_browse_nonce' ),
		) );
	}

	/**
	 * Check if the current post contains the shortcode.
	 */
	private function should_enqueue( $post ): bool {
		if ( ! is_a( $post, 'WP_Post' ) ) {
			return false;
		}
		return has_shortcode( $post->post_content, 'github_docs' );
	}
}
