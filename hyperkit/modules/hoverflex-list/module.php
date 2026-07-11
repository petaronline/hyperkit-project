<?php
/**
 * Module Name: HoverFlex List
 * Description: Numbered list with hover-to-expand rows and pop-out image cards. Tap-to-toggle on touch.
 * Version:     1.5.2
 * Author:      The Hyper Studio
 * Slug:        hoverflex-list
 * Icon:        list-numbers
 *
 * @package HyperKit\Modules\HoverFlexList
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class HK_Module_HoverFlexList extends HK_Module {

	const HANDLE_CSS = 'hk-hoverflex-list';
	const HANDLE_JS  = 'hk-hoverflex-list';

	public function register() {
		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ) );
		add_action( 'elementor/frontend/after_register_styles', array( $this, 'register_assets' ) );
		add_action( 'elementor/frontend/after_register_scripts', array( $this, 'register_assets' ) );
		add_action( 'elementor/preview/enqueue_styles', array( $this, 'register_assets' ) );

		add_action( 'elementor/widgets/register', array( $this, 'register_widget' ) );
	}

	public function register_assets() {
		if ( ! wp_style_is( self::HANDLE_CSS, 'registered' ) ) {
			wp_register_style(
				self::HANDLE_CSS,
				$this->url . 'assets/css/hoverflex-list.css',
				array(),
				$this->version
			);
		}
		if ( ! wp_script_is( self::HANDLE_JS, 'registered' ) ) {
			wp_register_script(
				self::HANDLE_JS,
				$this->url . 'assets/js/hoverflex-list.js',
				array(),
				$this->version,
				true
			);
		}
	}

	public function register_widget( $widgets_manager ) {
		require_once $this->dir . 'widget.php';
		$widgets_manager->register( new HK_HoverFlex_List_Widget() );
	}
}
