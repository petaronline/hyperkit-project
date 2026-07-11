<?php
/**
 * Module Name: Archive Timeline
 * Description: Year-based archive timeline with auto-detected years and per-breakpoint slide counts.
 * Version:     1.3.0
 * Author:      The Hyper Studio
 * Slug:        archive-timeline
 * Icon:        timeline-event
 *
 * This module is a thin wrapper around the original Archive Timeline for
 * Elementor plugin. The original bootstrap file is included verbatim and
 * its init() method is called manually in register() — because the original
 * uses `add_action('plugins_loaded', ...)` which has already fired by the
 * time HyperKit's `elementor/init` callback runs.
 *
 * Backward compatibility (must not change):
 *   - Widget name:    archive_timeline
 *   - Elementor cats: archive-timeline-elementor, general
 *   - Asset handles:  slick-style, slick-theme, slick-script,
 *                     archive-timeline-elementor
 *   - Shortcode:      [archive-timeline]
 *
 * @package HyperKit\Modules\ArchiveTimeline
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// The original plugin file defines its constants from __FILE__, so paths
// will resolve correctly to this module's directory inside HyperKit.
require_once __DIR__ . '/archive-timeline-elementor.php';

class HK_Module_ArchiveTimeline extends HK_Module {

	public function register() {
		if ( ! class_exists( 'Archive_Timeline_Elementor_Plugin' ) ) {
			return;
		}

		// The original constructor adds `add_action('plugins_loaded', ...)`
		// which has already fired by now — so we manually invoke init() to
		// register everything (assets, filters, shortcode, Elementor hooks).
		// init() checks did_action('elementor/loaded') itself, and we only
		// reach this code from elementor/init, so that check passes.
		Archive_Timeline_Elementor_Plugin::instance()->init();
	}
}

return 'HK_Module_ArchiveTimeline';
