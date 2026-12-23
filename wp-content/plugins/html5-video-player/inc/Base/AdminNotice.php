<?php

namespace H5VP\Base;

if (!defined('ABSPATH'))
    exit; // Exit if accessed directly

/**
 * Dismissible admin notice announcing that the legacy [video] shortcode has
 * been removed and replaced by [html5_video].
 *
 * The dismissal is stored per user, so once an editor closes the notice it
 * stays closed for them on every screen.
 */
class AdminNotice
{
    /** User meta key that records the dismissal for the current user. */
    const DISMISS_META_KEY = 'h5vp_dismissed_video_shortcode_notice';

    /** AJAX action used to persist the dismissal. */
    const DISMISS_ACTION = 'h5vp_dismiss_video_shortcode_notice';

    public function register()
    {
        add_action('admin_notices', [$this, 'render']);
        add_action('wp_ajax_' . self::DISMISS_ACTION, [$this, 'dismiss']);
    }

    /**
     * Output the notice on admin screens for users who can author content.
     */
    public function render()
    {
        if (!current_user_can('edit_posts')) {
            return;
        }

        if (get_user_meta(get_current_user_id(), self::DISMISS_META_KEY, true)) {
            return;
        }

        // Only on the plugin's own screens, and only on sites that already have players (a fresh install never
        // used the old shortcode).
        $screen = function_exists('get_current_screen') ? get_current_screen() : null;
        if (!$screen || 'videoplayer' !== $screen->post_type) {
            return;
        }
        $counts = wp_count_posts('videoplayer');
        if (!$counts || 0 === array_sum(array_map('intval', (array) $counts))) {
            return;
        }

        $message = sprintf(
            /* translators: 1: removed shortcode, 2: replacement shortcode. */
            __('HTML5 Video Player: the plugin\'s old %1$s shortcode has been removed (WordPress\'s own [video] shortcode is not affected). Please use %2$s instead.', 'html5-video-player'),
            '<code>[video id=…]</code>',
            '<code>[html5_video id=…]</code>'
        );

        printf(
            '<div class="notice notice-warning is-dismissible" data-h5vp-notice="%1$s" data-h5vp-nonce="%2$s"><p>%3$s</p></div>',
            esc_attr(self::DISMISS_ACTION),
            esc_attr(wp_create_nonce(self::DISMISS_ACTION)),
            wp_kses($message, ['code' => []])
        );

        $this->print_dismiss_script();
    }

    /**
     * Persist the dismissal when the user clicks the notice's close button.
     */
    public function dismiss()
    {
        check_ajax_referer(self::DISMISS_ACTION, 'nonce');

        if (!current_user_can('edit_posts')) {
            wp_send_json_error(null, 403);
        }

        update_user_meta(get_current_user_id(), self::DISMISS_META_KEY, 1);
        wp_send_json_success();
    }

    /**
     * Enqueue the shared script that catches the core "X" dismiss click and
     * reports it back so the notice does not return on the next page load.
     */
    private function print_dismiss_script()
    {
        wp_enqueue_script('h5vp-notice-dismiss', H5VP_PLUGIN_DIR . 'admin/js/notice-dismiss.js', [], H5VP_VER, true);
    }
}
