<?php
/**
 * Registers the hs_team_member Custom Post Type.
 *
 * @package HyperStudio_Team_Carousel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class HSTC_CPT_Class {

	public function __construct() {
		add_action( 'init', array( __CLASS__, 'register_post_type' ) );
		add_filter( 'manage_' . HSTC_CPT . '_posts_columns', array( $this, 'set_columns' ) );
		add_action( 'manage_' . HSTC_CPT . '_posts_custom_column', array( $this, 'render_columns' ), 10, 2 );
		add_filter( 'manage_edit-' . HSTC_CPT . '_sortable_columns', array( $this, 'sortable_columns' ) );
	}

	/**
	 * Registers the Team Member CPT.
	 */
	public static function register_post_type() {
		$labels = array(
			'name'                  => _x( 'Team Members', 'Post Type General Name', 'hs-team-carousel' ),
			'singular_name'         => _x( 'Team Member', 'Post Type Singular Name', 'hs-team-carousel' ),
			'menu_name'             => __( 'Team Members', 'hs-team-carousel' ),
			'name_admin_bar'        => __( 'Team Member', 'hs-team-carousel' ),
			'archives'              => __( 'Team Member Archives', 'hs-team-carousel' ),
			'attributes'            => __( 'Team Member Attributes', 'hs-team-carousel' ),
			'parent_item_colon'     => __( 'Parent Team Member:', 'hs-team-carousel' ),
			'all_items'             => __( 'All Team Members', 'hs-team-carousel' ),
			'add_new_item'          => __( 'Add New Team Member', 'hs-team-carousel' ),
			'add_new'               => __( 'Add New', 'hs-team-carousel' ),
			'new_item'              => __( 'New Team Member', 'hs-team-carousel' ),
			'edit_item'             => __( 'Edit Team Member', 'hs-team-carousel' ),
			'update_item'           => __( 'Update Team Member', 'hs-team-carousel' ),
			'view_item'             => __( 'View Team Member', 'hs-team-carousel' ),
			'view_items'            => __( 'View Team Members', 'hs-team-carousel' ),
			'search_items'          => __( 'Search Team Members', 'hs-team-carousel' ),
			'not_found'             => __( 'No team members found.', 'hs-team-carousel' ),
			'not_found_in_trash'    => __( 'No team members found in Trash.', 'hs-team-carousel' ),
			'featured_image'        => __( 'Profile Photo', 'hs-team-carousel' ),
			'set_featured_image'    => __( 'Set profile photo', 'hs-team-carousel' ),
			'remove_featured_image' => __( 'Remove profile photo', 'hs-team-carousel' ),
			'use_featured_image'    => __( 'Use as profile photo', 'hs-team-carousel' ),
		);

		$args = array(
			'label'               => __( 'Team Member', 'hs-team-carousel' ),
			'description'         => __( 'Reusable team member profiles for Elementor.', 'hs-team-carousel' ),
			'labels'              => $labels,
			'supports'            => array( 'title', 'editor', 'thumbnail', 'page-attributes' ),
			'hierarchical'        => false,
			'public'              => false,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'menu_position'       => 26,
			'menu_icon'           => 'dashicons-groups',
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

		register_post_type( HSTC_CPT, $args );
	}

	/**
	 * Custom columns in admin list.
	 */
	public function set_columns( $columns ) {
		$new = array();
		foreach ( $columns as $key => $val ) {
			if ( 'title' === $key ) {
				$new['hstc_thumb'] = __( 'Photo', 'hs-team-carousel' );
			}
			$new[ $key ] = $val;
			if ( 'title' === $key ) {
				$new['hstc_subtitle'] = __( 'Credentials', 'hs-team-carousel' );
				$new['hstc_role']     = __( 'Role / Position', 'hs-team-carousel' );
			}
		}
		return $new;
	}

	public function render_columns( $column, $post_id ) {
		switch ( $column ) {
			case 'hstc_thumb':
				if ( has_post_thumbnail( $post_id ) ) {
					echo get_the_post_thumbnail( $post_id, array( 50, 50 ), array( 'style' => 'border-radius:50%;width:50px;height:50px;object-fit:cover;' ) );
				} else {
					echo '<span class="dashicons dashicons-businessperson" style="font-size:36px;color:#bbb;"></span>';
				}
				break;
			case 'hstc_subtitle':
				echo esc_html( get_post_meta( $post_id, '_hstc_subtitle', true ) );
				break;
			case 'hstc_role':
				echo esc_html( get_post_meta( $post_id, '_hstc_role', true ) );
				break;
		}
	}

	public function sortable_columns( $columns ) {
		$columns['hstc_subtitle'] = 'hstc_subtitle';
		$columns['hstc_role']     = 'hstc_role';
		return $columns;
	}
}
