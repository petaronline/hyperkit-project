<?php
/**
 * Module Name: Content Reveal on Hover
 * Description: A card with image, title, and description that reveals on hover. Fade, slide, or zoom.
 * Version:     1.0.0
 * Author:      The Hyper Studio
 * Slug:        content-reveal
 * Icon:        eye-dotted
 *
 * @package HyperKit\Modules\ContentReveal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class HK_Module_ContentReveal extends HK_Module {

	const HANDLE_CSS = 'hk-content-reveal';

	public function register() {
		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ) );
		add_action( 'elementor/frontend/after_register_styles', array( $this, 'register_assets' ) );
		add_action( 'elementor/preview/enqueue_styles', array( $this, 'register_assets' ) );

		add_action( 'elementor/widgets/register', array( $this, 'register_widget' ) );
	}

	public function register_assets() {
		if ( ! wp_style_is( self::HANDLE_CSS, 'registered' ) ) {
			wp_register_style(
				self::HANDLE_CSS,
				$this->url . 'assets/css/content-reveal.css',
				array(),
				$this->version
			);
		}
	}

	public function register_widget( $widgets_manager ) {
		require_once $this->dir . 'widget.php';
		$widgets_manager->register( new HK_Content_Reveal_Widget() );
	}
}
