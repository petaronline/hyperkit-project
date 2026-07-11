<?php
/**
 * Main HyperKit plugin class.
 *
 * @package HyperKit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class HyperKit {

	/** @var HyperKit */
	private static $instance = null;

	/** @var HK_Modules */
	public $modules;

	/** @var HK_Settings */
	public $settings;

	/** @var HK_Upload */
	public $upload;

	/** @var HK_Assets */
	public $assets;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/** @var bool Set true once init_elementor runs — proves Elementor is active. */
	private $elementor_ready = false;

	private function __construct() {
		$this->load_dependencies();
		$this->init_services();

		add_action( 'plugins_loaded', array( $this, 'load_textdomain' ) );

		// Hook right after Elementor (priority 10) so all modules' Elementor
		// integration is set up before anything else on plugins_loaded can
		// trigger Elementor's editor to catalog its widgets. The team carousel
		// originally hooked at :20 and the archive timeline at :10, but
		// running both at :11 is safe — earlier registration is always fine,
		// and the only thing that needs to have run first is Elementor itself.
		add_action( 'plugins_loaded', array( $this, 'init_elementor' ), 11 );

		// Show a "needs Elementor" notice *only* if init_elementor decided
		// Elementor wasn't loaded. The flag is set inside init_elementor; the
		// notice is rendered after admin_init has run.
		add_action( 'admin_notices', array( $this, 'maybe_notice_missing_elementor' ) );

		// Ensure the user-modules directory exists.
		add_action( 'admin_init', array( $this, 'maybe_create_user_modules_dir' ) );
	}

	/**
	 * Pull in the supporting classes.
	 */
	private function load_dependencies() {
		// Loaded immediately — these don't depend on Elementor.
		require_once HYPERKIT_DIR . 'includes/abstract-hk-module.php';
		require_once HYPERKIT_DIR . 'includes/class-hk-icons.php';
		require_once HYPERKIT_DIR . 'includes/class-hk-editor-icons.php';
		require_once HYPERKIT_DIR . 'includes/class-hk-modules.php';
		require_once HYPERKIT_DIR . 'includes/class-hk-settings.php';
		require_once HYPERKIT_DIR . 'includes/class-hk-upload.php';
		require_once HYPERKIT_DIR . 'includes/class-hk-assets.php';
		// abstract-hk-widget.php extends \Elementor\Widget_Base and is loaded
		// lazily on `elementor/widgets/register` (priority 1), since that's
		// when Widget_Base is guaranteed available and any module that
		// extends HK_Widget_Base needs it.
	}

	private function init_services() {
		$this->assets   = new HK_Assets();
		$this->modules  = new HK_Modules();
		$this->settings = new HK_Settings( $this->modules );
		$this->upload   = new HK_Upload( $this->modules );
		new HK_Editor_Icons();
	}

	public function load_textdomain() {
		load_plugin_textdomain(
			HYPERKIT_TEXTDOMAIN,
			false,
			dirname( HYPERKIT_BASENAME ) . '/languages/'
		);
	}

	/**
	 * Fires on plugins_loaded:20. By this point Elementor (priority 10) has
	 * fired its `elementor/loaded` action, which we use to detect availability.
	 * This matches the timing the standalone HyperStudio Team Carousel and
	 * Archive Timeline plugins used, so the editor recognises saved widget
	 * instances exactly as it did before bundling.
	 */
	public function init_elementor() {
		if ( ! did_action( 'elementor/loaded' ) ) {
			// Elementor isn't active. Notice will display.
			return;
		}

		$this->elementor_ready = true;

		if ( defined( 'ELEMENTOR_VERSION' ) && ! version_compare( ELEMENTOR_VERSION, '3.0.0', '>=' ) ) {
			add_action( 'admin_notices', array( $this, 'notice_old_elementor' ) );
			return;
		}

		// Defer loading HK_Widget_Base until elementor/widgets/register fires.
		// At that point Widget_Base is guaranteed autoloadable. Priority 1 so
		// it loads before any module's widget registration callback runs.
		add_action( 'elementor/widgets/register', array( $this, 'lazy_load_widget_base' ), 1 );

		// Register our shared Elementor category for any future modules that
		// opt into it. The bundled modules use their original categories
		// (`hyperstudio`, `archive-timeline-elementor`) for backward compat.
		add_action(
			'elementor/elements/categories_registered',
			array( $this, 'register_elementor_category' )
		);

		// Discover and load active modules. Each module's register() runs
		// immediately, adding its own elementor/widgets/register hooks. Those
		// fire later in the request, exactly as the original plugins worked.
		$this->modules->discover();
		$this->modules->load_active();
	}

	/**
	 * Loads abstract-hk-widget.php at the moment Widget_Base is needed.
	 */
	public function lazy_load_widget_base() {
		if ( ! class_exists( 'HK_Widget_Base' ) && class_exists( '\Elementor\Widget_Base' ) ) {
			require_once HYPERKIT_DIR . 'includes/abstract-hk-widget.php';
		}
	}

	/**
	 * Render the "needs Elementor" notice only if init_elementor decided
	 * Elementor wasn't available.
	 */
	public function maybe_notice_missing_elementor() {
		if ( $this->elementor_ready ) {
			return;
		}
		$this->notice_missing_elementor();
	}

	/**
	 * Adds a "HyperKit" category in the Elementor widget panel.
	 *
	 * @param \Elementor\Elements_Manager $elements_manager
	 */
	public function register_elementor_category( $elements_manager ) {
		$elements_manager->add_category(
			HYPERKIT_ELEMENTOR_CATEGORY,
			array(
				'title' => __( 'HyperKit', 'hyperkit' ),
				'icon'  => 'fa fa-plug',
			)
		);
	}

	public function notice_missing_elementor() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		printf(
			'<div class="notice notice-warning is-dismissible"><p>%s</p></div>',
			esc_html__( 'HyperKit requires Elementor to be installed and active.', 'hyperkit' )
		);
	}

	public function notice_old_elementor() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		printf(
			'<div class="notice notice-warning is-dismissible"><p>%s</p></div>',
			esc_html__( 'HyperKit requires Elementor 3.0.0 or greater.', 'hyperkit' )
		);
	}

	/**
	 * Make sure /uploads/hyperkit-modules/ exists and is protected.
	 */
	public function maybe_create_user_modules_dir() {
		if ( ! file_exists( HYPERKIT_USER_MODULES_DIR ) ) {
			wp_mkdir_p( HYPERKIT_USER_MODULES_DIR );
		}

		// Drop in an index.php to prevent directory listing.
		$index_file = HYPERKIT_USER_MODULES_DIR . 'index.php';
		if ( ! file_exists( $index_file ) ) {
			@file_put_contents( $index_file, "<?php\n// Silence is golden.\n" );
		}
	}

	// ------------------------------------------------------------------
	// Activation / deactivation hooks (static)
	// ------------------------------------------------------------------
	public static function on_activate() {
		// Create the uploads dir on activation.
		if ( ! file_exists( HYPERKIT_USER_MODULES_DIR ) ) {
			wp_mkdir_p( HYPERKIT_USER_MODULES_DIR );
		}

		// Initialize the active-modules option to "all built-in modules on"
		// only if it doesn't exist (preserves user choice across reactivations).
		if ( false === get_option( 'hyperkit_active_modules' ) ) {
			add_option( 'hyperkit_active_modules', array() );
		}

		// Clear any stale broken-module flags from a previous install. If a
		// module is genuinely broken, it will get re-flagged on next load.
		// This matters when shipping a bugfix release: stale flags from the
		// buggy version would otherwise keep modules disabled.
		delete_option( 'hyperkit_broken_modules' );

		// Pre-1.7.1 sentinel cleanup (kept for users upgrading via deactivate
		// + reactivate). HK_Modules also handles this lazily on first load.
		delete_option( 'hyperkit_loading_module' );

		// Clear any stale file-based sentinel left over from the previous
		// install's last request (e.g. if the user deactivated mid-load).
		$sentinel = trailingslashit( HYPERKIT_USER_MODULES_DIR ) . '.loading-module';
		if ( is_file( $sentinel ) ) {
			@unlink( $sentinel );
		}
	}

	public static function on_deactivate() {
		// Intentionally light: no data destruction. User keeps their settings,
		// uploaded modules, and CPT data even if they deactivate.
	}
}
