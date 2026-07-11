<?php
/**
 * Module Name: Team Members Carousel
 * Description: Reusable team member profiles displayed as a styleable Elementor carousel.
 * Version:     1.2.0
 * Author:      The Hyper Studio
 * Slug:        team-carousel
 * Icon:        users
 *
 * This module is a thin wrapper around the original HyperStudio Team Member
 * Carousel plugin. The original class files live in includes/ and widgets/
 * unchanged — we just define the constants they expect (pointed at this
 * module's directory inside HyperKit) and instantiate them from register().
 *
 * Backward compatibility (must not change):
 *   - Widget name:    hstc_team_carousel
 *   - CPT slug:       hs_team_member
 *   - Meta keys:      _hstc_*
 *   - Elementor cat:  hyperstudio
 *   - Asset handles:  hstc-swiper, hstc-team-carousel
 *
 * @package HyperKit\Modules\TeamCarousel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Constants the original code expects. We define them only if not already
// defined, in case the standalone plugin is somehow also active during a
// migration window — the standalone plugin would have defined these first
// and we'd silently coexist rather than fataling.
if ( ! defined( 'HSTC_VERSION' ) )         { define( 'HSTC_VERSION',         '1.2.0' ); }
if ( ! defined( 'HSTC_PLUGIN_FILE' ) )     { define( 'HSTC_PLUGIN_FILE',     __FILE__ ); }
if ( ! defined( 'HSTC_PLUGIN_DIR' ) )      { define( 'HSTC_PLUGIN_DIR',      trailingslashit( __DIR__ ) ); }
if ( ! defined( 'HSTC_PLUGIN_URL' ) )      { define( 'HSTC_PLUGIN_URL',      trailingslashit( plugins_url( '', __FILE__ ) ) ); }
if ( ! defined( 'HSTC_PLUGIN_BASENAME' ) ) { define( 'HSTC_PLUGIN_BASENAME', plugin_basename( __FILE__ ) ); }
if ( ! defined( 'HSTC_CPT' ) )             { define( 'HSTC_CPT',             'hs_team_member' ); }

require_once __DIR__ . '/includes/class-hstc-cpt.php';
require_once __DIR__ . '/includes/class-hstc-meta.php';
require_once __DIR__ . '/includes/class-hstc-assets.php';
require_once __DIR__ . '/includes/class-hstc-elementor.php';

class HK_Module_TeamCarousel extends HK_Module {

	public function register() {
		// Don't double-register if the standalone plugin is also active.
		// Each of these classes has hooks that would fire twice otherwise.
		if ( class_exists( 'HyperStudio_Team_Carousel' ) && did_action( 'init' ) ) {
			// Standalone is loaded and has already initialised. Defer to it.
			return;
		}

		new HSTC_CPT_Class();
		new HSTC_Meta_Class();
		new HSTC_Assets_Class();
		new HSTC_Elementor_Class();

		// Reparent the Team Members admin menu under HyperKit instead of
		// leaving it as a top-level item.
		add_action( 'admin_menu', array( $this, 'reparent_cpt_menu' ), 99 );
	}

	/**
	 * Move the Team Members CPT under the HyperKit menu.
	 */
	public function reparent_cpt_menu() {
		remove_menu_page( 'edit.php?post_type=' . HSTC_CPT );

		add_submenu_page(
			HK_Settings::MENU_SLUG,
			__( 'Team Members', 'hyperkit' ),
			__( 'Team Members', 'hyperkit' ),
			'edit_posts',
			'edit.php?post_type=' . HSTC_CPT
		);
	}

	/**
	 * Quick-action links shown on the Modules page card.
	 */
	public function get_admin_actions() {
		return array(
			array(
				'label'   => __( 'New Member', 'hyperkit' ),
				'url'     => admin_url( 'post-new.php?post_type=' . HSTC_CPT ),
				'primary' => true,
			),
			array(
				'label' => __( 'Manage Members', 'hyperkit' ),
				'url'   => admin_url( 'edit.php?post_type=' . HSTC_CPT ),
			),
		);
	}
}

return 'HK_Module_TeamCarousel';
