<?php
/**
 * Live preview on the player edit screen.
 *
 * The settings as they are on screen (not saved yet) are posted to a front-end URL and the player is drawn with the
 * same code the shortcode uses, so the preview shows what visitors will see. Nothing is saved, and nothing runs unless
 * the edit screen asks for a preview.
 *
 * @package H5VP
 */

namespace H5VP\Services;

if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly.
}

class LivePreview
{
	const QUERY_VAR = 'h5vp_live_preview';

	/**
	 * Name of the settings box: the form fields are called _h5vp_[...].
	 */
	const META_KEY = '_h5vp_';

	const POST_TYPE = 'videoplayer';

	public function register()
	{
		add_action('add_meta_boxes', [$this, 'add_meta_box']);
		add_action('admin_enqueue_scripts', [$this, 'enqueue_assets']);
		add_action('admin_footer', [$this, 'modal']);
		add_action('template_redirect', [$this, 'render_preview'], 0);
	}

	/**
	 * Asset version that changes whenever the file changes, so a browser never keeps an old copy.
	 *
	 * @param string $path Path relative to the plugin folder.
	 * @return string
	 */
	private static function asset_version($path)
	{
		$file = dirname(__DIR__, 2) . '/' . $path;
		return (defined('H5VP_VER') ? H5VP_VER : (defined('H5VP_PRO_VER') ? H5VP_PRO_VER : '1')) . (file_exists($file) ? '.' . filemtime($file) : '');
	}

	private static function asset_url($path)
	{
		return plugins_url($path, dirname(__DIR__, 2) . '/html5-video-player.php');
	}

	public function add_meta_box($post_type)
	{
		if (self::POST_TYPE !== $post_type) {
			return;
		}
		add_meta_box('h5vp-live-preview', esc_html__('Live Preview', 'html5-video-player'), [$this, 'meta_box'], self::POST_TYPE, 'side', 'low');
	}

	public function meta_box()
	{
		?>
		<div class="h5vp-lp">
			<div class="h5vp-lp__bar">
				<span class="h5vp-lp__status" aria-live="polite"></span>
				<button type="button" class="button h5vp-lp__open" title="<?php esc_attr_e('See the player at the width of a desktop, tablet or phone', 'html5-video-player'); ?>"><svg class="h5vp-lp__icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="7" y="2" width="10" height="20" rx="2"/><line x1="11" y1="18" x2="13" y2="18"/></svg><?php esc_html_e('Device Preview', 'html5-video-player'); ?></button>
				<button type="button" class="button h5vp-lp__refresh"><svg class="h5vp-lp__refresh-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><polyline points="23 4 23 10 17 10"/><polyline points="1 20 1 14 7 14"/><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"/></svg><?php esc_html_e('Refresh', 'html5-video-player'); ?></button>
			</div>
			<div class="h5vp-lp__stage">
				<iframe class="h5vp-lp__frame" title="<?php esc_attr_e('Player live preview', 'html5-video-player'); ?>"></iframe>
			</div>
			<p class="h5vp-lp__note"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span><span><?php esc_html_e('This is how the player looks in this column. To see it on a tablet or a phone, click Device Preview.', 'html5-video-player'); ?></span></p>
		</div>
		<?php
	}

	/**
	 * The "Device Preview" window: the same preview at the real width of a desktop, a tablet or a phone.
	 */
	public function modal()
	{
		$screen = get_current_screen();
		if (!$screen || self::POST_TYPE !== $screen->post_type || 'post' !== $screen->base) {
			return;
		}
		?>
		<div class="h5vp-lpm" id="h5vp-lpm" hidden role="dialog" aria-modal="true" aria-label="<?php esc_attr_e('Device Preview', 'html5-video-player'); ?>">
			<div class="h5vp-lpm__dialog">
				<div class="h5vp-lpm__head">
					<strong class="h5vp-lpm__title"><?php esc_html_e('Device Preview', 'html5-video-player'); ?></strong>
					<div class="h5vp-lpm__devices" role="group" aria-label="<?php esc_attr_e('Device', 'html5-video-player'); ?>">
						<button type="button" class="h5vp-lpm__device is-active" data-device="desktop" aria-pressed="true"><svg class="h5vp-lp__icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg><?php esc_html_e('Desktop', 'html5-video-player'); ?></button>
						<button type="button" class="h5vp-lpm__device" data-device="tablet" aria-pressed="false"><svg class="h5vp-lp__icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="4" y="2" width="16" height="20" rx="2"/><line x1="11" y1="18" x2="13" y2="18"/></svg><?php esc_html_e('Tablet', 'html5-video-player'); ?></button>
						<button type="button" class="h5vp-lpm__device" data-device="mobile" aria-pressed="false"><svg class="h5vp-lp__icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="7" y="2" width="10" height="20" rx="2"/><line x1="11" y1="18" x2="13" y2="18"/></svg><?php esc_html_e('Mobile', 'html5-video-player'); ?></button>
					</div>
					<span class="h5vp-lpm__size" aria-live="polite"></span>
					<button type="button" class="button h5vp-lpm__refresh"><?php esc_html_e('Refresh', 'html5-video-player'); ?></button>
					<button type="button" class="h5vp-lpm__close" aria-label="<?php esc_attr_e('Close', 'html5-video-player'); ?>"><svg class="h5vp-lp__icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><line x1="6" y1="6" x2="18" y2="18"/><line x1="18" y1="6" x2="6" y2="18"/></svg></button>
				</div>
				<div class="h5vp-lpm__body" data-device="desktop">
					<div class="h5vp-lpm__screen"><span class="h5vp-lpm__chrome" aria-hidden="true"></span><iframe class="h5vp-lpm__frame" title="<?php esc_attr_e('Player preview on a device', 'html5-video-player'); ?>"></iframe></div>
				</div>
				<p class="h5vp-lpm__foot"><?php esc_html_e('Your unsaved settings, as a visitor would see them at that width. Nothing is saved until you click Publish or Update.', 'html5-video-player'); ?></p>
			</div>
		</div>
		<?php
	}

	public function enqueue_assets($hook)
	{
		if ('post.php' !== $hook && 'post-new.php' !== $hook) {
			return;
		}
		$screen = get_current_screen();
		$post = get_post();
		if (!$screen || !$post || self::POST_TYPE !== $screen->post_type) {
			return;
		}

		wp_enqueue_style('h5vp-live-preview', self::asset_url('public/css/live-preview.css'), [], self::asset_version('public/css/live-preview.css'));
		wp_enqueue_script('h5vp-live-preview', self::asset_url('public/js/live-preview.js'), [], self::asset_version('public/js/live-preview.js'), true);

		$config = [
			'url' => add_query_arg(self::QUERY_VAR, '1', home_url('/', is_ssl() ? 'https' : 'http')),
			'nonce' => wp_create_nonce('h5vp_live_preview_' . $post->ID),
			'postId' => $post->ID,
			'metaKey' => self::META_KEY,
			'i18n' => [
				'desktop' => __('Desktop: full width', 'html5-video-player'),
				'tablet' => __('Tablet: 768px wide', 'html5-video-player'),
				'mobile' => __('Mobile: 390px wide', 'html5-video-player'),
				'loading' => __('Updating preview…', 'html5-video-player'),
				'error' => __('The preview could not be loaded. Click Refresh to try again.', 'html5-video-player'),
			],
		];
		wp_add_inline_script('h5vp-live-preview', 'window.h5vpLivePreview = ' . wp_json_encode($config, JSON_HEX_TAG | JSON_HEX_AMP) . ';', 'before');
	}

	/**
	 * Prints the preview document for the edit screen and stops.
	 */
	public function render_preview()
	{
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only a flag; the nonce is checked below.
		if (!isset($_GET[self::QUERY_VAR])) {
			return;
		}

		$post_id = isset($_POST['post_id']) ? absint($_POST['post_id']) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked below.
		$nonce = isset($_POST['_h5vp_preview_nonce']) ? sanitize_text_field(wp_unslash($_POST['_h5vp_preview_nonce'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- this is the nonce.

		if (!$post_id || self::POST_TYPE !== get_post_type($post_id) || !wp_verify_nonce($nonce, 'h5vp_live_preview_' . $post_id) || !current_user_can('edit_post', $post_id)) {
			wp_die(esc_html__('Sorry, you are not allowed to preview this player.', 'html5-video-player'), '', ['response' => 403]);
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- nonce checked above; sanitized with wp_kses_post_deep(), like the saved settings.
		$posted = isset($_POST[self::META_KEY]) && is_array($_POST[self::META_KEY]) ? wp_kses_post_deep(wp_unslash($_POST[self::META_KEY])) : [];

		nocache_headers();
		header('X-Robots-Tag: noindex, nofollow');
		show_admin_bar(false);

		// The player reads its settings from the post's meta: give it the unsaved ones.
		add_filter('get_post_metadata', function ($value, $object_id, $meta_key) use ($post_id, $posted) {
			if ((int) $object_id === $post_id && is_string($meta_key) && '' !== $meta_key && array_key_exists($meta_key, $posted)) {
				return [$posted[$meta_key]];
			}
			return $value;
		}, 10, 3);

		// The preview draws unsaved settings: nothing it looks up (Vimeo thumbnail, video row id) is fetched or stored.
		add_filter('h5vp_store_lookups', '__return_false');

		// Register the theme and plugin assets the front end would load.
		do_action('wp_enqueue_scripts'); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core hook, fired so the preview loads the same assets as the front end.

		$html = '';
		if ($this->has_video($posted)) {
			// Drawn the way [html5_video] draws a classic player, but without its "published only" check (a new player is a draft).
			$html = (string) render_block(\H5VP\Helper\Block::getInstance()->classic_to_gutenberg_block($post_id));
		}

		wp_dequeue_style('admin-bar');
		remove_action('wp_head', '_admin_bar_bump_cb');
		wp_register_style('h5vp-live-preview-frame', false, [], '1');
		wp_enqueue_style('h5vp-live-preview-frame');
		wp_add_inline_style('h5vp-live-preview-frame', 'html,body{margin:0!important;padding:0;background:#fff;overflow:hidden;}body{box-sizing:border-box;}.h5vp-lp-empty{display:flex;flex-direction:column;align-items:center;justify-content:center;min-height:200px;margin:0;padding:28px 20px;box-sizing:border-box;border:1px dashed #c9d6ea;background:#f6f9ff;text-align:center;font:14px/1.5 -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;}.h5vp-lp-empty__title{margin:0 0 4px;color:#070127;font-size:15px;font-weight:600;}.h5vp-lp-empty__text{margin:0;max-width:320px;color:#64748b;font-size:13px;}');
		?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<?php
		wp_print_styles();
		wp_print_head_scripts();
?>
</head>
<body class="h5vp-live-preview-body">
<?php
		if ('' === trim((string) $html)) {
			?>
<div class="h5vp-lp-empty">
	<p class="h5vp-lp-empty__title"><?php esc_html_e('Nothing to preview yet', 'html5-video-player'); ?></p>
	<p class="h5vp-lp-empty__text"><?php esc_html_e('Add a video in Video Source or Source URL to see the player here.', 'html5-video-player'); ?></p>
</div>
			<?php
		} else {
			echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- player markup, escaped where it is built.
		}

		wp_print_footer_scripts();

?>
</body>
</html>
		<?php
		exit;
	}

	/**
	 * @param array $posted The unsaved settings.
	 * @return bool False while no video address has been entered (a preview would be an empty box).
	 */
	private function has_video($posted)
	{
		$provider = isset($posted['h5vp_video_source']) && is_string($posted['h5vp_video_source']) ? $posted['h5vp_video_source'] : '';
		if (in_array($provider, ['youtube', 'vimeo'], true)) {
			return !empty($posted['h5vp_video_link_youtube_vimeo']);
		}
		if (in_array($provider, ['', 'library', 'self-hosted'], true)) {
			return !empty($posted['h5vp_video_link']);
		}
		return true; // another source (a cloud service): let the player decide
	}
}
