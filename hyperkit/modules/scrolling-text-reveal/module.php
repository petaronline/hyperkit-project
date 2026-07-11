<?php
/**
 * Module Name: Scrolling Text Reveal
 * Description: Scroll-driven text reveal with blur, opacity, and color transitions per char, word, or line.
 * Version:     1.0.0
 * Author:      The Hyper Studio
 * Slug:        scrolling-text-reveal
 * Icon:        eye-table
 *
 * @package HyperKit\Modules\ScrollingTextReveal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class HK_Module_ScrollingTextReveal extends HK_Module {

	const HANDLE_CSS = 'hk-scrolling-text-reveal';
	const HANDLE_JS  = 'hk-scrolling-text-reveal';

	public function register() {
		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ) );
		add_action( 'elementor/frontend/after_register_scripts', array( $this, 'register_assets' ) );
		add_action( 'elementor/frontend/after_register_styles', array( $this, 'register_assets' ) );
		add_action( 'elementor/preview/enqueue_styles', array( $this, 'register_assets' ) );

		add_action( 'elementor/widgets/register', array( $this, 'register_widget' ) );
	}

	public function register_assets() {
		if ( ! wp_style_is( self::HANDLE_CSS, 'registered' ) ) {
			wp_register_style(
				self::HANDLE_CSS,
				$this->url . 'assets/css/scrolling-text-reveal.css',
				array(),
				$this->version
			);
		}
		if ( ! wp_script_is( self::HANDLE_JS, 'registered' ) ) {
			wp_register_script(
				self::HANDLE_JS,
				$this->url . 'assets/js/scrolling-text-reveal.js',
				array(),
				$this->version,
				true
			);
		}
	}

	public function register_widget( $widgets_manager ) {
		require_once $this->dir . 'widget.php';
		$widgets_manager->register( new HK_Scrolling_Text_Reveal_Widget() );
	}
}

return 'HK_Module_ScrollingTextReveal';
