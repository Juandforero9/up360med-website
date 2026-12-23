<?php
/**
 * Quick Player settings, grouped by what they do.
 *
 * The settings were one long list. They are now shown in four tabs on the left (Quick Start, Playback, Layout,
 * Controls), like the global Settings page, a few long names are shorter, and the Preload choices are easier to read. Only how the
 * settings are shown changes: field ids, defaults and saved values stay as they are.
 *
 * @package H5VP
 */

namespace H5VP\Services;

if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly.
}

class QuickPlayerLayout
{
	const SCREEN = 'h5vp_quick';

	public function register()
	{
		// Before FieldHelp (30).
		add_filter('csf_' . self::SCREEN . '_sections', [$this, 'sections'], 25);
	}

	/**
	 * Field ids per group, in the order they are shown.
	 *
	 * @return array<string, string[]>
	 */
	private function groups()
	{
		return [
			'existing' => ['h5vp_all_video_quick', 'h5vp_convert_embeds_quick'],
			'playback' => ['h5vp_reset_on_end_quick', 'h5vp_seek_time_quick', 'h5vp_preload_quick', 'h5vp_auto_hide_control_quick', 'h5vp_playsinline_quick', 'h5vp_hide_youtube_ui'],
			'layout' => ['h5vp_player_width_quick', 'h5vp_align_quick'],
			'controls' => ['controls'],
		];
	}

	/**
	 * @return array<string, array> Group key => tab title and icon.
	 */
	private function tabs()
	{
		return [
			'existing' => ['title' => __('Quick Start', 'html5-video-player'), 'tab_key' => 'Quick Start', 'icon' => 'fas fa-bolt'],
			'playback' => ['title' => __('Playback', 'html5-video-player'), 'tab_key' => 'Playback', 'icon' => 'fas fa-play'],
			'layout' => ['title' => __('Layout', 'html5-video-player'), 'tab_key' => 'Layout', 'icon' => 'fas fa-expand'],
			'controls' => ['title' => __('Controls', 'html5-video-player'), 'tab_key' => 'Controls', 'icon' => 'fas fa-sliders-h'],
		];
	}

	/**
	 * @param array $sections Codestar sections.
	 * @return array
	 */
	public function sections($sections)
	{
		if (!is_array($sections)) {
			return $sections;
		}
		$out = [];
		foreach ($sections as $section) {
			$ids = is_array($section) && !empty($section['fields']) && is_array($section['fields'])
				? array_column(array_filter($section['fields'], 'is_array'), 'id')
				: [];
			if (!in_array('h5vp_reset_on_end_quick', $ids, true)) {
				$out[] = $section; // not the Quick Player list
				continue;
			}
			foreach ($this->split($section) as $tab) {
				$out[] = $tab;
			}
		}
		return $out;
	}

	/**
	 * @param array $section The one long Quick Player section.
	 * @return array[] One section per tab.
	 */
	private function split($section)
	{
		$by_id = [];
		$lead = [];
		$tail = [];
		foreach ($section['fields'] as $field) {
			if (is_array($field) && !empty($field['id'])) {
				$by_id[$field['id']] = $this->tidy($field);
			} elseif (!$by_id) {
				$lead[] = $field; // the documentation button and the shortcode, on the first tab
			} else {
				$tail[] = $field; // a note after the settings stays at the end
			}
		}

		$tabs = $this->tabs();
		$result = [];
		foreach ($this->groups() as $key => $ids) {
			$fields = 'existing' === $key ? $lead : [];
			foreach ($ids as $id) {
				if (isset($by_id[$id])) {
					$fields[] = $by_id[$id];
					unset($by_id[$id]);
				}
			}
			if (!$fields && 'controls' !== $key) {
				continue; // nothing on this tab in this version
			}
			$result[$key] = array_merge($section, $tabs[$key], ['fields' => $fields]);
		}
		// A setting added later and not listed above is kept, on the last tab, followed by any note.
		$last = array_key_last($result);
		$result[$last]['fields'] = array_merge($result[$last]['fields'], array_values($by_id), $tail);
		return array_values($result);
	}

	/**
	 * Shorter names and clearer choices for a few settings.
	 *
	 * @param array $field A field.
	 * @return array
	 */
	private function tidy($field)
	{
		switch ($field['id']) {
			case 'h5vp_all_video_quick':
				$field['title'] = __('Apply to all previous videos', 'html5-video-player');
				break;
			case 'h5vp_hide_youtube_ui':
				$field['title'] = __('Hide YouTube UI', 'html5-video-player');
				$field['desc'] = __('Experimental. Hides the YouTube controls on YouTube videos. Check that it works for your video.', 'html5-video-player');
				break;
			case 'h5vp_preload_quick':
				$field['options'] = [
					'auto' => __('Auto: load the whole file (slower page)', 'html5-video-player'),
					'metadata' => __('Metadata: load only the video details', 'html5-video-player'),
					'none' => __('None: load nothing until the video is played', 'html5-video-player'),
				];
				break;
			case 'controls':
				$field['title'] = __('Control buttons', 'html5-video-player');
				break;
		}
		return $field;
	}
}
