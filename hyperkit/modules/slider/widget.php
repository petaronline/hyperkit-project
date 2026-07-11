<?php
/**
 * HyperKit Slider widget.
 *
 * Card carousel with edge-peek (Echo-style), built on Swiper 11.
 *
 * Slides are a manual repeater. Each slide has:
 *   - media (image or video)
 *   - title
 *   - description
 *   - optional link
 *   - optional accent color (used for the media area's tint)
 *
 * @package HyperKit\Modules\Slider
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;
use Elementor\Repeater;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Box_Shadow;

class HK_Slider_Widget extends HK_Widget_Base {

	public function get_name() {
		return 'hk_slider';
	}

	public function get_title() {
		return __( 'Slider', 'hyperkit' );
	}

	public function get_icon() {
		return 'hk-widget-icon hk-widget-icon--grid';
	}

	public function get_keywords() {
		return array( 'slider', 'carousel', 'cards', 'swiper', 'hyperkit' );
	}

	public function get_style_depends() {
		return array( HK_Module_Slider::HANDLE_CSS );
	}

	public function get_script_depends() {
		return array( HK_Module_Slider::HANDLE_JS );
	}

	protected function register_controls() {
		$this->register_content_slides();
		$this->register_content_layout();
		$this->register_content_behavior();
		$this->register_content_navigation();
		$this->register_style_card();
		$this->register_style_media();
		$this->register_style_text();
		$this->register_style_navigation();
	}

	/* =====================================================================
	 * CONTENT — Slides
	 * ===================================================================== */
	private function register_content_slides() {
		$this->start_controls_section( 'section_slides', array(
			'label' => __( 'Slides', 'hyperkit' ),
			'tab'   => Controls_Manager::TAB_CONTENT,
		) );

		$r = new Repeater();

		$r->add_control( 'media_type', array(
			'label'   => __( 'Media type', 'hyperkit' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'image',
			'options' => array(
				'image' => __( 'Image', 'hyperkit' ),
				'video' => __( 'Video', 'hyperkit' ),
				'color' => __( 'Color block (no media)', 'hyperkit' ),
			),
		) );

		$r->add_control( 'image', array(
			'label'     => __( 'Image', 'hyperkit' ),
			'type'      => Controls_Manager::MEDIA,
			'default'   => array( 'url' => '' ),
			'condition' => array( 'media_type' => 'image' ),
		) );

		$r->add_control( 'video', array(
			'label'      => __( 'Video file', 'hyperkit' ),
			'type'       => Controls_Manager::MEDIA,
			'media_type' => 'video',
			'default'    => array( 'url' => '' ),
			'condition'  => array( 'media_type' => 'video' ),
		) );

		$r->add_control( 'video_poster', array(
			'label'     => __( 'Video poster', 'hyperkit' ),
			'type'      => Controls_Manager::MEDIA,
			'default'   => array( 'url' => '' ),
			'condition' => array( 'media_type' => 'video' ),
		) );

		$r->add_control( 'media_color', array(
			'label'     => __( 'Media area color', 'hyperkit' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '',
			'description' => __( 'Used as a tint on top of media, or as the full media area when type is "Color block".', 'hyperkit' ),
		) );

		$r->add_control( 'title', array(
			'label'       => __( 'Title', 'hyperkit' ),
			'type'        => Controls_Manager::TEXT,
			'default'     => '',
			'label_block' => true,
		) );

		$r->add_control( 'description', array(
			'label'   => __( 'Description', 'hyperkit' ),
			'type'    => Controls_Manager::TEXTAREA,
			'rows'    => 4,
			'default' => '',
		) );

		$r->add_control( 'link', array(
			'label'         => __( 'Link', 'hyperkit' ),
			'type'          => Controls_Manager::URL,
			'default'       => array( 'url' => '', 'is_external' => false, 'nofollow' => false ),
			'show_external' => true,
		) );

		$this->add_control( 'slides', array(
			'label'   => __( 'Slides', 'hyperkit' ),
			'type'    => Controls_Manager::REPEATER,
			'fields'  => $r->get_controls(),
			'default' => array(
				array( 'title' => __( 'One customer view', 'hyperkit' ),    'media_color' => '#F2FF6B', 'media_type' => 'color' ),
				array( 'title' => __( 'Clear next step', 'hyperkit' ),      'media_color' => '#7FC7FF', 'media_type' => 'color' ),
				array( 'title' => __( 'Forecasts you can stand behind', 'hyperkit' ), 'media_color' => '#8FE082', 'media_type' => 'color' ),
				array( 'title' => __( 'Automatic CRM updates', 'hyperkit' ), 'media_color' => '#FFB35C', 'media_type' => 'color' ),
				array( 'title' => __( 'Relationship signals', 'hyperkit' ), 'media_color' => '#C9A8FF', 'media_type' => 'color' ),
			),
			'title_field' => '{{{ title }}}',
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

		$this->add_responsive_control( 'slides_per_view', array(
			'label'        => __( 'Slides visible', 'hyperkit' ),
			'type'         => Controls_Manager::NUMBER,
			'min'          => 1,
			'max'          => 8,
			'step'         => 1,
			'default'      => 4,
			'tablet_default' => 2,
			'mobile_default' => 1,
			'description'  => __( 'How many full cards are visible across the slider width.', 'hyperkit' ),
		) );

		$this->add_responsive_control( 'gap', array(
			'label'      => __( 'Gap between slides', 'hyperkit' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => array( 'px' ),
			'range'      => array( 'px' => array( 'min' => 0, 'max' => 80 ) ),
			'default'    => array( 'unit' => 'px', 'size' => 24 ),
		) );

		$this->add_responsive_control( 'edge_peek', array(
			'label'      => __( 'Edge peek', 'hyperkit' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => array( 'px' ),
			'range'      => array( 'px' => array( 'min' => 0, 'max' => 200 ) ),
			'default'    => array( 'unit' => 'px', 'size' => 60 ),
			'description' => __( 'How much of the off-screen neighbor cards peeks at each edge. Set to 0 for flush slides.', 'hyperkit' ),
			'selectors'  => array(
				'{{WRAPPER}} .hk-sl' => '--hk-sl-peek: {{SIZE}}{{UNIT}};',
			),
		) );

		$this->add_responsive_control( 'card_aspect', array(
			'label'   => __( 'Card aspect ratio', 'hyperkit' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'auto',
			'options' => array(
				'auto'  => __( 'Auto (fits content)', 'hyperkit' ),
				'1/1'   => __( 'Square (1:1)', 'hyperkit' ),
				'3/4'   => __( 'Portrait (3:4)', 'hyperkit' ),
				'4/3'   => __( 'Landscape (4:3)', 'hyperkit' ),
				'4/5'   => __( '4:5', 'hyperkit' ),
				'2/3'   => __( '2:3', 'hyperkit' ),
				'5/7'   => __( '5:7', 'hyperkit' ),
			),
			'selectors' => array(
				'{{WRAPPER}} .hk-sl__card' => 'aspect-ratio: {{VALUE}};',
			),
			'selectors_dictionary' => array(
				'auto' => 'auto',
			),
		) );

		$this->add_control( 'media_aspect', array(
			'label'   => __( 'Media area aspect ratio', 'hyperkit' ),
			'type'    => Controls_Manager::SELECT,
			'default' => '16/9',
			'options' => array(
				'16/9'  => '16:9',
				'4/3'   => '4:3',
				'1/1'   => '1:1',
				'3/2'   => '3:2',
				'5/4'   => '5:4',
				'21/9'  => '21:9',
			),
			'selectors' => array(
				'{{WRAPPER}} .hk-sl__media' => 'aspect-ratio: {{VALUE}};',
			),
			'description' => __( 'The top media area of each card uses this ratio.', 'hyperkit' ),
		) );

		$this->end_controls_section();
	}

	/* =====================================================================
	 * CONTENT — Behavior
	 * ===================================================================== */
	private function register_content_behavior() {
		$this->start_controls_section( 'section_behavior', array(
			'label' => __( 'Behavior', 'hyperkit' ),
			'tab'   => Controls_Manager::TAB_CONTENT,
		) );

		$this->add_control( 'loop', array(
			'label'        => __( 'Loop', 'hyperkit' ),
			'type'         => Controls_Manager::SWITCHER,
			'default'      => '',
			'return_value' => 'yes',
		) );

		$this->add_control( 'autoplay', array(
			'label'        => __( 'Autoplay', 'hyperkit' ),
			'type'         => Controls_Manager::SWITCHER,
			'default'      => '',
			'return_value' => 'yes',
		) );

		$this->add_control( 'autoplay_delay', array(
			'label'   => __( 'Autoplay delay (ms)', 'hyperkit' ),
			'type'    => Controls_Manager::NUMBER,
			'default' => 4000,
			'min'     => 500,
			'max'     => 20000,
			'step'    => 100,
			'condition' => array( 'autoplay' => 'yes' ),
		) );

		$this->add_control( 'pause_on_hover', array(
			'label'        => __( 'Pause on hover', 'hyperkit' ),
			'type'         => Controls_Manager::SWITCHER,
			'default'      => 'yes',
			'return_value' => 'yes',
			'condition'    => array( 'autoplay' => 'yes' ),
		) );

		$this->add_control( 'speed', array(
			'label'   => __( 'Transition speed (ms)', 'hyperkit' ),
			'type'    => Controls_Manager::NUMBER,
			'default' => 500,
			'min'     => 100,
			'max'     => 2000,
			'step'    => 50,
		) );

		$this->add_control( 'scroll_step', array(
			'label'   => __( 'Scroll step', 'hyperkit' ),
			'type'    => Controls_Manager::SELECT,
			'default' => '1',
			'options' => array(
				'1'    => __( 'One card at a time', 'hyperkit' ),
				'page' => __( 'Full page', 'hyperkit' ),
			),
		) );

		$this->add_control( 'keyboard', array(
			'label'        => __( 'Keyboard navigation', 'hyperkit' ),
			'type'         => Controls_Manager::SWITCHER,
			'default'      => 'yes',
			'return_value' => 'yes',
			'description'  => __( 'Arrow keys advance the slider when it has focus.', 'hyperkit' ),
		) );

		$this->add_control( 'grab_cursor', array(
			'label'        => __( 'Grab cursor', 'hyperkit' ),
			'type'         => Controls_Manager::SWITCHER,
			'default'      => 'yes',
			'return_value' => 'yes',
		) );

		$this->end_controls_section();
	}

	/* =====================================================================
	 * CONTENT — Navigation
	 * ===================================================================== */
	private function register_content_navigation() {
		$this->start_controls_section( 'section_navigation', array(
			'label' => __( 'Navigation', 'hyperkit' ),
			'tab'   => Controls_Manager::TAB_CONTENT,
		) );

		$this->add_control( 'pagination_style', array(
			'label'   => __( 'Pagination', 'hyperkit' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'dots',
			'options' => array(
				''         => __( 'None', 'hyperkit' ),
				'dots'     => __( 'Dots', 'hyperkit' ),
				'progress' => __( 'Progress bar', 'hyperkit' ),
				'numbers'  => __( 'Numbers (1/5)', 'hyperkit' ),
			),
		) );

		$this->add_control( 'arrows_style', array(
			'label'   => __( 'Arrows', 'hyperkit' ),
			'type'    => Controls_Manager::SELECT,
			'default' => '',
			'options' => array(
				''        => __( 'None', 'hyperkit' ),
				'split'   => __( 'Split (edge-anchored)', 'hyperkit' ),
				'grouped' => __( 'Grouped (above pagination)', 'hyperkit' ),
			),
		) );

		$this->add_control( 'arrows_fade_when_idle', array(
			'label'        => __( 'Fade arrows when idle', 'hyperkit' ),
			'type'         => Controls_Manager::SWITCHER,
			'default'      => '',
			'return_value' => 'yes',
			'condition'    => array( 'arrows_style!' => '' ),
		) );

		$this->end_controls_section();
	}

	/* =====================================================================
	 * STYLE — Card
	 * ===================================================================== */
	private function register_style_card() {
		$this->start_controls_section( 'section_style_card', array(
			'label' => __( 'Card', 'hyperkit' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		) );

		$this->add_control( 'card_bg', array(
			'label'     => __( 'Background', 'hyperkit' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#ffffff',
			'selectors' => array(
				'{{WRAPPER}} .hk-sl__card' => 'background: {{VALUE}};',
			),
		) );

		$this->add_responsive_control( 'card_radius', array(
			'label'      => __( 'Corner radius', 'hyperkit' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => array( 'px' ),
			'range'      => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
			'default'    => array( 'unit' => 'px', 'size' => 20 ),
			'selectors'  => array(
				'{{WRAPPER}} .hk-sl__card' => 'border-radius: {{SIZE}}{{UNIT}};',
			),
		) );

		$this->add_responsive_control( 'card_padding', array(
			'label'      => __( 'Body padding', 'hyperkit' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => array( 'px' ),
			'default'    => array( 'top' => 28, 'right' => 28, 'bottom' => 28, 'left' => 28, 'unit' => 'px', 'isLinked' => false ),
			'selectors'  => array(
				'{{WRAPPER}} .hk-sl__body' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		) );

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'card_shadow',
				'selector' => '{{WRAPPER}} .hk-sl__card',
			)
		);

		$this->end_controls_section();
	}

	/* =====================================================================
	 * STYLE — Media area
	 * ===================================================================== */
	private function register_style_media() {
		$this->start_controls_section( 'section_style_media', array(
			'label' => __( 'Media area', 'hyperkit' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		) );

		$this->add_control( 'media_fallback_color', array(
			'label'     => __( 'Default color (when slide has none)', 'hyperkit' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#f4f4f4',
			'selectors' => array(
				'{{WRAPPER}} .hk-sl' => '--hk-sl-media-bg: {{VALUE}};',
			),
		) );

		$this->end_controls_section();
	}

	/* =====================================================================
	 * STYLE — Text
	 * ===================================================================== */
	private function register_style_text() {
		$this->start_controls_section( 'section_style_text', array(
			'label' => __( 'Text', 'hyperkit' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		) );

		$this->add_control( 'title_heading', array(
			'type'  => Controls_Manager::HEADING,
			'label' => __( 'Title', 'hyperkit' ),
		) );

		$this->add_control( 'title_color', array(
			'label'     => __( 'Color', 'hyperkit' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#1a1a1a',
			'selectors' => array(
				'{{WRAPPER}} .hk-sl__title' => 'color: {{VALUE}};',
			),
		) );

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'title_typography',
				'selector' => '{{WRAPPER}} .hk-sl__title',
			)
		);

		$this->add_control( 'desc_heading', array(
			'type'      => Controls_Manager::HEADING,
			'label'     => __( 'Description', 'hyperkit' ),
			'separator' => 'before',
		) );

		$this->add_control( 'desc_color', array(
			'label'     => __( 'Color', 'hyperkit' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#555',
			'selectors' => array(
				'{{WRAPPER}} .hk-sl__desc' => 'color: {{VALUE}};',
			),
		) );

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'desc_typography',
				'selector' => '{{WRAPPER}} .hk-sl__desc',
			)
		);

		$this->end_controls_section();
	}

	/* =====================================================================
	 * STYLE — Navigation
	 * ===================================================================== */
	private function register_style_navigation() {
		$this->start_controls_section( 'section_style_nav', array(
			'label' => __( 'Navigation style', 'hyperkit' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		) );

		$this->add_control( 'arrow_color', array(
			'label'     => __( 'Arrow color', 'hyperkit' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#1a1a1a',
			'selectors' => array(
				'{{WRAPPER}} .hk-sl__arrow' => '--hk-sl-arrow-fg: {{VALUE}};',
			),
		) );

		$this->add_control( 'arrow_bg', array(
			'label'     => __( 'Arrow background', 'hyperkit' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#ffffff',
			'selectors' => array(
				'{{WRAPPER}} .hk-sl__arrow' => '--hk-sl-arrow-bg: {{VALUE}};',
			),
		) );

		$this->add_control( 'pagination_color', array(
			'label'     => __( 'Pagination color', 'hyperkit' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#1a1a1a',
			'selectors' => array(
				'{{WRAPPER}} .hk-sl__pagination' => '--hk-sl-pagination-fg: {{VALUE}};',
			),
		) );

		$this->add_control( 'pagination_inactive', array(
			'label'     => __( 'Pagination inactive', 'hyperkit' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => 'rgba(0,0,0,0.2)',
			'selectors' => array(
				'{{WRAPPER}} .hk-sl__pagination' => '--hk-sl-pagination-inactive: {{VALUE}};',
			),
		) );

		$this->end_controls_section();
	}

	/* =====================================================================
	 * RENDER
	 * ===================================================================== */
	protected function render() {
		$s      = $this->get_settings_for_display();
		$slides = isset( $s['slides'] ) && is_array( $s['slides'] ) ? $s['slides'] : array();

		$slides = array_values( array_filter( $slides, function ( $sl ) {
			return ! empty( $sl['title'] ) || ! empty( $sl['description'] ) ||
				! empty( $sl['image']['url'] ) || ! empty( $sl['video']['url'] ) ||
				! empty( $sl['media_color'] );
		} ) );

		if ( empty( $slides ) ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<div class="hk-sl hk-sl--empty" style="padding:24px;border:1px dashed #ccc;border-radius:12px;color:#666;text-align:center;">';
				esc_html_e( 'Add at least one slide to see the slider.', 'hyperkit' );
				echo '</div>';
			}
			return;
		}

		// Per-breakpoint visible-count + gap. Elementor's responsive
		// controls store as slides_per_view / slides_per_view_tablet /
		// slides_per_view_mobile (same with gap).
		$config = array(
			'speed'         => max( 100, min( 2000, (int) ( $s['speed'] ?? 500 ) ) ),
			'loop'          => ( $s['loop']           ?? '' ) === 'yes',
			'autoplay'      => ( $s['autoplay']       ?? '' ) === 'yes',
			'autoplayDelay' => max( 500, min( 20000, (int) ( $s['autoplay_delay'] ?? 4000 ) ) ),
			'pauseOnHover'  => ( $s['pause_on_hover'] ?? '' ) === 'yes',
			'keyboard'      => ( $s['keyboard']       ?? '' ) === 'yes',
			'grabCursor'    => ( $s['grab_cursor']    ?? '' ) === 'yes',
			'scrollStep'    => ( $s['scroll_step']    ?? '1' ) === 'page' ? 'page' : '1',
			'pagination'    => $s['pagination_style'] ?? 'dots',
			'arrows'        => $s['arrows_style']     ?? '',
			'breakpoints'   => array(
				'desktop' => array(
					'slidesPerView' => max( 1, (int) ( $s['slides_per_view']        ?? 4 ) ),
					'gap'           => (int) ( $s['gap']['size']                    ?? 24 ),
				),
				'tablet' => array(
					'slidesPerView' => max( 1, (int) ( $s['slides_per_view_tablet'] ?? 2 ) ),
					'gap'           => (int) ( $s['gap_tablet']['size']             ?? 24 ),
				),
				'mobile' => array(
					'slidesPerView' => max( 1, (int) ( $s['slides_per_view_mobile'] ?? 1 ) ),
					'gap'           => (int) ( $s['gap_mobile']['size']             ?? 16 ),
				),
			),
		);

		$config_json = wp_json_encode( $config );

		$root_classes = array( 'hk-sl' );
		if ( $config['arrows'] ) {
			$root_classes[] = 'hk-sl--arrows-' . $config['arrows'];
		}
		if ( $config['pagination'] ) {
			$root_classes[] = 'hk-sl--pag-' . $config['pagination'];
		}
		if ( ( $s['arrows_fade_when_idle'] ?? '' ) === 'yes' ) {
			$root_classes[] = 'hk-sl--arrows-fade';
		}

		// Outer wrapper holds the swiper + nav UI.
		echo '<div class="' . esc_attr( implode( ' ', $root_classes ) ) . '" data-hk-sl="' . esc_attr( $config_json ) . '">';

		echo '<div class="hk-sl__viewport swiper">';
		echo '<div class="swiper-wrapper">';
		foreach ( $slides as $idx => $sl ) {
			$this->render_slide( $sl, $idx );
		}
		echo '</div>';
		echo '</div>';

		// Pagination + arrows. Swiper hooks find these via the
		// data-hk-sl-* attributes. We emit them outside the .swiper
		// element so they're not clipped by overflow:hidden.
		if ( $config['pagination'] ) {
			echo '<div class="hk-sl__pagination hk-sl__pagination--' . esc_attr( $config['pagination'] ) . '" data-hk-sl-pagination></div>';
		}
		if ( $config['arrows'] ) {
			echo '<button type="button" class="hk-sl__arrow hk-sl__arrow--prev" data-hk-sl-prev aria-label="' . esc_attr__( 'Previous slide', 'hyperkit' ) . '">';
			echo '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 6l-6 6 6 6"/></svg>';
			echo '</button>';
			echo '<button type="button" class="hk-sl__arrow hk-sl__arrow--next" data-hk-sl-next aria-label="' . esc_attr__( 'Next slide', 'hyperkit' ) . '">';
			echo '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>';
			echo '</button>';
		}

		echo '</div>';
	}

	private function render_slide( $sl, $idx ) {
		$media_type  = $sl['media_type']  ?? 'image';
		$media_color = $sl['media_color'] ?? '';
		$title       = (string) ( $sl['title']       ?? '' );
		$desc        = (string) ( $sl['description'] ?? '' );
		$url         = $sl['link']['url'] ?? '';
		$ext         = ! empty( $sl['link']['is_external'] );
		$nof         = ! empty( $sl['link']['nofollow'] );

		echo '<div class="swiper-slide">';
		echo '<div class="hk-sl__card">';

		// Media area.
		$media_style = '';
		if ( $media_color !== '' ) {
			$media_style = ' style="background-color:' . esc_attr( $media_color ) . ';"';
		}
		echo '<div class="hk-sl__media hk-sl__media--' . esc_attr( $media_type ) . '"' . $media_style . '>';

		if ( $media_type === 'image' && ! empty( $sl['image']['url'] ) ) {
			$img_id  = ! empty( $sl['image']['id'] ) ? (int) $sl['image']['id'] : 0;
			$img_alt = $img_id ? trim( (string) get_post_meta( $img_id, '_wp_attachment_image_alt', true ) ) : '';
			printf(
				'<img class="hk-sl__media-img" src="%1$s" alt="%2$s" loading="lazy" decoding="async" />',
				esc_url( $sl['image']['url'] ),
				esc_attr( $img_alt )
			);
		} elseif ( $media_type === 'video' && ! empty( $sl['video']['url'] ) ) {
			$poster = $sl['video_poster']['url'] ?? '';
			$poster_attr = $poster ? ' poster="' . esc_url( $poster ) . '"' : '';
			printf(
				'<video class="hk-sl__media-video" src="%1$s"%2$s muted loop autoplay playsinline preload="metadata"></video>',
				esc_url( $sl['video']['url'] ),
				$poster_attr
			);
		}
		echo '</div>';

		// Body.
		echo '<div class="hk-sl__body">';
		if ( $title !== '' ) {
			echo '<h3 class="hk-sl__title">' . esc_html( $title ) . '</h3>';
		}
		if ( $desc !== '' ) {
			echo '<p class="hk-sl__desc">' . esc_html( $desc ) . '</p>';
		}
		echo '</div>';

		// Whole-card link overlay if URL set.
		if ( $url ) {
			$rel = array();
			if ( $ext ) $rel[] = 'noopener';
			if ( $nof ) $rel[] = 'nofollow';
			printf(
				'<a class="hk-sl__link" href="%1$s"%2$s%3$s aria-label="%4$s"></a>',
				esc_url( $url ),
				$ext ? ' target="_blank"' : '',
				$rel ? ' rel="' . esc_attr( implode( ' ', $rel ) ) . '"' : '',
				esc_attr( $title ?: __( 'Open slide', 'hyperkit' ) )
			);
		}

		echo '</div>'; // .hk-sl__card
		echo '</div>'; // .swiper-slide
	}
}
