<?php

namespace H5VP\Field;

if (!defined('ABSPATH'))
    exit; // Exit if accessed directly

class QuickPlayer
{
    private $prefix = 'h5vp_quick';
    public function register()
    {
        add_action('init', [$this, 'register_fields'], 0);
    }

    public function register_fields()
    {
        if (class_exists('\CSF')) {

            // Create options
            \CSF::createOptions($this->prefix, array(
                'menu_title' => 'Quick Player',
                'menu_slug' => 'html5vp_quick_player',
                'menu_parent' => 'edit.php?post_type=videoplayer',
                'menu_type' => 'submenu',
                'theme' => 'light',
                'data_type' => 'unserialize',
                'show_all_options' => false,
                'save_defaults' => true,
                'framework_class' => 'h5vp_quick_player',
                'framework_title' => 'HTML5 Quick Video Player Preset',
                'show_bar_menu' => false,
            ));

            $this->quickPlayer();
        }
    }

    public function quickPlayer()
    {
        \CSF::createSection($this->prefix, array(
            'title' => 'Quick Player',
            'fields' => array(
                array(
                    'type' => 'heading',
                    'title' => ' ',
                    'content' => '<div style="display:flex;justify-content:end;gap:5px"><a href="https://bplugins.com/docs/html5-video-player/how-to-use/#quick-player" target="_blank" class="button button-primary" rel="noopener noreferrer"> Full Documentation</a></div>',
                ),
                array(
                    'title' => 'Shortcode',
                    'type' => 'content',
                    'content' => '<p class="h5vp_quick_shortcode"><code>[video_player file=yourvideo poster=poster.jpeg source=library]</code> <svg class="h5vp_shortcode_copy_btn" data-type="icon" data-clipboard-text="[video_player file=yourvideo poster=poster.jpeg source=library]" width="22px" height="22px" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"> <path d="M8 4V16C8 17.1046 8.89543 18 10 18L18 18C19.1046 18 20 17.1046 20 16V7.24162C20 6.7034 19.7831 6.18789 19.3982 5.81161L16.0829 2.56999C15.7092 2.2046 15.2074 2 14.6847 2H10C8.89543 2 8 2.89543 8 4Z" stroke="#000000" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path> <path d="M16 18V20C16 21.1046 15.1046 22 14 22H6C4.89543 22 4 21.1046 4 20V9C4 7.89543 4.89543 7 6 7H8" stroke="#000000" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path> </svg></p> <p>Use this shortcode to show video in your website quickly. change the source to youtube/vimeo to show youtube/vimeo video</p>',
                ),
                array(
                    'id' => 'h5vp_convert_embeds_quick',
                    'title' => __('Convert YouTube & Vimeo embeds', 'html5-video-player') . h5vp_new_badge(),
                    'desc' => '<span class="h5vp-hint-main">' . __('Show WordPress YouTube and Vimeo embeds in this player (front end only).', 'html5-video-player') . '</span>'
                        . '<span class="h5vp-hint-rows">'
                        . '<span class="h5vp-hint-row"><code>h5vp-convert-embed</code> ' . __('Add to one Embed block to convert it, even when this switch is off.', 'html5-video-player') . '</span>'
                        . '<span class="h5vp-hint-row"><code>h5vp-keep-embed</code> ' . __('Add to one Embed block to keep it as WordPress shows it, even when this switch is on.', 'html5-video-player') . '</span>'
                        . '<span class="h5vp-hint-how">' . __('Where: select the Embed block, then Advanced, then Additional CSS class(es).', 'html5-video-player') . '</span>'
                        . '</span>',
                    'type' => 'switcher',
                    'text_off' => __('No', 'html5-video-player'),
                    'text_on' => __('Yes', 'html5-video-player'),
                    'default' => '0',
                ),
                array(
                    'id' => 'h5vp_reset_on_end_quick',
                    'title' => 'Reset On End',
                    'type' => 'switcher',
                    'default' => '1',
                ),
                array(
                    'id' => 'h5vp_player_width_quick',
                    'title' => 'Player Width',
                    'type' => 'spinner',
                    'unit' => 'px',
                    'step' => '50',
                    'max' => '5000',
                    'desc' => 'set the player width. Height will be calculate base on the value. Left blank for Responsive player',
                ),
                array(
                    'id' => 'h5vp_align_quick',
                    'title' => __('Alignment', 'html5-video-player'),
                    'type' => 'button_set',
                    'options' => array(
                        '' => __('Default', 'html5-video-player'),
                        'left' => __('Left', 'html5-video-player'),
                        'center' => __('Center', 'html5-video-player'),
                        'right' => __('Right', 'html5-video-player'),
                    ),
                    'desc' => __('Where the player sits in its container (visible once the player width is narrower). Per shortcode: align=center, or align=none to opt out.', 'html5-video-player'),
                    // Empty by default so existing [video_player] shortcodes keep
                    // rendering exactly as they do now.
                    'default' => '',
                ),
                array(
                    'id' => 'h5vp_auto_hide_control_quick',
                    'title' => 'Auto Hide Control',
                    'type' => 'switcher',
                    'desc' => 'On if you want the controls (such as a play/pause button etc) hide automaticaly.',
                    'default' => true
                ),
                array(
                    'id' => 'h5vp_playsinline_quick',
                    'title' => 'Allow Inline Playback on iOS',
                    'type' => 'switcher',
                    'desc' => 'Allow inline playback on iOS. Note this has no effect on iPadOS.',
                    'default' => '1',
                ),
                array(
                    'id' => 'h5vp_preload_quick',
                    'title' => 'Preload',
                    'type' => 'radio',
                    'options' => array(
                        'auto' => 'Auto - Browser should load the entire file when the page loads.',
                        'metadata' => 'Metadata - Browser should load only meatadata when the page loads.',
                        'none' => 'None - Browser should NOT load the file when the page loads.',
                    ),
                    'desc' => 'Specify how the video file should be loaded when the page loads.',
                    'default' => 'metadata',
                ),
            ),
        ));
    }
}