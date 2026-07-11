<?php
/**
 * HyperKit Icon Box widget.
 *
 * Mirrors the standard "icon + title + description + link" card pattern
 * with an optional Liquid Glass preset toggle that swaps in a frosted-
 * translucent style with backdrop-filter, layered highlights, and an
 * inset edge ring.
 *
 * @package HyperKit\Modules\IconBox
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;
use Elementor\Group_Control_Background;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Typography;
use Elementor\Icons_Manager;

class HK_Icon_Box_Widget extends HK_Widget_Base {

	public function get_name() {
		return 'hk_icon_box';
	}

	public function get_title() {
		return __( 'Icon Box', 'hyperkit' );
	}

	public function get_icon() {
		return 'hk-widget-icon hk-widget-icon--box';
	}

	public function get_keywords() {
		return array( 'icon', 'box', 'card', 'feature', 'service', 'glass', 'liquid', 'frost', 'hyperkit' );
	}

	public function get_style_depends() {
		return array( HK_Module_IconBox::HANDLE_CSS );
	}

	protected function register_controls() {
		$this->register_content_main();
		$this->register_content_link();

		$this->register_style_preset();
		$this->register_style_box();
		$this->register_style_icon();
		$this->register_style_title();
		$this->register_style_description();
	}

	/* =====================================================================
	 * CONTENT — Icon Box
	 * ===================================================================== */
	private function register_content_main() {
		$this->start_controls_section( 'section_main', array(
			'label' => __( 'Icon Box', 'hyperkit' ),
			'tab'   => Controls_Manager::TAB_CONTENT,
		) );

		$this->add_control( 'icon', array(
			'label'   => __( 'Icon', 'hyperkit' ),
			'type'    => Controls_Manager::ICONS,
			'default' => array(
				'value'   => 'fas fa-star',
				'library' => 'fa-solid',
			),
		) );

		$this->add_control( 'title', array(
			'label'       => __( 'Title', 'hyperkit' ),
			'type'        => Controls_Manager::TEXT,
			'default'     => __( 'Card Title', 'hyperkit' ),
			'label_block' => true,
		) );

		$this->add_control( 'title_tag', array(
			'label'   => __( 'Title HTML tag', 'hyperkit' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'h3',
			'options' => array(
				'h1' => 'H1', 'h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4',
				'h5' => 'H5', 'h6' => 'H6', 'div' => 'div', 'span' => 'span', 'p' => 'p',
			),
		) );

		$this->add_control( 'description', array(
			'label'   => __( 'Description', 'hyperkit' ),
			'type'    => Controls_Manager::TEXTAREA,
			'default' => __( 'Add a short description of this item here.', 'hyperkit' ),
			'rows'    => 4,
		) );

		$this->add_responsive_control( 'align', array(
			'label'     => __( 'Alignment', 'hyperkit' ),
			'type'      => Controls_Manager::CHOOSE,
			'options'   => array(
				'left'   => array( 'title' => __( 'Left', 'hyperkit' ),   'icon' => 'eicon-text-align-left' ),
				'center' => array( 'title' => __( 'Center', 'hyperkit' ), 'icon' => 'eicon-text-align-center' ),
				'right'  => array( 'title' => __( 'Right', 'hyperkit' ),  'icon' => 'eicon-text-align-right' ),
			),
			'default'   => 'center',
			'selectors' => array(
				'{{WRAPPER}} .hk-ib' => 'text-align: {{VALUE}};',
				'{{WRAPPER}} .hk-ib' => 'align-items: {{VALUE}};',
			),
			'selectors_dictionary' => array(
				'left'   => 'text-align: left; align-items: flex-start;',
				'center' => 'text-align: center; align-items: center;',
				'right'  => 'text-align: right; align-items: flex-end;',
			),
		) );

		$this->end_controls_section();
	}

	/* =====================================================================
	 * CONTENT — Link
	 * ===================================================================== */
	private function register_content_link() {
		$this->start_controls_section( 'section_link', array(
			'label' => __( 'Link', 'hyperkit' ),
			'tab'   => Controls_Manager::TAB_CONTENT,
		) );

		$this->add_control( 'link', array(
			'label'       => __( 'Link', 'hyperkit' ),
			'type'        => Controls_Manager::URL,
			'placeholder' => 'https://example.com',
			'default'     => array(
				'url'         => '',
				'is_external' => false,
				'nofollow'    => false,
			),
		) );

		$this->add_control( 'link_target', array(
			'label'   => __( 'Link applies to', 'hyperkit' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'box',
			'options' => array(
				'box'   => __( 'Whole box', 'hyperkit' ),
				'title' => __( 'Title only', 'hyperkit' ),
			),
			'condition' => array( 'link[url]!' => '' ),
		) );

		$this->end_controls_section();
	}

	/* =====================================================================
	 * STYLE — Preset (Liquid Glass)
	 * ===================================================================== */
	private function register_style_preset() {
		$this->start_controls_section( 'section_style_preset', array(
			'label' => __( 'Preset', 'hyperkit' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		) );

		$this->add_control( 'liquid_glass', array(
			'label'        => __( 'Liquid Glass', 'hyperkit' ),
			'description'  => __( 'Apple-style frosted translucent panel. Adds backdrop blur, a glossy specular highlight, and an inset edge ring. Works best on a colorful or photographic background.', 'hyperkit' ),
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => '',
		) );

		$this->add_control( 'liquid_glass_tint', array(
			'label'   => __( 'Glass tint', 'hyperkit' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'light',
			'options' => array(
				'light' => __( 'Light (white frosted)', 'hyperkit' ),
				'dark'  => __( 'Dark (smoke frosted)', 'hyperkit' ),
				'auto'  => __( 'Auto (follows background)', 'hyperkit' ),
			),
			'condition' => array( 'liquid_glass' => 'yes' ),
		) );

		$this->add_control( 'liquid_glass_strength', array(
			'label'   => __( 'Frost strength', 'hyperkit' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'medium',
			'options' => array(
				'subtle' => __( 'Subtle', 'hyperkit' ),
				'medium' => __( 'Medium', 'hyperkit' ),
				'heavy'  => __( 'Heavy', 'hyperkit' ),
			),
			'condition' => array( 'liquid_glass' => 'yes' ),
		) );

		$this->add_control( 'liquid_glass_lift', array(
			'label'        => __( 'Lift on hover', 'hyperkit' ),
			'description'  => __( 'Subtle elevate-and-brighten effect on hover.', 'hyperkit' ),
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => 'yes',
			'condition'    => array( 'liquid_glass' => 'yes' ),
		) );

		$this->add_control( 'liquid_glass_note', array(
			'type'      => Controls_Manager::RAW_HTML,
			'raw'       => '<em style="font-size: 11px; color: #64748b;">' . esc_html__( 'When Liquid Glass is on, the Box section\'s background/border/shadow controls are overridden by the preset.', 'hyperkit' ) . '</em>',
			'condition' => array( 'liquid_glass' => 'yes' ),
		) );

		$this->end_controls_section();
	}

	/* =====================================================================
	 * STYLE — Box
	 * ===================================================================== */
	private function register_style_box() {
		$this->start_controls_section( 'section_style_box', array(
			'label' => __( 'Box', 'hyperkit' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		) );

		$this->add_responsive_control( 'box_padding', array(
			'label'      => __( 'Padding', 'hyperkit' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => array( 'px', 'em', '%' ),
			'default'    => array( 'unit' => 'px', 'top' => 32, 'right' => 24, 'bottom' => 32, 'left' => 24, 'isLinked' => false ),
			'selectors'  => array(
				'{{WRAPPER}} .hk-ib' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		) );

		$this->add_responsive_control( 'box_min_height', array(
			'label'      => __( 'Min height', 'hyperkit' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => array( 'px' ),
			'range'      => array( 'px' => array( 'min' => 0, 'max' => 600 ) ),
			'selectors'  => array(
				'{{WRAPPER}} .hk-ib' => 'min-height: {{SIZE}}{{UNIT}};',
			),
		) );

		$this->add_control( 'box_radius', array(
			'label'      => __( 'Border radius', 'hyperkit' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => array( 'px', '%' ),
			'default'    => array( 'unit' => 'px', 'top' => 16, 'right' => 16, 'bottom' => 16, 'left' => 16, 'isLinked' => true ),
			'selectors'  => array(
				'{{WRAPPER}} .hk-ib' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		) );

		$this->start_controls_tabs( 'box_state_tabs' );

		$this->start_controls_tab( 'box_normal', array( 'label' => __( 'Normal', 'hyperkit' ) ) );

		$this->add_group_control( Group_Control_Background::get_type(), array(
			'name'     => 'box_bg',
			'types'    => array( 'classic', 'gradient' ),
			'selector' => '{{WRAPPER}} .hk-ib:not(.hk-ib--glass)',
		) );

		$this->add_group_control( Group_Control_Border::get_type(), array(
			'name'     => 'box_border',
			'selector' => '{{WRAPPER}} .hk-ib:not(.hk-ib--glass)',
		) );

		$this->add_group_control( Group_Control_Box_Shadow::get_type(), array(
			'name'     => 'box_shadow',
			'selector' => '{{WRAPPER}} .hk-ib:not(.hk-ib--glass)',
		) );

		$this->end_controls_tab();

		$this->start_controls_tab( 'box_hover', array( 'label' => __( 'Hover', 'hyperkit' ) ) );

		$this->add_group_control( Group_Control_Background::get_type(), array(
			'name'     => 'box_bg_hover',
			'types'    => array( 'classic', 'gradient' ),
			'selector' => '{{WRAPPER}} .hk-ib:not(.hk-ib--glass):hover',
		) );

		$this->add_control( 'box_border_color_hover', array(
			'label'     => __( 'Border color', 'hyperkit' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => array(
				'{{WRAPPER}} .hk-ib:not(.hk-ib--glass):hover' => 'border-color: {{VALUE}};',
			),
		) );

		$this->add_group_control( Group_Control_Box_Shadow::get_type(), array(
			'name'     => 'box_shadow_hover',
			'selector' => '{{WRAPPER}} .hk-ib:not(.hk-ib--glass):hover',
		) );

		$this->add_control( 'box_lift_hover', array(
			'label'      => __( 'Lift (px)', 'hyperkit' ),
			'description'=> __( 'Translate Y on hover.', 'hyperkit' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => array( 'px' ),
			'range'      => array( 'px' => array( 'min' => 0, 'max' => 30 ) ),
			'default'    => array( 'unit' => 'px', 'size' => 0 ),
			'selectors'  => array(
				'{{WRAPPER}} .hk-ib:not(.hk-ib--glass):hover' => 'transform: translateY(calc({{SIZE}}{{UNIT}} * -1));',
			),
		) );

		$this->end_controls_tab();
		$this->end_controls_tabs();

		$this->end_controls_section();
	}

	/* =====================================================================
	 * STYLE — Icon
	 * ===================================================================== */
	private function register_style_icon() {
		$this->start_controls_section( 'section_style_icon', array(
			'label' => __( 'Icon', 'hyperkit' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		) );

		$this->add_responsive_control( 'icon_size', array(
			'label'      => __( 'Size', 'hyperkit' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => array( 'px', 'em' ),
			'range'      => array(
				'px' => array( 'min' => 16, 'max' => 200 ),
				'em' => array( 'min' => 1, 'max' => 12, 'step' => 0.1 ),
			),
			'default'    => array( 'unit' => 'px', 'size' => 56 ),
			'selectors'  => array(
				'{{WRAPPER}} .hk-ib-icon'     => 'font-size: {{SIZE}}{{UNIT}};',
				'{{WRAPPER}} .hk-ib-icon svg' => 'width: 1em; height: 1em;',
			),
		) );

		$this->add_responsive_control( 'icon_rotate', array(
			'label'      => __( 'Rotate', 'hyperkit' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => array( 'deg' ),
			'range'      => array( 'deg' => array( 'min' => -360, 'max' => 360 ) ),
			'default'    => array( 'unit' => 'deg', 'size' => 0 ),
			'selectors'  => array(
				'{{WRAPPER}} .hk-ib-icon i, {{WRAPPER}} .hk-ib-icon svg' => 'transform: rotate({{SIZE}}{{UNIT}});',
			),
		) );

		$this->add_responsive_control( 'icon_margin', array(
			'label'      => __( 'Spacing below', 'hyperkit' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => array( 'px', 'em' ),
			'range'      => array( 'px' => array( 'min' => 0, 'max' => 80 ) ),
			'default'    => array( 'unit' => 'px', 'size' => 16 ),
			'selectors'  => array(
				'{{WRAPPER}} .hk-ib-icon' => 'margin: 0 0 {{SIZE}}{{UNIT}};',
			),
		) );

		$this->start_controls_tabs( 'icon_state_tabs' );

		$this->start_controls_tab( 'icon_normal', array( 'label' => __( 'Normal', 'hyperkit' ) ) );
		$this->add_control( 'icon_color', array(
			'label'     => __( 'Color', 'hyperkit' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '',
			'selectors' => array(
				'{{WRAPPER}} .hk-ib-icon, {{WRAPPER}} .hk-ib-icon i, {{WRAPPER}} .hk-ib-icon svg' => 'color: {{VALUE}}; fill: {{VALUE}};',
			),
		) );
		$this->end_controls_tab();

		$this->start_controls_tab( 'icon_hover', array( 'label' => __( 'Hover', 'hyperkit' ) ) );
		$this->add_control( 'icon_color_hover', array(
			'label'     => __( 'Color', 'hyperkit' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => array(
				'{{WRAPPER}} .hk-ib:hover .hk-ib-icon, {{WRAPPER}} .hk-ib:hover .hk-ib-icon i, {{WRAPPER}} .hk-ib:hover .hk-ib-icon svg' => 'color: {{VALUE}}; fill: {{VALUE}};',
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
			'selector' => '{{WRAPPER}} .hk-ib-title',
		) );

		$this->add_control( 'title_color', array(
			'label'     => __( 'Color', 'hyperkit' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => array(
				'{{WRAPPER}} .hk-ib-title, {{WRAPPER}} .hk-ib-title a' => 'color: {{VALUE}};',
			),
		) );

		$this->add_control( 'title_color_hover', array(
			'label'     => __( 'Color on hover', 'hyperkit' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => array(
				'{{WRAPPER}} .hk-ib:hover .hk-ib-title, {{WRAPPER}} .hk-ib:hover .hk-ib-title a' => 'color: {{VALUE}};',
			),
		) );

		$this->add_responsive_control( 'title_margin', array(
			'label'      => __( 'Spacing below', 'hyperkit' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => array( 'px', 'em' ),
			'range'      => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
			'default'    => array( 'unit' => 'px', 'size' => 8 ),
			'selectors'  => array(
				'{{WRAPPER}} .hk-ib-title' => 'margin: 0 0 {{SIZE}}{{UNIT}};',
			),
		) );

		$this->end_controls_section();
	}

	/* =====================================================================
	 * STYLE — Description
	 * ===================================================================== */
	private function register_style_description() {
		$this->start_controls_section( 'section_style_description', array(
			'label' => __( 'Description', 'hyperkit' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		) );

		$this->add_group_control( Group_Control_Typography::get_type(), array(
			'name'     => 'desc_typography',
			'selector' => '{{WRAPPER}} .hk-ib-desc',
		) );

		$this->add_control( 'desc_color', array(
			'label'     => __( 'Color', 'hyperkit' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => array(
				'{{WRAPPER}} .hk-ib-desc' => 'color: {{VALUE}};',
			),
		) );

		$this->end_controls_section();
	}

	/* =====================================================================
	 * RENDER
	 * ===================================================================== */
	protected function render() {
		$settings = $this->get_settings_for_display();

		$tag = isset( $settings['title_tag'] ) ? $settings['title_tag'] : 'h3';
		$tag = in_array( $tag, array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'span', 'p' ), true ) ? $tag : 'h3';

		$title       = isset( $settings['title'] ) ? $settings['title'] : '';
		$description = isset( $settings['description'] ) ? $settings['description'] : '';
		$has_link    = ! empty( $settings['link']['url'] );
		$link_target = isset( $settings['link_target'] ) ? $settings['link_target'] : 'box';

		// Build classes.
		$classes = array( 'hk-ib' );
		if ( 'yes' === ( isset( $settings['liquid_glass'] ) ? $settings['liquid_glass'] : '' ) ) {
			$classes[] = 'hk-ib--glass';
			$classes[] = 'hk-ib--glass-' . sanitize_html_class( isset( $settings['liquid_glass_tint'] ) ? $settings['liquid_glass_tint'] : 'light' );
			$classes[] = 'hk-ib--glass-strength-' . sanitize_html_class( isset( $settings['liquid_glass_strength'] ) ? $settings['liquid_glass_strength'] : 'medium' );
			if ( 'yes' === ( isset( $settings['liquid_glass_lift'] ) ? $settings['liquid_glass_lift'] : 'yes' ) ) {
				$classes[] = 'hk-ib--glass-lift';
			}
		}

		// Wrap whole box in <a> when link applies to box.
		$wrapper_open  = '';
		$wrapper_close = '';
		if ( $has_link && 'box' === $link_target ) {
			$classes[]    = 'hk-ib--linked';
			$rel          = $this->build_rel_attr( $settings['link'] );
			$target_attr  = ! empty( $settings['link']['is_external'] ) ? ' target="_blank"' : '';
			$wrapper_open = sprintf(
				'<a class="%s" href="%s"%s%s>',
				esc_attr( implode( ' ', $classes ) ),
				esc_url( $settings['link']['url'] ),
				$target_attr,
				$rel
			);
			$wrapper_close = '</a>';
		} else {
			$wrapper_open  = '<div class="' . esc_attr( implode( ' ', $classes ) ) . '">';
			$wrapper_close = '</div>';
		}

		echo $wrapper_open;

		// Layered glass elements — only emit when glass is on. Highlight is
		// a soft conic-/linear-gradient sheen across the top, ring is the
		// inset edge stroke. Both kept as separate elements so they don't
		// interfere with user-set padding/content.
		if ( in_array( 'hk-ib--glass', $classes, true ) ) {
			echo '<span class="hk-ib-glass-ring" aria-hidden="true"></span>';
			echo '<span class="hk-ib-glass-shine" aria-hidden="true"></span>';
		}

		// Icon.
		if ( ! empty( $settings['icon']['value'] ) ) {
			echo '<div class="hk-ib-icon">';
			Icons_Manager::render_icon( $settings['icon'], array( 'aria-hidden' => 'true' ) );
			echo '</div>';
		}

		// Title — optionally wrapped in a link when link applies to title only.
		if ( '' !== $title ) {
			$title_html = esc_html( $title );
			if ( $has_link && 'title' === $link_target ) {
				$rel         = $this->build_rel_attr( $settings['link'] );
				$target_attr = ! empty( $settings['link']['is_external'] ) ? ' target="_blank"' : '';
				$title_html  = sprintf(
					'<a href="%s"%s%s>%s</a>',
					esc_url( $settings['link']['url'] ),
					$target_attr,
					$rel,
					$title_html
				);
			}
			printf( '<%1$s class="hk-ib-title">%2$s</%1$s>', esc_attr( $tag ), $title_html );
		}

		if ( '' !== trim( $description ) ) {
			echo '<div class="hk-ib-desc">' . wp_kses_post( $description ) . '</div>';
		}

		echo $wrapper_close;
	}

	private function build_rel_attr( $link ) {
		$rel = array();
		if ( ! empty( $link['is_external'] ) ) {
			$rel[] = 'noopener';
			$rel[] = 'noreferrer';
		}
		if ( ! empty( $link['nofollow'] ) ) {
			$rel[] = 'nofollow';
		}
		return $rel ? ' rel="' . esc_attr( implode( ' ', $rel ) ) . '"' : '';
	}
}
