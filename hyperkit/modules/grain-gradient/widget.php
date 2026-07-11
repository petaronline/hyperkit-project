<?php
/**
 * HyperKit Grain Gradient widget.
 *
 * Renders an animated WebGL gradient (paper-design/shaders' GrainGradient
 * effect) either as a full-section background that sits behind sibling
 * widgets, or inline as a self-contained block with its own height.
 *
 * @package HyperKit\Modules\GrainGradient
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;
use Elementor\Repeater;

class HK_Grain_Gradient_Widget extends HK_Widget_Base {

	public function get_name() {
		return 'hk_grain_gradient';
	}

	public function get_title() {
		return __( 'Grain Gradient', 'hyperkit' );
	}

	public function get_icon() {
		return 'hk-widget-icon hk-widget-icon--grain';
	}

	public function get_keywords() {
		return array( 'gradient', 'background', 'webgl', 'shader', 'grain', 'noise', 'animated', 'paper', 'hero', 'hyperkit' );
	}

	public function get_script_depends() {
		return array( HK_Module_GrainGradient::HANDLE_JS );
	}

	public function get_style_depends() {
		return array( HK_Module_GrainGradient::HANDLE_CSS );
	}

	protected function register_controls() {

		/* =====================================================================
		 * CONTENT — Display
		 * ===================================================================== */
		$this->start_controls_section( 'section_display', array(
			'label' => __( 'Display', 'hyperkit' ),
			'tab'   => Controls_Manager::TAB_CONTENT,
		) );

		$this->add_control( 'display_mode', array(
			'label'       => __( 'Display Mode', 'hyperkit' ),
			'type'        => Controls_Manager::SELECT,
			'default'     => 'background',
			'options'     => array(
				'background' => __( 'Section Background', 'hyperkit' ),
				'inline'     => __( 'Inline Block', 'hyperkit' ),
			),
			'description' => __( '<strong>Section Background</strong>: gradient fills the parent section behind your other widgets — drop this widget anywhere inside the section. <strong>Inline</strong>: gradient renders inside this widget at the height you set below.', 'hyperkit' ),
		) );

		$this->add_responsive_control( 'inline_height', array(
			'label'      => __( 'Height', 'hyperkit' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => array( 'px', 'vh', '%' ),
			'range'      => array(
				'px' => array( 'min' => 100, 'max' => 1200 ),
				'vh' => array( 'min' => 10,  'max' => 100  ),
				'%'  => array( 'min' => 10,  'max' => 100  ),
			),
			'default'    => array( 'unit' => 'px', 'size' => 500 ),
			'condition'  => array( 'display_mode' => 'inline' ),
			'selectors'  => array(
				'{{WRAPPER}} .hk-gg-host' => 'height: {{SIZE}}{{UNIT}};',
			),
		) );

		$this->end_controls_section();

		/* =====================================================================
		 * CONTENT — Gradient
		 * ===================================================================== */
		$this->start_controls_section( 'section_gradient', array(
			'label' => __( 'Gradient', 'hyperkit' ),
			'tab'   => Controls_Manager::TAB_CONTENT,
		) );

		$this->add_control( 'shape', array(
			'label'   => __( 'Shape', 'hyperkit' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'wave',
			'options' => array(
				'wave'    => __( 'Wave',    'hyperkit' ),
				'corners' => __( 'Corners', 'hyperkit' ),
				'dots'    => __( 'Dots',    'hyperkit' ),
				'truchet' => __( 'Truchet', 'hyperkit' ),
				'ripple'  => __( 'Ripple',  'hyperkit' ),
				'blob'    => __( 'Blob',    'hyperkit' ),
				'sphere'  => __( 'Sphere',  'hyperkit' ),
			),
		) );

		$rep = new Repeater();
		$rep->add_control( 'color', array(
			'label'   => __( 'Color', 'hyperkit' ),
			'type'    => Controls_Manager::COLOR,
			'default' => '#cc1a0d',
		) );

		$this->add_control( 'colors', array(
			'label'       => __( 'Colors (up to 7)', 'hyperkit' ),
			'type'        => Controls_Manager::REPEATER,
			'fields'      => $rep->get_controls(),
			'default'     => array(
				array( 'color' => '#cc1a0d' ),
				array( 'color' => '#ff4a1e' ),
				array( 'color' => '#ffb077' ),
			),
			'title_field' => '{{{ color }}}',
		) );

		$this->add_control( 'color_back', array(
			'label'   => __( 'Background Color', 'hyperkit' ),
			'type'    => Controls_Manager::COLOR,
			'default' => '#000000',
		) );

		$this->add_control( 'softness', array(
			'label'   => __( 'Softness', 'hyperkit' ),
			'type'    => Controls_Manager::SLIDER,
			'range'   => array( 'px' => array( 'min' => 0, 'max' => 1, 'step' => 0.01 ) ),
			'default' => array( 'size' => 0.85 ),
		) );

		$this->add_control( 'intensity', array(
			'label'   => __( 'Intensity', 'hyperkit' ),
			'type'    => Controls_Manager::SLIDER,
			'range'   => array( 'px' => array( 'min' => 0, 'max' => 1, 'step' => 0.01 ) ),
			'default' => array( 'size' => 0.55 ),
		) );

		$this->add_control( 'noise', array(
			'label'   => __( 'Grain (Noise)', 'hyperkit' ),
			'type'    => Controls_Manager::SLIDER,
			'range'   => array( 'px' => array( 'min' => 0, 'max' => 1, 'step' => 0.01 ) ),
			'default' => array( 'size' => 0.45 ),
		) );

		$this->end_controls_section();

		/* =====================================================================
		 * CONTENT — Animation & Transform
		 * ===================================================================== */
		$this->start_controls_section( 'section_animation', array(
			'label' => __( 'Animation & Transform', 'hyperkit' ),
			'tab'   => Controls_Manager::TAB_CONTENT,
		) );

		$this->add_control( 'speed', array(
			'label'       => __( 'Speed', 'hyperkit' ),
			'type'        => Controls_Manager::SLIDER,
			'range'       => array( 'px' => array( 'min' => 0, 'max' => 3, 'step' => 0.1 ) ),
			'default'     => array( 'size' => 1 ),
			'description' => __( 'Set to 0 to freeze the gradient.', 'hyperkit' ),
		) );

		$this->add_control( 'scale', array(
			'label'   => __( 'Scale', 'hyperkit' ),
			'type'    => Controls_Manager::SLIDER,
			'range'   => array( 'px' => array( 'min' => 0.1, 'max' => 4, 'step' => 0.1 ) ),
			'default' => array( 'size' => 1 ),
		) );

		$this->add_control( 'rotation', array(
			'label'   => __( 'Rotation', 'hyperkit' ),
			'type'    => Controls_Manager::SLIDER,
			'size_units' => array( 'deg' ),
			'range'   => array( 'deg' => array( 'min' => 0, 'max' => 360, 'step' => 1 ) ),
			'default' => array( 'size' => 0, 'unit' => 'deg' ),
		) );

		$this->add_control( 'offset_x', array(
			'label'   => __( 'Offset X', 'hyperkit' ),
			'type'    => Controls_Manager::SLIDER,
			'range'   => array( 'px' => array( 'min' => -1, 'max' => 1, 'step' => 0.05 ) ),
			'default' => array( 'size' => 0 ),
		) );

		$this->add_control( 'offset_y', array(
			'label'   => __( 'Offset Y', 'hyperkit' ),
			'type'    => Controls_Manager::SLIDER,
			'range'   => array( 'px' => array( 'min' => -1, 'max' => 1, 'step' => 0.05 ) ),
			'default' => array( 'size' => 0 ),
		) );

		$this->end_controls_section();

		/* =====================================================================
		 * STYLE — Advanced
		 * ===================================================================== */
		$this->start_controls_section( 'section_style_advanced', array(
			'label' => __( 'Advanced', 'hyperkit' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		) );

		$this->add_control( 'z_index', array(
			'label'       => __( 'Background Z-Index', 'hyperkit' ),
			'type'        => Controls_Manager::NUMBER,
			'default'     => 0,
			'condition'   => array( 'display_mode' => 'background' ),
			'description' => __( 'Z-index of the gradient layer. Sibling widgets in the section are auto-lifted to z-index 1.', 'hyperkit' ),
		) );

		$this->add_control( 'pixel_density', array(
			'label'       => __( 'Pixel Density', 'hyperkit' ),
			'type'        => Controls_Manager::SLIDER,
			'range'       => array( 'px' => array( 'min' => 1, 'max' => 3, 'step' => 0.5 ) ),
			'default'     => array( 'size' => 2 ),
			'description' => __( 'Higher = sharper but heavier on the GPU. 2 looks crisp on retina screens.', 'hyperkit' ),
		) );

		$this->end_controls_section();
	}

	protected function render() {
		$s = $this->get_settings_for_display();

		// Flatten the colors repeater into a simple array of hex strings.
		$colors = array();
		if ( ! empty( $s['colors'] ) && is_array( $s['colors'] ) ) {
			foreach ( $s['colors'] as $row ) {
				if ( ! empty( $row['color'] ) ) {
					$colors[] = $row['color'];
				}
			}
		}
		// Cap at 7 — paper-shaders ignores more, but no point shipping them.
		$colors = array_slice( $colors, 0, 7 );
		if ( empty( $colors ) ) {
			$colors = array( '#cc1a0d', '#ff4a1e', '#ffb077' );
		}

		$config = array(
			'displayMode'   => $s['display_mode'],
			'shape'         => $s['shape'],
			'colors'        => array_values( $colors ),
			'colorBack'     => ! empty( $s['color_back'] ) ? $s['color_back'] : '#000000',
			'softness'      => isset( $s['softness']['size']  ) ? floatval( $s['softness']['size']  ) : 0.85,
			'intensity'     => isset( $s['intensity']['size'] ) ? floatval( $s['intensity']['size'] ) : 0.55,
			'noise'         => isset( $s['noise']['size']     ) ? floatval( $s['noise']['size']     ) : 0.45,
			'speed'         => isset( $s['speed']['size']     ) ? floatval( $s['speed']['size']     ) : 1.0,
			'scale'         => isset( $s['scale']['size']     ) ? floatval( $s['scale']['size']     ) : 1.0,
			'rotation'      => isset( $s['rotation']['size']  ) ? floatval( $s['rotation']['size']  ) : 0.0,
			'offsetX'       => isset( $s['offset_x']['size']  ) ? floatval( $s['offset_x']['size']  ) : 0.0,
			'offsetY'       => isset( $s['offset_y']['size']  ) ? floatval( $s['offset_y']['size']  ) : 0.0,
			'pixelDensity'  => isset( $s['pixel_density']['size'] ) ? floatval( $s['pixel_density']['size'] ) : 2.0,
			'zIndex'        => isset( $s['z_index'] ) ? intval( $s['z_index'] ) : 0,
		);

		$json = wp_json_encode( $config );
		?>
		<div class="hk-gg-wrap" data-hk-gg="<?php echo esc_attr( $json ); ?>">
			<div class="hk-gg-host"></div>
		</div>
		<?php
	}
}
