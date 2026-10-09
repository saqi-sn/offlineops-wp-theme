<?php
/**
 * Hirbod theme bootstrap.
 *
 * Design tokens live in theme.json. Client-editable values live in the
 * Store Settings options page (inc/options-page.php) and are injected as
 * CSS custom properties that override the theme.json presets.
 *
 * @package Hirbod
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'HIRBOD_VERSION', wp_get_theme()->get( 'Version' ) );
define( 'HIRBOD_DIR', get_template_directory() );
define( 'HIRBOD_URI', get_template_directory_uri() );

require_once HIRBOD_DIR . '/inc/options-page.php';
require_once HIRBOD_DIR . '/inc/css-variables.php';
require_once HIRBOD_DIR . '/inc/site-chrome.php';
require_once HIRBOD_DIR . '/inc/variation-swatches.php';
require_once HIRBOD_DIR . '/inc/shop-behaviour.php';
require_once HIRBOD_DIR . '/inc/blocks.php';

/**
 * Theme supports.
 *
 * Block themes get most supports implicitly; these are the ones that still
 * need declaring, plus the WooCommerce opt-ins.
 */
function hirbod_setup(): void {
	add_theme_support( 'wp-block-styles' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'editor-styles' );
	add_theme_support( 'html5', array(
		'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script',
	) );

	// WooCommerce. Declaring support stops Woo loading its own fallback templates.
	add_theme_support( 'woocommerce' );
	add_theme_support( 'wc-product-gallery-zoom' );
	add_theme_support( 'wc-product-gallery-lightbox' );
	add_theme_support( 'wc-product-gallery-slider' );

	add_editor_style( 'assets/css/editor.css' );

	load_theme_textdomain( 'hirbod', HIRBOD_DIR . '/languages' );
}
add_action( 'after_setup_theme', 'hirbod_setup' );

/**
 * Front-end assets.
 *
 * Kept deliberately small: theme.json carries the design system, so these
 * files only hold what tokens cannot express (animation, a few components).
 */
function hirbod_assets(): void {
	wp_enqueue_style(
		'hirbod-fonts',
		HIRBOD_URI . '/assets/css/fonts.css',
		array(),
		HIRBOD_VERSION
	);

	wp_enqueue_style(
		'hirbod-app',
		HIRBOD_URI . '/assets/css/app.css',
		array( 'hirbod-fonts' ),
		HIRBOD_VERSION
	);

	// Scroll reveal. Deferred, ~1KB, no-ops under prefers-reduced-motion.
	wp_enqueue_script(
		'hirbod-reveal',
		HIRBOD_URI . '/assets/js/reveal.js',
		array(),
		HIRBOD_VERSION,
		array( 'strategy' => 'defer', 'in_footer' => true )
	);
}
add_action( 'wp_enqueue_scripts', 'hirbod_assets' );

/**
 * Register the pattern category our section patterns group under.
 */
function hirbod_pattern_categories(): void {
	register_block_pattern_category( 'hirbod-sections', array(
		'label' => __( 'Hirbod sections', 'hirbod' ),
	) );
}
add_action( 'init', 'hirbod_pattern_categories' );

/**
 * Trim WooCommerce's admin noise so the client's dashboard stays legible.
 */
function hirbod_quiet_woo_admin(): void {
	remove_action( 'admin_notices', array( 'WC_Admin_Notices', 'output_custom_notices' ) );
}
add_action( 'admin_init', 'hirbod_quiet_woo_admin', 20 );

/**
 * Woo marks up its blocks for the default themes; this flag tells Woo to let
 * the active block theme own the product templates instead.
 */
add_filter( 'woocommerce_has_block_template', '__return_true' );

/**
 * Preload the variable font.
 *
 * font-display:swap means text paints in a fallback first; preloading starts
 * the fetch in the document head so that swap happens as early as possible.
 */
function hirbod_preload_font(): void {
	printf(
		'<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
		esc_url( HIRBOD_URI . '/assets/fonts/IRANYekanX-FaNum-VF.woff2' )
	);
}
add_action( 'wp_head', 'hirbod_preload_font', 1 );
