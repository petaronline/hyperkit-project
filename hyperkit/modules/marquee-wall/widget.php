<?php
/**
 * HyperKit Marquee Wall widget.
 *
 * Renders multiple parallel marquee tracks of images and videos. Each
 * track has its own direction and speed. Items per track are unlimited.
 *
 * Architecture:
 *   - Each track is a flex column. Items inside the track scroll
 *     vertically via CSS keyframes (translateY 0 → -100%).
 *   - To get a seamless loop, the items array is rendered TWICE
 *     back-to-back inside the track. When the first copy has scrolled
 *     fully out, the second copy is already in place, and the animation
 *     resets at -100% (which visually equals 0).
 *   - No JS for the scrolling itself. Pure CSS animation.
 *
 * Mobile placement modes:
 *   - "auto"       : stacks normally in document flow
 *   - "background" : absolutely positioned to fill parent section,
 *                    with a dim overlay. The user places a text widget
 *                    above it in the same section to get the Larven hero
 *                    treatment.
 *   - "hidden"     : display: none on mobile
 *
 * @package HyperKit\Modules\MarqueeWall
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;
use Elementor\Repeater;

class HK_Marquee_Wall_Widget extends HK_Widget_Base {

	public function get_name() {
		return 'hk_marquee_wall';
	}

	public function get_title() {
		return __( 'Marquee Wall', 'hyperkit' );
	}

	public function get_icon() {
		return 'hk-widget-icon hk-widget-icon--carousel-vertical';
	}

	public function get_keywords() {
		return array( 'marquee', 'wall', 'scroll', 'carousel', 'hero', 'larven', 'hyperkit' );
	}

	public function get_style_depends() {
		return array( HK_Module_MarqueeWall::HANDLE_CSS );
	}

	public function get_script_depends() {
		return array( HK_Module_MarqueeWall::HANDLE_JS );
	}

	protected function register_controls() {
		$this->register_content_tracks();
		$this->register_content_layout();
		$this->register_content_fade();
		$this->register_content_mobile();
		$this->register_style_container();
	}

	/* =====================================================================
	 * CONTENT — Tracks (with nested items)
	 * ===================================================================== */
	private function register_content_tracks() {
		$this->start_controls_section( 'section_tracks', array(
			'label' => __( 'Tracks', 'hyperkit' ),
			'tab'   => Controls_Manager::TAB_CONTENT,
		) );

		// Items repeater (nested inside each track).
		$item = new Repeater();

		$item->add_control( 'item_type', array(
			'label'   => __( 'Type', 'hyperkit' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'image',
			'options' => array(
				'image' => __( 'Image', 'hyperkit' ),
				'video' => __( 'Video', 'hyperkit' ),
			),
		) );

		$item->add_control( 'item_image', array(
			'label'     => __( 'Image', 'hyperkit' ),
			'type'      => Controls_Manager::MEDIA,
			'default'   => array( 'url' => '' ),
			'condition' => array( 'item_type' => 'image' ),
		) );

		$item->add_control( 'item_video', array(
			'label'      => __( 'Video file', 'hyperkit' ),
			'type'       => Controls_Manager::MEDIA,
			'media_type' => 'video',
			'default'    => array( 'url' => '' ),
			'condition'  => array( 'item_type' => 'video' ),
		) );

		$item->add_control( 'item_video_poster', array(
			'label'       => __( 'Video poster (optional)', 'hyperkit' ),
			'type'        => Controls_Manager::MEDIA,
			'default'     => array( 'url' => '' ),
			'description' => __( 'Shown while the video loads. Recommended for performance with many videos.', 'hyperkit' ),
			'condition'   => array( 'item_type' => 'video' ),
		) );

		$item->add_control( 'item_alt', array(
			'label'       => __( 'Alt / accessible label', 'hyperkit' ),
			'type'        => Controls_Manager::TEXT,
			'default'     => '',
			'description' => __( 'Optional. Used as alt text on images and aria-label on videos.', 'hyperkit' ),
		) );

		// Track-level controls + nested items repeater inside each track.
		$track = new Repeater();

		$track->add_control( 'track_label', array(
			'label'       => __( 'Track label (internal only)', 'hyperkit' ),
			'type'        => Controls_Manager::TEXT,
			'default'     => '',
			'description' => __( 'For your reference only. Not shown on the frontend.', 'hyperkit' ),
			'label_block' => true,
		) );

		$track->add_control( 'track_direction', array(
			'label'   => __( 'Direction', 'hyperkit' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'up',
			'options' => array(
				'up'   => __( 'Up', 'hyperkit' ),
				'down' => __( 'Down', 'hyperkit' ),
			),
		) );

		$track->add_control( 'track_speed', array(
			'label'       => __( 'Speed (pixels per second)', 'hyperkit' ),
			'type'        => Controls_Manager::NUMBER,
			'min'         => 5,
			'max'         => 400,
			'step'        => 1,
			'default'     => 40,
			'description' => __( 'Higher = faster. Independent of how many items the track has — speed stays consistent.', 'hyperkit' ),
		) );

		$track->add_control( 'track_items', array(
			'label'       => __( 'Items', 'hyperkit' ),
			'type'        => Controls_Manager::REPEATER,
			'fields'      => $item->get_controls(),
			'title_field' => '{{{ item_type === "video" ? "🎬 Video" : "🖼 Image" }}}',
			'default'     => array(),
		) );

		$this->add_control( 'tracks', array(
			'label'       => __( 'Tracks', 'hyperkit' ),
			'type'        => Controls_Manager::REPEATER,
			'fields'      => $track->get_controls(),
			'title_field' => '{{{ track_label || "Track" }}}',
			'default'     => array(
				array(
					'track_label'     => __( 'Track 1', 'hyperkit' ),
					'track_direction' => 'up',
					'track_speed'     => 40,
					'track_items'     => array(),
				),
				array(
					'track_label'     => __( 'Track 2', 'hyperkit' ),
					'track_direction' => 'down',
					'track_speed'     => 35,
					'track_items'     => array(),
				),
			),
		) );

		$this->end_controls_section();
	}

	/* =====================================================================
	 * CONTENT — Layout
	 * ===================================================================== */
	private function register_content_layout() {
		$this->start_controls_section( 'section_layout', array(
			'label' => __( 'Layout', 'hyperkit' ),
			'tab'   => Controls_Manager::TAB_CONTENT,
		) );

		$this->add_responsive_control( 'wall_height', array(
			'label'      => __( 'Wall height', 'hyperkit' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => array( 'px', 'vh' ),
			'range'      => array(
				'px' => array( 'min' => 300, 'max' => 1200 ),
				'vh' => array( 'min' => 30,  'max' => 100 ),
			),
			'default'         => array( 'unit' => 'vh', 'size' => 80 ),
			'tablet_default'  => array( 'unit' => 'vh', 'size' => 60 ),
			'mobile_default'  => array( 'unit' => 'vh', 'size' => 100 ),
			'selectors'  => array(
				'{{WRAPPER}} .hk-mw' => 'height: {{SIZE}}{{UNIT}};',
			),
		) );

		$this->add_responsive_control( 'track_gap', array(
			'label'      => __( 'Gap between tracks', 'hyperkit' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => array( 'px' ),
			'range'      => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
			'default'    => array( 'unit' => 'px', 'size' => 12 ),
			'selectors'  => array(
				'{{WRAPPER}} .hk-mw-tracks' => 'gap: {{SIZE}}{{UNIT}};',
			),
		) );

		$this->add_responsive_control( 'item_gap', array(
			'label'      => __( 'Gap between items (within a track)', 'hyperkit' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => array( 'px' ),
			'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
			'default'    => array( 'unit' => 'px', 'size' => 12 ),
			'selectors'  => array(
				'{{WRAPPER}} .hk-mw-strip' => 'gap: {{SIZE}}{{UNIT}};',
			),
		) );

		$this->add_responsive_control( 'item_radius', array(
			'label'      => __( 'Item corner radius', 'hyperkit' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => array( 'px' ),
			'range'      => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
			'default'    => array( 'unit' => 'px', 'size' => 18 ),
			'selectors'  => array(
				'{{WRAPPER}} .hk-mw-item' => 'border-radius: {{SIZE}}{{UNIT}};',
			),
		) );

		$this->add_control( 'pause_on_hover', array(
			'label'        => __( 'Pause on hover', 'hyperkit' ),
			'type'         => Controls_Manager::SWITCHER,
			'default'      => 'yes',
			'return_value' => 'yes',
		) );

		$this->add_control( 'transform_heading', array(
			'type'      => Controls_Manager::HEADING,
			'label'     => __( 'Transform', 'hyperkit' ),
			'separator' => 'before',
		) );

		$this->add_responsive_control( 'wall_rotate', array(
			'label'       => __( 'Rotate (degrees)', 'hyperkit' ),
			'type'        => Controls_Manager::SLIDER,
			'size_units'  => array( 'deg' ),
			'range'       => array( 'deg' => array( 'min' => -45, 'max' => 45, 'step' => 0.5 ) ),
			'default'     => array( 'unit' => 'deg', 'size' => 0 ),
			'description' => __( 'Tilts the whole wall. Combine with Scale to keep the edges covered.', 'hyperkit' ),
			'selectors'   => array(
				'{{WRAPPER}} .hk-mw-tracks' => '--hk-mw-rotate: {{SIZE}}deg;',
			),
		) );

		$this->add_responsive_control( 'wall_scale', array(
			'label'       => __( 'Scale', 'hyperkit' ),
			'type'        => Controls_Manager::SLIDER,
			'size_units'  => array( '%' ),
			'range'       => array( '%' => array( 'min' => 80, 'max' => 200, 'step' => 1 ) ),
			'default'     => array( 'unit' => '%', 'size' => 100 ),
			'description' => __( 'Useful when rotated: scale up so the tilted wall covers the section edges (e.g. 8° rotation + 115% scale).', 'hyperkit' ),
			'selectors'   => array(
				'{{WRAPPER}} .hk-mw-tracks' => '--hk-mw-scale: calc({{SIZE}} / 100);',
			),
		) );

		$this->add_responsive_control( 'wall_bleed', array(
			'label'       => __( 'Horizontal bleed', 'hyperkit' ),
			'type'        => Controls_Manager::SLIDER,
			'size_units'  => array( '%', 'px' ),
			'range'       => array(
				'%'  => array( 'min' => 0, 'max' => 30, 'step' => 1 ),
				'px' => array( 'min' => 0, 'max' => 300 ),
			),
			'default'     => array( 'unit' => '%', 'size' => 0 ),
			'description' => __( 'Extends the tracks horizontally past the wall, so rotated content has room to fit without showing edge cuts. Try 10–20% when rotating.', 'hyperkit' ),
			'selectors'   => array(
				'{{WRAPPER}} .hk-mw' => '--hk-mw-bleed: {{SIZE}}{{UNIT}};',
			),
		) );

		$this->add_responsive_control( 'wall_offset_x', array(
			'label'      => __( 'Offset X', 'hyperkit' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => array( 'px', '%' ),
			'range'      => array(
				'px' => array( 'min' => -400, 'max' => 400 ),
				'%'  => array( 'min' => -50, 'max' => 50 ),
			),
			'default'    => array( 'unit' => 'px', 'size' => 0 ),
			'selectors'  => array(
				'{{WRAPPER}} .hk-mw-tracks' => '--hk-mw-offset-x: {{SIZE}}{{UNIT}};',
			),
		) );

		$this->add_responsive_control( 'wall_offset_y', array(
			'label'      => __( 'Offset Y', 'hyperkit' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => array( 'px', '%' ),
			'range'      => array(
				'px' => array( 'min' => -400, 'max' => 400 ),
				'%'  => array( 'min' => -50, 'max' => 50 ),
			),
			'default'    => array( 'unit' => 'px', 'size' => 0 ),
			'selectors'  => array(
				'{{WRAPPER}} .hk-mw-tracks' => '--hk-mw-offset-y: {{SIZE}}{{UNIT}};',
			),
		) );

		$this->end_controls_section();
	}

	/* =====================================================================
	 * CONTENT — Fade edges
	 * ===================================================================== */
	private function register_content_fade() {
		$this->start_controls_section( 'section_fade', array(
			'label' => __( 'Edge fade', 'hyperkit' ),
			'tab'   => Controls_Manager::TAB_CONTENT,
		) );

		$this->add_control( 'fade_mode', array(
			'label'       => __( 'Where to fade', 'hyperkit' ),
			'type'        => Controls_Manager::SELECT,
			'default'     => 'both',
			'options'     => array(
				''       => __( 'No fade', 'hyperkit' ),
				'top'    => __( 'Top only', 'hyperkit' ),
				'bottom' => __( 'Bottom only', 'hyperkit' ),
				'both'   => __( 'Top and bottom', 'hyperkit' ),
			),
			'description' => __( 'Fades the marquee to transparent at the edges, blending with whatever is behind the widget.', 'hyperkit' ),
		) );

		$this->add_responsive_control( 'fade_size', array(
			'label'      => __( 'Fade size', 'hyperkit' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => array( '%', 'px' ),
			'range'      => array(
				'%'  => array( 'min' => 0, 'max' => 50 ),
				'px' => array( 'min' => 0, 'max' => 400 ),
			),
			'default'    => array( 'unit' => '%', 'size' => 18 ),
			'condition'  => array( 'fade_mode!' => '' ),
			'selectors'  => array(
				'{{WRAPPER}} .hk-mw' => '--hk-mw-fade-size: {{SIZE}}{{UNIT}};',
			),
		) );

		$this->end_controls_section();
	}

	/* =====================================================================
	 * CONTENT — Mobile placement
	 * ===================================================================== */
	private function register_content_mobile() {
		$this->start_controls_section( 'section_mobile', array(
			'label' => __( 'Mobile placement', 'hyperkit' ),
			'tab'   => Controls_Manager::TAB_CONTENT,
		) );

		$this->add_control( 'mobile_mode', array(
			'label'       => __( 'On mobile, this widget should…', 'hyperkit' ),
			'type'        => Controls_Manager::SELECT,
			'default'     => 'auto',
			'options'     => array(
				'auto'       => __( 'Stack normally (below other widgets)', 'hyperkit' ),
				'background' => __( 'Sit behind content (Larven-style)', 'hyperkit' ),
				'hidden'     => __( 'Hide completely', 'hyperkit' ),
			),
			'description' => __( '<strong>Background mode:</strong> the widget fills its parent Elementor section. Place text widgets in the same section to appear on top. The section must have <code>position: relative</code> (Elementor defaults).', 'hyperkit' ),
		) );

		$this->add_control( 'mobile_overlay_color', array(
			'label'     => __( 'Overlay color (background mode)', 'hyperkit' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => 'rgba(0, 0, 0, 0.55)',
			'condition' => array( 'mobile_mode' => 'background' ),
			'selectors' => array(
				'{{WRAPPER}} .hk-mw-mobile-overlay' => 'background: {{VALUE}};',
			),
		) );

		$this->add_control( 'mobile_breakpoint', array(
			'label'       => __( 'Apply below width (px)', 'hyperkit' ),
			'type'        => Controls_Manager::NUMBER,
			'min'         => 320,
			'max'         => 1200,
			'step'        => 1,
			'default'     => 767,
			'description' => __( 'The mobile placement rules apply below this viewport width.', 'hyperkit' ),
			'condition'   => array( 'mobile_mode!' => 'auto' ),
		) );

		$this->end_controls_section();
	}

	/* =====================================================================
	 * STYLE — Container
	 * ===================================================================== */
	private function register_style_container() {
		$this->start_controls_section( 'section_style_container', array(
			'label' => __( 'Container', 'hyperkit' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		) );

		$this->add_control( 'bg_color', array(
			'label'     => __( 'Background color', 'hyperkit' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '',
			'selectors' => array(
				'{{WRAPPER}} .hk-mw' => 'background-color: {{VALUE}};',
			),
		) );

		$this->end_controls_section();
	}

	/* =====================================================================
	 * RENDER
	 * ===================================================================== */
	protected function render() {
		$settings = $this->get_settings_for_display();
		$tracks   = isset( $settings['tracks'] ) && is_array( $settings['tracks'] ) ? $settings['tracks'] : array();

		// Filter out empty tracks (no items).
		$tracks = array_values( array_filter( $tracks, function ( $t ) {
			return ! empty( $t['track_items'] ) && is_array( $t['track_items'] );
		} ) );

		if ( empty( $tracks ) ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<div class="hk-mw hk-mw--empty" style="padding:32px;text-align:center;border:1px dashed #ccc;border-radius:12px;color:#666;">';
				esc_html_e( 'Add at least one track with at least one item to see the marquee.', 'hyperkit' );
				echo '</div>';
			}
			return;
		}

		$fade_mode   = $settings['fade_mode']   ?? 'both';
		$mobile_mode = $settings['mobile_mode'] ?? 'auto';
		$pause       = 'yes' === ( $settings['pause_on_hover'] ?? 'yes' );
		$breakpoint  = isset( $settings['mobile_breakpoint'] ) ? max( 320, min( 1200, (int) $settings['mobile_breakpoint'] ) ) : 767;

		$classes = array( 'hk-mw' );
		if ( $fade_mode ) {
			$classes[] = 'hk-mw--fade-' . sanitize_html_class( $fade_mode );
		}
		if ( 'background' === $mobile_mode ) {
			$classes[] = 'hk-mw--mobile-bg';
		} elseif ( 'hidden' === $mobile_mode ) {
			$classes[] = 'hk-mw--mobile-hidden';
		}
		if ( $pause ) {
			$classes[] = 'hk-mw--pause-on-hover';
		}

		// Inline style emits the breakpoint as a custom property so
		// the matching @media-style behaviour can be derived from it.
		// CSS media queries can't take variables, so we emit a small
		// scoped <style> block for the mobile breakpoint when needed.
		$widget_id    = 'hk-mw-' . $this->get_id();
		$mobile_style = $this->build_mobile_style( $widget_id, $mobile_mode, $breakpoint );

		echo '<div id="' . esc_attr( $widget_id ) . '" class="' . esc_attr( implode( ' ', $classes ) ) . '">';

		echo '<div class="hk-mw-tracks">';
		foreach ( $tracks as $track ) {
			$this->render_track( $track );
		}
		echo '</div>';

		// Mobile dim overlay (only relevant in background mode; CSS
		// hides it otherwise).
		if ( 'background' === $mobile_mode ) {
			echo '<div class="hk-mw-mobile-overlay" aria-hidden="true"></div>';
		}

		echo '</div>';

		if ( $mobile_style ) {
			echo $mobile_style; // already escaped within build_mobile_style()
		}
	}

	private function render_track( $track ) {
		$items     = $track['track_items'];
		$direction = ( $track['track_direction'] ?? 'up' ) === 'down' ? 'down' : 'up';
		$pps       = isset( $track['track_speed'] ) ? max( 5, min( 400, (int) $track['track_speed'] ) ) : 40;

		$classes = array( 'hk-mw-track', 'hk-mw-track--' . $direction );

		echo '<div class="' . esc_attr( implode( ' ', $classes ) ) . '" data-hk-mw-pps="' . esc_attr( $pps ) . '">';

		// One strip per track. Items are rendered twice INSIDE the strip
		// (back-to-back). The strip animates 0 → -50%, which scrolls
		// exactly one full set of items out — and the second copy is
		// already in place at the same visual position the first copy
		// started, so the loop is seamless.
		echo '<div class="hk-mw-strip">';
		foreach ( $items as $item ) {
			$this->render_item( $item );
		}
		// Duplicate copy — purely visual, hidden from assistive tech.
		foreach ( $items as $item ) {
			$this->render_item( $item, true );
		}
		echo '</div>';

		echo '</div>';
	}

	private function render_item( $item, $duplicate = false ) {
		$type = $item['item_type'] ?? 'image';
		$alt  = trim( (string) ( $item['item_alt'] ?? '' ) );

		echo '<div class="hk-mw-item">';

		if ( 'video' === $type ) {
			$src    = $item['item_video']['url']        ?? '';
			$poster = $item['item_video_poster']['url'] ?? '';
			if ( $src ) {
				$attrs = array(
					'class="hk-mw-media"',
					'src="' . esc_url( $src ) . '"',
					'muted',
					'loop',
					'autoplay',
					'playsinline',
					'preload="metadata"',
				);
				if ( $poster ) {
					$attrs[] = 'poster="' . esc_url( $poster ) . '"';
				}
				if ( $alt ) {
					$attrs[] = 'aria-label="' . esc_attr( $alt ) . '"';
				}
				if ( $duplicate ) {
					// Duplicate copies are purely visual.
					$attrs[] = 'aria-hidden="true"';
				}
				echo '<video ' . implode( ' ', $attrs ) . '></video>';
			}
		} else {
			$src = $item['item_image']['url'] ?? '';
			if ( $src ) {
				$attrs = array(
					'class="hk-mw-media"',
					'src="' . esc_url( $src ) . '"',
					'loading="lazy"',
					'decoding="async"',
					'alt="' . esc_attr( $duplicate ? '' : $alt ) . '"',
				);
				if ( $duplicate ) {
					$attrs[] = 'aria-hidden="true"';
				}
				echo '<img ' . implode( ' ', $attrs ) . ' />';
			}
		}

		echo '</div>';
	}

	/**
	 * Build a scoped <style> block that applies the mobile-placement
	 * behaviour below the chosen breakpoint. We emit this inline rather
	 * than baking the breakpoint into the main CSS file because the
	 * user can change it per widget instance.
	 */
	private function build_mobile_style( $widget_id, $mode, $breakpoint ) {
		if ( 'auto' === $mode || 'hidden' === $mode ) {
			// "Hidden" is handled by a static rule in the CSS file using
			// the default 767px breakpoint. For non-default breakpoints,
			// override here.
			if ( 'hidden' === $mode && 767 !== $breakpoint ) {
				return sprintf(
					'<style>@media (max-width: %1$dpx){#%2$s.hk-mw--mobile-hidden{display:none !important;}}</style>',
					(int) $breakpoint,
					esc_attr( $widget_id )
				);
			}
			return '';
		}

		// Background mode: absolute-fill the parent Elementor section,
		// push the widget behind sibling content, and show the dim
		// overlay. The parent must be position: relative — which
		// Elementor sections always are. A min-height fallback prevents
		// the widget from collapsing to zero if the parent section
		// hasn't been given an explicit height.
		$id    = esc_attr( $widget_id );
		$bp    = (int) $breakpoint;
		$style = "
		@media (max-width: {$bp}px) {
			#{$id}.hk-mw--mobile-bg {
				position: absolute;
				inset: 0;
				z-index: 0;
				width: 100%;
				height: 100%;
				min-height: 100vh;
			}
			#{$id}.hk-mw--mobile-bg .hk-mw-mobile-overlay {
				display: block;
				position: absolute;
				inset: 0;
				pointer-events: none;
				z-index: 2;
			}
		}
		";
		return '<style>' . $style . '</style>';
	}
}
