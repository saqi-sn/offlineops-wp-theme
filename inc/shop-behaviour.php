<?php
/**
 * Storefront behaviour: price display, checkout fields, cart drawer.
 *
 * @package OfflineOps
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* -------------------------------------------------------------------------
 * Variable products: show a starting price, not a range
 * ---------------------------------------------------------------------- */

/**
 * Replace "24,225,000 – 33,630,000" with "from 24,225,000".
 *
 * A range forces the shopper to parse two numbers before knowing whether a
 * product is in budget. The lower bound is the useful one on a listing.
 * Both filters are needed: Woo uses a different one once any variation is
 * on sale.
 */
function offlineops_variable_from_price( string $price, WC_Product $product ): string {
	if ( ! $product instanceof WC_Product_Variable ) {
		return $price;
	}
	$min = $product->get_variation_price( 'min', true );
	$max = $product->get_variation_price( 'max', true );

	// Every variation costs the same — a prefix would be noise.
	if ( '' === $min || $min === $max ) {
		return $price;
	}
	return sprintf(
		/* translators: %s: lowest variation price. */
		esc_html__( 'از %s', 'offlineops' ),
		wc_price( $min )
	);
}
add_filter( 'woocommerce_variable_price_html', 'offlineops_variable_from_price', 10, 2 );
add_filter( 'woocommerce_variable_sale_price_html', 'offlineops_variable_from_price', 10, 2 );

/* -------------------------------------------------------------------------
 * Checkout
 * ---------------------------------------------------------------------- */

/**
 * Checkout field adjustments.
 *
 * The country field is kept in the DOM and hidden with CSS rather than
 * unset. Woo's address JS — and Persian WooCommerce's province/city
 * cascade — read the selected country to decide which locale rules and
 * state list apply; removing the field takes that input away and the
 * dependent selects stop behaving. It is locked to IR below, so a hidden
 * field cannot be used to pick another country.
 *
 * Remove the optional company and second address lines from checkout only.
 *
 * Province is ordered before city, which is how an Iranian address is
 * given and the order the cascade fills them in.
 */
function offlineops_remove_country_field( array $fields ): array {
	unset(
		$fields['billing']['billing_address_2'],
		$fields['shipping']['shipping_address_2'],
		$fields['billing']['billing_company'],
		$fields['shipping']['shipping_company']
	);

	foreach ( array( 'billing', 'shipping' ) as $group ) {
		if ( isset( $fields[ $group ][ $group . '_country' ] ) ) {
			$fields[ $group ][ $group . '_country' ]['class'][] = 'oo-hidden-field';
		}

		// Province before city — the order an Iranian address is given, and
		// the order the dependent selects fill in.
		//
		// This has to be done with 'priority', not by reordering the array:
		// WC_Checkout::set_checkout_fields() runs a uasort over priority
		// immediately after this filter, so any key order set here is thrown
		// away. Changing the DOM order rather than using CSS keeps tab order
		// and screen-reader order matching what is on screen.
		if ( isset( $fields[ $group ][ $group . '_state' ] ) ) {
			$fields[ $group ][ $group . '_state' ]['priority'] = 70;
		}
		if ( isset( $fields[ $group ][ $group . '_city' ] ) ) {
			$fields[ $group ][ $group . '_city' ]['priority'] = 75;
		}
	}
	return $fields;
}
// Priority 9999: Persian WooCommerce rewrites classes and priorities on
// this same filter, and at 99 our changes were being overwritten.
add_filter( 'woocommerce_checkout_fields', 'offlineops_remove_country_field', 9999 );

/** Same for the address forms in My Account. */
function offlineops_remove_country_address_field( array $fields ): array {
	unset( $fields['address_2'] );
	return $fields;
}
add_filter( 'woocommerce_default_address_fields', 'offlineops_remove_country_address_field', 99 );

/**
 * Force IR server-side, since the field no longer arrives in the POST.
 * Without this, tax and shipping zones have no country to match on.
 */
function offlineops_force_country( $value, $key = '' ) {
	return 'IR';
}
add_filter( 'woocommerce_customer_default_country', 'offlineops_force_country' );
add_filter( 'default_checkout_billing_country', 'offlineops_force_country' );
add_filter( 'default_checkout_shipping_country', 'offlineops_force_country' );

/**
 * Keep the country out of formatted addresses, which would otherwise print
 * "ایران" on every order and email.
 */
function offlineops_address_format( array $formats ): array {
	$formats['IR'] = "{name}\n{company}\n{address_1}\n{state}\n{city}\n{postcode}";
	return $formats;
}
add_filter( 'woocommerce_localisation_address_formats', 'offlineops_address_format' );

/**
 * Does this request need WooCommerce storefront assets?
 *
 * Homepage product grids still use AJAX add-to-cart, but their block and
 * theme styles do not need the legacy PHP template stylesheets.
 */
function offlineops_is_shop_context( bool $include_front_page = true ): bool {
	if ( ! function_exists( 'is_woocommerce' ) ) {
		return false;
	}
	$shop = is_woocommerce()        // shop, product, product taxonomy
		|| is_cart()
		|| is_checkout()
		|| is_account_page()
		|| is_wc_endpoint_url()
		|| ( $include_front_page && is_front_page() )
		|| is_search();

	/**
	 * Force the shop assets onto a page that needs them, such as a custom
	 * homepage that uses classic WooCommerce shortcodes.
	 *
	 * @param bool $shop               Whether to keep WooCommerce assets for this request.
	 * @param bool $include_front_page Whether the front page qualifies on its own.
	 */
	return (bool) apply_filters( 'offlineops_is_shop_context', $shop, $include_front_page );
}

/* -------------------------------------------------------------------------
 * Cart drawer
 * ---------------------------------------------------------------------- */

/**
 * Enable AJAX add-to-cart on single product pages.
 *
 * Woo only AJAXes the archive buttons; a single product page does a full form
 * POST and reload, which cannot open a drawer. The script posts the same form
 * to Woo's own wc-ajax endpoint instead, so variations, quantity and
 * validation all behave exactly as they would on submit.
 */
function offlineops_cart_drawer_assets(): void {
	if ( is_admin() ) {
		return;
	}
	// Only where an add-to-cart button can actually appear. This script, and
	// the jQuery it depends on, were loading on every page including ones
	// with no products on them at all. Where it is absent, adding to the cart
	// still works through Woo's own handler; the drawer just does not slide
	// open. Use the offlineops_is_shop_context filter for a page this misses.
	if ( ! offlineops_is_shop_context() ) {
		return;
	}
	wp_enqueue_script(
		'offlineops-cart-drawer',
		OFFLINEOPS_URI . '/assets/js/cart-drawer.js',
		array( 'jquery' ),
		OFFLINEOPS_VERSION,
		true
	);
	wp_localize_script( 'offlineops-cart-drawer', 'offlineopsCart', array(
		'ajaxUrl' => WC_AJAX::get_endpoint( 'add_to_cart' ),
		'i18n'    => array(
			'adding' => __( 'در حال افزودن…', 'offlineops' ),
			'failed' => __( 'افزودن به سبد ناموفق بود.', 'offlineops' ),
		),
	) );
}
add_action( 'wp_enqueue_scripts', 'offlineops_cart_drawer_assets', 20 );

/**
 * Load the classic-shop stylesheet only where Woo renders legacy templates.
 *
 * Account, checkout and order pages are PHP templates outside the block
 * system, so theme.json cannot reach them and they need real CSS.
 */
function offlineops_classic_shop_css(): void {
	if ( ! function_exists( 'is_woocommerce' ) ) {
		return;
	}
	if ( ! is_account_page() && ! is_checkout() && ! is_cart() && ! is_wc_endpoint_url() ) {
		return;
	}
	wp_enqueue_style(
		'offlineops-woo-classic',
		OFFLINEOPS_URI . '/assets/css/woo-classic.css',
		array( 'offlineops-app' ),
		OFFLINEOPS_VERSION
	);
}
add_action( 'wp_enqueue_scripts', 'offlineops_classic_shop_css', 25 );

// Match WooCommerce's configured page ID, not its slug. Run after block
// template resolution so saved Site Editor templates cannot replace the cart.
add_filter( 'template_include', static function ( string $template ): string {
	$cart_id = wc_get_page_id( 'cart' );
		if ( $cart_id <= 0 || ! is_page( $cart_id ) || is_embed() || ! is_cart() ) {
		return $template;
	}
	return locate_template( 'templates/page-cart.php' ) ?: $template;
}, 99 );

/** Set the batch size on the archive query that WooCommerce actually paginates. */
function offlineops_category_page_size( WP_Query $query ): void {
	if ( $query->is_main_query() && $query->is_tax( 'product_cat' ) ) {
		$size = offlineops_setting_number( offlineops_option( 'category_page_size' ), 1, 48 );
		$query->set( 'posts_per_page', '' === $size ? 4 : (int) $size );
	}
}
add_action( 'woocommerce_product_query', 'offlineops_category_page_size' );

/** Keep Woo's next URL intact so filters, sorting and pretty permalinks still work. */
function offlineops_catalog_load_more( string $html, array $block, WP_Block $instance ): string {
	$query = $instance->context['query'] ?? array();
	if ( ! ( is_shop() || is_product_category() ) || empty( $query['inherit'] ) || empty( $query['isProductCollectionBlock'] ) ) {
		return $html;
	}
	$tags = new WP_HTML_Tag_Processor( $html );
	$next = $tags->next_tag( array( 'tag_name' => 'A', 'class_name' => 'wp-block-query-pagination-next' ) ) ? $tags->get_attribute( 'href' ) : '';

	if ( $next ) {
		wp_enqueue_script( 'offlineops-category-more', OFFLINEOPS_URI . '/assets/js/category-more.js', array(), OFFLINEOPS_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
	}
	return sprintf(
		'<div class="oo-category-more">%s<p class="screen-reader-text" role="status" data-loaded="%s" data-finished="%s" data-error="%s"></p></div>',
		$next ? sprintf( '<a class="oo-category-more__link wp-element-button" href="%s">%s</a>', esc_url( $next ), esc_html__( 'نمایش محصولات بیشتر', 'offlineops' ) ) : '',
		esc_attr__( 'محصولات بیشتری نمایش داده شد.', 'offlineops' ),
		esc_attr__( 'همه محصولات نمایش داده شد.', 'offlineops' ),
		esc_attr__( 'بارگذاری انجام نشد. دوباره تلاش کنید.', 'offlineops' )
	);
}
add_filter( 'render_block_core/query-pagination', 'offlineops_catalog_load_more', 10, 3 );

/* -------------------------------------------------------------------------
 * Labels and header behaviour
 * ---------------------------------------------------------------------- */

/**
 * Sale badge.
 *
 * Dropped entirely on the single product page: the price there already
 * shows the original struck through next to the new one, so the badge
 * repeats what is directly below it and only crowds the gallery.
 *
 * Elsewhere the wording is unified to فروش ویژه — Woo's default says
 * تخفیف, which did not match the archive badges. Archives are block-based
 * and use woocommerce/product-sale-badge, so they do not pass through this
 * filter at all; this covers any legacy loop that still does.
 */
function offlineops_sale_flash( string $html, $post = null, $product = null ): string {
	if ( function_exists( 'is_product' ) && is_product() ) {
		return '';
	}
	return '<span class="onsale">' . esc_html__( 'فروش ویژه', 'offlineops' ) . '</span>';
}
add_filter( 'woocommerce_sale_flash', 'offlineops_sale_flash', 10, 3 );



/**
 * Province before city, set where Woo actually sorts address fields.
 *
 * WC_Countries::get_address_fields() applies woocommerce_{type}_fields and
 * sorts by priority there; WC_Checkout then sorts again after
 * woocommerce_checkout_fields. Setting it in both places means the order
 * holds whichever path builds the form — checkout, or the address editor
 * in My Account, which never goes through the checkout filter at all.
 */
function offlineops_address_field_order( array $fields ): array {
	// Province, then city, then street, then postcode — the order an
	// Iranian address is given, and the order the dependent selects fill in.
	$order = array(
		'state'    => 60,
		'city'     => 65,
		'address_1' => 70,
		'address_2' => 72,
		'postcode' => 75,
	);

	foreach ( $order as $key => $priority ) {
		// Match whichever key shape this filter hands us: the address-field
		// filters use bare keys, the checkout filter prefixes them.
		foreach ( array( $key, 'billing_' . $key, 'shipping_' . $key ) as $candidate ) {
			if ( isset( $fields[ $candidate ] ) ) {
				$fields[ $candidate ]['priority'] = $priority;
			}
		}
	}
	return $fields;
}
add_filter( 'woocommerce_billing_fields', 'offlineops_address_field_order', 9999 );
add_filter( 'woocommerce_shipping_fields', 'offlineops_address_field_order', 9999 );
add_filter( 'woocommerce_default_address_fields', 'offlineops_address_field_order', 9999 );
