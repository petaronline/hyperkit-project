<?php
/**
 * HyperKit Highlight Cycle widget.
 *
 * Two modes:
 *   1. Cycle  — loops through the words repeater forever. A colored
 *               bar wipes in to hide the current word, the text swaps,
 *               and the bar wipes out to reveal the new one.
 *   2. Reveal — fires once on scroll-into-view. The bar wipes in over
 *               empty space, the (single) word appears beneath it,
 *               and the bar wipes out. No looping.
 *
 * In both modes the structure is: leading text + cycling/revealed
 * word + (optional) trailing text. Per-word colors apply to the bar,
 * not the word text — text color is a single setting that applies to
 * all cycled words.
 *
 * @package HyperKit\Modules\HighlightCycle
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;
use Elementor\Repeater;
use Elementor\Group_Control_Typography;

class HK_Highlight_Cycle_Widget extends HK_Widget_Base {

	public function get_name() {
		return 'hk_highlight_cycle';
	}

	public function get_title() {
		return __( 'Highlight Cycle', 'hyperkit' );
	}

	public function get_icon() {
		return 'hk-widget-icon hk-widget-icon--highlight';
	}

	public function get_keywords() {
		return array( 'highlight', 'marker', 'cycle', 'reveal', 'animated', 'headline', 'hyperkit' );
	}

	public function get_style_depends() {
		return array( HK_Module_HighlightCycle::HANDLE_CSS );
	}

	public function get_script_depends() {
		return array( HK_Module_HighlightCycle::HANDLE_JS );
	}

	protected function register_controls() {
		$this->register_content_text();
		$this->register_content_animation();
		$this->register_style_typography();
		$this->register_style_bar();
	}

	/* =====================================================================
	 * CONTENT — Text + Words
	 * ===================================================================== */
	private function register_content_text() {
		$this->start_controls_section( 'section_text', array(
			'label' => __( 'Text', 'hyperkit' ),
			'tab'   => Controls_Manager::TAB_CONTENT,
		) );

		$this->add_control( 'mode', array(
			'label'   => __( 'Mode', 'hyperkit' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'cycle',
			'options' => array(
				'cycle'  => __( 'Cycle through words (loop)', 'hyperkit' ),
				'reveal' => __( 'One-shot reveal on scroll', 'hyperkit' ),
			),
			'description' => __( 'Cycle: a bar wipes across a cycling word on a loop. Reveal: a bar wipes across each line of the headline once when it scrolls into view.', 'hyperkit' ),
		) );

		/* ----- Cycle mode fields ----- */

		$this->add_control( 'leading_text', array(
			'label'       => __( 'Leading text', 'hyperkit' ),
			'type'        => Controls_Manager::TEXTAREA,
			'rows'        => 2,
			'default'     => 'Studio made to help you',
			'placeholder' => __( 'Text before the cycling word', 'hyperkit' ),
			'description' => __( 'The fixed text that appears before the cycling word.', 'hyperkit' ),
			'condition'   => array( 'mode' => 'cycle' ),
		) );

		$this->add_control( 'trailing_text', array(
			'label'       => __( 'Trailing text (optional)', 'hyperkit' ),
			'type'        => Controls_Manager::TEXTAREA,
			'rows'        => 2,
			'default'     => '',
			'placeholder' => __( 'Text after the cycling word', 'hyperkit' ),
			'description' => __( 'Anything that comes after the cycling word. Leave blank if the cycling word ends the headline.', 'hyperkit' ),
			'condition'   => array( 'mode' => 'cycle' ),
		) );

		$repeater = new Repeater();

		$repeater->add_control( 'word', array(
			'label'       => __( 'Word(s)', 'hyperkit' ),
			'type'        => Controls_Manager::TEXT,
			'default'     => '',
			'label_block' => true,
		) );

		$repeater->add_control( 'bar_color', array(
			'label'       => __( 'Bar color (optional)', 'hyperkit' ),
			'type'        => Controls_Manager::COLOR,
			'default'     => '',
			'description' => __( 'Leave blank to use the global bar color.', 'hyperkit' ),
		) );

		$this->add_control( 'words', array(
			'label'       => __( 'Words', 'hyperkit' ),
			'type'        => Controls_Manager::REPEATER,
			'fields'      => $repeater->get_controls(),
			'default'     => array(
				array( 'word' => 'shine brighter', 'bar_color' => '' ),
				array( 'word' => 'grow bigger',    'bar_color' => '' ),
				array( 'word' => 'look nicer',     'bar_color' => '' ),
			),
			'title_field' => '{{{ word }}}',
			'condition'   => array( 'mode' => 'cycle' ),
		) );

		/* ----- Reveal mode field ----- */

		$this->add_control( 'reveal_text', array(
			'label'       => __( 'Headline text', 'hyperkit' ),
			'type'        => Controls_Manager::TEXTAREA,
			'rows'        => 4,
			'default'     => 'All your customer context in one place',
			'description' => __( 'Each browser line wraps into its own row, and the bar wipes across each row in sequence.', 'hyperkit' ),
			'condition'   => array( 'mode' => 'reveal' ),
		) );

		/* ----- Shared ----- */

		$this->add_control( 'html_tag', array(
			'label'   => __( 'HTML tag', 'hyperkit' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'h1',
			'options' => array(
				'h1'  => 'H1',
				'h2'  => 'H2',
				'h3'  => 'H3',
				'h4'  => 'H4',
				'h5'  => 'H5',
				'h6'  => 'H6',
				'p'   => 'p',
				'div' => 'div',
			),
		) );

		$this->add_control( 'align', array(
			'label'   => __( 'Alignment', 'hyperkit' ),
			'type'    => Controls_Manager::CHOOSE,
			'options' => array(
				'left'   => array( 'title' => __( 'Left', 'hyperkit' ),   'icon' => 'eicon-text-align-left' ),
				'center' => array( 'title' => __( 'Center', 'hyperkit' ), 'icon' => 'eicon-text-align-center' ),
				'right'  => array( 'title' => __( 'Right', 'hyperkit' ),  'icon' => 'eicon-text-align-right' ),
			),
			'default' => 'left',
			'selectors' => array(
				'{{WRAPPER}} .hk-hc' => 'text-align: {{VALUE}};',
			),
		) );

		$this->end_controls_section();
	}

	/* =====================================================================
	 * CONTENT — Animation
	 * ===================================================================== */
	private function register_content_animation() {
		$this->start_controls_section( 'section_animation', array(
			'label' => __( 'Animation', 'hyperkit' ),
			'tab'   => Controls_Manager::TAB_CONTENT,
		) );

		$this->add_control( 'direction', array(
			'label'   => __( 'Wipe direction', 'hyperkit' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'right',
			'options' => array(
				'right' => __( 'Left → Right', 'hyperkit' ),
				'left'  => __( 'Right → Left', 'hyperkit' ),
				'down'  => __( 'Top → Bottom', 'hyperkit' ),
				'up'    => __( 'Bottom → Top', 'hyperkit' ),
			),
		) );

		$this->add_control( 'hold_duration', array(
			'label'   => __( 'Hold (ms) — between cycles', 'hyperkit' ),
			'type'    => Controls_Manager::NUMBER,
			'default' => 1800,
			'min'     => 200,
			'max'     => 10000,
			'step'    => 50,
			'condition' => array( 'mode' => 'cycle' ),
		) );

		$this->add_control( 'transition_duration', array(
			'label'   => __( 'Transition (ms) — single wipe pass', 'hyperkit' ),
			'type'    => Controls_Manager::NUMBER,
			'default' => 600,
			'min'     => 100,
			'max'     => 3000,
			'step'    => 50,
			'description' => __( 'One pass = bar wipes in. The full cover + reveal takes about 2× this value.', 'hyperkit' ),
		) );

		$this->add_control( 'line_stagger', array(
			'label'       => __( 'Stagger between lines (ms)', 'hyperkit' ),
			'type'        => Controls_Manager::NUMBER,
			'default'     => 150,
			'min'         => 0,
			'max'         => 2000,
			'step'        => 25,
			'description' => __( 'Reveal mode only. How long after one line starts before the next begins. 0 = all lines reveal simultaneously.', 'hyperkit' ),
			'condition'   => array( 'mode' => 'reveal' ),
		) );

		$this->add_control( 'reveal_delay', array(
			'label'   => __( 'Reveal delay (ms)', 'hyperkit' ),
			'type'    => Controls_Manager::NUMBER,
			'default' => 200,
			'min'     => 0,
			'max'     => 5000,
			'step'    => 50,
			'description' => __( 'Wait this long after scrolling into view before starting.', 'hyperkit' ),
			'condition' => array( 'mode' => 'reveal' ),
		) );

		$this->add_control( 'pause_on_hover', array(
			'label'        => __( 'Pause on hover', 'hyperkit' ),
			'type'         => Controls_Manager::SWITCHER,
			'default'      => '',
			'return_value' => 'yes',
			'condition'    => array( 'mode' => 'cycle' ),
		) );

		$this->end_controls_section();
	}

	/* =====================================================================
	 * STYLE — Typography
	 * ===================================================================== */
	private function register_style_typography() {
		$this->start_controls_section( 'section_style_typography', array(
			'label' => __( 'Typography', 'hyperkit' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		) );

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'typography',
				'selector' => '{{WRAPPER}} .hk-hc',
			)
		);

		$this->add_control( 'base_color', array(
			'label'     => __( 'Text color (leading + trailing)', 'hyperkit' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '',
			'selectors' => array(
				'{{WRAPPER}} .hk-hc' => 'color: {{VALUE}};',
			),
		) );

		$this->add_control( 'word_color', array(
			'label'     => __( 'Cycling word text color', 'hyperkit' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '',
			'selectors' => array(
				'{{WRAPPER}} .hk-hc__word' => 'color: {{VALUE}};',
			),
			'description' => __( 'Defaults to the text color above. Same color used for every word — only the bar color changes per word.', 'hyperkit' ),
		) );

		$this->end_controls_section();
	}

	/* =====================================================================
	 * STYLE — Bar
	 * ===================================================================== */
	private function register_style_bar() {
		$this->start_controls_section( 'section_style_bar', array(
			'label' => __( 'Bar', 'hyperkit' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		) );

		$this->add_control( 'bar_color_default', array(
			'label'     => __( 'Default bar color', 'hyperkit' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#764BBF',
			'description' => __( 'Used for any word that has no individual color set in the repeater.', 'hyperkit' ),
			'selectors' => array(
				'{{WRAPPER}} .hk-hc__bar' => '--hk-hc-bar-default: {{VALUE}};',
			),
		) );

		$this->add_responsive_control( 'bar_padding_y', array(
			'label'      => __( 'Vertical padding around bar', 'hyperkit' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => array( 'px', 'em' ),
			'range'      => array(
				'px' => array( 'min' => 0, 'max' => 40 ),
				'em' => array( 'min' => 0, 'max' => 1, 'step' => 0.05 ),
			),
			'default'    => array( 'unit' => 'em', 'size' => 0.05 ),
			'description' => __( 'Extra space above and below the word that the bar covers.', 'hyperkit' ),
			'selectors'   => array(
				'{{WRAPPER}} .hk-hc__cycle' => '--hk-hc-bar-py: {{SIZE}}{{UNIT}};',
			),
		) );

		$this->add_responsive_control( 'bar_padding_x', array(
			'label'      => __( 'Horizontal padding around bar', 'hyperkit' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => array( 'px', 'em' ),
			'range'      => array(
				'px' => array( 'min' => 0, 'max' => 40 ),
				'em' => array( 'min' => 0, 'max' => 1, 'step' => 0.05 ),
			),
			'default'    => array( 'unit' => 'em', 'size' => 0.15 ),
			'selectors'  => array(
				'{{WRAPPER}} .hk-hc__cycle' => '--hk-hc-bar-px: {{SIZE}}{{UNIT}};',
			),
		) );

		$this->add_control( 'bar_radius', array(
			'label'      => __( 'Bar corner radius', 'hyperkit' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => array( 'px', 'em' ),
			'range'      => array(
				'px' => array( 'min' => 0, 'max' => 50 ),
				'em' => array( 'min' => 0, 'max' => 2, 'step' => 0.05 ),
			),
			'default'    => array( 'unit' => 'em', 'size' => 0.1 ),
			'selectors'  => array(
				'{{WRAPPER}} .hk-hc__bar' => 'border-radius: {{SIZE}}{{UNIT}};',
			),
		) );

		$this->end_controls_section();
	}

	/* =====================================================================
	 * RENDER
	 * ===================================================================== */
	protected function render() {
		$s    = $this->get_settings_for_display();
		$mode = ( $s['mode'] ?? 'cycle' ) === 'reveal' ? 'reveal' : 'cycle';

		if ( $mode === 'cycle' ) {
			$this->render_cycle( $s );
		} else {
			$this->render_reveal( $s );
		}
	}

	private function render_cycle( $s ) {
		$words = array();
		if ( ! empty( $s['words'] ) && is_array( $s['words'] ) ) {
			foreach ( $s['words'] as $row ) {
				$word = isset( $row['word'] ) ? trim( (string) $row['word'] ) : '';
				if ( $word === '' ) continue;
				$words[] = array(
					'word'  => $word,
					'color' => isset( $row['bar_color'] ) ? (string) $row['bar_color'] : '',
				);
			}
		}

		if ( empty( $words ) ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<div class="hk-hc hk-hc--empty" style="padding:16px;border:1px dashed #ccc;border-radius:8px;color:#666;">'
					. esc_html__( 'Add at least one word in the Words repeater to see the headline.', 'hyperkit' )
					. '</div>';
			}
			return;
		}

		$tag = $this->allowed_tag( $s['html_tag'] ?? 'h1' );

		$config = array(
			'mode'        => 'cycle',
			'direction'   => in_array( $s['direction'] ?? 'right', array( 'left', 'right', 'up', 'down' ), true ) ? $s['direction'] : 'right',
			'hold'        => max( 200, min( 10000, (int) ( $s['hold_duration']       ?? 1800 ) ) ),
			'transition'  => max( 100, min( 3000,  (int) ( $s['transition_duration'] ?? 600  ) ) ),
			'pauseHover'  => ( $s['pause_on_hover'] ?? '' ) === 'yes',
			'words'       => array_values( $words ),
		);
		$config_json = wp_json_encode( $config );

		$wrap_classes = array( 'hk-hc', 'hk-hc--cycle', 'hk-hc--dir-' . $config['direction'] );

		$leading     = (string) ( $s['leading_text']  ?? '' );
		$trailing    = (string) ( $s['trailing_text'] ?? '' );
		$first_color = $words[0]['color'] !== '' ? $words[0]['color'] : '';
		$bar_style   = $first_color !== '' ? ' style="--hk-hc-bar: ' . esc_attr( $first_color ) . ';"' : '';

		echo '<' . esc_attr( $tag ) . ' class="' . esc_attr( implode( ' ', $wrap_classes ) ) . '" data-hk-hc="' . esc_attr( $config_json ) . '">';

		if ( $leading !== '' ) {
			echo '<span class="hk-hc__lead">' . esc_html( $leading ) . ' </span>';
		}
		echo '<span class="hk-hc__cycle">';
		echo '<span class="hk-hc__word">' . esc_html( $words[0]['word'] ) . '</span>';
		echo '<span class="hk-hc__bar" aria-hidden="true"' . $bar_style . '></span>';
		echo '</span>';
		if ( $trailing !== '' ) {
			echo '<span class="hk-hc__trail"> ' . esc_html( $trailing ) . '</span>';
		}

		echo '</' . esc_attr( $tag ) . '>';
	}

	/**
	 * Reveal mode renders the headline as plain text. JS measures
	 * each rendered line's bounding rect at runtime and injects one
	 * bar per visible line, staggering the wipes.
	 *
	 * The bar color is taken from the first words[] entry if set,
	 * else the global default bar color (set via CSS variable).
	 */
	private function render_reveal( $s ) {
		$text = trim( (string) ( $s['reveal_text'] ?? '' ) );
		if ( $text === '' ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<div class="hk-hc hk-hc--empty" style="padding:16px;border:1px dashed #ccc;border-radius:8px;color:#666;">'
					. esc_html__( 'Add some headline text to see the reveal animation.', 'hyperkit' )
					. '</div>';
			}
			return;
		}

		// Bar color: take from the first repeater entry. (Repeater is
		// hidden in reveal mode in the UI but the saved value persists
		// — we still read entry zero for color continuity.)
		$first_color = '';
		if ( ! empty( $s['words'] ) && is_array( $s['words'] ) ) {
			$first_color = isset( $s['words'][0]['bar_color'] ) ? (string) $s['words'][0]['bar_color'] : '';
		}

		$tag = $this->allowed_tag( $s['html_tag'] ?? 'h1' );

		$config = array(
			'mode'        => 'reveal',
			'direction'   => in_array( $s['direction'] ?? 'right', array( 'left', 'right', 'up', 'down' ), true ) ? $s['direction'] : 'right',
			'transition'  => max( 100, min( 3000,  (int) ( $s['transition_duration'] ?? 600 ) ) ),
			'revealDelay' => max( 0,   min( 5000,  (int) ( $s['reveal_delay']        ?? 200 ) ) ),
			'lineStagger' => max( 0,   min( 2000,  (int) ( $s['line_stagger']        ?? 150 ) ) ),
		);
		$config_json = wp_json_encode( $config );

		$wrap_classes = array( 'hk-hc', 'hk-hc--reveal', 'hk-hc--dir-' . $config['direction'] );

		$style_attr = '';
		if ( $first_color !== '' ) {
			$style_attr = ' style="--hk-hc-bar: ' . esc_attr( $first_color ) . ';"';
		}

		// Convert author newlines to <br> so paragraph breaks the user
		// typed explicitly are preserved. Browser-wrapping happens within
		// each <br>-separated chunk.
		$rendered = nl2br( esc_html( $text ), false );

		echo '<' . esc_attr( $tag ) . ' class="' . esc_attr( implode( ' ', $wrap_classes ) ) . '" data-hk-hc="' . esc_attr( $config_json ) . '"' . $style_attr . '>';
		echo '<span class="hk-hc__text">' . $rendered . '</span>';
		// Bars will be injected by JS into .hk-hc__bars after layout.
		echo '<span class="hk-hc__bars" aria-hidden="true"></span>';
		echo '</' . esc_attr( $tag ) . '>';
	}

	private function allowed_tag( $tag ) {
		$allowed = array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'div' );
		$tag     = strtolower( (string) $tag );
		return in_array( $tag, $allowed, true ) ? $tag : 'h1';
	}
}
