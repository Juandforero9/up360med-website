<?php
/**
 * Plugin Name: HG LATAM Yoast portal redirect
 * Description: Sends Yoast upgrade / premium links to the HostGator LATAM client area.
 * Version:     1.9
 *
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Region → outbound.click short link (redirects to HG client area Yoast offer).
 * Override via filter `hg_latam_yoast_portal_urls` or define HG_LATAM_YOAST_PORTAL_URL.
 */
function hg_latam_yoast_portal_urls(): array {
	$urls = array(
		'BR' => 'https://outbound.click/yoast-br',
		'MX' => 'https://outbound.click/yoast-mx',
		'CL' => 'https://outbound.click/yoast-cl',
		'CO' => 'https://outbound.click/yoast-co',
	);

	return (array) apply_filters( 'hg_latam_yoast_portal_urls', $urls );
}

/**
 * Server FQDN where this WordPress site is hosted (cPanel box hostname).
 */
function hg_latam_yoast_server_hostname(): string {
	static $hostname = null;

	if ( null !== $hostname ) {
		return $hostname;
	}

	$hostname = strtolower( (string) gethostname() );

	if ( '' === $hostname && ! empty( $_SERVER['SERVER_NAME'] ) ) {
		$hostname = strtolower( (string) wp_unslash( $_SERVER['SERVER_NAME'] ) );
	}

	return $hostname;
}

/**
 * Hostname suffix → primary region (longest suffix wins).
 *
 * @return array<string, string> Suffix without leading dot, e.g. hostgator.com.br => BR.
 */
function hg_latam_yoast_hostname_region_suffixes(): array {
	return (array) apply_filters(
		'hg_latam_yoast_hostname_region_suffixes',
		array(
			'hostgator.com.br' => 'BR',
			'hostgator.mx'     => 'MX',
			'hostgator.co'     => 'CO',
			'hostgator.cl'     => 'CL',
		)
	);
}

/**
 * Resolve LATAM region from the cPanel server hostname.
 *
 * *.hostgator.com.br → BR, *.hostgator.mx → MX, *.hostgator.co → CO, *.hostgator.cl → CL,
 * hostgator.net* → MX, everything else → MX.
 */
function hg_latam_yoast_resolve_region(): string {
	$urls     = hg_latam_yoast_portal_urls();
	$hostname = hg_latam_yoast_server_hostname();
	$region   = 'MX';

	if ( '' !== $hostname ) {
		$suffixes = hg_latam_yoast_hostname_region_suffixes();
		uksort(
			$suffixes,
			static function ( $a, $b ) {
				return strlen( $b ) <=> strlen( $a );
			}
		);

		foreach ( $suffixes as $suffix => $code ) {
			$suffix = strtolower( (string) $suffix );
			if ( '' === $suffix ) {
				continue;
			}

			if ( $hostname === $suffix || str_ends_with( $hostname, '.' . $suffix ) ) {
				$region = strtoupper( (string) $code );
				break;
			}
		}
	}

	if ( ! isset( $urls[ $region ] ) ) {
		$region = 'MX';
	}

	return (string) apply_filters( 'hg_latam_yoast_resolve_region', $region, $hostname );
}

/**
 * Resolve portal URL for this site.
 */
function hg_latam_yoast_portal_url(): string {
	if ( defined( 'HG_LATAM_YOAST_PORTAL_URL' ) && HG_LATAM_YOAST_PORTAL_URL ) {
		return (string) HG_LATAM_YOAST_PORTAL_URL;
	}

	$urls   = hg_latam_yoast_portal_urls();
	$region = hg_latam_yoast_resolve_region();

	return $urls[ $region ] ?? $urls['MX'] ?? (string) reset( $urls );
}

/**
 * Yoast hosts whose links should redirect to the HG portal (except passthrough paths).
 */
function hg_latam_yoast_upsell_hosts(): array {
	return (array) apply_filters(
		'hg_latam_yoast_upsell_hosts',
		array(
			'yoa.st',
			'my.yoast.com',
			'yoast.com',
			'www.yoast.com',
		)
	);
}

/**
 * Path patterns that must NOT be redirected (e.g. Yoast Academy courses, support FAQs).
 *
 * Prefix match by default (e.g. 'academy'). Wrap in asterisks for substring match (e.g. '*support*').
 *
 * @return string[] Path patterns without leading slash.
 */
function hg_latam_yoast_passthrough_path_prefixes(): array {
	return (array) apply_filters(
		'hg_latam_yoast_passthrough_path_prefixes',
		array(
			'academy',
			'courses',
			'plans-duplicate',
			'*support-faq*',
		)
	);
}

/**
 * Normalized URL path without leading slash.
 */
function hg_latam_yoast_url_path( string $url ): string {
	return ltrim( strtolower( (string) wp_parse_url( $url, PHP_URL_PATH ) ), '/' );
}

/**
 * Whether a URL points at a Yoast-owned host.
 */
function hg_latam_is_yoast_domain_url( string $url ): bool {
	if ( '' === $url ) {
		return false;
	}

	$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );

	return in_array( $host, hg_latam_yoast_upsell_hosts(), true );
}

/**
 * Whether a normalized path matches a passthrough pattern.
 */
function hg_latam_yoast_path_matches_passthrough( string $path, string $pattern ): bool {
	$pattern = ltrim( strtolower( $pattern ), '/' );

	if ( '' === $pattern ) {
		return false;
	}

	if ( str_starts_with( $pattern, '*' ) && str_ends_with( $pattern, '*' ) ) {
		$needle = substr( $pattern, 1, -1 );

		return '' !== $needle && str_contains( $path, $needle );
	}

	return str_starts_with( $path, $pattern );
}

/**
 * Whether a Yoast URL should pass through untouched (academy / courses, etc.).
 *
 * yoa.st shortlinks use slug heuristics instead of yoast.com path prefixes.
 */
function hg_latam_is_yoast_passthrough_url( string $url ): bool {
	$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );

	if ( 'yoa.st' === $host ) {
		return false;
	}

	$path = hg_latam_yoast_url_path( $url );

	if ( '' === $path ) {
		return false;
	}

	foreach ( hg_latam_yoast_passthrough_path_prefixes() as $pattern ) {
		if ( hg_latam_yoast_path_matches_passthrough( $path, (string) $pattern ) ) {
			return true;
		}
	}

	return false;
}

/**
 * Exact yoa.st slugs that must pass through (opaque codes that are not checkout).
 *
 * @return string[]
 */
function hg_latam_yoast_shortlink_passthrough_slugs(): array {
	return (array) apply_filters(
		'hg_latam_yoast_shortlink_passthrough_slugs',
		array(
			'3t6', // Settings "Learn SEO" card → Yoast Academy.
		)
	);
}

/**
 * yoa.st shortlink slug (path segment without query string).
 */
function hg_latam_yoast_shortlink_slug( string $url ): string {
	$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );

	if ( 'yoa.st' !== $host ) {
		return '';
	}

	return hg_latam_yoast_url_path( $url );
}

/**
 * Substrings in a yoa.st slug that indicate help / docs (not checkout upsell).
 *
 * @return string[]
 */
function hg_latam_yoast_shortlink_passthrough_substrings(): array {
	return (array) apply_filters(
		'hg_latam_yoast_shortlink_passthrough_substrings',
		array(
			'learn-more',
			'read-more',
			'support-faq',
			'support-card',
			'error-support',
			'privacy-policy',
			'terms-of-service',
			'documentation',
		)
	);
}

/**
 * Prefixes in a yoa.st slug that indicate help / docs (Site features "Saber mais", etc.).
 *
 * @return string[]
 */
function hg_latam_yoast_shortlink_passthrough_prefixes(): array {
	return (array) apply_filters(
		'hg_latam_yoast_shortlink_passthrough_prefixes',
		array(
			'dashboard-help',
			'site-features-',
			'integrations-about-',
			'integrations-logo-',
			'webinar-',
			'admin-bar-learn-more',
			'admin-bar-yoast-help',
			'admin-bar-wp-support',
			'admin-bar-improve',
			'admin-bar-write-better',
			'academy-',
		)
	);
}

/**
 * Whether a yoa.st shortlink slug is informational and should not be rewritten.
 */
function hg_latam_is_yoast_shortlink_passthrough_slug( string $slug ): bool {
	$slug = strtolower( rtrim( $slug, '/' ) );

	if ( '' === $slug ) {
		return false;
	}

	if ( in_array( $slug, hg_latam_yoast_shortlink_passthrough_slugs(), true ) ) {
		return true;
	}

	foreach ( hg_latam_yoast_shortlink_passthrough_substrings() as $needle ) {
		if ( '' !== $needle && str_contains( $slug, (string) $needle ) ) {
			return true;
		}
	}

	foreach ( hg_latam_yoast_shortlink_passthrough_prefixes() as $prefix ) {
		if ( '' === $prefix || ! str_starts_with( $slug, (string) $prefix ) ) {
			continue;
		}

		if ( str_starts_with( $slug, 'academy-' ) && str_contains( $slug, '-unlock' ) ) {
			continue;
		}

		return true;
	}

	if ( str_ends_with( $slug, '-feature' ) || str_ends_with( $slug, '-info' ) ) {
		return true;
	}

	if ( str_ends_with( $slug, '-help' ) && ! str_contains( $slug, 'get-premium' ) ) {
		return true;
	}

	return false;
}

/**
 * Whether a yoa.st shortlink slug is a known upsell / checkout destination.
 */
function hg_latam_yoast_shortlink_upsell_substrings(): array {
	return (array) apply_filters(
		'hg_latam_yoast_shortlink_upsell_substrings',
		array(
			'upsell',
			'-buy',
			'get-premium',
			'get-ai',
			'get-link',
			'get-index',
			'get-custom',
			'get-edd',
			'get-algolia',
			'get-mastodon',
			'get-news',
			'get-woocommerce',
			'free-trial',
			'black-friday',
			'banner-',
			'-unlock',
			'ftc-premium',
			'premium-page',
			'explore-premium',
			'upgrade-premium',
		)
	);
}

/**
 * @return string[]
 */
function hg_latam_yoast_shortlink_upsell_prefixes(): array {
	return (array) apply_filters(
		'hg_latam_yoast_shortlink_upsell_prefixes',
		array(
			'admin-bar-get-premium',
			'plans-premium-buy',
			'plans-woocommerce-buy',
			'plans-ai',
			'aibi-plans',
			'yoast-seo-banner-',
			'delayed-upsell-',
		)
	);
}

/**
 * Whether a yoa.st shortlink slug is a known upsell / checkout destination.
 */
function hg_latam_is_yoast_shortlink_upsell_slug( string $slug ): bool {
	$slug = strtolower( rtrim( $slug, '/' ) );

	if ( '' === $slug ) {
		return false;
	}

	if ( in_array( $slug, hg_latam_yoast_shortlink_passthrough_slugs(), true ) ) {
		return false;
	}

	if ( 'jj' === $slug ) {
		return true;
	}

	foreach ( hg_latam_yoast_shortlink_upsell_substrings() as $needle ) {
		if ( '' !== $needle && str_contains( $slug, (string) $needle ) ) {
			return true;
		}
	}

	foreach ( hg_latam_yoast_shortlink_upsell_prefixes() as $prefix ) {
		if ( '' !== $prefix && str_starts_with( $slug, (string) $prefix ) ) {
			return true;
		}
	}

	// Opaque promo codes (jj, 1-p, 34g, …) — not descriptive help slugs.
	if ( preg_match( '/^[a-z0-9][a-z0-9-]{0,3}$/', $slug ) ) {
		return true;
	}

	return false;
}

/**
 * Whether a yoa.st URL should be rewritten to the HG portal.
 *
 * Named help slugs pass through; opaque checkout codes and explicit upsell slugs redirect.
 */
function hg_latam_is_yoast_yoa_st_upsell_url( string $url ): bool {
	$slug = hg_latam_yoast_shortlink_slug( $url );

	if ( hg_latam_is_yoast_shortlink_upsell_slug( $slug ) ) {
		return true;
	}

	if ( hg_latam_is_yoast_shortlink_passthrough_slug( $slug ) ) {
		return false;
	}

	return false;
}

/**
 * Whether a redirect target is a Yoast upsell / premium destination.
 */
function hg_latam_is_yoast_upsell_url( string $url ): bool {
	if ( ! hg_latam_is_yoast_domain_url( $url ) || hg_latam_is_yoast_passthrough_url( $url ) ) {
		return false;
	}

	$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );

	if ( 'yoa.st' === $host ) {
		return hg_latam_is_yoast_yoa_st_upsell_url( $url );
	}

	return true;
}

/**
 * Catch Yoast admin redirect pages that bounce through yoa.st.
 */
add_filter(
	'wp_redirect',
	static function ( $location, $_status ) {
		if ( ! is_admin() || ! is_string( $location ) || ! hg_latam_is_yoast_upsell_url( $location ) ) {
			return $location;
		}

		return hg_latam_yoast_portal_url();
	},
	5,
	2
);

/**
 * Rewrite Yoast upsell anchors and intercept CTB / late-rendered workout buttons.
 */
add_action(
	'admin_print_footer_scripts',
	static function () {
		if ( ! is_admin() ) {
			return;
		}

		$config = array(
			'portal'                      => esc_url( hg_latam_yoast_portal_url() ),
			'yoastHosts'                  => array_values( hg_latam_yoast_upsell_hosts() ),
			'passthroughPrefixes'         => array_values( hg_latam_yoast_passthrough_path_prefixes() ),
			'shortlinkPassthroughSlugs'   => array_values( hg_latam_yoast_shortlink_passthrough_slugs() ),
			'shortlinkPassthroughNeedles' => array_values( hg_latam_yoast_shortlink_passthrough_substrings() ),
			'shortlinkPassthroughPrefixes' => array_values( hg_latam_yoast_shortlink_passthrough_prefixes() ),
			'shortlinkUpsellNeedles'      => array_values( hg_latam_yoast_shortlink_upsell_substrings() ),
			'shortlinkUpsellPrefixes'     => array_values( hg_latam_yoast_shortlink_upsell_prefixes() ),
		);
		?>
		<script>
		(function (config) {
			var portal = config.portal;
			var yoastHosts = config.yoastHosts.map(function (host) {
				return String(host).toLowerCase();
			});
			var passthroughPrefixes = config.passthroughPrefixes;
			var shortlinkPassthroughSlugs = config.shortlinkPassthroughSlugs || [];
			var shortlinkPassthroughNeedles = config.shortlinkPassthroughNeedles || [];
			var shortlinkPassthroughPrefixes = config.shortlinkPassthroughPrefixes || [];
			var shortlinkUpsellNeedles = config.shortlinkUpsellNeedles || [];
			var shortlinkUpsellPrefixes = config.shortlinkUpsellPrefixes || [];

			function urlHost(href) {
				var hostMatch = href.match(/^https?:\/\/([^/?#]+)/i);
				return hostMatch ? hostMatch[1].toLowerCase() : '';
			}

			function shortlinkSlug(href) {
				if (urlHost(href) !== 'yoa.st') {
					return '';
				}
				return urlPath(href);
			}

			function isShortlinkPassthroughSlug(slug) {
				slug = String(slug || '').toLowerCase().replace(/\/+$/, '');
				if (!slug) {
					return false;
				}
				if (shortlinkPassthroughSlugs.indexOf(slug) !== -1) {
					return true;
				}
				for (var i = 0; i < shortlinkPassthroughNeedles.length; i++) {
					if (slug.indexOf(String(shortlinkPassthroughNeedles[i]).toLowerCase()) !== -1) {
						return true;
					}
				}
				for (var j = 0; j < shortlinkPassthroughPrefixes.length; j++) {
					var prefix = String(shortlinkPassthroughPrefixes[j]).toLowerCase();
					if (!prefix || slug.indexOf(prefix) !== 0) {
						continue;
					}
					if (prefix === 'academy-' && slug.indexOf('-unlock') !== -1) {
						continue;
					}
					return true;
				}
				if (/-feature$/.test(slug) || /-info$/.test(slug)) {
					return true;
				}
				if (/-help$/.test(slug) && slug.indexOf('get-premium') === -1) {
					return true;
				}
				return false;
			}

			function isShortlinkUpsellSlug(slug) {
				slug = String(slug || '').toLowerCase().replace(/\/+$/, '');
				if (!slug) {
					return false;
				}
				if (shortlinkPassthroughSlugs.indexOf(slug) !== -1) {
					return false;
				}
				if (slug === 'jj') {
					return true;
				}
				for (var i = 0; i < shortlinkUpsellNeedles.length; i++) {
					if (slug.indexOf(String(shortlinkUpsellNeedles[i]).toLowerCase()) !== -1) {
						return true;
					}
				}
				for (var j = 0; j < shortlinkUpsellPrefixes.length; j++) {
					var prefix = String(shortlinkUpsellPrefixes[j]).toLowerCase();
					if (prefix && slug.indexOf(prefix) === 0) {
						return true;
					}
				}
				return /^[a-z0-9][a-z0-9-]{0,3}$/.test(slug);
			}

			function isYoaStUpsellHref(href) {
				var slug = shortlinkSlug(href);
				if (isShortlinkUpsellSlug(slug)) {
					return true;
				}
				if (isShortlinkPassthroughSlug(slug)) {
					return false;
				}
				return false;
			}

			function urlPath(href) {
				var match = href.match(/^https?:\/\/[^/]+(\/[^?#]*)?/i);
				return match && match[1] ? match[1].replace(/^\//, '').toLowerCase() : '';
			}

			function pathMatchesPassthrough(path, pattern) {
				pattern = String(pattern || '').replace(/^\//, '').toLowerCase();
				if (!pattern) {
					return false;
				}
				if (pattern.charAt(0) === '*' && pattern.charAt(pattern.length - 1) === '*') {
					var needle = pattern.slice(1, -1);
					return needle && path.indexOf(needle) !== -1;
				}
				return path.indexOf(pattern) === 0;
			}

			function isPassthroughHref(href) {
				if (urlHost(href) === 'yoa.st') {
					return false;
				}
				var path = urlPath(href);
				if (!path) {
					return false;
				}
				return passthroughPrefixes.some(function (pattern) {
					return pathMatchesPassthrough(path, pattern);
				});
			}

			function isYoastDomainHref(href) {
				if (!href) {
					return false;
				}
				var hostMatch = href.match(/^https?:\/\/([^/?#]+)/i);
				if (!hostMatch) {
					return false;
				}
				var host = hostMatch[1].toLowerCase();
				return yoastHosts.indexOf(host) !== -1;
			}

			function isUpsellHref(href) {
				if (!isYoastDomainHref(href) || isPassthroughHref(href)) {
					return false;
				}
				if (urlHost(href) === 'yoa.st') {
					return isYoaStUpsellHref(href);
				}
				return true;
			}

			function hasUpsellClass(el) {
				if (!el || !el.classList) {
					return false;
				}
				if (el.classList.contains('yoast-button-upsell') || el.classList.contains('yst-button--upsell')) {
					return true;
				}
				for (var i = 0; i < el.classList.length; i++) {
					if (/(?:^|--)upsell$/i.test(el.classList[i])) {
						return true;
					}
				}
				return false;
			}

			function isYoastUpsellLink(a) {
				if (!a || a.tagName !== 'A') {
					return false;
				}
				var href = a.getAttribute('href') || '';
				if (hasUpsellClass(a) || (a.id && /upsell/i.test(a.id))) {
					if (href && isPassthroughHref(href)) {
						return false;
					}
					return true;
				}
				if (href && isPassthroughHref(href)) {
					return false;
				}
				return isUpsellHref(href);
			}

			function fixLink(a) {
				if (!isYoastUpsellLink(a)) {
					return;
				}
				a.setAttribute('href', portal);
				a.target = '_blank';
				a.rel = 'noopener noreferrer';
				a.removeAttribute('data-action');
				a.removeAttribute('data-ctb-id');
			}

			function scan() {
				document.querySelectorAll(
					'a[href], a.yoast-button-upsell, a.yst-button--upsell, a[data-action="load-nfd-ctb"]'
				).forEach(fixLink);
			}

			var scanTimer;
			function scheduleScan() {
				if (scanTimer) {
					return;
				}
				scanTimer = window.setTimeout(function () {
					scanTimer = null;
					scan();
				}, 100);
			}

			document.addEventListener('click', function (event) {
				var link = event.target.closest('a');
				if (!isYoastUpsellLink(link)) {
					return;
				}
				event.preventDefault();
				event.stopImmediatePropagation();
				window.open(portal, '_blank', 'noopener,noreferrer');
			}, true);

			scan();

			if (window.MutationObserver && document.body) {
				new MutationObserver(scheduleScan).observe(document.body, {
					childList: true,
					subtree: true,
				});
			}
		})(<?php echo wp_json_encode( $config ); ?>);
		</script>
		<?php
	},
	99
);
