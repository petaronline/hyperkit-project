<?php
/**
 * Abstract base class every HyperKit module extends.
 *
 * A module is a self-contained feature (typically one Elementor widget,
 * optionally with its own CPT/meta). Subclasses implement register() to
 * hook themselves into WordPress and Elementor.
 *
 * @package HyperKit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

abstract class HK_Module {

	/** @var string Module slug (unique ID), e.g. "team-carousel". */
	protected $slug = '';

	/** @var string Human-readable name. */
	protected $name = '';

	/** @var string Short description shown on the settings card. */
	protected $description = '';

	/** @var string Module version. */
	protected $version = '1.0.0';

	/** @var string Author name. */
	protected $author = '';

	/** @var string Filesystem path to the module's directory (with trailing slash). */
	protected $dir = '';

	/** @var string URL to the module's directory (with trailing slash). */
	protected $url = '';

	/** @var bool Whether this is a built-in module (true) or user-uploaded (false). */
	protected $is_core = false;

	/**
	 * Constructor receives metadata from the loader.
	 *
	 * @param array $args slug, name, description, version, author, dir, url, is_core
	 */
	public function __construct( $args ) {
		$defaults = array(
			'slug'        => '',
			'name'        => '',
			'description' => '',
			'version'     => '1.0.0',
			'author'      => '',
			'dir'         => '',
			'url'         => '',
			'is_core'     => false,
		);
		$args = wp_parse_args( $args, $defaults );

		$this->slug        = $args['slug'];
		$this->name        = $args['name'];
		$this->description = $args['description'];
		$this->version     = $args['version'];
		$this->author      = $args['author'];
		$this->dir         = trailingslashit( $args['dir'] );
		$this->url         = trailingslashit( $args['url'] );
		$this->is_core     = (bool) $args['is_core'];
	}

	/**
	 * Subclasses implement this. Called once when the module is active.
	 * Use it to register CPTs, meta boxes, hook into Elementor, enqueue assets, etc.
	 */
	abstract public function register();

	// ------------------------------------------------------------------
	// Accessors
	// ------------------------------------------------------------------
	public function get_slug()        { return $this->slug; }
	public function get_name()        { return $this->name; }
	public function get_description() { return $this->description; }
	public function get_version()     { return $this->version; }
	public function get_author()      { return $this->author; }
	public function get_dir()         { return $this->dir; }
	public function get_url()         { return $this->url; }
	public function is_core()         { return $this->is_core; }

	/**
	 * Path to a screenshot.png if the module ships one.
	 */
	public function get_screenshot_url() {
		if ( file_exists( $this->dir . 'screenshot.png' ) ) {
			return $this->url . 'screenshot.png';
		}
		if ( file_exists( $this->dir . 'screenshot.jpg' ) ) {
			return $this->url . 'screenshot.jpg';
		}
		return '';
	}

	/**
	 * Quick-action links shown on the module's admin card.
	 *
	 * Subclasses can override this to expose deep-links into their feature
	 * (e.g. "Add Team Member" → CPT new-post screen). Each entry is an
	 * associative array with:
	 *   - 'label'   (string, required) Button text.
	 *   - 'url'     (string, required) URL to link to.
	 *   - 'primary' (bool, optional)   If true, renders as primary button.
	 *
	 * Default: no actions.
	 *
	 * @return array
	 */
	public function get_admin_actions() {
		return array();
	}
}
