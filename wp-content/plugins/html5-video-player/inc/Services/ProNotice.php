<?php
/**
 * "What the Pro version adds" box, at the end of each settings tab of the free plugin.
 *
 * Every tab lists the Pro settings that belong to that tab, so a visitor sees what exists without hunting for it.
 * The lists below are the settings that exist only in the Pro version. Nothing here changes a field or a saved value.
 *
 * @package H5VP
 */

namespace H5VP\Services;

if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly.
}

class ProNotice
{
	/**
	 * Codestar ids of the screens: the "Configure Your Video Player" box, Quick Player and the global Settings.
	 */
	const SCREENS = ['_h5vp_', 'h5vp_quick', 'h5vp_option'];

	public function register()
	{
		foreach (self::SCREENS as $screen) {
			// After the layout (25) and hint (30) filters have shaped the sections.
			add_filter('csf_' . $screen . '_sections', [$this, 'sections'], 40);
		}
	}

	/**
	 * Pro settings per tab: screen => tab title => [setting name => what it does].
	 * Taken from the Pro version's own screens: a setting is listed here only when the free version does not have it.
	 * The Pro tabs the free version has no place for (Popup, Protected, Watermark, End Screen, Branding, Chapters, SEO,
	 * Additional, Email Capture) are listed on the free tab they belong to by what they do.
	 *
	 * @return array
	 */
	private function lists()
	{
		return [
			'_h5vp_' => [
				'Media' => [
					__('Custom field source', 'html5-video-player') => __('Play the video whose address is in a custom field (ACF or post meta).', 'html5-video-player'),
					__('Cloud sources', 'html5-video-player') => __('Pick videos from your Amazon S3 bucket with the file manager.', 'html5-video-player'),
					__('Video Quality Switcher', 'html5-video-player') => __('Let viewers switch between several qualities (360p, 720p, 1080p).', 'html5-video-player'),
					__('Subtitles', 'html5-video-player') => __('Add several subtitle tracks, turn one on by default and choose the language shown on load.', 'html5-video-player'),
					__('Chapters / Markers', 'html5-video-player') => __('Add chapter markers so viewers can jump through the video.', 'html5-video-player'),
					__('Custom Download URL', 'html5-video-player') => __('Give the Download button its own link.', 'html5-video-player'),
				],
				'General' => [
					__('Seek Time & Start Time', 'html5-video-player') => __('Set how far fast forward and rewind skip, and the second where the video starts.', 'html5-video-player'),
					__('Disable Pause', 'html5-video-player') => __('Stop viewers from pausing the video.', 'html5-video-player'),
					__('Save State', 'html5-video-player') => __('Resume playback where the viewer stopped.', 'html5-video-player'),
					__('Sticky Mode', 'html5-video-player') => __('Keep the player on screen while the page scrolls.', 'html5-video-player'),
					__('Thumbnail on pause', 'html5-video-player') => __('Show the thumbnail while the video is paused.', 'html5-video-player'),
					__('Google VAST Ads', 'html5-video-player') => __('Show video ads from a VAST tag.', 'html5-video-player'),
					__('Hide YouTube UI', 'html5-video-player') => __('Hide the YouTube controls on YouTube videos.', 'html5-video-player'),
					__('Custom Play Button', 'html5-video-player') => __('Start the player from a button of your own (CSS selector).', 'html5-video-player'),
					__('Popup Player', 'html5-video-player') => __('Open the player in a popup from a button.', 'html5-video-player'),
					__('End Screen & Up next', 'html5-video-player') => __('Show a message or the next videos when the video ends.', 'html5-video-player'),
					__('Password', 'html5-video-player') => __('Protect a video with a password.', 'html5-video-player'),
					__('Who Can See This Video', 'html5-video-player') => __('Limit a video to logged-in users, roles or chosen users.', 'html5-video-player'),
					__('Protect Stream Link', 'html5-video-player') => __('Hide the real address of an HLS stream.', 'html5-video-player'),
					__('Email Capture', 'html5-video-player') => __('Ask for an e-mail before the video and send it to Mailchimp, MailerLite, ActiveCampaign, FluentCRM or a webhook.', 'html5-video-player'),
					__('SEO (Google)', 'html5-video-player') => __('Add video markup so Google can show the video in search.', 'html5-video-player'),
				],
				'Style' => [
					__('Skins', 'html5-video-player') => __('Choose from more designed player skins.', 'html5-video-player'),
					__('Branding / Overlay', 'html5-video-player') => __('Put your logo (with its size for desktop, tablet and mobile) or a text on the video, with a link, colors and position.', 'html5-video-player'),
					__('Watermark', 'html5-video-player') => __('Show the name or e-mail of the viewer, or your own text, over the video.', 'html5-video-player'),
					__('CSS ID & Custom CSS', 'html5-video-player') => __('Give the player an ID and your own CSS.', 'html5-video-player'),
				],
			],
			'h5vp_quick' => [
				'Quick Start' => [
					__('Apply to all previous videos', 'html5-video-player') => __('Show the videos WordPress already displays in this player.', 'html5-video-player'),
				],
				'Playback' => [
					__('Seek Time', 'html5-video-player') => __('Set how many seconds fast forward and rewind skip.', 'html5-video-player'),
					__('Hide YouTube UI', 'html5-video-player') => __('Hide the YouTube controls on YouTube videos.', 'html5-video-player'),
				],
			],
			'h5vp_option' => [
				'General' => [
					__('Default player settings', 'html5-video-player') => __('Set Repeat, Muted, Auto Play, Seek Time and the control buttons once, for every shortcode player.', 'html5-video-player'),
					__('Speed & Captions', 'html5-video-player') => __('Choose the speed list, and the caption size, color and background.', 'html5-video-player'),
					__('Player Translation', 'html5-video-player') => __('Translate every text of the player.', 'html5-video-player'),
					__('Subtitle converter', 'html5-video-player') => __('Convert SRT subtitles to .vtt, and allow .vtt uploads.', 'html5-video-player'),
					__('Custom CSS', 'html5-video-player') => __('Add your own CSS for the players.', 'html5-video-player'),
					__('Analytics & GA4', 'html5-video-player') => __('See views and watch time, and send events to Google Analytics.', 'html5-video-player'),
					__('Email integrations', 'html5-video-player') => __('Connect Mailchimp, MailerLite, ActiveCampaign, FluentCRM or webhooks.', 'html5-video-player'),
					__('Amazon S3 keys', 'html5-video-player') => __('Connect your S3 bucket to pick videos from it.', 'html5-video-player'),
					__('Import / Export', 'html5-video-player') => __('Move a player to another site as a file.', 'html5-video-player'),
				],
			],
		];
	}

	/**
	 * Settings that are new in the Pro version: they get a NEW badge. Remove a name from here once it is no longer new.
	 *
	 * @return string[]
	 */
	private function new_names()
	{
		return [
			__('Custom field source', 'html5-video-player'),
			__('End Screen & Up next', 'html5-video-player'),
			__('Who Can See This Video', 'html5-video-player'),
			__('Protect Stream Link', 'html5-video-player'),
			__('Hide YouTube UI', 'html5-video-player'),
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

		$filter = current_filter();
		$screen = '';
		foreach (self::SCREENS as $candidate) {
			if ('csf_' . $candidate . '_sections' === $filter) {
				$screen = $candidate;
			}
		}
		$lists = $this->lists();
		if (!$screen || empty($lists[$screen])) {
			return $sections;
		}

		foreach ($sections as $i => $section) {
			if (!is_array($section) || empty($section['fields']) || !is_array($section['fields'])) {
				continue;
			}
			// The old single list at the end of Quick Player gives way to the per-tab boxes.
			$section['fields'] = array_values(array_filter($section['fields'], function ($field) {
				return !(is_array($field) && isset($field['content']) && is_string($field['content']) && false !== strpos($field['content'], 'h5vp-pro-notice-box'));
			}));

			$title = isset($section['title']) && is_string($section['title']) ? trim(wp_strip_all_tags($section['title'])) : '';
			foreach ($lists[$screen] as $tab => $items) {
				$key = isset($section['tab_key']) && is_string($section['tab_key']) ? $section['tab_key'] : ((isset($section['id']) && 'h5vp_media' === $section['id']) ? 'Media' : $title);
				if (0 === strcasecmp($key, $tab)) {
					$section['fields'][] = ['type' => 'content', 'content' => $this->box($items)];
					break;
				}
			}
			$sections[$i] = $section;
		}
		return $sections;
	}

	/**
	 * @param array<string,string> $items Setting => what it does.
	 * @return string HTML.
	 */
	private function box($items)
	{
		// The Pricing page inside the plugin (Demo & Help > Pricing), opened in the same tab.
		$url = admin_url('edit.php?post_type=videoplayer&page=html5-video-player#/pricing');

		$html = '<div class="h5vp-pro-box">';
		$html .= '<h4 class="h5vp-pro-box__title"><span class="dashicons dashicons-star-filled" aria-hidden="true"></span>' . esc_html__('See what HTML5 Video Player Pro adds', 'html5-video-player') . '</h4>';
		$html .= '<p class="h5vp-pro-box__desc">' . esc_html__('Upgrade to use these settings in this tab:', 'html5-video-player') . '</p>';
		$html .= '<ul class="h5vp-pro-box__list">';
		$new = $this->new_names();
		foreach ($items as $name => $what) {
			$badge = in_array($name, $new, true) ? h5vp_new_badge() : '';
			$html .= '<li><span class="dashicons dashicons-yes" aria-hidden="true"></span><span><strong>' . esc_html($name) . '</strong>' . $badge . '<strong>:</strong> ' . esc_html($what) . '</span></li>';
		}
		$html .= '</ul>';
		$html .= '<div class="h5vp-pro-box__cta"><a class="h5vp-pro-box__button" href="' . esc_url($url) . '"><span class="dashicons dashicons-awards" aria-hidden="true"></span>' . esc_html__('Upgrade to Pro', 'html5-video-player') . '</a>';
		$html .= '<span class="h5vp-pro-box__note">' . esc_html__('Your players and settings are kept.', 'html5-video-player') . '</span></div>';
		$html .= '</div>';

		return $html;
	}
}
