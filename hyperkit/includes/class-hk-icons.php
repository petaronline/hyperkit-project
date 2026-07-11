<?php
/**
 * HyperKit icon library.
 *
 * Inline SVG icons drawn in the Tabler / Lucide visual style — 24x24
 * viewBox, currentColor stroke, 1.75 stroke-width, rounded caps and
 * joins. All icons are MIT-licensed equivalents authored for this
 * plugin; they are not direct redistributions of Tabler or Lucide
 * source files.
 *
 * Usage:
 *   echo HK_Icons::svg( 'palette', array( 'class' => 'my-icon' ) );
 *   HK_Icons::has( 'palette' );  // true/false
 *   HK_Icons::all();             // ['slug' => 'Friendly Name', ...]
 *
 * Adding a new icon: append a slug => array( 'name' => '...',
 * 'paths' => '<path .../>' ) entry to self::library(). Paths must
 * use fill="none" or omit fill (stroke-only), since the SVG element
 * sets stroke="currentColor" fill="none" at the outer level.
 *
 * @package HyperKit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class HK_Icons {

	/**
	 * Render an inline SVG by slug. If the slug is missing, returns
	 * an empty string (callers should check with has() first if they
	 * need to handle the missing case).
	 *
	 * @param string $slug  Icon slug, e.g. "palette".
	 * @param array  $attrs Extra attributes (class, width, height, etc.)
	 */
	public static function svg( $slug, $attrs = array() ) {
		$icon = self::get( $slug );
		if ( ! $icon ) {
			return '';
		}

		$defaults = array(
			'xmlns'            => 'http://www.w3.org/2000/svg',
			'viewBox'          => '0 0 24 24',
			'width'            => 24,
			'height'           => 24,
			'fill'             => 'none',
			'stroke'           => 'currentColor',
			'stroke-width'     => '1.75',
			'stroke-linecap'   => 'round',
			'stroke-linejoin'  => 'round',
			'class'            => 'hk-icon hk-icon--' . $slug,
			'aria-hidden'      => 'true',
		);
		$attrs = array_merge( $defaults, $attrs );

		$attr_str = '';
		foreach ( $attrs as $k => $v ) {
			if ( $v === null || $v === '' ) continue;
			$attr_str .= ' ' . $k . '="' . esc_attr( $v ) . '"';
		}

		return '<svg' . $attr_str . '>' . $icon['paths'] . '</svg>';
	}

	public static function has( $slug ) {
		$lib = self::library();
		return isset( $lib[ $slug ] );
	}

	public static function get( $slug ) {
		$lib = self::library();
		return isset( $lib[ $slug ] ) ? $lib[ $slug ] : null;
	}

	/**
	 * Map of slug => "Friendly Name" for the picker UI.
	 */
	public static function all() {
		$out = array();
		foreach ( self::library() as $slug => $icon ) {
			$out[ $slug ] = $icon['name'];
		}
		return $out;
	}

	/**
	 * Same map but with keyword strings for searchable picker.
	 *
	 * Returns: [ ['slug'=>'palette','name'=>'Palette','kw'=>'design color'], ... ]
	 */
	public static function searchable( $only = null ) {
		$out = array();
		foreach ( self::library() as $slug => $icon ) {
			if ( $only && ! in_array( $slug, $only, true ) ) {
				continue;
			}
			$out[] = array(
				'slug' => $slug,
				'name' => $icon['name'],
				'kw'   => isset( $icon['kw'] ) ? $icon['kw'] : '',
			);
		}
		return $out;
	}

	/**
	 * The icon library itself. Each entry:
	 *   'slug' => [
	 *     'name'  => 'Friendly Name',
	 *     'kw'    => 'search keywords',
	 *     'paths' => '<path .../>'  (one or more SVG primitives;
	 *                                the wrapper <svg> is added at
	 *                                render time)
	 *   ]
	 *
	 * Style guide for new icons:
	 *   - 24x24 viewBox
	 *   - All shapes stroke-only (use fill="none" if needed)
	 *   - Geometry centered and balanced
	 *   - Curves slightly rounded — Tabler / Lucide feel
	 */
	private static function library() {
		static $lib = null;
		if ( $lib !== null ) return $lib;

		$lib = array(

			/* ===== Design & creative ===== */
			'palette' => array(
				'name'  => 'Palette',
				'kw'    => 'color paint design brand',
				'paths' => '<path d="M12 21a9 9 0 1 1 0-18c4.97 0 9 3.582 9 8 0 1.06-.413 2.077-1.146 2.828A4 4 0 0 1 17 15h-1.5a1.5 1.5 0 0 0-1 2.625 1.5 1.5 0 0 1-1 2.625A9 9 0 0 1 12 21Z"/><circle cx="7.5" cy="10.5" r="1"/><circle cx="12" cy="7.5" r="1"/><circle cx="16.5" cy="10.5" r="1"/>',
			),
			'paint-brush' => array(
				'name'  => 'Paintbrush',
				'kw'    => 'paint brush art design',
				'paths' => '<path d="M18.5 2.5a2.121 2.121 0 1 1 3 3L19 8l-3-3 2.5-2.5Z"/><path d="M16 5 8 13l3 3 8-8M8 13l-1.5 1.5a1 1 0 0 0 0 1.5l1.5 1.5 3-3M6 18l-2 3 3-2"/>',
			),
			'pen' => array(
				'name'  => 'Pen',
				'kw'    => 'write design pen edit',
				'paths' => '<path d="M14 4l6 6L8 22H2v-6L14 4Z"/><path d="M13 5l6 6"/>',
			),
			'vector' => array(
				'name'  => 'Vector',
				'kw'    => 'vector geometry design',
				'paths' => '<rect x="2" y="2" width="6" height="6" rx="1"/><rect x="16" y="16" width="6" height="6" rx="1"/><rect x="16" y="2" width="6" height="6" rx="1"/><rect x="2" y="16" width="6" height="6" rx="1"/><path d="M5 8v8M19 8v8M8 5h8M8 19h8"/>',
			),
			'eyedropper' => array(
				'name'  => 'Eyedropper',
				'kw'    => 'color picker sample',
				'paths' => '<path d="M11 7l6 6M4 20l3.5-3.5a3 3 0 0 1 0-4.243l5-5L17 11.5l-5 5a3 3 0 0 1-4.243 0L4 20Z"/><path d="M14.5 5.5a2.121 2.121 0 1 1 3 3L16 10l-3-3 1.5-1.5Z"/>',
			),
			'layers' => array(
				'name'  => 'Layers',
				'kw'    => 'stack design layers',
				'paths' => '<path d="M12 2 2 8l10 6 10-6-10-6Z"/><path d="m2 14 10 6 10-6M2 11l10 6 10-6"/>',
			),

			/* ===== Web / code ===== */
			'code' => array(
				'name'  => 'Code',
				'kw'    => 'code development html',
				'paths' => '<path d="m8 6-6 6 6 6M16 6l6 6-6 6M14 4l-4 16"/>',
			),
			'browser' => array(
				'name'  => 'Browser',
				'kw'    => 'browser window web',
				'paths' => '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 9h18"/><circle cx="6" cy="6.5" r=".5"/><circle cx="8" cy="6.5" r=".5"/><circle cx="10" cy="6.5" r=".5"/>',
			),
			'terminal' => array(
				'name'  => 'Terminal',
				'kw'    => 'code shell command',
				'paths' => '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m6 9 3 3-3 3M13 15h5"/>',
			),
			'mobile' => array(
				'name'  => 'Mobile',
				'kw'    => 'phone mobile responsive',
				'paths' => '<rect x="7" y="2" width="10" height="20" rx="2"/><path d="M11 18h2"/>',
			),
			'desktop' => array(
				'name'  => 'Desktop',
				'kw'    => 'monitor desktop screen',
				'paths' => '<rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/>',
			),
			'globe' => array(
				'name'  => 'Globe',
				'kw'    => 'world web internet',
				'paths' => '<circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15 15 0 0 1 0 20M12 2a15 15 0 0 0 0 20"/>',
			),
			'cloud' => array(
				'name'  => 'Cloud',
				'kw'    => 'cloud storage online',
				'paths' => '<path d="M17.5 19a4.5 4.5 0 1 0-1-8.95A5 5 0 0 0 2 11.5a4.5 4.5 0 0 0 4.5 4.5h11Z"/>',
			),

			/* ===== Motion / video ===== */
			'film' => array(
				'name'  => 'Film',
				'kw'    => 'film video motion',
				'paths' => '<rect x="3" y="3" width="18" height="18" rx="2"/><path d="M7 3v18M17 3v18M3 7h4M3 12h4M3 17h4M17 7h4M17 12h4M17 17h4"/>',
			),
			'video' => array(
				'name'  => 'Video',
				'kw'    => 'camera video record',
				'paths' => '<path d="m22 8-6 4 6 4V8Z"/><rect x="2" y="6" width="14" height="12" rx="2"/>',
			),
			'camera' => array(
				'name'  => 'Camera',
				'kw'    => 'photo camera shoot',
				'paths' => '<path d="M14.5 4h-5l-2 3H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3.5l-2-3Z"/><circle cx="12" cy="13" r="4"/>',
			),
			'play' => array(
				'name'  => 'Play',
				'kw'    => 'play video media',
				'paths' => '<circle cx="12" cy="12" r="10"/><path d="m10 8 6 4-6 4V8Z"/>',
			),
			'wand' => array(
				'name'  => 'Magic Wand',
				'kw'    => 'magic effect motion',
				'paths' => '<path d="m15 4-3 3L4 19l1.5 1.5L17 9l3-3-3-3Z"/><path d="m12 7 3 3M9 3l1 2 2 1-2 1-1 2-1-2-2-1 2-1 1-2ZM18 13l.7 1.4 1.4.6-1.4.6-.7 1.4-.7-1.4-1.4-.6 1.4-.6.7-1.4Z"/>',
			),
			'sparkles' => array(
				'name'  => 'Sparkles',
				'kw'    => 'sparkles glitter effect',
				'paths' => '<path d="m12 3 1.9 4.6L18.5 9.5l-4.6 1.9L12 16l-1.9-4.6L5.5 9.5l4.6-1.9L12 3ZM19 14l.95 2.3L22 17l-2.05.7L19 20l-.95-2.3L16 17l2.05-.7L19 14ZM5 17l.6 1.4L7 19l-1.4.6L5 21l-.6-1.4L3 19l1.4-.6L5 17Z"/>',
			),

			/* ===== Strategy / business ===== */
			'target' => array(
				'name'  => 'Target',
				'kw'    => 'bullseye target strategy goal',
				'paths' => '<circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="6"/><circle cx="12" cy="12" r="2"/>',
			),
			'compass' => array(
				'name'  => 'Compass',
				'kw'    => 'direction navigate strategy',
				'paths' => '<circle cx="12" cy="12" r="10"/><path d="m15 9-2 6-6 2 2-6 6-2Z"/>',
			),
			'map' => array(
				'name'  => 'Map',
				'kw'    => 'map navigate roadmap',
				'paths' => '<path d="m3 6 6-3 6 3 6-3v15l-6 3-6-3-6 3V6Z"/><path d="M9 3v15M15 6v15"/>',
			),
			'route' => array(
				'name'  => 'Route',
				'kw'    => 'path direction journey',
				'paths' => '<circle cx="6" cy="19" r="3"/><circle cx="18" cy="5" r="3"/><path d="M9 19h6a3 3 0 0 0 0-6h-6a3 3 0 0 1 0-6h6"/>',
			),
			'chart-line' => array(
				'name'  => 'Chart Line',
				'kw'    => 'analytics growth data',
				'paths' => '<path d="M3 3v18h18"/><path d="m7 14 3-4 3 3 5-7"/>',
			),
			'chart-bar' => array(
				'name'  => 'Chart Bar',
				'kw'    => 'analytics data stats',
				'paths' => '<path d="M3 3v18h18"/><path d="M7 17V11M12 17V7M17 17v-9"/>',
			),
			'chart-pie' => array(
				'name'  => 'Chart Pie',
				'kw'    => 'analytics data share',
				'paths' => '<path d="M21.21 15.89A10 10 0 1 1 8 2.83"/><path d="M22 12A10 10 0 0 0 12 2v10h10Z"/>',
			),
			'search' => array(
				'name'  => 'Search',
				'kw'    => 'search research find magnifier',
				'paths' => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4-4"/>',
			),
			'lightbulb' => array(
				'name'  => 'Lightbulb',
				'kw'    => 'idea insight strategy',
				'paths' => '<path d="M9 18h6M10 22h4M12 2a7 7 0 0 0-4 12.7c1 1 1.5 2 1.5 3.3h5c0-1.3.5-2.3 1.5-3.3A7 7 0 0 0 12 2Z"/>',
			),
			'brain' => array(
				'name'  => 'Brain',
				'kw'    => 'think strategy mind',
				'paths' => '<path d="M12 5a3 3 0 0 0-5.997.124 4 4 0 0 0-2.526 5.77 4 4 0 0 0 .556 6.588A4 4 0 0 0 12 20.5V5ZM12 5a3 3 0 0 1 5.997.124 4 4 0 0 1 2.526 5.77 4 4 0 0 1-.556 6.588A4 4 0 0 1 12 20.5V5Z"/>',
			),
			'puzzle' => array(
				'name'  => 'Puzzle',
				'kw'    => 'solve fit strategy',
				'paths' => '<path d="M19.5 14.5h.5a2 2 0 1 0 0-4h-.5V9a2 2 0 0 0-2-2h-1.5v-.5a2 2 0 1 0-4 0V7H10a2 2 0 0 0-2 2v1.5h-.5a2 2 0 1 0 0 4H8V16a2 2 0 0 0 2 2h1.5v.5a2 2 0 1 0 4 0V18h1.5a2 2 0 0 0 2-2v-1.5Z"/>',
			),
			'flag' => array(
				'name'  => 'Flag',
				'kw'    => 'milestone goal flag',
				'paths' => '<path d="M4 3v18M4 4l14 1-3 5 3 5H4"/>',
			),
			'trophy' => array(
				'name'  => 'Trophy',
				'kw'    => 'trophy win achievement award',
				'paths' => '<path d="M6 9V4h12v5a6 6 0 1 1-12 0Z"/><path d="M6 5H3a2 2 0 0 0 0 4h3M18 5h3a2 2 0 0 1 0 4h-3M9 21h6M12 15v6"/>',
			),
			'handshake' => array(
				'name'  => 'Handshake',
				'kw'    => 'deal partnership',
				'paths' => '<path d="m11 17 2 2 5-5M3 11l5-5 4 4M21 13l-5-5-4 4M3 11l3 3 2-2"/><path d="m13 13 4-4M6 14l5 5"/>',
			),

			/* ===== People / team ===== */
			'user' => array(
				'name'  => 'User',
				'kw'    => 'person profile user',
				'paths' => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 1 1 16 0"/>',
			),
			'users' => array(
				'name'  => 'Users',
				'kw'    => 'team people group',
				'paths' => '<circle cx="9" cy="8" r="4"/><path d="M2 21a7 7 0 0 1 14 0M17 11a4 4 0 0 0 0-8M22 21a7 7 0 0 0-5-6.7"/>',
			),
			'chat' => array(
				'name'  => 'Chat',
				'kw'    => 'chat talk discuss comments',
				'paths' => '<path d="M21 12a8 8 0 0 1-14 5l-4 1 1-4a8 8 0 1 1 17-2Z"/><circle cx="8.5" cy="12" r=".5"/><circle cx="12" cy="12" r=".5"/><circle cx="15.5" cy="12" r=".5"/>',
			),
			'microphone' => array(
				'name'  => 'Microphone',
				'kw'    => 'audio voice record',
				'paths' => '<rect x="9" y="2" width="6" height="12" rx="3"/><path d="M5 11a7 7 0 0 0 14 0M12 18v3"/>',
			),
			'headphones' => array(
				'name'  => 'Headphones',
				'kw'    => 'audio listen music',
				'paths' => '<path d="M3 18v-6a9 9 0 0 1 18 0v6M21 19a2 2 0 0 1-2 2h-1v-7h1a2 2 0 0 1 2 2v3ZM3 19a2 2 0 0 0 2 2h1v-7H5a2 2 0 0 0-2 2v3Z"/>',
			),

			/* ===== Calendar / time ===== */
			'calendar' => array(
				'name'  => 'Calendar',
				'kw'    => 'date schedule event',
				'paths' => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M3 10h18M8 2v4M16 2v4"/>',
			),
			'clock' => array(
				'name'  => 'Clock',
				'kw'    => 'time schedule clock',
				'paths' => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
			),
			'hourglass' => array(
				'name'  => 'Hourglass',
				'kw'    => 'time waiting',
				'paths' => '<path d="M6 2h12M6 22h12M6 2v3a6 6 0 0 0 12 0V2M6 22v-3a6 6 0 0 1 12 0v3"/>',
			),
			'bell' => array(
				'name'  => 'Bell',
				'kw'    => 'notification alert bell',
				'paths' => '<path d="M6 8a6 6 0 0 1 12 0c0 7 3 8 3 8H3s3-1 3-8M10 21h4"/>',
			),

			/* ===== Communication ===== */
			'mail' => array(
				'name'  => 'Mail',
				'kw'    => 'email envelope contact',
				'paths' => '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m2 7 10 7 10-7"/>',
			),
			'send' => array(
				'name'  => 'Send',
				'kw'    => 'send message paper plane',
				'paths' => '<path d="m22 2-11 11M22 2l-7 20-4-9-9-4 20-7Z"/>',
			),
			'phone' => array(
				'name'  => 'Phone',
				'kw'    => 'call contact phone',
				'paths' => '<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6A19.79 19.79 0 0 1 2.12 4.18 2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92Z"/>',
			),
			'megaphone' => array(
				'name'  => 'Megaphone',
				'kw'    => 'announce marketing voice',
				'paths' => '<path d="m3 11 18-8v18l-18-8v-2ZM11 13v6a2 2 0 0 1-4 0v-4"/>',
			),

			/* ===== Files / docs ===== */
			'file' => array(
				'name'  => 'File',
				'kw'    => 'document file',
				'paths' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8l-6-6Z"/><path d="M14 2v6h6"/>',
			),
			'document' => array(
				'name'  => 'Document',
				'kw'    => 'document text file lines',
				'paths' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8l-6-6Z"/><path d="M14 2v6h6M8 13h8M8 17h6"/>',
			),
			'folder' => array(
				'name'  => 'Folder',
				'kw'    => 'folder directory',
				'paths' => '<path d="M3 7v12a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-7l-3-3H5a2 2 0 0 0-2 2Z"/>',
			),
			'book' => array(
				'name'  => 'Book',
				'kw'    => 'read learn knowledge',
				'paths' => '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20V2H6.5A2.5 2.5 0 0 0 4 4.5v15ZM4 19.5A2.5 2.5 0 0 0 6.5 22H20v-5H6.5A2.5 2.5 0 0 0 4 19.5Z"/>',
			),
			'newspaper' => array(
				'name'  => 'Newspaper',
				'kw'    => 'news article press',
				'paths' => '<rect x="3" y="5" width="14" height="16" rx="2"/><path d="M21 7v12a2 2 0 0 1-2 2h-2M7 9h6M7 13h6M7 17h3"/>',
			),
			'clipboard' => array(
				'name'  => 'Clipboard',
				'kw'    => 'copy clipboard list',
				'paths' => '<rect x="8" y="3" width="8" height="4" rx="1"/><path d="M16 5h2a2 2 0 0 1 2 2v13a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2h2"/>',
			),
			'list' => array(
				'name'  => 'List',
				'kw'    => 'list bullet items',
				'paths' => '<path d="M8 6h13M8 12h13M8 18h13"/><circle cx="3.5" cy="6" r=".5"/><circle cx="3.5" cy="12" r=".5"/><circle cx="3.5" cy="18" r=".5"/>',
			),
			'bookmark' => array(
				'name'  => 'Bookmark',
				'kw'    => 'save bookmark',
				'paths' => '<path d="M19 21V5a2 2 0 0 0-2-2H7a2 2 0 0 0-2 2v16l7-4 7 4Z"/>',
			),

			/* ===== Misc ===== */
			'heart' => array(
				'name'  => 'Heart',
				'kw'    => 'love like favorite',
				'paths' => '<path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21l7.78-7.55 1.06-1.06a5.5 5.5 0 0 0 0-7.78Z"/>',
			),
			'star' => array(
				'name'  => 'Star',
				'kw'    => 'favorite rating star',
				'paths' => '<path d="m12 2 3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2Z"/>',
			),
			'bolt' => array(
				'name'  => 'Bolt',
				'kw'    => 'lightning fast power energy',
				'paths' => '<path d="M13 2 3 14h7l-1 8 11-12h-7l1-8Z"/>',
			),
			'fire' => array(
				'name'  => 'Fire',
				'kw'    => 'hot trending flame',
				'paths' => '<path d="M8.5 14.5A2.5 2.5 0 0 0 11 17c2 0 3.5-1.5 3.5-3.5 0-1.5-1-3-2-4-1.7-1.7-3-3.5-3-7 0 2-1 4-2 5-1 1-3 3-3 5.5C4.5 16 7 19 12 19s7.5-3 7.5-6.5c0-3-2-5.5-3-6.5-1-1-2-2-2-3.5-1 2-2 4-3 5"/>',
			),
			'rocket' => array(
				'name'  => 'Rocket',
				'kw'    => 'launch startup fast',
				'paths' => '<path d="M14 4.5a14 14 0 0 1 5 4.5L17 11h-2L14 4.5ZM9.5 19a14 14 0 0 1-4.5-5L7 12h2L9.5 19ZM14 4.5C12 7 12 12 12 12s-5 0-7.5 2C2 16.5 7 22 7 22s5.5-2.5 5-5L19 9.5c2.5.5 5-2.5 3-4.5s-5.5-1-5-3Z"/>',
			),
			'gem' => array(
				'name'  => 'Gem',
				'kw'    => 'diamond premium gem',
				'paths' => '<path d="m6 3 6 18 6-18H6Z"/><path d="m2 9 10 12L22 9M2 9h20"/>',
			),
			'crown' => array(
				'name'  => 'Crown',
				'kw'    => 'premium top king',
				'paths' => '<path d="m2 7 5 5 5-9 5 9 5-5-2 13H4L2 7Z"/>',
			),
			'gift' => array(
				'name'  => 'Gift',
				'kw'    => 'present reward bonus',
				'paths' => '<rect x="3" y="8" width="18" height="4" rx="1"/><path d="M12 8v13M5 12v9a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-9M12 8H7.5a2.5 2.5 0 0 1 0-5C9 3 12 8 12 8ZM12 8h4.5a2.5 2.5 0 0 0 0-5C15 3 12 8 12 8Z"/>',
			),
			'settings' => array(
				'name'  => 'Settings',
				'kw'    => 'settings gear options cog',
				'paths' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3h0a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8v0a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1Z"/>',
			),
			'tools' => array(
				'name'  => 'Tools',
				'kw'    => 'tools wrench utility',
				'paths' => '<path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.77 3.77Z"/>',
			),
			'flask' => array(
				'name'  => 'Flask',
				'kw'    => 'experiment lab science',
				'paths' => '<path d="M10 2v6L4 20a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2L14 8V2"/><path d="M9 2h6M7 14h10"/>',
			),
			'cube' => array(
				'name'  => 'Cube',
				'kw'    => '3d block product',
				'paths' => '<path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.27 7 8.73 5 8.73-5M12 22V12"/>',
			),
			'shopping-bag' => array(
				'name'  => 'Shopping Bag',
				'kw'    => 'shop ecommerce buy',
				'paths' => '<path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4H6ZM3 6h18M16 10a4 4 0 0 1-8 0"/>',
			),
			'tag' => array(
				'name'  => 'Tag',
				'kw'    => 'label price tag',
				'paths' => '<path d="m20.59 13.41-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82Z"/><circle cx="7" cy="7" r="1"/>',
			),
			'ticket' => array(
				'name'  => 'Ticket',
				'kw'    => 'event entry pass ticket',
				'paths' => '<path d="M2 9a3 3 0 0 1 3-3h14a3 3 0 0 1 3 3v3a2 2 0 0 0-2 2 2 2 0 0 0 2 2v3a3 3 0 0 1-3 3H5a3 3 0 0 1-3-3v-3a2 2 0 0 0 2-2 2 2 0 0 0-2-2V9ZM13 5v2M13 17v2M13 11v2"/>',
			),
			'thumbs-up' => array(
				'name'  => 'Thumbs Up',
				'kw'    => 'like good approve',
				'paths' => '<path d="M7 22V11M3 13v7a1 1 0 0 0 1 1h3V11H4a1 1 0 0 0-1 1v1Z"/><path d="M21 11a2 2 0 0 0-2-2h-5l1-4a3 3 0 0 0-3-3l-5 9v11h12.5a2 2 0 0 0 2-1.7l1.4-7A2 2 0 0 0 21 11Z"/>',
			),
			'check' => array(
				'name'  => 'Check',
				'kw'    => 'yes ok done check',
				'paths' => '<path d="m5 12 5 5L20 7"/>',
			),
			'plus' => array(
				'name'  => 'Plus',
				'kw'    => 'add new create',
				'paths' => '<path d="M12 5v14M5 12h14"/>',
			),
			'arrow-right' => array(
				'name'  => 'Arrow Right',
				'kw'    => 'next forward go',
				'paths' => '<path d="M5 12h14M13 5l7 7-7 7"/>',
			),
			'external-link' => array(
				'name'  => 'External Link',
				'kw'    => 'link external open',
				'paths' => '<path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6M15 3h6v6M10 14 21 3"/>',
			),
			'link' => array(
				'name'  => 'Link',
				'kw'    => 'url hyperlink chain',
				'paths' => '<path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/>',
			),
			'share' => array(
				'name'  => 'Share',
				'kw'    => 'share social network',
				'paths' => '<circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="m8.59 13.51 6.83 3.98M15.41 6.51l-6.82 3.98"/>',
			),
			'download' => array(
				'name'  => 'Download',
				'kw'    => 'download save get',
				'paths' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3"/>',
			),
			'upload' => array(
				'name'  => 'Upload',
				'kw'    => 'upload send file',
				'paths' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M17 8l-5-5-5 5M12 3v12"/>',
			),
			'lock' => array(
				'name'  => 'Lock',
				'kw'    => 'secure private lock',
				'paths' => '<rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
			),
			'shield' => array(
				'name'  => 'Shield',
				'kw'    => 'secure protect safe',
				'paths' => '<path d="M12 2 4 5v6c0 5.55 3.84 10.74 8 12 4.16-1.26 8-6.45 8-12V5l-8-3Z"/>',
			),
			'key' => array(
				'name'  => 'Key',
				'kw'    => 'secret access password',
				'paths' => '<circle cx="7.5" cy="15.5" r="4.5"/><path d="m21 2-9.6 9.6M15.5 7.5l3 3L22 7l-3-3"/>',
			),
			'home' => array(
				'name'  => 'Home',
				'kw'    => 'home main start house',
				'paths' => '<path d="m3 10 9-7 9 7v10a2 2 0 0 1-2 2h-4v-7h-6v7H5a2 2 0 0 1-2-2V10Z"/>',
			),
			'building' => array(
				'name'  => 'Building',
				'kw'    => 'company office work',
				'paths' => '<rect x="4" y="2" width="16" height="20" rx="2"/><path d="M9 22v-4h6v4M8 6h.01M16 6h.01M12 6h.01M8 10h.01M16 10h.01M12 10h.01M8 14h.01M16 14h.01M12 14h.01"/>',
			),
			'briefcase' => array(
				'name'  => 'Briefcase',
				'kw'    => 'work business job',
				'paths' => '<rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/>',
			),
			'location' => array(
				'name'  => 'Location Pin',
				'kw'    => 'place map address',
				'paths' => '<path d="M20 10c0 7-8 13-8 13S4 17 4 10a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/>',
			),
			'music' => array(
				'name'  => 'Music',
				'kw'    => 'audio music note',
				'paths' => '<path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/>',
			),
			'info' => array(
				'name'  => 'Info',
				'kw'    => 'information about',
				'paths' => '<circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/>',
			),
			'question' => array(
				'name'  => 'Question',
				'kw'    => 'help ask question',
				'paths' => '<circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3M12 17h.01"/>',
			),
			'quote' => array(
				'name'  => 'Quote',
				'kw'    => 'quote testimonial say',
				'paths' => '<path d="M3 21c3 0 7-1 7-8V5a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v6c0 3 2 5 5 5M14 21c3 0 7-1 7-8V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v6c0 3 2 5 5 5"/>',
			),
			'graduation' => array(
				'name'  => 'Graduation',
				'kw'    => 'education learn school graduate',
				'paths' => '<path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c0 1.66 2.69 3 6 3s6-1.34 6-3v-5"/>',
			),
			'coffee' => array(
				'name'  => 'Coffee',
				'kw'    => 'coffee drink break',
				'paths' => '<path d="M17 8h1a4 4 0 1 1 0 8h-1M3 8h14v9a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4V8ZM6 2v3M10 2v3M14 2v3"/>',
			),

			/* ===== Module-specific icons (used in module.php headers) ===== */
			'list-numbers' => array(
				'name'  => 'List Numbers',
				'kw'    => 'list numbered ordered',
				'paths' => '<path d="M11 6h11M11 12h11M11 18h11"/><path d="M3 4h2v5M3 9h4M4 14h2a1 1 0 0 1 0 2H4l-1 4h4"/>',
			),
			'photo' => array(
				'name'  => 'Photo',
				'kw'    => 'image photo picture',
				'paths' => '<rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 15-5-5L5 21"/>',
			),
			'photos' => array(
				'name'  => 'Photos',
				'kw'    => 'images photos gallery',
				'paths' => '<rect x="6" y="6" width="16" height="16" rx="2"/><path d="M2 18V4a2 2 0 0 1 2-2h14"/><circle cx="12" cy="12" r="1.5"/><path d="m22 18-4-4L8 24"/>',
			),
			'badge' => array(
				'name'  => 'Badge',
				'kw'    => 'team badge profile',
				'paths' => '<path d="M3.85 8.62a4 4 0 0 1 4.78-4.77 4 4 0 0 1 6.74 0 4 4 0 0 1 4.78 4.78 4 4 0 0 1 0 6.74 4 4 0 0 1-4.77 4.78 4 4 0 0 1-6.75 0 4 4 0 0 1-4.78-4.77 4 4 0 0 1 0-6.76Z"/><path d="m9 12 2 2 4-4"/>',
			),
			'timeline' => array(
				'name'  => 'Timeline',
				'kw'    => 'timeline years history',
				'paths' => '<path d="M3 12h18"/><circle cx="6" cy="12" r="2"/><circle cx="12" cy="12" r="2"/><circle cx="18" cy="12" r="2"/>',
			),
			'eye' => array(
				'name'  => 'Eye',
				'kw'    => 'view eye reveal show',
				'paths' => '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/>',
			),
			'gradient' => array(
				'name'  => 'Gradient',
				'kw'    => 'gradient mesh wave',
				'paths' => '<rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 12c4 0 6-4 9-4s5 4 9 4M3 18c4 0 6-4 9-4s5 4 9 4"/>',
			),
			'box' => array(
				'name'  => 'Box',
				'kw'    => 'box icon-box card',
				'paths' => '<rect x="3" y="3" width="18" height="18" rx="2"/><path d="M9 11h.01M9 15h6"/>',
			),
			'logos' => array(
				'name'  => 'Logos',
				'kw'    => 'logos brands carousel',
				'paths' => '<rect x="3" y="6" width="6" height="12" rx="1"/><rect x="15" y="6" width="6" height="12" rx="1"/><path d="M9 12h6"/>',
			),
			'grid' => array(
				'name'  => 'Grid',
				'kw'    => 'grid posts layout',
				'paths' => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
			),
			'text-reveal' => array(
				'name'  => 'Text Reveal',
				'kw'    => 'text reveal scroll',
				'paths' => '<path d="M4 7V5a1 1 0 0 1 1-1h14a1 1 0 0 1 1 1v2M9 20h6M12 4v16"/>',
			),
			'columns' => array(
				'name'  => 'Columns',
				'kw'    => 'columns marquee tracks',
				'paths' => '<rect x="3" y="3" width="6" height="18" rx="1"/><rect x="15" y="3" width="6" height="18" rx="1"/>',
			),
			'highlight' => array(
				'name'  => 'Highlight',
				'kw'    => 'highlight marker pen underline',
				'paths' => '<path d="M3 19h18"/><path d="M12 15l5 -5l-3 -3l-5 5v3h3z"/><path d="M14 7l3 3"/><path d="M5 19l3 -3"/>',
			),

			/* The icons below mirror specific Tabler glyphs by name.
			 * Path data adapted from the upstream MIT-licensed source. */
			'timeline-event' => array(
				'name'  => 'Timeline Event',
				'kw'    => 'event timeline marker pin',
				'paths' => '<path d="M12 20m-2 0a2 2 0 1 0 4 0a2 2 0 1 0 -4 0"/><path d="M10 20h-6"/><path d="M14 20h6"/><path d="M12 15l-2 -2h-3a1 1 0 0 1 -1 -1v-8a1 1 0 0 1 1 -1h10a1 1 0 0 1 1 1v8a1 1 0 0 1 -1 1h-3l-2 2z"/>',
			),
			'eye-dotted' => array(
				'name'  => 'Eye Dotted',
				'kw'    => 'view eye reveal hover preview',
				'paths' => '<path d="M21 12c-2.4 4 -5.4 6 -9 6c-3.6 0 -6.6 -2 -9 -6"/><path d="M3 12c2.4 -4 5.4 -6 9 -6c3.6 0 6.6 2 9 6"/><circle cx="12" cy="12" r="0.4"/><circle cx="10" cy="11" r="0.4"/><circle cx="14" cy="11" r="0.4"/><circle cx="10" cy="13" r="0.4"/><circle cx="14" cy="13" r="0.4"/>',
			),
			'grain' => array(
				'name'  => 'Grain',
				'kw'    => 'grain noise texture dots',
				'paths' => '<path d="M3.5 9.5a1 1 0 1 0 2 0a1 1 0 1 0 -2 0"/><path d="M8.5 4.5a1 1 0 1 0 2 0a1 1 0 1 0 -2 0"/><path d="M8.5 14.5a1 1 0 1 0 2 0a1 1 0 1 0 -2 0"/><path d="M3.5 19.5a1 1 0 1 0 2 0a1 1 0 1 0 -2 0"/><path d="M13.5 9.5a1 1 0 1 0 2 0a1 1 0 1 0 -2 0"/><path d="M18.5 4.5a1 1 0 1 0 2 0a1 1 0 1 0 -2 0"/><path d="M13.5 19.5a1 1 0 1 0 2 0a1 1 0 1 0 -2 0"/><path d="M18.5 14.5a1 1 0 1 0 2 0a1 1 0 1 0 -2 0"/>',
			),
			'carousel-horizontal' => array(
				'name'  => 'Carousel Horizontal',
				'kw'    => 'carousel logos slider horizontal',
				'paths' => '<path d="M8 5h8a1 1 0 0 1 1 1v12a1 1 0 0 1 -1 1h-8a1 1 0 0 1 -1 -1v-12a1 1 0 0 1 1 -1z"/><path d="M22 7v10"/><path d="M2 7v10"/>',
			),
			'carousel-vertical' => array(
				'name'  => 'Carousel Vertical',
				'kw'    => 'carousel vertical marquee column',
				'paths' => '<path d="M19 8v8a1 1 0 0 1 -1 1h-12a1 1 0 0 1 -1 -1v-8a1 1 0 0 1 1 -1h12a1 1 0 0 1 1 1z"/><path d="M7 22v-1a1 1 0 0 1 1 -1h8a1 1 0 0 1 1 1v1"/><path d="M17 2v1a1 1 0 0 1 -1 1h-8a1 1 0 0 1 -1 -1v-1"/>',
			),
			'eye-table' => array(
				'name'  => 'Eye Table',
				'kw'    => 'eye text reveal table view',
				'paths' => '<path d="M11.5 18c-3.18 -.21 -5.94 -2.21 -8.5 -6c2.4 -4 5.4 -6 9 -6c3.6 0 6.6 2 9 6"/><path d="M10 12a2 2 0 1 0 4 0a2 2 0 0 0 -4 0"/><path d="M15 19h7"/><path d="M15 22h7"/><path d="M18 19v3"/>',
			),
			'users' => array(
				'name'  => 'Users',
				'kw'    => 'users team people members group',
				'paths' => '<path d="M10 13a2 2 0 1 0 4 0a2 2 0 0 0 -4 0"/><path d="M8 21v-1a2 2 0 0 1 2 -2h4a2 2 0 0 1 2 2v1"/><path d="M15 5a2 2 0 1 0 4 0a2 2 0 0 0 -4 0"/><path d="M17 10h2a2 2 0 0 1 2 2v1"/><path d="M5 5a2 2 0 1 0 4 0a2 2 0 0 0 -4 0"/><path d="M3 13v-1a2 2 0 0 1 2 -2h2"/>',
			),
		);

		return $lib;
	}
}
