<?php
if (!defined('ABSPATH')) {
    exit;
}

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Repeater;
use Elementor\Group_Control_Typography;

class Archive_Timeline_Widget extends Widget_Base {

    public function get_name()       { return 'archive_timeline'; }
    public function get_title()      { return esc_html__('Archive Timeline', 'archive-timeline-elementor'); }
    public function get_icon()       { return 'hk-widget-icon hk-widget-icon--timeline-event'; }
    public function get_categories() { return ['hyperkit']; } // bundled into HyperKit
    public function get_keywords()   { return ['archive', 'timeline', 'years', 'slider', 'carousel', 'date']; }

    public function get_style_depends()  { return ['slick-style', 'slick-theme', 'archive-timeline-elementor']; }
    public function get_script_depends() { return ['slick-script', 'archive-timeline-elementor']; }

    protected function register_controls() {

        /* ============================================================
         * CONTENT — Years
         * ============================================================ */
        $this->start_controls_section('section_years', [
            'label' => esc_html__('Years', 'archive-timeline-elementor'),
            'tab'   => Controls_Manager::TAB_CONTENT,
        ]);

        $this->add_control('show_heading', [
            'label'        => esc_html__('Show Heading', 'archive-timeline-elementor'),
            'type'         => Controls_Manager::SWITCHER,
            'return_value' => 'yes',
            'default'      => 'yes',
        ]);

        $this->add_control('heading', [
            'label'     => esc_html__('Heading Text', 'archive-timeline-elementor'),
            'type'      => Controls_Manager::TEXT,
            'default'   => esc_html__('Archives', 'archive-timeline-elementor'),
            'condition' => ['show_heading' => 'yes'],
        ]);

        $this->add_control('year_mode', [
            'label'   => esc_html__('Year Source', 'archive-timeline-elementor'),
            'type'    => Controls_Manager::SELECT,
            'default' => 'category',
            'options' => [
                'category' => esc_html__('Active category (auto from posts)', 'archive-timeline-elementor'),
                'auto'     => esc_html__('Year range', 'archive-timeline-elementor'),
                'manual'   => esc_html__('Manual list', 'archive-timeline-elementor'),
                'mixed'    => esc_html__('Range + manual extras', 'archive-timeline-elementor'),
            ],
        ]);

        $this->add_control('post_type', [
            'label'     => esc_html__('Post Type', 'archive-timeline-elementor'),
            'type'      => Controls_Manager::TEXT,
            'default'   => 'post',
            'condition' => ['year_mode' => 'category'],
        ]);

        $this->add_control('category_fallback', [
            'label'   => esc_html__('When not on a term archive', 'archive-timeline-elementor'),
            'type'    => Controls_Manager::SELECT,
            'default' => 'range',
            'options' => [
                'range' => esc_html__('Show year range below', 'archive-timeline-elementor'),
                'hide'  => esc_html__('Hide widget', 'archive-timeline-elementor'),
            ],
            'condition' => ['year_mode' => 'category'],
        ]);

        $this->add_control('start_year', [
            'label'     => esc_html__('Start Year', 'archive-timeline-elementor'),
            'type'      => Controls_Manager::NUMBER,
            'min'       => 1900,
            'max'       => 2100,
            'default'   => 2009,
            'condition' => ['year_mode' => ['auto', 'mixed', 'category']],
        ]);

        $this->add_control('end_year_mode', [
            'label'   => esc_html__('End Year', 'archive-timeline-elementor'),
            'type'    => Controls_Manager::SELECT,
            'default' => 'current',
            'options' => [
                'current' => esc_html__('Current year (auto-update each January)', 'archive-timeline-elementor'),
                'fixed'   => esc_html__('Fixed year', 'archive-timeline-elementor'),
            ],
            'condition' => ['year_mode' => ['auto', 'mixed', 'category']],
        ]);

        $this->add_control('end_year', [
            'label'     => esc_html__('Fixed End Year', 'archive-timeline-elementor'),
            'type'      => Controls_Manager::NUMBER,
            'min'       => 1900,
            'max'       => 2100,
            'default'   => (int) date('Y'),
            'condition' => [
                'year_mode'     => ['auto', 'mixed', 'category'],
                'end_year_mode' => 'fixed',
            ],
        ]);

        $this->add_control('order', [
            'label'   => esc_html__('Order', 'archive-timeline-elementor'),
            'type'    => Controls_Manager::SELECT,
            'default' => 'desc',
            'options' => [
                'asc'  => esc_html__('Oldest → Newest', 'archive-timeline-elementor'),
                'desc' => esc_html__('Newest → Oldest', 'archive-timeline-elementor'),
            ],
        ]);

        $this->add_control('visual_direction', [
            'label'        => esc_html__('Visual direction', 'archive-timeline-elementor'),
            'type'         => Controls_Manager::SELECT,
            'default'      => 'ltr',
            'options'      => [
                'ltr' => esc_html__('Left → Right', 'archive-timeline-elementor'),
                'rtl' => esc_html__('Right → Left', 'archive-timeline-elementor'),
            ],
            'description'  => esc_html__('Flips the visual flow without changing the sort order. Use when you want oldest years entering from the left while still listing newest-first.', 'archive-timeline-elementor'),
        ]);

        // Manual repeater
        $repeater = new Repeater();
        $repeater->add_control('year', [
            'label'   => esc_html__('Year', 'archive-timeline-elementor'),
            'type'    => Controls_Manager::TEXT,
            'default' => (int) date('Y'),
        ]);
        $repeater->add_control('label', [
            'label' => esc_html__('Custom Label', 'archive-timeline-elementor'),
            'type'  => Controls_Manager::TEXT,
        ]);
        $repeater->add_control('count', [
            'label'   => esc_html__('Case Count Override', 'archive-timeline-elementor'),
            'type'    => Controls_Manager::NUMBER,
            'min'     => 0,
            'default' => 0,
        ]);
        $repeater->add_control('custom_url', [
            'label' => esc_html__('Custom URL', 'archive-timeline-elementor'),
            'type'  => Controls_Manager::URL,
        ]);

        $this->add_control('manual_years', [
            'label'       => esc_html__('Manual Years', 'archive-timeline-elementor'),
            'type'        => Controls_Manager::REPEATER,
            'fields'      => $repeater->get_controls(),
            'title_field' => '{{{ year }}}',
            'default'     => [['year' => '2024'], ['year' => '2025'], ['year' => '2026']],
            'condition'   => ['year_mode' => ['manual', 'mixed']],
        ]);

        $this->add_control('url_param', [
            'label'   => esc_html__('URL Parameter', 'archive-timeline-elementor'),
            'type'    => Controls_Manager::TEXT,
            'default' => 't',
        ]);

        $this->add_control('base_url', [
            'label' => esc_html__('Base URL (optional)', 'archive-timeline-elementor'),
            'type'  => Controls_Manager::URL,
        ]);

        $this->end_controls_section();

        /* ============================================================
         * CONTENT — Layout
         * ============================================================ */
        $this->start_controls_section('section_layout', [
            'label' => esc_html__('Layout', 'archive-timeline-elementor'),
            'tab'   => Controls_Manager::TAB_CONTENT,
        ]);

        $this->add_control('layout', [
            'label'   => esc_html__('Desktop Layout', 'archive-timeline-elementor'),
            'type'    => Controls_Manager::SELECT,
            'default' => 'static',
            'options' => [
                'static' => esc_html__('Static row (all years visible)', 'archive-timeline-elementor'),
                'slider' => esc_html__('Slider (Slick carousel)', 'archive-timeline-elementor'),
            ],
            'description' => esc_html__('Mobile (≤768px) automatically becomes a slider regardless of this setting.', 'archive-timeline-elementor'),
        ]);

        $this->add_control('show_line', [
            'label'        => esc_html__('Show Connecting Line', 'archive-timeline-elementor'),
            'type'         => Controls_Manager::SWITCHER,
            'return_value' => 'yes',
            'default'      => '',
        ]);

        $this->add_control('mobile_force_slider', [
            'label'        => esc_html__('Auto-slider on mobile', 'archive-timeline-elementor'),
            'type'         => Controls_Manager::SWITCHER,
            'return_value' => 'yes',
            'default'      => 'yes',
            'description'  => esc_html__('Recommended. Forces slider on mobile/tablet even when desktop is static.', 'archive-timeline-elementor'),
        ]);

        $this->add_control('show_counts', [
            'label'        => esc_html__('Show Case Counts', 'archive-timeline-elementor'),
            'type'         => Controls_Manager::SWITCHER,
            'return_value' => 'yes',
            'default'      => '',
            'description'  => esc_html__('Counts come from the active-category query. In manual mode, use the Count Override field per year.', 'archive-timeline-elementor'),
        ]);

        $this->add_control('count_format', [
            'label'       => esc_html__('Count Format', 'archive-timeline-elementor'),
            'type'        => Controls_Manager::TEXT,
            'default'     => '{count} cases',
            'description' => esc_html__('Use {count} as the placeholder.', 'archive-timeline-elementor'),
            'condition'   => ['show_counts' => 'yes'],
        ]);

        $this->end_controls_section();

        /* ============================================================
         * CONTENT — Slides per breakpoint (always visible)
         * ============================================================ */
        $this->start_controls_section('section_slides', [
            'label' => esc_html__('Slides per Breakpoint', 'archive-timeline-elementor'),
            'tab'   => Controls_Manager::TAB_CONTENT,
        ]);

        $this->add_control('slides_info', [
            'type' => Controls_Manager::RAW_HTML,
            'raw'  => esc_html__('How many years are visible at each screen size when slider is active. Mobile is always a slider (minimum 2).', 'archive-timeline-elementor'),
            'content_classes' => 'elementor-control-field-description',
        ]);

        $this->add_control('slides_desktop', [
            'label'   => esc_html__('Desktop (≥1025px)', 'archive-timeline-elementor'),
            'type'    => Controls_Manager::NUMBER,
            'min'     => 1,
            'max'     => 30,
            'default' => 9,
            'description' => esc_html__('Used when Desktop Layout is "Slider".', 'archive-timeline-elementor'),
        ]);

        $this->add_control('slides_tablet', [
            'label'   => esc_html__('Tablet (≤1024px)', 'archive-timeline-elementor'),
            'type'    => Controls_Manager::NUMBER,
            'min'     => 1,
            'max'     => 20,
            'default' => 4,
        ]);

        $this->add_control('slides_mobile', [
            'label'       => esc_html__('Mobile (≤768px)', 'archive-timeline-elementor'),
            'type'        => Controls_Manager::NUMBER,
            'min'         => 2,
            'max'         => 10,
            'default'     => 2,
            'description' => esc_html__('Minimum 2.', 'archive-timeline-elementor'),
        ]);

        $this->add_control('show_arrows', [
            'label'        => esc_html__('Show Slider Arrows', 'archive-timeline-elementor'),
            'type'         => Controls_Manager::SWITCHER,
            'return_value' => 'yes',
            'default'      => 'yes',
        ]);

        $this->add_control('infinite', [
            'label'        => esc_html__('Infinite Loop', 'archive-timeline-elementor'),
            'type'         => Controls_Manager::SWITCHER,
            'return_value' => 'yes',
            'default'      => '',
        ]);

        $this->add_control('initial_slide_mode', [
            'label'   => esc_html__('Initial Slide', 'archive-timeline-elementor'),
            'type'    => Controls_Manager::SELECT,
            'default' => 'last',
            'options' => [
                'first'   => esc_html__('Oldest visible', 'archive-timeline-elementor'),
                'last'    => esc_html__('Most recent visible', 'archive-timeline-elementor'),
                'current' => esc_html__('Current selected year', 'archive-timeline-elementor'),
            ],
        ]);

        $this->end_controls_section();

        /* ============================================================
         * CONTENT — Markers
         * ============================================================ */
        $this->start_controls_section('section_markers', [
            'label' => esc_html__('Markers', 'archive-timeline-elementor'),
            'tab'   => Controls_Manager::TAB_CONTENT,
        ]);

        $this->add_control('marker_type', [
            'label'   => esc_html__('Marker Type', 'archive-timeline-elementor'),
            'type'    => Controls_Manager::SELECT,
            'default' => 'image',
            'options' => [
                'image' => esc_html__('Custom image (upload)', 'archive-timeline-elementor'),
                'icon'  => esc_html__('Built-in icon', 'archive-timeline-elementor'),
            ],
        ]);

        // --- Custom image ---
        $this->add_control('image_default', [
            'label'       => esc_html__('Default Marker', 'archive-timeline-elementor'),
            'type'        => Controls_Manager::MEDIA,
            'default'     => ['url' => 'https://ccclivecases.org/wp-content/uploads/2024/10/archive-circle.png'],
            'media_types' => ['image', 'svg'],
            'condition'   => ['marker_type' => 'image'],
        ]);

        $this->add_control('image_hover', [
            'label'       => esc_html__('Hover / Active Marker', 'archive-timeline-elementor'),
            'type'        => Controls_Manager::MEDIA,
            'default'     => ['url' => 'https://ccclivecases.org/wp-content/uploads/2024/10/archive-circlebold.png'],
            'media_types' => ['image', 'svg'],
            'condition'   => ['marker_type' => 'image'],
        ]);

        $this->add_control('tint_image', [
            'label'        => esc_html__('Recolor Image', 'archive-timeline-elementor'),
            'type'         => Controls_Manager::SWITCHER,
            'return_value' => 'yes',
            'default'      => '',
            'description'  => esc_html__('Treat the image as a silhouette and apply the colors below. Works best with monochrome PNGs (silhouette on transparent background).', 'archive-timeline-elementor'),
            'condition'    => ['marker_type' => 'image'],
        ]);

        $this->add_control('image_aspect', [
            'label'   => esc_html__('Image Shape', 'archive-timeline-elementor'),
            'type'    => Controls_Manager::SELECT,
            'default' => 'pin',
            'options' => [
                'pin'    => esc_html__('Tall pin (1:2)', 'archive-timeline-elementor'),
                'square' => esc_html__('Square (1:1)', 'archive-timeline-elementor'),
                'wide'   => esc_html__('Wide (2:1)', 'archive-timeline-elementor'),
            ],
            'description' => esc_html__('Tells the recolor effect what shape to render at.', 'archive-timeline-elementor'),
            'condition'   => ['marker_type' => 'image', 'tint_image' => 'yes'],
        ]);

        // --- Built-in icon ---
        $this->add_control('marker_icon', [
            'label'   => esc_html__('Icon', 'archive-timeline-elementor'),
            'type'    => Controls_Manager::SELECT,
            'default' => 'pin',
            'options' => [
                'pin'     => esc_html__('Pin (circle + stem)', 'archive-timeline-elementor'),
                'dot'     => esc_html__('Solid dot', 'archive-timeline-elementor'),
                'ring'    => esc_html__('Ring (hollow circle)', 'archive-timeline-elementor'),
                'square'  => esc_html__('Square', 'archive-timeline-elementor'),
                'diamond' => esc_html__('Diamond', 'archive-timeline-elementor'),
                'star'    => esc_html__('Star', 'archive-timeline-elementor'),
            ],
            'condition' => ['marker_type' => 'icon'],
        ]);

        // Marker color (used by icon mode AND tinted image mode)
        $this->add_control('marker_color', [
            'label'     => esc_html__('Color (default)', 'archive-timeline-elementor'),
            'type'      => Controls_Manager::COLOR,
            'default'   => '#e2231a',
            'selectors' => ['{{WRAPPER}} .archive-timeline' => '--at-marker-color: {{VALUE}};'],
            'conditions' => [
                'relation' => 'or',
                'terms' => [
                    ['name' => 'marker_type', 'operator' => '==', 'value' => 'icon'],
                    [
                        'relation' => 'and',
                        'terms' => [
                            ['name' => 'marker_type', 'operator' => '==', 'value' => 'image'],
                            ['name' => 'tint_image',  'operator' => '==', 'value' => 'yes'],
                        ],
                    ],
                ],
            ],
        ]);

        $this->add_control('marker_color_active', [
            'label'     => esc_html__('Color (hover / active)', 'archive-timeline-elementor'),
            'type'      => Controls_Manager::COLOR,
            'default'   => '#ffffff',
            'selectors' => ['{{WRAPPER}} .archive-timeline' => '--at-marker-color-active: {{VALUE}};'],
            'conditions' => [
                'relation' => 'or',
                'terms' => [
                    ['name' => 'marker_type', 'operator' => '==', 'value' => 'icon'],
                    [
                        'relation' => 'and',
                        'terms' => [
                            ['name' => 'marker_type', 'operator' => '==', 'value' => 'image'],
                            ['name' => 'tint_image',  'operator' => '==', 'value' => 'yes'],
                        ],
                    ],
                ],
            ],
        ]);

        $this->add_responsive_control('marker_size', [
            'label'      => esc_html__('Marker Size', 'archive-timeline-elementor'),
            'type'       => Controls_Manager::SLIDER,
            'size_units' => ['px'],
            'range'      => ['px' => ['min' => 12, 'max' => 120]],
            'default'    => ['unit' => 'px', 'size' => 32],
            'selectors'  => ['{{WRAPPER}} .archive-timeline' => '--at-marker-size: {{SIZE}}{{UNIT}};'],
        ]);

        $this->end_controls_section();

        /* ============================================================
         * CONTENT — Connecting Line
         * ============================================================ */
        $this->start_controls_section('section_line', [
            'label'     => esc_html__('Connecting Line', 'archive-timeline-elementor'),
            'tab'       => Controls_Manager::TAB_CONTENT,
            'condition' => ['show_line' => 'yes'],
        ]);

        $this->add_control('line_color', [
            'label'   => esc_html__('Color', 'archive-timeline-elementor'),
            'type'    => Controls_Manager::COLOR,
            'default' => 'rgba(226,35,26,0.4)',
            'selectors' => ['{{WRAPPER}} .archive-timeline' => '--at-line-color: {{VALUE}};'],
        ]);

        $this->add_control('line_thickness', [
            'label'      => esc_html__('Thickness', 'archive-timeline-elementor'),
            'type'       => Controls_Manager::SLIDER,
            'size_units' => ['px'],
            'range'      => ['px' => ['min' => 1, 'max' => 10]],
            'default'    => ['unit' => 'px', 'size' => 1],
            'selectors'  => ['{{WRAPPER}} .archive-timeline' => '--at-line-thickness: {{SIZE}}{{UNIT}};'],
        ]);

        $this->add_control('line_style', [
            'label'   => esc_html__('Style', 'archive-timeline-elementor'),
            'type'    => Controls_Manager::SELECT,
            'default' => 'dotted',
            'options' => [
                'solid'  => esc_html__('Solid', 'archive-timeline-elementor'),
                'dashed' => esc_html__('Dashed', 'archive-timeline-elementor'),
                'dotted' => esc_html__('Dotted (timeline)', 'archive-timeline-elementor'),
            ],
        ]);

        $this->end_controls_section();

        /* ============================================================
         * STYLE — Heading
         * ============================================================ */
        $this->start_controls_section('section_style_heading', [
            'label'     => esc_html__('Heading', 'archive-timeline-elementor'),
            'tab'       => Controls_Manager::TAB_STYLE,
            'condition' => ['show_heading' => 'yes'],
        ]);

        $this->add_control('heading_color', [
            'label'     => esc_html__('Color', 'archive-timeline-elementor'),
            'type'      => Controls_Manager::COLOR,
            'default'   => '#e9ebf1',
            'selectors' => ['{{WRAPPER}} .archive-timeline h2' => 'color: {{VALUE}};'],
        ]);

        $this->add_group_control(Group_Control_Typography::get_type(), [
            'name'     => 'heading_typography',
            'selector' => '{{WRAPPER}} .archive-timeline h2',
        ]);

        $this->add_responsive_control('heading_margin', [
            'label'      => esc_html__('Bottom Margin', 'archive-timeline-elementor'),
            'type'       => Controls_Manager::SLIDER,
            'size_units' => ['px', 'em'],
            'range'      => ['px' => ['min' => 0, 'max' => 200]],
            'default'    => ['unit' => 'px', 'size' => 30],
            'selectors'  => ['{{WRAPPER}} .archive-timeline h2' => 'margin-bottom: {{SIZE}}{{UNIT}};'],
        ]);

        $this->end_controls_section();

        /* ============================================================
         * STYLE — Year Label
         * ============================================================ */
        $this->start_controls_section('section_style_year', [
            'label' => esc_html__('Year Label', 'archive-timeline-elementor'),
            'tab'   => Controls_Manager::TAB_STYLE,
        ]);

        $this->start_controls_tabs('year_label_tabs');

        $this->start_controls_tab('year_label_normal', ['label' => esc_html__('Normal', 'archive-timeline-elementor')]);
        $this->add_control('year_color', [
            'label'     => esc_html__('Color', 'archive-timeline-elementor'),
            'type'      => Controls_Manager::COLOR,
            'default'   => '#e9ebf1',
            'selectors' => ['{{WRAPPER}} .at-item .at-year' => 'color: {{VALUE}};'],
        ]);
        $this->end_controls_tab();

        $this->start_controls_tab('year_label_hover', ['label' => esc_html__('Hover / Active', 'archive-timeline-elementor')]);
        $this->add_control('year_color_hover', [
            'label'     => esc_html__('Color', 'archive-timeline-elementor'),
            'type'      => Controls_Manager::COLOR,
            'default'   => '#ffffff',
            'selectors' => [
                '{{WRAPPER}} .at-item:hover .at-year, {{WRAPPER}} .at-item--active .at-year' => 'color: {{VALUE}};',
            ],
        ]);
        $this->end_controls_tab();
        $this->end_controls_tabs();

        $this->add_group_control(Group_Control_Typography::get_type(), [
            'name'     => 'year_typography',
            'selector' => '{{WRAPPER}} .at-item .at-year',
        ]);

        $this->add_responsive_control('year_margin_top', [
            'label'      => esc_html__('Spacing Above Label', 'archive-timeline-elementor'),
            'type'       => Controls_Manager::SLIDER,
            'size_units' => ['px', 'em'],
            'range'      => ['px' => ['min' => 0, 'max' => 100]],
            'default'    => ['unit' => 'px', 'size' => 16],
            'selectors'  => ['{{WRAPPER}} .at-item .at-year' => 'margin-top: {{SIZE}}{{UNIT}};'],
        ]);

        $this->end_controls_section();

        /* ============================================================
         * STYLE — Case Count
         * ============================================================ */
        $this->start_controls_section('section_style_count', [
            'label'     => esc_html__('Case Count', 'archive-timeline-elementor'),
            'tab'       => Controls_Manager::TAB_STYLE,
            'condition' => ['show_counts' => 'yes'],
        ]);

        $this->add_control('count_color', [
            'label'     => esc_html__('Color', 'archive-timeline-elementor'),
            'type'      => Controls_Manager::COLOR,
            'default'   => '#9a9a9a',
            'selectors' => ['{{WRAPPER}} .at-item .at-count' => 'color: {{VALUE}};'],
        ]);

        $this->add_group_control(Group_Control_Typography::get_type(), [
            'name'     => 'count_typography',
            'selector' => '{{WRAPPER}} .at-item .at-count',
        ]);

        $this->add_responsive_control('count_margin_top', [
            'label'      => esc_html__('Spacing Above Count', 'archive-timeline-elementor'),
            'type'       => Controls_Manager::SLIDER,
            'size_units' => ['px'],
            'range'      => ['px' => ['min' => 0, 'max' => 60]],
            'default'    => ['unit' => 'px', 'size' => 4],
            'selectors'  => ['{{WRAPPER}} .at-item .at-count' => 'margin-top: {{SIZE}}{{UNIT}};'],
        ]);

        $this->end_controls_section();

        /* ============================================================
         * STYLE — Spacing & Margins
         * ============================================================ */
        $this->start_controls_section('section_style_spacing', [
            'label' => esc_html__('Spacing', 'archive-timeline-elementor'),
            'tab'   => Controls_Manager::TAB_STYLE,
        ]);

        $this->add_responsive_control('item_gap', [
            'label'      => esc_html__('Spacing Between Years (Static)', 'archive-timeline-elementor'),
            'type'       => Controls_Manager::SLIDER,
            'size_units' => ['px'],
            'range'      => ['px' => ['min' => 0, 'max' => 200]],
            'default'    => ['unit' => 'px', 'size' => 15],
            'selectors'  => [
                '{{WRAPPER}} .at-container.at-layout-static .at-item' => 'margin: 0 {{SIZE}}{{UNIT}};',
            ],
        ]);

        $this->add_responsive_control('widget_margin_top', [
            'label'      => esc_html__('Top Margin', 'archive-timeline-elementor'),
            'type'       => Controls_Manager::SLIDER,
            'size_units' => ['px', 'em'],
            'range'      => ['px' => ['min' => 0, 'max' => 300]],
            'default'    => ['unit' => 'px', 'size' => 0],
            'selectors'  => ['{{WRAPPER}} .archive-timeline' => 'margin-top: {{SIZE}}{{UNIT}};'],
        ]);

        $this->add_responsive_control('widget_margin_bottom', [
            'label'      => esc_html__('Bottom Margin', 'archive-timeline-elementor'),
            'type'       => Controls_Manager::SLIDER,
            'size_units' => ['px', 'em'],
            'range'      => ['px' => ['min' => 0, 'max' => 300]],
            'default'    => ['unit' => 'px', 'size' => 0],
            'selectors'  => ['{{WRAPPER}} .archive-timeline' => 'margin-bottom: {{SIZE}}{{UNIT}};'],
        ]);

        $this->end_controls_section();
    }

    protected function render() {
        $s = $this->get_settings_for_display();

        $years = $this->build_years_list($s);
        if (empty($years)) {
            if (\Elementor\Plugin::$instance->editor->is_edit_mode()) {
                echo '<div style="padding:1em;text-align:center;color:#888;border:1px dashed #555;">'
                    . esc_html__('Archive Timeline: no years to show. (Active-category mode requires the page to be a category/tag archive with published posts.)', 'archive-timeline-elementor')
                    . '</div>';
            }
            return;
        }

        $args = [
            'heading'             => $s['heading'],
            'show_heading'        => ($s['show_heading'] === 'yes'),
            'years'               => $years,

            'marker_type'         => !empty($s['marker_type']) ? $s['marker_type'] : 'image',
            'image'               => !empty($s['image_default']['url']) ? $s['image_default']['url'] : '',
            'image_hover'         => !empty($s['image_hover']['url'])   ? $s['image_hover']['url']   : '',
            'tint_image'          => ($s['tint_image'] === 'yes'),
            'image_aspect'        => !empty($s['image_aspect']) ? $s['image_aspect'] : 'pin',
            'marker_icon'         => !empty($s['marker_icon']) ? $s['marker_icon'] : 'pin',
            'marker_color'        => !empty($s['marker_color']) ? $s['marker_color'] : '#e2231a',
            'marker_color_active' => !empty($s['marker_color_active']) ? $s['marker_color_active'] : '#ffffff',

            'layout'              => !empty($s['layout']) ? $s['layout'] : 'static',
            'show_line'           => ($s['show_line'] === 'yes'),
            'line_style'          => !empty($s['line_style']) ? $s['line_style'] : 'solid',

            'mobile_force_slider' => ($s['mobile_force_slider'] === 'yes'),
            'slides_desktop'      => !empty($s['slides_desktop']) ? (int) $s['slides_desktop'] : 9,
            'slides_tablet'       => !empty($s['slides_tablet']) ? (int) $s['slides_tablet'] : 4,
            'slides_mobile'       => !empty($s['slides_mobile']) ? (int) $s['slides_mobile'] : 2,
            'arrows'              => ($s['show_arrows'] === 'yes'),
            'infinite'            => ($s['infinite'] === 'yes'),

            'show_counts'         => ($s['show_counts'] === 'yes'),
            'count_format'        => !empty($s['count_format']) ? $s['count_format'] : '{count} cases',

            'param'               => !empty($s['url_param']) ? $s['url_param'] : 't',
            'base_url'            => !empty($s['base_url']['url']) ? $s['base_url']['url'] : '',
            'visual_direction'    => !empty($s['visual_direction']) ? $s['visual_direction'] : 'ltr',
            'instance_id'         => 'at-' . $this->get_id(),
        ];

        echo \Archive_Timeline_Renderer::render($args);
    }

    private function build_years_list($s) {
        $mode  = !empty($s['year_mode']) ? $s['year_mode'] : 'category';
        $order = (!empty($s['order']) && $s['order'] === 'desc') ? 'desc' : 'asc';
        $years = [];

        if ($mode === 'category') {
            $term_id = (int) get_queried_object_id();
            $is_term = is_category() || is_tag() || is_tax();

            if ($is_term && $term_id > 0) {
                $post_type = !empty($s['post_type']) ? $s['post_type'] : 'post';
                $counts    = \Archive_Timeline_Renderer::get_years_for_term($term_id, $post_type);
                foreach ($counts as $year => $count) {
                    $years[$year] = ['year' => $year, 'count' => $count, 'label' => '', 'url' => ''];
                }
            } else {
                if (!empty($s['category_fallback']) && $s['category_fallback'] === 'hide') {
                    return [];
                }
                $years = $this->build_range($s);
            }
        }

        if ($mode === 'auto' || $mode === 'mixed') {
            foreach ($this->build_range($s) as $y) {
                if (!isset($years[$y['year']])) {
                    $years[$y['year']] = $y;
                }
            }
        }

        if ($mode === 'manual' || $mode === 'mixed') {
            if (!empty($s['manual_years']) && is_array($s['manual_years'])) {
                foreach ($s['manual_years'] as $row) {
                    $year = isset($row['year']) ? trim($row['year']) : '';
                    if ($year === '') continue;
                    $url = !empty($row['custom_url']['url']) ? $row['custom_url']['url'] : '';
                    $years[$year] = [
                        'year'  => $year,
                        'count' => isset($row['count']) ? (int) $row['count'] : 0,
                        'label' => isset($row['label']) ? $row['label'] : '',
                        'url'   => $url,
                    ];
                }
            }
        }

        $keys = array_keys($years);
        if ($order === 'desc') rsort($keys);
        else                    sort($keys);

        $sorted = [];
        foreach ($keys as $k) $sorted[] = $years[$k];
        return $sorted;
    }

    private function build_range($s) {
        $start = !empty($s['start_year']) ? (int) $s['start_year'] : 2009;
        $end   = (!empty($s['end_year_mode']) && $s['end_year_mode'] === 'fixed' && !empty($s['end_year']))
            ? (int) $s['end_year']
            : (int) date('Y');
        if ($end < $start) $end = $start;

        $out = [];
        for ($y = $start; $y <= $end; $y++) {
            $out[$y] = ['year' => $y, 'count' => 0, 'label' => '', 'url' => ''];
        }
        return $out;
    }
}
