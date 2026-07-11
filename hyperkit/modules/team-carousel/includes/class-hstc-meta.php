<?php
/**
 * Meta boxes for the Team Member CPT.
 *
 * @package HyperStudio_Team_Carousel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class HSTC_Meta_Class {

	const NONCE = 'hstc_meta_nonce';

	public function __construct() {
		add_action( 'add_meta_boxes', array( $this, 'register_meta_boxes' ) );
		add_action( 'save_post_' . HSTC_CPT, array( $this, 'save_meta' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( $this, 'admin_assets' ) );
	}

	public function admin_assets( $hook ) {
		global $post_type;
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			return;
		}
		if ( HSTC_CPT !== $post_type ) {
			return;
		}
		wp_enqueue_style( 'hstc-admin', HSTC_PLUGIN_URL . 'assets/css/admin.css', array(), HSTC_VERSION );
	}

	/**
	 * Field schema. Centralised so save / render stay in sync.
	 */
	public static function fields() {
		return array(
			'_hstc_subtitle' => array(
				'label' => __( 'Credentials / Subtitle', 'hs-team-carousel' ),
				'type'  => 'text',
				'desc'  => __( 'Shown below the name. e.g. "MD, FAAC".', 'hs-team-carousel' ),
			),
			'_hstc_role'     => array(
				'label' => __( 'Role / Position', 'hs-team-carousel' ),
				'type'  => 'text',
				'desc'  => __( 'e.g. "System Director, Endovascular Services".', 'hs-team-carousel' ),
			),
			'_hstc_short_bio' => array(
				'label' => __( 'Short Bio (override)', 'hs-team-carousel' ),
				'type'  => 'textarea',
				'desc'  => __( 'Optional. If empty, the post content is used in the carousel.', 'hs-team-carousel' ),
			),
			'_hstc_button_url' => array(
				'label' => __( 'Button URL', 'hs-team-carousel' ),
				'type'  => 'url',
				'desc'  => __( 'Optional link for the "Read More" button.', 'hs-team-carousel' ),
			),
			'_hstc_button_text' => array(
				'label' => __( 'Button Text (override)', 'hs-team-carousel' ),
				'type'  => 'text',
				'desc'  => __( 'Overrides the default button label set in the widget.', 'hs-team-carousel' ),
			),
			'_hstc_email' => array(
				'label' => __( 'Email', 'hs-team-carousel' ),
				'type'  => 'email',
			),
			'_hstc_phone' => array(
				'label' => __( 'Phone', 'hs-team-carousel' ),
				'type'  => 'text',
			),
			'_hstc_website' => array(
				'label' => __( 'Website', 'hs-team-carousel' ),
				'type'  => 'url',
			),
			'_hstc_facebook' => array(
				'label' => __( 'Facebook URL', 'hs-team-carousel' ),
				'type'  => 'url',
			),
			'_hstc_twitter' => array(
				'label' => __( 'X / Twitter URL', 'hs-team-carousel' ),
				'type'  => 'url',
			),
			'_hstc_linkedin' => array(
				'label' => __( 'LinkedIn URL', 'hs-team-carousel' ),
				'type'  => 'url',
			),
			'_hstc_instagram' => array(
				'label' => __( 'Instagram URL', 'hs-team-carousel' ),
				'type'  => 'url',
			),
			'_hstc_youtube' => array(
				'label' => __( 'YouTube URL', 'hs-team-carousel' ),
				'type'  => 'url',
			),
			'_hstc_tiktok' => array(
				'label' => __( 'TikTok URL', 'hs-team-carousel' ),
				'type'  => 'url',
			),
		);
	}

	public function register_meta_boxes() {
		add_meta_box(
			'hstc_details',
			__( 'Team Member Details', 'hs-team-carousel' ),
			array( $this, 'render_details' ),
			HSTC_CPT,
			'normal',
			'high'
		);
		add_meta_box(
			'hstc_social',
			__( 'Contact & Social', 'hs-team-carousel' ),
			array( $this, 'render_social' ),
			HSTC_CPT,
			'normal',
			'default'
		);
	}

	public function render_details( $post ) {
		wp_nonce_field( self::NONCE, self::NONCE );
		$details_keys = array( '_hstc_subtitle', '_hstc_role', '_hstc_short_bio', '_hstc_button_url', '_hstc_button_text' );
		$this->render_fields_table( $post, $details_keys );
	}

	public function render_social( $post ) {
		$social_keys = array(
			'_hstc_email',
			'_hstc_phone',
			'_hstc_website',
			'_hstc_facebook',
			'_hstc_twitter',
			'_hstc_linkedin',
			'_hstc_instagram',
			'_hstc_youtube',
			'_hstc_tiktok',
		);
		$this->render_fields_table( $post, $social_keys );
	}

	private function render_fields_table( $post, $keys ) {
		$fields = self::fields();
		echo '<table class="form-table hstc-form-table"><tbody>';
		foreach ( $keys as $key ) {
			if ( ! isset( $fields[ $key ] ) ) {
				continue;
			}
			$f     = $fields[ $key ];
			$value = get_post_meta( $post->ID, $key, true );
			echo '<tr>';
			echo '<th scope="row"><label for="' . esc_attr( $key ) . '">' . esc_html( $f['label'] ) . '</label></th>';
			echo '<td>';
			$this->render_input( $key, $f, $value );
			if ( ! empty( $f['desc'] ) ) {
				echo '<p class="description">' . esc_html( $f['desc'] ) . '</p>';
			}
			echo '</td>';
			echo '</tr>';
		}
		echo '</tbody></table>';
	}

	private function render_input( $name, $field, $value ) {
		$type = isset( $field['type'] ) ? $field['type'] : 'text';
		switch ( $type ) {
			case 'textarea':
				printf(
					'<textarea id="%1$s" name="%1$s" rows="4" class="large-text">%2$s</textarea>',
					esc_attr( $name ),
					esc_textarea( $value )
				);
				break;
			case 'email':
				printf(
					'<input type="email" id="%1$s" name="%1$s" value="%2$s" class="regular-text" />',
					esc_attr( $name ),
					esc_attr( $value )
				);
				break;
			case 'url':
				printf(
					'<input type="url" id="%1$s" name="%1$s" value="%2$s" class="regular-text" placeholder="https://" />',
					esc_attr( $name ),
					esc_attr( $value )
				);
				break;
			default:
				printf(
					'<input type="text" id="%1$s" name="%1$s" value="%2$s" class="regular-text" />',
					esc_attr( $name ),
					esc_attr( $value )
				);
		}
	}

	public function save_meta( $post_id, $post ) {
		if ( ! isset( $_POST[ self::NONCE ] ) || ! wp_verify_nonce( wp_unslash( $_POST[ self::NONCE ] ), self::NONCE ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$fields = self::fields();
		foreach ( $fields as $key => $f ) {
			if ( ! isset( $_POST[ $key ] ) ) {
				continue;
			}
			$raw = wp_unslash( $_POST[ $key ] );
			switch ( $f['type'] ) {
				case 'email':
					$clean = sanitize_email( $raw );
					break;
				case 'url':
					$clean = esc_url_raw( $raw );
					break;
				case 'textarea':
					$clean = wp_kses_post( $raw );
					break;
				default:
					$clean = sanitize_text_field( $raw );
			}
			if ( '' === $clean ) {
				delete_post_meta( $post_id, $key );
			} else {
				update_post_meta( $post_id, $key, $clean );
			}
		}
	}

	/**
	 * Helper used by the widget to fetch a normalised array of fields for one team member.
	 */
	public static function get_member_data( $post_id ) {
		$post = get_post( $post_id );
		if ( ! $post || HSTC_CPT !== $post->post_type ) {
			return null;
		}

		$bio = trim( (string) get_post_meta( $post_id, '_hstc_short_bio', true ) );
		if ( '' === $bio ) {
			$bio = apply_filters( 'the_content', $post->post_content );
		} else {
			$bio = wpautop( $bio );
		}

		$thumb_id = get_post_thumbnail_id( $post_id );

		return array(
			'id'          => $post_id,
			'name'        => get_the_title( $post_id ),
			'subtitle'    => (string) get_post_meta( $post_id, '_hstc_subtitle', true ),
			'role'        => (string) get_post_meta( $post_id, '_hstc_role', true ),
			'bio'         => $bio,
			'image_id'    => $thumb_id ? (int) $thumb_id : 0,
			'button_url'  => (string) get_post_meta( $post_id, '_hstc_button_url', true ),
			'button_text' => (string) get_post_meta( $post_id, '_hstc_button_text', true ),
			'email'       => (string) get_post_meta( $post_id, '_hstc_email', true ),
			'phone'       => (string) get_post_meta( $post_id, '_hstc_phone', true ),
			'website'     => (string) get_post_meta( $post_id, '_hstc_website', true ),
			'facebook'    => (string) get_post_meta( $post_id, '_hstc_facebook', true ),
			'twitter'     => (string) get_post_meta( $post_id, '_hstc_twitter', true ),
			'linkedin'    => (string) get_post_meta( $post_id, '_hstc_linkedin', true ),
			'instagram'   => (string) get_post_meta( $post_id, '_hstc_instagram', true ),
			'youtube'     => (string) get_post_meta( $post_id, '_hstc_youtube', true ),
			'tiktok'      => (string) get_post_meta( $post_id, '_hstc_tiktok', true ),
		);
	}
}
