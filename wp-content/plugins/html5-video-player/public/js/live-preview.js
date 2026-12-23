/**
 * Live preview on the player edit screen.
 *
 * The box in the right column shows the player at the width of that column and updates as the settings change.
 * "Test on devices" opens a large window with the same preview at the real width of a desktop, a tablet or a phone.
 * Both get the unsaved settings, posted to the preview URL.
 */
( function () {
	'use strict';

	var config = window.h5vpLivePreview;
	var postbox = document.getElementById( 'h5vp-live-preview' );
	var box = postbox ? postbox.querySelector( '.h5vp-lp' ) : null;
	var form = document.getElementById( 'post' );
	var modal = document.getElementById( 'h5vp-lpm' );

	if ( ! config || ! box || ! form || ! window.fetch || ! window.FormData ) {
		return;
	}

	var frame = box.querySelector( '.h5vp-lp__frame' );
	var stage = box.querySelector( '.h5vp-lp__stage' );
	var status = box.querySelector( '.h5vp-lp__status' );
	var prefix = config.metaKey + '[';
	var contentHeight = 200;
	var lastSent = null;
	var lastHtml = '';
	var timer = null;
	var controller = null;
	var resizeObserver = null;

	// ----- The box in the right column --------------------------------------------------------------------------

	// The buttons and status go in the box header, so the preview gets the whole box.
	var header = postbox.querySelector( '.postbox-header' );
	var bar = box.querySelector( '.h5vp-lp__bar' );
	if ( header && bar ) {
		bar.classList.add( 'is-in-header' );
		header.insertBefore( bar, header.querySelector( '.handle-actions' ) );
	}

	// Right below the Publish box, above Video Categories: the preview is what people look at while they edit.
	var publishBox = document.getElementById( 'submitdiv' );
	if ( publishBox && publishBox.parentNode && publishBox.nextElementSibling !== postbox && publishBox.parentNode === postbox.parentNode ) {
		publishBox.parentNode.insertBefore( postbox, publishBox.nextSibling );
	}

	var refreshButton = postbox.querySelector( '.h5vp-lp__refresh' );
	var openButton = postbox.querySelector( '.h5vp-lp__open' );
	var screenOption = document.getElementById( 'h5vp-live-preview-hide' );

	var previewEnabled = function () {
		return ! screenOption || screenOption.checked;
	};

	// The right column is widened while the preview sits in it.
	var syncWideColumn = function () {
		document.body.classList.toggle( 'h5vp-lp-wide', previewEnabled() && !! postbox.closest( '#side-sortables' ) );
	};
	syncWideColumn();

	var isOpen = function () {
		return previewEnabled() && ! postbox.classList.contains( 'closed' ) && ! postbox.classList.contains( 'hide-if-js' ) && postbox.offsetParent !== null;
	};

	var layout = function () {
		frame.style.width = ( stage.clientWidth || 280 ) + 'px';
		frame.style.height = contentHeight + 'px';
		stage.style.height = contentHeight + 'px';
	};

	// An open popup player (for example a password form) is fixed to the frame, so it adds nothing to the page height and
	// would be cut off in a short frame. While one is open the frame gets room for it.
	var POPUP_ROOM = 460;
	var MAX_HEIGHT = 460;
	var popupRoom = function ( doc, room ) {
		return doc.querySelector( '.h5vp_popup_open' ) ? room : 0;
	};
	var watchPopup = function ( win, doc, callback ) {
		if ( win && win.MutationObserver && doc && doc.body ) {
			new win.MutationObserver( callback ).observe( doc.body, { attributes: true, subtree: true, attributeFilter: [ 'class' ] } );
		}
	};

	// Only one of the two previews (the column and the big window) plays at a time: when one starts, the other pauses.
	var pauseFrame = function ( target ) {
		try {
			var win = target && target.contentWindow;
			var doc = target && target.contentDocument;
			if ( ! win || ! doc ) {
				return;
			}
			Array.prototype.forEach.call( doc.querySelectorAll( 'video, audio' ), function ( media ) {
				if ( ! media.paused ) {
					media.pause();
				}
			} );
			// YouTube and Vimeo players have no <video> to pause: their own player object does it.
			Array.prototype.forEach.call( win.instance || [], function ( player ) {
				try {
					if ( player && player.playing && player.pause ) {
						player.pause();
					}
				} catch ( e ) {}
			} );
		} catch ( e ) {}
	};
	var pauseOtherOnPlay = function ( doc, getOther ) {
		if ( doc ) {
			// "play" does not bubble, so it is caught on the way down.
			doc.addEventListener( 'play', function () {
				pauseFrame( getOther() );
			}, true );
		}
	};

	var fit = function () {
		try {
			var doc = frame.contentDocument;
			var win = frame.contentWindow;
			if ( ! doc || ! doc.body || ! win ) {
				return;
			}
			var measure = function () {
				var low = 0;
				Array.prototype.forEach.call( doc.body.children, function ( el ) {
					if ( /^(SCRIPT|STYLE|LINK|TEMPLATE)$/.test( el.tagName ) || 'fixed' === win.getComputedStyle( el ).position ) {
						return;
					}
					var rect = el.getBoundingClientRect();
					if ( rect.height > 1 ) {
						low = Math.max( low, rect.bottom + win.pageYOffset );
					}
				} );
				return Math.ceil( low );
			};
			doc.body.style.paddingTop = '';
			var bottom = measure();
			// A short player (such as a popup's "Watch Video" button) gets some air above and below it.
			if ( bottom > 1 && bottom < 72 ) {
				doc.body.style.paddingTop = '16px';
				bottom = measure() + 16;
			}
			var wanted = Math.max( bottom, 40, popupRoom( doc, POPUP_ROOM ) );
			// A very tall player (a portrait poster, for example) must not stretch the column: the preview stops at a
			// fixed height and scrolls inside. The big window shows it in full.
			var capped = wanted > MAX_HEIGHT;
			doc.documentElement.style.overflowY = capped ? 'auto' : '';
			doc.body.style.overflowY = capped ? 'visible' : '';
			contentHeight = Math.min( wanted, MAX_HEIGHT );
			layout();
		} catch ( e ) {}
	};

	frame.addEventListener( 'load', function () {
		if ( ! frame.srcdoc ) {
			return;
		}
		box.classList.remove( 'is-loading' );
		postbox.classList.remove( 'is-loading' );
		status.textContent = '';
		fit();
		if ( resizeObserver ) {
			resizeObserver.disconnect();
		}
		var win = frame.contentWindow;
		if ( win && win.ResizeObserver && frame.contentDocument && frame.contentDocument.body ) {
			resizeObserver = new win.ResizeObserver( fit );
			resizeObserver.observe( frame.contentDocument.body );
		}
		watchPopup( win, frame.contentDocument, fit );
		pauseOtherOnPlay( frame.contentDocument, function () {
			return modalFrame;
		} );
	} );

	if ( window.ResizeObserver ) {
		new window.ResizeObserver( layout ).observe( stage );
	}

	// ----- The "Test on devices" window -------------------------------------------------------------------------

	var modalFrame = modal ? modal.querySelector( '.h5vp-lpm__frame' ) : null;
	var modalBody = modal ? modal.querySelector( '.h5vp-lpm__body' ) : null;
	var modalSize = modal ? modal.querySelector( '.h5vp-lpm__size' ) : null;
	var deviceButtons = modal ? modal.querySelectorAll( '.h5vp-lpm__device' ) : [];
	var devices = {
		desktop: { width: 0, height: 0 },
		tablet: { width: 768, height: 1024 },
		mobile: { width: 390, height: 844 },
	};
	var device = 'desktop';
	var modalOpen = false;
	var lastFocus = null;

	// The preview page hides its scrollbars (the box grows with the player). In the window the page scrolls.
	var forWindow = function ( html ) {
		return html.replace( 'html,body{margin:0!important;padding:0;background:#fff;overflow:hidden;}', 'html,body{margin:0!important;padding:0;background:#fff;overflow:auto;}' );
	};

	var modalScreen = modal ? modal.querySelector( '.h5vp-lpm__screen' ) : null;
	var modalContent = 0;
	var modalObserver = null;

	// The screen is as wide as the device and as tall as the page inside it (up to the window), so there is no empty
	// space under a short player.
	var layoutModal = function () {
		if ( ! modalOpen ) {
			return;
		}
		var spec = devices[ device ];
		var pad = 'desktop' === device ? 28 : 32;
		var availableWidth = modalBody.clientWidth - 2 * pad;
		var availableHeight = modalBody.clientHeight - 2 * pad;
		var width = spec.width ? Math.min( spec.width, availableWidth ) : Math.min( 1100, availableWidth );
		// The browser bar of a desktop, or the bezel of a phone or tablet, takes room around the screen.
		var chrome = 'desktop' === device ? 40 : 32;
		var minHeight = 'desktop' === device ? 320 : ( 'mobile' === device ? 680 : 560 );
		var height = Math.min( Math.max( modalContent, minHeight ), Math.max( availableHeight - chrome, minHeight ) );
		modalScreen.style.width = width + 'px';
		modalFrame.style.width = '100%';
		modalFrame.style.height = height + 'px';
		modalBody.setAttribute( 'data-device', device );
		if ( modalSize ) {
			var label = config.i18n[ device ] || '';
			modalSize.textContent = 'desktop' === device ? label.replace( /: .*/, ': ' + width + 'px wide' ) : label.replace( /\d+px/, width + 'px' );
		}
	};

	// Measures the page inside the window and gives it some room, as a theme's content area would.
	var fitModalContent = function () {
		try {
			var doc = modalFrame.contentDocument;
			if ( ! doc || ! doc.body ) {
				return;
			}
			// A phone has a status bar and a notch at the top.
			doc.body.style.padding = 'mobile' === device ? '44px 12px 12px' : '24px';
			modalContent = Math.max( doc.body.scrollHeight, popupRoom( doc, 3000 ) );
			layoutModal();
		} catch ( e ) {}
	};

	var setDevice = function ( name ) {
		device = name;
		// A phone or tablet fills only its own screen in fullscreen (the browser's fullscreen is switched off in the frame, so
		// the player fills the frame). A desktop uses the real fullscreen. The browser reads this when the frame loads.
		var policy = 'desktop' === name ? null : "fullscreen 'none'";
		if ( modalFrame && modalFrame.getAttribute( 'allow' ) !== policy ) {
			if ( policy ) {
				modalFrame.setAttribute( 'allow', policy );
			} else {
				modalFrame.removeAttribute( 'allow' );
			}
			if ( modalOpen && lastHtml ) {
				modalFrame.srcdoc = forWindow( lastHtml );
			}
		}
		Array.prototype.forEach.call( deviceButtons, function ( button ) {
			var on = button.getAttribute( 'data-device' ) === name;
			button.classList.toggle( 'is-active', on );
			button.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
		} );
		layoutModal();
		fitModalContent();
	};

	var showInWindow = function () {
		if ( modalOpen && lastHtml ) {
			modalFrame.srcdoc = forWindow( lastHtml );
		}
	};

	var openModal = function () {
		if ( ! modal ) {
			return;
		}
		lastFocus = document.activeElement;
		modal.hidden = false;
		modalOpen = true;
		document.body.classList.add( 'h5vp-lpm-open' );
		setDevice( device );
		if ( lastHtml ) {
			showInWindow();
		} else {
			update( true );
		}
		var close = modal.querySelector( '.h5vp-lpm__close' );
		if ( close ) {
			close.focus();
		}
	};

	var closeModal = function () {
		if ( ! modal ) {
			return;
		}
		modal.hidden = true;
		modalOpen = false;
		modalFrame.srcdoc = '';
		document.body.classList.remove( 'h5vp-lpm-open' );
		if ( lastFocus && lastFocus.focus ) {
			lastFocus.focus();
		}
	};

	if ( modal ) {
		if ( openButton ) {
			openButton.addEventListener( 'click', openModal );
		}
		modal.querySelector( '.h5vp-lpm__close' ).addEventListener( 'click', closeModal );
		modal.querySelector( '.h5vp-lpm__refresh' ).addEventListener( 'click', function () {
			update( true );
		} );
		modal.addEventListener( 'mousedown', function ( event ) {
			if ( event.target === modal ) {
				closeModal();
			}
		} );
		Array.prototype.forEach.call( deviceButtons, function ( button ) {
			button.addEventListener( 'click', function () {
				setDevice( button.getAttribute( 'data-device' ) );
			} );
		} );
		document.addEventListener( 'keydown', function ( event ) {
			if ( modalOpen && 'Escape' === event.key ) {
				closeModal();
			}
		} );
		window.addEventListener( 'resize', layoutModal );
		modalFrame.addEventListener( 'load', function () {
			modal.classList.remove( 'is-loading' );
			fitModalContent();
			if ( modalObserver ) {
				modalObserver.disconnect();
			}
			var win = modalFrame.contentWindow;
			if ( win && win.ResizeObserver && modalFrame.contentDocument && modalFrame.contentDocument.body ) {
				modalObserver = new win.ResizeObserver( fitModalContent );
				modalObserver.observe( modalFrame.contentDocument.body );
			}
			watchPopup( win, modalFrame.contentDocument, fitModalContent );
			pauseOtherOnPlay( modalFrame.contentDocument, function () {
				return frame;
			} );
		} );
	}

	// ----- Sending the unsaved settings -------------------------------------------------------------------------

	var collect = function () {
		var data = new FormData();
		new FormData( form ).forEach( function ( value, name ) {
			if ( 0 === name.indexOf( prefix ) && 'string' === typeof value ) {
				data.append( name, value );
			}
		} );
		return data;
	};

	var signature = function ( data ) {
		var parts = [];
		data.forEach( function ( value, name ) {
			parts.push( name + '=' + value );
		} );
		return parts.join( '&' );
	};

	var update = function ( force ) {
		if ( ! isOpen() && ! modalOpen ) {
			return;
		}
		var data = collect();
		var key = signature( data );
		if ( ! force && key === lastSent ) {
			return;
		}
		lastSent = key;
		data.append( 'post_id', config.postId );
		data.append( '_h5vp_preview_nonce', config.nonce );

		if ( controller ) {
			controller.abort();
		}
		controller = window.AbortController ? new window.AbortController() : null;

		box.classList.add( 'is-loading' );
		postbox.classList.add( 'is-loading' );
		if ( modal ) {
			modal.classList.add( 'is-loading' );
		}
		status.textContent = config.i18n.loading;

		window.fetch( config.url, { method: 'POST', body: data, credentials: 'same-origin', signal: controller ? controller.signal : undefined } )
			.then( function ( response ) {
				if ( ! response.ok ) {
					throw new Error( response.status );
				}
				return response.text();
			} )
			.then( function ( html ) {
				lastHtml = html;
				frame.srcdoc = html;
				showInWindow();
			} )
			.catch( function ( error ) {
				if ( error && 'AbortError' === error.name ) {
					return;
				}
				lastSent = null;
				box.classList.remove( 'is-loading' );
				postbox.classList.remove( 'is-loading' );
				if ( modal ) {
					modal.classList.remove( 'is-loading' );
				}
				status.textContent = config.i18n.error;
			} );
	};

	var schedule = function () {
		clearTimeout( timer );
		timer = setTimeout( function () {
			update( false );
		}, 700 );
	};

	if ( refreshButton ) {
		refreshButton.addEventListener( 'click', function () {
			update( true );
		} );
	}

	var onEdit = function ( event ) {
		if ( event.target && event.target.name && 0 === event.target.name.indexOf( prefix ) ) {
			schedule();
		}
	};
	form.addEventListener( 'input', onEdit );
	form.addEventListener( 'change', onEdit );

	// Media, color and repeater fields can change a value without an event; a cheap check catches them.
	setInterval( function () {
		if ( ! document.hidden ) {
			update( false );
		}
	}, 2000 );

	if ( screenOption ) {
		screenOption.addEventListener( 'change', function () {
			syncWideColumn();
			if ( previewEnabled() ) {
				lastSent = null;
				setTimeout( function () {
					update( true );
				}, 0 );
			}
		} );
	}

	if ( window.jQuery ) {
		window.jQuery( document ).on( 'postbox-toggled', function ( event, toggled ) {
			if ( toggled && 'h5vp-live-preview' === toggled.id ) {
				update( true );
			}
		} );
		window.jQuery( document ).on( 'sortstop', function () {
			syncWideColumn();
			setTimeout( layout, 50 );
		} );
	}

	update( true );
}() );
