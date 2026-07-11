<?php
/**
 * Module Name: Post Grid
 * Description: Filterable post grid with tabs and pagination — load more, infinite scroll, or numbered.
 * Version:     1.0.0
 * Author:      The Hyper Studio
 * Slug:        post-grid
 * Icon:        grid
 *
 * @package HyperKit\Modules\PostGrid
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/includes/class-hk-post-grid-renderer.php';

class HK_Module_PostGrid extends HK_Module {

	const HANDLE_CSS = 'hk-post-grid';
	const HANDLE_JS  = 'hk-post-grid';
	const AJAX_NONCE = 'hk_post_grid';
	const AJAX_ACTION = 'hk_post_grid_query';

	public function register() {
		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ) );
		add_action( 'elementor/frontend/after_register_styles', array( $this, 'register_assets' ) );
		add_action( 'elementor/frontend/after_register_scripts', array( $this, 'register_assets' ) );
		add_action( 'elementor/preview/enqueue_styles', array( $this, 'register_assets' ) );

		add_action( 'elementor/widgets/register', array( $this, 'register_widget' ) );

		// AJAX handlers — both logged-in and anonymous users can browse a grid.
		add_action( 'wp_ajax_' . self::AJAX_ACTION,        array( $this, 'ajax_handler' ) );
		add_action( 'wp_ajax_nopriv_' . self::AJAX_ACTION, array( $this, 'ajax_handler' ) );
	}

	public function register_assets() {
		try {
			if ( ! wp_style_is( self::HANDLE_CSS, 'registered' ) ) {
				wp_register_style(
					self::HANDLE_CSS,
					$this->url . 'assets/css/post-grid.css',
					array(),
					$this->version
				);
			}
			if ( ! wp_script_is( self::HANDLE_JS, 'registered' ) ) {
				wp_register_script(
					self::HANDLE_JS,
					$this->url . 'assets/js/post-grid.js',
					array( 'jquery' ),
					$this->version,
					true
				);

				// Localize the AJAX endpoint + nonce so the JS doesn't have to
				// embed them per-instance. Single source of truth.
				wp_localize_script(
					self::HANDLE_JS,
					'HK_PostGrid',
					array(
						'ajaxUrl' => admin_url( 'admin-ajax.php' ),
						'nonce'   => wp_create_nonce( self::AJAX_NONCE ),
						'action'  => self::AJAX_ACTION,
					)
				);
			}
		} catch ( \Throwable $e ) {
			if ( function_exists( 'error_log' ) ) {
				error_log( 'HyperKit Post Grid register_assets error: ' . $e->getMessage() );
			}
		}
	}

	public function register_widget( $widgets_manager ) {
		try {
			require_once $this->dir . 'widget.php';
			if ( class_exists( 'HK_Post_Grid_Widget' ) ) {
				$widgets_manager->register( new HK_Post_Grid_Widget() );
			}
		} catch ( \Throwable $e ) {
			if ( function_exists( 'error_log' ) ) {
				error_log( 'HyperKit Post Grid register_widget error: ' . $e->getMessage() );
			}
		}
	}

	/**
	 * AJAX handler: rebuild cards (and optionally pagination metadata) for
	 * a filter/page state change. Receives the widget's settings JSON plus
	 * page + term state, validates everything, runs the query, returns
	 * rendered card HTML.
	 */
	public function ajax_handler() {
		try {
			check_ajax_referer( self::AJAX_NONCE, 'nonce' );

			$raw_settings = isset( $_POST['settings'] ) ? wp_unslash( $_POST['settings'] ) : '';
			$settings     = json_decode( $raw_settings, true );
			if ( ! is_array( $settings ) ) {
				wp_send_json_error( array( 'message' => 'Invalid settings' ) );
			}

			$page     = isset( $_POST['page'] ) ? max( 1, (int) $_POST['page'] ) : 1;
			$term_id  = isset( $_POST['term'] ) ? (int) $_POST['term'] : 0;
			$taxonomy = isset( $_POST['taxonomy'] ) ? sanitize_key( $_POST['taxonomy'] ) : '';
			$term_set = isset( $_POST['term_set'] ) ? sanitize_text_field( wp_unslash( $_POST['term_set'] ) ) : '';

			$renderer = new HK_Post_Grid_Renderer( $settings );
			$query    = $renderer->build_query( array(
				'page'     => $page,
				'term_id'  => $term_id,
				'taxonomy' => $taxonomy,
				'term_set' => $term_set,
			) );

			ob_start();
			if ( $query->have_posts() ) {
				while ( $query->have_posts() ) {
					$query->the_post();
					$renderer->render_card();
				}
				wp_reset_postdata();
			}
			$html = ob_get_clean();

			$tab_counts = $renderer->get_tab_counts();

			wp_send_json_success( array(
				'html'        => $html,
				'found'       => (int) $query->found_posts,
				'max_pages'   => (int) $query->max_num_pages,
				'current'     => $page,
				'has_more'    => $page < $query->max_num_pages,
				'tab_counts'  => $tab_counts,
				'pagination'  => $renderer->render_pagination( $query, $page ),
			) );
		} catch ( \Throwable $e ) {
			wp_send_json_error( array( 'message' => 'Server error: ' . $e->getMessage() ) );
		}
	}
}
