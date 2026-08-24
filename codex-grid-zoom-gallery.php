<?php
/**
 * Plugin Name: Codex Grid Zoom Gallery for Elementor
 * Description: A reusable 3x3 image grid that expands around its center image into a full-screen, scroll-scrubbed story panel.
 * Version: 1.0.5
 * Author: Codex
 * Text Domain: codex-grid-zoom-gallery
 * Requires at least: 6.4
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CGZG_VERSION', '1.0.5' );
define( 'CGZG_PATH', plugin_dir_path( __FILE__ ) );
define( 'CGZG_URL', plugin_dir_url( __FILE__ ) );

final class Codex_Grid_Zoom_Gallery_Plugin {

	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	private function __construct() {
		add_action( 'plugins_loaded', array( $this, 'init' ), 20 );
	}

	public function init() {
		if ( ! did_action( 'elementor/loaded' ) ) {
			add_action( 'admin_notices', array( $this, 'elementor_missing_notice' ) );
			return;
		}

		add_action( 'elementor/widgets/register', array( $this, 'register_widgets' ) );
		add_action( 'elementor/frontend/before_register_scripts', array( $this, 'register_assets' ), 20 );
		add_action( 'elementor/frontend/before_register_styles', array( $this, 'register_assets' ), 20 );
		add_action( 'elementor/editor/before_enqueue_scripts', array( $this, 'register_assets' ), 20 );
		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ), 20 );
	}

	public function register_assets() {
		if ( ! wp_script_is( 'cgzg-gsap', 'registered' ) ) {
			if ( wp_script_is( 'csg-gsap', 'registered' ) ) {
				wp_register_script( 'cgzg-gsap', false, array( 'csg-gsap' ), '3.13.0', true );
				wp_register_script( 'cgzg-scrolltrigger', false, array( 'csg-scrolltrigger' ), '3.13.0', true );
				wp_register_script( 'cgzg-flip', false, array( 'csg-flip' ), '3.13.0', true );
			} else {
				wp_register_script( 'cgzg-gsap', CGZG_URL . 'assets/vendor/gsap.min.js', array(), '3.13.0', true );
				wp_register_script( 'cgzg-scrolltrigger', CGZG_URL . 'assets/vendor/ScrollTrigger.min.js', array( 'cgzg-gsap' ), '3.13.0', true );
				wp_register_script( 'cgzg-flip', CGZG_URL . 'assets/vendor/Flip.min.js', array( 'cgzg-gsap' ), '3.13.0', true );
			}

			wp_register_script(
				'cgzg-widget',
				CGZG_URL . 'assets/js/widget.js',
				array( 'jquery', 'elementor-frontend', 'cgzg-gsap', 'cgzg-scrolltrigger', 'cgzg-flip' ),
				CGZG_VERSION,
				true
			);
		}

		if ( ! wp_style_is( 'cgzg-widget', 'registered' ) ) {
			wp_register_style( 'cgzg-widget', CGZG_URL . 'assets/css/widget.css', array(), CGZG_VERSION );
		}
	}

	public function register_widgets( $widgets_manager ) {
		require_once CGZG_PATH . 'includes/class-cgzg-widget.php';
		$widgets_manager->register( new \Codex_Grid_Zoom_Gallery_Widget() );
	}

	public function elementor_missing_notice() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		echo '<div class="notice notice-warning"><p>';
		echo esc_html__( 'Codex Grid Zoom Gallery requires Elementor to be installed and active.', 'codex-grid-zoom-gallery' );
		echo '</p></div>';
	}
}

Codex_Grid_Zoom_Gallery_Plugin::instance();
