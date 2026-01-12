<?php
/**
 * Database handler for Glint WC Video Gallery
 */

if (!defined('ABSPATH')) {
    exit;
}

class Glint_WC_Video_Gallery_DB {

    /**
     * Create the custom table
     */
    public static function create_table() {
        global $wpdb;

        $table_name = $wpdb->prefix . 'glint_wc_video_gallery';

        $charset_collate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE $table_name (
            video_id mediumint(9) NOT NULL AUTO_INCREMENT,
            video_type varchar(10) NOT NULL,
            video_url text NOT NULL,
            product_id bigint(20) unsigned NOT NULL,
            PRIMARY KEY (video_id),
            UNIQUE KEY product_id (product_id)
        ) $charset_collate;";

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }

    /**
     * Insert or update video for a product
     */
    public static function save_video($product_id, $video_type, $video_url) {
        global $wpdb;

        $table_name = $wpdb->prefix . 'glint_wc_video_gallery';

        // Check if video already exists for this product
        $existing = $wpdb->get_row($wpdb->prepare("SELECT video_id FROM $table_name WHERE product_id = %d", $product_id));

        if ($existing) {
            // Update
            $wpdb->update(
                $table_name,
                array(
                    'video_type' => $video_type,
                    'video_url' => $video_url
                ),
                array('product_id' => $product_id),
                array('%s', '%s'),
                array('%d')
            );
        } else {
            // Insert
            $wpdb->insert(
                $table_name,
                array(
                    'video_type' => $video_type,
                    'video_url' => $video_url,
                    'product_id' => $product_id
                ),
                array('%s', '%s', '%d')
            );
        }
    }

    /**
     * Get video for a product
     */
    public static function get_video($product_id) {
        global $wpdb;

        $table_name = $wpdb->prefix . 'glint_wc_video_gallery';

        return $wpdb->get_row($wpdb->prepare("SELECT * FROM $table_name WHERE product_id = %d", $product_id));
    }

    /**
     * Delete video for a product
     */
    public static function delete_video($product_id) {
        global $wpdb;

        $table_name = $wpdb->prefix . 'glint_wc_video_gallery';

        $wpdb->delete($table_name, array('product_id' => $product_id), array('%d'));
    }
}
