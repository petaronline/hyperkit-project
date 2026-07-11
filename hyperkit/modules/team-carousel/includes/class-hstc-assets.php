<?php
/**
 * Asset registration. Swiper is bundled with Elementor Pro/Free since 3.x,
 * but we register our own copy as a fallback so the plugin works standalone.
 *
 * @package HyperStudio_Team_Carousel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class HSTC_Assets_Class {

	public function __construct() {
		add_action( 'wp_enqueue_scripts', array( $this, 'register_frontend' ) );
		add_action( 'elementor/frontend/after_register_scripts', array( $this, 'register_frontend' ) );
		add_action( 'elementor/frontend/after_register_styles', array( $this, 'register_frontend' ) );
		add_action( 'elementor/editor/after_enqueue_scripts', array( $this, 'register_frontend' ) );
		add_action( 'elementor/preview/enqueue_styles', array( $this, 'register_frontend' ) );
	}

	public function register_frontend() {
		// Always make hstc-swiper a dependency-only alias of hyperkit-swiper.
		// hyperkit-swiper itself is registered by HK_Assets at a later
		// priority and resolves to either Elementor's bundled `swiper` (if
		// registered) or a CDN fallback. WordPress checks dependencies at
		// enqueue time, not registration time, so it's safe to declare a
		// dep on a handle that's not yet registered here.
		if ( ! wp_style_is( 'hstc-swiper', 'registered' ) ) {
			wp_register_style(
				'hstc-swiper',
				false,
				array( 'hyperkit-swiper' ),
				'11.0.0'
			);
		}

		if ( ! wp_style_is( 'hstc-team-carousel', 'registered' ) ) {
			wp_register_style(
				'hstc-team-carousel',
				HSTC_PLUGIN_URL . 'assets/css/team-carousel.css',
				array( 'hstc-swiper' ),
				HSTC_VERSION
			);
		}

		if ( ! wp_script_is( 'hstc-swiper', 'registered' ) ) {
			wp_register_script(
				'hstc-swiper',
				false,
				array( 'hyperkit-swiper' ),
				'11.0.0',
				true
			);
		}

		if ( ! wp_script_is( 'hstc-team-carousel', 'registered' ) ) {
			wp_register_script(
				'hstc-team-carousel',
				HSTC_PLUGIN_URL . 'assets/js/team-carousel.js',
				array( 'hstc-swiper' ),
				HSTC_VERSION,
				true
			);
		}
	}
}
