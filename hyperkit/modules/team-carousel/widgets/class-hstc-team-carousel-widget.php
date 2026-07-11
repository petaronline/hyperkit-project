<?php
/**
 * Elementor widget: HyperStudio Team Member Carousel.
 *
 * @package HyperStudio_Team_Carousel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Repeater;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Background;


class HSTC_Team_Carousel_Widget extends Widget_Base {

	public function get_name() {
		return 'hstc_team_carousel';
	}

	public function get_title() {
		return __( 'Team Member Carousel', 'hs-team-carousel' );
	}

	public function get_icon() {
		return 'hk-widget-icon hk-widget-icon--users';
	}

	public function get_categories() {
		// Bundled into HyperKit — single category for all HyperKit widgets.
		return array( 'hyperkit' );
	}

	public function get_keywords() {
		return array( 'team', 'staff', 'people', 'carousel', 'slider', 'members', 'hyperstudio' );
	}

	public function get_script_depends() {
		return array( 'hstc-swiper', 'hstc-team-carousel' );
	}

	public function get_style_depends() {
		return array( 'hstc-swiper', 'hstc-team-carousel' );
	}

	/**
	 * Build controls.
	 */
	protected function register_controls() {
		$this->register_content_controls();
		$this->register_style_controls();
	}

	/* ===========================================================
	 * CONTENT TAB
	 * =========================================================== */
	private function register_content_controls() {

		/* ------------- Source ------------- */
		$this->start_controls_section(
			'section_source',
			array(
				'label' => __( 'Source', 'hs-team-carousel' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'items_source',
			array(
				'label'   => __( 'Items Source', 'hs-team-carousel' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'team_members',
				'options' => array(
					'team_members' => __( 'Team Members (Saved)', 'hs-team-carousel' ),
					'manual'       => __( 'Manual Items', 'hs-team-carousel' ),
				),
				'description' => __( 'Choose pre-made team members from your admin panel, or build a one-off list manually.', 'hs-team-carousel' ),
			)
		);

		// Manual draggable list of members. Each row is one member; the row order
		// is the display order, and you can drag rows to reorder. This solves the
		// long-standing "Selection Order" bug where Elementor's SELECT2 sorted
		// values alphabetically by ID rather than by click order.
		$members_repeater = new Repeater();
		$members_repeater->add_control(
			'member_id',
			array(
				'label'       => __( 'Team Member', 'hs-team-carousel' ),
				'type'        => Controls_Manager::SELECT,
				'label_block' => true,
				'options'     => $this->get_team_member_options(),
			)
		);

		$this->add_control(
			'members_list',
			array(
				'label'       => __( 'Team Members (drag to reorder)', 'hs-team-carousel' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $members_repeater->get_controls(),
				'title_field' => '{{{ member_id ? member_id : "Pick a team member…" }}}',
				'description' => sprintf(
					/* translators: %s: link URL */
					__( 'Add one row per member, then drag the rows up/down to set the display order. Manage members in <a href="%s" target="_blank">Team Members → All Team Members</a>.', 'hs-team-carousel' ),
					esc_url( admin_url( 'edit.php?post_type=' . HSTC_CPT ) )
				),
				'condition'   => array( 'items_source' => 'team_members' ),
				'default'     => array(),
			)
		);

		// Legacy multi-select. Hidden by default (kept so older widget instances
		// that were saved with this control still work after upgrading).
		$this->add_control(
			'selected_members',
			array(
				'label'       => __( 'Legacy: Multi-select', 'hs-team-carousel' ),
				'type'        => Controls_Manager::SELECT2,
				'multiple'    => true,
				'label_block' => true,
				'options'     => $this->get_team_member_options(),
				'description' => __( 'Older widgets used this field. New widgets should use the draggable list above.', 'hs-team-carousel' ),
				'condition'   => array(
					'items_source'    => 'team_members',
					'show_legacy_field' => 'yes',
				),
			)
		);

		$this->add_control(
			'show_legacy_field',
			array(
				'label'        => __( 'Show legacy multi-select', 'hs-team-carousel' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'description'  => __( 'Toggle on to view/edit the legacy "Select Team Members" field if a previous version of this widget saved values there.', 'hs-team-carousel' ),
				'condition'    => array( 'items_source' => 'team_members' ),
			)
		);

		$this->add_control(
			'order_by',
			array(
				'label'     => __( 'Order By', 'hs-team-carousel' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'manual',
				'options'   => array(
					'manual'    => __( 'Manual (drag order above)', 'hs-team-carousel' ),
					'menu_order'=> __( 'Page Attributes Order', 'hs-team-carousel' ),
					'date'      => __( 'Publish Date (newest first)', 'hs-team-carousel' ),
					'title'     => __( 'Name (A→Z)', 'hs-team-carousel' ),
					'rand'      => __( 'Random', 'hs-team-carousel' ),
				),
				'condition' => array( 'items_source' => 'team_members' ),
			)
		);

		$this->add_control(
			'debug_data',
			array(
				'label'        => __( 'Debug — Show Input Data', 'hs-team-carousel' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'hs-team-carousel' ),
				'label_off'    => __( 'No', 'hs-team-carousel' ),
				'return_value' => 'yes',
				'default'      => '',
			)
		);

		$this->end_controls_section();

		/* ------------- General ------------- */
		$this->start_controls_section(
			'section_general',
			array(
				'label' => __( 'General', 'hs-team-carousel' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_responsive_control(
			'slides_per_view',
			array(
				'label'           => __( 'Number of Items', 'hs-team-carousel' ),
				'type'            => Controls_Manager::NUMBER,
				'min'             => 1,
				'max'             => 8,
				'step'            => 1,
				'default'         => 5,
				'tablet_default'  => 3,
				'mobile_default'  => 1,
			)
		);

		$this->add_control(
			'loop',
			array(
				'label'        => __( 'Loop', 'hs-team-carousel' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
			)
		);

		$this->add_control(
			'autoplay',
			array(
				'label'        => __( 'Autoplay', 'hs-team-carousel' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
			)
		);

		$this->add_control(
			'autoplay_delay',
			array(
				'label'     => __( 'Autoplay Delay (ms)', 'hs-team-carousel' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 1000,
				'step'      => 500,
				'default'   => 4000,
				'condition' => array( 'autoplay' => 'yes' ),
			)
		);

		$this->add_control(
			'pause_on_hover',
			array(
				'label'        => __( 'Pause on Hover', 'hs-team-carousel' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array( 'autoplay' => 'yes' ),
			)
		);

		$this->add_control(
			'space_between',
			array(
				'label'   => __( 'Margin Between Items (px)', 'hs-team-carousel' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 0,
				'max'     => 100,
				'default' => 15,
			)
		);

		$this->add_control(
			'speed',
			array(
				'label'   => __( 'Transition Speed (ms)', 'hs-team-carousel' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 100,
				'step'    => 100,
				'default' => 1000,
			)
		);

		$this->add_control(
			'button_text',
			array(
				'label'   => __( 'Button Text', 'hs-team-carousel' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Read More', 'hs-team-carousel' ),
			)
		);

		$this->add_control(
			'centered_slides',
			array(
				'label'        => __( 'Center Active Slide', 'hs-team-carousel' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
			)
		);

		$this->add_control(
			'random_order',
			array(
				'label'        => __( 'Random Order', 'hs-team-carousel' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'description'  => __( 'Shuffle items on every page load.', 'hs-team-carousel' ),
			)
		);

		$this->add_control(
			'mouse_drag',
			array(
				'label'        => __( 'Mouse Drag', 'hs-team-carousel' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'auto_height',
			array(
				'label'        => __( 'Auto Height', 'hs-team-carousel' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
			)
		);

		$this->end_controls_section();

		/* ------------- Layout ------------- */
		$this->start_controls_section(
			'section_layout',
			array(
				'label' => __( 'Layout', 'hs-team-carousel' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'show_arrows',
			array(
				'label'        => __( 'Show Arrows', 'hs-team-carousel' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'show_dots',
			array(
				'label'        => __( 'Show Dots', 'hs-team-carousel' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
			)
		);

		$this->add_control(
			'show_image',
			array(
				'label'        => __( 'Show Image', 'hs-team-carousel' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'image_shape',
			array(
				'label'     => __( 'Image Shape', 'hs-team-carousel' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'circle',
				'options'   => array(
					'circle'  => __( 'Circle', 'hs-team-carousel' ),
					'rounded' => __( 'Rounded', 'hs-team-carousel' ),
					'square'  => __( 'Square', 'hs-team-carousel' ),
				),
				'condition' => array( 'show_image' => 'yes' ),
			)
		);

		$this->add_control(
			'image_size',
			array(
				'label'     => __( 'Item Image Size', 'hs-team-carousel' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'medium_large',
				'options'   => $this->get_image_sizes_options(),
				'condition' => array( 'show_image' => 'yes' ),
			)
		);

		$this->add_control(
			'show_title',
			array(
				'label'        => __( 'Show Title', 'hs-team-carousel' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'title_tag',
			array(
				'label'   => __( 'Title HTML Tag', 'hs-team-carousel' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'h3',
				'options' => array(
					'h1' => 'H1', 'h2' => 'H2', 'h3' => 'H3',
					'h4' => 'H4', 'h5' => 'H5', 'h6' => 'H6',
					'div'=> 'div','span'=>'span','p'=>'p',
				),
				'condition' => array( 'show_title' => 'yes' ),
			)
		);

		$this->add_control(
			'show_subtitle',
			array(
				'label'        => __( 'Show Subtitle', 'hs-team-carousel' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'show_role',
			array(
				'label'        => __( 'Show Role / Position', 'hs-team-carousel' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'description'  => __( 'Render the "Role / Position" field as its own line.', 'hs-team-carousel' ),
			)
		);

		$this->add_control(
			'show_text',
			array(
				'label'        => __( 'Show Text / Bio', 'hs-team-carousel' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'show_button',
			array(
				'label'        => __( 'Show Button', 'hs-team-carousel' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
			)
		);

		$this->add_control(
			'show_socials',
			array(
				'label'        => __( 'Show Social Icons', 'hs-team-carousel' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
			)
		);

		$this->end_controls_section();

		/* ------------- Nav Arrows ------------- */
		$this->start_controls_section(
			'section_nav_arrows',
			array(
				'label'     => __( 'Nav Arrows', 'hs-team-carousel' ),
				'tab'       => Controls_Manager::TAB_CONTENT,
				'condition' => array( 'show_arrows' => 'yes' ),
			)
		);

		$this->add_control(
			'left_arrow_icon',
			array(
				'label'   => __( 'Left Arrow', 'hs-team-carousel' ),
				'type'    => Controls_Manager::ICONS,
				'default' => array(
					'value'   => 'eicon-chevron-left',
					'library' => 'eicons',
				),
				'recommended' => array(
					'fa-solid' => array( 'chevron-left', 'arrow-left', 'angle-left', 'caret-left', 'circle-arrow-left' ),
				),
			)
		);

		$this->add_control(
			'right_arrow_icon',
			array(
				'label'   => __( 'Right Arrow', 'hs-team-carousel' ),
				'type'    => Controls_Manager::ICONS,
				'default' => array(
					'value'   => 'eicon-chevron-right',
					'library' => 'eicons',
				),
				'recommended' => array(
					'fa-solid' => array( 'chevron-right', 'arrow-right', 'angle-right', 'caret-right', 'circle-arrow-right' ),
				),
			)
		);

		$this->add_control(
			'arrow_position',
			array(
				'label'   => __( 'Arrow Position', 'hs-team-carousel' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'outside',
				'options' => array(
					'outside' => __( 'Outside', 'hs-team-carousel' ),
					'inside'  => __( 'Inside', 'hs-team-carousel' ),
				),
			)
		);

		$this->end_controls_section();

		/* ------------- Connected Widgets Settings (placeholder for compat) ------------- */
		$this->start_controls_section(
			'section_connected',
			array(
				'label' => __( 'Connected Widgets Settings', 'hs-team-carousel' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'carousel_id',
			array(
				'label'       => __( 'Carousel ID', 'hs-team-carousel' ),
				'type'        => Controls_Manager::TEXT,
				'description' => __( 'Optional unique ID, useful when syncing multiple carousels (e.g. thumbnails ↔ main).', 'hs-team-carousel' ),
			)
		);

		$this->add_control(
			'controller_for',
			array(
				'label'       => __( 'Controls Carousel ID', 'hs-team-carousel' ),
				'type'        => Controls_Manager::TEXT,
				'description' => __( 'Set this to another carousel\'s ID to make this one drive it.', 'hs-team-carousel' ),
			)
		);

		$this->end_controls_section();

		/* ------------- Items (manual) ------------- */
		$this->start_controls_section(
			'section_items',
			array(
				'label'     => __( 'Items', 'hs-team-carousel' ),
				'tab'       => Controls_Manager::TAB_CONTENT,
				'condition' => array( 'items_source' => 'manual' ),
			)
		);

		$repeater = new Repeater();

		$repeater->add_control(
			'item_title',
			array(
				'label'   => __( 'Title', 'hs-team-carousel' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Team Member', 'hs-team-carousel' ),
			)
		);

		$repeater->add_control(
			'item_subtitle',
			array(
				'label' => __( 'Subtitle', 'hs-team-carousel' ),
				'type'  => Controls_Manager::TEXT,
			)
		);

		$repeater->add_control(
			'item_text',
			array(
				'label' => __( 'Text', 'hs-team-carousel' ),
				'type'  => Controls_Manager::WYSIWYG,
			)
		);

		$repeater->add_control(
			'item_image',
			array(
				'label'   => __( 'Image', 'hs-team-carousel' ),
				'type'    => Controls_Manager::MEDIA,
				'default' => array( 'url' => \Elementor\Utils::get_placeholder_image_src() ),
			)
		);

		$repeater->add_control(
			'item_button_url',
			array(
				'label'         => __( 'Button Link', 'hs-team-carousel' ),
				'type'          => Controls_Manager::URL,
				'placeholder'   => __( 'https://your-link.com', 'hs-team-carousel' ),
				'show_external' => true,
				'default'       => array( 'url' => '#' ),
			)
		);

		$repeater->add_control(
			'item_button_text',
			array(
				'label'       => __( 'Button Text (override)', 'hs-team-carousel' ),
				'type'        => Controls_Manager::TEXT,
				'description' => __( 'Overrides the button text set in General.', 'hs-team-carousel' ),
			)
		);

		$repeater->add_control(
			'item_facebook',
			array( 'label' => __( 'Facebook URL', 'hs-team-carousel' ), 'type' => Controls_Manager::URL )
		);
		$repeater->add_control(
			'item_twitter',
			array( 'label' => __( 'X / Twitter URL', 'hs-team-carousel' ), 'type' => Controls_Manager::URL )
		);
		$repeater->add_control(
			'item_linkedin',
			array( 'label' => __( 'LinkedIn URL', 'hs-team-carousel' ), 'type' => Controls_Manager::URL )
		);
		$repeater->add_control(
			'item_instagram',
			array( 'label' => __( 'Instagram URL', 'hs-team-carousel' ), 'type' => Controls_Manager::URL )
		);
		$repeater->add_control(
			'item_email',
			array( 'label' => __( 'Email', 'hs-team-carousel' ), 'type' => Controls_Manager::TEXT )
		);

		$this->add_control(
			'manual_items',
			array(
				'label'       => __( 'Items', 'hs-team-carousel' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'title_field' => '{{{ item_title }}}',
				'default'     => array(
					array( 'item_title' => __( 'Team Member 1', 'hs-team-carousel' ) ),
					array( 'item_title' => __( 'Team Member 2', 'hs-team-carousel' ) ),
					array( 'item_title' => __( 'Team Member 3', 'hs-team-carousel' ) ),
				),
			)
		);

		$this->end_controls_section();
	}

	/* ===========================================================
	 * STYLE TAB
	 * =========================================================== */
	private function register_style_controls() {

		/* ---------- Card ---------- */
		$this->start_controls_section(
			'section_style_card',
			array(
				'label' => __( 'Card', 'hs-team-carousel' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Control_Background::get_type(),
			array(
				'name'     => 'card_bg',
				'types'    => array( 'classic', 'gradient' ),
				'selector' => '{{WRAPPER}} .hstc-card',
			)
		);

		$this->add_responsive_control(
			'card_align',
			array(
				'label'     => __( 'Text Alignment', 'hs-team-carousel' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'left'   => array( 'title' => __( 'Left', 'hs-team-carousel' ),   'icon' => 'eicon-text-align-left' ),
					'center' => array( 'title' => __( 'Center', 'hs-team-carousel' ), 'icon' => 'eicon-text-align-center' ),
					'right'  => array( 'title' => __( 'Right', 'hs-team-carousel' ),  'icon' => 'eicon-text-align-right' ),
				),
				'default'   => 'center',
				'selectors' => array(
					'{{WRAPPER}} .hstc-card' => 'text-align: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'card_padding',
			array(
				'label'      => __( 'Padding', 'hs-team-carousel' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', '%' ),
				'default'    => array( 'top' => 30, 'right' => 20, 'bottom' => 30, 'left' => 20, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .hstc-card' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'card_border',
				'selector' => '{{WRAPPER}} .hstc-card',
			)
		);

		$this->add_responsive_control(
			'card_border_radius',
			array(
				'label'      => __( 'Border Radius', 'hs-team-carousel' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'default'    => array( 'top' => 12, 'right' => 12, 'bottom' => 12, 'left' => 12, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .hstc-card' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'card_shadow',
				'selector' => '{{WRAPPER}} .hstc-card',
			)
		);

		$this->end_controls_section();

		/* ---------- Image ---------- */
		$this->start_controls_section(
			'section_style_image',
			array(
				'label'     => __( 'Image', 'hs-team-carousel' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'show_image' => 'yes' ),
			)
		);

		$this->add_responsive_control(
			'image_width',
			array(
				'label'      => __( 'Image Width', 'hs-team-carousel' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%' ),
				'range'      => array(
					'px' => array( 'min' => 50, 'max' => 600 ),
					'%'  => array( 'min' => 10, 'max' => 100 ),
				),
				'default'    => array( 'unit' => 'px', 'size' => 160 ),
				'selectors'  => array(
					'{{WRAPPER}} .hstc-image' => 'width: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'image_height',
			array(
				'label'      => __( 'Image Height', 'hs-team-carousel' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'vh' ),
				'range'      => array(
					'px' => array( 'min' => 50, 'max' => 600 ),
					'vh' => array( 'min' => 10, 'max' => 80 ),
				),
				'default'    => array( 'unit' => 'px', 'size' => 160 ),
				'selectors'  => array(
					'{{WRAPPER}} .hstc-image' => 'height: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'image_object_fit',
			array(
				'label'   => __( 'Image Fit', 'hs-team-carousel' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'cover',
				'options' => array(
					'cover'   => __( 'Cover (fill, may crop)', 'hs-team-carousel' ),
					'contain' => __( 'Contain (fit fully, may letterbox)', 'hs-team-carousel' ),
					'fill'    => __( 'Stretch', 'hs-team-carousel' ),
				),
				'selectors' => array(
					'{{WRAPPER}} .hstc-image img, {{WRAPPER}} .hstc-image .hstc-img' => 'object-fit: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'image_object_position',
			array(
				'label'   => __( 'Image Focus Point', 'hs-team-carousel' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'center center',
				'options' => array(
					'center top'    => __( 'Top', 'hs-team-carousel' ),
					'center center' => __( 'Center', 'hs-team-carousel' ),
					'center bottom' => __( 'Bottom', 'hs-team-carousel' ),
					'left center'   => __( 'Left', 'hs-team-carousel' ),
					'right center'  => __( 'Right', 'hs-team-carousel' ),
				),
				'description' => __( 'Used when Image Fit is Cover. Pulls the focal point of the photo (e.g., faces) into view.', 'hs-team-carousel' ),
				'selectors' => array(
					'{{WRAPPER}} .hstc-image img, {{WRAPPER}} .hstc-image .hstc-img' => 'object-position: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'image_border',
				'selector' => '{{WRAPPER}} .hstc-image img',
			)
		);

		$this->add_responsive_control(
			'image_margin',
			array(
				'label'      => __( 'Image Margin', 'hs-team-carousel' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'default'    => array( 'top' => 0, 'right' => 0, 'bottom' => 20, 'left' => 0, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .hstc-image' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'image_shadow',
				'selector' => '{{WRAPPER}} .hstc-image img',
			)
		);

		$this->end_controls_section();

		/* ---------- Title ---------- */
		$this->start_controls_section(
			'section_style_title',
			array(
				'label'     => __( 'Title', 'hs-team-carousel' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'show_title' => 'yes' ),
			)
		);

		$this->add_control(
			'title_color',
			array(
				'label'     => __( 'Color', 'hs-team-carousel' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#0f1f4a',
				'selectors' => array(
					'{{WRAPPER}} .hstc-title' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'title_typography',
				'selector' => '{{WRAPPER}} .hstc-title',
			)
		);

		$this->add_responsive_control(
			'title_margin',
			array(
				'label'      => __( 'Margin', 'hs-team-carousel' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'default'    => array( 'top' => 0, 'right' => 0, 'bottom' => 8, 'left' => 0, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .hstc-title' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();

		/* ---------- Subtitle ---------- */
		$this->start_controls_section(
			'section_style_subtitle',
			array(
				'label'     => __( 'Subtitle', 'hs-team-carousel' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'show_subtitle' => 'yes' ),
			)
		);

		$this->add_control(
			'subtitle_color',
			array(
				'label'     => __( 'Color', 'hs-team-carousel' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#5a6cb0',
				'selectors' => array(
					'{{WRAPPER}} .hstc-subtitle' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'subtitle_typography',
				'selector' => '{{WRAPPER}} .hstc-subtitle',
			)
		);

		$this->add_responsive_control(
			'subtitle_margin',
			array(
				'label'      => __( 'Margin', 'hs-team-carousel' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'default'    => array( 'top' => 0, 'right' => 0, 'bottom' => 16, 'left' => 0, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .hstc-subtitle' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();

		/* ---------- Role / Position ---------- */
		$this->start_controls_section(
			'section_style_role',
			array(
				'label'     => __( 'Role / Position', 'hs-team-carousel' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'show_role' => 'yes' ),
			)
		);

		$this->add_control(
			'role_color',
			array(
				'label'     => __( 'Color', 'hs-team-carousel' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#5a6786',
				'selectors' => array(
					'{{WRAPPER}} .hstc-role' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'role_typography',
				'selector' => '{{WRAPPER}} .hstc-role',
			)
		);

		$this->end_controls_section();

		/* ---------- Text ---------- */
		$this->start_controls_section(
			'section_style_text',
			array(
				'label'     => __( 'Text / Bio', 'hs-team-carousel' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'show_text' => 'yes' ),
			)
		);

		$this->add_control(
			'text_color',
			array(
				'label'     => __( 'Color', 'hs-team-carousel' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#5a6786',
				'selectors' => array(
					'{{WRAPPER}} .hstc-text' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'text_typography',
				'selector' => '{{WRAPPER}} .hstc-text',
			)
		);

		$this->end_controls_section();

		/* ---------- Button ---------- */
		$this->start_controls_section(
			'section_style_button',
			array(
				'label'     => __( 'Button', 'hs-team-carousel' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'show_button' => 'yes' ),
			)
		);

		$this->start_controls_tabs( 'btn_tabs' );

		$this->start_controls_tab( 'btn_tab_normal', array( 'label' => __( 'Normal', 'hs-team-carousel' ) ) );
		$this->add_control(
			'btn_text_color',
			array(
				'label'     => __( 'Text Color', 'hs-team-carousel' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array( '{{WRAPPER}} .hstc-button' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'btn_bg_color',
			array(
				'label'     => __( 'Background', 'hs-team-carousel' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#0f1f4a',
				'selectors' => array( '{{WRAPPER}} .hstc-button' => 'background-color: {{VALUE}};' ),
			)
		);
		$this->end_controls_tab();

		$this->start_controls_tab( 'btn_tab_hover', array( 'label' => __( 'Hover', 'hs-team-carousel' ) ) );
		$this->add_control(
			'btn_text_color_hover',
			array(
				'label'     => __( 'Text Color', 'hs-team-carousel' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .hstc-button:hover' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'btn_bg_color_hover',
			array(
				'label'     => __( 'Background', 'hs-team-carousel' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .hstc-button:hover' => 'background-color: {{VALUE}};' ),
			)
		);
		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'btn_typography',
				'selector' => '{{WRAPPER}} .hstc-button',
			)
		);

		$this->add_responsive_control(
			'btn_padding',
			array(
				'label'      => __( 'Padding', 'hs-team-carousel' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'default'    => array( 'top' => 12, 'right' => 24, 'bottom' => 12, 'left' => 24, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .hstc-button' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'btn_radius',
			array(
				'label'      => __( 'Border Radius', 'hs-team-carousel' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'default'    => array( 'top' => 6, 'right' => 6, 'bottom' => 6, 'left' => 6, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .hstc-button' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();

		/* ---------- Social Icons ---------- */
		$this->start_controls_section(
			'section_style_socials',
			array(
				'label'     => __( 'Social Icons', 'hs-team-carousel' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'show_socials' => 'yes' ),
			)
		);

		$this->add_control(
			'social_color',
			array(
				'label'     => __( 'Icon Color', 'hs-team-carousel' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#0f1f4a',
				'selectors' => array( '{{WRAPPER}} .hstc-social a' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'social_color_hover',
			array(
				'label'     => __( 'Hover Color', 'hs-team-carousel' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .hstc-social a:hover' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'social_size',
			array(
				'label'      => __( 'Icon Size', 'hs-team-carousel' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array( 'px' => array( 'min' => 10, 'max' => 60 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 18 ),
				'selectors'  => array( '{{WRAPPER}} .hstc-social a' => 'font-size: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'social_gap',
			array(
				'label'      => __( 'Spacing', 'hs-team-carousel' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 50 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 12 ),
				'selectors'  => array( '{{WRAPPER}} .hstc-social' => 'gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();

		/* ---------- Arrows ---------- */
		$this->start_controls_section(
			'section_style_arrows',
			array(
				'label'     => __( 'Arrows', 'hs-team-carousel' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'show_arrows' => 'yes' ),
			)
		);

		$this->add_control(
			'arrow_color',
			array(
				'label'     => __( 'Arrow Color', 'hs-team-carousel' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array(
					'{{WRAPPER}} .hstc-arrow' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'arrow_bg',
			array(
				'label'     => __( 'Background', 'hs-team-carousel' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#0f1f4a',
				'selectors' => array(
					'{{WRAPPER}} .hstc-arrow' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'arrow_hover_color',
			array(
				'label'     => __( 'Hover Color', 'hs-team-carousel' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .hstc-arrow:hover' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'arrow_hover_bg',
			array(
				'label'     => __( 'Hover Background', 'hs-team-carousel' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .hstc-arrow:hover' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'arrow_size',
			array(
				'label'      => __( 'Icon Size', 'hs-team-carousel' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 10, 'max' => 80 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 16 ),
				'selectors'  => array( '{{WRAPPER}} .hstc-arrow' => 'font-size: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'arrow_box',
			array(
				'label'      => __( 'Button Size', 'hs-team-carousel' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 20, 'max' => 120 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 44 ),
				'selectors'  => array( '{{WRAPPER}} .hstc-arrow' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'arrow_radius',
			array(
				'label'      => __( 'Border Radius', 'hs-team-carousel' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'default'    => array( 'top' => 50, 'right' => 50, 'bottom' => 50, 'left' => 50, 'unit' => '%' ),
				'selectors'  => array( '{{WRAPPER}} .hstc-arrow' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();

		/* ---------- Dots ---------- */
		$this->start_controls_section(
			'section_style_dots',
			array(
				'label'     => __( 'Dots', 'hs-team-carousel' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'show_dots' => 'yes' ),
			)
		);

		$this->add_control(
			'dot_color',
			array(
				'label'     => __( 'Dot Color', 'hs-team-carousel' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#cdd3e3',
				'selectors' => array( '{{WRAPPER}} .swiper-pagination-bullet' => 'background: {{VALUE}}; opacity: 1;' ),
			)
		);

		$this->add_control(
			'dot_active_color',
			array(
				'label'     => __( 'Active Dot Color', 'hs-team-carousel' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#0f1f4a',
				'selectors' => array( '{{WRAPPER}} .swiper-pagination-bullet-active' => 'background: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'dot_size',
			array(
				'label'      => __( 'Dot Size', 'hs-team-carousel' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 4, 'max' => 30 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 10 ),
				'selectors'  => array( '{{WRAPPER}} .swiper-pagination-bullet' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();
	}

	/* ===========================================================
	 * HELPERS
	 * =========================================================== */

	private function get_team_member_options() {
		$options = array();
		$query   = new WP_Query(
			array(
				'post_type'      => HSTC_CPT,
				'posts_per_page' => -1,
				'orderby'        => 'menu_order title',
				'order'          => 'ASC',
				'post_status'    => 'publish',
				'no_found_rows'  => true,
			)
		);
		foreach ( $query->posts as $p ) {
			$sub = get_post_meta( $p->ID, '_hstc_subtitle', true );
			$label = $p->post_title . ( $sub ? ' — ' . $sub : '' );
			$options[ $p->ID ] = $label;
		}
		wp_reset_postdata();
		return $options;
	}

	private function get_image_sizes_options() {
		$sizes = get_intermediate_image_sizes();
		$out   = array();
		foreach ( $sizes as $s ) {
			$out[ $s ] = ucwords( str_replace( array( '_', '-' ), ' ', $s ) );
		}
		$out['full'] = __( 'Full Size', 'hs-team-carousel' );
		if ( ! isset( $out['medium_large'] ) ) {
			$out['medium_large'] = __( 'Medium Large', 'hs-team-carousel' );
		}
		return $out;
	}

	/**
	 * Resolve the items to display from settings.
	 */
	private function resolve_carousel_items( array $settings ) {
		$items = array();

		if ( 'manual' === $settings['items_source'] ) {
			if ( empty( $settings['manual_items'] ) ) {
				return array();
			}
			foreach ( $settings['manual_items'] as $idx => $row ) {
				$image_data = isset( $row['item_image'] ) ? $row['item_image'] : array();
				$btn_url    = isset( $row['item_button_url']['url'] ) ? $row['item_button_url']['url'] : '';
				$items[] = array(
					'id'          => 'manual_' . $idx,
					'name'        => isset( $row['item_title'] ) ? $row['item_title'] : '',
					'subtitle'    => isset( $row['item_subtitle'] ) ? $row['item_subtitle'] : '',
					'role'        => '',
					'bio'         => isset( $row['item_text'] ) ? wpautop( $row['item_text'] ) : '',
					'image_url'   => isset( $image_data['url'] ) ? $image_data['url'] : '',
					'image_id'    => isset( $image_data['id'] ) ? (int) $image_data['id'] : 0,
					'button_url'  => $btn_url,
					'button_text' => isset( $row['item_button_text'] ) ? $row['item_button_text'] : '',
					'button_external' => ! empty( $row['item_button_url']['is_external'] ),
					'button_nofollow' => ! empty( $row['item_button_url']['nofollow'] ),
					'email'     => isset( $row['item_email'] ) ? $row['item_email'] : '',
					'facebook'  => isset( $row['item_facebook']['url'] ) ? $row['item_facebook']['url'] : '',
					'twitter'   => isset( $row['item_twitter']['url'] ) ? $row['item_twitter']['url'] : '',
					'linkedin'  => isset( $row['item_linkedin']['url'] ) ? $row['item_linkedin']['url'] : '',
					'instagram' => isset( $row['item_instagram']['url'] ) ? $row['item_instagram']['url'] : '',
					'youtube'   => '',
					'tiktok'    => '',
					'phone'     => '',
					'website'   => '',
				);
			}
			return $items;
		}

		// Saved Team Members.
		// Build the ID list. Prefer the new draggable repeater; fall back to the
		// legacy SELECT2 field for widgets saved with previous versions.
		$ids = array();
		if ( ! empty( $settings['members_list'] ) && is_array( $settings['members_list'] ) ) {
			foreach ( $settings['members_list'] as $row ) {
				if ( ! empty( $row['member_id'] ) ) {
					$ids[] = (int) $row['member_id'];
				}
			}
		}
		if ( empty( $ids ) && ! empty( $settings['selected_members'] ) ) {
			$ids = array_map( 'intval', (array) $settings['selected_members'] );
		}
		$ids = array_filter( array_unique( $ids ) );

		if ( empty( $ids ) ) {
			return array();
		}

		$args = array(
			'post_type'      => HSTC_CPT,
			'post__in'       => $ids,
			'posts_per_page' => -1,
			'no_found_rows'  => true,
			'post_status'    => 'publish',
		);

		$order_by = isset( $settings['order_by'] ) ? $settings['order_by'] : 'manual';
		switch ( $order_by ) {
			case 'menu_order':
				$args['orderby'] = 'menu_order title';
				$args['order']   = 'ASC';
				break;
			case 'date':
				$args['orderby'] = 'date';
				$args['order']   = 'DESC';
				break;
			case 'title':
				$args['orderby'] = 'title';
				$args['order']   = 'ASC';
				break;
			case 'rand':
				$args['orderby'] = 'rand';
				break;
			case 'manual':
			case 'selection': // legacy alias
			default:
				$args['orderby'] = 'post__in';
		}

		$q = new WP_Query( $args );

		// WP_Query with orderby=post__in honors the array order, but we re-sort
		// in PHP just to be safe (some hosts ignore the FIELD() clause).
		$found_posts = $q->posts;
		if ( 'manual' === $order_by || 'selection' === $order_by ) {
			$by_id = array();
			foreach ( $found_posts as $p ) {
				$by_id[ $p->ID ] = $p;
			}
			$found_posts = array();
			foreach ( $ids as $id ) {
				if ( isset( $by_id[ $id ] ) ) {
					$found_posts[] = $by_id[ $id ];
				}
			}
		}

		foreach ( $found_posts as $post ) {
			$data = HSTC_Meta_Class::get_member_data( $post->ID );
			if ( $data ) {
				$items[] = $data;
			}
		}
		wp_reset_postdata();

		if ( ! empty( $settings['random_order'] ) && 'yes' === $settings['random_order'] ) {
			shuffle( $items );
		}

		return $items;
	}

	/* ===========================================================
	 * RENDER
	 * =========================================================== */
	protected function render() {
		$settings = $this->get_settings_for_display();
		$items    = $this->resolve_carousel_items( $settings );

		if ( 'yes' === ( isset( $settings['debug_data'] ) ? $settings['debug_data'] : '' ) && current_user_can( 'manage_options' ) ) {
			echo '<pre style="background:#111;color:#0f0;padding:12px;overflow:auto;max-height:400px;font-size:11px;">';
			echo esc_html( wp_json_encode( $items, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) );
			echo '</pre>';
		}

		if ( empty( $items ) ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<div class="hstc-empty">' . esc_html__( 'No team members selected. Pick some in the Source section, or add a few in Team Members → All Team Members.', 'hs-team-carousel' ) . '</div>';
			}
			return;
		}

		$widget_id = 'hstc-' . $this->get_id();
		$shape     = isset( $settings['image_shape'] ) ? $settings['image_shape'] : 'circle';
		$arrow_pos = isset( $settings['arrow_position'] ) ? $settings['arrow_position'] : 'outside';
		$image_sz  = isset( $settings['image_size'] ) ? $settings['image_size'] : 'medium_large';
		$default_btn_text = isset( $settings['button_text'] ) ? $settings['button_text'] : __( 'Read More', 'hs-team-carousel' );

		$swiper_config = array(
			'slidesPerView'  => isset( $settings['slides_per_view'] ) ? max( 1, (int) $settings['slides_per_view'] ) : 5,
			'slidesPerViewTablet' => isset( $settings['slides_per_view_tablet'] ) ? max( 1, (int) $settings['slides_per_view_tablet'] ) : 3,
			'slidesPerViewMobile' => isset( $settings['slides_per_view_mobile'] ) ? max( 1, (int) $settings['slides_per_view_mobile'] ) : 1,
			'spaceBetween'   => isset( $settings['space_between'] ) ? (int) $settings['space_between'] : 15,
			'speed'          => isset( $settings['speed'] ) ? (int) $settings['speed'] : 1000,
			'loop'           => 'yes' === ( isset( $settings['loop'] ) ? $settings['loop'] : '' ),
			'autoplay'       => 'yes' === ( isset( $settings['autoplay'] ) ? $settings['autoplay'] : '' ),
			'autoplayDelay'  => isset( $settings['autoplay_delay'] ) ? (int) $settings['autoplay_delay'] : 4000,
			'pauseOnHover'   => 'yes' === ( isset( $settings['pause_on_hover'] ) ? $settings['pause_on_hover'] : '' ),
			'centeredSlides' => 'yes' === ( isset( $settings['centered_slides'] ) ? $settings['centered_slides'] : '' ),
			'mouseDrag'      => 'yes' === ( isset( $settings['mouse_drag'] ) ? $settings['mouse_drag'] : 'yes' ),
			'autoHeight'     => 'yes' === ( isset( $settings['auto_height'] ) ? $settings['auto_height'] : '' ),
			'showArrows'     => 'yes' === ( isset( $settings['show_arrows'] ) ? $settings['show_arrows'] : 'yes' ),
			'showDots'       => 'yes' === ( isset( $settings['show_dots'] ) ? $settings['show_dots'] : '' ),
			'carouselId'     => isset( $settings['carousel_id'] ) ? sanitize_html_class( $settings['carousel_id'] ) : '',
			'controllerFor'  => isset( $settings['controller_for'] ) ? sanitize_html_class( $settings['controller_for'] ) : '',
		);

		$wrapper_classes = array(
			'hstc-team-carousel',
			'hstc-arrows-' . $arrow_pos,
			'hstc-shape-' . $shape,
		);

		$this->add_render_attribute(
			'wrapper',
			array(
				'id'             => $widget_id,
				'class'          => implode( ' ', $wrapper_classes ),
				'data-config'    => wp_json_encode( $swiper_config ),
				'data-widget-id' => $widget_id,
			)
		);
		?>
		<div <?php echo $this->get_render_attribute_string( 'wrapper' ); ?>>
			<div class="hstc-swiper swiper">
				<div class="swiper-wrapper">
					<?php foreach ( $items as $item ) : ?>
						<div class="swiper-slide">
							<?php $this->render_card( $item, $settings, $image_sz, $default_btn_text ); ?>
						</div>
					<?php endforeach; ?>
				</div>

				<?php if ( $swiper_config['showDots'] ) : ?>
					<div class="swiper-pagination hstc-dots"></div>
				<?php endif; ?>
			</div>

			<?php if ( $swiper_config['showArrows'] ) : ?>
				<button type="button" class="hstc-arrow hstc-arrow-prev" aria-label="<?php esc_attr_e( 'Previous', 'hs-team-carousel' ); ?>">
					<?php \Elementor\Icons_Manager::render_icon( $settings['left_arrow_icon'], array( 'aria-hidden' => 'true' ) ); ?>
				</button>
				<button type="button" class="hstc-arrow hstc-arrow-next" aria-label="<?php esc_attr_e( 'Next', 'hs-team-carousel' ); ?>">
					<?php \Elementor\Icons_Manager::render_icon( $settings['right_arrow_icon'], array( 'aria-hidden' => 'true' ) ); ?>
				</button>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Render one card.
	 */
	private function render_card( $item, $settings, $image_size, $default_btn_text ) {
		$show_image    = 'yes' === ( isset( $settings['show_image'] ) ? $settings['show_image'] : 'yes' );
		$show_title    = 'yes' === ( isset( $settings['show_title'] ) ? $settings['show_title'] : 'yes' );
		$show_subtitle = 'yes' === ( isset( $settings['show_subtitle'] ) ? $settings['show_subtitle'] : 'yes' );
		$show_role     = 'yes' === ( isset( $settings['show_role'] ) ? $settings['show_role'] : '' );
		$show_text     = 'yes' === ( isset( $settings['show_text'] ) ? $settings['show_text'] : 'yes' );
		$show_button   = 'yes' === ( isset( $settings['show_button'] ) ? $settings['show_button'] : '' );
		$show_socials  = 'yes' === ( isset( $settings['show_socials'] ) ? $settings['show_socials'] : '' );
		$title_tag     = isset( $settings['title_tag'] ) ? \Elementor\Utils::validate_html_tag( $settings['title_tag'] ) : 'h3';

		$btn_text = ! empty( $item['button_text'] ) ? $item['button_text'] : $default_btn_text;
		?>
		<article class="hstc-card">
			<?php if ( $show_image ) : ?>
				<div class="hstc-image">
					<?php
					if ( ! empty( $item['image_id'] ) ) {
						echo wp_get_attachment_image( (int) $item['image_id'], $image_size, false, array( 'class' => 'hstc-img', 'loading' => 'lazy', 'alt' => esc_attr( $item['name'] ) ) );
					} elseif ( ! empty( $item['image_url'] ) ) {
						printf(
							'<img class="hstc-img" src="%1$s" alt="%2$s" loading="lazy" />',
							esc_url( $item['image_url'] ),
							esc_attr( $item['name'] )
						);
					} else {
						echo '<span class="hstc-img hstc-img-placeholder" aria-hidden="true"></span>';
					}
					?>
				</div>
			<?php endif; ?>

			<?php if ( $show_title && ! empty( $item['name'] ) ) : ?>
				<<?php echo esc_attr( $title_tag ); ?> class="hstc-title"><?php echo esc_html( $item['name'] ); ?></<?php echo esc_attr( $title_tag ); ?>>
			<?php endif; ?>

			<?php if ( $show_subtitle && ! empty( $item['subtitle'] ) ) : ?>
				<div class="hstc-subtitle"><?php echo esc_html( $item['subtitle'] ); ?></div>
			<?php endif; ?>

			<?php if ( $show_role && ! empty( $item['role'] ) ) : ?>
				<div class="hstc-role"><?php echo esc_html( $item['role'] ); ?></div>
			<?php endif; ?>

			<?php if ( $show_text && ! empty( $item['bio'] ) ) : ?>
				<div class="hstc-text"><?php echo wp_kses_post( $item['bio'] ); ?></div>
			<?php endif; ?>

			<?php if ( $show_socials ) : ?>
				<?php $this->render_socials( $item ); ?>
			<?php endif; ?>

			<?php if ( $show_button && ! empty( $item['button_url'] ) ) :
				$external = ! empty( $item['button_external'] ) ? ' target="_blank"' : '';
				$rel      = ! empty( $item['button_nofollow'] ) ? ' rel="nofollow"' : '';
				?>
				<a class="hstc-button" href="<?php echo esc_url( $item['button_url'] ); ?>"<?php echo $external . $rel; ?>>
					<?php echo esc_html( $btn_text ); ?>
				</a>
			<?php endif; ?>
		</article>
		<?php
	}

	private function render_socials( $item ) {
		$icons = array(
			'facebook'  => array( 'icon' => 'fab fa-facebook-f',  'label' => 'Facebook',  'href' => isset( $item['facebook'] ) ? $item['facebook'] : '' ),
			'twitter'   => array( 'icon' => 'fab fa-x-twitter',   'label' => 'X / Twitter','href' => isset( $item['twitter'] ) ? $item['twitter'] : '' ),
			'linkedin'  => array( 'icon' => 'fab fa-linkedin-in', 'label' => 'LinkedIn',  'href' => isset( $item['linkedin'] ) ? $item['linkedin'] : '' ),
			'instagram' => array( 'icon' => 'fab fa-instagram',   'label' => 'Instagram', 'href' => isset( $item['instagram'] ) ? $item['instagram'] : '' ),
			'youtube'   => array( 'icon' => 'fab fa-youtube',     'label' => 'YouTube',   'href' => isset( $item['youtube'] ) ? $item['youtube'] : '' ),
			'tiktok'    => array( 'icon' => 'fab fa-tiktok',      'label' => 'TikTok',    'href' => isset( $item['tiktok'] ) ? $item['tiktok'] : '' ),
			'website'   => array( 'icon' => 'fas fa-globe',       'label' => 'Website',   'href' => isset( $item['website'] ) ? $item['website'] : '' ),
			'email'     => array( 'icon' => 'fas fa-envelope',    'label' => 'Email',     'href' => ! empty( $item['email'] ) ? 'mailto:' . $item['email'] : '' ),
			'phone'     => array( 'icon' => 'fas fa-phone',       'label' => 'Phone',     'href' => ! empty( $item['phone'] ) ? 'tel:' . preg_replace( '/[^0-9+]/', '', $item['phone'] ) : '' ),
		);

		$icons = array_filter( $icons, function( $i ) { return ! empty( $i['href'] ); } );
		if ( empty( $icons ) ) {
			return;
		}
		echo '<div class="hstc-social">';
		foreach ( $icons as $key => $i ) {
			$external = ( in_array( $key, array( 'email', 'phone' ), true ) ) ? '' : ' target="_blank" rel="noopener noreferrer"';
			printf(
				'<a href="%1$s" aria-label="%2$s"%3$s><i class="%4$s" aria-hidden="true"></i></a>',
				esc_url( $i['href'] ),
				esc_attr( $i['label'] ),
				$external,
				esc_attr( $i['icon'] )
			);
		}
		echo '</div>';
	}
}
