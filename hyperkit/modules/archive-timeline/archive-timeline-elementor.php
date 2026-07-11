<?php
/**
 * Plugin Name: Archive Timeline for Elementor
 * Description: Archive year timeline as an Elementor widget. Auto-detects years from the active category, supports custom or built-in markers, optional connected line, automatic mobile slider, and per-breakpoint slide counts.
 * Version:     1.2.4
 * Author:      You
 * Text Domain: archive-timeline-elementor
 * Requires PHP: 7.0
 * Elementor tested up to: 3.21.0
 */

if (!defined('ABSPATH')) {
    exit;
}

define('ATE_VERSION', '1.2.4');
define('ATE_FILE', __FILE__);
define('ATE_PATH', plugin_dir_path(__FILE__));
define('ATE_URL', plugin_dir_url(__FILE__));

final class Archive_Timeline_Elementor_Plugin {

    private static $instance = null;

    public static function instance() {
        if (is_null(self::$instance)) self::$instance = new self();
        return self::$instance;
    }

    private function __construct() {
        add_action('plugins_loaded', [$this, 'init']);
    }

    public function init() {
        load_plugin_textdomain('archive-timeline-elementor', false, dirname(plugin_basename(ATE_FILE)) . '/languages/');

        add_action('wp_enqueue_scripts',                    [$this, 'register_assets']);
        add_action('elementor/editor/after_enqueue_styles', [$this, 'register_assets']);

        add_filter('custom_archive',        [$this, 'apply_year_filter']);
        add_filter('custom_archive_filter', [$this, 'apply_year_filter']);

        // Native WordPress query filter — makes the widget work standalone
        // on category/tag/taxonomy archives without needing a companion
        // post-list widget to also read `?t=YEAR`. Scoped to:
        //   - the main query only
        //   - term archives only (category / tag / custom tax)
        //   - 4-digit numeric years only
        add_action('pre_get_posts', [$this, 'apply_year_to_main_query']);

        add_action('wp_head',           [$this, 'maybe_hide_other_filters']);
        add_shortcode('archive-timeline', [$this, 'shortcode_handler']);

        if (did_action('elementor/loaded')) {
            add_action('elementor/elements/categories_registered', [$this, 'register_category']);
            add_action('elementor/widgets/register',               [$this, 'register_widgets']);
        } else {
            add_action('admin_notices', [$this, 'admin_notice_missing_elementor']);
        }
    }

    public function register_assets() {
        wp_register_style('slick-style', 'https://cdnjs.cloudflare.com/ajax/libs/slick-carousel/1.9.0/slick.min.css', [], '1.9.0');
        wp_register_style('slick-theme', 'https://cdnjs.cloudflare.com/ajax/libs/slick-carousel/1.9.0/slick-theme.min.css', ['slick-style'], '1.9.0');
        wp_register_script('slick-script', 'https://cdnjs.cloudflare.com/ajax/libs/slick-carousel/1.9.0/slick.min.js', ['jquery'], '1.9.0', true);

        wp_register_style('archive-timeline-elementor', ATE_URL . 'assets/css/archive-timeline.css', ['slick-style', 'slick-theme'], ATE_VERSION);
        wp_register_script('archive-timeline-elementor', ATE_URL . 'assets/js/archive-timeline.js', ['jquery', 'slick-script'], ATE_VERSION, true);
    }

    public function apply_year_filter($args) {
        if (isset($_GET['t'])) {
            $year = sanitize_text_field(wp_unslash($_GET['t']));
            if (preg_match('/^\d{4}$/', $year)) {
                $args['year'] = $year;
            }
        }
        return $args;
    }

    /**
     * Filter the main query on term archive pages so posts are limited
     * to the year selected by the timeline widget (passed via ?t=YEAR).
     *
     * Guards:
     *   - main query only (admin pages excluded by is_admin check)
     *   - only on category/tag/custom-tax archive pages
     *   - only when ?t is a 4-digit year
     *   - the query var name is configurable per widget instance, but
     *     the default is `t` — we read whatever's in $_GET and look for
     *     a 4-digit value; the actual filter only applies if it parses.
     *
     * This lets the timeline widget work standalone on a category page
     * without requiring a companion post-list widget to also read the
     * query var.
     */
    public function apply_year_to_main_query($query) {
        if (is_admin() || ! $query->is_main_query()) {
            return;
        }
        if (! $query->is_category() && ! $query->is_tag() && ! $query->is_tax()) {
            return;
        }
        if (empty($_GET['t'])) {
            return;
        }
        $year = sanitize_text_field(wp_unslash($_GET['t']));
        if (! preg_match('/^\d{4}$/', $year)) {
            return;
        }
        $query->set('year', (int) $year);
    }

    public function maybe_hide_other_filters() {
        if (!isset($_GET['t'])) return;
        echo '<style>#uc_ue_buttons_post_filter_elementor_3178869d-container,#uc_ue_buttons_post_filter_elementor_18bf899e{display:none !important;}</style>';
    }

    public function admin_notice_missing_elementor() {
        if (isset($_GET['activate'])) unset($_GET['activate']);
        printf(
            '<div class="notice notice-warning is-dismissible"><p>%s</p></div>',
            sprintf(
                esc_html__('"%1$s" requires "%2$s" to be installed and activated.', 'archive-timeline-elementor'),
                '<strong>' . esc_html__('Archive Timeline for Elementor', 'archive-timeline-elementor') . '</strong>',
                '<strong>' . esc_html__('Elementor', 'archive-timeline-elementor') . '</strong>'
            )
        );
    }

    public function register_category($elements_manager) {
        $elements_manager->add_category(
            'archive-timeline-elementor',
            [
                'title' => esc_html__('Archive Timeline', 'archive-timeline-elementor'),
                'icon'  => 'eicon-time-line',
            ]
        );
    }

    public function register_widgets($widgets_manager) {
        require_once ATE_PATH . 'includes/class-archive-timeline-widget.php';
        $widgets_manager->register(new \Archive_Timeline_Widget());
    }

    public function shortcode_handler($atts) {
        wp_enqueue_style('archive-timeline-elementor');
        wp_enqueue_script('archive-timeline-elementor');

        $atts = shortcode_atts([
            'start_year'  => 2009,
            'end_year'    => (int) date('Y'),
            'heading'     => __('Archives', 'archive-timeline-elementor'),
            'image'       => 'https://ccclivecases.org/wp-content/uploads/2024/10/archive-circle.png',
            'image_hover' => 'https://ccclivecases.org/wp-content/uploads/2024/10/archive-circlebold.png',
            'param'       => 't',
        ], $atts, 'archive-timeline');

        $start = (int) $atts['start_year'];
        $end   = (int) $atts['end_year'];
        if ($end < $start) $end = $start;

        $years = [];
        for ($y = $start; $y <= $end; $y++) {
            $years[] = ['year' => $y, 'count' => 0, 'url' => '', 'label' => ''];
        }

        return Archive_Timeline_Renderer::render([
            'heading'     => $atts['heading'],
            'years'       => $years,
            'marker_type' => 'image',
            'image'       => $atts['image'],
            'image_hover' => $atts['image_hover'],
            'param'       => $atts['param'],
        ]);
    }
}

/**
 * Stateless renderer.
 * Layout philosophy:
 *   - "static": all years visible at desktop (inline-block row). Mobile auto-switches to slider.
 *   - "slider": Slick carousel at all breakpoints.
 * Connecting line is independent (`show_line`).
 */
class Archive_Timeline_Renderer {

    public static function render(array $args) {
        $defaults = [
            'heading'             => __('Archives', 'archive-timeline-elementor'),
            'show_heading'        => true,
            'years'               => [],

            // Markers
            'marker_type'         => 'image',  // image | icon
            'image'               => '',
            'image_hover'         => '',
            'tint_image'          => false,    // recolor uploaded image
            'image_aspect'        => 'pin',    // pin (1/2) | square (1/1) | wide (2/1)
            'marker_icon'         => 'pin',
            'marker_color'        => '#e2231a',
            'marker_color_active' => '#ffffff',

            // Layout
            'layout'              => 'static',  // static | slider
            'show_line'           => false,
            'line_color'          => 'rgba(226,35,26,0.4)',
            'line_thickness'      => 1,
            'line_style'          => 'solid',   // solid | dashed | dotted

            // Slider settings (also used when mobile auto-switches to slider)
            'mobile_force_slider' => true,
            'slides_desktop'      => 9,
            'slides_tablet'       => 4,
            'slides_mobile'       => 2,
            'arrows'              => false,
            'infinite'            => false,

            // Counts
            'show_counts'         => false,
            'count_format'        => '{count} cases',

            // Links
            'param'               => 't',
            'base_url'            => '',
            'visual_direction'    => 'ltr', // ltr | rtl — just flips the visual row, sort untouched
            'instance_id'         => 'at-' . wp_generate_uuid4(),
        ];
        $a = wp_parse_args($args, $defaults);

        if (empty($a['years'])) return '';

        // Backward-compat: map old layout values
        $legacy_map = [
            'flex'             => ['layout' => 'static', 'show_line' => false],
            'timeline'         => ['layout' => 'static', 'show_line' => true],
            'slider-timeline'  => ['layout' => 'slider', 'show_line' => true],
        ];
        if (isset($legacy_map[$a['layout']])) {
            $a['show_line'] = $legacy_map[$a['layout']]['show_line'];
            $a['layout']    = $legacy_map[$a['layout']]['layout'];
        }

        $current = isset($_GET[$a['param']]) ? sanitize_text_field(wp_unslash($_GET[$a['param']])) : '';

        $layout = ($a['layout'] === 'slider') ? 'slider' : 'static';
        // Mobile slider count is hard-floored at 2
        $a['slides_mobile'] = max(2, (int) $a['slides_mobile']);

        $classes = ['at-container', 'at-layout-' . $layout, 'at-marker-' . ($a['marker_type'] === 'icon' ? 'icon' : 'image')];
        if (!empty($a['show_line']))   $classes[] = 'at-show-line';
        if (!empty($a['tint_image']) && $a['marker_type'] === 'image') $classes[] = 'at-tint-image';
        $classes[] = ($a['visual_direction'] === 'rtl') ? 'at-dir-rtl' : 'at-dir-ltr';

        $aspect_ratio = ($a['image_aspect'] === 'square') ? '1 / 1'
                      : (($a['image_aspect'] === 'wide')   ? '2 / 1' : '1 / 2');

        ob_start(); ?>
        <div class="archive-timeline">
            <?php if (!empty($a['show_heading']) && !empty($a['heading'])): ?>
                <h2><?php echo esc_html($a['heading']); ?></h2>
            <?php endif; ?>
            <div class="<?php echo esc_attr(implode(' ', $classes)); ?>"
                 id="<?php echo esc_attr($a['instance_id']); ?>"
                 data-layout="<?php echo esc_attr($layout); ?>"
                 data-marker-type="<?php echo esc_attr($a['marker_type']); ?>"
                 data-marker-icon="<?php echo esc_attr($a['marker_icon']); ?>"
                 data-image-aspect="<?php echo esc_attr($a['image_aspect']); ?>"
                 data-line-style="<?php echo esc_attr($a['line_style']); ?>"
                 data-mobile-force-slider="<?php echo !empty($a['mobile_force_slider']) ? 1 : 0; ?>"
                 data-slide-count="<?php echo count($a['years']); ?>"
                 data-slides-desktop="<?php echo (int) $a['slides_desktop']; ?>"
                 data-slides-tablet="<?php echo (int) $a['slides_tablet']; ?>"
                 data-slides-mobile="<?php echo (int) $a['slides_mobile']; ?>"
                 data-arrows="<?php echo !empty($a['arrows']) ? 1 : 0; ?>"
                 data-infinite="<?php echo !empty($a['infinite']) ? 1 : 0; ?>"
                 data-visual-direction="<?php echo esc_attr($a['visual_direction']); ?>"
                 style="--at-image-aspect: <?php echo esc_attr($aspect_ratio); ?>;">
                <?php foreach ($a['years'] as $entry):
                    $year  = isset($entry['year']) ? (string) $entry['year'] : '';
                    if ($year === '') continue;

                    $label = !empty($entry['label']) ? $entry['label'] : $year;
                    $count = isset($entry['count']) ? (int) $entry['count'] : 0;

                    if (!empty($entry['url'])) {
                        $href = $entry['url'];
                    } else {
                        $base = !empty($a['base_url']) ? $a['base_url'] : '';
                        $href = add_query_arg($a['param'], $year, $base);
                    }

                    $is_active = ($current !== '' && $current === (string) $year);
                    $item_classes = 'at-item' . ($is_active ? ' at-item--active' : '');
                ?>
                    <a href="<?php echo esc_url($href); ?>" class="<?php echo esc_attr($item_classes); ?>">
                        <span class="at-marker">
                            <?php self::render_marker($a); ?>
                        </span>
                        <span class="at-year"><?php echo esc_html($label); ?></span>
                        <?php if (!empty($a['show_counts'])):
                            $count_text = str_replace('{count}', number_format_i18n($count), $a['count_format']);
                        ?>
                            <span class="at-count"><?php echo esc_html($count_text); ?></span>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    private static function render_marker(array $a) {
        if ($a['marker_type'] === 'icon') {
            // SVG icons use currentColor; CSS variables drive the colour.
            echo '<span class="at-icon at-icon--default">' . self::get_marker_svg($a['marker_icon']) . '</span>';
            echo '<span class="at-icon at-icon--hover">'   . self::get_marker_svg($a['marker_icon']) . '</span>';
            return;
        }

        // Image marker.
        $img       = $a['image'];
        $img_hover = $a['image_hover'];
        $tint      = !empty($a['tint_image']);

        if ($tint && $img !== '') {
            // Tinted: image used as a mask, colour comes from --at-marker-color.
            echo '<span class="at-img-mask at-img--default" style="--at-mask-img: url(\'' . esc_url($img) . '\');"></span>';
            if ($img_hover !== '') {
                echo '<span class="at-img-mask at-img--hover" style="--at-mask-img: url(\'' . esc_url($img_hover) . '\');"></span>';
            }
        } else {
            if ($img !== '')       echo '<img class="at-img at-img--default" src="' . esc_url($img) . '" alt="" />';
            if ($img_hover !== '') echo '<img class="at-img at-img--hover" src="' . esc_url($img_hover) . '" alt="" />';
        }
    }

    public static function get_marker_svg($icon) {
        $svgs = [
            'pin'     => '<svg viewBox="0 0 30 60" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="xMidYMin meet">
                <circle cx="15" cy="13" r="10" fill="none" stroke="currentColor" stroke-width="4"/>
                <line x1="15" y1="23" x2="15" y2="50" stroke="currentColor" stroke-width="2" stroke-opacity="0.55"/>
            </svg>',
            'dot'     => '<svg viewBox="0 0 30 30" xmlns="http://www.w3.org/2000/svg"><circle cx="15" cy="15" r="11" fill="currentColor"/></svg>',
            'ring'    => '<svg viewBox="0 0 30 30" xmlns="http://www.w3.org/2000/svg"><circle cx="15" cy="15" r="10" fill="none" stroke="currentColor" stroke-width="4"/></svg>',
            'square'  => '<svg viewBox="0 0 30 30" xmlns="http://www.w3.org/2000/svg"><rect x="4" y="4" width="22" height="22" fill="currentColor"/></svg>',
            'diamond' => '<svg viewBox="0 0 30 30" xmlns="http://www.w3.org/2000/svg"><polygon points="15,2 28,15 15,28 2,15" fill="currentColor"/></svg>',
            'star'    => '<svg viewBox="0 0 30 30" xmlns="http://www.w3.org/2000/svg"><polygon points="15,2 18.6,11.4 28.5,11.8 20.7,18 23.5,27.5 15,22 6.5,27.5 9.3,18 1.5,11.8 11.4,11.4" fill="currentColor"/></svg>',
        ];
        return isset($svgs[$icon]) ? $svgs[$icon] : $svgs['pin'];
    }

    public static function get_years_for_term($term_id, $post_type = 'post') {
        global $wpdb;
        $term_id = (int) $term_id;
        if ($term_id <= 0) return [];

        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT YEAR(p.post_date) AS year, COUNT(DISTINCT p.ID) AS post_count
             FROM {$wpdb->posts} p
             INNER JOIN {$wpdb->term_relationships} tr ON p.ID = tr.object_id
             INNER JOIN {$wpdb->term_taxonomy} tt ON tr.term_taxonomy_id = tt.term_taxonomy_id
             WHERE p.post_status = 'publish'
               AND tt.term_id = %d
               AND p.post_type = %s
             GROUP BY YEAR(p.post_date)
             ORDER BY year ASC",
            $term_id, $post_type
        ));

        $out = [];
        if ($rows) {
            foreach ($rows as $row) {
                $out[(int) $row->year] = (int) $row->post_count;
            }
        }
        return $out;
    }
}

Archive_Timeline_Elementor_Plugin::instance();
