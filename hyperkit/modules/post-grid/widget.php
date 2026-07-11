<?php
/**
 * HyperKit Post Grid Widget — unified post grid + filter tabs + pagination.
 *
 * @package HyperKit\Modules\PostGrid
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;
use Elementor\Repeater;
use Elementor\Group_Control_Background;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Image_Size;
use Elementor\Group_Control_Typography;

class HK_Post_Grid_Widget extends HK_Widget_Base {

	public function get_name() {
		return 'hk_post_grid';
	}

	public function get_title() {
		return __( 'Post Grid', 'hyperkit' );
	}

	public function get_icon() {
		return 'hk-widget-icon hk-widget-icon--grid';
	}

	public function get_keywords() {
		return array( 'posts', 'grid', 'archive', 'filter', 'tabs', 'pagination', 'load more', 'hyperkit' );
	}

	public function get_script_depends() {
		return array( HK_Module_PostGrid::HANDLE_JS );
	}

	public function get_style_depends() {
		return array( HK_Module_PostGrid::HANDLE_CSS );
	}

	protected function register_controls() {
		try {
			$this->register_content_query();
			$this->register_content_layout();
			$this->register_content_card();
			$this->register_content_tabs();
			$this->register_content_pagination();
			$this->register_content_empty();

			$this->register_style_card();
			$this->register_style_image();
			$this->register_style_overlay();
			$this->register_style_title();
			$this->register_style_excerpt();
			$this->register_style_meta();
			$this->register_style_button();
			$this->register_style_tabs();
			$this->register_style_pagination();
			$this->register_style_empty();
		} catch ( \Throwable $e ) {
			// Log and continue — better to register a partial widget than to
			// crash the whole editor with a fatal here.
			if ( function_exists( 'error_log' ) ) {
				error_log( 'HyperKit Post Grid register_controls error: ' . $e->getMessage() );
			}
		}
	}

	/* =====================================================================
	 * CONTENT — Query
	 * ===================================================================== */
	private function register_content_query() {
		$this->start_controls_section( 'section_query', array(
			'label' => __( 'Query', 'hyperkit' ),
			'tab'   => Controls_Manager::TAB_CONTENT,
		) );

		$this->add_control( 'source', array(
			'label'   => __( 'Source', 'hyperkit' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'custom',
			'options' => array(
				'custom'  => __( 'Custom Query', 'hyperkit' ),
				'current' => __( 'Current Page Query (archive/search)', 'hyperkit' ),
			),
			'description' => __( 'Use Current Page Query on archive templates so the grid honors the page\'s built-in query.', 'hyperkit' ),
		) );

		$this->add_control( 'post_types', array(
			'label'    => __( 'Post types', 'hyperkit' ),
			'type'     => Controls_Manager::SELECT2,
			'multiple' => true,
			'default'  => array( 'post' ),
			'options'  => $this->get_post_type_options(),
			'condition'=> array( 'source' => 'custom' ),
		) );

		$this->add_control( 'taxonomy', array(
			'label'   => __( 'Taxonomy (for filter tabs and term filtering)', 'hyperkit' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'category',
			'options' => $this->get_taxonomy_options(),
		) );

		$this->add_control( 'include_terms', array(
			'label'       => __( 'Include extra terms', 'hyperkit' ),
			'type'        => Controls_Manager::TEXT,
			'placeholder' => __( 'comma-separated IDs or slugs', 'hyperkit' ),
			'description' => __( 'Adds posts from these terms IN ADDITION to whatever the source already includes. On a category archive (Source = Current Page Query), the archive\'s own posts plus posts in these terms will appear (OR-combined). With Source = Custom Query, restricts the query to these terms.', 'hyperkit' ),
		) );

		$this->add_control( 'exclude_terms', array(
			'label'       => __( 'Exclude terms', 'hyperkit' ),
			'type'        => Controls_Manager::TEXT,
			'placeholder' => __( 'comma-separated IDs or slugs', 'hyperkit' ),
			'description' => __( 'Hides posts in these terms from the result set, regardless of source.', 'hyperkit' ),
		) );

		$this->add_control( 'per_page', array(
			'label'   => __( 'Posts per page', 'hyperkit' ),
			'type'    => Controls_Manager::NUMBER,
			'default' => 9,
			'min'     => 1,
			'max'     => 100,
		) );

		$this->add_control( 'orderby', array(
			'label'   => __( 'Order by', 'hyperkit' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'date',
			'options' => array(
				'date'           => __( 'Date', 'hyperkit' ),
				'modified'       => __( 'Date modified', 'hyperkit' ),
				'title'          => __( 'Title', 'hyperkit' ),
				'menu_order'     => __( 'Menu order', 'hyperkit' ),
				'rand'           => __( 'Random', 'hyperkit' ),
				'comment_count'  => __( 'Comment count', 'hyperkit' ),
			),
		) );

		$this->add_control( 'order', array(
			'label'   => __( 'Order direction', 'hyperkit' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'DESC',
			'options' => array(
				'DESC' => __( 'Descending', 'hyperkit' ),
				'ASC'  => __( 'Ascending', 'hyperkit' ),
			),
			'condition' => array( 'orderby!' => 'rand' ),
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

		$this->add_control( 'layout', array(
			'label'   => __( 'Card style', 'hyperkit' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'under',
			'options' => array(
				'under'   => __( 'Image on top, text below', 'hyperkit' ),
				'overlay' => __( 'Text overlay on image', 'hyperkit' ),
			),
		) );

		$this->add_responsive_control( 'columns', array(
			'label'          => __( 'Columns', 'hyperkit' ),
			'type'           => Controls_Manager::NUMBER,
			'min'            => 1,
			'max'            => 6,
			'default'        => 3,
			'tablet_default' => 2,
			'mobile_default' => 1,
			'selectors'      => array(
				'{{WRAPPER}} .hk-pg-grid' => 'grid-template-columns: repeat({{VALUE}}, minmax(0, 1fr));',
			),
		) );

		$this->add_responsive_control( 'gap', array(
			'label'      => __( 'Grid gap', 'hyperkit' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => array( 'px' ),
			'range'      => array( 'px' => array( 'min' => 0, 'max' => 100 ) ),
			'default'    => array( 'unit' => 'px', 'size' => 30 ),
			'selectors'  => array(
				'{{WRAPPER}} .hk-pg-grid' => 'gap: {{SIZE}}{{UNIT}};',
			),
		) );

		$this->end_controls_section();
	}

	/* =====================================================================
	 * CONTENT — Card content
	 * ===================================================================== */
	private function register_content_card() {
		$this->start_controls_section( 'section_card', array(
			'label' => __( 'Card content', 'hyperkit' ),
			'tab'   => Controls_Manager::TAB_CONTENT,
		) );

		$this->add_control( 'show_image', array(
			'label'        => __( 'Show image', 'hyperkit' ),
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => 'yes',
		) );

		$this->add_group_control( Group_Control_Image_Size::get_type(), array(
			'name'      => 'image_size',
			'default'   => 'medium_large',
			'condition' => array( 'show_image' => 'yes' ),
		) );

		$this->add_control( 'fallback_image', array(
			'label'       => __( 'Fallback image', 'hyperkit' ),
			'type'        => Controls_Manager::MEDIA,
			'description' => __( 'Used when a post has no featured image.', 'hyperkit' ),
			'condition'   => array( 'show_image' => 'yes' ),
		) );

		$this->add_control( 'show_title', array(
			'label'        => __( 'Show title', 'hyperkit' ),
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => 'yes',
			'separator'    => 'before',
		) );

		$this->add_control( 'title_tag', array(
			'label'   => __( 'Title HTML tag', 'hyperkit' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'h3',
			'options' => array( 'h1'=>'H1', 'h2'=>'H2', 'h3'=>'H3', 'h4'=>'H4', 'h5'=>'H5', 'h6'=>'H6', 'div'=>'div', 'span'=>'span' ),
			'condition' => array( 'show_title' => 'yes' ),
		) );

		$this->add_control( 'show_excerpt', array(
			'label'        => __( 'Show excerpt', 'hyperkit' ),
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => '',
			'separator'    => 'before',
		) );

		$this->add_control( 'excerpt_length', array(
			'label'     => __( 'Excerpt length (characters)', 'hyperkit' ),
			'type'      => Controls_Manager::NUMBER,
			'default'   => 100,
			'min'       => 0,
			'max'       => 500,
			'condition' => array( 'show_excerpt' => 'yes' ),
		) );

		$this->add_control( 'show_date', array(
			'label'        => __( 'Show date', 'hyperkit' ),
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => '',
			'separator'    => 'before',
		) );

		$this->add_control( 'show_author', array(
			'label'        => __( 'Show author', 'hyperkit' ),
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => '',
		) );

		$this->add_control( 'show_categories', array(
			'label'        => __( 'Show categories', 'hyperkit' ),
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => '',
		) );

		$this->add_control( 'show_tags', array(
			'label'        => __( 'Show tags', 'hyperkit' ),
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => '',
		) );

		$this->add_control( 'show_button', array(
			'label'        => __( 'Show button', 'hyperkit' ),
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => '',
			'separator'    => 'before',
		) );

		$this->add_control( 'button_text', array(
			'label'     => __( 'Button text', 'hyperkit' ),
			'type'      => Controls_Manager::TEXT,
			'default'   => __( 'Read More', 'hyperkit' ),
			'condition' => array( 'show_button' => 'yes' ),
		) );

		$this->add_control( 'link_full_card', array(
			'label'        => __( 'Whole card is clickable', 'hyperkit' ),
			'description'  => __( 'When on, the entire card links to the post.', 'hyperkit' ),
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => 'yes',
			'separator'    => 'before',
		) );

		$this->end_controls_section();
	}

	/* =====================================================================
	 * CONTENT — Filter tabs
	 * ===================================================================== */
	private function register_content_tabs() {
		$this->start_controls_section( 'section_tabs', array(
			'label' => __( 'Filter tabs', 'hyperkit' ),
			'tab'   => Controls_Manager::TAB_CONTENT,
		) );

		$this->add_control( 'enable_tabs', array(
			'label'        => __( 'Enable filter tabs', 'hyperkit' ),
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => '',
		) );

		$this->add_control( 'tabs_source', array(
			'label'   => __( 'Tab source', 'hyperkit' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'auto',
			'options' => array(
				'auto'       => __( 'Auto (use Query taxonomy above)', 'hyperkit' ),
				'categories' => __( 'Categories', 'hyperkit' ),
				'tags'       => __( 'Tags', 'hyperkit' ),
				'manual'     => __( 'Manually defined', 'hyperkit' ),
			),
			'description' => __( 'Categories/Tags pin the source regardless of the Query taxonomy. Auto follows the Query setting.', 'hyperkit' ),
			'condition' => array( 'enable_tabs' => 'yes' ),
		) );

		$this->add_control( 'tabs_show', array(
			'label'   => __( 'Show terms', 'hyperkit' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'all',
			'options' => array(
				'all'      => __( 'All terms', 'hyperkit' ),
				'children' => __( 'Children of current archive term', 'hyperkit' ),
				'specific' => __( 'Only specific terms (use Include below)', 'hyperkit' ),
			),
			'description' => __( '"Children of current archive term" works on category/tag/taxonomy archive pages — tabs become sub-terms of the term being viewed. Falls back to "All" off-archive.', 'hyperkit' ),
			'condition' => array(
				'enable_tabs' => 'yes',
				'tabs_source!' => 'manual',
			),
		) );

		// Auto-mode tuning.
		$this->add_control( 'tabs_include', array(
			'label'       => __( 'Include only these terms', 'hyperkit' ),
			'type'        => Controls_Manager::TEXT,
			'placeholder' => __( 'IDs or slugs, comma-separated', 'hyperkit' ),
			'condition'   => array(
				'enable_tabs' => 'yes',
				'tabs_source!' => 'manual',
				'tabs_show'   => 'specific',
			),
		) );

		$this->add_control( 'tabs_exclude', array(
			'label'       => __( 'Exclude these terms', 'hyperkit' ),
			'type'        => Controls_Manager::TEXT,
			'placeholder' => __( 'IDs or slugs, comma-separated', 'hyperkit' ),
			'condition'   => array(
				'enable_tabs' => 'yes',
				'tabs_source!' => 'manual',
			),
		) );

		$this->add_control( 'tabs_force_include', array(
			'label'       => __( 'Force include', 'hyperkit' ),
			'description' => __( 'Comma-separated term IDs or slugs. Adds these terms to the tab list even if they\'d normally be excluded by the show-mode (e.g. terms that aren\'t children of the current archive). Tip: hover a category in WP Admin → Posts → Categories to see its ID in the URL.', 'hyperkit' ),
			'type'        => Controls_Manager::TEXT,
			'placeholder' => __( 'e.g. 42, 661, my-slug', 'hyperkit' ),
			'condition'   => array(
				'enable_tabs'  => 'yes',
				'tabs_source!' => 'manual',
			),
		) );

		$this->add_control( 'tabs_force_exclude', array(
			'label'       => __( 'Force exclude', 'hyperkit' ),
			'description' => __( 'Comma-separated term IDs or slugs. Hides these terms from the tab list regardless of the show-mode.', 'hyperkit' ),
			'type'        => Controls_Manager::TEXT,
			'placeholder' => __( 'e.g. 42, 661, my-slug', 'hyperkit' ),
			'condition'   => array(
				'enable_tabs'  => 'yes',
				'tabs_source!' => 'manual',
			),
		) );

		$this->add_control( 'tabs_exclude_current', array(
			'label'        => __( 'Exclude current archive term', 'hyperkit' ),
			'description'  => __( 'On an archive page, hide the term being viewed from the tab list (since the page is already filtered to it).', 'hyperkit' ),
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => 'yes',
			'condition'    => array(
				'enable_tabs' => 'yes',
				'tabs_source!' => 'manual',
			),
		) );

		$this->add_control( 'tabs_hide_empty', array(
			'label'        => __( 'Hide empty terms', 'hyperkit' ),
			'description'  => __( 'Skip terms that have no posts.', 'hyperkit' ),
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => 'yes',
			'condition'    => array(
				'enable_tabs' => 'yes',
				'tabs_source!' => 'manual',
			),
		) );

		$this->add_control( 'tabs_max_terms', array(
			'label'     => __( 'Max number of terms', 'hyperkit' ),
			'type'      => Controls_Manager::NUMBER,
			'default'   => 100,
			'min'       => 1,
			'max'       => 500,
			'condition' => array(
				'enable_tabs' => 'yes',
				'tabs_source!' => 'manual',
			),
		) );

		// Manual-mode repeater.
		$repeater = new Repeater();
		$repeater->add_control( 'label', array(
			'label'       => __( 'Tab label', 'hyperkit' ),
			'type'        => Controls_Manager::TEXT,
			'label_block' => true,
			'default'     => __( 'Category', 'hyperkit' ),
		) );
		$repeater->add_control( 'term_ids', array(
			'label'       => __( 'Term IDs/slugs', 'hyperkit' ),
			'type'        => Controls_Manager::TEXT,
			'description' => __( 'One or more — comma-separated. Multiple IDs combine into a single tab that shows posts in any of them.', 'hyperkit' ),
		) );

		$this->add_control( 'tabs_manual', array(
			'label'       => __( 'Tabs', 'hyperkit' ),
			'type'        => Controls_Manager::REPEATER,
			'fields'      => $repeater->get_controls(),
			'default'     => array(),
			'title_field' => '{{{ label }}}',
			'condition'   => array( 'enable_tabs' => 'yes', 'tabs_source' => 'manual' ),
		) );

		$this->add_control( 'tabs_show_all', array(
			'label'        => __( 'Show "All" tab', 'hyperkit' ),
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => 'yes',
			'condition'    => array( 'enable_tabs' => 'yes' ),
			'separator'    => 'before',
		) );

		$this->add_control( 'tabs_all_label', array(
			'label'     => __( '"All" label', 'hyperkit' ),
			'type'      => Controls_Manager::TEXT,
			'default'   => __( 'All', 'hyperkit' ),
			'condition' => array( 'enable_tabs' => 'yes', 'tabs_show_all' => 'yes' ),
		) );

		$this->add_control( 'tabs_default_index', array(
			'label'       => __( 'Default selected tab (0-indexed)', 'hyperkit' ),
			'description' => __( '0 = first tab. With "All" enabled, 0 is the All tab.', 'hyperkit' ),
			'type'        => Controls_Manager::NUMBER,
			'default'     => 0,
			'min'         => 0,
			'max'         => 100,
			'condition'   => array( 'enable_tabs' => 'yes' ),
		) );

		$this->add_control( 'tabs_show_count', array(
			'label'        => __( 'Show post count on tabs', 'hyperkit' ),
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => '',
			'condition'    => array( 'enable_tabs' => 'yes' ),
		) );

		$this->add_responsive_control( 'tabs_align', array(
			'label'   => __( 'Tabs alignment', 'hyperkit' ),
			'type'    => Controls_Manager::CHOOSE,
			'options' => array(
				'flex-start'  => array( 'title' => __( 'Left', 'hyperkit' ),   'icon' => 'eicon-text-align-left' ),
				'center'      => array( 'title' => __( 'Center', 'hyperkit' ), 'icon' => 'eicon-text-align-center' ),
				'flex-end'    => array( 'title' => __( 'Right', 'hyperkit' ),  'icon' => 'eicon-text-align-right' ),
			),
			'default' => 'flex-start',
			'selectors' => array(
				'{{WRAPPER}} .hk-pg-tabs' => 'justify-content: {{VALUE}};',
			),
			'condition' => array( 'enable_tabs' => 'yes' ),
		) );

		$this->end_controls_section();
	}

	/* =====================================================================
	 * CONTENT — Pagination
	 * ===================================================================== */
	private function register_content_pagination() {
		$this->start_controls_section( 'section_pagination', array(
			'label' => __( 'Pagination', 'hyperkit' ),
			'tab'   => Controls_Manager::TAB_CONTENT,
		) );

		$this->add_control( 'pagination', array(
			'label'   => __( 'Pagination type', 'hyperkit' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'none',
			'options' => array(
				'none'      => __( 'None', 'hyperkit' ),
				'load_more' => __( 'Load more button', 'hyperkit' ),
				'infinite'  => __( 'Infinite scroll', 'hyperkit' ),
				'numbered'  => __( 'Numbered pages', 'hyperkit' ),
			),
		) );

		$this->add_control( 'load_more_text', array(
			'label'     => __( 'Button text', 'hyperkit' ),
			'type'      => Controls_Manager::TEXT,
			'default'   => __( 'Load more', 'hyperkit' ),
			'condition' => array( 'pagination' => 'load_more' ),
		) );

		$this->add_control( 'pagination_scroll', array(
			'label'        => __( 'Scroll to top on page change', 'hyperkit' ),
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => 'yes',
			'condition'    => array( 'pagination' => 'numbered' ),
		) );

		$this->end_controls_section();
	}

	/* =====================================================================
	 * CONTENT — Empty
	 * ===================================================================== */
	private function register_content_empty() {
		$this->start_controls_section( 'section_empty', array(
			'label' => __( 'Empty state', 'hyperkit' ),
			'tab'   => Controls_Manager::TAB_CONTENT,
		) );

		$this->add_control( 'show_empty', array(
			'label'        => __( 'Show message when no posts', 'hyperkit' ),
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => 'yes',
		) );

		$this->add_control( 'empty_message', array(
			'label'     => __( 'Empty message', 'hyperkit' ),
			'type'      => Controls_Manager::TEXT,
			'default'   => __( 'No posts found.', 'hyperkit' ),
			'condition' => array( 'show_empty' => 'yes' ),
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

		$this->add_responsive_control( 'card_padding', array(
			'label' => __( 'Body padding', 'hyperkit' ),
			'type'  => Controls_Manager::DIMENSIONS,
			'size_units' => array( 'px', 'em' ),
			'default' => array( 'unit' => 'px', 'top' => 16, 'right' => 0, 'bottom' => 0, 'left' => 0, 'isLinked' => false ),
			'selectors' => array(
				'{{WRAPPER}} .hk-pg-card-body' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		) );

		$this->add_group_control( Group_Control_Background::get_type(), array(
			'name' => 'card_bg',
			'types' => array( 'classic', 'gradient' ),
			'selector' => '{{WRAPPER}} .hk-pg-card',
		) );

		$this->add_group_control( Group_Control_Border::get_type(), array(
			'name' => 'card_border',
			'selector' => '{{WRAPPER}} .hk-pg-card',
		) );

		$this->add_responsive_control( 'card_radius', array(
			'label' => __( 'Border radius', 'hyperkit' ),
			'type'  => Controls_Manager::DIMENSIONS,
			'size_units' => array( 'px', '%' ),
			'default' => array( 'unit' => 'px', 'top' => 12, 'right' => 12, 'bottom' => 12, 'left' => 12, 'isLinked' => true ),
			'selectors' => array(
				'{{WRAPPER}} .hk-pg-card' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		) );

		$this->add_group_control( Group_Control_Box_Shadow::get_type(), array(
			'name' => 'card_shadow',
			'selector' => '{{WRAPPER}} .hk-pg-card',
		) );

		$this->add_control( 'card_hover_lift', array(
			'label'      => __( 'Hover lift (px)', 'hyperkit' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => array( 'px' ),
			'range'      => array( 'px' => array( 'min' => 0, 'max' => 30 ) ),
			'default'    => array( 'unit' => 'px', 'size' => 0 ),
			'selectors'  => array(
				'{{WRAPPER}} .hk-pg-card:hover' => 'transform: translateY(calc({{SIZE}}{{UNIT}} * -1));',
			),
		) );

		$this->end_controls_section();
	}

	/* =====================================================================
	 * STYLE — Image
	 * ===================================================================== */
	private function register_style_image() {
		$this->start_controls_section( 'section_style_image', array(
			'label' => __( 'Image', 'hyperkit' ),
			'tab'   => Controls_Manager::TAB_STYLE,
			'condition' => array( 'show_image' => 'yes' ),
		) );

		$this->add_responsive_control( 'image_aspect', array(
			'label'   => __( 'Aspect ratio', 'hyperkit' ),
			'type'    => Controls_Manager::SELECT,
			'default' => '16/9',
			'options' => array(
				'auto'   => __( 'Auto (image\'s own ratio)', 'hyperkit' ),
				'16/9'   => '16:9',
				'4/3'    => '4:3',
				'3/2'    => '3:2',
				'1/1'    => '1:1 (square)',
				'3/4'    => '3:4 (portrait)',
			),
			'selectors_dictionary' => array(
				'auto' => 'aspect-ratio: auto;',
				'16/9' => 'aspect-ratio: 16/9;',
				'4/3'  => 'aspect-ratio: 4/3;',
				'3/2'  => 'aspect-ratio: 3/2;',
				'1/1'  => 'aspect-ratio: 1/1;',
				'3/4'  => 'aspect-ratio: 3/4;',
			),
			'selectors' => array(
				'{{WRAPPER}} .hk-pg-card-image' => '{{VALUE}}',
			),
		) );

		$this->add_control( 'image_radius', array(
			'label' => __( 'Image radius', 'hyperkit' ),
			'type'  => Controls_Manager::DIMENSIONS,
			'size_units' => array( 'px', '%' ),
			'default' => array( 'unit' => 'px', 'top' => 12, 'right' => 12, 'bottom' => 12, 'left' => 12, 'isLinked' => true ),
			'selectors' => array(
				'{{WRAPPER}} .hk-pg-card-image' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		) );

		$this->add_control( 'image_hover_zoom', array(
			'label'      => __( 'Hover zoom', 'hyperkit' ),
			'type'       => Controls_Manager::SLIDER,
			'range'      => array( '' => array( 'min' => 1, 'max' => 1.4, 'step' => 0.01 ) ),
			'default'    => array( 'size' => 1.05 ),
			'selectors'  => array(
				'{{WRAPPER}} .hk-pg-card:hover .hk-pg-card-img' => 'transform: scale({{SIZE}});',
			),
		) );

		$this->end_controls_section();
	}

	/* =====================================================================
	 * STYLE — Overlay (only for layout=overlay)
	 * ===================================================================== */
	private function register_style_overlay() {
		$this->start_controls_section( 'section_style_overlay', array(
			'label' => __( 'Overlay', 'hyperkit' ),
			'tab'   => Controls_Manager::TAB_STYLE,
			'condition' => array( 'layout' => 'overlay' ),
		) );

		$this->start_controls_tabs( 'overlay_tabs' );

		$this->start_controls_tab( 'overlay_tab_normal', array( 'label' => __( 'Normal', 'hyperkit' ) ) );
		$this->add_group_control( Group_Control_Background::get_type(), array(
			'name' => 'overlay_bg',
			'types' => array( 'classic', 'gradient' ),
			'selector' => '{{WRAPPER}} .hk-pg-card--overlay::before',
			'fields_options' => array(
				'background' => array( 'default' => 'classic' ),
				'color'      => array( 'default' => 'rgba(15,23,42,0.45)' ),
			),
		) );
		$this->end_controls_tab();

		$this->start_controls_tab( 'overlay_tab_hover', array( 'label' => __( 'Hover', 'hyperkit' ) ) );
		$this->add_group_control( Group_Control_Background::get_type(), array(
			'name' => 'overlay_bg_hover',
			'types' => array( 'classic', 'gradient' ),
			'selector' => '{{WRAPPER}} .hk-pg-card--overlay:hover::before',
			'fields_options' => array(
				'background' => array( 'default' => 'classic' ),
				'color'      => array( 'default' => 'rgba(15,23,42,0.7)' ),
			),
		) );
		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_responsive_control( 'overlay_align', array(
			'label'     => __( 'Body alignment', 'hyperkit' ),
			'type'      => Controls_Manager::CHOOSE,
			'options'   => array(
				'flex-start' => array( 'title' => __( 'Top', 'hyperkit' ),    'icon' => 'eicon-v-align-top' ),
				'center'     => array( 'title' => __( 'Middle', 'hyperkit' ), 'icon' => 'eicon-v-align-middle' ),
				'flex-end'   => array( 'title' => __( 'Bottom', 'hyperkit' ), 'icon' => 'eicon-v-align-bottom' ),
			),
			'default'   => 'flex-end',
			'selectors' => array(
				'{{WRAPPER}} .hk-pg-card--overlay' => 'justify-content: {{VALUE}};',
			),
		) );

		$this->end_controls_section();
	}

	/* =====================================================================
	 * STYLE — Title
	 * ===================================================================== */
	private function register_style_title() {
		$this->start_controls_section( 'section_style_title', array(
			'label' => __( 'Title', 'hyperkit' ),
			'tab'   => Controls_Manager::TAB_STYLE,
			'condition' => array( 'show_title' => 'yes' ),
		) );

		$this->add_group_control( Group_Control_Typography::get_type(), array(
			'name' => 'title_typography',
			'selector' => '{{WRAPPER}} .hk-pg-card-title',
		) );

		$this->add_control( 'title_color', array(
			'label' => __( 'Color', 'hyperkit' ),
			'type'  => Controls_Manager::COLOR,
			'selectors' => array(
				'{{WRAPPER}} .hk-pg-card-title, {{WRAPPER}} .hk-pg-card-title a' => 'color: {{VALUE}};',
			),
		) );

		$this->add_control( 'title_color_hover', array(
			'label' => __( 'Color on hover', 'hyperkit' ),
			'type'  => Controls_Manager::COLOR,
			'selectors' => array(
				'{{WRAPPER}} .hk-pg-card:hover .hk-pg-card-title, {{WRAPPER}} .hk-pg-card:hover .hk-pg-card-title a' => 'color: {{VALUE}};',
			),
		) );

		$this->add_responsive_control( 'title_align', array(
			'label' => __( 'Alignment', 'hyperkit' ),
			'type'  => Controls_Manager::CHOOSE,
			'options' => array(
				'left'   => array( 'title' => __( 'Left', 'hyperkit' ),   'icon' => 'eicon-text-align-left' ),
				'center' => array( 'title' => __( 'Center', 'hyperkit' ), 'icon' => 'eicon-text-align-center' ),
				'right'  => array( 'title' => __( 'Right', 'hyperkit' ),  'icon' => 'eicon-text-align-right' ),
			),
			'selectors' => array(
				'{{WRAPPER}} .hk-pg-card-title' => 'text-align: {{VALUE}};',
			),
		) );

		$this->add_responsive_control( 'title_margin', array(
			'label' => __( 'Spacing below', 'hyperkit' ),
			'type'  => Controls_Manager::SLIDER,
			'size_units' => array( 'px', 'em' ),
			'range' => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
			'default' => array( 'unit' => 'px', 'size' => 8 ),
			'selectors' => array(
				'{{WRAPPER}} .hk-pg-card-title' => 'margin: 0 0 {{SIZE}}{{UNIT}};',
			),
		) );

		$this->end_controls_section();
	}

	/* =====================================================================
	 * STYLE — Excerpt
	 * ===================================================================== */
	private function register_style_excerpt() {
		$this->start_controls_section( 'section_style_excerpt', array(
			'label' => __( 'Excerpt', 'hyperkit' ),
			'tab'   => Controls_Manager::TAB_STYLE,
			'condition' => array( 'show_excerpt' => 'yes' ),
		) );

		$this->add_group_control( Group_Control_Typography::get_type(), array(
			'name' => 'excerpt_typography',
			'selector' => '{{WRAPPER}} .hk-pg-card-excerpt',
		) );

		$this->add_control( 'excerpt_color', array(
			'label' => __( 'Color', 'hyperkit' ),
			'type'  => Controls_Manager::COLOR,
			'selectors' => array(
				'{{WRAPPER}} .hk-pg-card-excerpt' => 'color: {{VALUE}};',
			),
		) );

		$this->add_responsive_control( 'excerpt_margin', array(
			'label' => __( 'Spacing below', 'hyperkit' ),
			'type'  => Controls_Manager::SLIDER,
			'size_units' => array( 'px', 'em' ),
			'range' => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
			'default' => array( 'unit' => 'px', 'size' => 16 ),
			'selectors' => array(
				'{{WRAPPER}} .hk-pg-card-excerpt' => 'margin: 0 0 {{SIZE}}{{UNIT}};',
			),
		) );

		$this->end_controls_section();
	}

	/* =====================================================================
	 * STYLE — Meta (date / categories / author / tags)
	 * ===================================================================== */
	private function register_style_meta() {
		$this->start_controls_section( 'section_style_meta', array(
			'label' => __( 'Meta (date, categories, author)', 'hyperkit' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		) );

		$this->add_group_control( Group_Control_Typography::get_type(), array(
			'name' => 'meta_typography',
			'selector' => '{{WRAPPER}} .hk-pg-card-meta',
		) );

		$this->add_control( 'meta_color', array(
			'label' => __( 'Color', 'hyperkit' ),
			'type'  => Controls_Manager::COLOR,
			'selectors' => array(
				'{{WRAPPER}} .hk-pg-card-meta, {{WRAPPER}} .hk-pg-card-meta a' => 'color: {{VALUE}};',
			),
		) );

		$this->add_control( 'meta_gap', array(
			'label' => __( 'Gap between items', 'hyperkit' ),
			'type'  => Controls_Manager::SLIDER,
			'size_units' => array( 'px', 'em' ),
			'range' => array( 'px' => array( 'min' => 0, 'max' => 30 ) ),
			'default' => array( 'unit' => 'px', 'size' => 12 ),
			'selectors' => array(
				'{{WRAPPER}} .hk-pg-card-meta' => 'gap: {{SIZE}}{{UNIT}};',
			),
		) );

		$this->add_responsive_control( 'meta_margin', array(
			'label' => __( 'Spacing below', 'hyperkit' ),
			'type'  => Controls_Manager::SLIDER,
			'size_units' => array( 'px', 'em' ),
			'range' => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
			'default' => array( 'unit' => 'px', 'size' => 8 ),
			'selectors' => array(
				'{{WRAPPER}} .hk-pg-card-meta' => 'margin: 0 0 {{SIZE}}{{UNIT}};',
			),
		) );

		$this->end_controls_section();
	}

	/* =====================================================================
	 * STYLE — Button
	 * ===================================================================== */
	private function register_style_button() {
		$this->start_controls_section( 'section_style_button', array(
			'label' => __( 'Button', 'hyperkit' ),
			'tab'   => Controls_Manager::TAB_STYLE,
			'condition' => array( 'show_button' => 'yes' ),
		) );

		$this->add_group_control( Group_Control_Typography::get_type(), array(
			'name' => 'button_typography',
			'selector' => '{{WRAPPER}} .hk-pg-card-button',
		) );

		$this->add_responsive_control( 'button_padding', array(
			'label' => __( 'Padding', 'hyperkit' ),
			'type'  => Controls_Manager::DIMENSIONS,
			'size_units' => array( 'px', 'em' ),
			'default' => array( 'unit' => 'px', 'top' => 10, 'right' => 20, 'bottom' => 10, 'left' => 20, 'isLinked' => false ),
			'selectors' => array(
				'{{WRAPPER}} .hk-pg-card-button' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		) );

		$this->add_control( 'button_radius', array(
			'label' => __( 'Border radius', 'hyperkit' ),
			'type'  => Controls_Manager::DIMENSIONS,
			'size_units' => array( 'px', '%' ),
			'default' => array( 'unit' => 'px', 'top' => 4, 'right' => 4, 'bottom' => 4, 'left' => 4, 'isLinked' => true ),
			'selectors' => array(
				'{{WRAPPER}} .hk-pg-card-button' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		) );

		$this->start_controls_tabs( 'button_tabs' );

		$this->start_controls_tab( 'button_normal', array( 'label' => __( 'Normal', 'hyperkit' ) ) );
		$this->add_control( 'button_color', array(
			'label' => __( 'Text color', 'hyperkit' ), 'type' => Controls_Manager::COLOR,
			'default' => '#0f172a',
			'selectors' => array( '{{WRAPPER}} .hk-pg-card-button' => 'color: {{VALUE}};' ),
		) );
		$this->add_control( 'button_bg', array(
			'label' => __( 'Background', 'hyperkit' ), 'type' => Controls_Manager::COLOR,
			'default' => '#ffffff',
			'selectors' => array( '{{WRAPPER}} .hk-pg-card-button' => 'background-color: {{VALUE}};' ),
		) );
		$this->add_group_control( Group_Control_Border::get_type(), array(
			'name' => 'button_border',
			'selector' => '{{WRAPPER}} .hk-pg-card-button',
		) );
		$this->end_controls_tab();

		$this->start_controls_tab( 'button_hover', array( 'label' => __( 'Hover', 'hyperkit' ) ) );
		$this->add_control( 'button_color_hover', array(
			'label' => __( 'Text color', 'hyperkit' ), 'type' => Controls_Manager::COLOR,
			'default' => '#ffffff',
			'selectors' => array( '{{WRAPPER}} .hk-pg-card-button:hover' => 'color: {{VALUE}};' ),
		) );
		$this->add_control( 'button_bg_hover', array(
			'label' => __( 'Background', 'hyperkit' ), 'type' => Controls_Manager::COLOR,
			'default' => '#0f172a',
			'selectors' => array( '{{WRAPPER}} .hk-pg-card-button:hover' => 'background-color: {{VALUE}};' ),
		) );
		$this->add_control( 'button_border_color_hover', array(
			'label' => __( 'Border color', 'hyperkit' ), 'type' => Controls_Manager::COLOR,
			'selectors' => array( '{{WRAPPER}} .hk-pg-card-button:hover' => 'border-color: {{VALUE}};' ),
		) );
		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->end_controls_section();
	}

	/* =====================================================================
	 * STYLE — Filter Tabs
	 * ===================================================================== */
	private function register_style_tabs() {
		$this->start_controls_section( 'section_style_tabs', array(
			'label' => __( 'Filter tabs', 'hyperkit' ),
			'tab'   => Controls_Manager::TAB_STYLE,
			'condition' => array( 'enable_tabs' => 'yes' ),
		) );

		$this->add_group_control( Group_Control_Typography::get_type(), array(
			'name' => 'tab_typography',
			'selector' => '{{WRAPPER}} .hk-pg-tab',
		) );

		$this->add_responsive_control( 'tab_padding', array(
			'label' => __( 'Padding', 'hyperkit' ),
			'type'  => Controls_Manager::DIMENSIONS,
			'size_units' => array( 'px', 'em' ),
			'default' => array( 'unit' => 'px', 'top' => 8, 'right' => 16, 'bottom' => 8, 'left' => 16, 'isLinked' => false ),
			'selectors' => array(
				'{{WRAPPER}} .hk-pg-tab' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		) );

		$this->add_control( 'tab_radius', array(
			'label' => __( 'Border radius', 'hyperkit' ),
			'type'  => Controls_Manager::DIMENSIONS,
			'size_units' => array( 'px', '%' ),
			'default' => array( 'unit' => 'px', 'top' => 999, 'right' => 999, 'bottom' => 999, 'left' => 999, 'isLinked' => true ),
			'selectors' => array(
				'{{WRAPPER}} .hk-pg-tab' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		) );

		$this->add_responsive_control( 'tab_gap', array(
			'label' => __( 'Gap between tabs', 'hyperkit' ),
			'type'  => Controls_Manager::SLIDER,
			'size_units' => array( 'px' ),
			'range' => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
			'default' => array( 'unit' => 'px', 'size' => 8 ),
			'selectors' => array(
				'{{WRAPPER}} .hk-pg-tabs' => 'gap: {{SIZE}}{{UNIT}};',
			),
		) );

		$this->add_responsive_control( 'tabs_margin', array(
			'label' => __( 'Spacing below', 'hyperkit' ),
			'type'  => Controls_Manager::SLIDER,
			'size_units' => array( 'px' ),
			'range' => array( 'px' => array( 'min' => 0, 'max' => 80 ) ),
			'default' => array( 'unit' => 'px', 'size' => 24 ),
			'selectors' => array(
				'{{WRAPPER}} .hk-pg-tabs' => 'margin: 0 0 {{SIZE}}{{UNIT}};',
			),
		) );

		$this->start_controls_tabs( 'tab_state_tabs' );

		$this->start_controls_tab( 'tab_state_normal', array( 'label' => __( 'Normal', 'hyperkit' ) ) );
		$this->add_control( 'tab_color', array(
			'label' => __( 'Text', 'hyperkit' ), 'type' => Controls_Manager::COLOR,
			'default' => '#1d2327',
			'selectors' => array( '{{WRAPPER}} .hk-pg-tab' => 'color: {{VALUE}};' ),
		) );
		$this->add_control( 'tab_bg', array(
			'label' => __( 'Background', 'hyperkit' ), 'type' => Controls_Manager::COLOR,
			'default' => 'transparent',
			'selectors' => array( '{{WRAPPER}} .hk-pg-tab' => 'background-color: {{VALUE}};' ),
		) );
		$this->add_control( 'tab_border', array(
			'label' => __( 'Border color', 'hyperkit' ), 'type' => Controls_Manager::COLOR,
			'default' => '#cbd5e1',
			'selectors' => array( '{{WRAPPER}} .hk-pg-tab' => 'border-color: {{VALUE}};' ),
		) );
		$this->end_controls_tab();

		$this->start_controls_tab( 'tab_state_hover', array( 'label' => __( 'Hover', 'hyperkit' ) ) );
		$this->add_control( 'tab_color_hover', array(
			'label' => __( 'Text', 'hyperkit' ), 'type' => Controls_Manager::COLOR,
			'selectors' => array( '{{WRAPPER}} .hk-pg-tab:hover' => 'color: {{VALUE}};' ),
		) );
		$this->add_control( 'tab_bg_hover', array(
			'label' => __( 'Background', 'hyperkit' ), 'type' => Controls_Manager::COLOR,
			'selectors' => array( '{{WRAPPER}} .hk-pg-tab:hover' => 'background-color: {{VALUE}};' ),
		) );
		$this->add_control( 'tab_border_hover', array(
			'label' => __( 'Border color', 'hyperkit' ), 'type' => Controls_Manager::COLOR,
			'selectors' => array( '{{WRAPPER}} .hk-pg-tab:hover' => 'border-color: {{VALUE}};' ),
		) );
		$this->end_controls_tab();

		$this->start_controls_tab( 'tab_state_active', array( 'label' => __( 'Active', 'hyperkit' ) ) );
		$this->add_control( 'tab_color_active', array(
			'label' => __( 'Text', 'hyperkit' ), 'type' => Controls_Manager::COLOR,
			'default' => '#ffffff',
			'selectors' => array( '{{WRAPPER}} .hk-pg-tab.is-active' => 'color: {{VALUE}};' ),
		) );
		$this->add_control( 'tab_bg_active', array(
			'label' => __( 'Background', 'hyperkit' ), 'type' => Controls_Manager::COLOR,
			'default' => '#0f172a',
			'selectors' => array( '{{WRAPPER}} .hk-pg-tab.is-active' => 'background-color: {{VALUE}};' ),
		) );
		$this->add_control( 'tab_border_active', array(
			'label' => __( 'Border color', 'hyperkit' ), 'type' => Controls_Manager::COLOR,
			'default' => '#0f172a',
			'selectors' => array( '{{WRAPPER}} .hk-pg-tab.is-active' => 'border-color: {{VALUE}};' ),
		) );
		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->end_controls_section();
	}

	/* =====================================================================
	 * STYLE — Pagination
	 * ===================================================================== */
	private function register_style_pagination() {
		$this->start_controls_section( 'section_style_pagination', array(
			'label' => __( 'Pagination', 'hyperkit' ),
			'tab'   => Controls_Manager::TAB_STYLE,
			'condition' => array( 'pagination!' => array( 'none', 'infinite' ) ),
		) );

		$this->add_group_control( Group_Control_Typography::get_type(), array(
			'name' => 'pag_typography',
			'selector' => '{{WRAPPER}} .hk-pg-pagination button',
		) );

		$this->add_responsive_control( 'pag_padding', array(
			'label' => __( 'Button padding', 'hyperkit' ),
			'type'  => Controls_Manager::DIMENSIONS,
			'size_units' => array( 'px', 'em' ),
			'default' => array( 'unit' => 'px', 'top' => 12, 'right' => 24, 'bottom' => 12, 'left' => 24, 'isLinked' => false ),
			'selectors' => array(
				'{{WRAPPER}} .hk-pg-pagination button' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		) );

		$this->add_control( 'pag_radius', array(
			'label' => __( 'Border radius', 'hyperkit' ),
			'type'  => Controls_Manager::DIMENSIONS,
			'size_units' => array( 'px', '%' ),
			'default' => array( 'unit' => 'px', 'top' => 4, 'right' => 4, 'bottom' => 4, 'left' => 4, 'isLinked' => true ),
			'selectors' => array(
				'{{WRAPPER}} .hk-pg-pagination button' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		) );

		$this->add_control( 'pag_color', array(
			'label' => __( 'Text', 'hyperkit' ), 'type' => Controls_Manager::COLOR,
			'default' => '#1d2327',
			'selectors' => array( '{{WRAPPER}} .hk-pg-pagination button' => 'color: {{VALUE}};' ),
		) );
		$this->add_control( 'pag_bg', array(
			'label' => __( 'Background', 'hyperkit' ), 'type' => Controls_Manager::COLOR,
			'default' => 'transparent',
			'selectors' => array( '{{WRAPPER}} .hk-pg-pagination button' => 'background-color: {{VALUE}};' ),
		) );
		$this->add_control( 'pag_border', array(
			'label' => __( 'Border color', 'hyperkit' ), 'type' => Controls_Manager::COLOR,
			'default' => '#cbd5e1',
			'selectors' => array( '{{WRAPPER}} .hk-pg-pagination button' => 'border-color: {{VALUE}};' ),
		) );

		$this->add_control( 'pag_color_active', array(
			'label' => __( 'Active page text', 'hyperkit' ), 'type' => Controls_Manager::COLOR,
			'default' => '#ffffff',
			'selectors' => array( '{{WRAPPER}} .hk-pg-page.is-active' => 'color: {{VALUE}};' ),
			'separator' => 'before',
			'condition' => array( 'pagination' => 'numbered' ),
		) );
		$this->add_control( 'pag_bg_active', array(
			'label' => __( 'Active page background', 'hyperkit' ), 'type' => Controls_Manager::COLOR,
			'default' => '#0f172a',
			'selectors' => array( '{{WRAPPER}} .hk-pg-page.is-active' => 'background-color: {{VALUE}}; border-color: {{VALUE}};' ),
			'condition' => array( 'pagination' => 'numbered' ),
		) );

		$this->end_controls_section();
	}

	/* =====================================================================
	 * STYLE — Empty
	 * ===================================================================== */
	private function register_style_empty() {
		$this->start_controls_section( 'section_style_empty', array(
			'label' => __( 'Empty message', 'hyperkit' ),
			'tab'   => Controls_Manager::TAB_STYLE,
			'condition' => array( 'show_empty' => 'yes' ),
		) );

		$this->add_group_control( Group_Control_Typography::get_type(), array(
			'name' => 'empty_typography',
			'selector' => '{{WRAPPER}} .hk-pg-empty',
		) );

		$this->add_control( 'empty_color', array(
			'label' => __( 'Color', 'hyperkit' ),
			'type'  => Controls_Manager::COLOR,
			'default' => '#64748b',
			'selectors' => array(
				'{{WRAPPER}} .hk-pg-empty' => 'color: {{VALUE}};',
			),
		) );

		$this->add_responsive_control( 'empty_align', array(
			'label' => __( 'Alignment', 'hyperkit' ),
			'type'  => Controls_Manager::CHOOSE,
			'options' => array(
				'left'   => array( 'title' => __( 'Left', 'hyperkit' ),   'icon' => 'eicon-text-align-left' ),
				'center' => array( 'title' => __( 'Center', 'hyperkit' ), 'icon' => 'eicon-text-align-center' ),
				'right'  => array( 'title' => __( 'Right', 'hyperkit' ),  'icon' => 'eicon-text-align-right' ),
			),
			'default' => 'center',
			'selectors' => array(
				'{{WRAPPER}} .hk-pg-empty' => 'text-align: {{VALUE}};',
			),
		) );

		$this->end_controls_section();
	}

	/* =====================================================================
	 * RENDER
	 * ===================================================================== */
	protected function render() {
		try {
			$this->render_inner();
		} catch ( \Throwable $e ) {
			// Last-resort guard: never let a render error WSOD the page.
			// Show a placeholder in the editor; show nothing on the frontend.
			if ( \Elementor\Plugin::$instance->editor && \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<div class="hk-pg-error" style="padding:20px;border:1px dashed #cbd5e1;color:#64748b;">';
				echo esc_html( sprintf( __( 'Post Grid render error: %s', 'hyperkit' ), $e->getMessage() ) );
				echo '</div>';
			}
			// Otherwise emit nothing so frontend stays up.
		}
	}

	protected function render_inner() {
		$settings = $this->get_settings_for_display();

		// Normalize the post_types array since SELECT2 multiple sometimes
		// returns a single string when one item is selected.
		if ( isset( $settings['post_types'] ) && ! is_array( $settings['post_types'] ) ) {
			$settings['post_types'] = array( $settings['post_types'] );
		}

		// Image-size group control stores the chosen size under {prefix}_size.
		// Mirror it under image_size so the renderer can find it without
		// having to know about Elementor naming conventions.
		if ( ! empty( $settings['image_size_size'] ) ) {
			$settings['image_size'] = $settings['image_size_size'];
		}

		$renderer = new HK_Post_Grid_Renderer( $settings );

		$layout       = isset( $settings['layout'] ) && $settings['layout'] ? $settings['layout'] : 'under';
		$pagination   = isset( $settings['pagination'] ) && $settings['pagination'] ? $settings['pagination'] : 'none';
		$taxonomy     = isset( $settings['taxonomy'] ) ? (string) $settings['taxonomy'] : '';
		$show_empty   = isset( $settings['show_empty'] ) && 'yes' === $settings['show_empty'];
		$empty_msg    = ! empty( $settings['empty_message'] ) ? $settings['empty_message'] : __( 'No posts found.', 'hyperkit' );
		$scroll_page  = ! isset( $settings['pagination_scroll'] ) || 'yes' === $settings['pagination_scroll'];

		$tabs    = $renderer->build_tabs();
		$default = isset( $settings['tabs_default_index'] ) ? max( 0, (int) $settings['tabs_default_index'] ) : 0;

		$default_term     = '';
		$default_term_set = '';
		$default_taxonomy = $taxonomy; // fallback to the query taxonomy
		if ( ! empty( $tabs ) && isset( $tabs[ $default ] ) ) {
			$default_term     = isset( $tabs[ $default ]['term_value'] ) ? $tabs[ $default ]['term_value'] : '';
			$default_term_set = isset( $tabs[ $default ]['term_set'] ) ? $tabs[ $default ]['term_set'] : '';
			if ( ! empty( $tabs[ $default ]['taxonomy'] ) ) {
				$default_taxonomy = $tabs[ $default ]['taxonomy'];
			}
		}

		$config = array(
			'widgetId'     => $this->get_id(),
			'taxonomy'     => $taxonomy,
			'pagination'   => $pagination,
			'scrollOnPage' => $scroll_page,
			'settings'     => wp_json_encode( $this->get_ajax_settings( $settings ) ),
		);

		$initial_state = array(
			'page'     => 1,
			'term_id'  => $default_term,
			'taxonomy' => $default_taxonomy,
			'term_set' => $default_term_set,
		);
		// If the default tab is a multi-term manual tab, set term_id to -1
		// so build_query picks up the term_set instead of a single term.
		if ( '-1' === (string) $default_term && '' !== $default_term_set ) {
			$initial_state['term_id'] = -1;
		}

		$query = $renderer->build_query( $initial_state );

		$this->add_render_attribute( 'wrapper', array(
			'class'       => 'hk-post-grid hk-post-grid--' . esc_attr( $layout ),
			'data-config' => wp_json_encode( $config ),
		) );

		?>
		<div <?php echo $this->get_render_attribute_string( 'wrapper' ); ?>>
			<?php $renderer->render_tabs(); ?>

			<div class="hk-pg-grid">
				<?php
				if ( $query->have_posts() ) {
					while ( $query->have_posts() ) {
						$query->the_post();
						$renderer->render_card();
					}
					wp_reset_postdata();
				}
				?>
			</div>

			<?php if ( ! $query->have_posts() && $show_empty ) : ?>
				<div class="hk-pg-empty"><?php echo esc_html( $empty_msg ); ?></div>
			<?php elseif ( $show_empty ) : ?>
				<div class="hk-pg-empty" hidden><?php echo esc_html( $empty_msg ); ?></div>
			<?php endif; ?>

			<?php echo $renderer->render_pagination( $query, 1 ); ?>
		</div>
		<?php
	}

	/**
	 * Settings subset that's safe to ship to the AJAX endpoint. Strips
	 * Elementor's runtime-only fields and keeps only what the renderer needs.
	 */
	private function get_ajax_settings( $settings ) {
		$keys = array(
			// query
			'source', 'post_types', 'taxonomy', 'include_terms', 'exclude_terms',
			'per_page', 'orderby', 'order',
			// card content
			'layout', 'show_image', 'image_size_size', 'fallback_image',
			'show_title', 'title_tag', 'show_excerpt', 'excerpt_length',
			'show_date', 'show_author', 'show_categories', 'show_tags',
			'show_button', 'button_text', 'link_full_card',
			// tabs
			'enable_tabs', 'tabs_source', 'tabs_show', 'tabs_include', 'tabs_exclude',
			'tabs_force_include', 'tabs_force_exclude',
			'tabs_exclude_current', 'tabs_hide_empty', 'tabs_max_terms',
			'tabs_manual', 'tabs_show_all', 'tabs_all_label',
			'tabs_default_index', 'tabs_show_count',
			// pagination
			'pagination', 'load_more_text',
		);
		$out = array();
		foreach ( $keys as $k ) {
			if ( isset( $settings[ $k ] ) ) {
				$out[ $k ] = $settings[ $k ];
			}
		}
		// image_size: Elementor stores the chosen size key under
		// {prefix}_size; rename for the renderer.
		if ( isset( $settings['image_size_size'] ) && '' !== $settings['image_size_size'] ) {
			$out['image_size'] = $settings['image_size_size'];
		}
		return $out;
	}

	/* =====================================================================
	 * Helpers — option lists
	 * ===================================================================== */

	private function get_post_type_options() {
		$types   = get_post_types( array( 'public' => true ), 'objects' );
		$options = array();
		foreach ( $types as $type ) {
			if ( 'attachment' === $type->name ) {
				continue;
			}
			$options[ $type->name ] = $type->labels->name . ' (' . $type->name . ')';
		}
		return $options;
	}

	private function get_taxonomy_options() {
		$taxes   = get_taxonomies( array( 'public' => true ), 'objects' );
		$options = array( '' => __( '— None —', 'hyperkit' ) );
		foreach ( $taxes as $tax ) {
			$options[ $tax->name ] = $tax->labels->name . ' (' . $tax->name . ')';
		}
		return $options;
	}
}
