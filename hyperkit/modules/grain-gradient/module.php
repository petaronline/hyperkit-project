<?php
/**
 * Module Name: Grain Gradient
 * Description: Animated WebGL gradient with grain texture. Seven shape modes for section backgrounds.
 * Version:     1.0.1
 * Author:      The Hyper Studio
 * Slug:        grain-gradient
 * Icon:        grain
 *
 * @package HyperKit\Modules\GrainGradient
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class HK_Module_GrainGradient extends HK_Module {

	const HANDLE_CSS = 'hk-grain-gradient';
	const HANDLE_JS  = 'hk-grain-gradient';

	public function register() {
		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ) );
		add_action( 'elementor/frontend/after_register_styles', array( $this, 'register_assets' ) );
		add_action( 'elementor/frontend/after_register_scripts', array( $this, 'register_assets' ) );
		add_action( 'elementor/preview/enqueue_styles', array( $this, 'register_assets' ) );

		add_action( 'elementor/widgets/register', array( $this, 'register_widget' ) );

		// The frontend script uses ESM imports (React + paper-shaders from
		// esm.sh), so its <script> tag must carry type="module". WordPress
		// doesn't add that automatically — filter the tag for our handle only.
		add_filter( 'script_loader_tag', array( $this, 'as_module_tag' ), 10, 3 );
	}

	public function register_assets() {
		if ( ! wp_style_is( self::HANDLE_CSS, 'registered' ) ) {
			wp_register_style(
				self::HANDLE_CSS,
				$this->url . 'assets/css/grain-gradient.css',
				array(),
				$this->version
			);
		}
		if ( ! wp_script_is( self::HANDLE_JS, 'registered' ) ) {
			wp_register_script(
				self::HANDLE_JS,
				$this->url . 'assets/js/grain-gradient.js',
				array(),
				$this->version,
				true
			);
		}
	}

	/**
	 * Convert our script tag's type to "module" — required for ESM imports.
	 * Other plugins' tags pass through untouched.
	 */
	public function as_module_tag( $tag, $handle, $src ) {
		if ( $handle !== self::HANDLE_JS ) {
			return $tag;
		}
		// If a type attribute exists, replace it; otherwise inject one.
		if ( preg_match( '/\stype=([\'"])[^\'"]*\1/', $tag ) ) {
			return preg_replace( '/\stype=([\'"])[^\'"]*\1/', ' type="module"', $tag, 1 );
		}
		return str_replace( '<script ', '<script type="module" ', $tag );
	}

	public function register_widget( $widgets_manager ) {
		require_once $this->dir . 'widget.php';
		$widgets_manager->register( new HK_Grain_Gradient_Widget() );
	}
}

return 'HK_Module_GrainGradient';
