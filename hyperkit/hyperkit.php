<?php
/**
 * Plugin Name:       HyperKit
 * Plugin URI:        https://thehyperstudio.us/
 * Description:       An umbrella of Elementor widgets and tools by The Hyper Studio. Manage modules, upload your own, toggle them on and off.
 * Version:           1.14.4
 * Author:            The Hyper Studio
 * Author URI:        https://thehyperstudio.us/
 * Text Domain:       hyperkit
 * Domain Path:       /languages
 * Requires at least: 5.6
 * Requires PHP:      7.0
 * License:           GPL v2 or later
 *
 * @package HyperKit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// ---------------------------------------------------------------------------
// Constants
// ---------------------------------------------------------------------------
define( 'HYPERKIT_VERSION', '1.14.4' );
define( 'HYPERKIT_FILE', __FILE__ );
define( 'HYPERKIT_DIR', plugin_dir_path( __FILE__ ) );
define( 'HYPERKIT_URL', plugin_dir_url( __FILE__ ) );
define( 'HYPERKIT_BASENAME', plugin_basename( __FILE__ ) );
define( 'HYPERKIT_CORE_MODULES_DIR', HYPERKIT_DIR . 'modules/' );
define( 'HYPERKIT_TEXTDOMAIN', 'hyperkit' );
define( 'HYPERKIT_AUTHOR_NAME', 'The Hyper Studio' );
define( 'HYPERKIT_AUTHOR_URL', 'https://thehyperstudio.us/' );

// User-uploaded modules live in /wp-content/uploads/hyperkit-modules/
// so they survive plugin updates.
$hyperkit_uploads = wp_upload_dir( null, false );
define( 'HYPERKIT_USER_MODULES_DIR', trailingslashit( $hyperkit_uploads['basedir'] ) . 'hyperkit-modules/' );
define( 'HYPERKIT_USER_MODULES_URL', trailingslashit( $hyperkit_uploads['baseurl'] ) . 'hyperkit-modules/' );
unset( $hyperkit_uploads );

// Elementor category slug used by every widget.
define( 'HYPERKIT_ELEMENTOR_CATEGORY', 'hyperkit' );

// ---------------------------------------------------------------------------
// Bootstrap
// ---------------------------------------------------------------------------
require_once HYPERKIT_DIR . 'includes/class-hyperkit.php';

HyperKit::instance();

// ---------------------------------------------------------------------------
// Activation / deactivation
// ---------------------------------------------------------------------------
register_activation_hook( __FILE__, array( 'HyperKit', 'on_activate' ) );
register_deactivation_hook( __FILE__, array( 'HyperKit', 'on_deactivate' ) );
