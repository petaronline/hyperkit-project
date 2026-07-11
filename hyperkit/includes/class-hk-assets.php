<?php
/**
 * Shared asset registry.
 *
 * Registers (but doesn't enqueue) third-party libraries that more than one
 * module might use, plus a HyperKit-wide CSS reset/utility sheet. Modules
 * enqueue them by handle, so the same library is never registered twice and
 * never loaded twice on the page.
 *
 * @package HyperKit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class HK_Assets {

	const HANDLE_SLICK_JS    = 'hyperkit-slick';
	const HANDLE_SLICK_CSS   = 'hyperkit-slick-css';
	const HANDLE_SLICK_THEME = 'hyperkit-slick-theme';
	const HANDLE_SWIPER_JS   = 'hyperkit-swiper';
	const HANDLE_SWIPER_CSS  = 'hyperkit-swiper';
	const HANDLE_SHARED_CSS  = 'hyperkit-shared';

	public function __construct() {
		// Priority 15 fires after Elementor's default-priority registration of
		// its bundled `swiper` handle, so we can alias to it instead of
		// loading a second copy of the Swiper bundle on the page.
		add_action( 'wp_enqueue_scripts', array( $this, 'register' ), 15 );
		add_action( 'elementor/frontend/after_register_scripts', array( $this, 'register' ) );
		add_action( 'elementor/preview/enqueue_styles', array( $this, 'enqueue_preview' ) );
	}

	/**
	 * Register shared library handles. No actual loading happens here.
	 * Modules call wp_enqueue_script(self::HANDLE_SLICK_JS) when they need it.
	 */
	public function register() {
		// Slick (used by team carousel; possibly by archive timeline).
		// Pulled from cdnjs so we don't ship the library inside the plugin.
		// Modules can replace this URL with a local copy if preferred.
		if ( ! wp_script_is( self::HANDLE_SLICK_JS, 'registered' ) ) {
			wp_register_script(
				self::HANDLE_SLICK_JS,
				'https://cdnjs.cloudflare.com/ajax/libs/slick-carousel/1.9.0/slick.min.js',
				array( 'jquery' ),
				'1.9.0',
				true
			);
		}

		if ( ! wp_style_is( self::HANDLE_SLICK_CSS, 'registered' ) ) {
			wp_register_style(
				self::HANDLE_SLICK_CSS,
				'https://cdnjs.cloudflare.com/ajax/libs/slick-carousel/1.9.0/slick.min.css',
				array(),
				'1.9.0'
			);
		}

		if ( ! wp_style_is( self::HANDLE_SLICK_THEME, 'registered' ) ) {
			wp_register_style(
				self::HANDLE_SLICK_THEME,
				'https://cdnjs.cloudflare.com/ajax/libs/slick-carousel/1.9.0/slick-theme.min.css',
				array( self::HANDLE_SLICK_CSS ),
				'1.9.0'
			);
		}

		// Swiper 11. The critical thing here is to load the bundle exactly
		// once per page. Elementor itself bundles Swiper under the handle
		// `swiper` since 3.x, so when it's registered we alias to it instead
		// of loading our own copy. Loading the bundle twice triggers a
		// customElements.define() collision that breaks every carousel on
		// the page.
		if ( ! wp_script_is( self::HANDLE_SWIPER_JS, 'registered' ) ) {
			if ( wp_script_is( 'swiper', 'registered' ) ) {
				wp_register_script(
					self::HANDLE_SWIPER_JS,
					false, // dependency-only alias — no script tag of its own
					array( 'swiper' ),
					'11.0.0',
					true
				);
			} else {
				wp_register_script(
					self::HANDLE_SWIPER_JS,
					'https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js',
					array(),
					'11.0.0',
					true
				);
			}
		}

		if ( ! wp_style_is( self::HANDLE_SWIPER_CSS, 'registered' ) ) {
			if ( wp_style_is( 'swiper', 'registered' ) ) {
				wp_register_style(
					self::HANDLE_SWIPER_CSS,
					false,
					array( 'swiper' ),
					'11.0.0'
				);
			} else {
				wp_register_style(
					self::HANDLE_SWIPER_CSS,
					'https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css',
					array(),
					'11.0.0'
				);
			}
		}

		// Shared HyperKit CSS variables / utilities.
		if ( ! wp_style_is( self::HANDLE_SHARED_CSS, 'registered' ) ) {
			wp_register_style(
				self::HANDLE_SHARED_CSS,
				HYPERKIT_URL . 'assets/css/hyperkit-shared.css',
				array(),
				HYPERKIT_VERSION
			);
		}
	}

	/**
	 * Make sure shared CSS is available in the Elementor preview iframe.
	 */
	public function enqueue_preview() {
		$this->register();
		wp_enqueue_style( self::HANDLE_SHARED_CSS );
	}
}
