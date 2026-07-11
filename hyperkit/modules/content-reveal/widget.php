<?php
/**
 * Elementor widget: HyperKit Content Reveal on Hover.
 *
 * One card per widget instance. Place several side-by-side via Elementor
 * columns or a parent flex container.
 *
 * @package HyperKit\Modules\ContentReveal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;
use Elementor\Group_Control_Background;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Image_Size;
use Elementor\Group_Control_Typography;
use Elementor\Utils;

class HK_Content_Reveal_Widget extends HK_Widget_Base {

	public function get_name() {
		return 'hk_content_reveal';
	}

	public function get_title() {
		return __( 'Content Reveal on Hover', 'hyperkit' );
	}

	public function get_icon() {
		return 'hk-widget-icon hk-widget-icon--eye-dotted';
	}

	public function get_keywords() {
		return array( 'content', 'reveal', 'hover', 'card', 'overlay', 'image', 'box', 'hyperkit' );
	}

	public function get_style_depends() {
		return array( HK_Module_ContentReveal::HANDLE_CSS );
	}

	protected function register_controls() {

		/* ============================================================
		 * CONTENT — General
		 * ============================================================ */
		$this->start_controls_section(
			'section_general',
			array(
				'label' => __( 'General', 'hyperkit' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'image',
			array(
				'label'   => __( 'Image', 'hyperkit' ),
				'type'    => Controls_Manager::MEDIA,
				'default' => array(
					'url' => Utils::get_placeholder_image_src(),
				),
			)
		);

		$this->add_group_control(
			Group_Control_Image_Size::get_type(),
			array(
				'name'    => 'image',
				'default' => 'large',
			)
		);

		$this->add_control(
			'title',
			array(
				'label'       => __( 'Title', 'hyperkit' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Card Title', 'hyperkit' ),
				'label_block' => true,
			)
		);

		$this->add_control(
			'title_tag',
			array(
				'label'   => __( 'Title HTML tag', 'hyperkit' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'h3',
				'options' => array(
					'h1'   => 'H1',
					'h2'   => 'H2',
					'h3'   => 'H3',
					'h4'   => 'H4',
					'h5'   => 'H5',
					'h6'   => 'H6',
					'p'    => 'p',
					'div'  => 'div',
					'span' => 'span',
				),
			)
		);

		$this->add_control(
			'show_content',
			array(
				'label'        => __( 'Show description', 'hyperkit' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'separator'    => 'before',
			)
		);

		$this->add_control(
			'content',
			array(
				'label'     => __( 'Content', 'hyperkit' ),
				'type'      => Controls_Manager::WYSIWYG,
				'default'   => __( 'Add a short description here. This text reveals when the card is hovered.', 'hyperkit' ),
				'condition' => array( 'show_content' => 'yes' ),
			)
		);

		$this->add_control(
			'show_button',
			array(
				'label'        => __( 'Show button', 'hyperkit' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'separator'    => 'before',
			)
		);

		$this->add_control(
			'button_text',
			array(
				'label'     => __( 'Button text', 'hyperkit' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Learn more', 'hyperkit' ),
				'condition' => array( 'show_button' => 'yes' ),
			)
		);

		$this->add_control(
			'button_link',
			array(
				'label'       => __( 'Button link', 'hyperkit' ),
				'type'        => Controls_Manager::URL,
				'placeholder' => 'https://example.com',
				'default'     => array(
					'url'         => '',
					'is_external' => false,
					'nofollow'    => false,
				),
				'condition'   => array( 'show_button' => 'yes' ),
			)
		);

		$this->add_control(
			'card_link',
			array(
				'label'       => __( 'Card link (optional)', 'hyperkit' ),
				'description' => __( 'If set, the entire card becomes clickable. Disabled when the button is shown.', 'hyperkit' ),
				'type'        => Controls_Manager::URL,
				'placeholder' => 'https://example.com',
				'default'     => array(
					'url'         => '',
					'is_external' => false,
					'nofollow'    => false,
				),
				'condition'   => array( 'show_button!' => 'yes' ),
				'separator'   => 'before',
			)
		);

		$this->end_controls_section();

		/* ============================================================
		 * STYLE — General (card)
		 * ============================================================ */
		$this->start_controls_section(
			'section_style_general',
			array(
				'label' => __( 'General', 'hyperkit' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'card_min_height',
			array(
				'label'      => __( 'Min height', 'hyperkit' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'vh' ),
				'range'      => array(
					'px' => array( 'min' => 100, 'max' => 800 ),
					'vh' => array( 'min' => 10,  'max' => 100 ),
				),
				'default'    => array( 'unit' => 'px', 'size' => 320 ),
				'selectors'  => array(
					'{{WRAPPER}} .hk-cr-card' => 'min-height: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'card_radius',
			array(
				'label'      => __( 'Border radius', 'hyperkit' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'default'    => array(
					'unit'     => 'px',
					'top'      => 12,
					'right'    => 12,
					'bottom'   => 12,
					'left'     => 12,
					'isLinked' => true,
				),
				'selectors'  => array(
					'{{WRAPPER}} .hk-cr-card' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'card_shadow',
				'selector' => '{{WRAPPER}} .hk-cr-card',
			)
		);

		$this->add_responsive_control(
			'card_padding',
			array(
				'label'      => __( 'Body padding', 'hyperkit' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', '%' ),
				'default'    => array(
					'unit'     => 'px',
					'top'      => 24,
					'right'    => 24,
					'bottom'   => 24,
					'left'     => 24,
					'isLinked' => false,
				),
				'selectors'  => array(
					'{{WRAPPER}} .hk-cr-body' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'body_align',
			array(
				'label'     => __( 'Body alignment', 'hyperkit' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'flex-start' => array( 'title' => __( 'Top', 'hyperkit' ),    'icon' => 'eicon-v-align-top' ),
					'center'     => array( 'title' => __( 'Middle', 'hyperkit' ), 'icon' => 'eicon-v-align-middle' ),
					'flex-end'   => array( 'title' => __( 'Bottom', 'hyperkit' ), 'icon' => 'eicon-v-align-bottom' ),
				),
				'default'   => 'flex-end',
				'selectors' => array(
					'{{WRAPPER}} .hk-cr-card' => 'justify-content: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'text_align',
			array(
				'label'     => __( 'Text alignment', 'hyperkit' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'left'   => array( 'title' => __( 'Left', 'hyperkit' ),   'icon' => 'eicon-text-align-left' ),
					'center' => array( 'title' => __( 'Center', 'hyperkit' ), 'icon' => 'eicon-text-align-center' ),
					'right'  => array( 'title' => __( 'Right', 'hyperkit' ),  'icon' => 'eicon-text-align-right' ),
				),
				'default'   => 'left',
				'selectors' => array(
					'{{WRAPPER}} .hk-cr-body' => 'text-align: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();

		/* ============================================================
		 * STYLE — Transition
		 * ============================================================ */
		$this->start_controls_section(
			'section_style_transition',
			array(
				'label' => __( 'Transition', 'hyperkit' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'effect',
			array(
				'label'   => __( 'Reveal effect', 'hyperkit' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'slide-up',
				'options' => array(
					'fade'       => __( 'Fade', 'hyperkit' ),
					'slide-up'   => __( 'Slide up', 'hyperkit' ),
					'slide-down' => __( 'Slide down', 'hyperkit' ),
					'zoom'       => __( 'Zoom', 'hyperkit' ),
				),
			)
		);

		$this->add_control(
			'transition_speed',
			array(
				'label'     => __( 'Speed', 'hyperkit' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'normal',
				'options'   => array(
					'fast'   => __( 'Fast', 'hyperkit' ),
					'normal' => __( 'Normal', 'hyperkit' ),
					'slow'   => __( 'Slow', 'hyperkit' ),
				),
				'selectors_dictionary' => array(
					'fast'   => '--hk-cr-open: 320ms; --hk-cr-close: 220ms;',
					'normal' => '--hk-cr-open: 480ms; --hk-cr-close: 320ms;',
					'slow'   => '--hk-cr-open: 700ms; --hk-cr-close: 480ms;',
				),
				'selectors' => array(
					'{{WRAPPER}} .hk-cr-card' => '{{VALUE}}',
				),
			)
		);

		$this->end_controls_section();

		/* ============================================================
		 * STYLE — Image
		 * ============================================================ */
		$this->start_controls_section(
			'section_style_image',
			array(
				'label' => __( 'Image', 'hyperkit' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'image_fit',
			array(
				'label'     => __( 'Fit', 'hyperkit' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'cover',
				'options'   => array(
					'cover'   => __( 'Cover (fill, may crop)', 'hyperkit' ),
					'contain' => __( 'Contain (preserve aspect)', 'hyperkit' ),
				),
				'selectors' => array(
					'{{WRAPPER}} .hk-cr-image img' => 'object-fit: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'image_hover_scale',
			array(
				'label'      => __( 'Hover zoom', 'hyperkit' ),
				'description'=> __( '1 = no zoom. 1.05 = subtle zoom. 1.2 = strong zoom.', 'hyperkit' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( '' ),
				'range'      => array( '' => array( 'min' => 1, 'max' => 1.5, 'step' => 0.01 ) ),
				'default'    => array( 'size' => 1.05 ),
				'selectors'  => array(
					'{{WRAPPER}} .hk-cr-card:hover .hk-cr-image img' => 'transform: scale({{SIZE}});',
				),
			)
		);

		$this->end_controls_section();

		/* ============================================================
		 * STYLE — Overlay
		 * ============================================================ */
		$this->start_controls_section(
			'section_style_overlay',
			array(
				'label' => __( 'Overlay', 'hyperkit' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->start_controls_tabs( 'overlay_tabs' );

		$this->start_controls_tab( 'overlay_tab_normal', array( 'label' => __( 'Normal', 'hyperkit' ) ) );

		$this->add_group_control(
			Group_Control_Background::get_type(),
			array(
				'name'     => 'overlay_bg',
				'types'    => array( 'classic', 'gradient' ),
				'selector' => '{{WRAPPER}} .hk-cr-overlay',
				'fields_options' => array(
					'background' => array( 'default' => 'classic' ),
					'color'      => array( 'default' => 'rgba(15,23,42,0.45)' ),
				),
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab( 'overlay_tab_hover', array( 'label' => __( 'Hover', 'hyperkit' ) ) );

		$this->add_group_control(
			Group_Control_Background::get_type(),
			array(
				'name'     => 'overlay_bg_hover',
				'types'    => array( 'classic', 'gradient' ),
				'selector' => '{{WRAPPER}} .hk-cr-card:hover .hk-cr-overlay',
				'fields_options' => array(
					'background' => array( 'default' => 'classic' ),
					'color'      => array( 'default' => 'rgba(15,23,42,0.7)' ),
				),
			)
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->end_controls_section();

		/* ============================================================
		 * STYLE — Title
		 * ============================================================ */
		$this->start_controls_section(
			'section_style_title',
			array(
				'label' => __( 'Title', 'hyperkit' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'title_typography',
				'selector' => '{{WRAPPER}} .hk-cr-title',
			)
		);

		$this->add_control(
			'title_color',
			array(
				'label'     => __( 'Color', 'hyperkit' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array(
					'{{WRAPPER}} .hk-cr-title' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'title_color_hover',
			array(
				'label'     => __( 'Color on hover', 'hyperkit' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => array(
					'{{WRAPPER}} .hk-cr-card:hover .hk-cr-title' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'title_margin',
			array(
				'label'      => __( 'Spacing below', 'hyperkit' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 8 ),
				'selectors'  => array(
					'{{WRAPPER}} .hk-cr-title' => 'margin: 0 0 {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();

		/* ============================================================
		 * STYLE — Text
		 * ============================================================ */
		$this->start_controls_section(
			'section_style_text',
			array(
				'label'     => __( 'Text', 'hyperkit' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'show_content' => 'yes' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'text_typography',
				'selector' => '{{WRAPPER}} .hk-cr-text',
			)
		);

		$this->add_control(
			'text_color',
			array(
				'label'     => __( 'Color', 'hyperkit' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => 'rgba(255,255,255,0.92)',
				'selectors' => array(
					'{{WRAPPER}} .hk-cr-text' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'text_margin',
			array(
				'label'      => __( 'Spacing below', 'hyperkit' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 16 ),
				'selectors'  => array(
					'{{WRAPPER}} .hk-cr-text' => 'margin: 0 0 {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();

		/* ============================================================
		 * STYLE — Button
		 * ============================================================ */
		$this->start_controls_section(
			'section_style_button',
			array(
				'label'     => __( 'Button', 'hyperkit' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'show_button' => 'yes' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'button_typography',
				'selector' => '{{WRAPPER}} .hk-cr-button',
			)
		);

		$this->add_responsive_control(
			'button_padding',
			array(
				'label'      => __( 'Padding', 'hyperkit' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'default'    => array(
					'unit'     => 'px',
					'top'      => 10,
					'right'    => 20,
					'bottom'   => 10,
					'left'     => 20,
					'isLinked' => false,
				),
				'selectors'  => array(
					'{{WRAPPER}} .hk-cr-button' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'button_radius',
			array(
				'label'      => __( 'Border radius', 'hyperkit' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'default'    => array(
					'unit'     => 'px',
					'top'      => 4,
					'right'    => 4,
					'bottom'   => 4,
					'left'     => 4,
					'isLinked' => true,
				),
				'selectors'  => array(
					'{{WRAPPER}} .hk-cr-button' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->start_controls_tabs( 'button_color_tabs' );

		$this->start_controls_tab( 'button_tab_normal', array( 'label' => __( 'Normal', 'hyperkit' ) ) );

		$this->add_control(
			'button_color',
			array(
				'label'     => __( 'Text color', 'hyperkit' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#0f172a',
				'selectors' => array(
					'{{WRAPPER}} .hk-cr-button' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'button_bg',
			array(
				'label'     => __( 'Background', 'hyperkit' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array(
					'{{WRAPPER}} .hk-cr-button' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'button_border',
				'selector' => '{{WRAPPER}} .hk-cr-button',
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab( 'button_tab_hover', array( 'label' => __( 'Hover', 'hyperkit' ) ) );

		$this->add_control(
			'button_color_hover',
			array(
				'label'     => __( 'Text color', 'hyperkit' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array(
					'{{WRAPPER}} .hk-cr-button:hover' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'button_bg_hover',
			array(
				'label'     => __( 'Background', 'hyperkit' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#0f172a',
				'selectors' => array(
					'{{WRAPPER}} .hk-cr-button:hover' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'button_border_color_hover',
			array(
				'label'     => __( 'Border color', 'hyperkit' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => array(
					'{{WRAPPER}} .hk-cr-button:hover' => 'border-color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->end_controls_section();
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$effect   = isset( $settings['effect'] ) ? $settings['effect'] : 'slide-up';
		$tag      = isset( $settings['title_tag'] ) ? $settings['title_tag'] : 'h3';
		$tag      = in_array( $tag, array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'div', 'span' ), true ) ? $tag : 'h3';

		$show_button = ( 'yes' === ( isset( $settings['show_button'] ) ? $settings['show_button'] : '' ) );
		$button_url  = $show_button && ! empty( $settings['button_link']['url'] ) ? $settings['button_link'] : null;
		$card_url    = ( ! $show_button && ! empty( $settings['card_link']['url'] ) ) ? $settings['card_link'] : null;

		$this->add_render_attribute(
			'card',
			'class',
			array( 'hk-cr-card', 'hk-cr-card--' . sanitize_html_class( $effect ) )
		);

		// Optional whole-card link.
		$card_open  = '';
		$card_close = '';
		if ( $card_url ) {
			$rel = array();
			if ( ! empty( $card_url['is_external'] ) ) { $rel[] = 'noopener'; $rel[] = 'noreferrer'; }
			if ( ! empty( $card_url['nofollow'] ) )    { $rel[] = 'nofollow'; }
			$rel_attr    = $rel ? ' rel="' . esc_attr( implode( ' ', $rel ) ) . '"' : '';
			$target_attr = ! empty( $card_url['is_external'] ) ? ' target="_blank"' : '';
			$card_open   = '<a class="hk-cr-cardlink" href="' . esc_url( $card_url['url'] ) . '"' . $target_attr . $rel_attr . '>';
			$card_close  = '</a>';
		}

		$image_html = '';
		if ( ! empty( $settings['image']['url'] ) || ! empty( $settings['image']['id'] ) ) {
			$image_html = Group_Control_Image_Size::get_attachment_image_html( $settings, 'image', 'image' );
		}
		?>
		<?php echo $card_open; ?>
		<div <?php echo $this->get_render_attribute_string( 'card' ); ?>>
			<?php if ( $image_html ) : ?>
				<div class="hk-cr-image"><?php echo $image_html; ?></div>
			<?php endif; ?>

			<div class="hk-cr-overlay" aria-hidden="true"></div>

			<div class="hk-cr-body">
				<?php if ( ! empty( $settings['title'] ) ) :
					printf(
						'<%1$s class="hk-cr-title">%2$s</%1$s>',
						esc_attr( $tag ),
						esc_html( $settings['title'] )
					);
				endif; ?>

				<?php
				$show_content = ( 'yes' === ( isset( $settings['show_content'] ) ? $settings['show_content'] : 'yes' ) );
				$has_content  = $show_content && ! empty( $settings['content'] );
				$has_button   = $show_button && ! empty( $settings['button_text'] );
				?>

				<?php if ( $has_content || $has_button ) : ?>
					<div class="hk-cr-reveal">
						<?php if ( $has_content ) : ?>
							<div class="hk-cr-text"><?php echo wp_kses_post( $settings['content'] ); ?></div>
						<?php endif; ?>

						<?php if ( $has_button ) :
							$href     = $button_url ? esc_url( $button_url['url'] ) : '#';
							$external = $button_url && ! empty( $button_url['is_external'] );
							$nofollow = $button_url && ! empty( $button_url['nofollow'] );
							$rel      = array();
							if ( $external ) { $rel[] = 'noopener'; $rel[] = 'noreferrer'; }
							if ( $nofollow ) { $rel[] = 'nofollow'; }
							?>
							<a class="hk-cr-button"
							   href="<?php echo $href; ?>"
							   <?php if ( $external ) : ?>target="_blank"<?php endif; ?>
							   <?php if ( $rel ) : ?>rel="<?php echo esc_attr( implode( ' ', $rel ) ); ?>"<?php endif; ?>>
								<?php echo esc_html( $settings['button_text'] ); ?>
							</a>
						<?php endif; ?>
					</div>
				<?php endif; ?>
			</div>
		</div>
		<?php echo $card_close; ?>
		<?php
	}
}
