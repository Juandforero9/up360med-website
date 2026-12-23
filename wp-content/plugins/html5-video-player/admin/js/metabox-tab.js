/* HTML5 Video Player – keeps the active tab of the player settings box after Publish/Update reloads the page. */
jQuery(function ($) {
    var postId = $('#post_ID').val();
    if (!postId) return;
    $('.csf-metabox .csf-nav-metabox').each(function () {
        var $links = $(this).find('a');
        var key = 'h5vp_csf_tab_' + postId + '_' + ($(this).closest('.postbox').attr('id') || '');
        var saved = NaN;
        try { saved = parseInt(window.sessionStorage.getItem(key), 10); } catch (e) {}
        if (saved > 0 && saved < $links.length) {
            $links.eq(saved).trigger('click');
        }
        $links.on('click', function () {
            try { window.sessionStorage.setItem(key, String($links.index(this))); } catch (e) {}
        });
    });
});
