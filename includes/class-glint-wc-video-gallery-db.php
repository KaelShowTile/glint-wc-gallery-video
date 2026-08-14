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
            KEY product_id (product_id)
        ) $charset_collate;";

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);

        // Check if unique index exists and drop it if it does
        $index_exists = $wpdb->get_row("SHOW INDEX FROM {$table_name} WHERE Key_name = 'product_id' AND Non_unique = 0");
        if ($index_exists) {
            $wpdb->query("ALTER TABLE {$table_name} DROP INDEX product_id");
            $wpdb->query("ALTER TABLE {$table_name} ADD INDEX product_id (product_id)");
        }
    }

    /**
     * Save multiple videos for a product
     */
    public static function save_videos($product_id, $videos) {
        global $wpdb;

        $table_name = $wpdb->prefix . 'glint_wc_video_gallery';

        // First, delete all existing videos for this product
        self::delete_video($product_id);

        // Then insert the new videos
        if (!empty($videos) && is_array($videos)) {
            foreach ($videos as $video) {
                if (!empty($video['type']) && !empty($video['url'])) {
                    $wpdb->insert(
                        $table_name,
                        array(
                            'video_type' => $video['type'],
                            'video_url' => $video['url'],
                            'product_id' => $product_id
                        ),
                        array('%s', '%s', '%d')
                    );
                }
            }
        }
    }

    /**
     * Get first video for a product
     */
    public static function get_video($product_id) {
        global $wpdb;

        $table_name = $wpdb->prefix . 'glint_wc_video_gallery';

        return $wpdb->get_row($wpdb->prepare("SELECT * FROM $table_name WHERE product_id = %d ORDER BY video_id ASC LIMIT 1", $product_id));
    }

    /**
     * Get all videos for a product
     */
    public static function get_videos($product_id) {
        global $wpdb;

        $table_name = $wpdb->prefix . 'glint_wc_video_gallery';

        return $wpdb->get_results($wpdb->prepare("SELECT * FROM $table_name WHERE product_id = %d ORDER BY video_id ASC", $product_id));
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
