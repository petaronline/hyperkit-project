<?php
/**
 * Module Name: Marquee Wall
 * Description: Parallel scrolling tracks of images and videos. Fade edges, tilt rotation, mobile background mode.
 * Version:     1.2.3
 * Author:      The Hyper Studio
 * Slug:        marquee-wall
 * Icon:        carousel-vertical
 *
 * @package HyperKit\Modules\MarqueeWall
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class HK_Module_MarqueeWall extends HK_Module {

	const HANDLE_CSS = 'hk-marquee-wall';
	const HANDLE_JS  = 'hk-marquee-wall';

	public function register() {
		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ) );
		add_action( 'elementor/frontend/after_register_styles', array( $this, 'register_assets' ) );
		add_action( 'elementor/frontend/after_register_scripts', array( $this, 'register_assets' ) );
		add_action( 'elementor/preview/enqueue_styles', array( $this, 'register_assets' ) );
		add_action( 'elementor/preview/enqueue_scripts', array( $this, 'register_assets' ) );

		add_action( 'elementor/widgets/register', array( $this, 'register_widget' ) );
	}

	public function register_assets() {
		if ( ! wp_style_is( self::HANDLE_CSS, 'registered' ) ) {
			wp_register_style(
				self::HANDLE_CSS,
				$this->url . 'assets/css/marquee-wall.css',
				array(),
				$this->version
			);
		}
		if ( ! wp_script_is( self::HANDLE_JS, 'registered' ) ) {
			wp_register_script(
				self::HANDLE_JS,
				$this->url . 'assets/js/marquee-wall.js',
				array(),
				$this->version,
				true
			);
		}
	}

	public function register_widget( $widgets_manager ) {
		require_once $this->dir . 'widget.php';
		$widgets_manager->register( new HK_Marquee_Wall_Widget() );
	}
}

return 'HK_Module_MarqueeWall';
