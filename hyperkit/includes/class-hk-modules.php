<?php
/**
 * Module discovery and loading.
 *
 * Scans /modules/ (built-in) and /uploads/hyperkit-modules/ (user-uploaded),
 * parses each module's header, and loads the ones the user has enabled.
 *
 * Includes a fatal-error guard: if loading a module causes a fatal PHP error,
 * that module is auto-disabled on the next request and the user sees an
 * admin notice — the site never white-screens.
 *
 * @package HyperKit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class HK_Modules {

	/**
	 * Discovered modules. Slug => array of metadata + path info.
	 *
	 * @var array
	 */
	private $registry = array();

	/**
	 * Instantiated modules (slug => HK_Module instance) for the active ones.
	 *
	 * @var HK_Module[]
	 */
	private $loaded = array();

	/**
	 * Required header fields in module.php.
	 */
	private $header_fields = array(
		'name'        => 'Module Name',
		'description' => 'Description',
		'version'     => 'Version',
		'author'      => 'Author',
		'slug'        => 'Slug',
		'icon'        => 'Icon',
	);

	public function __construct() {
		// Fatal-error catch: write a sentinel before each module loads,
		// clear after, and on shutdown check whether the sentinel survived
		// a fatal error.
		//
		// The sentinel is a small file on disk rather than a wp_options row.
		// Two reasons:
		//   1. update_option/delete_option each hit the database, so the old
		//      approach generated 2 writes per module per request — wasteful
		//      on every page load, even when nothing is wrong.
		//   2. A file-on-disk has the same survives-a-fatal property: if PHP
		//      halts mid-load, the file we wrote before the include() stays
		//      on disk until the next request comes through and either
		//      clears it (clean load) or detects it (fatal recovery).
		add_action( 'shutdown', array( $this, 'shutdown_fatal_check' ) );

		// Show a notice if a module was auto-disabled due to a fatal.
		add_action( 'admin_notices', array( $this, 'maybe_show_broken_module_notice' ) );

		// One-time cleanup: pre-1.7.1 versions stored the sentinel as a
		// wp_options row. Remove any stale value so it doesn't linger
		// forever in the options table.
		$this->maybe_migrate_legacy_sentinel();
	}

	/**
	 * Path to the sentinel file. Lives next to the user-modules directory
	 * (which is already writable and gated by an index.php).
	 */
	private function sentinel_path() {
		return trailingslashit( HYPERKIT_USER_MODULES_DIR ) . '.loading-module';
	}

	/**
	 * Write the sentinel: "we're about to load module $slug".
	 */
	private function sentinel_set( $slug ) {
		// wp_mkdir_p is a no-op if the dir already exists; cheap insurance
		// in case the activation hook hasn't run yet for some edge case.
		if ( ! is_dir( HYPERKIT_USER_MODULES_DIR ) ) {
			wp_mkdir_p( HYPERKIT_USER_MODULES_DIR );
		}
		@file_put_contents( $this->sentinel_path(), (string) $slug, LOCK_EX );
	}

	/**
	 * Read the sentinel — returns the slug currently being loaded, or ''.
	 */
	private function sentinel_get() {
		$path = $this->sentinel_path();
		if ( ! is_file( $path ) ) {
			return '';
		}
		$contents = @file_get_contents( $path );
		if ( false === $contents ) {
			return '';
		}
		return sanitize_key( trim( $contents ) );
	}

	/**
	 * Clear the sentinel after a successful load.
	 */
	private function sentinel_clear() {
		$path = $this->sentinel_path();
		if ( is_file( $path ) ) {
			@unlink( $path );
		}
	}

	/**
	 * Remove the old wp_options sentinel from pre-1.7.1 installs. Runs once
	 * per site; the flag itself is also an autoloaded option, but a tiny
	 * boolean is much cheaper than the slug-bearing one it replaces, and
	 * having it set prevents this from re-running on every request.
	 */
	private function maybe_migrate_legacy_sentinel() {
		if ( get_option( 'hyperkit_sentinel_migrated' ) ) {
			return;
		}
		delete_option( 'hyperkit_loading_module' );
		update_option( 'hyperkit_sentinel_migrated', 1, true );
	}

	/**
	 * Find all modules in both core and user directories.
	 */
	public function discover() {
		$this->registry = array();

		$this->scan_directory( HYPERKIT_CORE_MODULES_DIR, HYPERKIT_URL . 'modules/', true );
		$this->scan_directory( HYPERKIT_USER_MODULES_DIR, HYPERKIT_USER_MODULES_URL, false );
	}

	/**
	 * Scan one directory of modules.
	 *
	 * @param string $base_dir Filesystem dir with trailing slash.
	 * @param string $base_url URL with trailing slash.
	 * @param bool   $is_core  Whether modules in this dir are built-in.
	 */
	private function scan_directory( $base_dir, $base_url, $is_core ) {
		if ( ! is_dir( $base_dir ) ) {
			return;
		}

		$entries = scandir( $base_dir );
		if ( false === $entries ) {
			return;
		}

		foreach ( $entries as $entry ) {
			if ( '.' === $entry || '..' === $entry ) {
				continue;
			}

			$module_dir = $base_dir . $entry . '/';
			$module_url = $base_url . $entry . '/';
			$module_php = $module_dir . 'module.php';

			if ( ! is_dir( $module_dir ) || ! file_exists( $module_php ) ) {
				continue;
			}

			$headers = get_file_data( $module_php, $this->header_fields );

			// Slug must be present and safe; fall back to directory name.
			$slug = ! empty( $headers['slug'] ) ? sanitize_key( $headers['slug'] ) : sanitize_key( $entry );
			if ( empty( $slug ) ) {
				continue;
			}

			// First-registered wins. Built-in modules are scanned first, so a
			// user-uploaded module can't shadow a core one.
			if ( isset( $this->registry[ $slug ] ) ) {
				continue;
			}

			$this->registry[ $slug ] = array(
				'slug'        => $slug,
				'name'        => $headers['name']        ?: $entry,
				'description' => $headers['description'] ?: '',
				'version'     => $headers['version']     ?: '1.0.0',
				'author'      => $headers['author']      ?: '',
				'icon'        => $headers['icon']        ?: '',
				'dir'         => $module_dir,
				'url'         => $module_url,
				'file'        => $module_php,
				'is_core'     => $is_core,
			);
		}
	}

	/**
	 * Load all enabled modules.
	 */
	public function load_active() {
		$active = $this->get_active_state();
		$broken = get_option( 'hyperkit_broken_modules', array() );

		foreach ( $this->registry as $slug => $meta ) {
			// Skip modules that previously caused a fatal.
			if ( isset( $broken[ $slug ] ) ) {
				continue;
			}

			// Default state for unknown modules: core = on, user-uploaded = off.
			$enabled = isset( $active[ $slug ] )
				? (bool) $active[ $slug ]
				: (bool) $meta['is_core'];

			if ( ! $enabled ) {
				continue;
			}

			$this->load_module( $meta );
		}
	}

	/**
	 * Load and register a single module, with fatal-error sentinel.
	 *
	 * @param array $meta
	 */
	private function load_module( $meta ) {
		$slug = $meta['slug'];

		// Set the sentinel: if PHP fatals before we clear this, the shutdown
		// handler will mark this module as broken.
		$this->sentinel_set( $slug );

		try {
			// Convention: module.php returns the fully-qualified class name.
			// We use include (not require_once) so we can capture the return
			// value — but only call it ONCE. Including twice would redeclare
			// the module class and trigger a fatal.
			$class_hint = include $meta['file'];

			if ( is_string( $class_hint ) && class_exists( $class_hint ) ) {
				$class_name = $class_hint;
			} else {
				// Fallback naming convention: HK_Module_<PascalSlug>
				$class_name = 'HK_Module_' . str_replace(
					' ',
					'',
					ucwords( str_replace( array( '-', '_' ), ' ', $slug ) )
				);
			}

			if ( ! class_exists( $class_name ) ) {
				$this->sentinel_clear();
				return;
			}

			$instance = new $class_name( $meta );

			if ( $instance instanceof HK_Module ) {
				$instance->register();
				$this->loaded[ $slug ] = $instance;
			}
		} catch ( \Throwable $e ) {
			// Catch non-fatal exceptions and PHP 7+ Errors here.
			$this->mark_broken( $slug, $e->getMessage() );
		}

		// Clear the sentinel — module loaded OK (or threw catchable error).
		$this->sentinel_clear();
	}

	/**
	 * Runs on shutdown. If a module was mid-load AND a fatal error occurred,
	 * mark that module as broken so the next request skips it.
	 */
	public function shutdown_fatal_check() {
		$loading = $this->sentinel_get();
		if ( empty( $loading ) ) {
			return;
		}

		$err = error_get_last();
		if ( ! $err ) {
			$this->sentinel_clear();
			return;
		}

		$fatal_types = array( E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR );
		if ( in_array( $err['type'], $fatal_types, true ) ) {
			$this->mark_broken( $loading, $err['message'] );
		}

		$this->sentinel_clear();
	}

	/**
	 * Record a module as broken so we skip it next time.
	 */
	private function mark_broken( $slug, $message ) {
		$broken = get_option( 'hyperkit_broken_modules', array() );
		$broken[ $slug ] = array(
			'message' => $message,
			'time'    => time(),
		);
		update_option( 'hyperkit_broken_modules', $broken, false );
	}

	/**
	 * Manually clear a module's broken flag (called from settings page after
	 * the user reviews the error or uploads a fix).
	 */
	public function clear_broken( $slug ) {
		$broken = get_option( 'hyperkit_broken_modules', array() );
		if ( isset( $broken[ $slug ] ) ) {
			unset( $broken[ $slug ] );
			update_option( 'hyperkit_broken_modules', $broken, false );
		}
	}

	/**
	 * Show admin notices for any broken modules.
	 */
	public function maybe_show_broken_module_notice() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$broken = get_option( 'hyperkit_broken_modules', array() );
		if ( empty( $broken ) ) {
			return;
		}

		foreach ( $broken as $slug => $info ) {
			$name = isset( $this->registry[ $slug ] ) ? $this->registry[ $slug ]['name'] : $slug;
			printf(
				'<div class="notice notice-error"><p><strong>HyperKit:</strong> %s <code>%s</code> %s <em>%s</em></p></div>',
				esc_html__( 'The module', 'hyperkit' ),
				esc_html( $name ),
				esc_html__( 'caused a fatal error and was disabled. Last error:', 'hyperkit' ),
				esc_html( $info['message'] )
			);
		}
	}

	// ------------------------------------------------------------------
	// State management
	// ------------------------------------------------------------------

	/**
	 * Get the user's active-modules state. Slug => bool.
	 */
	public function get_active_state() {
		$state = get_option( 'hyperkit_active_modules', array() );
		return is_array( $state ) ? $state : array();
	}

	/**
	 * Update the active state for one module.
	 */
	public function set_active( $slug, $enabled ) {
		$state          = $this->get_active_state();
		$state[ $slug ] = (bool) $enabled;
		update_option( 'hyperkit_active_modules', $state, false );

		// If user manually re-enables a previously-broken module, give it
		// another chance.
		if ( $enabled ) {
			$this->clear_broken( $slug );
		}
	}

	// ------------------------------------------------------------------
	// Registry accessors
	// ------------------------------------------------------------------

	/**
	 * Get all discovered modules (registry).
	 */
	public function get_all() {
		return $this->registry;
	}

	/**
	 * Get one module's metadata by slug.
	 */
	public function get( $slug ) {
		return isset( $this->registry[ $slug ] ) ? $this->registry[ $slug ] : null;
	}

	/**
	 * Is this slug registered?
	 */
	public function has( $slug ) {
		return isset( $this->registry[ $slug ] );
	}

	/**
	 * Is this slug a built-in module?
	 */
	public function is_core( $slug ) {
		return isset( $this->registry[ $slug ] ) && $this->registry[ $slug ]['is_core'];
	}

	/**
	 * Get loaded (active and successfully instantiated) modules.
	 */
	public function get_loaded() {
		return $this->loaded;
	}

	/**
	 * Force re-discovery (call after upload/delete).
	 */
	public function refresh() {
		$this->discover();
	}

	/**
	 * Delete a user-uploaded module from disk.
	 *
	 * @return true|WP_Error
	 */
	public function delete_user_module( $slug ) {
		if ( ! isset( $this->registry[ $slug ] ) ) {
			return new WP_Error( 'not_found', __( 'Module not found.', 'hyperkit' ) );
		}
		if ( $this->registry[ $slug ]['is_core'] ) {
			return new WP_Error( 'is_core', __( 'Built-in modules cannot be deleted.', 'hyperkit' ) );
		}

		$dir = $this->registry[ $slug ]['dir'];

		// Safety: must be inside the user-modules directory.
		$real_user = realpath( HYPERKIT_USER_MODULES_DIR );
		$real_dir  = realpath( $dir );
		if ( false === $real_user || false === $real_dir || 0 !== strpos( $real_dir, $real_user ) ) {
			return new WP_Error( 'unsafe_path', __( 'Refusing to delete: path is outside the modules directory.', 'hyperkit' ) );
		}

		$this->recursive_rmdir( $dir );
		$this->clear_broken( $slug );

		// Also remove from active state.
		$state = $this->get_active_state();
		if ( isset( $state[ $slug ] ) ) {
			unset( $state[ $slug ] );
			update_option( 'hyperkit_active_modules', $state, false );
		}

		$this->refresh();
		return true;
	}

	private function recursive_rmdir( $dir ) {
		if ( ! is_dir( $dir ) ) {
			return;
		}
		$items = scandir( $dir );
		foreach ( $items as $item ) {
			if ( '.' === $item || '..' === $item ) {
				continue;
			}
			$path = $dir . DIRECTORY_SEPARATOR . $item;
			if ( is_dir( $path ) ) {
				$this->recursive_rmdir( $path );
			} else {
				@unlink( $path );
			}
		}
		@rmdir( $dir );
	}
}
