<?php

if (!defined('ABSPATH'))
	exit;
/*-------------------------------------------------------------------------------*/
/*   AJAX Get Slider List
/*-------------------------------------------------------------------------------*/
function h5vp_tinymce_player_list()
{
	check_ajax_referer('h5vp_ajax', 'nonce');

	if (!current_user_can('edit_posts')) {
		wp_die();
	}


	$list = array();

	global $post;

	$args = array(
		'post_type' => 'videoplayer',
		'order' => 'ASC',
		'posts_per_page' => -1,
		'post_status' => 'publish'

	);

	$myposts = get_posts($args);
	foreach ($myposts as $post):
		setup_postdata($post);
		// Plain text: the list builds each option with jQuery .text(), which escapes it. Titles saved by users without
		// unfiltered_html are stored with entities (&amp;), so they are decoded first instead of being escaped a second time.
		$list[$post->ID] = array('val' => $post->ID, 'title' => html_entity_decode(wp_strip_all_tags($post->post_title), ENT_QUOTES, get_bloginfo('charset')));
	endforeach;

	echo wp_json_encode($list); //Send to Option List ( Array )
	wp_die();


}

add_action('wp_ajax_h5vp_tinymce_player_list', 'h5vp_tinymce_player_list');

/*-------------------------------------------------------------------------------*/
/*   Frontend Register JS & CSS
/*-------------------------------------------------------------------------------*/
function h5vp_tinymce_register_assets()
{
	wp_register_style('h5vp-tinymcecss', plugins_url('tinymce/tinymce.css', dirname(__FILE__)), array('thickbox'), H5VP_VER, 'all');
	wp_register_script('h5vp-tinymcejs', plugins_url('tinymce/tinymce.js', dirname(__FILE__)), array('jquery', 'thickbox'), H5VP_VER, true);
	wp_localize_script('h5vp-tinymcejs', 'h5vp_tinymce_vars', array(
		'ajax_url' => admin_url('admin-ajax.php'),
		'nonce' => wp_create_nonce('h5vp_ajax'),
	));
}
add_action('admin_init', 'h5vp_tinymce_register_assets');

/*-------------------------------------------------------------------------------*/
/*   Editor Assets — only where a classic editor prints its media buttons (the
/*   "Html5 video player" button sits there), never on the player's own screen.
/*   Called by \H5VP\Base\GlobalChanges::h5vp_shortcode_button().
/*-------------------------------------------------------------------------------*/
function h5vp_tinymce_editor_assets()
{
	wp_enqueue_style('h5vp-tinymcecss');
	wp_enqueue_script('h5vp-tinymcejs');

	if (!has_action('admin_footer', 'h5vp_tinymce_popup_content')) {
		add_action('admin_footer', 'h5vp_tinymce_popup_content');
	}
}

/**
 * Whether the current admin screen is the player's own edit screen, where the button is not offered.
 *
 * @return bool
 */
function h5vp_tinymce_is_player_screen()
{
	$screen = function_exists('get_current_screen') ? get_current_screen() : null;
	return $screen && 'videoplayer' === $screen->post_type;
}

/*-------------------------------------------------------------------------------*/
/*   Popup Content — registered to admin_footer only by h5vp_tinymce_editor_assets()
/*-------------------------------------------------------------------------------*/
function h5vp_tinymce_popup_content()
{
	?>
	<div id="h5vpmodal" style="display:none;">
		<div id="tinyform" style="width: 550px;">
			<form method="post">

				<div class="h5vp_input" id="h5vptinymce_select_slider_div">
					<label class="label_option" for="h5vptinymce_select_slider">Html5 Video Player</label>
					<select class="h5vp_select" name="h5vptinymce_select_slider" id="h5vptinymce_select_slider">
						<option id="selectslider" type="text" value="select">- Select Player -</option>
					</select>
					<div class="clearfix"></div>
				</div>

				<div class="h5vp_button">
					<input type="button" value="Insert Shortcode" name="h5vp_insert_scrt" id="h5vp_insert_scrt"
						class="button-secondary" />
					<div class="clearfix"></div>
				</div>

			</form>
		</div>
	</div>
	<?php
}
