<?php
/**
 * Handles module zip uploads.
 *
 * Security model:
 *   - Capability: install_plugins (same cap WordPress uses for plugin uploads)
 *   - Nonce-checked
 *   - Size cap (5 MB by default; filterable)
 *   - Mime/extension check (zip only)
 *   - Extract to temp dir, validate module.php header BEFORE committing
 *   - Slug must be safe and not collide with a built-in module
 *
 * @package HyperKit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class HK_Upload {

	const ACTION       = 'hyperkit_upload_module';
	const NONCE_FIELD  = 'hyperkit_upload_nonce';
	const FIELD_NAME   = 'hyperkit_module_zip';
	const MAX_BYTES    = 5242880; // 5 MB

	/** @var HK_Modules */
	private $modules;

	public function __construct( HK_Modules $modules ) {
		$this->modules = $modules;

		add_action( 'admin_post_' . self::ACTION, array( $this, 'handle_upload' ) );
	}

	/**
	 * Render the "Add Module" page.
	 */
	public function render_upload_page() {
		if ( ! current_user_can( 'install_plugins' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'hyperkit' ) );
		}

		$settings = HyperKit::instance()->settings;
		$settings->render_header( __( 'Add Module', 'hyperkit' ) );
		?>
		<div class="hk-page hk-upload">
			<?php $this->render_upload_flash(); ?>

			<div class="hk-upload__intro">
				<h3><?php esc_html_e( 'Upload a module zip', 'hyperkit' ); ?></h3>
				<p>
					<?php esc_html_e( 'Modules are small packages (.zip) that add a new widget or tool to HyperKit. Once uploaded, the module appears on the Modules page where you can enable or delete it.', 'hyperkit' ); ?>
				</p>
			</div>

			<form
				method="post"
				action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"
				enctype="multipart/form-data"
				class="hk-upload-form"
			>
				<input type="hidden" name="action" value="<?php echo esc_attr( self::ACTION ); ?>">
				<?php wp_nonce_field( self::ACTION, self::NONCE_FIELD ); ?>

				<label for="<?php echo esc_attr( self::FIELD_NAME ); ?>" class="hk-dropzone">
					<span class="hk-dropzone__icon dashicons dashicons-upload"></span>
					<span class="hk-dropzone__text">
						<strong><?php esc_html_e( 'Drop a .zip here or click to browse', 'hyperkit' ); ?></strong>
						<?php
						printf(
							/* translators: %s: max file size, e.g. "5 MB" */
							esc_html__( 'Maximum size: %s', 'hyperkit' ),
							esc_html( size_format( self::MAX_BYTES ) )
						);
						?>
					</span>
					<input
						type="file"
						id="<?php echo esc_attr( self::FIELD_NAME ); ?>"
						name="<?php echo esc_attr( self::FIELD_NAME ); ?>"
						accept=".zip,application/zip,application/x-zip-compressed"
						required
					>
				</label>

				<p class="hk-upload__submit">
					<button type="submit" class="button button-primary button-hero">
						<?php esc_html_e( 'Install Module', 'hyperkit' ); ?>
					</button>
				</p>
			</form>

			<div class="hk-upload__docs">
				<h3><?php esc_html_e( 'Module package format', 'hyperkit' ); ?></h3>
				<p><?php esc_html_e( 'Your zip should contain (at the top level, not inside a wrapper folder):', 'hyperkit' ); ?></p>
				<pre>my-widget.zip
├── module.php          (required)
├── class-widget.php
├── assets/
└── screenshot.png      (optional)</pre>

				<p><?php esc_html_e( 'The first lines of module.php must include this header:', 'hyperkit' ); ?></p>
				<pre>&lt;?php
/**
 * Module Name: My Widget
 * Description: What it does in one line.
 * Version:     1.0.0
 * Author:      Your Name
 * Slug:        hk_my_widget
 */</pre>
			</div>
		</div>
		<?php
		$settings->render_footer();
	}

	private function render_upload_flash() {
		if ( empty( $_GET['hk_upload'] ) ) {
			return;
		}
		$status = sanitize_key( wp_unslash( $_GET['hk_upload'] ) );
		$detail = isset( $_GET['hk_detail'] ) ? sanitize_text_field( wp_unslash( $_GET['hk_detail'] ) ) : '';

		if ( 'ok' === $status ) {
			printf(
				'<div class="notice notice-success is-dismissible"><p>%s</p></div>',
				esc_html__( 'Module installed. Visit the Modules page to enable it.', 'hyperkit' )
			);
		} else {
			printf(
				'<div class="notice notice-error is-dismissible"><p><strong>%s</strong> %s</p></div>',
				esc_html__( 'Upload failed:', 'hyperkit' ),
				esc_html( $detail )
			);
		}
	}

	/**
	 * Handle the upload submission.
	 */
	public function handle_upload() {
		if ( ! current_user_can( 'install_plugins' ) ) {
			$this->fail( __( 'Permission denied.', 'hyperkit' ) );
		}

		check_admin_referer( self::ACTION, self::NONCE_FIELD );

		// File present?
		if ( empty( $_FILES[ self::FIELD_NAME ] ) || ! isset( $_FILES[ self::FIELD_NAME ]['tmp_name'] ) ) {
			$this->fail( __( 'No file uploaded.', 'hyperkit' ) );
		}

		$file = $_FILES[ self::FIELD_NAME ];

		if ( ! empty( $file['error'] ) ) {
			$this->fail( $this->describe_php_upload_error( $file['error'] ) );
		}

		// Size cap.
		if ( ! empty( $file['size'] ) && $file['size'] > self::MAX_BYTES ) {
			$this->fail( sprintf(
				/* translators: %s: max size */
				__( 'File is larger than the maximum of %s.', 'hyperkit' ),
				size_format( self::MAX_BYTES )
			) );
		}

		// Extension + mime check.
		$name = isset( $file['name'] ) ? $file['name'] : '';
		$ext  = strtolower( pathinfo( $name, PATHINFO_EXTENSION ) );
		if ( 'zip' !== $ext ) {
			$this->fail( __( 'Only .zip files are accepted.', 'hyperkit' ) );
		}

		$check = wp_check_filetype_and_ext( $file['tmp_name'], $name );
		if ( empty( $check['ext'] ) || 'zip' !== $check['ext'] ) {
			$this->fail( __( 'File does not appear to be a valid zip archive.', 'hyperkit' ) );
		}

		// Need WP filesystem + unzip.
		require_once ABSPATH . 'wp-admin/includes/file.php';
		WP_Filesystem();

		// Extract to a temp dir we control.
		$temp_dir = trailingslashit( get_temp_dir() ) . 'hyperkit-upload-' . wp_generate_password( 8, false ) . '/';
		if ( ! wp_mkdir_p( $temp_dir ) ) {
			$this->fail( __( 'Could not create temporary directory.', 'hyperkit' ) );
		}

		$unzip = unzip_file( $file['tmp_name'], $temp_dir );
		if ( is_wp_error( $unzip ) ) {
			$this->cleanup_dir( $temp_dir );
			$this->fail( __( 'Could not extract zip:', 'hyperkit' ) . ' ' . $unzip->get_error_message() );
		}

		// Some zips wrap everything in a single top-level folder; flatten that.
		$module_root = $this->find_module_root( $temp_dir );
		if ( ! $module_root ) {
			$this->cleanup_dir( $temp_dir );
			$this->fail( __( 'No module.php found inside the zip.', 'hyperkit' ) );
		}

		// Read header.
		$headers = get_file_data( $module_root . 'module.php', array(
			'name'        => 'Module Name',
			'description' => 'Description',
			'version'     => 'Version',
			'author'      => 'Author',
			'slug'        => 'Slug',
		) );

		if ( empty( $headers['name'] ) || empty( $headers['slug'] ) ) {
			$this->cleanup_dir( $temp_dir );
			$this->fail( __( 'module.php is missing required headers (Module Name, Slug).', 'hyperkit' ) );
		}

		$slug = sanitize_key( $headers['slug'] );
		if ( ! $slug || ! preg_match( '/^[a-z0-9_-]+$/', $slug ) ) {
			$this->cleanup_dir( $temp_dir );
			$this->fail( __( 'Module slug must be lowercase letters, numbers, dashes or underscores only.', 'hyperkit' ) );
		}

		// Refresh registry to get accurate state of what already exists.
		$this->modules->refresh();

		// Block overwriting built-in modules.
		if ( $this->modules->is_core( $slug ) ) {
			$this->cleanup_dir( $temp_dir );
			$this->fail( __( 'A built-in module already uses this slug. Choose a different one.', 'hyperkit' ) );
		}

		// Final destination.
		$dest = trailingslashit( HYPERKIT_USER_MODULES_DIR ) . $slug . '/';

		// If the user-uploaded slug already exists, replace it (treat as update).
		if ( is_dir( $dest ) ) {
			$this->cleanup_dir( $dest );
		}

		if ( ! wp_mkdir_p( $dest ) ) {
			$this->cleanup_dir( $temp_dir );
			$this->fail( __( 'Could not create destination directory.', 'hyperkit' ) );
		}

		// Copy contents from temp module_root to destination.
		$this->copy_dir( $module_root, $dest );

		// Tear down temp.
		$this->cleanup_dir( $temp_dir );

		// Refresh and clear any prior broken flag for this slug.
		$this->modules->clear_broken( $slug );
		$this->modules->refresh();

		// Default newly-uploaded modules to disabled (user opts in explicitly).
		// We don't change set_active here, leaving the user to flip the switch.

		wp_safe_redirect( add_query_arg(
			'hk_upload',
			'ok',
			admin_url( 'admin.php?page=' . HK_Settings::UPLOAD_SLUG )
		) );
		exit;
	}

	/**
	 * Walks a directory and returns the first one containing module.php.
	 * Handles zips that wrap content in a single top-level folder.
	 *
	 * @return string|false directory path with trailing slash, or false
	 */
	private function find_module_root( $dir ) {
		if ( file_exists( $dir . 'module.php' ) ) {
			return $dir;
		}
		// Look one level deep.
		$entries = scandir( $dir );
		foreach ( $entries as $entry ) {
			if ( '.' === $entry || '..' === $entry ) {
				continue;
			}
			$candidate = trailingslashit( $dir . $entry );
			if ( is_dir( $candidate ) && file_exists( $candidate . 'module.php' ) ) {
				return $candidate;
			}
		}
		return false;
	}

	private function copy_dir( $src, $dst ) {
		$src = trailingslashit( $src );
		$dst = trailingslashit( $dst );
		if ( ! is_dir( $dst ) ) {
			wp_mkdir_p( $dst );
		}
		$entries = scandir( $src );
		foreach ( $entries as $entry ) {
			if ( '.' === $entry || '..' === $entry ) {
				continue;
			}
			$src_path = $src . $entry;
			$dst_path = $dst . $entry;
			if ( is_dir( $src_path ) ) {
				$this->copy_dir( $src_path, $dst_path );
			} else {
				copy( $src_path, $dst_path );
			}
		}
	}

	private function cleanup_dir( $dir ) {
		if ( ! is_dir( $dir ) ) {
			return;
		}
		$entries = scandir( $dir );
		foreach ( $entries as $entry ) {
			if ( '.' === $entry || '..' === $entry ) {
				continue;
			}
			$path = $dir . DIRECTORY_SEPARATOR . $entry;
			if ( is_dir( $path ) ) {
				$this->cleanup_dir( $path );
			} else {
				@unlink( $path );
			}
		}
		@rmdir( $dir );
	}

	private function describe_php_upload_error( $code ) {
		switch ( $code ) {
			case UPLOAD_ERR_INI_SIZE:
			case UPLOAD_ERR_FORM_SIZE:
				return __( 'File exceeds the size limit.', 'hyperkit' );
			case UPLOAD_ERR_PARTIAL:
				return __( 'File was only partially uploaded.', 'hyperkit' );
			case UPLOAD_ERR_NO_FILE:
				return __( 'No file uploaded.', 'hyperkit' );
			case UPLOAD_ERR_NO_TMP_DIR:
			case UPLOAD_ERR_CANT_WRITE:
				return __( 'Server filesystem error during upload.', 'hyperkit' );
			default:
				return __( 'Unknown upload error.', 'hyperkit' );
		}
	}

	/**
	 * Redirect back with an error message and exit.
	 */
	private function fail( $message ) {
		wp_safe_redirect( add_query_arg(
			array(
				'hk_upload' => 'fail',
				'hk_detail' => rawurlencode( $message ),
			),
			admin_url( 'admin.php?page=' . HK_Settings::UPLOAD_SLUG )
		) );
		exit;
	}
}
