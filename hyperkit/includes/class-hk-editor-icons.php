<?php
/**
 * Renders HyperKit module icons inside the Elementor widget panel.
 *
 * Each widget's get_icon() returns a class like
 *   `hk-widget-icon hk-widget-icon--<slug>`
 * where <slug> is the icon registered in HK_Icons. This class then
 * displays the matching Tabler-style SVG as a background-image via
 * a generated stylesheet.
 *
 * Why background-image instead of inline <svg>?
 *   Elementor's widget panel inserts the icon's class into an
 *   ::before pseudo-element on its own <i> tag — there's no clean
 *   hook to swap that for inline SVG. background-image on ::before
 *   is the standard third-party pattern.
 *
 * @package HyperKit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class HK_Editor_Icons {

	public function __construct() {
		add_action( 'elementor/editor/after_enqueue_styles',  array( $this, 'enqueue' ) );
		add_action( 'elementor/preview/enqueue_styles',       array( $this, 'enqueue' ) );
	}

	/**
	 * Build the stylesheet and inject it inline so we don't need a
	 * separate file. One CSS rule per icon slug used by any widget.
	 */
	public function enqueue() {
		if ( ! class_exists( 'HK_Icons' ) ) {
			return;
		}

		$css = $this->build_css();
		if ( empty( $css ) ) {
			return;
		}

		// Register a tiny placeholder handle and attach the inline CSS
		// to it. This is the cleanest way to ship inline styles through
		// the WordPress enqueue system.
		wp_register_style( 'hk-widget-icons', false, array(), HYPERKIT_VERSION );
		wp_enqueue_style( 'hk-widget-icons' );
		wp_add_inline_style( 'hk-widget-icons', $css );
	}

	/**
	 * Generate the CSS. One rule per icon in the library — we don't
	 * try to be clever and only emit the ones used by widgets, since
	 * the library is small and the rules are cheap.
	 */
	private function build_css() {
		$out = array();

		// Base rule: the panel widget tile uses a font-icon by default,
		// so reset font-size and use background-image instead. Elementor
		// renders the icon as the content of an <i class="..."></i>.
		$out[] = '
.elementor-element .elementor-element-overlay .icon i.hk-widget-icon,
.elementor-panel-category-items .icon i.hk-widget-icon,
.elementor-element .icon i.hk-widget-icon,
i.hk-widget-icon::before,
.hk-widget-icon::before {
	font-family: inherit;
	font-size: inherit;
	line-height: 1;
}
i.hk-widget-icon {
	display: inline-flex;
	align-items: center;
	justify-content: center;
	width: 1em;
	height: 1em;
}
i.hk-widget-icon::before {
	content: "";
	display: block;
	width: 100%;
	height: 100%;
	background-repeat: no-repeat;
	background-position: center;
	background-size: contain;
}
';

		foreach ( HK_Icons::all() as $slug => $name ) {
			$svg = HK_Icons::svg( $slug, array(
				'width'        => 24,
				'height'       => 24,
				'stroke-width' => '1.75',
				// Elementor's panel renders widget icons in dark grey
				// (#495157). Bake that color into the SVG so it
				// matches the rest of the panel UI; the rendered
				// editor stylesheet can override it on hover/active.
				'stroke'       => '#495157',
			) );
			if ( ! $svg ) continue;

			$data_uri = $this->svg_to_data_uri( $svg );
			$out[]    = sprintf(
				'i.hk-widget-icon--%s::before { background-image: url("%s"); }',
				esc_attr( $slug ),
				$data_uri
			);
		}

		return implode( "\n", $out );
	}

	/**
	 * Convert an SVG string to a data URI. We use URL-encoding (not
	 * base64) because it's smaller and inspectable, and avoid
	 * percent-encoding characters Chrome/Safari accept unencoded.
	 */
	private function svg_to_data_uri( $svg ) {
		// Collapse whitespace.
		$svg = preg_replace( '/\s+/', ' ', trim( $svg ) );
		// Only encode characters that actually need it.
		$svg = str_replace(
			array( '%', '#', '<', '>', '?', '"' ),
			array( '%25', '%23', '%3C', '%3E', '%3F', "'" ),
			$svg
		);
		return 'data:image/svg+xml;utf8,' . $svg;
	}
}
