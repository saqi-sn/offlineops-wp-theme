<?php
/**
 * A cart link and drawer that do not cost six megabytes.
 *
 * PROTOTYPE. Off by default; see offlineops_light_cart_enabled().
 *
 * The problem it replaces: woocommerce/mini-cart renders cheaply while the
 * cart is empty, and the moment it is not, lazy-loads the whole WooCommerce
 * Blocks cart bundle — React, ReactDOM, moment, @wordpress/components — on
 * every page of the site. Measured on /about/, a page with no products on it:
 *
 *     empty cart      9 requests     143 KB
 *     one item in it  62 requests  6,815 KB
 *
 * So the weight lands on exactly the people who have started shopping.
 *
 * This renders the link, the count, the total AND the drawer contents on the
 * server, where they are already known, and keeps them current with the
 * Interactivity API — whose runtime is already on the page for the navigation
 * block, so it costs nothing extra. Updates come from one small REST route.
 *
 * The item list is written once, as a data-wp-each template, and expanded both
 * on the server (so the first open needs no request at all) and on the client
 * (so it stays right after a change). One source of truth for the markup.
 *
 * @package OfflineOps
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether to swap the block mini-cart for the light one.
 *
 * A prototype, so it is off unless asked for — flip it with:
 *     add_filter( 'offlineops_light_cart_enabled', '__return_true' );
 * or define OFFLINEOPS_LIGHT_CART in wp-config.php to compare the two
 * without editing theme code.
 */
function offlineops_light_cart_enabled(): bool {
	$on = defined( 'OFFLINEOPS_LIGHT_CART' ) ? (bool) OFFLINEOPS_LIGHT_CART : false;

	/**
	 * @param bool $on Whether the light cart link replaces the block mini-cart.
	 */
	return (bool) apply_filters( 'offlineops_light_cart_enabled', $on );
}

/**
 * Make sure WooCommerce has a cart to read.
 *
 * On a REST request it has not set one up — it does that for its own Store API
 * routes, not for ours — so the first call would otherwise report an empty
 * cart for a visitor who has one.
 */
function offlineops_ensure_cart(): bool {
	if ( ! function_exists( 'WC' ) ) {
		return false;
	}

	if ( ! WC()->cart && function_exists( 'wc_load_cart' ) ) {
		wc_load_cart();
	}

	if ( ! WC()->cart ) {
		return false;
	}

	/*
	 * And make sure it is actually filled.
	 *
	 * A cart built here reads the session lazily, on the wp_loaded hook — which
	 * fired long before a REST route ran. get_cart() is the only accessor that
	 * notices and loads it; get_cart_item() reads the raw array and quietly
	 * returns nothing. That made a quantity change look like a line that had
	 * already been removed: HTTP 200, cart unchanged.
	 */
	WC()->cart->get_cart();

	return true;
}

/**
 * Strip a formatted price down to something safe for textContent.
 *
 * Prices are formatted on the server on purpose: wc_price() already knows the
 * currency position, the separators and — through Persian WooCommerce — the
 * digit shaping. Doing it in JavaScript would mean reimplementing all three
 * and watching them drift apart.
 *
 * Entities are decoded here, not left to the browser. wc_price() emits &nbsp;
 * between the amount and the currency; HTML renders that as a space, but
 * textContent does not decode anything, so a live update would have written
 * the six characters "&nbsp;" into the header.
 */
function offlineops_plain_price( string $html ): string {
	return html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES, 'UTF-8' );
}

/**
 * Everything the header and the drawer need, and nothing else.
 *
 * Compare with the Store API's /cart response, which the block mini-cart uses:
 * that carries every image size's srcset, raw prices at six decimal places,
 * shipping rates and payment requirements — 121 KB of inline JSON on a shop
 * page here. This is the same cart in about a kilobyte.
 */
function offlineops_cart_payload(): array {
	$empty = array(
		'count' => 0,
		'total' => '',
		'items' => array(),
	);

	if ( ! offlineops_ensure_cart() ) {
		return $empty;
	}

	$cart     = WC()->cart;
	$contents = $cart->get_cart();

	// One query for every thumbnail rather than one per line. The product
	// objects themselves are already loaded — the cart session hydrates them —
	// but their featured images are not.
	$thumbnails = array();
	foreach ( $contents as $item ) {
		$product = $item['data'] ?? null;
		if ( $product instanceof WC_Product ) {
			$id = (int) $product->get_image_id();
			if ( $id ) {
				$thumbnails[] = $id;
			}
		}
	}
	if ( $thumbnails ) {
		_prime_post_caches( array_unique( $thumbnails ), false, true );
	}

	$items = array();
	foreach ( $contents as $key => $item ) {
		$product = $item['data'] ?? null;
		if ( ! $product instanceof WC_Product ) {
			continue;
		}

		$quantity = (int) $item['quantity'];
		$image    = (int) $product->get_image_id();
		$max      = (int) $product->get_max_purchase_quantity();

		$items[] = array(
			'key'      => (string) $key,
			'name'     => $product->get_name(),
			'quantity' => $quantity,
			'price'    => offlineops_plain_price(
				$cart->get_product_subtotal( $product, $quantity )
			),
			'url'      => $product->is_visible() ? $product->get_permalink( $item ) : '',
			'image'    => $image
				? (string) wp_get_attachment_image_url( $image, 'woocommerce_thumbnail' )
				: '',
			'alt'      => $product->get_name(),
			// Variation attributes and anything a plugin added, flattened to
			// one line: "رنگ: گردویی، اندازه: دو نفره".
			'meta'     => offlineops_plain_price(
				(string) wc_get_formatted_cart_item_data( $item, true )
			),
			// -1 means unlimited; the stepper reads it as "no ceiling".
			'max'      => $max > 0 ? $max : 0,
			// Set while a change to this line is in flight, so its buttons can
			// disable themselves without a second request landing on top.
			'busy'     => false,
		);
	}

	return array(
		'count' => (int) $cart->get_cart_contents_count(),
		'total' => offlineops_plain_price( $cart->get_cart_subtotal() ),
		'items' => $items,
	);
}

/**
 * A REST response that no cache may ever hold on to.
 */
function offlineops_cart_response( array $payload ): WP_REST_Response {
	$response = rest_ensure_response( $payload );
	// A cart is per-visitor and changes constantly; never let a proxy or a
	// host-level cache hold on to one.
	$response->header( 'Cache-Control', 'no-store, max-age=0' );
	return $response;
}

/**
 * The two routes the drawer runs on.
 *
 * GET  /wp-json/offlineops/v1/cart-summary  — read the caller's own cart.
 * POST /wp-json/offlineops/v1/cart-item     — set one line's quantity.
 */
function offlineops_register_cart_route(): void {
	register_rest_route(
		'offlineops/v1',
		'/cart-summary',
		array(
			'methods'             => WP_REST_Server::READABLE,
			// Reading exposes nothing the page it is called from does not
			// already show, and requiring a nonce here would break on any
			// page a host happens to cache for longer than a nonce lives.
			'permission_callback' => '__return_true',
			'callback'            => static function () {
				return offlineops_cart_response( offlineops_cart_payload() );
			},
		)
	);

	register_rest_route(
		'offlineops/v1',
		'/cart-item',
		array(
			'methods'             => WP_REST_Server::CREATABLE,
			// Writing is a different matter. WordPress only honours the login
			// cookie on a REST request that carries X-WP-Nonce, but the
			// WooCommerce session cookie applies either way — so without a
			// check of our own, another site could change a visitor's cart
			// from their browser. Correctness wins over cache-resilience on a
			// route that mutates: a rejected nonce falls back to the cart page.
			'permission_callback' => static function ( WP_REST_Request $request ) {
				$nonce = (string) $request->get_header( 'X-WP-Nonce' );

				return wp_verify_nonce( $nonce, 'wp_rest' )
					? true
					: new WP_Error(
						'offlineops_bad_nonce',
						__( 'نشست شما منقضی شده است. صفحه را دوباره بارگذاری کنید.', 'offlineops' ),
						array( 'status' => 403 )
					);
			},
			'args'                => array(
				'key'      => array(
					'required'          => true,
					'type'              => 'string',
					'sanitize_callback' => 'sanitize_text_field',
				),
				'quantity' => array(
					'required'          => true,
					'type'              => 'integer',
					'sanitize_callback' => 'absint',
				),
			),
			'callback'            => 'offlineops_set_cart_item_quantity',
		)
	);
}
add_action( 'rest_api_init', 'offlineops_register_cart_route' );

/**
 * Set one line's quantity, or remove it when that quantity is zero.
 *
 * Returns the whole cart rather than an acknowledgement: a quantity change
 * moves the line total, the subtotal and the badge, and one response carrying
 * all three is cheaper than the client asking again.
 */
function offlineops_set_cart_item_quantity( WP_REST_Request $request ) {
	if ( ! offlineops_ensure_cart() ) {
		return new WP_Error(
			'offlineops_no_cart',
			__( 'سبد خرید در دسترس نیست.', 'offlineops' ),
			array( 'status' => 503 )
		);
	}

	$key      = (string) $request['key'];
	$quantity = (int) $request['quantity'];

	// An unknown key means the line is already gone — someone's other tab, or
	// a double click. Report the cart as it stands instead of an error; the
	// drawer then simply shows the truth.
	if ( ! WC()->cart->get_cart_item( $key ) ) {
		return offlineops_cart_response( offlineops_cart_payload() );
	}

	if ( $quantity < 1 ) {
		WC()->cart->remove_cart_item( $key );
	} else {
		// set_quantity() runs the stock and max-quantity checks and clamps,
		// so a hand-made request cannot order more than is sellable.
		WC()->cart->set_quantity( $key, $quantity, true );
	}

	// The session is written on shutdown, which is after this response is
	// sent. Persist now, or a page load racing this reply reads the old cart.
	WC()->cart->calculate_totals();
	if ( WC()->session ) {
		WC()->cart->set_session();
	}

	return offlineops_cart_response( offlineops_cart_payload() );
}

/**
 * Swap the block mini-cart out at render time.
 *
 * Done here rather than by editing parts/header.html so the two can be
 * compared by flipping one constant, and so reverting the prototype leaves no
 * trace in the template.
 */
function offlineops_swap_mini_cart( $pre, $parsed_block ) {
	if ( 'woocommerce/mini-cart' !== ( $parsed_block['blockName'] ?? '' ) ) {
		return $pre;
	}

	if ( ! offlineops_light_cart_enabled() || ! function_exists( 'WC' ) ) {
		return $pre;
	}

	return offlineops_render_cart_link();
}
add_filter( 'pre_render_block', 'offlineops_swap_mini_cart', 10, 2 );

/**
 * The link and the drawer.
 *
 * Server-rendered in full, so both are correct before a single byte of
 * JavaScript runs and stay correct if none ever does: with scripting off the
 * panel is inert and hidden, and the link is an ordinary link to the cart page.
 */
function offlineops_render_cart_link(): string {
	$payload = offlineops_cart_payload();
	$cart_url = function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/' );
	$checkout = function_exists( 'wc_get_checkout_url' ) ? wc_get_checkout_url() : $cart_url;
	$shop_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );

	// On the cart and checkout pages a drawer is in the way rather than useful:
	// the page already is the cart. The link stays an ordinary link there.
	$standalone = ( function_exists( 'is_cart' ) && is_cart() )
		|| ( function_exists( 'is_checkout' ) && is_checkout() );

	wp_enqueue_style( 'offlineops-cart-link' );
	wp_enqueue_script_module( 'offlineops/cart-link' );

	// Shared with the view module; the runtime hands it over as `state`.
	//
	// Every key a directive binds to has to be here, not only the ones the
	// client writes: the directives below are processed on the server too, and
	// a key missing from state renders as empty.
	wp_interactivity_state( 'offlineops/cart', array(
		'count'      => $payload['count'],
		'total'      => $payload['total'],
		'items'      => $payload['items'],
		'empty'      => 0 === $payload['count'],
		'filled'     => $payload['count'] > 0,
		'open'       => false,
		'standalone' => $standalone,
		'label'      => sprintf(
			/* translators: %s: number of items. */
			__( 'سبد خرید، %s کالا', 'offlineops' ),
			number_format_i18n( $payload['count'] )
		),
		// Cookie authentication over REST only counts if the request carries
		// this. Without it WordPress runs wp_set_current_user( 0 ) and treats
		// a signed-in shopper as a guest — WooCommerce then hands back the
		// empty guest session and the header reads zero until the next page
		// load. Harmless for logged-out visitors, who are user 0 anyway.
		'nonce'      => wp_create_nonce( 'wp_rest' ),
		'route'      => esc_url_raw( rest_url( 'offlineops/v1/cart-summary' ) ),
		'itemRoute'  => esc_url_raw( rest_url( 'offlineops/v1/cart-item' ) ),
		'cartUrl'    => $cart_url,
	) );

	ob_start();
	?>
	<div
		class="oo-cartlink"
		data-wp-interactive="offlineops/cart"
		data-wp-init="callbacks.listen"
		data-wp-class--oo-cartlink--open="state.open"
	>
		<?php // An anchor, not a button: without JavaScript, or before the
		// module has run, this has to go somewhere. The action cancels the
		// navigation only once it can show the drawer instead. ?>
		<a
			class="oo-cartlink__link"
			href="<?php echo esc_url( $cart_url ); ?>"
			aria-haspopup="dialog"
			data-wp-bind--aria-expanded="state.open"
			data-wp-on--click="actions.toggle"
		>
			<span class="oo-cartlink__icon" aria-hidden="true">
				<svg viewBox="0 0 24 24" width="22" height="22" fill="none"
					stroke="currentColor" stroke-width="1.6"
					stroke-linecap="round" stroke-linejoin="round">
					<path d="M6 7h13l-1.2 8.4a2 2 0 0 1-2 1.6H9.2a2 2 0 0 1-2-1.6L6 7Z" />
					<path d="M6 7 5.2 4H3" />
					<circle cx="9.5" cy="20" r="1.2" />
					<circle cx="16.5" cy="20" r="1.2" />
				</svg>

				<?php // Inside the icon on purpose: the icon is the positioned
				// ancestor the badge is placed against. As a sibling it had
				// no positioned ancestor at all and anchored itself to the
				// top-left corner of the viewport. ?>
				<?php // The watch gives the badge a head start on shop pages:
				// WooCommerce updates its own cart store optimistically, so
				// the new number is readable before our request confirms it.
				// See callbacks.mirrorWoo. ?>
				<span class="oo-cartlink__badge"
					data-wp-text="state.count"
					data-wp-class--is-empty="state.empty"
					data-wp-watch="callbacks.mirrorWoo"></span>
			</span>

			<span class="oo-cartlink__total" data-wp-text="state.total"></span>
			<span class="screen-reader-text" data-wp-text="state.label"></span>
		</a>

		<?php // ---------- The drawer ---------- ?>
		<div class="oo-cart-drawer" data-wp-class--is-open="state.open">
			<?php // Decorative: Escape and the close button are the keyboard
			// routes out, so the scrim needs no role of its own. ?>
			<div class="oo-cart-drawer__scrim" data-wp-on--click="actions.close"></div>

			<aside
				class="oo-cart-drawer__panel"
				role="dialog"
				aria-modal="true"
				aria-label="<?php esc_attr_e( 'سبد خرید', 'offlineops' ); ?>"
				data-wp-bind--inert="!state.open"
				data-wp-on--keydown="actions.onKeydown"
			>
				<header class="oo-cart-drawer__head">
					<h2 class="oo-cart-drawer__title"><?php esc_html_e( 'سبد خرید', 'offlineops' ); ?></h2>
					<button
						type="button"
						class="oo-cart-drawer__close"
						aria-label="<?php esc_attr_e( 'بستن سبد خرید', 'offlineops' ); ?>"
						data-wp-on--click="actions.close"
					>
						<svg viewBox="0 0 24 24" width="20" height="20" fill="none" aria-hidden="true"
							stroke="currentColor" stroke-width="1.8" stroke-linecap="round">
							<path d="M6 6l12 12M18 6 6 18" />
						</svg>
					</button>
				</header>

				<p class="oo-cart-drawer__empty" data-wp-bind--hidden="state.filled">
					<?php esc_html_e( 'سبد خرید شما خالی است.', 'offlineops' ); ?>
					<a href="<?php echo esc_url( $shop_url ); ?>"><?php esc_html_e( 'دیدن محصولات', 'offlineops' ); ?></a>
				</p>

				<ul class="oo-cart-drawer__items" data-wp-bind--hidden="state.empty">
					<?php
					/*
					 * Written once and expanded twice: WordPress renders this
					 * template on the server from the state above, and the
					 * Interactivity runtime re-renders it from the same
					 * template when the cart changes. So the first open costs
					 * no request, and there is still only one copy of the
					 * markup to keep right.
					 */
					?>
					<template data-wp-each--line="state.items" data-wp-each-key="context.line.key">
						<li class="oo-cart-drawer__item" data-wp-class--is-busy="context.line.busy">
							<a class="oo-cart-drawer__thumb" data-wp-bind--href="context.line.url">
								<img
									width="72" height="72" loading="lazy" decoding="async"
									data-wp-bind--src="context.line.image"
									data-wp-bind--alt="context.line.alt"
								>
							</a>

							<div class="oo-cart-drawer__detail">
								<a class="oo-cart-drawer__name"
									data-wp-bind--href="context.line.url"
									data-wp-text="context.line.name"></a>

								<p class="oo-cart-drawer__meta"
									data-wp-bind--hidden="!context.line.meta"
									data-wp-text="context.line.meta"></p>

								<div class="oo-cart-drawer__stepper">
									<button type="button" class="oo-cart-drawer__step"
										aria-label="<?php esc_attr_e( 'کاهش تعداد', 'offlineops' ); ?>"
										data-wp-bind--disabled="context.line.busy"
										data-wp-on--click="actions.decrease">&minus;</button>

									<span class="oo-cart-drawer__qty" dir="ltr"
										data-wp-text="context.line.quantity"></span>

									<button type="button" class="oo-cart-drawer__step"
										aria-label="<?php esc_attr_e( 'افزایش تعداد', 'offlineops' ); ?>"
										data-wp-bind--disabled="context.line.busy"
										data-wp-on--click="actions.increase">+</button>

									<button type="button" class="oo-cart-drawer__remove"
										aria-label="<?php esc_attr_e( 'حذف از سبد خرید', 'offlineops' ); ?>"
										data-wp-bind--disabled="context.line.busy"
										data-wp-on--click="actions.remove">
										<?php esc_html_e( 'حذف', 'offlineops' ); ?>
									</button>
								</div>
							</div>

							<span class="oo-cart-drawer__price" data-wp-text="context.line.price"></span>
						</li>
					</template>
				</ul>

				<footer class="oo-cart-drawer__foot" data-wp-bind--hidden="state.empty">
					<div class="oo-cart-drawer__subtotal">
						<span><?php esc_html_e( 'جمع کل', 'offlineops' ); ?></span>
						<strong data-wp-text="state.total"></strong>
					</div>

					<a class="oo-cart-drawer__button is-secondary" href="<?php echo esc_url( $cart_url ); ?>">
						<?php esc_html_e( 'مشاهده سبد خرید', 'offlineops' ); ?>
					</a>
					<a class="oo-cart-drawer__button is-primary" href="<?php echo esc_url( $checkout ); ?>">
						<?php esc_html_e( 'تکمیل خرید', 'offlineops' ); ?>
					</a>
				</footer>
			</aside>
		</div>
	</div>
	<?php
	$html = (string) ob_get_clean();

	/*
	 * Nothing processes directives in what pre_render_block returns — only
	 * blocks that declare interactivity support get that, and this is standing
	 * in for one that does not. Verified by probe: a data-wp-bind added here
	 * reaches the browser unresolved. So run the processor on it, once, which
	 * is what fills the text nodes above and expands the item template.
	 */
	return function_exists( 'wp_interactivity_process_directives' )
		? wp_interactivity_process_directives( $html )
		: $html;
}

/**
 * Register the view module and its stylesheet.
 *
 * A script module rather than a classic script: it imports the Interactivity
 * runtime that WordPress already loads for the navigation block, so the
 * marginal cost here is the module itself.
 */
function offlineops_cart_link_assets(): void {
	wp_register_script_module(
		'offlineops/cart-link',
		OFFLINEOPS_URI . '/assets/js/cart-link.js',
		array( '@wordpress/interactivity' ),
		OFFLINEOPS_VERSION
	);

	wp_register_style(
		'offlineops-cart-link',
		OFFLINEOPS_URI . '/assets/css/cart-link.css',
		array(),
		OFFLINEOPS_VERSION
	);
}
add_action( 'init', 'offlineops_cart_link_assets' );
