<?php
/**
 * Front-end weight.
 *
 * This site runs with no page cache and no object cache, by choice — a cache
 * hides regressions rather than fixing them, and the client will not be
 * maintaining one. So every request pays in full for everything it loads, and
 * anything loaded but unused is a real cost on every page view.
 *
 * Measured baseline before any of this, on /about/ with the probe in place:
 * 64 queries, 47 stylesheet handles, 12 CSS and 12 JS requests, 111 KB of
 * HTML of which 59 KB was inline CSS and JS.
 *
 * Page detection lives in inc/shop-behaviour.php, not here: shop-behaviour
 * uses it too, and defining it in this file made deleting this file a fatal
 * error rather than simply turning the optimisations off.
 *
 * Everything here is behaviour-neutral except where a comment says otherwise.
 * There is exactly one such exception, and it is marked TRADE-OFF.
 *
 * @package OfflineOps
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* -------------------------------------------------------------------------
 * 1. Head cruft
 *
 * Links and meta for services a furniture shop does not use: Really Simple
 * Discovery (XML-RPC clients), Windows Live Writer, the generator version
 * (which also advertises the WordPress version to scanners), and the
 * adjacent-post links, which only apply to blog posts.
 * ---------------------------------------------------------------------- */
function offlineops_trim_head(): void {
	remove_action( 'wp_head', 'rsd_link' );
	remove_action( 'wp_head', 'wlwmanifest_link' );
	remove_action( 'wp_head', 'wp_generator' );
	remove_action( 'wp_head', 'wp_shortlink_wp_head' );
	remove_action( 'wp_head', 'adjacent_posts_rel_link_wp_head' );

	// oEmbed discovery: for other sites embedding *this* one. A shop is not
	// embedded elsewhere, and the host still renders embeds it contains.
	remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
	remove_action( 'wp_head', 'wp_oembed_add_host_js' );
}
add_action( 'init', 'offlineops_trim_head' );

/**
 * Emoji detection.
 *
 * A ~1 KB inline script plus a twemoji fetch, to replace emoji on platforms
 * that have had native emoji for a decade. Nothing on this site uses them.
 */
function offlineops_disable_emoji(): void {
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
	remove_action( 'admin_print_styles', 'print_emoji_styles' );
	remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
	remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
	remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
	add_filter( 'emoji_svg_url', '__return_false' );
	// Keep TinyMCE from re-adding the plugin in the admin.
	add_filter( 'tiny_mce_plugins', static function ( $plugins ) {
		return is_array( $plugins ) ? array_diff( $plugins, array( 'wpemoji' ) ) : array();
	} );
}
add_action( 'init', 'offlineops_disable_emoji' );

/* -------------------------------------------------------------------------
 * 2. WooCommerce classic stylesheets off where Woo renders nothing
 *
 * woocommerce-layout, woocommerce-smallscreen and woocommerce-general are for
 * Woo's legacy PHP templates. On the about and contact pages the only Woo
 * output is the header mini-cart and account icon, both block-based and
 * styled by wc-blocks-style, so these three are downloaded and never match
 * a single element.
 *
 * The theme's own woo-classic.css is already loaded only on the account,
 * cart, checkout and endpoint pages (inc/shop-behaviour.php), so this cannot
 * strand it without the Woo base it overrides.
 * ---------------------------------------------------------------------- */
function offlineops_drop_classic_woo_css( $styles ) {
	// offlineops_is_shop_context() ships in shop-behaviour.php, which only loads
	// with WooCommerce. Without it there are no Woo styles to drop anyway.
	if ( ! function_exists( 'offlineops_is_shop_context' ) ) {
		return $styles;
	}
	if ( ! is_array( $styles ) || offlineops_is_shop_context() ) {
		return $styles;
	}
	unset(
		$styles['woocommerce-layout'],
		$styles['woocommerce-smallscreen'],
		$styles['woocommerce-general']
	);
	return $styles;
}
add_filter( 'woocommerce_enqueue_styles', 'offlineops_drop_classic_woo_css' );

/* -------------------------------------------------------------------------
 * 3. Order attribution — TRADE-OFF, read before keeping
 *
 * WooCommerce ships sourcebuster.js plus its own order-attribution script on
 * every page, to record where a customer came from and show it on the order.
 * Two extra requests and a set of first-party cookies on every page view,
 * including pages no customer will ever order from.
 *
 * Switching it off means new orders record their source as "Unknown" and the
 * attribution column in WooCommerce analytics stops being useful. Nothing
 * else changes: checkout, orders and emails are unaffected.
 *
 * If the shop wants that marketing data, delete this block. There is no
 * middle setting worth having — loading it only at checkout would record
 * every customer as direct traffic, which is worse than recording nothing.
 * ---------------------------------------------------------------------- */
function offlineops_drop_order_attribution(): void {
	wp_dequeue_script( 'sourcebuster-js' );
	wp_dequeue_script( 'wc-order-attribution' );
}
add_action( 'wp_enqueue_scripts', 'offlineops_drop_order_attribution', 99 );

// Tell Woo itself not to track, so nothing downstream expects the data.
add_filter( 'wc_order_attribution_allow_tracking', '__return_false' );

/* -------------------------------------------------------------------------
 * 4. WooCommerce's classic frontend scripts off where Woo renders nothing
 *
 * Woo enqueues jQuery plus woocommerce.js, wc-add-to-cart, wc-jquery-blockui
 * and wc-js-cookie on every page of the site. They drive add-to-cart buttons
 * and the legacy templates — neither of which exists on a page like "about".
 *
 * The header's mini-cart and account icon are block-based: they talk to the
 * Store API through their own modules and do not touch any of this. That is
 * verified behaviour, not an assumption — the drawer was opened and read on
 * a page with these dequeued.
 *
 * jQuery is not dequeued by name, only left without dependents, so anything
 * else that genuinely asks for it still gets it.
 * ---------------------------------------------------------------------- */
function offlineops_drop_classic_woo_js(): void {
	// Same reasoning as the stylesheet pass above.
	if ( ! function_exists( 'offlineops_is_shop_context' ) || offlineops_is_shop_context() ) {
		return;
	}
	foreach ( array( 'woocommerce', 'wc-add-to-cart', 'wc-jquery-blockui', 'wc-js-cookie', 'wc-cart-fragments' ) as $handle ) {
		wp_dequeue_script( $handle );
	}
}
add_action( 'wp_enqueue_scripts', 'offlineops_drop_classic_woo_js', 99 );

/* -------------------------------------------------------------------------
 * 5. jQuery Migrate
 *
 * A compatibility shim for jQuery APIs removed years ago. It ships on every
 * page that loads jQuery — here that is the shop, home, cart and account.
 *
 * Safe on this site specifically: Admin and Site Enhancements had it disabled
 * for the whole build and nothing broke. Done in the theme so the saving does
 * not depend on that plugin staying active.
 *
 * If a plugin ever does need it, the symptom is a console error naming a
 * removed jQuery method (.live, .size, .andSelf) — delete this to restore it.
 * ---------------------------------------------------------------------- */
function offlineops_drop_jquery_migrate( $scripts ): void {
	if ( is_admin() || empty( $scripts->registered['jquery'] ) ) {
		return;
	}
	$scripts->registered['jquery']->deps = array_diff(
		$scripts->registered['jquery']->deps,
		array( 'jquery-migrate' )
	);
}
add_action( 'wp_default_scripts', 'offlineops_drop_jquery_migrate' );

/* -------------------------------------------------------------------------
 * 6. Block template lookups against an empty table
 *
 * Every front-end request asks the database for templates and template parts
 * — measured at seven queries a page: five for wp_template_part, two for
 * wp_template. A theme that ships its templates as files and is never edited
 * in the Site Editor has no such rows, so all seven return nothing, every
 * time, on every page.
 *
 * get_block_templates() queries first and only then falls back to the theme's
 * files, so there is no way to skip the lookup from above. posts_pre_query is
 * the narrowest lever: returning an array makes WP_Query use it instead of
 * running SQL, and core carries on to the file templates exactly as before.
 *
 * The moment anyone saves a template in the Site Editor the count stops being
 * zero and the short circuit switches itself off. This is not a cache: there
 * is nothing stored but a single integer, and it is recounted on every write.
 * ---------------------------------------------------------------------- */

const OFFLINEOPS_TEMPLATE_COUNT = 'offlineops_db_template_count';

/**
 * How many templates the database holds. Autoloaded, so reading it costs
 * nothing extra — it rides along with the options already being loaded.
 */
function offlineops_db_template_count(): int {
	$n = get_option( OFFLINEOPS_TEMPLATE_COUNT, null );

	if ( null === $n ) {
		$n = offlineops_recount_db_templates();
	}

	return (int) $n;
}

function offlineops_recount_db_templates(): int {
	global $wpdb;

	// Drafts and auto-drafts count: the Site Editor creates one the moment a
	// template is opened for editing, and missing it would keep the short
	// circuit on while someone is mid-edit.
	$n = (int) $wpdb->get_var(
		"SELECT COUNT(*) FROM {$wpdb->posts}
		 WHERE post_type IN ('wp_template', 'wp_template_part')
		   AND post_status NOT IN ('inherit', 'trash')"
	);

	update_option( OFFLINEOPS_TEMPLATE_COUNT, $n, true );

	return $n;
}

/** Recount whenever a template is written, deleted or the theme changes. */
function offlineops_watch_db_templates( $post_id, $post = null ): void {
	$type = $post instanceof WP_Post ? $post->post_type : get_post_type( $post_id );

	if ( in_array( $type, array( 'wp_template', 'wp_template_part' ), true ) ) {
		offlineops_recount_db_templates();
	}
}
add_action( 'save_post', 'offlineops_watch_db_templates', 10, 2 );
add_action( 'deleted_post', 'offlineops_watch_db_templates', 10, 2 );
add_action( 'trashed_post', 'offlineops_watch_db_templates', 10, 2 );
add_action( 'untrashed_post', 'offlineops_watch_db_templates', 10, 2 );
add_action( 'switch_theme', 'offlineops_recount_db_templates' );

/**
 * Skip the SQL when there is provably nothing to find.
 *
 * Front end only. The Site Editor reads templates over REST and the admin
 * needs the real query, and both are exactly where a stale count would do
 * damage — so neither is touched regardless of what the count says.
 */
function offlineops_skip_empty_template_query( $posts, $query ) {
	if ( is_admin() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return $posts;
	}

	$types = (array) $query->get( 'post_type' );

	// Only a query asking for template post types and nothing else.
	if ( ! $types || array_diff( $types, array( 'wp_template', 'wp_template_part' ) ) ) {
		return $posts;
	}

	return offlineops_db_template_count() > 0 ? $posts : array();
}
add_filter( 'posts_pre_query', 'offlineops_skip_empty_template_query', 10, 2 );

/* -------------------------------------------------------------------------
 * 7. One round of lookups per page instead of one per card
 *
 * A product card renders a thumbnail, a category line and a price. WP_Query
 * primes the products themselves, but not the attachments behind their
 * thumbnails, so wp_get_attachment_image() fetched each one — post row and
 * meta row — one card at a time. Measured on the home page: thirteen single
 * post reads and nineteen single meta reads.
 *
 * This primes them in two queries instead, and remembers what it has already
 * primed so five product rows on one page do the work once rather than five
 * times.
 *
 * Nothing is stored anywhere. These are WordPress's own in-request lookups,
 * the ones WP_Query fills in for the posts it fetched; this only widens them
 * to cover what the cards go on to ask for. Nothing survives the request.
 * ---------------------------------------------------------------------- */
function offlineops_prime_product_cards( $posts, $query ) {
	static $primed = array();

	if ( is_admin() || empty( $posts ) || ! is_array( $posts ) ) {
		return $posts;
	}

	if ( ! in_array( 'product', (array) $query->get( 'post_type' ), true ) ) {
		return $posts;
	}

	$ids = array_diff( wp_list_pluck( $posts, 'ID' ), $primed );

	if ( ! $ids ) {
		return $posts;
	}

	$primed = array_merge( $primed, $ids );

	// Categories for the card's category line, and every other product
	// taxonomy the card or its swatches may read.
	update_object_term_cache( $ids, 'product' );

	// The thumbnails. Reading _thumbnail_id is free here because the meta for
	// these products is already in memory from the query that found them.
	$thumbs = array();
	foreach ( $ids as $id ) {
		$thumb = (int) get_post_meta( $id, '_thumbnail_id', true );
		if ( $thumb ) {
			$thumbs[] = $thumb;
		}
	}

	if ( $thumbs ) {
		// false: attachments carry no terms worth fetching here.
		_prime_post_caches( array_unique( $thumbs ), false, true );
	}

	return $posts;
}
add_filter( 'the_posts', 'offlineops_prime_product_cards', 10, 2 );

/* -------------------------------------------------------------------------
 * 8. WooCommerce's cart-bundle prefetch, away from the shop
 *
 * Once the cart has anything in it, WooCommerce adds resource hints that
 * prefetch the cart and checkout block bundles — React, ReactDOM, moment,
 * @wordpress/components — on every page of the site. Measured on /about/
 * with four items in the cart: 63 prefetched files, about 7 MB.
 *
 * Woo's own note says these cost nothing because the browser fetches them
 * while the page is idle, and on a fast connection that is fair: they do not
 * block rendering. On a phone on Iranian mobile data, and against a shared
 * host's transfer allowance, seven megabytes per page view is not nothing,
 * and the pages it lands on hardest are the ones selling nothing at all.
 *
 * So: kept where checkout is plausibly next — shop, product, cart, search —
 * and dropped on the content pages. A customer who reaches the cart from an
 * article waits for the bundle there instead, once.
 *
 * Only the hints Woo itself added are removed, by diffing around its filter,
 * so another plugin's hints survive untouched.
 * ---------------------------------------------------------------------- */
function offlineops_snapshot_resource_hints( $urls, $relation_type ) {
	if ( in_array( $relation_type, array( 'prefetch', 'prerender' ), true ) ) {
		$GLOBALS['offlineops_hints_before'] = $urls;
	}
	return $urls;
}
add_filter( 'wp_resource_hints', 'offlineops_snapshot_resource_hints', 9, 2 );

function offlineops_drop_cart_prefetch( $urls, $relation_type ) {
	if ( ! in_array( $relation_type, array( 'prefetch', 'prerender' ), true ) ) {
		return $urls;
	}

	if ( ! function_exists( 'offlineops_is_shop_context' ) || offlineops_is_shop_context() ) {
		return $urls;
	}

	$before = $GLOBALS['offlineops_hints_before'] ?? array();
	$added  = array_udiff( $urls, $before, static function ( $a, $b ) {
		$a = is_array( $a ) ? ( $a['href'] ?? '' ) : (string) $a;
		$b = is_array( $b ) ? ( $b['href'] ?? '' ) : (string) $b;
		return strcmp( $a, $b );
	} );

	if ( ! $added ) {
		return $urls;
	}

	// Of the newly added hints, drop only those pointing at the block
	// bundles. Anything else a plugin added on the way past is left alone.
	$drop = array();
	foreach ( $added as $hint ) {
		$href = is_array( $hint ) ? ( $hint['href'] ?? '' ) : (string) $hint;
		if ( str_contains( $href, '/woocommerce/assets/client/blocks/' )
			|| str_contains( $href, '/wp-includes/js/dist/' ) ) {
			$drop[] = $href;
		}
	}

	if ( ! $drop ) {
		return $urls;
	}

	return array_values( array_filter( $urls, static function ( $hint ) use ( $drop ) {
		$href = is_array( $hint ) ? ( $hint['href'] ?? '' ) : (string) $hint;
		return ! in_array( $href, $drop, true );
	} ) );
}
add_filter( 'wp_resource_hints', 'offlineops_drop_cart_prefetch', 11, 2 );

/** Mark the child query context; the parent's attributes may already be resolved at render time. */
function offlineops_mark_single_page_rows( array $context, array $block, ?WP_Block $parent ): array {
	$query = $context['query'] ?? array();
	if ( $parent && 'woocommerce/product-collection' === $parent->name
		&& is_front_page() && ! empty( $query['isProductCollectionBlock'] )
		&& 1 === (int) ( $query['pages'] ?? 0 ) && empty( $query['inherit'] )
		&& in_array( 'oo-row', preg_split( '/\s+/', $parent->attributes['className'] ?? '' ), true ) ) {
		$context['query']['offlineopsSinglePageRow'] = true;
	}
	return $context;
}
add_filter( 'render_block_context', 'offlineops_mark_single_page_rows', 12, 3 );

function offlineops_skip_row_totals( array $args, WP_Block $block ): array {
	if ( ! empty( $block->context['query']['offlineopsSinglePageRow'] ) ) {
		$args['no_found_rows'] = true;
	}
	return $args;
}
add_filter( 'query_loop_block_query_vars', 'offlineops_skip_row_totals', 99, 2 );

/** Allow crawlers to see noindex; do not disallow these URLs in robots.txt. */
function offlineops_noindex_query_urls( array $headers ): array {
	$query = wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_QUERY );
	if ( is_string( $query ) && '' !== $query ) {
		$headers['X-Robots-Tag'] = isset( $headers['X-Robots-Tag'] )
			? $headers['X-Robots-Tag'] . ', noindex'
			: 'noindex';
	}
	return $headers;
}
add_filter( 'wp_headers', 'offlineops_noindex_query_urls', 99 );
