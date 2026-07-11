<?php
/**
 * Meta box for the hk_event CPT used by the Lineup module.
 *
 * Fields:
 *   _hk_event_category   text   (the bold category label)
 *   _hk_event_datetime   text   (free-form so the user types it exactly
 *                                 the way they want it to display)
 *   _hk_event_icon_class text   (Font Awesome class — picked from a
 *                                 modal browser OR typed directly)
 *   _hk_event_icon_svg   media  (custom SVG upload — wins over class)
 *   _hk_event_link       url    (optional click target)
 *
 * @package HyperKit\Modules\Lineup
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class HK_Lineup_Meta {

	const NONCE = 'hk_lineup_meta_nonce';

	public function __construct() {
		add_action( 'add_meta_boxes', array( $this, 'register_meta_boxes' ) );
		add_action( 'save_post_' . HK_LINEUP_CPT, array( $this, 'save_meta' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( $this, 'admin_assets' ) );
	}

	/**
	 * Enqueue the icon picker assets only on the Add/Edit Event
	 * screens. No external CDN — icons are rendered inline from the
	 * shared HK_Icons library.
	 */
	public function admin_assets( $hook ) {
		global $post_type;
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			return;
		}
		if ( HK_LINEUP_CPT !== $post_type ) {
			return;
		}

		wp_enqueue_media();

		// Module URL is one level up from /includes/.
		$base = trailingslashit( plugins_url( '', dirname( __FILE__ ) ) );

		wp_enqueue_style(
			'hk-lineup-admin',
			$base . 'assets/css/admin.css',
			array(),
			'2.4.0'
		);

		wp_enqueue_script(
			'hk-lineup-picker',
			$base . 'assets/js/picker.js',
			array(),
			'2.4.0',
			true
		);

		// Pass the full icon library to JS as a name+keyword+SVG
		// bundle. Each entry has the rendered <svg> markup ready to
		// drop into the picker grid — no per-slug fetching from JS.
		$icons = array();
		if ( class_exists( 'HK_Icons' ) ) {
			foreach ( HK_Icons::searchable() as $entry ) {
				$icons[] = array(
					'slug' => $entry['slug'],
					'name' => $entry['name'],
					'kw'   => $entry['kw'],
					'svg'  => HK_Icons::svg(
						$entry['slug'],
						array(
							'width'        => 28,
							'height'       => 28,
							'stroke-width' => '1.5',
							'class'        => 'hk-lineup-picker__icon-svg',
						)
					),
				);
			}
		}
		wp_localize_script( 'hk-lineup-picker', 'HK_LINEUP_ICONS', $icons );
	}

	/**
	 * Field schema.
	 */
	public static function fields() {
		return array(
			'_hk_event_category' => array(
				'label'       => __( 'Category', 'hyperkit' ),
				'type'        => 'text',
				'desc'        => __( 'The bold label — e.g. "Brand Identity", "Web Design".', 'hyperkit' ),
				'placeholder' => __( 'Brand Identity', 'hyperkit' ),
			),
			'_hk_event_datetime' => array(
				'label'       => __( 'Date & Time', 'hyperkit' ),
				'type'        => 'text',
				'desc'        => __( 'Free-form text, displayed as typed. e.g. "Thu, June 12th, 2PM".', 'hyperkit' ),
				'placeholder' => __( 'Thu, June 12th, 2PM', 'hyperkit' ),
			),
			'_hk_event_icon_class' => array(
				'label'       => __( 'Icon', 'hyperkit' ),
				'type'        => 'icon',
				'desc'        => __( 'Click "Browse icons" to pick from the library. Used only in the Boxes layout.', 'hyperkit' ),
				'placeholder' => 'palette',
			),
			'_hk_event_icon_svg' => array(
				'label' => __( 'Custom SVG icon', 'hyperkit' ),
				'type'  => 'media',
				'desc'  => __( 'Optional. Upload an SVG to override the icon above. Used only in the Boxes layout.', 'hyperkit' ),
			),
			'_hk_event_link' => array(
				'label'       => __( 'Link', 'hyperkit' ),
				'type'        => 'url',
				'desc'        => __( 'Optional. If set, the row (List) or card (Boxes) becomes a click target.', 'hyperkit' ),
				'placeholder' => 'https://example.com',
			),
		);
	}

	public function register_meta_boxes() {
		add_meta_box(
			'hk_lineup_event_details',
			__( 'Event Details', 'hyperkit' ),
			array( $this, 'render_details' ),
			HK_LINEUP_CPT,
			'normal',
			'high'
		);
	}

	public function render_details( $post ) {
		wp_nonce_field( self::NONCE, self::NONCE );

		$fields = self::fields();
		echo '<table class="form-table"><tbody>';
		foreach ( $fields as $key => $f ) {
			$value = get_post_meta( $post->ID, $key, true );
			echo '<tr>';
			echo '<th scope="row"><label for="' . esc_attr( $key ) . '">' . esc_html( $f['label'] ) . '</label></th>';
			echo '<td>';
			$this->render_input( $key, $f, $value );
			if ( ! empty( $f['desc'] ) ) {
				echo '<p class="description">' . wp_kses_post( $f['desc'] ) . '</p>';
			}
			echo '</td>';
			echo '</tr>';
		}
		echo '</tbody></table>';
	}

	private function render_input( $name, $field, $value ) {
		$type        = isset( $field['type'] ) ? $field['type'] : 'text';
		$placeholder = isset( $field['placeholder'] ) ? $field['placeholder'] : '';

		switch ( $type ) {
			case 'url':
				printf(
					'<input type="url" id="%1$s" name="%1$s" value="%2$s" placeholder="%3$s" class="regular-text" />',
					esc_attr( $name ),
					esc_attr( $value ),
					esc_attr( $placeholder )
				);
				break;

			case 'icon':
				// Input + live preview + "Browse icons" button. The picker
				// JS targets the input by id. Stored value is an icon
				// slug (e.g. "palette") understood by HK_Icons.
				printf(
					'<input type="text" id="%1$s" name="%1$s" value="%2$s" placeholder="%3$s" class="regular-text" data-hk-icon-input="1" />',
					esc_attr( $name ),
					esc_attr( $value ),
					esc_attr( $placeholder )
				);
				$preview_svg = '';
				if ( $value && class_exists( 'HK_Icons' ) && HK_Icons::has( $value ) ) {
					$preview_svg = HK_Icons::svg( $value, array(
						'width'        => 22,
						'height'       => 22,
						'stroke-width' => '1.5',
					) );
				}
				printf(
					'<span class="hk-icon-preview" data-preview-for="%1$s">%2$s</span>',
					esc_attr( $name ),
					$preview_svg
				);
				printf(
					' <button type="button" class="button" data-hk-icon-picker data-target="%1$s">%2$s</button>',
					esc_attr( $name ),
					esc_html__( 'Browse icons', 'hyperkit' )
				);
				break;

			case 'media':
				$attachment_id = absint( $value );
				$url           = $attachment_id ? wp_get_attachment_url( $attachment_id ) : '';
				printf(
					'<input type="hidden" id="%1$s" name="%1$s" value="%2$s" />',
					esc_attr( $name ),
					esc_attr( $attachment_id )
				);
				echo '<div class="hk-lineup-media-wrap" style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">';
				printf(
					'<span class="hk-lineup-media-preview" style="display:inline-flex;align-items:center;justify-content:center;width:48px;height:48px;border:1px solid #ddd;border-radius:6px;background:#f6f7f7;overflow:hidden;">%s</span>',
					$url ? '<img src="' . esc_url( $url ) . '" alt="" style="max-width:100%;max-height:100%;" />' : '<span class="dashicons dashicons-format-image" style="color:#bbb;font-size:24px;"></span>'
				);
				printf(
					'<button type="button" class="button hk-lineup-media-pick" data-target="%1$s">%2$s</button>',
					esc_attr( $name ),
					esc_html__( 'Choose / Upload SVG', 'hyperkit' )
				);
				printf(
					'<button type="button" class="button hk-lineup-media-clear" data-target="%1$s" %3$s>%2$s</button>',
					esc_attr( $name ),
					esc_html__( 'Remove', 'hyperkit' ),
					$attachment_id ? '' : 'style="display:none;"'
				);
				echo '</div>';
				$this->print_media_script_once();
				break;

			default:
				printf(
					'<input type="text" id="%1$s" name="%1$s" value="%2$s" placeholder="%3$s" class="regular-text" />',
					esc_attr( $name ),
					esc_attr( $value ),
					esc_attr( $placeholder )
				);
		}
	}

	private function print_media_script_once() {
		static $printed = false;
		if ( $printed ) {
			return;
		}
		$printed = true;
		?>
		<script>
		jQuery(function($){
			var frame;
			$(document).on('click', '.hk-lineup-media-pick', function(e){
				e.preventDefault();
				var $btn   = $(this);
				var target = $btn.data('target');
				var $input = $('#' + target);
				var $wrap  = $btn.closest('.hk-lineup-media-wrap');

				if (frame) { frame.detach(); }
				frame = wp.media({
					title: '<?php echo esc_js( __( 'Select or upload an SVG icon', 'hyperkit' ) ); ?>',
					button: { text: '<?php echo esc_js( __( 'Use this file', 'hyperkit' ) ); ?>' },
					library: { type: 'image/svg+xml' },
					multiple: false
				});
				frame.on('select', function(){
					var att = frame.state().get('selection').first().toJSON();
					$input.val(att.id);
					$wrap.find('.hk-lineup-media-preview').html('<img src="' + att.url + '" alt="" style="max-width:100%;max-height:100%;" />');
					$wrap.find('.hk-lineup-media-clear').show();
				});
				frame.open();
			});
			$(document).on('click', '.hk-lineup-media-clear', function(e){
				e.preventDefault();
				var target = $(this).data('target');
				$('#' + target).val('');
				var $wrap = $(this).closest('.hk-lineup-media-wrap');
				$wrap.find('.hk-lineup-media-preview').html('<span class="dashicons dashicons-format-image" style="color:#bbb;font-size:24px;"></span>');
				$(this).hide();
			});
		});
		</script>
		<?php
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
				case 'url':
					$clean = esc_url_raw( $raw );
					break;
				case 'media':
					$clean = absint( $raw );
					break;
				default: // text + icon both stored as plain strings.
					$clean = sanitize_text_field( $raw );
			}
			update_post_meta( $post_id, $key, $clean );
		}
	}
}
