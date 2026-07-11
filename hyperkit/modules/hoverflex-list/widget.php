<?php
/**
 * HyperKit HoverFlex List widget.
 *
 * A numbered list inspired by Lapieto Supply's HoverFlex FAQ Framer
 * component. Each item collapses to a single line by default; on hover
 * the row expands, switches to an accent color, reveals a description,
 * swaps the arrow icon for an outward "go" arrow, and pops a
 * contextual image card out to the right that overlaps neighboring
 * rows.
 *
 * @package HyperKit\Modules\HoverFlexList
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Repeater;
use Elementor\Utils;

class HK_HoverFlex_List_Widget extends HK_Widget_Base {

	public function get_name() {
		return 'hk_hoverflex_list';
	}

	public function get_title() {
		return __( 'HoverFlex List', 'hyperkit' );
	}

	public function get_icon() {
		return 'hk-widget-icon hk-widget-icon--list-numbers';
	}

	public function get_keywords() {
		return array( 'list', 'faq', 'hover', 'reveal', 'features', 'numbered', 'menu', 'hyperkit' );
	}

	public function get_style_depends() {
		return array( HK_Module_HoverFlexList::HANDLE_CSS );
	}

	public function get_script_depends() {
		return array( HK_Module_HoverFlexList::HANDLE_JS );
	}

	protected function register_controls() {
		$this->register_content_items();
		$this->register_content_general();

		$this->register_style_layout();
		$this->register_style_colors();
		$this->register_style_number();
		$this->register_style_title();
		$this->register_style_desc();
		$this->register_style_arrow();
		$this->register_style_image();
		$this->register_style_dividers();
		$this->register_style_mobile();
	}

	/* =====================================================================
	 * CONTENT — Items repeater
	 * ===================================================================== */
	private function register_content_items() {
		$this->start_controls_section( 'section_items', array(
			'label' => __( 'Items', 'hyperkit' ),
			'tab'   => Controls_Manager::TAB_CONTENT,
		) );

		$repeater = new Repeater();

		$repeater->add_control( 'item_title', array(
			'label'       => __( 'Title', 'hyperkit' ),
			'type'        => Controls_Manager::TEXT,
			'default'     => __( 'New item', 'hyperkit' ),
			'label_block' => true,
		) );

		$repeater->add_control( 'item_desc', array(
			'label'       => __( 'Description', 'hyperkit' ),
			'type'        => Controls_Manager::TEXTAREA,
			'rows'        => 3,
			'default'     => '',
			'description' => __( 'Shown when this row is hovered.', 'hyperkit' ),
		) );

		$repeater->add_control( 'item_image', array(
			'label'       => __( 'Image', 'hyperkit' ),
			'type'        => Controls_Manager::MEDIA,
			'default'     => array( 'url' => Utils::get_placeholder_image_src() ),
			'description' => __( 'Pops out to the right when this row is hovered.', 'hyperkit' ),
		) );

		$repeater->add_control( 'item_number', array(
			'label'       => __( 'Number override', 'hyperkit' ),
			'type'        => Controls_Manager::TEXT,
			'default'     => '',
			'placeholder' => __( 'Auto', 'hyperkit' ),
			'description' => __( 'Leave blank to auto-number (01, 02, 03…).', 'hyperkit' ),
		) );

		$repeater->add_control( 'item_link', array(
			'label'         => __( 'Link', 'hyperkit' ),
			'type'          => Controls_Manager::URL,
			'placeholder'   => __( 'https://example.com', 'hyperkit' ),
			'default'       => array( 'url' => '', 'is_external' => false, 'nofollow' => false ),
			'show_external' => true,
		) );

		$this->add_control( 'items', array(
			'label'       => __( 'Items', 'hyperkit' ),
			'type'        => Controls_Manager::REPEATER,
			'fields'      => $repeater->get_controls(),
			'title_field' => '{{{ item_title }}}',
			'default'     => array(
				array(
					'item_title' => __( 'Brand Identity', 'hyperkit' ),
					'item_desc'  => __( 'Logos, type systems, and visual languages that make a brand instantly recognizable across every surface it lives on.', 'hyperkit' ),
				),
				array(
					'item_title' => __( 'Web Design & Development', 'hyperkit' ),
					'item_desc'  => __( 'Sites that load fast, look distinct, and convert — from one-pager launches to full marketing platforms with a CMS your team will actually use.', 'hyperkit' ),
				),
				array(
					'item_title' => __( 'Motion & Animation', 'hyperkit' ),
					'item_desc'  => __( 'Brand films, product loops, and micro-interactions that bring static work to life and give every scroll a reason to keep going.', 'hyperkit' ),
				),
				array(
					'item_title' => __( 'Strategy & Research', 'hyperkit' ),
					'item_desc'  => __( 'Before the visuals: positioning, audience work, and competitive teardowns so the design has something real to stand on.', 'hyperkit' ),
				),
				array(
					'item_title' => __( 'Creative Direction', 'hyperkit' ),
					'item_desc'  => __( 'Ongoing partnership on campaigns, launches, and editorial work — one voice steering art, copy, and production toward the same target.', 'hyperkit' ),
				),
			),
		) );

		$this->end_controls_section();
	}

	/* =====================================================================
	 * CONTENT — General options
	 * ===================================================================== */
	private function register_content_general() {
		$this->start_controls_section( 'section_general', array(
			'label' => __( 'General', 'hyperkit' ),
			'tab'   => Controls_Manager::TAB_CONTENT,
		) );

		$this->add_control( 'show_number', array(
			'label'        => __( 'Show numbers', 'hyperkit' ),
			'type'         => Controls_Manager::SWITCHER,
			'default'      => 'yes',
			'label_on'     => __( 'Yes', 'hyperkit' ),
			'label_off'    => __( 'No', 'hyperkit' ),
			'return_value' => 'yes',
		) );

		$this->add_control( 'number_format', array(
			'label'       => __( 'Auto-number format', 'hyperkit' ),
			'type'        => Controls_Manager::SELECT,
			'default'     => 'zero',
			'options'     => array(
				'zero'  => __( '01, 02, 03…', 'hyperkit' ),
				'plain' => __( '1, 2, 3…', 'hyperkit' ),
			),
			'condition'   => array( 'show_number' => 'yes' ),
			'description' => __( 'Used when an item has no manual number override.', 'hyperkit' ),
		) );

		$this->add_control( 'show_image', array(
			'label'        => __( 'Show hover image', 'hyperkit' ),
			'type'         => Controls_Manager::SWITCHER,
			'default'      => 'yes',
			'return_value' => 'yes',
		) );

		$this->add_control( 'show_arrow', array(
			'label'        => __( 'Show arrow', 'hyperkit' ),
			'type'         => Controls_Manager::SWITCHER,
			'default'      => 'yes',
			'return_value' => 'yes',
			'description'  => __( 'Arrow only renders for items that have a link. When off, the arrow column is hidden entirely.', 'hyperkit' ),
		) );

		$this->add_control( 'show_dividers', array(
			'label'        => __( 'Show dividers between items', 'hyperkit' ),
			'type'         => Controls_Manager::SWITCHER,
			'default'      => 'yes',
			'return_value' => 'yes',
		) );

		$this->add_control( 'title_tag', array(
			'label'   => __( 'Title HTML tag', 'hyperkit' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'h3',
			'options' => array(
				'h2'   => 'H2',
				'h3'   => 'H3',
				'h4'   => 'H4',
				'h5'   => 'H5',
				'h6'   => 'H6',
				'div'  => 'div',
				'span' => 'span',
			),
		) );

		$this->end_controls_section();
	}

	/* =====================================================================
	 * STYLE — Layout
	 * ===================================================================== */
	private function register_style_layout() {
		$this->start_controls_section( 'section_style_layout', array(
			'label' => __( 'Layout', 'hyperkit' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		) );

		$this->add_responsive_control( 'item_min_height', array(
			'label'      => __( 'Collapsed row height', 'hyperkit' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => array( 'px' ),
			'range'      => array( 'px' => array( 'min' => 48, 'max' => 200 ) ),
			'default'    => array( 'unit' => 'px', 'size' => 96 ),
			'selectors'  => array(
				'{{WRAPPER}} .hk-hfl' => '--hk-hfl-min-height: {{SIZE}}{{UNIT}};',
			),
		) );

		$this->add_responsive_control( 'item_padding_x', array(
			'label'      => __( 'Horizontal padding', 'hyperkit' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => array( 'px' ),
			'range'      => array( 'px' => array( 'min' => 0, 'max' => 80 ) ),
			'default'    => array( 'unit' => 'px', 'size' => 32 ),
			'selectors'  => array(
				'{{WRAPPER}} .hk-hfl' => '--hk-hfl-pad-x: {{SIZE}}{{UNIT}};',
			),
		) );

		$this->add_responsive_control( 'item_padding_y', array(
			'label'      => __( 'Vertical padding', 'hyperkit' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => array( 'px' ),
			'range'      => array( 'px' => array( 'min' => 0, 'max' => 80 ) ),
			'default'    => array( 'unit' => 'px', 'size' => 24 ),
			'selectors'  => array(
				'{{WRAPPER}} .hk-hfl' => '--hk-hfl-pad-y: {{SIZE}}{{UNIT}};',
			),
		) );

		$this->add_responsive_control( 'item_gap', array(
			'label'       => __( 'Column gap', 'hyperkit' ),
			'type'        => Controls_Manager::SLIDER,
			'size_units'  => array( 'px' ),
			'range'       => array( 'px' => array( 'min' => 0, 'max' => 80 ) ),
			'default'     => array( 'unit' => 'px', 'size' => 28 ),
			'description' => __( 'Space between number, title, and arrow.', 'hyperkit' ),
			'selectors'   => array(
				'{{WRAPPER}} .hk-hfl' => '--hk-hfl-gap: {{SIZE}}{{UNIT}};',
			),
		) );

		$this->add_responsive_control( 'item_radius', array(
			'label'       => __( 'Active row border radius', 'hyperkit' ),
			'type'        => Controls_Manager::SLIDER,
			'size_units'  => array( 'px' ),
			'range'       => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
			'default'     => array( 'unit' => 'px', 'size' => 12 ),
			'description' => __( 'Rounded corners on the accent panel when a row is active.', 'hyperkit' ),
			'selectors'   => array(
				'{{WRAPPER}} .hk-hfl' => '--hk-hfl-radius: {{SIZE}}{{UNIT}};',
			),
		) );

		$this->end_controls_section();
	}

	/* =====================================================================
	 * STYLE — Colors (idle + accent)
	 * ===================================================================== */
	private function register_style_colors() {
		$this->start_controls_section( 'section_style_colors', array(
			'label' => __( 'Colors', 'hyperkit' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		) );

		$this->add_control( 'idle_bg', array(
			'label'     => __( 'Row background (idle)', 'hyperkit' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '',
			'selectors' => array(
				'{{WRAPPER}} .hk-hfl' => '--hk-hfl-bg: {{VALUE}};',
			),
		) );

		$this->add_control( 'accent_bg', array(
			'label'     => __( 'Row background (active)', 'hyperkit' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#d8ff00',
			'selectors' => array(
				'{{WRAPPER}} .hk-hfl' => '--hk-hfl-accent-bg: {{VALUE}};',
			),
		) );

		$this->add_control( 'colors_note', array(
			'type' => Controls_Manager::RAW_HTML,
			'raw'  => __( 'Per-element colors (number, title, description, arrow) live in their own sections below.', 'hyperkit' ),
			'content_classes' => 'elementor-descriptor',
		) );

		$this->end_controls_section();
	}

	/* =====================================================================
	 * STYLE — Number
	 * ===================================================================== */
	private function register_style_number() {
		$this->start_controls_section( 'section_style_number', array(
			'label'     => __( 'Number', 'hyperkit' ),
			'tab'       => Controls_Manager::TAB_STYLE,
			'condition' => array( 'show_number' => 'yes' ),
		) );

		$this->add_responsive_control( 'number_width', array(
			'label'      => __( 'Column width', 'hyperkit' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => array( 'px' ),
			'range'      => array( 'px' => array( 'min' => 24, 'max' => 120 ) ),
			'default'    => array( 'unit' => 'px', 'size' => 56 ),
			'selectors'  => array(
				'{{WRAPPER}} .hk-hfl' => '--hk-hfl-number-width: {{SIZE}}{{UNIT}};',
			),
		) );

		$this->add_group_control( Group_Control_Typography::get_type(), array(
			'name'     => 'number_typography',
			'selector' => '{{WRAPPER}} .hk-hfl-num',
		) );

		$this->start_controls_tabs( 'tabs_number_colors' );

		$this->start_controls_tab( 'tab_number_idle', array( 'label' => __( 'Idle', 'hyperkit' ) ) );
		$this->add_control( 'number_color_idle', array(
			'label'     => __( 'Color', 'hyperkit' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#ffffff',
			'selectors' => array(
				'{{WRAPPER}} .hk-hfl' => '--hk-hfl-num-color: {{VALUE}};',
			),
		) );
		$this->end_controls_tab();

		$this->start_controls_tab( 'tab_number_active', array( 'label' => __( 'Active', 'hyperkit' ) ) );
		$this->add_control( 'number_color_active', array(
			'label'     => __( 'Color', 'hyperkit' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#0a0a0a',
			'selectors' => array(
				'{{WRAPPER}} .hk-hfl' => '--hk-hfl-num-color-active: {{VALUE}};',
			),
		) );
		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->end_controls_section();
	}

	/* =====================================================================
	 * STYLE — Title
	 * ===================================================================== */
	private function register_style_title() {
		$this->start_controls_section( 'section_style_title', array(
			'label' => __( 'Title', 'hyperkit' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		) );

		$this->add_group_control( Group_Control_Typography::get_type(), array(
			'name'     => 'title_typography',
			'selector' => '{{WRAPPER}} .hk-hfl-title',
		) );

		$this->start_controls_tabs( 'tabs_title_colors' );

		$this->start_controls_tab( 'tab_title_idle', array( 'label' => __( 'Idle', 'hyperkit' ) ) );
		$this->add_control( 'title_color_idle', array(
			'label'     => __( 'Color', 'hyperkit' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#ffffff',
			'selectors' => array(
				'{{WRAPPER}} .hk-hfl' => '--hk-hfl-title-color: {{VALUE}};',
			),
		) );
		$this->end_controls_tab();

		$this->start_controls_tab( 'tab_title_active', array( 'label' => __( 'Active', 'hyperkit' ) ) );
		$this->add_control( 'title_color_active', array(
			'label'     => __( 'Color', 'hyperkit' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#0a0a0a',
			'selectors' => array(
				'{{WRAPPER}} .hk-hfl' => '--hk-hfl-title-color-active: {{VALUE}};',
			),
		) );
		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->end_controls_section();
	}

	/* =====================================================================
	 * STYLE — Description
	 * ===================================================================== */
	private function register_style_desc() {
		$this->start_controls_section( 'section_style_desc', array(
			'label' => __( 'Description', 'hyperkit' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		) );

		$this->add_group_control( Group_Control_Typography::get_type(), array(
			'name'     => 'desc_typography',
			'selector' => '{{WRAPPER}} .hk-hfl-desc',
		) );

		$this->start_controls_tabs( 'tabs_desc_colors' );

		$this->start_controls_tab( 'tab_desc_idle', array( 'label' => __( 'Idle', 'hyperkit' ) ) );
		$this->add_control( 'desc_color_idle', array(
			'label'     => __( 'Color', 'hyperkit' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#ffffff',
			'selectors' => array(
				'{{WRAPPER}} .hk-hfl' => '--hk-hfl-desc-color: {{VALUE}};',
			),
		) );
		$this->end_controls_tab();

		$this->start_controls_tab( 'tab_desc_active', array( 'label' => __( 'Active', 'hyperkit' ) ) );
		$this->add_control( 'desc_color_active', array(
			'label'     => __( 'Color', 'hyperkit' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#0a0a0a',
			'selectors' => array(
				'{{WRAPPER}} .hk-hfl' => '--hk-hfl-desc-color-active: {{VALUE}};',
			),
		) );
		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->end_controls_section();
	}

	/* =====================================================================
	 * STYLE — Arrow
	 * ===================================================================== */
	private function register_style_arrow() {
		$this->start_controls_section( 'section_style_arrow', array(
			'label'     => __( 'Arrow', 'hyperkit' ),
			'tab'       => Controls_Manager::TAB_STYLE,
			'condition' => array( 'show_arrow' => 'yes' ),
		) );

		$this->add_responsive_control( 'arrow_size', array(
			'label'       => __( 'Circle size', 'hyperkit' ),
			'type'        => Controls_Manager::SLIDER,
			'size_units'  => array( 'px' ),
			'range'       => array( 'px' => array( 'min' => 28, 'max' => 96 ) ),
			'default'     => array( 'unit' => 'px', 'size' => 56 ),
			'selectors'   => array(
				'{{WRAPPER}} .hk-hfl' => '--hk-hfl-arrow-size: {{SIZE}}{{UNIT}};',
			),
		) );

		$this->start_controls_tabs( 'tabs_arrow_colors' );

		$this->start_controls_tab( 'tab_arrow_idle', array( 'label' => __( 'Idle', 'hyperkit' ) ) );
		$this->add_control( 'arrow_color_idle', array(
			'label'     => __( 'Color', 'hyperkit' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#ffffff',
			'selectors' => array(
				'{{WRAPPER}} .hk-hfl' => '--hk-hfl-arrow-color: {{VALUE}};',
			),
		) );
		$this->end_controls_tab();

		$this->start_controls_tab( 'tab_arrow_active', array( 'label' => __( 'Active', 'hyperkit' ) ) );
		$this->add_control( 'arrow_color_active', array(
			'label'     => __( 'Color', 'hyperkit' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#0a0a0a',
			'selectors' => array(
				'{{WRAPPER}} .hk-hfl' => '--hk-hfl-arrow-color-active: {{VALUE}};',
			),
		) );
		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->end_controls_section();
	}

	/* =====================================================================
	 * STYLE — Image card
	 * ===================================================================== */
	private function register_style_image() {
		$this->start_controls_section( 'section_style_image', array(
			'label'     => __( 'Hover image', 'hyperkit' ),
			'tab'       => Controls_Manager::TAB_STYLE,
			'condition' => array( 'show_image' => 'yes' ),
		) );

		$this->add_responsive_control( 'image_size', array(
			'label'      => __( 'Size', 'hyperkit' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => array( 'px' ),
			'range'      => array( 'px' => array( 'min' => 80, 'max' => 360 ) ),
			'default'    => array( 'unit' => 'px', 'size' => 200 ),
			'selectors'  => array(
				'{{WRAPPER}} .hk-hfl' => '--hk-hfl-image-size: {{SIZE}}{{UNIT}};',
			),
		) );

		$this->add_responsive_control( 'image_radius', array(
			'label'      => __( 'Border radius', 'hyperkit' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => array( 'px' ),
			'range'      => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
			'default'    => array( 'unit' => 'px', 'size' => 14 ),
			'selectors'  => array(
				'{{WRAPPER}} .hk-hfl' => '--hk-hfl-image-radius: {{SIZE}}{{UNIT}};',
			),
		) );

		$this->add_responsive_control( 'image_offset_x', array(
			'label'       => __( 'Horizontal offset', 'hyperkit' ),
			'type'        => Controls_Manager::SLIDER,
			'size_units'  => array( 'px' ),
			'range'       => array( 'px' => array( 'min' => 0, 'max' => 320 ) ),
			'default'     => array( 'unit' => 'px', 'size' => 96 ),
			'description' => __( 'Distance from the right edge of the list.', 'hyperkit' ),
			'selectors'   => array(
				'{{WRAPPER}} .hk-hfl' => '--hk-hfl-image-offset-x: {{SIZE}}{{UNIT}};',
			),
		) );

		$this->end_controls_section();
	}

	/* =====================================================================
	 * STYLE — Dividers
	 * ===================================================================== */
	private function register_style_dividers() {
		$this->start_controls_section( 'section_style_dividers', array(
			'label'     => __( 'Dividers', 'hyperkit' ),
			'tab'       => Controls_Manager::TAB_STYLE,
			'condition' => array( 'show_dividers' => 'yes' ),
		) );

		$this->add_control( 'divider_color', array(
			'label'     => __( 'Divider color', 'hyperkit' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => 'rgba(255,255,255,0.12)',
			'selectors' => array(
				'{{WRAPPER}} .hk-hfl' => '--hk-hfl-divider: {{VALUE}};',
			),
		) );

		$this->end_controls_section();
	}

	/* =====================================================================
	 * STYLE — Mobile
	 *
	 * Per-element toggles for the touch-only layout. By default the
	 * mobile path keeps the number, drops the floating image (it lives
	 * inside the row instead), and keeps the arrow. Each is overridable.
	 * ===================================================================== */
	private function register_style_mobile() {
		$this->start_controls_section( 'section_style_mobile', array(
			'label' => __( 'Mobile', 'hyperkit' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		) );

		$this->add_control( 'mobile_intro', array(
			'type' => Controls_Manager::RAW_HTML,
			'raw'  => __( 'These apply on touch-only devices (phones, tablets). Desktop hover behavior is unaffected.', 'hyperkit' ),
			'content_classes' => 'elementor-descriptor',
		) );

		$this->add_control( 'mobile_show_number', array(
			'label'        => __( 'Show numbers on mobile', 'hyperkit' ),
			'type'         => Controls_Manager::SWITCHER,
			'default'      => 'yes',
			'return_value' => 'yes',
		) );

		$this->add_control( 'mobile_show_arrow', array(
			'label'        => __( 'Show arrow on mobile', 'hyperkit' ),
			'type'         => Controls_Manager::SWITCHER,
			'default'      => 'yes',
			'return_value' => 'yes',
		) );

		$this->add_control( 'mobile_show_image', array(
			'label'        => __( 'Show image on mobile', 'hyperkit' ),
			'type'         => Controls_Manager::SWITCHER,
			'default'      => 'yes',
			'return_value' => 'yes',
			'description'  => __( 'On mobile the image lives inside the open row instead of floating outside.', 'hyperkit' ),
		) );

		$this->add_responsive_control( 'mobile_image_height', array(
			'label'      => __( 'Mobile image height', 'hyperkit' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => array( 'px' ),
			'range'      => array( 'px' => array( 'min' => 80, 'max' => 320 ) ),
			'default'    => array( 'unit' => 'px', 'size' => 180 ),
			'condition'  => array( 'mobile_show_image' => 'yes' ),
			'selectors'  => array(
				'{{WRAPPER}} .hk-hfl' => '--hk-hfl-mobile-image-h: {{SIZE}}{{UNIT}};',
			),
		) );

		$this->end_controls_section();
	}

	/* =====================================================================
	 * RENDER
	 * ===================================================================== */
	protected function render() {
		$settings = $this->get_settings_for_display();
		$items    = isset( $settings['items'] ) && is_array( $settings['items'] ) ? $settings['items'] : array();

		if ( empty( $items ) ) {
			return;
		}

		$show_number   = 'yes' === ( $settings['show_number']   ?? 'yes' );
		$show_image    = 'yes' === ( $settings['show_image']    ?? 'yes' );
		$show_arrow    = 'yes' === ( $settings['show_arrow']    ?? 'yes' );
		$show_divider  = 'yes' === ( $settings['show_dividers'] ?? 'yes' );
		$m_show_number = 'yes' === ( $settings['mobile_show_number'] ?? 'yes' );
		$m_show_image  = 'yes' === ( $settings['mobile_show_image']  ?? 'yes' );
		$m_show_arrow  = 'yes' === ( $settings['mobile_show_arrow']  ?? 'yes' );
		$number_format = $settings['number_format'] ?? 'zero';
		$title_tag     = $this->allowed_tag( $settings['title_tag'] ?? 'h3' );

		$wrapper_classes = array( 'hk-hfl' );
		if ( ! $show_number )   { $wrapper_classes[] = 'hk-hfl--no-number'; }
		if ( ! $show_arrow )    { $wrapper_classes[] = 'hk-hfl--no-arrow'; }
		if ( ! $show_divider )  { $wrapper_classes[] = 'hk-hfl--no-dividers'; }
		if ( ! $m_show_number ) { $wrapper_classes[] = 'hk-hfl--m-no-number'; }
		if ( ! $m_show_arrow )  { $wrapper_classes[] = 'hk-hfl--m-no-arrow'; }
		if ( ! $m_show_image )  { $wrapper_classes[] = 'hk-hfl--m-no-image'; }

		echo '<ul class="' . esc_attr( implode( ' ', $wrapper_classes ) ) . '">';

		$index = 0;
		foreach ( $items as $item ) {
			$index++;

			$title  = isset( $item['item_title'] ) ? $item['item_title'] : '';
			$desc   = isset( $item['item_desc'] )  ? $item['item_desc']  : '';
			$image  = isset( $item['item_image'] ) ? $item['item_image'] : array();
			$link   = isset( $item['item_link'] )  ? $item['item_link']  : array();
			$manual = isset( $item['item_number'] ) ? trim( (string) $item['item_number'] ) : '';

			$number = '';
			if ( $show_number || $m_show_number ) {
				if ( '' !== $manual ) {
					$number = $manual;
				} elseif ( 'zero' === $number_format ) {
					$number = str_pad( (string) $index, 2, '0', STR_PAD_LEFT );
				} else {
					$number = (string) $index;
				}
			}

			// Build the link/wrapper.
			$url     = isset( $link['url'] ) ? $link['url'] : '';
			$is_link = ! empty( $url );
			$tag     = $is_link ? 'a' : 'div';

			// Per-row class so CSS can hide the arrow cell when this specific
			// item has no link, independent of the global toggle.
			$row_classes = array( 'hk-hfl-link' );
			if ( ! $is_link ) {
				$row_classes[] = 'hk-hfl-link--no-link';
			}

			$attrs = array( 'class="' . esc_attr( implode( ' ', $row_classes ) ) . '"' );
			if ( $is_link ) {
				$attrs[] = 'href="' . esc_url( $url ) . '"';
				if ( ! empty( $link['is_external'] ) ) {
					$attrs[] = 'target="_blank"';
				}
				$rel = array();
				if ( ! empty( $link['is_external'] ) ) {
					$rel[] = 'noopener';
					$rel[] = 'noreferrer';
				}
				if ( ! empty( $link['nofollow'] ) ) {
					$rel[] = 'nofollow';
				}
				if ( $rel ) {
					$attrs[] = 'rel="' . esc_attr( implode( ' ', $rel ) ) . '"';
				}
			}

			echo '<li class="hk-hfl-item">';
			echo '<' . $tag . ' ' . implode( ' ', $attrs ) . '>';

			// Number — CSS hides it on the platforms where the relevant
			// toggle is off (.hk-hfl--no-number for desktop,
			// .hk-hfl--m-no-number for touch).
			if ( '' !== $number ) {
				echo '<span class="hk-hfl-num">' . esc_html( $number ) . '</span>';
			}

			echo '<span class="hk-hfl-body">';
			printf(
				'<%1$s class="hk-hfl-title">%2$s</%1$s>',
				$title_tag,
				esc_html( $title )
			);
			if ( '' !== trim( $desc ) ) {
				echo '<span class="hk-hfl-desc-wrap"><span class="hk-hfl-desc">' . wp_kses_post( $desc ) . '</span></span>';
			}

			// Inline image — only used on the mobile path. CSS shows it
			// only inside .is-open rows on touch viewports, and hides
			// the floating image card there. On desktop, the inverse.
			if ( $m_show_image && ! empty( $image['url'] ) ) {
				echo '<span class="hk-hfl-image-inline" aria-hidden="true">';
				printf( '<img src="%s" alt="" loading="lazy">', esc_url( $image['url'] ) );
				echo '</span>';
			}

			echo '</span>';

			// Arrow renders only when the global toggle is on AND this item
			// has a link — otherwise an arrow would be decoration without a
			// purpose. When global toggle is off, the column is hidden via
			// the .hk-hfl--no-arrow class and the cell is unnecessary.
			if ( $show_arrow && $is_link ) {
				$this->render_arrow_icons();
			} elseif ( $show_arrow ) {
				// Keep the grid cell to preserve column alignment across rows
				// when only some items have links. Empty span = no visual,
				// but the grid template stays consistent.
				echo '<span class="hk-hfl-arrow hk-hfl-arrow--empty" aria-hidden="true"></span>';
			}

			echo '</' . $tag . '>';

			// Floating image card. Sits as a sibling of the link, inside
			// the <li>, so it can overflow the link without breaking
			// the click area. CSS hides it on mobile, where the inline
			// image (above, inside the link) takes over.
			if ( $show_image && ! empty( $image['url'] ) ) {
				echo '<span class="hk-hfl-image" aria-hidden="true">';
				printf(
					'<img src="%s" alt="" loading="lazy">',
					esc_url( $image['url'] )
				);
				echo '</span>';
			}

			echo '</li>';
		}

		echo '</ul>';
	}

	/**
	 * Emit the trailing arrow circle with both the idle (→) and active (↗)
	 * SVGs stacked. CSS fades between them on hover.
	 */
	private function render_arrow_icons() {
		?>
		<span class="hk-hfl-arrow" aria-hidden="true">
			<svg class="hk-hfl-arrow-default" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
				<path d="M5 12h14M13 5l7 7-7 7" />
			</svg>
			<svg class="hk-hfl-arrow-go" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
				<path d="M7 17L17 7M9 7h8v8" />
			</svg>
		</span>
		<?php
	}

	/**
	 * Whitelist the title tag.
	 */
	private function allowed_tag( $tag ) {
		$allowed = array( 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'span' );
		$tag     = strtolower( (string) $tag );
		return in_array( $tag, $allowed, true ) ? $tag : 'h3';
	}
}
