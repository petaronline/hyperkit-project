<?php
/**
 * HyperKit Lineup widget.
 *
 * Pulls events from the hk_event CPT and renders them in one of two
 * layouts: List (compact stack with optional eyebrow + footer link) or
 * Boxes (icon-led grid). Same data, two presentations.
 *
 * Source modes:
 *   - "all"      : query all published events, ordered by the chosen
 *                  orderby/order, optionally capped at a max count.
 *   - "manual"   : repeater of event pickers — user selects specific
 *                  events in a specific order via drag-and-drop.
 *
 * @package HyperKit\Modules\Lineup
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;
use Elementor\Group_Control_Background;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Typography;
use Elementor\Repeater;

class HK_Lineup_Widget extends HK_Widget_Base {

	public function get_name() {
		return 'hk_lineup';
	}

	public function get_title() {
		return __( 'Lineup', 'hyperkit' );
	}

	public function get_icon() {
		return 'hk-widget-icon hk-widget-icon--calendar';
	}

	public function get_keywords() {
		return array( 'lineup', 'schedule', 'events', 'agenda', 'webcast', 'upcoming', 'hyperkit' );
	}

	public function get_style_depends() {
		return array( HK_Module_Lineup::HANDLE_CSS );
	}

	/**
	 * All published events as a [ID => "Category — Title"] map, for the
	 * picker dropdown. Cached per request.
	 */
	private function get_event_options() {
		static $cache = null;
		if ( null !== $cache ) {
			return $cache;
		}
		$posts = get_posts( array(
			'post_type'      => HK_LINEUP_CPT,
			'posts_per_page' => -1,
			'orderby'        => 'menu_order title',
			'order'          => 'ASC',
			'post_status'    => 'publish',
		) );
		$out = array( '' => __( '— Select an event —', 'hyperkit' ) );
		foreach ( $posts as $p ) {
			$cat = get_post_meta( $p->ID, '_hk_event_category', true );
			$label = $cat ? $cat : $p->post_title;
			if ( $cat && $p->post_title && $cat !== $p->post_title ) {
				$label .= ' — ' . $p->post_title;
			}
			$out[ $p->ID ] = $label;
		}
		$cache = $out;
		return $out;
	}

	protected function register_controls() {
		$this->register_content_source();
		$this->register_content_general();
		$this->register_content_header();
		$this->register_content_footer();

		$this->register_style_container();
		$this->register_style_preset();
		$this->register_style_item();
		$this->register_style_icon();
		$this->register_style_category();
		$this->register_style_date();
		$this->register_style_title();
		$this->register_style_header();
		$this->register_style_footer();
	}

	/* =====================================================================
	 * CONTENT — Source (which events to show)
	 * ===================================================================== */
	private function register_content_source() {
		$this->start_controls_section( 'section_source', array(
			'label' => __( 'Events', 'hyperkit' ),
			'tab'   => Controls_Manager::TAB_CONTENT,
		) );

		$this->add_control( 'source_intro', array(
			'type' => Controls_Manager::RAW_HTML,
			'raw'  => sprintf(
				/* translators: %s: link to the Events admin */
				__( 'Events are managed in <a href="%s" target="_blank">Lineup → Events</a>. Add, edit, or reorder events there; the widget always shows the latest version.', 'hyperkit' ),
				esc_url( admin_url( 'edit.php?post_type=' . HK_LINEUP_CPT ) )
			),
			'content_classes' => 'elementor-descriptor',
		) );

		$this->add_control( 'source', array(
			'label'   => __( 'Which events?', 'hyperkit' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'all',
			'options' => array(
				'all'    => __( 'All published events', 'hyperkit' ),
				'manual' => __( 'Pick specific events', 'hyperkit' ),
			),
		) );

		/* ----- "All" mode controls ----- */
		$this->add_control( 'orderby', array(
			'label'     => __( 'Order by', 'hyperkit' ),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'menu_order',
			'options'   => array(
				'menu_order' => __( 'Manual order (from Events page)', 'hyperkit' ),
				'date'       => __( 'Publish date', 'hyperkit' ),
				'title'      => __( 'Title', 'hyperkit' ),
				'rand'       => __( 'Random', 'hyperkit' ),
			),
			'condition' => array( 'source' => 'all' ),
		) );

		$this->add_control( 'order', array(
			'label'     => __( 'Direction', 'hyperkit' ),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'ASC',
			'options'   => array(
				'ASC'  => __( 'Ascending', 'hyperkit' ),
				'DESC' => __( 'Descending', 'hyperkit' ),
			),
			'condition' => array(
				'source'  => 'all',
				'orderby' => array( 'menu_order', 'date', 'title' ),
			),
		) );

		$this->add_control( 'limit', array(
			'label'       => __( 'Max events to show', 'hyperkit' ),
			'type'        => Controls_Manager::NUMBER,
			'min'         => 0,
			'max'         => 100,
			'default'     => 0,
			'description' => __( '0 = no limit.', 'hyperkit' ),
			'condition'   => array( 'source' => 'all' ),
		) );

		/* ----- "Manual" mode: repeater of pickers ----- */
		$picker = new Repeater();
		$picker->add_control( 'event_id', array(
			'label'   => __( 'Event', 'hyperkit' ),
			'type'    => Controls_Manager::SELECT,
			'default' => '',
			'options' => $this->get_event_options(),
		) );

		$this->add_control( 'event_picks', array(
			'label'       => __( 'Events (drag to reorder)', 'hyperkit' ),
			'type'        => Controls_Manager::REPEATER,
			'fields'      => $picker->get_controls(),
			'title_field' => '{{{ event_id ? "Loading…" : "Pick an event…" }}}',
			'default'     => array(),
			'condition'   => array( 'source' => 'manual' ),
		) );

		$this->end_controls_section();
	}

	/* =====================================================================
	 * CONTENT — Layout
	 * ===================================================================== */
	private function register_content_general() {
		$this->start_controls_section( 'section_general', array(
			'label' => __( 'Layout', 'hyperkit' ),
			'tab'   => Controls_Manager::TAB_CONTENT,
		) );

		$this->add_control( 'layout', array(
			'label'   => __( 'Layout', 'hyperkit' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'list',
			'options' => array(
				'list'  => __( 'List', 'hyperkit' ),
				'boxes' => __( 'Boxes', 'hyperkit' ),
			),
		) );

		$this->add_responsive_control( 'columns', array(
			'label'           => __( 'Columns per row', 'hyperkit' ),
			'type'            => Controls_Manager::NUMBER,
			'min'             => 1,
			'max'             => 6,
			'default'         => 5,
			'tablet_default'  => 2,
			'mobile_default'  => 1,
			'condition'       => array( 'layout' => 'boxes' ),
			'selectors'       => array(
				'{{WRAPPER}} .hk-lineup--boxes' => '--hk-lineup-cols: {{VALUE}};',
			),
		) );

		$this->add_control( 'show_title', array(
			'label'        => __( 'Show title under category', 'hyperkit' ),
			'type'         => Controls_Manager::SWITCHER,
			'default'      => 'no',
			'return_value' => 'yes',
			'description'  => __( 'Shows the event\'s WordPress title as a sub-line under the category.', 'hyperkit' ),
		) );

		$this->add_control( 'category_tag', array(
			'label'   => __( 'Category HTML tag', 'hyperkit' ),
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
	 * CONTENT — Header (List only)
	 * ===================================================================== */
	private function register_content_header() {
		$this->start_controls_section( 'section_header', array(
			'label'     => __( 'Header (List)', 'hyperkit' ),
			'tab'       => Controls_Manager::TAB_CONTENT,
			'condition' => array( 'layout' => 'list' ),
		) );

		$this->add_control( 'show_header', array(
			'label'        => __( 'Show header', 'hyperkit' ),
			'type'         => Controls_Manager::SWITCHER,
			'default'      => '',
			'return_value' => 'yes',
		) );

		$this->add_control( 'header_text', array(
			'label'     => __( 'Header text', 'hyperkit' ),
			'type'      => Controls_Manager::TEXT,
			'default'   => __( 'UPCOMING EVENTS', 'hyperkit' ),
			'condition' => array( 'show_header' => 'yes' ),
		) );

		$this->add_control( 'header_tag', array(
			'label'     => __( 'Header HTML tag', 'hyperkit' ),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'h2',
			'options'   => array(
				'h2'   => 'H2',
				'h3'   => 'H3',
				'h4'   => 'H4',
				'h5'   => 'H5',
				'h6'   => 'H6',
				'div'  => 'div',
				'span' => 'span',
			),
			'condition' => array( 'show_header' => 'yes' ),
		) );

		$this->end_controls_section();
	}

	/* =====================================================================
	 * CONTENT — Footer (List only)
	 * ===================================================================== */
	private function register_content_footer() {
		$this->start_controls_section( 'section_footer', array(
			'label'     => __( 'Footer (List)', 'hyperkit' ),
			'tab'       => Controls_Manager::TAB_CONTENT,
			'condition' => array( 'layout' => 'list' ),
		) );

		$this->add_control( 'show_footer', array(
			'label'        => __( 'Show footer link', 'hyperkit' ),
			'type'         => Controls_Manager::SWITCHER,
			'default'      => '',
			'return_value' => 'yes',
		) );

		$this->add_control( 'footer_text', array(
			'label'     => __( 'Footer text', 'hyperkit' ),
			'type'      => Controls_Manager::TEXT,
			'default'   => __( 'CHECK THE SCHEDULE', 'hyperkit' ),
			'condition' => array( 'show_footer' => 'yes' ),
		) );

		$this->add_control( 'footer_link', array(
			'label'         => __( 'Footer link', 'hyperkit' ),
			'type'          => Controls_Manager::URL,
			'placeholder'   => __( 'https://example.com', 'hyperkit' ),
			'default'       => array( 'url' => '#', 'is_external' => false, 'nofollow' => false ),
			'show_external' => true,
			'condition'     => array( 'show_footer' => 'yes' ),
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

		$this->add_group_control( Group_Control_Background::get_type(), array(
			'name'     => 'container_bg',
			'types'    => array( 'classic', 'gradient' ),
			'selector' => '{{WRAPPER}} .hk-lineup',
		) );

		$this->add_responsive_control( 'container_padding', array(
			'label'      => __( 'Padding', 'hyperkit' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => array( 'px', 'em', '%' ),
			'default'    => array( 'top' => '32', 'right' => '32', 'bottom' => '32', 'left' => '32', 'unit' => 'px' ),
			'selectors'  => array(
				'{{WRAPPER}} .hk-lineup' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		) );

		$this->add_responsive_control( 'container_radius', array(
			'label'      => __( 'Border radius', 'hyperkit' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => array( 'px' ),
			'range'      => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
			'default'    => array( 'unit' => 'px', 'size' => 16 ),
			'selectors'  => array(
				'{{WRAPPER}} .hk-lineup' => 'border-radius: {{SIZE}}{{UNIT}};',
			),
		) );

		$this->add_group_control( Group_Control_Box_Shadow::get_type(), array(
			'name'     => 'container_shadow',
			'selector' => '{{WRAPPER}} .hk-lineup',
		) );

		$this->add_responsive_control( 'item_gap_list', array(
			'label'      => __( 'Gap between rows', 'hyperkit' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => array( 'px' ),
			'range'      => array( 'px' => array( 'min' => 0, 'max' => 80 ) ),
			'default'    => array( 'unit' => 'px', 'size' => 0 ),
			'condition'  => array( 'layout' => 'list' ),
			'selectors'  => array(
				'{{WRAPPER}} .hk-lineup' => '--hk-lineup-gap: {{SIZE}}{{UNIT}};',
			),
		) );

		$this->add_responsive_control( 'item_gap_boxes', array(
			'label'      => __( 'Gap between cards', 'hyperkit' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => array( 'px' ),
			'range'      => array( 'px' => array( 'min' => 0, 'max' => 80 ) ),
			'default'    => array( 'unit' => 'px', 'size' => 15 ),
			'condition'  => array( 'layout' => 'boxes' ),
			'selectors'  => array(
				'{{WRAPPER}} .hk-lineup' => '--hk-lineup-gap: {{SIZE}}{{UNIT}};',
			),
		) );

		$this->end_controls_section();
	}

	/* =====================================================================
	 * STYLE — Preset (Liquid Glass — Boxes layout only)
	 * ===================================================================== */
	private function register_style_preset() {
		$this->start_controls_section( 'section_style_preset', array(
			'label'     => __( 'Preset', 'hyperkit' ),
			'tab'       => Controls_Manager::TAB_STYLE,
			'condition' => array( 'layout' => 'boxes' ),
		) );

		$this->add_control( 'liquid_glass', array(
			'label'        => __( 'Liquid Glass', 'hyperkit' ),
			'description'  => __( 'Apple-style frosted translucent panel. Adds backdrop blur, a glossy specular highlight, and an inset edge ring. Works best on a colorful or photographic background.', 'hyperkit' ),
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => '',
		) );

		$this->add_control( 'liquid_glass_tint', array(
			'label'     => __( 'Glass tint', 'hyperkit' ),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'auto',
			'options'   => array(
				'light' => __( 'Light (white frosted)', 'hyperkit' ),
				'dark'  => __( 'Dark (smoke frosted)', 'hyperkit' ),
				'auto'  => __( 'Auto (follows background)', 'hyperkit' ),
			),
			'condition' => array( 'liquid_glass' => 'yes' ),
		) );

		$this->add_control( 'liquid_glass_strength', array(
			'label'     => __( 'Frost strength', 'hyperkit' ),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'subtle',
			'options'   => array(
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
			'raw'       => '<em style="font-size: 11px; color: #64748b;">' . esc_html__( 'When Liquid Glass is on, the Item section\'s background/border/shadow controls are overridden by the preset.', 'hyperkit' ) . '</em>',
			'condition' => array( 'liquid_glass' => 'yes' ),
		) );

		$this->end_controls_section();
	}

	/* =====================================================================
	 * STYLE — Item (Boxes)
	 * ===================================================================== */
	private function register_style_item() {
		$this->start_controls_section( 'section_style_item', array(
			'label'     => __( 'Item', 'hyperkit' ),
			'tab'       => Controls_Manager::TAB_STYLE,
			'condition' => array( 'layout' => 'boxes' ),
		) );

		$this->add_group_control( Group_Control_Background::get_type(), array(
			'name'     => 'item_bg',
			'types'    => array( 'classic', 'gradient' ),
			'selector' => '{{WRAPPER}} .hk-lineup--boxes .hk-lineup-item',
		) );

		$this->add_responsive_control( 'item_padding', array(
			'label'      => __( 'Padding', 'hyperkit' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => array( 'px', 'em', '%' ),
			'default'    => array( 'top' => '32', 'right' => '24', 'bottom' => '32', 'left' => '24', 'unit' => 'px' ),
			'selectors'  => array(
				'{{WRAPPER}} .hk-lineup--boxes .hk-lineup-item' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		) );

		$this->add_responsive_control( 'item_radius', array(
			'label'      => __( 'Border radius', 'hyperkit' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => array( 'px' ),
			'range'      => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
			'default'    => array( 'unit' => 'px', 'size' => 16 ),
			'selectors'  => array(
				'{{WRAPPER}} .hk-lineup--boxes .hk-lineup-item' => 'border-radius: {{SIZE}}{{UNIT}};',
			),
		) );

		$this->add_group_control( Group_Control_Border::get_type(), array(
			'name'     => 'item_border',
			'selector' => '{{WRAPPER}} .hk-lineup--boxes .hk-lineup-item',
		) );

		$this->add_group_control( Group_Control_Box_Shadow::get_type(), array(
			'name'     => 'item_shadow',
			'selector' => '{{WRAPPER}} .hk-lineup--boxes .hk-lineup-item',
		) );

		$this->add_control( 'item_align', array(
			'label'     => __( 'Text alignment', 'hyperkit' ),
			'type'      => Controls_Manager::CHOOSE,
			'options'   => array(
				'left'   => array( 'title' => __( 'Left', 'hyperkit' ),   'icon' => 'eicon-text-align-left' ),
				'center' => array( 'title' => __( 'Center', 'hyperkit' ), 'icon' => 'eicon-text-align-center' ),
				'right'  => array( 'title' => __( 'Right', 'hyperkit' ),  'icon' => 'eicon-text-align-right' ),
			),
			'default'   => 'center',
			'selectors' => array(
				'{{WRAPPER}} .hk-lineup--boxes .hk-lineup-item' => 'text-align: {{VALUE}};',
			),
		) );

		$this->end_controls_section();
	}

	/* =====================================================================
	 * STYLE — Icon
	 * ===================================================================== */
	private function register_style_icon() {
		$this->start_controls_section( 'section_style_icon', array(
			'label'     => __( 'Icon', 'hyperkit' ),
			'tab'       => Controls_Manager::TAB_STYLE,
			'condition' => array( 'layout' => 'boxes' ),
		) );

		$this->add_responsive_control( 'icon_size', array(
			'label'      => __( 'Size', 'hyperkit' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => array( 'px' ),
			'range'      => array( 'px' => array( 'min' => 16, 'max' => 160 ) ),
			'default'    => array( 'unit' => 'px', 'size' => 48 ),
			'selectors'  => array(
				'{{WRAPPER}} .hk-lineup-icon'     => 'font-size: {{SIZE}}{{UNIT}};',
				'{{WRAPPER}} .hk-lineup-icon svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
			),
		) );

		$this->add_responsive_control( 'icon_spacing', array(
			'label'      => __( 'Spacing below', 'hyperkit' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => array( 'px' ),
			'range'      => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
			'default'    => array( 'unit' => 'px', 'size' => 20 ),
			'selectors'  => array(
				'{{WRAPPER}} .hk-lineup-icon' => 'margin-bottom: {{SIZE}}{{UNIT}};',
			),
		) );

		$this->add_control( 'icon_color', array(
			'label'     => __( 'Color', 'hyperkit' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#764BBF',
			'selectors' => array(
				'{{WRAPPER}} .hk-lineup-icon'       => 'color: {{VALUE}};',
				'{{WRAPPER}} .hk-lineup-icon svg'   => 'fill: {{VALUE}}; stroke: {{VALUE}};',
				'{{WRAPPER}} .hk-lineup-icon svg *' => 'stroke: {{VALUE}};',
			),
		) );

		$this->end_controls_section();
	}

	/* =====================================================================
	 * STYLE — Category / Date / Title / Header / Footer
	 * ===================================================================== */
	private function register_style_category() {
		$this->start_controls_section( 'section_style_category', array(
			'label' => __( 'Category', 'hyperkit' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		) );
		$this->add_group_control( Group_Control_Typography::get_type(), array(
			'name'     => 'category_typography',
			'selector' => '{{WRAPPER}} .hk-lineup-cat',
		) );
		$this->add_control( 'category_color', array(
			'label'     => __( 'Color', 'hyperkit' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#764BBF',
			'selectors' => array( '{{WRAPPER}} .hk-lineup-cat' => 'color: {{VALUE}};' ),
		) );
		$this->add_responsive_control( 'category_spacing', array(
			'label'      => __( 'Spacing below', 'hyperkit' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => array( 'px' ),
			'range'      => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
			'default'    => array( 'unit' => 'px', 'size' => 8 ),
			'selectors'  => array( '{{WRAPPER}} .hk-lineup-cat' => 'margin-bottom: {{SIZE}}{{UNIT}};' ),
		) );
		$this->end_controls_section();
	}

	private function register_style_date() {
		$this->start_controls_section( 'section_style_date', array(
			'label' => __( 'Date & time', 'hyperkit' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		) );
		$this->add_group_control( Group_Control_Typography::get_type(), array(
			'name'     => 'date_typography',
			'selector' => '{{WRAPPER}} .hk-lineup-date',
		) );
		$this->add_control( 'date_color', array(
			'label'     => __( 'Color', 'hyperkit' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#764BBF',
			'selectors' => array( '{{WRAPPER}} .hk-lineup-date' => 'color: {{VALUE}};' ),
		) );
		$this->end_controls_section();
	}

	private function register_style_title() {
		$this->start_controls_section( 'section_style_title', array(
			'label'     => __( 'Title', 'hyperkit' ),
			'tab'       => Controls_Manager::TAB_STYLE,
			'condition' => array( 'show_title' => 'yes' ),
		) );
		$this->add_group_control( Group_Control_Typography::get_type(), array(
			'name'     => 'title_typography',
			'selector' => '{{WRAPPER}} .hk-lineup-title',
		) );
		$this->add_control( 'title_color', array(
			'label'     => __( 'Color', 'hyperkit' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#764BBF',
			'selectors' => array( '{{WRAPPER}} .hk-lineup-title' => 'color: {{VALUE}};' ),
		) );
		$this->add_responsive_control( 'title_spacing', array(
			'label'      => __( 'Spacing above', 'hyperkit' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => array( 'px' ),
			'range'      => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
			'default'    => array( 'unit' => 'px', 'size' => 4 ),
			'selectors'  => array( '{{WRAPPER}} .hk-lineup-title' => 'margin-top: {{SIZE}}{{UNIT}};' ),
		) );
		$this->end_controls_section();
	}

	private function register_style_header() {
		$this->start_controls_section( 'section_style_header', array(
			'label'     => __( 'Header (List)', 'hyperkit' ),
			'tab'       => Controls_Manager::TAB_STYLE,
			'condition' => array( 'layout' => 'list', 'show_header' => 'yes' ),
		) );
		$this->add_group_control( Group_Control_Typography::get_type(), array(
			'name'     => 'header_typography',
			'selector' => '{{WRAPPER}} .hk-lineup-header',
		) );
		$this->add_control( 'header_color', array(
			'label'     => __( 'Color', 'hyperkit' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#764BBF',
			'selectors' => array( '{{WRAPPER}} .hk-lineup-header' => 'color: {{VALUE}};' ),
		) );
		$this->add_responsive_control( 'header_spacing', array(
			'label'      => __( 'Spacing below', 'hyperkit' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => array( 'px' ),
			'range'      => array( 'px' => array( 'min' => 0, 'max' => 80 ) ),
			'default'    => array( 'unit' => 'px', 'size' => 24 ),
			'selectors'  => array( '{{WRAPPER}} .hk-lineup-header' => 'margin-bottom: {{SIZE}}{{UNIT}};' ),
		) );
		$this->end_controls_section();
	}

	private function register_style_footer() {
		$this->start_controls_section( 'section_style_footer', array(
			'label'     => __( 'Footer (List)', 'hyperkit' ),
			'tab'       => Controls_Manager::TAB_STYLE,
			'condition' => array( 'layout' => 'list', 'show_footer' => 'yes' ),
		) );
		$this->add_group_control( Group_Control_Typography::get_type(), array(
			'name'     => 'footer_typography',
			'selector' => '{{WRAPPER}} .hk-lineup-footer',
		) );
		$this->add_control( 'footer_color', array(
			'label'     => __( 'Color', 'hyperkit' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#764BBF',
			'selectors' => array( '{{WRAPPER}} .hk-lineup-footer' => 'color: {{VALUE}};' ),
		) );
		$this->add_control( 'footer_hover_color', array(
			'label'     => __( 'Hover color', 'hyperkit' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '',
			'selectors' => array( '{{WRAPPER}} .hk-lineup-footer:hover' => 'color: {{VALUE}};' ),
		) );
		$this->add_responsive_control( 'footer_spacing', array(
			'label'      => __( 'Spacing above', 'hyperkit' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => array( 'px' ),
			'range'      => array( 'px' => array( 'min' => 0, 'max' => 80 ) ),
			'default'    => array( 'unit' => 'px', 'size' => 24 ),
			'selectors'  => array( '{{WRAPPER}} .hk-lineup-footer' => 'margin-top: {{SIZE}}{{UNIT}};' ),
		) );
		$this->end_controls_section();
	}

	/* =====================================================================
	 * QUERY
	 * ===================================================================== */
	private function get_events( $settings ) {
		$source = $settings['source'] ?? 'all';

		if ( 'manual' === $source ) {
			$picks = isset( $settings['event_picks'] ) && is_array( $settings['event_picks'] ) ? $settings['event_picks'] : array();
			$ids   = array();
			foreach ( $picks as $pick ) {
				$id = isset( $pick['event_id'] ) ? absint( $pick['event_id'] ) : 0;
				if ( $id ) {
					$ids[] = $id;
				}
			}
			if ( empty( $ids ) ) {
				return array();
			}
			$posts = get_posts( array(
				'post_type'      => HK_LINEUP_CPT,
				'posts_per_page' => -1,
				'post__in'       => $ids,
				'orderby'        => 'post__in',
				'post_status'    => 'publish',
			) );
			return $posts;
		}

		// "all" mode.
		$orderby = $settings['orderby'] ?? 'menu_order';
		$order   = $settings['order']   ?? 'ASC';
		$limit   = isset( $settings['limit'] ) ? absint( $settings['limit'] ) : 0;

		$args = array(
			'post_type'      => HK_LINEUP_CPT,
			'posts_per_page' => $limit > 0 ? $limit : -1,
			'post_status'    => 'publish',
		);
		if ( 'rand' === $orderby ) {
			$args['orderby'] = 'rand';
		} else {
			$args['orderby'] = $orderby;
			$args['order']   = $order;
			// Secondary sort on title for menu_order ties (keeps it deterministic).
			if ( 'menu_order' === $orderby ) {
				$args['orderby'] = 'menu_order title';
			}
		}
		return get_posts( $args );
	}

	/* =====================================================================
	 * RENDER
	 * ===================================================================== */
	protected function render() {
		$settings = $this->get_settings_for_display();
		$events   = $this->get_events( $settings );

		if ( empty( $events ) ) {
			// Show a helpful message in the editor, nothing on the frontend.
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<div class="hk-lineup hk-lineup--empty" style="padding:32px;text-align:center;border:1px dashed #ccc;border-radius:12px;">';
				echo '<p style="margin:0 0 12px;">' . esc_html__( 'No events to show yet.', 'hyperkit' ) . '</p>';
				echo '<a href="' . esc_url( admin_url( 'post-new.php?post_type=' . HK_LINEUP_CPT ) ) . '" target="_blank" class="elementor-button elementor-button-default">';
				esc_html_e( 'Add your first event', 'hyperkit' );
				echo '</a></div>';
			}
			return;
		}

		$layout       = in_array( ( $settings['layout'] ?? 'list' ), array( 'list', 'boxes' ), true ) ? $settings['layout'] : 'list';
		$show_title   = 'yes' === ( $settings['show_title'] ?? 'no' );
		$category_tag = $this->allowed_tag( $settings['category_tag'] ?? 'h3' );

		$classes = array( 'hk-lineup', 'hk-lineup--' . $layout );

		// Liquid Glass preset — Boxes only.
		if ( 'boxes' === $layout && 'yes' === ( $settings['liquid_glass'] ?? '' ) ) {
			$classes[] = 'hk-lineup--glass';
			$tint     = sanitize_html_class( $settings['liquid_glass_tint'] ?? 'auto' );
			$strength = sanitize_html_class( $settings['liquid_glass_strength'] ?? 'subtle' );
			$classes[] = 'hk-lineup--glass-' . $tint;
			$classes[] = 'hk-lineup--glass-strength-' . $strength;
			if ( 'yes' === ( $settings['liquid_glass_lift'] ?? 'yes' ) ) {
				$classes[] = 'hk-lineup--glass-lift';
			}
		}

		echo '<div class="' . esc_attr( implode( ' ', $classes ) ) . '">';

		if ( 'list' === $layout ) {
			$this->render_list_header( $settings );
			$this->render_list_items( $events, $show_title, $category_tag );
			$this->render_list_footer( $settings );
		} else {
			$this->render_boxes_items( $events, $show_title, $category_tag );
		}

		echo '</div>';
	}

	private function render_list_header( $settings ) {
		if ( 'yes' !== ( $settings['show_header'] ?? 'yes' ) ) {
			return;
		}
		$text = trim( (string) ( $settings['header_text'] ?? '' ) );
		if ( '' === $text ) {
			return;
		}
		$tag = $this->allowed_tag( $settings['header_tag'] ?? 'h2' );
		printf(
			'<%1$s class="hk-lineup-header">%2$s</%1$s>',
			$tag,
			esc_html( $text )
		);
	}

	private function render_list_footer( $settings ) {
		if ( 'yes' !== ( $settings['show_footer'] ?? 'yes' ) ) {
			return;
		}
		$text = trim( (string) ( $settings['footer_text'] ?? '' ) );
		if ( '' === $text ) {
			return;
		}
		$link = $settings['footer_link'] ?? array();
		$url  = isset( $link['url'] ) ? $link['url'] : '';
		if ( '' === $url ) {
			$url = '#';
		}
		$attrs = array(
			'class="hk-lineup-footer"',
			'href="' . esc_url( $url ) . '"',
		);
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
		echo '<a ' . implode( ' ', $attrs ) . '>' . esc_html( $text ) . '</a>';
	}

	private function render_list_items( $events, $show_title, $category_tag ) {
		echo '<ul class="hk-lineup-list">';
		foreach ( $events as $event ) {
			$data = $this->extract_event_data( $event );

			$row_tag    = ! empty( $data['url'] ) ? 'a' : 'div';
			$row_attrs  = array( 'class="hk-lineup-row"' );
			if ( ! empty( $data['url'] ) ) {
				$row_attrs[] = 'href="' . esc_url( $data['url'] ) . '"';
			}

			echo '<li class="hk-lineup-item">';
			echo '<' . $row_tag . ' ' . implode( ' ', $row_attrs ) . '>';
			if ( '' !== $data['category'] ) {
				printf(
					'<%1$s class="hk-lineup-cat">%2$s</%1$s>',
					$category_tag,
					esc_html( $data['category'] )
				);
			}
			if ( '' !== $data['datetime'] ) {
				echo ' <span class="hk-lineup-date">' . esc_html( $data['datetime'] ) . '</span>';
			}
			if ( $show_title && '' !== $data['title'] ) {
				echo '<span class="hk-lineup-title">' . esc_html( $data['title'] ) . '</span>';
			}
			echo '</' . $row_tag . '>';
			echo '</li>';
		}
		echo '</ul>';
	}

	private function render_boxes_items( $events, $show_title, $category_tag ) {
		echo '<ul class="hk-lineup-grid">';
		foreach ( $events as $event ) {
			$data = $this->extract_event_data( $event );

			$card_tag   = ! empty( $data['url'] ) ? 'a' : 'div';
			$card_attrs = array( 'class="hk-lineup-card"' );
			if ( ! empty( $data['url'] ) ) {
				$card_attrs[] = 'href="' . esc_url( $data['url'] ) . '"';
			}

			echo '<li class="hk-lineup-item">';
			echo '<' . $card_tag . ' ' . implode( ' ', $card_attrs ) . '>';

			$icon_html = $this->build_icon_html( $data );
			if ( '' !== $icon_html ) {
				echo '<span class="hk-lineup-icon" aria-hidden="true">' . $icon_html . '</span>';
			}

			if ( '' !== $data['category'] ) {
				printf(
					'<%1$s class="hk-lineup-cat">%2$s</%1$s>',
					$category_tag,
					esc_html( $data['category'] )
				);
			}
			if ( $show_title && '' !== $data['title'] ) {
				echo '<span class="hk-lineup-title">' . esc_html( $data['title'] ) . '</span>';
			}
			if ( '' !== $data['datetime'] ) {
				echo '<span class="hk-lineup-date">' . esc_html( $data['datetime'] ) . '</span>';
			}

			echo '</' . $card_tag . '>';
			echo '</li>';
		}
		echo '</ul>';
	}

	/**
	 * Pull all the relevant data out of an event post into a flat array.
	 */
	private function extract_event_data( $event ) {
		$id = $event->ID;
		return array(
			'id'         => $id,
			'category'   => trim( (string) get_post_meta( $id, '_hk_event_category', true ) ),
			'datetime'   => trim( (string) get_post_meta( $id, '_hk_event_datetime', true ) ),
			'icon_class' => trim( (string) get_post_meta( $id, '_hk_event_icon_class', true ) ),
			'icon_svg'   => absint( get_post_meta( $id, '_hk_event_icon_svg', true ) ),
			'url'        => trim( (string) get_post_meta( $id, '_hk_event_link', true ) ),
			'title'      => trim( (string) $event->post_title ),
		);
	}

	/**
	 * Emit either the inlined SVG (if uploaded) or a Font Awesome <i>.
	 * SVG wins when both are set.
	 */
	private function build_icon_html( $data ) {
		// Custom uploaded SVG wins over the picker selection.
		if ( $data['icon_svg'] ) {
			$file = get_attached_file( $data['icon_svg'] );
			if ( $file && file_exists( $file ) ) {
				$svg = file_get_contents( $file );
				if ( $svg ) {
					// Strip <?xml prologue and trim. Browsers don't need it.
					$svg = preg_replace( '/^\s*<\?xml[^?]*\?>\s*/', '', $svg );
					return $svg;
				}
			}
		}
		// Slug-based picker selection (Tabler / Lucide style).
		if ( $data['icon_class'] && class_exists( 'HK_Icons' ) && HK_Icons::has( $data['icon_class'] ) ) {
			return HK_Icons::svg( $data['icon_class'], array(
				'width'        => 32,
				'height'       => 32,
				'stroke-width' => '1.75',
			) );
		}
		return '';
	}

	private function allowed_tag( $tag ) {
		$allowed = array( 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'span' );
		$tag     = strtolower( (string) $tag );
		return in_array( $tag, $allowed, true ) ? $tag : 'h3';
	}
}
