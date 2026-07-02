<?php
/**
 * Plugin Name: WP Antivirus Scanner
 * Plugin URI: https://example.com/wp-antivirus
 * Description: Scans for malware, malicious redirects, backdoors, SEO spam, drive-by downloads, cryptojackers, and skimmers. Provides tools to clean infected files and database records.
 * Version: 1.0.0
 * Author: WP Antivirus Team
 * License: GPL-2.0+
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

define( 'WP_ANTIVIRUS_VERSION', '1.0.0' );
define( 'WP_ANTIVIRUS_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'WP_ANTIVIRUS_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

// Include core classes
require_once WP_ANTIVIRUS_PLUGIN_DIR . 'includes/class-scanner.php';
require_once WP_ANTIVIRUS_PLUGIN_DIR . 'includes/class-cleaner.php';

/**
 * Main plugin class
 */
class WP_Antivirus {

	public function __construct() {
		add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_scripts' ) );

		// Initialize AJAX handlers
		$scanner = new WP_Antivirus_Scanner();
		$scanner->init_ajax();

		$cleaner = new WP_Antivirus_Cleaner();
		$cleaner->init_ajax();
	}

	/**
	 * Register the admin menu
	 */
	public function add_admin_menu() {
		add_menu_page(
			'WP Antivirus',
			'WP Antivirus',
			'manage_options',
			'wp-antivirus',
			array( $this, 'render_admin_page' ),
			'dashicons-shield',
			80
		);
	}

	/**
	 * Render the admin page
	 */
	public function render_admin_page() {
		require_once WP_ANTIVIRUS_PLUGIN_DIR . 'admin/views/main-page.php';
	}

	/**
	 * Enqueue admin scripts and styles
	 */
	public function enqueue_admin_scripts( $hook ) {
		if ( 'toplevel_page_wp-antivirus' !== $hook ) {
			return;
		}

		wp_enqueue_style( 'wp-antivirus-admin-style', WP_ANTIVIRUS_PLUGIN_URL . 'admin/css/admin-style.css', array(), WP_ANTIVIRUS_VERSION );
		wp_enqueue_script( 'wp-antivirus-admin-script', WP_ANTIVIRUS_PLUGIN_URL . 'admin/js/admin-script.js', array( 'jquery' ), WP_ANTIVIRUS_VERSION, true );

		wp_localize_script( 'wp-antivirus-admin-script', 'wpAntivirusData', array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'wp_antivirus_nonce' )
		) );
	}
}

// Initialize the plugin
function wp_antivirus_init() {
	new WP_Antivirus();
}
add_action( 'plugins_loaded', 'wp_antivirus_init' );
