<?php
/**
 * Plugin Name: Video SEO Importer
 * Plugin URI:  https://yoursite.com/video-seo-importer
 * Description: CSV se video URLs import karo aur automatically SEO-optimized posts banao. Yoast SEO, Rank Math, aur All in One SEO support ke saath.
 * Version:     1.0.0
 * Author:      Your Name
 * Author URI:  https://yoursite.com
 * License:     GPL-2.0+
 * Text Domain: video-seo-importer
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'VSI_VERSION', '1.0.0' );
define( 'VSI_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'VSI_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'VSI_PLUGIN_FILE', __FILE__ );

// Load required files
require_once VSI_PLUGIN_DIR . 'includes/class-vsi-activator.php';
require_once VSI_PLUGIN_DIR . 'includes/class-vsi-csv-parser.php';
require_once VSI_PLUGIN_DIR . 'includes/class-vsi-video-meta.php';
require_once VSI_PLUGIN_DIR . 'includes/class-vsi-seo-handler.php';
require_once VSI_PLUGIN_DIR . 'includes/class-vsi-post-creator.php';
require_once VSI_PLUGIN_DIR . 'admin/class-vsi-admin.php';
require_once VSI_PLUGIN_DIR . 'public/class-vsi-public.php';

register_activation_hook( __FILE__, array( 'VSI_Activator', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'VSI_Activator', 'deactivate' ) );

function vsi_init() {
    new VSI_Admin();
    new VSI_Public();
}
add_action( 'plugins_loaded', 'vsi_init' );
