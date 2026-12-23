<?php
/**
 * Codestar's own settings search on the player edit screens.
 *
 * Quick Player and Settings already have the search box of the framework; the "Configure Your Video Player" box (and
 * the playlist box) are metaboxes, which do not print one. This prints the same markup, so the framework's own script
 * finds the fields, and admin.ts moves it into the box header. No search logic of our own.
 *
 * @package H5VP
 */

namespace H5VP\Services;

if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly.
}

class MetaboxSearch
{
	/**
	 * Metabox id (the Codestar unique) => the post type it belongs to.
	 */
	const BOXES = ['_h5vp_' => 'videoplayer'];

	public function register()
	{
		add_action('admin_footer', [$this, 'markup']);
	}

	public function markup()
	{
		$screen = function_exists('get_current_screen') ? get_current_screen() : null;
		if (!$screen || 'post' !== $screen->base) {
			return;
		}
		foreach (self::BOXES as $box => $post_type) {
			if ($post_type !== $screen->post_type) {
				continue;
			}
			echo '<div class="csf-search h5vp-metabox-search" data-box="' . esc_attr($box) . '" hidden><input type="text" placeholder="' . esc_attr__('Search…', 'html5-video-player') . '" autocomplete="off" aria-label="' . esc_attr__('Search settings', 'html5-video-player') . '" /></div>';
		}
	}
}
