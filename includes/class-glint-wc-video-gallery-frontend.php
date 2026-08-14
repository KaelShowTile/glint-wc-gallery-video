<?php
//Frontend display for Glint WC Video Gallery


if (!defined('ABSPATH')) {
    exit;
}

class Glint_WC_Video_Gallery_Frontend {

    public function __construct() {
        add_shortcode('cht_wc_video', array($this, 'video_shortcode'));
    }

    //Shortcode to display video
    public function video_shortcode($atts) {
        $atts = shortcode_atts(array(
            'product_id' => get_the_ID(),
        ), $atts, 'cht_wc_video');

        return $this->get_video_html($atts['product_id']);
    }

    //Get video HTML
    public function get_video_html($product_id) {
        $videos = Glint_WC_Video_Gallery_DB::get_videos($product_id);

        if (empty($videos)) {
            return '';
        }

        $output = '';

        foreach ($videos as $video) {
            if ($video->video_type === 'local') {
                $output .= '<video class="glint_wc_video_container glint_wc_video_html_player" preload="auto" autoplay="true" loop="true" muted="muted" playsinline="playsinline" style="margin-bottom: 20px;">';
                $output .= '<source src="' . esc_url($video->video_url) . '" type="video/mp4">';
                $output .= __('Your browser does not support the video tag.', 'glint-wc-video-gallery');
                $output .= '</video>';
            } elseif ($video->video_type === 'yt') {
                $video_id = $this->get_youtube_id($video->video_url);
                if ($video_id) {
                    $output .= '<div class="glint_wc_video_container glint_wc_video_youtube_player" style="margin-bottom: 20px;">';
                    $output .= '<iframe width="100%" height="100%" src="https://www.youtube.com/embed/' . esc_attr($video_id) . '?playlist=' . esc_attr($video_id) . '&loop=1&autoplay=1&mute=1&controls=0" frameborder="0"></iframe>';
                    $output .= '</div>';
                }
            } elseif ($video->video_type === 'vimeo') {
                $video_id = $this->get_vimeo_id($video->video_url);
                if ($video_id) {
                    $output .= '<div class="glint_wc_video_container glint_wc_video_vimeo_player" style="margin-bottom: 20px;">';
                    $output .= '<iframe src="https://player.vimeo.com/video/' . esc_attr($video_id) . '?background=1&autoplay=1&title=0&byline=0&portrait=0" width="100%" height="100%" frameborder="0" webkitallowfullscreen mozallowfullscreen allowfullscreen></iframe>';
                    $output .= '</div>';
                }
            }
        }

        return $output;
    }

    //Extract YouTube video ID
    private function get_youtube_id($url) {
        $pattern = '/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/';
        preg_match($pattern, $url, $matches);
        return isset($matches[1]) ? $matches[1] : false;
    }

    //Extract Vimeo video ID
    private function get_vimeo_id($url) {
        $pattern = '/vimeo\.com\/(?:.*#|.*\/videos\/|.*\/|channels\/.*\/|groups\/.*\/videos\/|album\/.*\/video\/|video\/)?([0-9]+)(?:$|\/|\?)/';
        preg_match($pattern, $url, $matches);
        return isset($matches[1]) ? $matches[1] : false;
    }
}

//PHP function to get video HTML
function glint_wc_video_gallery_get_video($product_id = null) {
    if (!$product_id) {
        $product_id = get_the_ID();
    }

    $frontend = new Glint_WC_Video_Gallery_Frontend();
    return $frontend->get_video_html($product_id);
}

//PHP function to check if product has video
function glint_wc_video_gallery_has_video($product_id = null) {
    if (!$product_id) {
        $product_id = get_the_ID();
    }

    $videos = Glint_WC_Video_Gallery_DB::get_videos($product_id);
    return !empty($videos);
}

//PHP function to get local video URL
function glint_wc_video_gallery_get_local_video_url($product_id = null) {
    if (!$product_id) {
        $product_id = get_the_ID();
    }

    $videos = Glint_WC_Video_Gallery_DB::get_videos($product_id);
    if (!empty($videos)) {
        foreach ($videos as $video) {
            if ($video->video_type === 'local') {
                return $video->video_url;
            }
        }
    }
    return false;
}
