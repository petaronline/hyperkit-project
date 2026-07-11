<?php
/**
 * HyperKit Lifted Carousel widget.
 *
 * Centered horizontal carousel where the active (centered) card lifts
 * upward and reveals its content beneath. Non-active cards stay in
 * line and show only the image. Built on Swiper 11 with
 * `centeredSlides: true` so the active slide always sits in the
 * middle of the viewport.
 *
 * Per-slide content: image, optional tag, title, description, CTA
 * (text + link). Only the active slide's content is visible.
 *
 * @package HyperKit\Modules\LiftedCarousel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;
use Elementor\Repeater;
use Elementor\Group_Control_Typography;

class HK_Lifted_Carousel_Widget extends HK_Widget_Base {

	public function get_name() {
		return 'hk_lifted_carousel';
	}

	public function get_title() {
		return __( 'Lifted Carousel', 'hyperkit' );
	}

	public function get_icon() {
		return 'hk-widget-icon hk-widget-icon--photos';
	}

	public function get_keywords() {
		return array( 'lifted', 'carousel', 'centered', 'focus', 'hyperkit' );
	}

	public function get_style_depends() {
		return array( HK_Module_LiftedCarousel::HANDLE_CSS );
	}

	public function get_script_depends() {
		return array( HK_Module_LiftedCarousel::HANDLE_JS );
	}

	protected function register_controls() {
		$this->register_content_slides();
		$this->register_content_layout();
		$this->register_content_behavior();
		$this->register_content_navigation();
		$this->register_style_card();
		$this->register_style_tag();
		$this->register_style_text();
		$this->register_style_cta();
		$this->register_style_arrows();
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

		$r->add_control( 'image', array(
			'label'   => __( 'Image', 'hyperkit' ),
			'type'    => Controls_Manager::MEDIA,
			'default' => array( 'url' => '' ),
		) );

		$r->add_control( 'tag', array(
			'label'       => __( 'Tag (optional)', 'hyperkit' ),
			'type'        => Controls_Manager::TEXT,
			'default'     => '',
			'placeholder' => __( 'e.g. Strategy', 'hyperkit' ),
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
			'rows'    => 3,
			'default' => '',
		) );

		$r->add_control( 'cta_text', array(
			'label'   => __( 'CTA text (optional)', 'hyperkit' ),
			'type'    => Controls_Manager::TEXT,
			'default' => '',
		) );

		$r->add_control( 'cta_link', array(
			'label'         => __( 'CTA link', 'hyperkit' ),
			'type'          => Controls_Manager::URL,
			'default'       => array( 'url' => '', 'is_external' => false, 'nofollow' => false ),
			'show_external' => true,
		) );

		$this->add_control( 'slides', array(
			'label'   => __( 'Slides', 'hyperkit' ),
			'type'    => Controls_Manager::REPEATER,
			'fields'  => $r->get_controls(),
			'default' => array(
				array(
					'tag'         => __( 'Workflow', 'hyperkit' ),
					'title'       => __( 'Smart Workflow', 'hyperkit' ),
					'description' => __( 'Clean, structured processes', 'hyperkit' ),
					'cta_text'    => __( 'Learn more', 'hyperkit' ),
				),
				array(
					'tag'         => __( 'Strategy', 'hyperkit' ),
					'title'       => __( 'Creative Direction', 'hyperkit' ),
					'description' => __( 'Clear visual direction', 'hyperkit' ),
					'cta_text'    => __( 'Learn more', 'hyperkit' ),
				),
				array(
					'tag'         => __( 'Product', 'hyperkit' ),
					'title'       => __( 'Digital Products', 'hyperkit' ),
					'description' => __( 'Intuitive and modern', 'hyperkit' ),
					'cta_text'    => __( 'Learn more', 'hyperkit' ),
				),
				array(
					'tag'         => __( 'Branding', 'hyperkit' ),
					'title'       => __( 'Identity', 'hyperkit' ),
					'description' => __( 'Consistent brand presence', 'hyperkit' ),
					'cta_text'    => __( 'Learn more', 'hyperkit' ),
				),
				array(
					'tag'         => __( 'Interaction', 'hyperkit' ),
					'title'       => __( 'Interactive Experiences', 'hyperkit' ),
					'description' => __( 'Engaging micro interactions', 'hyperkit' ),
					'cta_text'    => __( 'Learn more', 'hyperkit' ),
				),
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

		$this->add_responsive_control( 'card_width', array(
			'label'      => __( 'Card width', 'hyperkit' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => array( 'px' ),
			'range'      => array( 'px' => array( 'min' => 160, 'max' => 600 ) ),
			'default'        => array( 'unit' => 'px', 'size' => 320 ),
			'tablet_default' => array( 'unit' => 'px', 'size' => 260 ),
			'mobile_default' => array( 'unit' => 'px', 'size' => 220 ),
			'selectors'  => array(
				'{{WRAPPER}} .hk-lc .swiper-slide' => 'width: {{SIZE}}{{UNIT}};',
			),
		) );

		$this->add_responsive_control( 'card_height', array(
			'label'      => __( 'Card height', 'hyperkit' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => array( 'px' ),
			'range'      => array( 'px' => array( 'min' => 200, 'max' => 800 ) ),
			'default'        => array( 'unit' => 'px', 'size' => 420 ),
			'tablet_default' => array( 'unit' => 'px', 'size' => 360 ),
			'mobile_default' => array( 'unit' => 'px', 'size' => 320 ),
			'selectors'  => array(
				'{{WRAPPER}} .hk-lc__card' => 'height: {{SIZE}}{{UNIT}};',
			),
		) );

		$this->add_responsive_control( 'gap', array(
			'label'      => __( 'Gap between cards', 'hyperkit' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => array( 'px' ),
			'range'      => array( 'px' => array( 'min' => 0, 'max' => 80 ) ),
			'default'        => array( 'unit' => 'px', 'size' => 24 ),
			'tablet_default' => array( 'unit' => 'px', 'size' => 18 ),
			'mobile_default' => array( 'unit' => 'px', 'size' => 14 ),
		) );

		$this->add_responsive_control( 'lift_amount', array(
			'label'      => __( 'Active card lift', 'hyperkit' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => array( 'px' ),
			'range'      => array( 'px' => array( 'min' => 0, 'max' => 120 ) ),
			'default'        => array( 'unit' => 'px', 'size' => 40 ),
			'tablet_default' => array( 'unit' => 'px', 'size' => 32 ),
			'mobile_default' => array( 'unit' => 'px', 'size' => 24 ),
			'description' => __( 'How far the active card moves upward.', 'hyperkit' ),
			'selectors'  => array(
				'{{WRAPPER}} .hk-lc' => '--hk-lc-lift: {{SIZE}}{{UNIT}};',
			),
		) );

		$this->add_responsive_control( 'card_radius', array(
			'label'      => __( 'Card corner radius', 'hyperkit' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => array( 'px' ),
			'range'      => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
			'default'    => array( 'unit' => 'px', 'size' => 20 ),
			'selectors'  => array(
				'{{WRAPPER}} .hk-lc__card' => 'border-radius: {{SIZE}}{{UNIT}};',
			),
		) );

		$this->add_responsive_control( 'content_gap', array(
			'label'      => __( 'Gap between card and content', 'hyperkit' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => array( 'px' ),
			'range'      => array( 'px' => array( 'min' => 0, 'max' => 80 ) ),
			'default'    => array( 'unit' => 'px', 'size' => 24 ),
			'selectors'  => array(
				'{{WRAPPER}} .hk-lc__details' => 'margin-top: {{SIZE}}{{UNIT}};',
			),
		) );

		$this->add_responsive_control( 'title_desc_gap', array(
			'label'      => __( 'Gap between title and description', 'hyperkit' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => array( 'px' ),
			'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
			'default'    => array( 'unit' => 'px', 'size' => 8 ),
			'selectors'  => array(
				'{{WRAPPER}} .hk-lc__details' => 'gap: {{SIZE}}{{UNIT}};',
			),
		) );

		$this->add_control( 'tag_position', array(
			'label'   => __( 'Tag position', 'hyperkit' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'above-title',
			'options' => array(
				'above-title'  => __( 'Above title', 'hyperkit' ),
				'on-card-tl'   => __( 'On card — top left', 'hyperkit' ),
				'on-card-tr'   => __( 'On card — top right', 'hyperkit' ),
				'on-card-bl'   => __( 'On card — bottom left', 'hyperkit' ),
				'on-card-br'   => __( 'On card — bottom right', 'hyperkit' ),
				'hidden'       => __( 'Hidden', 'hyperkit' ),
			),
		) );

		$this->add_control( 'cta_position', array(
			'label'   => __( 'CTA position', 'hyperkit' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'below-desc',
			'options' => array(
				'below-desc'    => __( 'Below description (button)', 'hyperkit' ),
				'overlay-card'  => __( 'Overlay on card (pill button)', 'hyperkit' ),
				'arrow-on-card' => __( 'Arrow on card (small icon)', 'hyperkit' ),
			),
			'description' => __( 'Where the CTA renders on the active card. Inactive cards never show the CTA.', 'hyperkit' ),
		) );

		$this->add_control( 'cta_overlay_corner', array(
			'label'   => __( 'Overlay/arrow corner', 'hyperkit' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'br',
			'options' => array(
				'tl' => __( 'Top left', 'hyperkit' ),
				'tr' => __( 'Top right', 'hyperkit' ),
				'bl' => __( 'Bottom left', 'hyperkit' ),
				'br' => __( 'Bottom right', 'hyperkit' ),
			),
			'condition' => array( 'cta_position!' => 'below-desc' ),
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
			'default'      => 'yes',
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
			'default' => 600,
			'min'     => 100,
			'max'     => 2000,
			'step'    => 50,
		) );

		$this->add_control( 'click_to_focus', array(
			'label'        => __( 'Click any card to focus it', 'hyperkit' ),
			'type'         => Controls_Manager::SWITCHER,
			'default'      => 'yes',
			'return_value' => 'yes',
		) );

		$this->add_control( 'keyboard', array(
			'label'        => __( 'Keyboard navigation', 'hyperkit' ),
			'type'         => Controls_Manager::SWITCHER,
			'default'      => 'yes',
			'return_value' => 'yes',
		) );

		$this->end_controls_section();
	}

	/* =====================================================================
	 * CONTENT — Navigation (arrows)
	 * ===================================================================== */
	private function register_content_navigation() {
		$this->start_controls_section( 'section_navigation', array(
			'label' => __( 'Arrows', 'hyperkit' ),
			'tab'   => Controls_Manager::TAB_CONTENT,
		) );

		$this->add_control( 'arrows_when', array(
			'label'   => __( 'Show arrows', 'hyperkit' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'mobile',
			'options' => array(
				'mobile' => __( 'Mobile only', 'hyperkit' ),
				'always' => __( 'Always', 'hyperkit' ),
				'never'  => __( 'Never', 'hyperkit' ),
			),
			'description' => __( 'Drag works on all sizes regardless.', 'hyperkit' ),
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
			'default'   => '#f4f4f4',
			'selectors' => array(
				'{{WRAPPER}} .hk-lc__card' => 'background: {{VALUE}};',
			),
		) );

		$this->end_controls_section();
	}

	/* =====================================================================
	 * STYLE — Tag
	 * ===================================================================== */
	private function register_style_tag() {
		$this->start_controls_section( 'section_style_tag', array(
			'label' => __( 'Tag', 'hyperkit' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		) );

		$this->add_control( 'tag_color', array(
			'label'     => __( 'Text color', 'hyperkit' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#555',
			'selectors' => array(
				'{{WRAPPER}} .hk-lc__tag' => 'color: {{VALUE}};',
			),
		) );

		$this->add_control( 'tag_bg', array(
			'label'     => __( 'Background (on-card positions)', 'hyperkit' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => 'rgba(255,255,255,0.92)',
			'selectors' => array(
				'{{WRAPPER}} .hk-lc__tag--on-card' => 'background: {{VALUE}};',
			),
		) );

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'tag_typography',
				'selector' => '{{WRAPPER}} .hk-lc__tag',
			)
		);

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

		$this->add_control( 'text_align', array(
			'label'   => __( 'Alignment', 'hyperkit' ),
			'type'    => Controls_Manager::CHOOSE,
			'options' => array(
				'left'   => array( 'title' => __( 'Left', 'hyperkit' ),   'icon' => 'eicon-text-align-left' ),
				'center' => array( 'title' => __( 'Center', 'hyperkit' ), 'icon' => 'eicon-text-align-center' ),
				'right'  => array( 'title' => __( 'Right', 'hyperkit' ),  'icon' => 'eicon-text-align-right' ),
			),
			'default' => 'center',
			// align-items uses flex keywords via the dictionary;
			// text-align is applied via a root class set in render()
			// using the raw value.
			'selectors_dictionary' => array(
				'left'   => 'flex-start',
				'center' => 'center',
				'right'  => 'flex-end',
			),
			'selectors' => array(
				'{{WRAPPER}} .hk-lc__details' => 'align-items: {{VALUE}};',
			),
		) );

		$this->add_control( 'title_heading', array(
			'type'  => Controls_Manager::HEADING,
			'label' => __( 'Title', 'hyperkit' ),
		) );

		$this->add_control( 'title_color', array(
			'label'     => __( 'Color', 'hyperkit' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#111',
			'selectors' => array(
				'{{WRAPPER}} .hk-lc__title' => 'color: {{VALUE}};',
			),
		) );

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'title_typography',
				'selector' => '{{WRAPPER}} .hk-lc__title',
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
				'{{WRAPPER}} .hk-lc__desc' => 'color: {{VALUE}};',
			),
		) );

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'desc_typography',
				'selector' => '{{WRAPPER}} .hk-lc__desc',
			)
		);

		$this->end_controls_section();
	}

	/* =====================================================================
	 * STYLE — CTA
	 * ===================================================================== */
	private function register_style_cta() {
		$this->start_controls_section( 'section_style_cta', array(
			'label' => __( 'CTA button', 'hyperkit' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		) );

		$this->add_control( 'cta_color', array(
			'label'     => __( 'Text color', 'hyperkit' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#fff',
			'selectors' => array(
				'{{WRAPPER}} .hk-lc__cta' => 'color: {{VALUE}};',
			),
		) );

		$this->add_control( 'cta_bg', array(
			'label'     => __( 'Background', 'hyperkit' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#111',
			'selectors' => array(
				'{{WRAPPER}} .hk-lc__cta' => 'background: {{VALUE}};',
			),
		) );

		$this->add_responsive_control( 'cta_padding', array(
			'label'      => __( 'Padding', 'hyperkit' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => array( 'px' ),
			'default'    => array( 'top' => 12, 'right' => 22, 'bottom' => 12, 'left' => 22, 'unit' => 'px', 'isLinked' => false ),
			'selectors'  => array(
				'{{WRAPPER}} .hk-lc__cta' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		) );

		$this->add_control( 'cta_radius', array(
			'label'      => __( 'Corner radius', 'hyperkit' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => array( 'px' ),
			'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
			'default'    => array( 'unit' => 'px', 'size' => 999 ),
			'selectors'  => array(
				'{{WRAPPER}} .hk-lc__cta' => 'border-radius: {{SIZE}}{{UNIT}};',
			),
		) );

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'cta_typography',
				'selector' => '{{WRAPPER}} .hk-lc__cta',
			)
		);

		$this->end_controls_section();
	}

	/* =====================================================================
	 * STYLE — Arrows
	 * ===================================================================== */
	private function register_style_arrows() {
		$this->start_controls_section( 'section_style_arrows', array(
			'label' => __( 'Arrows', 'hyperkit' ),
			'tab'   => Controls_Manager::TAB_STYLE,
			'condition' => array( 'arrows_when!' => 'never' ),
		) );

		$this->add_control( 'arrow_color', array(
			'label'     => __( 'Icon color', 'hyperkit' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#111',
			'selectors' => array(
				'{{WRAPPER}} .hk-lc__arrow' => '--hk-lc-arrow-fg: {{VALUE}};',
			),
		) );

		$this->add_control( 'arrow_bg', array(
			'label'     => __( 'Background', 'hyperkit' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#fff',
			'selectors' => array(
				'{{WRAPPER}} .hk-lc__arrow' => '--hk-lc-arrow-bg: {{VALUE}};',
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
			return ! empty( $sl['image']['url'] ) || ! empty( $sl['title'] );
		} ) );

		if ( empty( $slides ) ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<div class="hk-lc hk-lc--empty" style="padding:24px;border:1px dashed #ccc;border-radius:12px;color:#666;text-align:center;">';
				esc_html_e( 'Add at least one slide to see the carousel.', 'hyperkit' );
				echo '</div>';
			}
			return;
		}

		$tag_position  = $s['tag_position']  ?? 'above-title';
		$cta_position  = $s['cta_position']  ?? 'below-desc';
		$cta_corner    = $s['cta_overlay_corner'] ?? 'br';
		$arrows_when   = $s['arrows_when']   ?? 'mobile';
		$click_focus   = ( $s['click_to_focus'] ?? '' ) === 'yes';

		$config = array(
			'speed'         => max( 100, min( 2000, (int) ( $s['speed'] ?? 600 ) ) ),
			'loop'          => ( $s['loop']           ?? '' ) === 'yes',
			'autoplay'      => ( $s['autoplay']       ?? '' ) === 'yes',
			'autoplayDelay' => max( 500, min( 20000, (int) ( $s['autoplay_delay'] ?? 4000 ) ) ),
			'pauseOnHover'  => ( $s['pause_on_hover'] ?? '' ) === 'yes',
			'keyboard'      => ( $s['keyboard']       ?? '' ) === 'yes',
			'clickToFocus'  => $click_focus,
			// Gap from per-breakpoint responsive control.
			'gap' => array(
				'desktop' => (int) ( $s['gap']['size']        ?? 24 ),
				'tablet'  => (int) ( $s['gap_tablet']['size'] ?? 18 ),
				'mobile'  => (int) ( $s['gap_mobile']['size'] ?? 14 ),
			),
		);
		$config_json = wp_json_encode( $config );

		$root_classes = array( 'hk-lc' );
		$root_classes[] = 'hk-lc--tag-' . $tag_position;
		$root_classes[] = 'hk-lc--cta-' . $cta_position;
		$root_classes[] = 'hk-lc--arrows-' . $arrows_when;
		$align = in_array( $s['text_align'] ?? 'center', array( 'left', 'center', 'right' ), true ) ? $s['text_align'] : 'center';
		$root_classes[] = 'hk-lc--align-' . $align;

		echo '<div class="' . esc_attr( implode( ' ', $root_classes ) ) . '" data-hk-lc="' . esc_attr( $config_json ) . '">';

		echo '<div class="hk-lc__viewport swiper">';
		echo '<div class="swiper-wrapper">';
		foreach ( $slides as $idx => $sl ) {
			$this->render_slide( $sl, $idx, $tag_position, $cta_position, $cta_corner );
		}
		echo '</div>';
		echo '</div>';

		// Arrows — emitted regardless of arrows_when, CSS hides them
		// in modes where they shouldn't appear.
		if ( $arrows_when !== 'never' ) {
			echo '<button type="button" class="hk-lc__arrow hk-lc__arrow--prev" data-hk-lc-prev aria-label="' . esc_attr__( 'Previous', 'hyperkit' ) . '">';
			echo '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 6l-6 6 6 6"/></svg>';
			echo '</button>';
			echo '<button type="button" class="hk-lc__arrow hk-lc__arrow--next" data-hk-lc-next aria-label="' . esc_attr__( 'Next', 'hyperkit' ) . '">';
			echo '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>';
			echo '</button>';
		}

		echo '</div>';
	}

	private function render_slide( $sl, $idx, $tag_position, $cta_position, $cta_corner ) {
		$img_url = $sl['image']['url'] ?? '';
		$img_id  = ! empty( $sl['image']['id'] ) ? (int) $sl['image']['id'] : 0;
		$img_alt = $img_id ? trim( (string) get_post_meta( $img_id, '_wp_attachment_image_alt', true ) ) : '';

		$tag   = trim( (string) ( $sl['tag']        ?? '' ) );
		$title = trim( (string) ( $sl['title']      ?? '' ) );
		$desc  = trim( (string) ( $sl['description'] ?? '' ) );
		$cta_t = trim( (string) ( $sl['cta_text']   ?? '' ) );
		$cta_u = $sl['cta_link']['url'] ?? '';
		$cta_e = ! empty( $sl['cta_link']['is_external'] );
		$cta_n = ! empty( $sl['cta_link']['nofollow'] );

		$cta_corner  = in_array( $cta_corner, array( 'tl', 'tr', 'bl', 'br' ), true ) ? $cta_corner : 'br';
		$cta_on_card = ( $cta_position === 'overlay-card' || $cta_position === 'arrow-on-card' );
		$has_cta     = ( $cta_t !== '' && $cta_u !== '' );

		// rel attribute builder (shared between in-card and below-desc CTAs).
		$rel = array();
		if ( $cta_e ) $rel[] = 'noopener';
		if ( $cta_n ) $rel[] = 'nofollow';
		$rel_attr    = $rel ? ' rel="' . esc_attr( implode( ' ', $rel ) ) . '"' : '';
		$target_attr = $cta_e ? ' target="_blank"' : '';

		echo '<div class="swiper-slide">';

		// Media wrap — the positioning context for the on-card CTA.
		// It sizes to the card (the CTA sibling can't use the button
		// itself as context because absolute children of a button are
		// fine but we want the CTA OUTSIDE the button to avoid nested
		// interactive elements). The wrap holds both.
		echo '<div class="hk-lc__media-wrap">';

		// Card (image area). The card itself is a button so clicking
		// anywhere on it focuses the slide (Swiper's
		// slideToClickedSlide).
		echo '<button type="button" class="hk-lc__card" data-hk-lc-card="' . esc_attr( $idx ) . '" aria-label="' . esc_attr( $title ?: __( 'Slide', 'hyperkit' ) ) . '">';
		if ( $img_url ) {
			printf(
				'<img class="hk-lc__img" src="%1$s" alt="%2$s" loading="lazy" decoding="async" draggable="false" />',
				esc_url( $img_url ),
				esc_attr( $img_alt )
			);
		}
		// On-card tag overlay (only when tag_position is on-card-*).
		if ( $tag !== '' && strpos( $tag_position, 'on-card-' ) === 0 ) {
			$pos = substr( $tag_position, strlen( 'on-card-' ) ); // tl / tr / bl / br
			echo '<span class="hk-lc__tag hk-lc__tag--on-card hk-lc__tag--' . esc_attr( $pos ) . '">' . esc_html( $tag ) . '</span>';
		}
		echo '</button>';

		// On-card CTA — sibling of the card button (inside the wrap)
		// so we don't nest <a> inside <button>. Positioned absolute
		// against the wrap, visible only on the active slide.
		if ( $cta_on_card && $has_cta ) {
			if ( $cta_position === 'arrow-on-card' ) {
				printf(
					'<a class="hk-lc__cta-card hk-lc__cta-card--arrow hk-lc__cta-card--%1$s" href="%2$s"%3$s%4$s aria-label="%5$s">'
						. '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17L17 7M9 7h8v8"/></svg>'
						. '</a>',
					esc_attr( $cta_corner ),
					esc_url( $cta_u ),
					$target_attr,
					$rel_attr,
					esc_attr( $cta_t )
				);
			} else { // overlay-card
				printf(
					'<a class="hk-lc__cta-card hk-lc__cta-card--pill hk-lc__cta-card--%1$s" href="%2$s"%3$s%4$s>%5$s</a>',
					esc_attr( $cta_corner ),
					esc_url( $cta_u ),
					$target_attr,
					$rel_attr,
					esc_html( $cta_t )
				);
			}
		}

		echo '</div>'; // .hk-lc__media-wrap

		// Details (revealed only on active slide).
		echo '<div class="hk-lc__details" aria-hidden="true">';
		if ( $tag !== '' && $tag_position === 'above-title' ) {
			echo '<span class="hk-lc__tag hk-lc__tag--above">' . esc_html( $tag ) . '</span>';
		}
		if ( $title !== '' ) {
			echo '<h3 class="hk-lc__title">' . esc_html( $title ) . '</h3>';
		}
		if ( $desc !== '' ) {
			echo '<p class="hk-lc__desc">' . esc_html( $desc ) . '</p>';
		}
		// Below-description CTA — only in this mode.
		if ( $has_cta && $cta_position === 'below-desc' ) {
			printf(
				'<a class="hk-lc__cta" href="%1$s"%2$s%3$s>%4$s</a>',
				esc_url( $cta_u ),
				$target_attr,
				$rel_attr,
				esc_html( $cta_t )
			);
		}
		echo '</div>';

		echo '</div>';
	}
}
