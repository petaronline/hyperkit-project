<?php
/**
 * HyperKit settings page.
 *
 * Top-level admin menu "HyperKit" with submenus:
 *   - Modules    (toggle grid)
 *   - Add Module (handled by HK_Upload, but registered as a submenu here)
 *
 * @package HyperKit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class HK_Settings {

	const MENU_SLUG       = 'hyperkit';
	const MODULES_SLUG    = 'hyperkit';
	const UPLOAD_SLUG     = 'hyperkit-add-module';
	const TOGGLE_ACTION   = 'hyperkit_toggle_module';
	const DELETE_ACTION   = 'hyperkit_delete_module';
	const DISMISS_WELCOME_ACTION = 'hyperkit_dismiss_welcome';
	const NONCE_TOGGLE    = 'hyperkit_toggle_nonce';
	const NONCE_DELETE    = 'hyperkit_delete_nonce';
	const NONCE_DISMISS   = 'hyperkit_dismiss_welcome_nonce';
	const USER_META_DISMISSED = 'hyperkit_welcome_dismissed';

	/** @var HK_Modules */
	private $modules;

	public function __construct( HK_Modules $modules ) {
		$this->modules = $modules;

		add_action( 'admin_menu', array( $this, 'register_menus' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );

		// Form handlers.
		add_action( 'admin_post_' . self::TOGGLE_ACTION, array( $this, 'handle_toggle' ) );
		add_action( 'admin_post_' . self::DELETE_ACTION, array( $this, 'handle_delete' ) );
		add_action( 'admin_post_' . self::DISMISS_WELCOME_ACTION, array( $this, 'handle_dismiss_welcome' ) );
	}

	/**
	 * Register the HyperKit menu and submenus.
	 */
	public function register_menus() {
		add_menu_page(
			__( 'HyperKit', 'hyperkit' ),       // page title
			__( 'HyperKit', 'hyperkit' ),       // menu label
			'manage_options',                    // capability
			self::MODULES_SLUG,                  // slug
			array( $this, 'render_modules_page' ),
			$this->menu_icon(),                  // icon (data URI SVG)
			58                                   // position (just under Comments)
		);

		add_submenu_page(
			self::MODULES_SLUG,
			__( 'Modules', 'hyperkit' ),
			__( 'Modules', 'hyperkit' ),
			'manage_options',
			self::MODULES_SLUG,
			array( $this, 'render_modules_page' )
		);

		add_submenu_page(
			self::MODULES_SLUG,
			__( 'Add Module', 'hyperkit' ),
			__( 'Add Module', 'hyperkit' ),
			'install_plugins', // tighter cap for uploads
			self::UPLOAD_SLUG,
			array( HyperKit::instance()->upload, 'render_upload_page' )
		);
	}

	/**
	 * Inline-encoded SVG menu icon — a lightning bolt.
	 *
	 * Uses an explicit hex stroke color (#a7aaad, WordPress's standard
	 * admin menu-icon grey) rather than `currentColor`. SVGs used as CSS
	 * `background-image` (which is how WP applies menu icons) don't
	 * reliably inherit the parent's `color` across browsers — Chrome
	 * resolves currentColor through the inheritance chain, others fall
	 * back to black. That inconsistency was producing the "renders, then
	 * blinks to a placeholder" effect on first load.
	 *
	 * The stroke is thickened from the source SVG's 1.5 to 2.2 because
	 * the icon scales down to 20×20 in the admin, where a 1.5-unit
	 * stroke on a 24-unit viewBox renders at ~1.25px and blobs together.
	 */
	private function menu_icon() {
		$svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"><path d="M15.2683 18.2287C13.2889 20.9067 12.2992 22.2458 11.3758 21.9628C10.4525 21.6798 10.4525 20.0375 10.4525 16.7528L10.4526 16.4433C10.4526 15.2585 10.4526 14.6662 10.074 14.2946L10.054 14.2754C9.6673 13.9117 9.05079 13.9117 7.81775 13.9117C5.59888 13.9117 4.48945 13.9117 4.1145 13.2387C4.10829 13.2276 4.10225 13.2164 4.09639 13.205C3.74244 12.5217 4.3848 11.6526 5.66953 9.91436L8.73167 5.77133C10.711 3.09327 11.7007 1.75425 12.6241 2.03721C13.5474 2.32018 13.5474 3.96249 13.5474 7.24712V7.55682C13.5474 8.74151 13.5474 9.33386 13.926 9.70541L13.946 9.72466C14.3327 10.0884 14.9492 10.0884 16.1822 10.0884C18.4011 10.0884 19.5106 10.0884 19.8855 10.7613C19.8917 10.7724 19.8977 10.7837 19.9036 10.795C20.2576 11.4784 19.6152 12.3475 18.3304 14.0857" stroke="#a7aaad" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
		// base64 — universally accepted in CSS data URIs. The url-encoded
		// `;utf8,` shorthand is non-standard and silently rejected in some
		// browser admin contexts.
		return 'data:image/svg+xml;base64,' . base64_encode( $svg );
	}

	public function enqueue_admin_assets( $hook ) {
		if ( strpos( $hook, self::MENU_SLUG ) === false ) {
			return;
		}
		wp_enqueue_style(
			'hyperkit-admin',
			HYPERKIT_URL . 'assets/css/admin.css',
			array(),
			HYPERKIT_VERSION
		);
		wp_enqueue_script(
			'hyperkit-admin',
			HYPERKIT_URL . 'assets/js/admin.js',
			array( 'jquery' ),
			HYPERKIT_VERSION,
			true
		);
	}

	// ------------------------------------------------------------------
	// Modules page (toggle grid)
	// ------------------------------------------------------------------
	public function render_modules_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to view this page.', 'hyperkit' ) );
		}

		// Refresh discovery so newly uploaded modules show up.
		$this->modules->refresh();

		$all     = $this->modules->get_all();
		$active  = $this->modules->get_active_state();
		$broken  = get_option( 'hyperkit_broken_modules', array() );
		$loaded  = $this->modules->get_loaded();

		$this->render_header( __( 'Modules', 'hyperkit' ) );
		?>

		<div class="hk-page">
			<?php $this->render_flash(); ?>
			<?php $this->maybe_render_welcome(); ?>

			<p class="hk-intro">
				<?php esc_html_e( 'Toggle widgets and tools on or off. Built-in modules ship with HyperKit. User-uploaded modules can be deleted at any time.', 'hyperkit' ); ?>
			</p>

			<div class="hk-grid">
				<?php
				if ( empty( $all ) ) {
					echo '<p>' . esc_html__( 'No modules found.', 'hyperkit' ) . '</p>';
				} else {
					foreach ( $all as $slug => $meta ) {
						// Default: core = on, user-uploaded = off.
						$is_active = isset( $active[ $slug ] )
							? (bool) $active[ $slug ]
							: (bool) $meta['is_core'];

						$is_broken = isset( $broken[ $slug ] );
						$shot      = $this->screenshot_url( $meta );

						// Pull quick-action links from the loaded module instance.
						// Only show actions when the module is actively loaded —
						// links into an inactive module's features would 404.
						$actions = array();
						if ( $is_active && ! $is_broken && isset( $loaded[ $slug ] ) ) {
							$instance = $loaded[ $slug ];
							if ( method_exists( $instance, 'get_admin_actions' ) ) {
								$actions = (array) $instance->get_admin_actions();
							}
						}
						?>
						<div class="hk-card <?php echo $is_broken ? 'is-broken' : ''; ?>">
							<div class="hk-card__media">
								<?php if ( $shot ) : ?>
									<img src="<?php echo esc_url( $shot ); ?>" alt="">
								<?php elseif ( ! empty( $meta['icon'] ) && class_exists( 'HK_Icons' ) && HK_Icons::has( $meta['icon'] ) ) : ?>
									<div class="hk-card__media-icon">
										<?php echo HK_Icons::svg( $meta['icon'], array( 'width' => 32, 'height' => 32, 'stroke-width' => '1' ) ); ?>
									</div>
								<?php else : ?>
									<div class="hk-card__media-placeholder">
										<span class="dashicons dashicons-admin-plugins"></span>
									</div>
								<?php endif; ?>
								<?php if ( $meta['is_core'] ) : ?>
									<span class="hk-badge hk-badge--core"><?php esc_html_e( 'Core', 'hyperkit' ); ?></span>
								<?php else : ?>
									<span class="hk-badge hk-badge--user"><?php esc_html_e( 'Custom', 'hyperkit' ); ?></span>
								<?php endif; ?>
							</div>

							<div class="hk-card__body">
								<h3 class="hk-card__title"><?php echo esc_html( $meta['name'] ); ?></h3>
								<p class="hk-card__meta">
									<?php echo esc_html( $meta['author'] ); ?>
									&middot; v<?php echo esc_html( $meta['version'] ); ?>
								</p>
								<p class="hk-card__desc"><?php echo esc_html( $meta['description'] ); ?></p>

								<?php if ( $is_broken ) : ?>
									<p class="hk-card__error">
										<strong><?php esc_html_e( 'Disabled due to error:', 'hyperkit' ); ?></strong><br>
										<?php echo esc_html( $broken[ $slug ]['message'] ); ?>
									</p>
								<?php endif; ?>
							</div>

							<?php if ( ! empty( $actions ) ) : ?>
								<div class="hk-card__actions">
									<?php foreach ( $actions as $action ) :
										if ( empty( $action['label'] ) || empty( $action['url'] ) ) {
											continue;
										}
										$is_primary = ! empty( $action['primary'] );
										$class      = $is_primary ? 'button button-primary' : 'button';
										?>
										<a href="<?php echo esc_url( $action['url'] ); ?>" class="<?php echo esc_attr( $class ); ?>">
											<?php echo esc_html( $action['label'] ); ?>
										</a>
									<?php endforeach; ?>
								</div>
							<?php endif; ?>

							<div class="hk-card__footer">
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="hk-toggle-form">
									<input type="hidden" name="action" value="<?php echo esc_attr( self::TOGGLE_ACTION ); ?>">
									<input type="hidden" name="slug" value="<?php echo esc_attr( $slug ); ?>">
									<input type="hidden" name="enable" value="<?php echo $is_active ? '0' : '1'; ?>">
									<?php wp_nonce_field( self::NONCE_TOGGLE ); ?>

									<label class="hk-switch">
										<input type="checkbox" <?php checked( $is_active ); ?> onchange="this.form.submit()">
										<span class="hk-switch__slider"></span>
										<span class="hk-switch__label">
											<?php echo $is_active ? esc_html__( 'Active', 'hyperkit' ) : esc_html__( 'Inactive', 'hyperkit' ); ?>
										</span>
									</label>
								</form>

								<?php if ( ! $meta['is_core'] ) : ?>
									<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="hk-delete-form" onsubmit="return confirm('<?php echo esc_js( __( 'Delete this module? This cannot be undone.', 'hyperkit' ) ); ?>');">
										<input type="hidden" name="action" value="<?php echo esc_attr( self::DELETE_ACTION ); ?>">
										<input type="hidden" name="slug" value="<?php echo esc_attr( $slug ); ?>">
										<?php wp_nonce_field( self::NONCE_DELETE ); ?>
										<button type="submit" class="button-link-delete"><?php esc_html_e( 'Delete', 'hyperkit' ); ?></button>
									</form>
								<?php endif; ?>
							</div>
						</div>
						<?php
					}
				}
				?>
			</div>
		</div>

		<?php
		$this->render_footer();
	}

	/**
	 * Show a friendly welcome banner at the top of the Modules page until the
	 * current user dismisses it. Dismissal is per-user (user meta).
	 */
	private function maybe_render_welcome() {
		$dismissed = get_user_meta( get_current_user_id(), self::USER_META_DISMISSED, true );
		if ( $dismissed ) {
			return;
		}
		?>
		<div class="hk-welcome">
			<div class="hk-welcome__body">
				<h2 class="hk-welcome__title">
					<?php esc_html_e( 'Welcome to HyperKit', 'hyperkit' ); ?>
				</h2>
				<p class="hk-welcome__text">
					<?php esc_html_e( 'All your widgets and tools in one place. Toggle modules on or off below, drop in custom modules from Add Module, and use the quick-actions on each card to jump straight into managing content.', 'hyperkit' ); ?>
				</p>
			</div>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="hk-welcome__form">
				<input type="hidden" name="action" value="<?php echo esc_attr( self::DISMISS_WELCOME_ACTION ); ?>">
				<?php wp_nonce_field( self::NONCE_DISMISS ); ?>
				<button type="submit" class="button"><?php esc_html_e( 'Got it', 'hyperkit' ); ?></button>
			</form>
		</div>
		<?php
	}

	// ------------------------------------------------------------------
	// Branded header / footer used on every HyperKit page
	// ------------------------------------------------------------------
	public function render_header( $page_title ) {
		?>
		<div class="wrap hk-wrap">
			<header class="hk-header">
				<div class="hk-header__brand">
					<h1 class="hk-header__logo">HyperKit</h1>
					<p class="hk-header__tagline">
						<?php
						printf(
							/* translators: 1: link to The Hyper Studio website */
							esc_html__( 'by %s', 'hyperkit' ),
							sprintf(
								'<a href="%s" target="_blank" rel="noopener">%s</a>',
								esc_url( HYPERKIT_AUTHOR_URL ),
								esc_html( HYPERKIT_AUTHOR_NAME )
							)
						);
						?>
					</p>
				</div>
				<nav class="hk-header__nav">
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::MODULES_SLUG ) ); ?>" class="<?php echo $this->is_current_page( self::MODULES_SLUG ) ? 'is-current' : ''; ?>">
						<?php esc_html_e( 'Modules', 'hyperkit' ); ?>
					</a>
					<?php if ( current_user_can( 'install_plugins' ) ) : ?>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::UPLOAD_SLUG ) ); ?>" class="<?php echo $this->is_current_page( self::UPLOAD_SLUG ) ? 'is-current' : ''; ?>">
						<?php esc_html_e( 'Add Module', 'hyperkit' ); ?>
					</a>
					<?php endif; ?>
				</nav>
			</header>
			<h2 class="hk-page-title"><?php echo esc_html( $page_title ); ?></h2>
		<?php
	}

	public function render_footer() {
		?>
			<footer class="hk-footer">
				<p>
					<?php
					printf(
						esc_html__( 'HyperKit %1$s by %2$s', 'hyperkit' ),
						esc_html( HYPERKIT_VERSION ),
						sprintf(
							'<a href="%s" target="_blank" rel="noopener">%s</a>',
							esc_url( HYPERKIT_AUTHOR_URL ),
							esc_html( HYPERKIT_AUTHOR_NAME )
						)
					);
					?>
				</p>
			</footer>
		</div><!-- /.wrap -->
		<?php
	}

	private function is_current_page( $slug ) {
		return isset( $_GET['page'] ) && $_GET['page'] === $slug;
	}

	private function screenshot_url( $meta ) {
		if ( file_exists( $meta['dir'] . 'screenshot.png' ) ) {
			return $meta['url'] . 'screenshot.png';
		}
		if ( file_exists( $meta['dir'] . 'screenshot.jpg' ) ) {
			return $meta['url'] . 'screenshot.jpg';
		}
		return '';
	}

	private function render_flash() {
		if ( empty( $_GET['hk_message'] ) ) {
			return;
		}
		$messages = array(
			'toggled'  => array( 'success', __( 'Module updated.', 'hyperkit' ) ),
			'deleted'  => array( 'success', __( 'Module deleted.', 'hyperkit' ) ),
			'uploaded' => array( 'success', __( 'Module uploaded successfully.', 'hyperkit' ) ),
			'error'    => array( 'error',   __( 'An error occurred.', 'hyperkit' ) ),
		);
		$key = sanitize_key( wp_unslash( $_GET['hk_message'] ) );
		if ( ! isset( $messages[ $key ] ) ) {
			return;
		}
		$detail = isset( $_GET['hk_detail'] ) ? sanitize_text_field( wp_unslash( $_GET['hk_detail'] ) ) : '';
		printf(
			'<div class="notice notice-%1$s is-dismissible"><p>%2$s%3$s</p></div>',
			esc_attr( $messages[ $key ][0] ),
			esc_html( $messages[ $key ][1] ),
			$detail ? ' <em>' . esc_html( $detail ) . '</em>' : ''
		);
	}

	// ------------------------------------------------------------------
	// Form handlers
	// ------------------------------------------------------------------
	public function handle_toggle() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'hyperkit' ) );
		}
		check_admin_referer( self::NONCE_TOGGLE );

		$slug   = isset( $_POST['slug'] ) ? sanitize_key( wp_unslash( $_POST['slug'] ) ) : '';
		$enable = isset( $_POST['enable'] ) && '1' === $_POST['enable'];

		if ( $slug ) {
			$this->modules->set_active( $slug, $enable );
		}

		wp_safe_redirect( add_query_arg( 'hk_message', 'toggled', admin_url( 'admin.php?page=' . self::MODULES_SLUG ) ) );
		exit;
	}

	public function handle_delete() {
		if ( ! current_user_can( 'install_plugins' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'hyperkit' ) );
		}
		check_admin_referer( self::NONCE_DELETE );

		$slug = isset( $_POST['slug'] ) ? sanitize_key( wp_unslash( $_POST['slug'] ) ) : '';

		if ( $slug ) {
			$result = $this->modules->delete_user_module( $slug );
			if ( is_wp_error( $result ) ) {
				wp_safe_redirect( add_query_arg(
					array(
						'hk_message' => 'error',
						'hk_detail'  => rawurlencode( $result->get_error_message() ),
					),
					admin_url( 'admin.php?page=' . self::MODULES_SLUG )
				) );
				exit;
			}
		}

		wp_safe_redirect( add_query_arg( 'hk_message', 'deleted', admin_url( 'admin.php?page=' . self::MODULES_SLUG ) ) );
		exit;
	}

	/**
	 * Handle "Got it" button on the welcome banner. Stored as user meta so
	 * each admin dismisses independently.
	 */
	public function handle_dismiss_welcome() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'hyperkit' ) );
		}
		check_admin_referer( self::NONCE_DISMISS );

		update_user_meta( get_current_user_id(), self::USER_META_DISMISSED, '1' );

		wp_safe_redirect( admin_url( 'admin.php?page=' . self::MODULES_SLUG ) );
		exit;
	}
}
