<?php
/**
 * Elementor integration: widget category + widget registration.
 *
 * @package HyperStudio_Team_Carousel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class HSTC_Elementor_Class {

	public function __construct() {
		add_action( 'elementor/elements/categories_registered', array( $this, 'add_category' ) );
		add_action( 'elementor/widgets/register', array( $this, 'register_widgets' ) );
	}

	public function add_category( $elements_manager ) {
		$elements_manager->add_category(
			'hyperstudio',
			array(
				'title' => __( 'Hyper Studio', 'hs-team-carousel' ),
				'icon'  => 'eicon-apps',
			)
		);
	}

	public function register_widgets( $widgets_manager ) {
		try {
			require_once HSTC_PLUGIN_DIR . 'widgets/class-hstc-team-carousel-widget.php';
			$widgets_manager->register( new \HSTC_Team_Carousel_Widget() );
		} catch ( \Throwable $e ) {
			error_log( '[HSTC] widget registration failed: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine() );
		}
	}
}
