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
 * Drop the country field.
 *
 * The store ships within Iran only, so asking is friction. The field is
 * removed rather than hidden with CSS, so it cannot be submitted with
 * another value, and the country is forced server-side below.
 */
function hirbod_remove_country_field( array $fields ): array {
	unset(
		$fields['billing']['billing_country'],
		$fields['shipping']['shipping_country'],
		// Second address line: almost never used here, and an optional field
		// still costs the shopper a decision on every checkout.
		$fields['billing']['billing_address_2'],
		$fields['shipping']['shipping_address_2']
	);
	return $fields;
}
add_filter( 'woocommerce_checkout_fields', 'hirbod_remove_country_field', 99 );

/** Same for the address forms in My Account. */
function hirbod_remove_country_address_field( array $fields ): array {
	unset( $fields['country'], $fields['address_2'] );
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
 * Keep a cart control in the header on the cart and checkout pages.
 *
 * Woo's Mini Cart block returns nothing at all on those two pages (see
 * MiniCart::render), which makes the header visibly lose an item exactly
 * where shoppers are most likely to be checking it. Rather than fight the
 * block, substitute a static, non-interactive stand-in so the header keeps
 * its shape and the control simply reads as unavailable.
 */
function hirbod_minicart_placeholder( string $content, array $block ): string {
	if ( 'woocommerce/mini-cart' !== ( $block['blockName'] ?? '' ) ) {
		return $content;
	}
	if ( '' !== trim( $content ) ) {
		return $content;
	}
	if ( ! function_exists( 'is_cart' ) || ( ! is_cart() && ! is_checkout() ) ) {
		return $content;
	}

	$count = function_exists( 'WC' ) && WC()->cart ? WC()->cart->get_cart_contents_count() : 0;
	$total = function_exists( 'WC' ) && WC()->cart ? WC()->cart->get_cart_subtotal() : '';

	return sprintf(
		'<div class="hb-minicart-static" aria-disabled="true" title="%1$s">
			<span class="hb-minicart-static__icon" aria-hidden="true"></span>
			<span class="hb-minicart-static__badge">%2$s</span>
			<span class="hb-minicart-static__total">%3$s</span>
			<span class="screen-reader-text">%1$s</span>
		</div>',
		esc_attr__( 'سبد خرید — هم‌اکنون در همین صفحه هستید', 'hirbod' ),
		esc_html( number_format_i18n( $count ) ),
		wp_kses_post( $total )
	);
}
add_filter( 'render_block', 'hirbod_minicart_placeholder', 10, 2 );
