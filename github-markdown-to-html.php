<?php
/**
 * Plugin Name: GitHub Markdown to HTML
 * Description: Fetches Markdown files from a public GitHub repository, converts them to HTML via the GitHub API, and displays them with a browsable directory tree using a shortcode.
 * Version: 1.0.0
 * Author: Your Name
 * License: GPL2
 * Text Domain: github-markdown-to-html
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Plugin constants.
define( 'GHMD_VERSION', '1.0.0' );
define( 'GHMD_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'GHMD_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'GHMD_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

// Activation hook.
register_activation_hook( __FILE__, 'ghmd_activate' );
function ghmd_activate() {
	if ( false === get_option( 'ghmd_settings' ) ) {
		add_option( 'ghmd_settings', array(
			'github_repo'   => '',
			'github_path'   => '',
			'github_branch' => 'main',
			'github_token'  => '',
			'cache_ttl'     => 3600,
		) );
	}
}

// Deactivation hook.
register_deactivation_hook( __FILE__, 'ghmd_deactivate' );
function ghmd_deactivate() {
	require_once GHMD_PLUGIN_DIR . 'includes/class-ghmd-cache.php';
	GHMD_Cache::flush_all();
}

// Load dependencies.
require_once GHMD_PLUGIN_DIR . 'includes/class-ghmd-cache.php';
require_once GHMD_PLUGIN_DIR . 'includes/class-ghmd-github-api.php';
require_once GHMD_PLUGIN_DIR . 'includes/class-ghmd-shortcode.php';
require_once GHMD_PLUGIN_DIR . 'public/class-ghmd-public.php';

require_once GHMD_PLUGIN_DIR . 'admin/class-ghmd-admin.php';

require_once GHMD_PLUGIN_DIR . 'includes/class-ghmd-loader.php';

// Initialize.
add_action( 'init', array( 'GHMD_Loader', 'init' ) );
