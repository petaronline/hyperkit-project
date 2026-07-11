<?php
/**
 * HyperKit Scrolling Text Reveal widget.
 *
 * Renders a block of text whose units (characters, words, or lines) animate
 * in as the reader scrolls. The widget itself just emits semantic HTML +
 * a JSON config blob; all splitting, measurement, and animation happens
 * client-side. Lines are detected after layout via getBoundingClientRect()
 * and re-grouped on resize via ResizeObserver — which is why this works
 * with any font, size, or width without configuration.
 *
 * @package HyperKit\Modules\ScrollingTextReveal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Repeater;

class HK_Scrolling_Text_Reveal_Widget extends HK_Widget_Base {

	public function get_name() {
		return 'hk_scrolling_text_reveal';
	}

	public function get_title() {
		return __( 'Scrolling Text Reveal', 'hyperkit' );
	}

	public function get_icon() {
		return 'hk-widget-icon hk-widget-icon--eye-table';
	}

	public function get_keywords() {
		return array( 'text', 'reveal', 'scroll', 'animate', 'blur', 'stagger', 'split', 'hyperkit' );
	}

	public function get_script_depends() {
		return array( HK_Module_ScrollingTextReveal::HANDLE_JS );
	}

	public function get_style_depends() {
		return array( HK_Module_ScrollingTextReveal::HANDLE_CSS );
	}

	protected function register_controls() {

		/* =====================================================================
		 * CONTENT — Text
		 * ===================================================================== */
		$this->start_controls_section( 'section_text', array(
			'label' => __( 'Text', 'hyperkit' ),
			'tab'   => Controls_Manager::TAB_CONTENT,
		) );

		$this->add_control( 'text', array(
			'label'       => __( 'Text', 'hyperkit' ),
			'type'        => Controls_Manager::TEXTAREA,
			'rows'        => 5,
			'default'     => __( 'Bring your text to life with smooth scroll-based animations.', 'hyperkit' ),
			'dynamic'     => array( 'active' => true ),
			'placeholder' => __( 'Your text here…', 'hyperkit' ),
		) );

		$this->add_control( 'tag', array(
			'label'   => __( 'HTML Tag', 'hyperkit' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'h2',
			'options' => array(
				'h1'   => 'H1',
				'h2'   => 'H2',
				'h3'   => 'H3',
				'h4'   => 'H4',
				'h5'   => 'H5',
				'h6'   => 'H6',
				'p'    => 'P',
				'div'  => 'DIV',
				'span' => 'SPAN',
			),
		) );

		$this->add_responsive_control( 'align', array(
			'label'     => __( 'Alignment', 'hyperkit' ),
			'type'      => Controls_Manager::CHOOSE,
			'options'   => array(
				'left'   => array( 'title' => __( 'Left',   'hyperkit' ), 'icon' => 'eicon-text-align-left'   ),
				'center' => array( 'title' => __( 'Center', 'hyperkit' ), 'icon' => 'eicon-text-align-center' ),
				'right'  => array( 'title' => __( 'Right',  'hyperkit' ), 'icon' => 'eicon-text-align-right'  ),
			),
			'default'   => 'left',
			'selectors' => array(
				'{{WRAPPER}} .hk-str' => 'text-align: {{VALUE}};',
			),
		) );

		$this->end_controls_section();

		/* =====================================================================
		 * CONTENT — Animation
		 * ===================================================================== */
		$this->start_controls_section( 'section_animation', array(
			'label' => __( 'Animation', 'hyperkit' ),
			'tab'   => Controls_Manager::TAB_CONTENT,
		) );

		$this->add_control( 'mode', array(
			'label'       => __( 'Animate by', 'hyperkit' ),
			'type'        => Controls_Manager::SELECT,
			'default'     => 'word',
			'options'     => array(
				'character' => __( 'Character', 'hyperkit' ),
				'word'      => __( 'Word',      'hyperkit' ),
				'line'      => __( 'Line',      'hyperkit' ),
				'element'   => __( 'Element (whole text)', 'hyperkit' ),
			),
			'description' => __( 'Lines are detected from the rendered layout and re-detected on resize.', 'hyperkit' ),
		) );

		$this->add_control( 'driver', array(
			'label'       => __( 'Driver', 'hyperkit' ),
			'type'        => Controls_Manager::SELECT,
			'default'     => 'scroll',
			'options'     => array(
				'scroll' => __( 'Scroll progress', 'hyperkit' ),
				'spring' => __( 'Spring (one-shot)', 'hyperkit' ),
			),
			'description' => __( '<strong>Scroll progress</strong> ties the animation to scroll position — scrolling back undoes it. <strong>Spring</strong> plays once when the text enters view.', 'hyperkit' ),
		) );

		$this->add_control( 'direction', array(
			'label'   => __( 'Reveal Direction', 'hyperkit' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'ltr',
			'options' => array(
				'ltr'    => __( 'Left → Right', 'hyperkit' ),
				'rtl'    => __( 'Right → Left', 'hyperkit' ),
				'random' => __( 'Random',       'hyperkit' ),
			),
		) );

		$this->add_control( 'stagger', array(
			'label'       => __( 'Stagger (per unit)', 'hyperkit' ),
			'type'        => Controls_Manager::SLIDER,
			'range'       => array( 'px' => array( 'min' => 0, 'max' => 0.2, 'step' => 0.005 ) ),
			'default'     => array( 'size' => 0.04 ),
			'description' => __( 'How much later each unit starts compared to the previous one (0–0.2 of total animation).', 'hyperkit' ),
		) );

		$this->add_control( 'duration', array(
			'label'     => __( 'Spring Duration (s)', 'hyperkit' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => array( 'px' => array( 'min' => 0.2, 'max' => 4, 'step' => 0.1 ) ),
			'default'   => array( 'size' => 1.2 ),
			'condition' => array( 'driver' => 'spring' ),
		) );

		$this->add_control( 'scroll_start', array(
			'label'       => __( 'Scroll Start', 'hyperkit' ),
			'type'        => Controls_Manager::SLIDER,
			'range'       => array( 'px' => array( 'min' => 0, 'max' => 1, 'step' => 0.05 ) ),
			'default'     => array( 'size' => 0.0 ),
			'condition'   => array( 'driver' => 'scroll' ),
			'description' => __( '0 = element bottom hits viewport bottom. 1 = element top hits viewport top.', 'hyperkit' ),
		) );

		$this->add_control( 'scroll_end', array(
			'label'     => __( 'Scroll End', 'hyperkit' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => array( 'px' => array( 'min' => 0, 'max' => 1, 'step' => 0.05 ) ),
			'default'   => array( 'size' => 0.6 ),
			'condition' => array( 'driver' => 'scroll' ),
		) );

		$this->add_control( 'trigger_selector', array(
			'label'       => __( 'Custom Trigger Selector', 'hyperkit' ),
			'type'        => Controls_Manager::TEXT,
			'default'     => '',
			'placeholder' => '#hero, .my-section',
			'description' => __( 'Optional. CSS selector of another element whose viewport-entry drives the animation. Leave empty to use the text itself.', 'hyperkit' ),
		) );

		$this->add_control( 'sticky', array(
			'label'        => __( 'Sticky Layout', 'hyperkit' ),
			'type'         => Controls_Manager::SWITCHER,
			'label_on'     => __( 'On',  'hyperkit' ),
			'label_off'    => __( 'Off', 'hyperkit' ),
			'default'      => '',
			'description'  => __( 'Pin the text to the viewport while it animates. Wrap this widget in a tall section for the scroll travel.', 'hyperkit' ),
			'return_value' => 'yes',
		) );

		$this->add_control( 'sticky_top', array(
			'label'      => __( 'Sticky Top Offset', 'hyperkit' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => array( 'px', '%', 'vh' ),
			'range'      => array(
				'px' => array( 'min' => 0, 'max' => 400 ),
				'vh' => array( 'min' => 0, 'max' => 100 ),
			),
			'default'    => array( 'unit' => 'vh', 'size' => 30 ),
			'condition'  => array( 'sticky' => 'yes' ),
			'selectors'  => array(
				'{{WRAPPER}} .hk-str-wrap' => 'top: {{SIZE}}{{UNIT}};',
			),
		) );

		$this->end_controls_section();

		/* =====================================================================
		 * CONTENT — Effects
		 * ===================================================================== */
		$this->start_controls_section( 'section_effects', array(
			'label' => __( 'Effects', 'hyperkit' ),
			'tab'   => Controls_Manager::TAB_CONTENT,
		) );

		$this->add_control( 'effect_blur', array(
			'label'        => __( 'Blur', 'hyperkit' ),
			'type'         => Controls_Manager::SWITCHER,
			'default'      => 'yes',
			'return_value' => 'yes',
		) );

		$this->add_control( 'blur_amount', array(
			'label'     => __( 'Blur Amount (px)', 'hyperkit' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
			'default'   => array( 'size' => 12 ),
			'condition' => array( 'effect_blur' => 'yes' ),
		) );

		$this->add_control( 'effect_translate', array(
			'label'        => __( 'Movement', 'hyperkit' ),
			'type'         => Controls_Manager::SWITCHER,
			'default'      => 'yes',
			'return_value' => 'yes',
		) );

		$this->add_control( 'translate_y', array(
			'label'     => __( 'Translate Y (px)', 'hyperkit' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => array( 'px' => array( 'min' => -200, 'max' => 200 ) ),
			'default'   => array( 'size' => 20 ),
			'condition' => array( 'effect_translate' => 'yes' ),
		) );

		$this->add_control( 'translate_x', array(
			'label'     => __( 'Translate X (px)', 'hyperkit' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => array( 'px' => array( 'min' => -200, 'max' => 200 ) ),
			'default'   => array( 'size' => 0 ),
			'condition' => array( 'effect_translate' => 'yes' ),
		) );

		$this->add_control( 'opacity_start', array(
			'label'   => __( 'Opacity Start', 'hyperkit' ),
			'type'    => Controls_Manager::SLIDER,
			'range'   => array( 'px' => array( 'min' => 0, 'max' => 1, 'step' => 0.05 ) ),
			'default' => array( 'size' => 0 ),
		) );

		$this->end_controls_section();

		/* =====================================================================
		 * STYLE — Color Stops
		 * ===================================================================== */
		$this->start_controls_section( 'section_color', array(
			'label' => __( 'Color Transition', 'hyperkit' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		) );

		$rep = new Repeater();
		$rep->add_control( 'stop_color', array(
			'label'   => __( 'Color', 'hyperkit' ),
			'type'    => Controls_Manager::COLOR,
			'default' => '#cccccc',
		) );

		$this->add_control( 'color_stops', array(
			'label'       => __( 'Color Stops (start → end)', 'hyperkit' ),
			'type'        => Controls_Manager::REPEATER,
			'fields'      => $rep->get_controls(),
			'default'     => array(
				array( 'stop_color' => '#cccccc' ),
				array( 'stop_color' => '#000000' ),
			),
			'title_field' => '{{{ stop_color }}}',
			'description' => __( 'Each unit interpolates through these colors as it animates in. Add a third stop for a 3-color ramp (e.g. gray → red → black).', 'hyperkit' ),
		) );

		$this->end_controls_section();

		/* =====================================================================
		 * STYLE — Typography
		 * ===================================================================== */
		$this->start_controls_section( 'section_typography', array(
			'label' => __( 'Typography', 'hyperkit' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		) );

		$this->add_group_control( Group_Control_Typography::get_type(), array(
			'name'     => 'typography',
			'selector' => '{{WRAPPER}} .hk-str',
		) );

		$this->add_responsive_control( 'max_width', array(
			'label'      => __( 'Max Width', 'hyperkit' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => array( 'px', '%', 'ch' ),
			'range'      => array(
				'px' => array( 'min' => 200, 'max' => 1600 ),
				'%'  => array( 'min' => 10,  'max' => 100  ),
				'ch' => array( 'min' => 10,  'max' => 100  ),
			),
			'default'    => array( 'unit' => 'px', 'size' => 880 ),
			'selectors'  => array(
				'{{WRAPPER}} .hk-str' => 'max-width: {{SIZE}}{{UNIT}}; margin-left: auto; margin-right: auto;',
			),
		) );

		$this->end_controls_section();
	}

	protected function render() {
		$s = $this->get_settings_for_display();

		// --- text + tag ---
		$text = isset( $s['text'] ) ? (string) $s['text'] : '';
		$tag  = isset( $s['tag'] ) && in_array( $s['tag'], array( 'h1','h2','h3','h4','h5','h6','p','div','span' ), true )
			? $s['tag']
			: 'h2';

		// --- color stops repeater → flat array of hex strings ---
		$colors = array();
		if ( ! empty( $s['color_stops'] ) && is_array( $s['color_stops'] ) ) {
			foreach ( $s['color_stops'] as $row ) {
				if ( ! empty( $row['stop_color'] ) ) {
					$colors[] = $row['stop_color'];
				}
			}
		}
		if ( count( $colors ) < 1 ) {
			$colors = array( '#cccccc', '#000000' );
		}
		// Single color → duplicate so JS can interpolate (start === end = no change).
		if ( count( $colors ) === 1 ) {
			$colors[] = $colors[0];
		}

		$config = array(
			'mode'           => $s['mode'],
			'driver'         => $s['driver'],
			'direction'      => $s['direction'],
			'stagger'        => isset( $s['stagger']['size']      ) ? floatval( $s['stagger']['size']      ) : 0.04,
			'duration'       => isset( $s['duration']['size']     ) ? floatval( $s['duration']['size']     ) : 1.2,
			'scrollStart'    => isset( $s['scroll_start']['size'] ) ? floatval( $s['scroll_start']['size'] ) : 0.0,
			'scrollEnd'      => isset( $s['scroll_end']['size']   ) ? floatval( $s['scroll_end']['size']   ) : 0.6,
			'triggerSel'     => trim( (string) ( $s['trigger_selector'] ?? '' ) ),
			'effectBlur'     => 'yes' === ( $s['effect_blur']      ?? '' ),
			'blurAmount'     => isset( $s['blur_amount']['size']  ) ? floatval( $s['blur_amount']['size']  ) : 12,
			'effectMove'     => 'yes' === ( $s['effect_translate'] ?? '' ),
			'translateY'     => isset( $s['translate_y']['size']  ) ? floatval( $s['translate_y']['size']  ) : 20,
			'translateX'     => isset( $s['translate_x']['size']  ) ? floatval( $s['translate_x']['size']  ) : 0,
			'opacityStart'   => isset( $s['opacity_start']['size']) ? floatval( $s['opacity_start']['size']) : 0,
			'colors'         => array_values( $colors ),
		);

		$is_sticky = ( 'yes' === ( $s['sticky'] ?? '' ) );

		$wrap_class = 'hk-str-wrap';
		if ( $is_sticky ) {
			$wrap_class .= ' hk-str-wrap--sticky';
		}

		// Render: a wrapper (for sticky positioning), then the semantic tag
		// itself. JS finds .hk-str via the data-hk-str config blob.
		$json = wp_json_encode( $config );

		$safe_text = esc_html( $text );
		?>
		<div class="<?php echo esc_attr( $wrap_class ); ?>">
			<<?php echo esc_attr( $tag ); ?> class="hk-str" data-hk-str="<?php echo esc_attr( $json ); ?>"><?php echo $safe_text; // already escaped above ?></<?php echo esc_attr( $tag ); ?>>
		</div>
		<?php
	}
}
