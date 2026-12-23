/*
 * HTML5 Video Player – remembers when a user closes one of the plugin's
 * dismissible admin notices, so it does not return on the next page load.
 */
(function () {
	var notices = document.querySelectorAll('[data-h5vp-notice]');
	Array.prototype.forEach.call(notices, function (notice) {
		notice.addEventListener('click', function (event) {
			if (!event.target.closest('.notice-dismiss')) {
				return;
			}
			var data = new FormData();
			data.append('action', notice.getAttribute('data-h5vp-notice'));
			data.append('nonce', notice.getAttribute('data-h5vp-nonce'));
			fetch(window.ajaxurl, { method: 'POST', body: data, credentials: 'same-origin', keepalive: true });
		});
	});
})();
