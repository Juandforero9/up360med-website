<?php

namespace H5VP\Block;

if (!defined('ABSPATH')) {
    return;
}

class H5VP_Block
{
    function __construct()
    {
        add_action('init', [$this, 'register_block']);
        add_action('enqueue_block_assets', [$this, 'enqueue_script']);
        add_action('enqueue_block_assets', [$this, 'localize_audio_block']);
        add_action('enqueue_block_assets', [$this, 'localize_playlist_block']);
        add_filter('rest_request_before_callbacks', [$this, 'no_lookups_in_block_renderer'], 10, 3);
    }

    /**
     * The block editor's server-side preview (GET /wp/v2/block-renderer/html5-player/...) renders a player from
     * attributes sent with the request, not from a saved post. Like Live Preview, it stores nothing: no Vimeo
     * thumbnail transient and no cached video id. Published pages keep caching as before.
     */
    public function no_lookups_in_block_renderer($response, $handler, $request)
    {
        if ($request instanceof \WP_REST_Request && 0 === strpos($request->get_route(), '/wp/v2/block-renderer/html5-player/')) {
            add_filter('h5vp_store_lookups', '__return_false');
        }
        return $response;
    }

    function register_block()
    {
        register_block_type(H5VP_PLUGIN_PATH . 'build/blocks/parent');
        register_block_type(H5VP_PLUGIN_PATH . 'build/blocks/video');
        register_block_type(H5VP_PLUGIN_PATH . 'build/blocks/youtube');
        register_block_type(H5VP_PLUGIN_PATH . 'build/blocks/vimeo');
        register_block_type(H5VP_PLUGIN_PATH . 'build/blocks/audio');
        register_block_type(H5VP_PLUGIN_PATH . 'build/blocks/playlist');
    }

    function enqueue_script()
    {
        // Front-end scripts never block rendering: `defer` keeps them in <head> but runs them after parsing.
        $defer = ['strategy' => 'defer', 'in_footer' => false];

        wp_register_script('h5vp-plyr', plugin_dir_url(__FILE__) . 'public/js/plyr-v3.8.5.polyfilled.js', [], H5VP_VER, $defer);
        wp_register_script('bplugins-hls', plugin_dir_url(__FILE__) . 'public/js/hls.min.js', [], '1.7.5', $defer);
        // No wp-util: the front-end bundle never calls wp.ajax, and wp-util pulled jQuery, jQuery Migrate and Underscore onto every page with a player.
        wp_register_script('h5vp-view', plugin_dir_url(__FILE__) . 'build/blocks/view.js', ['react', 'react-dom', 'h5vp-plyr'], $this->asset_version('blocks/view'), $defer);
        wp_register_script('h5vp-blocks', plugin_dir_url(__FILE__) . 'build/blocks/blocks.js', [], $this->asset_version('blocks/blocks'), false);
        wp_set_script_translations('h5vp-blocks', 'html5-video-player', plugin_dir_path(__FILE__) . 'languages');

        wp_register_style('h5vp-plyr', plugin_dir_url(__FILE__) . 'public/css/h5vp.css', [], H5VP_VER, 'all');
        // Code that still depends on the old shared 'bplugins-plyrio' handle keeps working (see the function).
        h5vp_register_plyr_alias();
        wp_register_style('h5vp-view', plugin_dir_url(__FILE__) . 'build/blocks/view.css', ['h5vp-plyr'], $this->asset_version('blocks/view'), 'all');
        wp_register_style('h5vp-blocks', plugin_dir_url(__FILE__) . 'build/blocks/blocks.css', [], $this->asset_version('blocks/blocks'), 'all');

        // React is only needed once the player mounts: on pages with a player, React is deferred (WordPress applies
        // `defer` only when every script that depends on React can wait as well). Other pages are left alone.
        if (!is_admin()) {
            add_action('wp_print_scripts', function () {
                if (wp_script_is('h5vp-view', 'enqueued')) {
                    wp_script_add_data('react', 'strategy', 'defer');
                    wp_script_add_data('react-dom', 'strategy', 'defer');
                }
            });
        }

        $localize_data = $this->get_localize_data();

        wp_localize_script('h5vp-blocks', 'h5vpBlock', $localize_data);
        wp_localize_script('h5vp-view', 'h5vpBlock', $localize_data);

    }

    /**
     * Print a block's front-end view script in the footer. Its dependencies wp-hooks and wp-i18n can't be
     * deferred (core attaches an inline script to wp-i18n), so with the view script in <head> they blocked
     * the first paint; in the footer they load after the content is shown.
     */
    private function print_view_script_in_footer($block_name)
    {
        if (is_admin()) {
            return;
        }
        $handle = generate_block_asset_handle($block_name, 'viewScript');
        if (wp_script_is($handle, 'registered')) {
            wp_script_add_data($handle, 'group', 1);
        }
    }

    /** Content-hash version from a build's .asset.php, so browsers re-download only when the file changes. */
    private function asset_version($entry)
    {
        $file = H5VP_PLUGIN_PATH . 'build/' . $entry . '.asset.php';
        if (file_exists($file)) {
            $asset = require $file;
            if (!empty($asset['version'])) {
                return $asset['version'];
            }
        }

        return H5VP_VER;
    }

    /**
     * The single `window.h5vpBlock` payload.
     *
     * Every handle that localizes `h5vpBlock` has to emit *this* array.
     * wp_localize_script() prints a plain `var h5vpBlock = {...}` per handle,
     * so the last one on the page wins — a handle that publishes a trimmed
     * subset silently deletes keys the editor bundle depends on
     * (BSettings.tsx reads h5vpBlock.adminUrl without a null guard).
     *
     * @return array
     */
    private function get_localize_data()
    {
        $get_option = h5vp_get_option();

        $localize_data = [
            'userId' => get_current_user_id(),
            'pauseOther' => (bool) \H5VP\Helper\Functions::getOptionDeep("h5vp_option", "h5vp_pause_other_player", false),
            'plugin_url' => H5VP_PLUGIN_DIR,
            'brandColor' => $get_option('h5vp_player_primary_color', '#00b2ff'),
            'iconUrl' => H5VP_PLUGIN_DIR . 'img/plyr.svg',
            'hlsUrl' => plugin_dir_url(__FILE__) . 'public/js/hls.min.js?ver=1.7.5',
            'postId' => is_singular() ? (int) get_the_ID() : 0,
            // Shown on a player whose video file can't be loaded (src/utils/mediaError.ts).
            'mediaError' => [
                'visitor' => __('This video can\'t be played right now.', 'html5-video-player'),
                'admin' => __('This video can\'t be played.', 'html5-video-player'),
                'notFound' => __('The file was not found, is blocked, or is in a format this browser can\'t play.', 'html5-video-player'),
                'mixed' => __('The video link starts with http:// but this page is https://, so the browser blocked it. Use an https:// link.', 'html5-video-player'),
                'format' => __('This file format (for example .mov or HEVC) is not supported by most browsers. Convert it to MP4 (H.264).', 'html5-video-player'),
                'network' => __('The connection was lost while the video was loading.', 'html5-video-player'),
                'decode' => __('The video file is damaged or uses a codec this browser can\'t play.', 'html5-video-player'),
            ],
        ];

        if (current_user_can('edit_posts')) {
            $localize_data['adminUrl'] = admin_url();
            $localize_data['editorNonce'] = wp_create_nonce('h5vp_ajax_handler');
        }

        return $localize_data;
    }

    function localize_audio_block()
    {
        $get_option = h5vp_get_option();
        $data = [
            'brandColor' => $get_option('h5vp_player_primary_color', '#00b2ff'),
            'iconUrl' => H5VP_PLUGIN_DIR . 'img/plyr.svg',
        ];

        foreach (['editorScript', 'viewScript'] as $field) {
            $handle = generate_block_asset_handle('html5-player/audio', $field);
            if (wp_script_is($handle, 'registered')) {
                wp_localize_script($handle, 'h5vpAudioBlock', $data);
            }
        }

        $this->print_view_script_in_footer('html5-player/audio');
    }

    function localize_playlist_block()
    {
        $data = $this->get_localize_data();

        global $wp_scripts, $wp_styles;

        foreach (['editorScript', 'viewScript'] as $field) {
            $handle = generate_block_asset_handle('html5-player/playlist', $field);
            if (wp_script_is($handle, 'registered')) {
                if (isset($wp_scripts->registered[$handle]) && is_array($wp_scripts->registered[$handle]->deps)) {
                    if (!in_array('h5vp-plyr', $wp_scripts->registered[$handle]->deps)) {
                        $wp_scripts->registered[$handle]->deps[] = 'h5vp-plyr';
                    }
                }
                wp_localize_script($handle, 'h5vpBlock', $data);
                wp_localize_script($handle, 'h5vpPlaylistBlock', $data);
            }
        }

        $this->print_view_script_in_footer('html5-player/playlist');

        foreach (['editorStyle', 'style'] as $field) {
            $handle = generate_block_asset_handle('html5-player/playlist', $field);
            if (wp_style_is($handle, 'registered')) {
                if (isset($wp_styles->registered[$handle]) && is_array($wp_styles->registered[$handle]->deps)) {
                    if (!in_array('h5vp-plyr', $wp_styles->registered[$handle]->deps)) {
                        $wp_styles->registered[$handle]->deps[] = 'h5vp-plyr';
                    }
                }
            }
        }
    }

}

new H5VP_Block();
