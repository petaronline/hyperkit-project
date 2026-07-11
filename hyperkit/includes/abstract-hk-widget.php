<?php
/**
 * Base class for HyperKit Elementor widgets.
 *
 * Widgets that extend this automatically:
 *  - Live under the "HyperKit" Elementor category
 *  - Inherit the standard keyword set
 *  - Have access to shared style helper traits
 *
 * Subclasses still implement get_name(), get_title(), get_icon(),
 * register_controls(), and render() as usual.
 *
 * @package HyperKit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Defense in depth: only define this class if Elementor's Widget_Base is
// actually loadable. class_exists() triggers the autoloader, so if it returns
// false here, extending the class would fatal — bail out instead.
if ( ! class_exists( '\Elementor\Widget_Base' ) ) {
	return;
}

abstract class HK_Widget_Base extends \Elementor\Widget_Base {

	/**
	 * All HyperKit widgets share this category.
	 */
	public function get_categories() {
		return array( HYPERKIT_ELEMENTOR_CATEGORY );
	}

	/**
	 * Default keywords. Subclasses can override or merge.
	 */
	public function get_keywords() {
		return array( 'hyperkit', 'hyper studio' );
	}

	/**
	 * URL to a help page for this widget. Override in subclasses to point
	 * Elementor's "Help" button somewhere useful.
	 */
	public function get_custom_help_url() {
		return HYPERKIT_AUTHOR_URL;
	}
}
