<?php
/**
 * Module Name: Logo Carousel
 * Description: Swiper-powered logo carousel. Grayscale-by-default with color-on-hover, fully responsive.
 * Version:     1.0.0
 * Author:      The Hyper Studio
 * Slug:        logo-carousel
 * Icon:        carousel-horizontal
 *
 * @package HyperKit\Modules\LogoCarousel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class HK_Module_LogoCarousel extends HK_Module {

	const HANDLE_CSS = 'hk-logo-carousel';
	const HANDLE_JS  = 'hk-logo-carousel';

	public function register() {
		// Register frontend assets across the various contexts where Elementor
		// asks for them. Only registration here — actual enqueueing is driven
		// by the widget's get_script_depends/get_style_depends.
		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ) );
		add_action( 'elementor/frontend/after_register_scripts', array( $this, 'register_assets' ) );
		add_action( 'elementor/frontend/after_register_styles', array( $this, 'register_assets' ) );
		add_action( 'elementor/editor/after_enqueue_scripts', array( $this, 'register_assets' ) );
		add_action( 'elementor/preview/enqueue_styles', array( $this, 'register_assets' ) );

		// Register the widget itself. The widget class file is loaded here
		// (inside the elementor/widgets/register callback) because by then
		// HK_Widget_Base and \Elementor\Widget_Base are both guaranteed
		// available. Loading earlier would risk an undefined-class fatal.
		add_action( 'elementor/widgets/register', array( $this, 'register_widget' ) );
	}

	public function register_assets() {
		// Swiper itself comes from HK_Assets — registering it twice (once
		// here, once in another module) makes the bundle load twice on the
		// page, which throws because Swiper 11 uses customElements.define().
		// We only register our own CSS/JS, declaring Swiper as a dependency.

		if ( ! wp_style_is( self::HANDLE_CSS, 'registered' ) ) {
			wp_register_style(
				self::HANDLE_CSS,
				$this->url . 'assets/css/logo-carousel.css',
				array( HK_Assets::HANDLE_SWIPER_CSS ),
				$this->version
			);
		}
		if ( ! wp_script_is( self::HANDLE_JS, 'registered' ) ) {
			wp_register_script(
				self::HANDLE_JS,
				$this->url . 'assets/js/logo-carousel.js',
				array( 'jquery', HK_Assets::HANDLE_SWIPER_JS ),
				$this->version,
				true
			);
		}
	}

	public function register_widget( $widgets_manager ) {
		require_once $this->dir . 'widget.php';
		$widgets_manager->register( new HK_Logo_Carousel_Widget() );
	}
}

return 'HK_Module_LogoCarousel';
