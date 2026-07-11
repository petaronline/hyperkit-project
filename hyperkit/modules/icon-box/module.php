<?php
/**
 * Module Name: Icon Box
 * Description: Icon + title + description card with link. Includes a one-click Liquid Glass preset.
 * Version:     1.0.0
 * Author:      The Hyper Studio
 * Slug:        icon-box
 * Icon:        box
 *
 * @package HyperKit\Modules\IconBox
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class HK_Module_IconBox extends HK_Module {

	const HANDLE_CSS = 'hk-icon-box';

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
				$this->url . 'assets/css/icon-box.css',
				array(),
				$this->version
			);
		}
	}

	public function register_widget( $widgets_manager ) {
		require_once $this->dir . 'widget.php';
		$widgets_manager->register( new HK_Icon_Box_Widget() );
	}
}
