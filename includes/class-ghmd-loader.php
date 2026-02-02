<?php
/**
 * Central hook registration.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class GHMD_Loader {

	/**
	 * Register all hooks for the plugin.
	 */
	public static function init(): void {
		// Shortcode.
		$shortcode = new GHMD_Shortcode();
		add_shortcode( 'github_docs', array( $shortcode, 'render' ) );

		// AJAX for tree navigation (logged-in and logged-out users).
		add_action( 'wp_ajax_ghmd_browse', array( 'GHMD_Shortcode', 'ajax_browse' ) );
		add_action( 'wp_ajax_nopriv_ghmd_browse', array( 'GHMD_Shortcode', 'ajax_browse' ) );

		// Frontend assets.
		$public = new GHMD_Public();
		add_action( 'wp_enqueue_scripts', array( $public, 'enqueue_styles' ) );
		add_action( 'wp_enqueue_scripts', array( $public, 'enqueue_scripts' ) );

		// Admin.
		$admin = new GHMD_Admin();
		add_action( 'rest_api_init', array( $admin, 'register_rest_routes' ) );

		if ( is_admin() ) {
			add_action( 'admin_menu', array( $admin, 'add_settings_page' ) );
			add_action( 'admin_enqueue_scripts', array( $admin, 'enqueue_admin_scripts' ) );
		}
	}
}
