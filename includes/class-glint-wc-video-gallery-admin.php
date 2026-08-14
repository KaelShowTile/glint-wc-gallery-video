<?php
/**
 * Admin interface for Glint WC Video Gallery
 */

if (!defined('ABSPATH')) {
    exit;
}

class Glint_WC_Video_Gallery_Admin {

    public function __construct() {
        add_filter('woocommerce_product_data_tabs', array($this, 'add_video_tab'));
        add_action('woocommerce_product_data_panels', array($this, 'video_tab_content'));
        add_action('save_post', array($this, 'save_video_meta_box'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_scripts'));
    }

    /**
     * Add video tab to product data
     */
    public function add_video_tab($tabs) {
        $tabs['glint_video'] = array(
            'label'    => __('Product Video', 'glint-wc-video-gallery'),
            'target'   => 'glint_video_product_data',
            'class'    => array(),
            'priority' => 50,
        );
        return $tabs;
    }

    //Video tab content
    public function video_tab_content() {
        global $post;

        wp_nonce_field('glint_wc_video_gallery_save', 'glint_wc_video_gallery_nonce');

        $videos = Glint_WC_Video_Gallery_DB::get_videos($post->ID);
        if (empty($videos)) {
            $videos = array((object)array('video_type' => '', 'video_url' => ''));
        }

        ?>
        <div id="glint_video_product_data" class="panel woocommerce_options_panel">
            <div class="options_group" id="glint_video_fields_container">
                <?php foreach ($videos as $index => $video) : ?>
                <div class="glint-video-group" style="border-bottom: 1px solid #eee; padding-bottom: 10px; margin-bottom: 10px;">
                    <p class="form-field">
                        <label><?php _e('Video Type', 'glint-wc-video-gallery'); ?></label>
                        <select name="glint_video_type[]" class="select short glint_video_type_select">
                            <option value=""><?php _e('Select Type', 'glint-wc-video-gallery'); ?></option>
                            <option value="local" <?php selected($video->video_type, 'local'); ?>><?php _e('Local Video', 'glint-wc-video-gallery'); ?></option>
                            <option value="yt" <?php selected($video->video_type, 'yt'); ?>><?php _e('YouTube', 'glint-wc-video-gallery'); ?></option>
                            <option value="vimeo" <?php selected($video->video_type, 'vimeo'); ?>><?php _e('Vimeo', 'glint-wc-video-gallery'); ?></option>
                        </select>
                    </p>
                    <p class="form-field">
                        <label><?php _e('Video URL', 'glint-wc-video-gallery'); ?></label>
                        <input type="text" name="glint_video_url[]" value="<?php echo esc_attr($video->video_url); ?>" class="input-text glint_video_url_input" style="width: 50%;" />
                        <button type="button" class="button glint_upload_video_btn" <?php echo ($video->video_type === 'local') ? '' : 'style="display: none;"'; ?>><?php _e('Upload Video', 'glint-wc-video-gallery'); ?></button>
                        <button type="button" class="button glint_remove_video_btn"><?php _e('Remove', 'glint-wc-video-gallery'); ?></button>
                    </p>
                </div>
                <?php endforeach; ?>
            </div>
            <p class="form-field">
                <button type="button" id="glint_add_video_btn" class="button button-primary"><?php _e('Add Video', 'glint-wc-video-gallery'); ?></button>
            </p>
            <div class="plugin_explaination">
                <p>To place the video in any position of description, use the ShortCode <code>[cht_wc_video]</code></p>
            </div>
        </div>
        <script>
        jQuery(document).ready(function($) {
            // Show/hide upload button based on type
            $(document).on('change', '.glint_video_type_select', function() {
                var btn = $(this).closest('.glint-video-group').find('.glint_upload_video_btn');
                if ($(this).val() === 'local') {
                    btn.show();
                } else {
                    btn.hide();
                }
            });

            // Upload video button
            $(document).on('click', '.glint_upload_video_btn', function(e) {
                e.preventDefault();
                var btn = $(this);
                var input = btn.closest('.glint-video-group').find('.glint_video_url_input');
                
                var custom_uploader = wp.media({
                    title: '<?php _e('Choose Video', 'glint-wc-video-gallery'); ?>',
                    button: {
                        text: '<?php _e('Choose Video', 'glint-wc-video-gallery'); ?>'
                    },
                    multiple: false,
                    library: {
                        type: 'video'
                    }
                }).on('select', function() {
                    var attachment = custom_uploader.state().get('selection').first().toJSON();
                    input.val(attachment.url);
                }).open();
            });

            // Add new video group
            $('#glint_add_video_btn').click(function(e) {
                e.preventDefault();
                var container = $('#glint_video_fields_container');
                var group = container.find('.glint-video-group').first().clone();
                group.find('input').val('');
                group.find('select').val('');
                group.find('.glint_upload_video_btn').hide();
                container.append(group);
            });

            // Remove video group
            $(document).on('click', '.glint_remove_video_btn', function(e) {
                e.preventDefault();
                if ($('.glint-video-group').length > 1) {
                    $(this).closest('.glint-video-group').remove();
                } else {
                    var group = $(this).closest('.glint-video-group');
                    group.find('input').val('');
                    group.find('select').val('');
                    group.find('.glint_upload_video_btn').hide();
                }
            });
        });
        </script>
        <?php
    }

    //Save meta box data
    public function save_video_meta_box($post_id) {
        if (!isset($_POST['glint_wc_video_gallery_nonce']) || !wp_verify_nonce($_POST['glint_wc_video_gallery_nonce'], 'glint_wc_video_gallery_save')) {
            return;
        }

        if (!current_user_can('edit_post', $post_id)) {
            return;
        }

        if (isset($_POST['glint_video_type']) && isset($_POST['glint_video_url'])) {
            $video_types = $_POST['glint_video_type'];
            $video_urls = $_POST['glint_video_url'];
            
            $videos_to_save = array();
            
            if (is_array($video_types) && is_array($video_urls)) {
                for ($i = 0; $i < count($video_types); $i++) {
                    $type = sanitize_text_field($video_types[$i]);
                    $url = sanitize_text_field($video_urls[$i]);
                    
                    if (!empty($type) && !empty($url)) {
                        $videos_to_save[] = array(
                            'type' => $type,
                            'url' => $url
                        );
                    }
                }
            }

            Glint_WC_Video_Gallery_DB::save_videos($post_id, $videos_to_save);
        }
    }

    //Enqueue scripts
    public function enqueue_scripts($hook) {
        if ($hook === 'post.php' || $hook === 'post-new.php') {
            wp_enqueue_media();
            wp_enqueue_script('jquery');
        }
    }
}
