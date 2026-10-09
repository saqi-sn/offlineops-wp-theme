<?php
/**
 * Storefront behaviour: price display, checkout fields, cart drawer.
 *
 * @package Hirbod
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
function hirbod_variable_from_price( string $price, WC_Product $product ): string {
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
		esc_html__( 'از %s', 'hirbod' ),
		wc_price( $min )
	);
}
add_filter( 'woocommerce_variable_price_html', 'hirbod_variable_from_price', 10, 2 );
add_filter( 'woocommerce_variable_sale_price_html', 'hirbod_variable_from_price', 10, 2 );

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
 * Address line 2 is still removed outright: nothing depends on it, and an
 * optional field costs the shopper a decision on every order.
 *
 * Province is ordered before city, which is how an Iranian address is
 * given and the order the cascade fills them in.
 */
function hirbod_remove_country_field( array $fields ): array {
	unset(
		$fields['billing']['billing_address_2'],
		$fields['shipping']['shipping_address_2']
	);

	foreach ( array( 'billing', 'shipping' ) as $group ) {
		if ( isset( $fields[ $group ][ $group . '_country' ] ) ) {
			$fields[ $group ][ $group . '_country' ]['class'][] = 'hb-hidden-field';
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
add_filter( 'woocommerce_checkout_fields', 'hirbod_remove_country_field', 9999 );

/** Same for the address forms in My Account. */
function hirbod_remove_country_address_field( array $fields ): array {
	unset( $fields['address_2'] );
	return $fields;
}
add_filter( 'woocommerce_default_address_fields', 'hirbod_remove_country_address_field', 99 );

/**
 * Force IR server-side, since the field no longer arrives in the POST.
 * Without this, tax and shipping zones have no country to match on.
 */
function hirbod_force_country( $value, $key = '' ) {
	return 'IR';
}
add_filter( 'woocommerce_customer_default_country', 'hirbod_force_country' );
add_filter( 'default_checkout_billing_country', 'hirbod_force_country' );
add_filter( 'default_checkout_shipping_country', 'hirbod_force_country' );

/**
 * Keep the country out of formatted addresses, which would otherwise print
 * "ایران" on every order and email.
 */
function hirbod_address_format( array $formats ): array {
	$formats['IR'] = "{name}\n{company}\n{address_1}\n{state}\n{city}\n{postcode}";
	return $formats;
}
add_filter( 'woocommerce_localisation_address_formats', 'hirbod_address_format' );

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
function hirbod_cart_drawer_assets(): void {
	if ( is_admin() ) {
		return;
	}
	wp_enqueue_script(
		'hirbod-cart-drawer',
		HIRBOD_URI . '/assets/js/cart-drawer.js',
		array( 'jquery' ),
		HIRBOD_VERSION,
		true
	);
	wp_localize_script( 'hirbod-cart-drawer', 'hirbodCart', array(
		'ajaxUrl' => WC_AJAX::get_endpoint( 'add_to_cart' ),
		'i18n'    => array(
			'adding' => __( 'در حال افزودن…', 'hirbod' ),
			'failed' => __( 'افزودن به سبد ناموفق بود.', 'hirbod' ),
		),
	) );
}
add_action( 'wp_enqueue_scripts', 'hirbod_cart_drawer_assets', 20 );

/**
 * Load the classic-shop stylesheet only where Woo renders legacy templates.
 *
 * Account, checkout and order pages are PHP templates outside the block
 * system, so theme.json cannot reach them and they need real CSS.
 */
function hirbod_classic_shop_css(): void {
	if ( ! function_exists( 'is_woocommerce' ) ) {
		return;
	}
	if ( ! is_account_page() && ! is_checkout() && ! is_cart() && ! is_wc_endpoint_url() ) {
		return;
	}
	wp_enqueue_style(
		'hirbod-woo-classic',
		HIRBOD_URI . '/assets/css/woo-classic.css',
		array( 'hirbod-app' ),
		HIRBOD_VERSION
	);
}
add_action( 'wp_enqueue_scripts', 'hirbod_classic_shop_css', 25 );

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
function hirbod_sale_flash( string $html, $post = null, $product = null ): string {
	if ( function_exists( 'is_product' ) && is_product() ) {
		return '';
	}
	return '<span class="onsale">' . esc_html__( 'فروش ویژه', 'hirbod' ) . '</span>';
}
add_filter( 'woocommerce_sale_flash', 'hirbod_sale_flash', 10, 3 );



/**
 * Province before city, set where Woo actually sorts address fields.
 *
 * WC_Countries::get_address_fields() applies woocommerce_{type}_fields and
 * sorts by priority there; WC_Checkout then sorts again after
 * woocommerce_checkout_fields. Setting it in both places means the order
 * holds whichever path builds the form — checkout, or the address editor
 * in My Account, which never goes through the checkout filter at all.
 */
function hirbod_address_field_order( array $fields ): array {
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
add_filter( 'woocommerce_billing_fields', 'hirbod_address_field_order', 9999 );
add_filter( 'woocommerce_shipping_fields', 'hirbod_address_field_order', 9999 );
add_filter( 'woocommerce_default_address_fields', 'hirbod_address_field_order', 9999 );
