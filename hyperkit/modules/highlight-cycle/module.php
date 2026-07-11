<?php
/**
 * Module Name: Highlight Cycle
 * Description: Headline with a colored bar that wipes across cycling words, or as a one-shot reveal on scroll.
 * Version:     1.1.0
 * Author:      The Hyper Studio
 * Slug:        highlight-cycle
 * Icon:        highlight
 *
 * @package HyperKit\Modules\HighlightCycle
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class HK_Module_HighlightCycle extends HK_Module {

	const HANDLE_CSS = 'hk-highlight-cycle';
	const HANDLE_JS  = 'hk-highlight-cycle';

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
				$this->url . 'assets/css/highlight-cycle.css',
				array(),
				$this->version
			);
		}
		if ( ! wp_script_is( self::HANDLE_JS, 'registered' ) ) {
			wp_register_script(
				self::HANDLE_JS,
				$this->url . 'assets/js/highlight-cycle.js',
				array(),
				$this->version,
				true
			);
		}
	}

	public function register_widget( $widgets_manager ) {
		require_once $this->dir . 'widget.php';
		$widgets_manager->register( new HK_Highlight_Cycle_Widget() );
	}
}

return 'HK_Module_HighlightCycle';
