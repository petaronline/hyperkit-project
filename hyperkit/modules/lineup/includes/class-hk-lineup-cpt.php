<?php
/**
 * Registers the hk_event Custom Post Type used by the Lineup module.
 *
 * Each event is one CPT entry. The WordPress "title" field is reused
 * as the optional "Title" sub-line (the one toggled globally in the
 * widget). The visible label that bolds in the list / sits above the
 * date on the box is the "Category" custom meta, which is the
 * required field.
 *
 * @package HyperKit\Modules\Lineup
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class HK_Lineup_CPT {

	public function __construct() {
		add_action( 'init', array( __CLASS__, 'register_post_type' ) );
		add_filter( 'manage_' . HK_LINEUP_CPT . '_posts_columns', array( $this, 'set_columns' ) );
		add_action( 'manage_' . HK_LINEUP_CPT . '_posts_custom_column', array( $this, 'render_columns' ), 10, 2 );
		add_filter( 'manage_edit-' . HK_LINEUP_CPT . '_sortable_columns', array( $this, 'sortable_columns' ) );
	}

	public static function register_post_type() {
		$labels = array(
			'name'                  => _x( 'Events', 'Post Type General Name', 'hyperkit' ),
			'singular_name'         => _x( 'Event', 'Post Type Singular Name', 'hyperkit' ),
			'menu_name'             => __( 'Events', 'hyperkit' ),
			'name_admin_bar'        => __( 'Event', 'hyperkit' ),
			'all_items'             => __( 'All Events', 'hyperkit' ),
			'add_new_item'          => __( 'Add New Event', 'hyperkit' ),
			'add_new'               => __( 'Add New', 'hyperkit' ),
			'new_item'              => __( 'New Event', 'hyperkit' ),
			'edit_item'             => __( 'Edit Event', 'hyperkit' ),
			'update_item'           => __( 'Update Event', 'hyperkit' ),
			'view_item'             => __( 'View Event', 'hyperkit' ),
			'view_items'            => __( 'View Events', 'hyperkit' ),
			'search_items'          => __( 'Search Events', 'hyperkit' ),
			'not_found'             => __( 'No events found.', 'hyperkit' ),
			'not_found_in_trash'    => __( 'No events found in Trash.', 'hyperkit' ),
		);

		$args = array(
			'label'               => __( 'Event', 'hyperkit' ),
			'description'         => __( 'Reusable events for the Lineup widget.', 'hyperkit' ),
			'labels'              => $labels,
			// The WP "title" maps to the Lineup "Title" sub-line (optional).
			// `page-attributes` gives us a menu-order field for manual ordering.
			'supports'            => array( 'title', 'page-attributes' ),
			'hierarchical'        => false,
			'public'              => false,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'menu_position'       => 27,
			'menu_icon'           => 'dashicons-calendar-alt',
			'show_in_admin_bar'   => true,
			'show_in_nav_menus'   => false,
			'can_export'          => true,
			'has_archive'         => false,
			'exclude_from_search' => true,
			'publicly_queryable'  => false,
			'rewrite'             => false,
			'capability_type'     => 'post',
			'show_in_rest'        => true,
		);

		register_post_type( HK_LINEUP_CPT, $args );
	}

	/**
	 * Reorder the admin list columns to show Category, Date/time, Order
	 * alongside the title (the optional sub-line).
	 */
	public function set_columns( $columns ) {
		$new = array();
		// Checkbox first if WP provided it.
		if ( isset( $columns['cb'] ) ) {
			$new['cb'] = $columns['cb'];
		}
		$new['hk_event_category']  = __( 'Category', 'hyperkit' );
		$new['title']              = __( 'Title (sub-line)', 'hyperkit' );
		$new['hk_event_datetime']  = __( 'Date & Time', 'hyperkit' );
		$new['hk_event_order']     = __( 'Order', 'hyperkit' );
		$new['date']               = isset( $columns['date'] ) ? $columns['date'] : __( 'Date', 'hyperkit' );
		return $new;
	}

	public function render_columns( $column, $post_id ) {
		switch ( $column ) {
			case 'hk_event_category':
				$cat = get_post_meta( $post_id, '_hk_event_category', true );
				echo $cat ? '<strong>' . esc_html( $cat ) . '</strong>' : '<em style="color:#999;">' . esc_html__( '(no category)', 'hyperkit' ) . '</em>';
				break;
			case 'hk_event_datetime':
				echo esc_html( get_post_meta( $post_id, '_hk_event_datetime', true ) );
				break;
			case 'hk_event_order':
				$post = get_post( $post_id );
				echo (int) $post->menu_order;
				break;
		}
	}

	public function sortable_columns( $columns ) {
		$columns['hk_event_category'] = 'hk_event_category';
		$columns['hk_event_order']    = 'menu_order';
		return $columns;
	}
}
