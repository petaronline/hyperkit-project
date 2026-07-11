<?php
/**
 * Module Name: Lifted Carousel
 * Description: Centered horizontal carousel where the active card lifts up and reveals its content beneath.
 * Version:     1.0.4
 * Author:      The Hyper Studio
 * Slug:        lifted-carousel
 * Icon:        photos
 *
 * @package HyperKit\Modules\LiftedCarousel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class HK_Module_LiftedCarousel extends HK_Module {

	const HANDLE_CSS = 'hk-lifted-carousel';
	const HANDLE_JS  = 'hk-lifted-carousel';

	public function register() {
		add_action( 'wp_enqueue_scripts',                            array( $this, 'register_assets' ) );
		add_action( 'elementor/frontend/after_register_styles',      array( $this, 'register_assets' ) );
		add_action( 'elementor/frontend/after_register_scripts',     array( $this, 'register_assets' ) );
		add_action( 'elementor/preview/enqueue_styles',              array( $this, 'register_assets' ) );
		add_action( 'elementor/preview/enqueue_scripts',             array( $this, 'register_assets' ) );

		add_action( 'elementor/widgets/register', array( $this, 'register_widget' ) );
	}

	public function register_assets() {
		if ( ! wp_style_is( self::HANDLE_CSS, 'registered' ) ) {
			wp_register_style(
				self::HANDLE_CSS,
				$this->url . 'assets/css/lifted-carousel.css',
				array( HK_Assets::HANDLE_SWIPER_CSS ),
				$this->version
			);
		}
		if ( ! wp_script_is( self::HANDLE_JS, 'registered' ) ) {
			wp_register_script(
				self::HANDLE_JS,
				$this->url . 'assets/js/lifted-carousel.js',
				array( HK_Assets::HANDLE_SWIPER_JS ),
				$this->version,
				true
			);
		}
	}

	public function register_widget( $widgets_manager ) {
		require_once $this->dir . 'widget.php';
		$widgets_manager->register( new HK_Lifted_Carousel_Widget() );
	}
}

return 'HK_Module_LiftedCarousel';
