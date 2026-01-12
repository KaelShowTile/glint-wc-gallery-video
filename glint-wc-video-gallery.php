<?php
/**
 * Plugin Name: CHT WooCommerce Video Gallery
 * Description: A WooCommerce plugin for CHT/GTO to add a video to products from media library or YouTube/Vimeo links.
 * Version: 1.0.0
 * Author:  Kael
 * Text Domain: glint-wc-video-gallery
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define constants
define('GLINT_WC_VIDEO_GALLERY_VERSION', '1.0.0');
define('GLINT_WC_VIDEO_GALLERY_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('GLINT_WC_VIDEO_GALLERY_PLUGIN_URL', plugin_dir_url(__FILE__));

// Include necessary files
require_once GLINT_WC_VIDEO_GALLERY_PLUGIN_DIR . 'includes/class-glint-wc-video-gallery-db.php';
require_once GLINT_WC_VIDEO_GALLERY_PLUGIN_DIR . 'includes/class-glint-wc-video-gallery-admin.php';
require_once GLINT_WC_VIDEO_GALLERY_PLUGIN_DIR . 'includes/class-glint-wc-video-gallery-frontend.php';

// Activation hook
register_activation_hook(__FILE__, 'glint_wc_video_gallery_activate');

function glint_wc_video_gallery_activate() {
    Glint_WC_Video_Gallery_DB::create_table();
}

// Deactivation hook
register_deactivation_hook(__FILE__, 'glint_wc_video_gallery_deactivate');

function glint_wc_video_gallery_deactivate() {
    // Cleanup if needed
}

// Initialize the plugin
function glint_wc_video_gallery_init() {
    if (class_exists('WooCommerce')) {
        new Glint_WC_Video_Gallery_Admin();
        new Glint_WC_Video_Gallery_Frontend();
    }
}
add_action('plugins_loaded', 'glint_wc_video_gallery_init');
