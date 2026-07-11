<?php
/**
 * Elementor widget: HyperKit Logo Carousel.
 *
 * Uses Elementor's GALLERY control so logos can be bulk-added from the
 * media library in one click, like Elementor's built-in Image Carousel.
 *
 * @package HyperKit\Modules\LogoCarousel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Background;
use Elementor\Group_Control_Image_Size;

class HK_Logo_Carousel_Widget extends HK_Widget_Base {

	public function get_name() {
		return 'hk_logo_carousel';
	}

	public function get_title() {
		return __( 'Logo Carousel', 'hyperkit' );
	}

	public function get_icon() {
		return 'hk-widget-icon hk-widget-icon--carousel-horizontal';
	}

	public function get_keywords() {
		return array( 'logo', 'logos', 'client', 'clients', 'brand', 'brands', 'partner', 'partners', 'carousel', 'slider', 'hyperkit' );
	}

	public function get_script_depends() {
		return array( HK_Assets::HANDLE_SWIPER_JS, HK_Module_LogoCarousel::HANDLE_JS );
	}

	public function get_style_depends() {
		return array( HK_Assets::HANDLE_SWIPER_CSS, HK_Module_LogoCarousel::HANDLE_CSS );
	}

	protected function register_controls() {

		/* ============================================================
		 * CONTENT — Logos
		 * ============================================================ */
		$this->start_controls_section(
			'section_logos',
			array(
				'label' => __( 'Logos', 'hyperkit' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'gallery',
			array(
				'label'       => __( 'Add Logos', 'hyperkit' ),
				'type'        => Controls_Manager::GALLERY,
				'default'     => array(),
				'show_label'  => false,
				'description' => __( 'Click to open the media library and add multiple logos at once. Drag to reorder.', 'hyperkit' ),
			)
		);

		$this->add_group_control(
			Group_Control_Image_Size::get_type(),
			array(
				'name'      => 'thumbnail',
				'default'   => 'medium',
				'separator' => 'before',
			)
		);

		$this->add_control(
			'link_to',
			array(
				'label'     => __( 'Link', 'hyperkit' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'none',
				'options'   => array(
					'none'   => __( 'None', 'hyperkit' ),
					'file'   => __( 'Media File', 'hyperkit' ),
					'custom' => __( 'Custom URL (same for all)', 'hyperkit' ),
				),
				'separator' => 'before',
			)
		);

		$this->add_control(
			'link_url',
			array(
				'label'       => __( 'URL', 'hyperkit' ),
				'type'        => Controls_Manager::URL,
				'condition'   => array( 'link_to' => 'custom' ),
				'placeholder' => __( 'https://example.com', 'hyperkit' ),
				'default'     => array(
					'url'         => '',
					'is_external' => true,
					'nofollow'    => false,
				),
			)
		);

		$this->end_controls_section();

		/* ============================================================
		 * CONTENT — Layout
		 * ============================================================ */
		$this->start_controls_section(
			'section_layout',
			array(
				'label' => __( 'Layout', 'hyperkit' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_responsive_control(
			'slides_per_view',
			array(
				'label'          => __( 'Slides per view', 'hyperkit' ),
				'type'           => Controls_Manager::NUMBER,
				'min'            => 1,
				'max'            => 12,
				'step'           => 1,
				'default'        => 5,
				'tablet_default' => 3,
				'mobile_default' => 2,
			)
		);

		$this->add_responsive_control(
			'space_between',
			array(
				'label'      => __( 'Space between', 'hyperkit' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 100 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 30 ),
			)
		);

		$this->add_responsive_control(
			'logo_height',
			array(
				'label'      => __( 'Logo height', 'hyperkit' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 20, 'max' => 300 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 80 ),
				'selectors'  => array(
					'{{WRAPPER}} .hk-lc-logo' => 'height: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'logo_fit',
			array(
				'label'     => __( 'Logo fit', 'hyperkit' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'contain',
				'options'   => array(
					'contain'    => __( 'Contain (preserve aspect)', 'hyperkit' ),
					'cover'      => __( 'Cover (fill, may crop)', 'hyperkit' ),
					'scale-down' => __( 'Scale down', 'hyperkit' ),
					'fill'       => __( 'Fill (stretch)', 'hyperkit' ),
				),
				'selectors' => array(
					'{{WRAPPER}} .hk-lc-logo img' => 'object-fit: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'logo_align',
			array(
				'label'     => __( 'Vertical alignment', 'hyperkit' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'flex-start' => array( 'title' => __( 'Top', 'hyperkit' ),    'icon' => 'eicon-v-align-top' ),
					'center'     => array( 'title' => __( 'Middle', 'hyperkit' ), 'icon' => 'eicon-v-align-middle' ),
					'flex-end'   => array( 'title' => __( 'Bottom', 'hyperkit' ), 'icon' => 'eicon-v-align-bottom' ),
				),
				'default'   => 'center',
				'selectors' => array(
					'{{WRAPPER}} .hk-lc-card' => 'align-items: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();

		/* ============================================================
		 * CONTENT — Slider
		 * ============================================================ */
		$this->start_controls_section(
			'section_slider',
			array(
				'label' => __( 'Slider', 'hyperkit' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'autoplay',
			array(
				'label'        => __( 'Autoplay', 'hyperkit' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'autoplay_delay',
			array(
				'label'     => __( 'Autoplay delay (ms)', 'hyperkit' ),
				'type'      => Controls_Manager::NUMBER,
				'default'   => 3000,
				'min'       => 500,
				'max'       => 20000,
				'step'      => 100,
				'condition' => array( 'autoplay' => 'yes' ),
			)
		);

		$this->add_control(
			'pause_on_hover',
			array(
				'label'        => __( 'Pause on hover', 'hyperkit' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array( 'autoplay' => 'yes' ),
			)
		);

		$this->add_control(
			'speed',
			array(
				'label'   => __( 'Transition speed (ms)', 'hyperkit' ),
				'type'    => Controls_Manager::NUMBER,
				'default' => 800,
				'min'     => 100,
				'max'     => 5000,
				'step'    => 100,
			)
		);

		$this->add_control(
			'loop',
			array(
				'label'        => __( 'Infinite loop', 'hyperkit' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'mouse_drag',
			array(
				'label'        => __( 'Mouse drag', 'hyperkit' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'show_arrows',
			array(
				'label'        => __( 'Show arrows', 'hyperkit' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
			)
		);

		$this->add_control(
			'show_dots',
			array(
				'label'        => __( 'Show pagination dots', 'hyperkit' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
			)
		);

		$this->end_controls_section();

		/* ============================================================
		 * STYLE — Logo
		 * ============================================================ */
		$this->start_controls_section(
			'section_style_logo',
			array(
				'label' => __( 'Logo', 'hyperkit' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'logo_padding',
			array(
				'label'      => __( 'Padding', 'hyperkit' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .hk-lc-card' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Background::get_type(),
			array(
				'name'     => 'card_bg',
				'types'    => array( 'classic', 'gradient' ),
				'selector' => '{{WRAPPER}} .hk-lc-card',
			)
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'card_border',
				'selector' => '{{WRAPPER}} .hk-lc-card',
			)
		);

		$this->add_responsive_control(
			'card_radius',
			array(
				'label'      => __( 'Border radius', 'hyperkit' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .hk-lc-card' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'card_shadow',
				'selector' => '{{WRAPPER}} .hk-lc-card',
			)
		);

		$this->add_control(
			'logo_grayscale',
			array(
				'label'       => __( 'Grayscale (default state)', 'hyperkit' ),
				'description' => __( 'Apply a grayscale filter so logos look unified. Hover state can clear or keep this.', 'hyperkit' ),
				'type'        => Controls_Manager::SLIDER,
				'size_units'  => array( '%' ),
				'range'       => array( '%' => array( 'min' => 0, 'max' => 100 ) ),
				'default'     => array( 'unit' => '%', 'size' => 100 ),
				'selectors'   => array(
					'{{WRAPPER}} .hk-lc-logo img' => 'filter: grayscale({{SIZE}}%); -webkit-filter: grayscale({{SIZE}}%);',
				),
			)
		);

		$this->add_control(
			'logo_opacity',
			array(
				'label'      => __( 'Opacity (default state)', 'hyperkit' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( '%' ),
				'range'      => array( '%' => array( 'min' => 0, 'max' => 100 ) ),
				'default'    => array( 'unit' => '%', 'size' => 70 ),
				'selectors'  => array(
					'{{WRAPPER}} .hk-lc-logo img' => 'opacity: calc({{SIZE}} / 100);',
				),
			)
		);

		$this->end_controls_section();

		/* ============================================================
		 * STYLE — Hover
		 * ============================================================ */
		$this->start_controls_section(
			'section_style_hover',
			array(
				'label' => __( 'Hover', 'hyperkit' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'hover_grayscale',
			array(
				'label'      => __( 'Grayscale on hover', 'hyperkit' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( '%' ),
				'range'      => array( '%' => array( 'min' => 0, 'max' => 100 ) ),
				'default'    => array( 'unit' => '%', 'size' => 0 ),
				'selectors'  => array(
					'{{WRAPPER}} .hk-lc-card:hover .hk-lc-logo img' => 'filter: grayscale({{SIZE}}%); -webkit-filter: grayscale({{SIZE}}%);',
				),
			)
		);

		$this->add_control(
			'hover_opacity',
			array(
				'label'      => __( 'Opacity on hover', 'hyperkit' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( '%' ),
				'range'      => array( '%' => array( 'min' => 0, 'max' => 100 ) ),
				'default'    => array( 'unit' => '%', 'size' => 100 ),
				'selectors'  => array(
					'{{WRAPPER}} .hk-lc-card:hover .hk-lc-logo img' => 'opacity: calc({{SIZE}} / 100);',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Background::get_type(),
			array(
				'name'     => 'card_hover_bg',
				'types'    => array( 'classic', 'gradient' ),
				'selector' => '{{WRAPPER}} .hk-lc-card:hover',
			)
		);

		$this->add_control(
			'transition_duration',
			array(
				'label'     => __( 'Transition duration (ms)', 'hyperkit' ),
				'type'      => Controls_Manager::NUMBER,
				'default'   => 300,
				'min'       => 0,
				'max'       => 2000,
				'step'      => 50,
				'selectors' => array(
					'{{WRAPPER}} .hk-lc-card, {{WRAPPER}} .hk-lc-logo img' => 'transition-duration: {{VALUE}}ms;',
				),
			)
		);

		$this->end_controls_section();

		/* ============================================================
		 * STYLE — Arrows
		 * ============================================================ */
		$this->start_controls_section(
			'section_style_arrows',
			array(
				'label'     => __( 'Arrows', 'hyperkit' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'show_arrows' => 'yes' ),
			)
		);

		$this->add_control(
			'arrow_position',
			array(
				'label'   => __( 'Position', 'hyperkit' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'outside',
				'options' => array(
					'outside' => __( 'Outside (beside the carousel)', 'hyperkit' ),
					'inside'  => __( 'Inside (over the carousel)', 'hyperkit' ),
				),
			)
		);

		$this->add_responsive_control(
			'arrow_offset',
			array(
				'label'       => __( 'Horizontal offset', 'hyperkit' ),
				'description' => __( 'Distance from the carousel edge. Negative values push arrows further out.', 'hyperkit' ),
				'type'        => Controls_Manager::SLIDER,
				'size_units'  => array( 'px' ),
				'range'       => array( 'px' => array( 'min' => -100, 'max' => 100 ) ),
				'default'     => array( 'unit' => 'px', 'size' => 0 ),
				'selectors'   => array(
					'{{WRAPPER}} .hk-lc-arrow--prev' => 'left: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .hk-lc-arrow--next' => 'right: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'arrow_size',
			array(
				'label'      => __( 'Icon size', 'hyperkit' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 12, 'max' => 80 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 28 ),
				'selectors'  => array(
					'{{WRAPPER}} .hk-lc-arrow' => 'font-size: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'arrow_padding',
			array(
				'label'      => __( 'Button padding', 'hyperkit' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'default'    => array(
					'unit'     => 'px',
					'top'      => 8,
					'right'    => 8,
					'bottom'   => 8,
					'left'     => 8,
					'isLinked' => true,
				),
				'selectors'  => array(
					'{{WRAPPER}} .hk-lc-arrow' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'arrow_radius',
			array(
				'label'      => __( 'Border radius', 'hyperkit' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .hk-lc-arrow' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->start_controls_tabs( 'arrow_color_tabs' );

		$this->start_controls_tab( 'arrow_color_tab_normal', array( 'label' => __( 'Normal', 'hyperkit' ) ) );

		$this->add_control(
			'arrow_color',
			array(
				'label'     => __( 'Icon color', 'hyperkit' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#1d2327',
				'selectors' => array(
					'{{WRAPPER}} .hk-lc-arrow' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'arrow_bg',
			array(
				'label'     => __( 'Background', 'hyperkit' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => array(
					'{{WRAPPER}} .hk-lc-arrow' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab( 'arrow_color_tab_hover', array( 'label' => __( 'Hover', 'hyperkit' ) ) );

		$this->add_control(
			'arrow_hover_color',
			array(
				'label'     => __( 'Icon color', 'hyperkit' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#e2231a',
				'selectors' => array(
					'{{WRAPPER}} .hk-lc-arrow:hover' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'arrow_hover_bg',
			array(
				'label'     => __( 'Background', 'hyperkit' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => array(
					'{{WRAPPER}} .hk-lc-arrow:hover' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->end_controls_section();

		/* ============================================================
		 * STYLE — Dots
		 * ============================================================ */
		$this->start_controls_section(
			'section_style_dots',
			array(
				'label'     => __( 'Pagination dots', 'hyperkit' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'show_dots' => 'yes' ),
			)
		);

		$this->add_control(
			'dot_color',
			array(
				'label'     => __( 'Color', 'hyperkit' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#c3c4c7',
				'selectors' => array(
					'{{WRAPPER}} .swiper-pagination-bullet' => 'background: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'dot_color_active',
			array(
				'label'     => __( 'Active color', 'hyperkit' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#e2231a',
				'selectors' => array(
					'{{WRAPPER}} .swiper-pagination-bullet-active' => 'background: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'dot_size',
			array(
				'label'      => __( 'Size', 'hyperkit' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 4, 'max' => 24 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 8 ),
				'selectors'  => array(
					'{{WRAPPER}} .swiper-pagination-bullet' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$gallery  = isset( $settings['gallery'] ) ? (array) $settings['gallery'] : array();

		if ( empty( $gallery ) ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<div class="hk-lc-empty">' . esc_html__( 'No logos yet — click "Add Logos" in the Logos section.', 'hyperkit' ) . '</div>';
			}
			return;
		}

		$widget_id  = 'hk-lc-' . $this->get_id();
		$link_to    = isset( $settings['link_to'] ) ? $settings['link_to'] : 'none';
		$custom_url = ( 'custom' === $link_to && ! empty( $settings['link_url']['url'] ) ) ? $settings['link_url'] : null;
		$image_size = isset( $settings['thumbnail_size'] ) ? $settings['thumbnail_size'] : 'medium';

		$config = array(
			'slidesPerView'       => isset( $settings['slides_per_view'] ) ? max( 1, (int) $settings['slides_per_view'] ) : 5,
			'slidesPerViewTablet' => isset( $settings['slides_per_view_tablet'] ) ? max( 1, (int) $settings['slides_per_view_tablet'] ) : 3,
			'slidesPerViewMobile' => isset( $settings['slides_per_view_mobile'] ) ? max( 1, (int) $settings['slides_per_view_mobile'] ) : 2,
			'spaceBetween'        => isset( $settings['space_between']['size'] ) ? (int) $settings['space_between']['size'] : 30,
			'spaceBetweenTablet'  => isset( $settings['space_between_tablet']['size'] ) ? (int) $settings['space_between_tablet']['size'] : null,
			'spaceBetweenMobile'  => isset( $settings['space_between_mobile']['size'] ) ? (int) $settings['space_between_mobile']['size'] : null,
			'speed'               => isset( $settings['speed'] ) ? (int) $settings['speed'] : 800,
			'loop'                => 'yes' === ( isset( $settings['loop'] ) ? $settings['loop'] : '' ),
			'autoplay'            => 'yes' === ( isset( $settings['autoplay'] ) ? $settings['autoplay'] : '' ),
			'autoplayDelay'       => isset( $settings['autoplay_delay'] ) ? (int) $settings['autoplay_delay'] : 3000,
			'pauseOnHover'        => 'yes' === ( isset( $settings['pause_on_hover'] ) ? $settings['pause_on_hover'] : '' ),
			'mouseDrag'           => 'yes' === ( isset( $settings['mouse_drag'] ) ? $settings['mouse_drag'] : 'yes' ),
			'showArrows'          => 'yes' === ( isset( $settings['show_arrows'] ) ? $settings['show_arrows'] : '' ),
			'showDots'            => 'yes' === ( isset( $settings['show_dots'] ) ? $settings['show_dots'] : '' ),
		);

		$arrow_position = isset( $settings['arrow_position'] ) ? $settings['arrow_position'] : 'outside';
		$wrapper_class  = 'hk-logo-carousel hk-lc--arrows-' . sanitize_html_class( $arrow_position );

		$this->add_render_attribute(
			'wrapper',
			array(
				'id'          => $widget_id,
				'class'       => $wrapper_class,
				'data-config' => wp_json_encode( $config ),
			)
		);
		?>
		<div <?php echo $this->get_render_attribute_string( 'wrapper' ); ?>>
			<div class="hk-lc-swiper swiper">
				<div class="swiper-wrapper">
					<?php foreach ( $gallery as $item ) :
						$attachment_id = isset( $item['id'] ) ? (int) $item['id'] : 0;
						$image_url     = isset( $item['url'] ) ? $item['url'] : '';
						if ( ! $attachment_id && ! $image_url ) {
							continue;
						}
						?>
						<div class="swiper-slide">
							<?php $this->render_logo( $attachment_id, $image_url, $image_size, $link_to, $custom_url ); ?>
						</div>
					<?php endforeach; ?>
				</div>

				<?php if ( $config['showDots'] ) : ?>
					<div class="swiper-pagination"></div>
				<?php endif; ?>
			</div>

			<?php if ( $config['showArrows'] ) : ?>
				<button class="hk-lc-arrow hk-lc-arrow--prev" aria-label="<?php esc_attr_e( 'Previous', 'hyperkit' ); ?>" type="button">
					<svg width="1em" height="1em" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg>
				</button>
				<button class="hk-lc-arrow hk-lc-arrow--next" aria-label="<?php esc_attr_e( 'Next', 'hyperkit' ); ?>" type="button">
					<svg width="1em" height="1em" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>
				</button>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Render a single logo, optionally wrapped in a link.
	 */
	private function render_logo( $attachment_id, $image_url, $image_size, $link_to, $custom_url ) {
		$alt = $attachment_id ? trim( strip_tags( get_post_meta( $attachment_id, '_wp_attachment_image_alt', true ) ) ) : '';

		if ( $attachment_id ) {
			$img_html = wp_get_attachment_image(
				$attachment_id,
				$image_size,
				false,
				array(
					'class'   => 'hk-lc-img',
					'loading' => 'lazy',
				)
			);
		} else {
			$img_html = sprintf(
				'<img class="hk-lc-img" src="%1$s" alt="%2$s" loading="lazy" />',
				esc_url( $image_url ),
				esc_attr( $alt )
			);
		}

		$inner = '<div class="hk-lc-logo">' . $img_html . '</div>';

		// Resolve link based on the global "Link" setting.
		$href     = '';
		$external = false;
		$nofollow = false;
		if ( 'file' === $link_to ) {
			$href = $attachment_id ? wp_get_attachment_url( $attachment_id ) : $image_url;
		} elseif ( 'custom' === $link_to && $custom_url && ! empty( $custom_url['url'] ) ) {
			$href     = $custom_url['url'];
			$external = ! empty( $custom_url['is_external'] );
			$nofollow = ! empty( $custom_url['nofollow'] );
		}

		if ( $href ) {
			$rel = array();
			if ( $external ) { $rel[] = 'noopener'; $rel[] = 'noreferrer'; }
			if ( $nofollow ) { $rel[] = 'nofollow'; }
			$rel_attr    = $rel ? ' rel="' . esc_attr( implode( ' ', $rel ) ) . '"' : '';
			$target_attr = $external ? ' target="_blank"' : '';
			$aria_attr   = $alt ? ' aria-label="' . esc_attr( $alt ) . '"' : '';
			printf(
				'<a class="hk-lc-card hk-lc-card--linked" href="%1$s"%2$s%3$s%4$s>%5$s</a>',
				esc_url( $href ),
				$target_attr,
				$rel_attr,
				$aria_attr,
				$inner
			);
		} else {
			printf( '<div class="hk-lc-card">%s</div>', $inner );
		}
	}
}
