<?php
/**
 * Module Name: Lineup
 * Description: Reusable list of events with two layouts: compact List or icon-led Boxes. Edit once, show anywhere.
 * Version:     2.4.0
 * Author:      The Hyper Studio
 * Slug:        lineup
 * Icon:        calendar
 *
 * Architecture mirrors the team-carousel module: a CPT for the content
 * (hk_event), a meta box for per-event fields, and an Elementor widget
 * that queries the CPT. The widget supports two layouts driven by one
 * select control, so the same events render two ways without
 * duplicating the data.
 *
 * @package HyperKit\Modules\Lineup
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'HK_LINEUP_CPT' ) ) {
	define( 'HK_LINEUP_CPT', 'hk_event' );
}

require_once __DIR__ . '/includes/class-hk-lineup-cpt.php';
require_once __DIR__ . '/includes/class-hk-lineup-meta.php';

class HK_Module_Lineup extends HK_Module {

	const HANDLE_CSS = 'hk-lineup';

	public function register() {
		new HK_Lineup_CPT();
		new HK_Lineup_Meta();

		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ) );
		add_action( 'elementor/frontend/after_register_styles', array( $this, 'register_assets' ) );
		add_action( 'elementor/preview/enqueue_styles', array( $this, 'register_assets' ) );

		// Editor-only script: relabels repeater rows with event titles.
		add_action( 'elementor/editor/after_enqueue_scripts', array( $this, 'enqueue_editor_assets' ) );

		add_action( 'elementor/widgets/register', array( $this, 'register_widget' ) );

		// Reparent Events under the HyperKit menu instead of leaving it
		// as a top-level item. Same trick team-carousel uses.
		add_action( 'admin_menu', array( $this, 'reparent_cpt_menu' ), 99 );
	}

	public function register_assets() {
		if ( ! wp_style_is( self::HANDLE_CSS, 'registered' ) ) {
			wp_register_style(
				self::HANDLE_CSS,
				$this->url . 'assets/css/lineup.css',
				array(),
				$this->version
			);
		}
	}

	/**
	 * Editor-only JS that relabels repeater rows to show the picked
	 * event's title instead of "Event #ID". Loaded only inside the
	 * Elementor editor panel.
	 */
	public function enqueue_editor_assets() {
		wp_enqueue_script(
			'hk-lineup-editor',
			$this->url . 'assets/js/editor.js',
			array( 'jquery', 'elementor-editor' ),
			$this->version,
			true
		);
	}

	public function register_widget( $widgets_manager ) {
		require_once $this->dir . 'widget.php';
		$widgets_manager->register( new HK_Lineup_Widget() );
	}

	/**
	 * Move "Events" out of the top-level admin menu and under
	 * HyperKit. Cosmetic but keeps the admin sidebar tidy.
	 */
	public function reparent_cpt_menu() {
		if ( ! class_exists( 'HK_Settings' ) ) {
			return;
		}
		remove_menu_page( 'edit.php?post_type=' . HK_LINEUP_CPT );

		add_submenu_page(
			HK_Settings::MENU_SLUG,
			__( 'Events', 'hyperkit' ),
			__( 'Events', 'hyperkit' ),
			'edit_posts',
			'edit.php?post_type=' . HK_LINEUP_CPT
		);
	}

	/**
	 * Shortcut buttons rendered on the Modules page card for this module.
	 */
	public function get_admin_actions() {
		return array(
			array(
				'label'   => __( 'Add Event', 'hyperkit' ),
				'url'     => admin_url( 'post-new.php?post_type=' . HK_LINEUP_CPT ),
				'primary' => true,
			),
			array(
				'label' => __( 'Manage Events', 'hyperkit' ),
				'url'   => admin_url( 'edit.php?post_type=' . HK_LINEUP_CPT ),
			),
		);
	}
}

return 'HK_Module_Lineup';
