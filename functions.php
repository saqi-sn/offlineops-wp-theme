<?php
/**
 * OfflineOps theme bootstrap.
 *
 * Design tokens live in theme.json. Client-editable values live in the
 * Store Settings options page (inc/options-page.php) and are injected as
 * CSS custom properties that override the theme.json presets.
 *
 * @package OfflineOps
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'OFFLINEOPS_VERSION', wp_get_theme( get_template() )->get( 'Version' ) );
define( 'OFFLINEOPS_DIR', get_template_directory() );
define( 'OFFLINEOPS_URI', get_template_directory_uri() );

/**
 * Is WooCommerce actually running?
 *
 * Plugins are loaded before a theme's functions.php, so this is already
 * settled by the time anything below asks. Everything that touches a wc_*
 * function or a WC_* class has to go through this check: a theme that fatals
 * when its plugin is missing takes the whole admin down, including the screen
 * that would have offered to install it.
 */
function offlineops_woo_active(): bool {
	return class_exists( 'WooCommerce' );
}

require_once OFFLINEOPS_DIR . '/inc/theme-updates.php';
require_once OFFLINEOPS_DIR . '/inc/options-page.php';
require_once OFFLINEOPS_DIR . '/inc/css-variables.php';
require_once OFFLINEOPS_DIR . '/inc/site-chrome.php';
require_once OFFLINEOPS_DIR . '/inc/blocks.php';
require_once OFFLINEOPS_DIR . '/inc/page-blocks.php';
require_once OFFLINEOPS_DIR . '/inc/performance.php';
require_once OFFLINEOPS_DIR . '/inc/cart-link.php';
require_once OFFLINEOPS_DIR . '/inc/pattern-context.php';
require_once OFFLINEOPS_DIR . '/inc/contact-form.php';

// Shop behaviour and the variation swatches are WooCommerce from top to
// bottom — every function in them calls into it. Not loading them at all is
// cleaner than scattering guards through both files.
if ( offlineops_woo_active() ) {
	require_once OFFLINEOPS_DIR . '/inc/variation-swatches.php';
	require_once OFFLINEOPS_DIR . '/inc/product-cards.php';
	require_once OFFLINEOPS_DIR . '/inc/shop-behaviour.php';
	require_once OFFLINEOPS_DIR . '/inc/single-product.php';
}

// Admin-only tooling. Loaded there and nowhere else, so none of it is parsed
// on a front-end request.
if ( is_admin() ) {
	require_once OFFLINEOPS_DIR . '/inc/demo-content.php';
	require_once OFFLINEOPS_DIR . '/inc/required-plugins.php';
}

/**
 * Theme supports.
 *
 * Block themes get most supports implicitly; these are the ones that still
 * need declaring, plus the WooCommerce opt-ins.
 */
function offlineops_setup(): void {
	add_theme_support( 'wp-block-styles' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'editor-styles' );
	add_theme_support( 'menus' );
	add_theme_support( 'html5', array(
		'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script',
	) );

	// WooCommerce. Declaring support stops Woo loading its own fallback templates.
	add_theme_support( 'woocommerce' );
	add_theme_support( 'wc-product-gallery-zoom' );
	add_theme_support( 'wc-product-gallery-lightbox' );
	add_theme_support( 'wc-product-gallery-slider' );

	add_editor_style( array( 'assets/css/app.css', 'assets/css/editor.css' ) );

	load_theme_textdomain( 'offlineops', OFFLINEOPS_DIR . '/languages' );
}
add_action( 'after_setup_theme', 'offlineops_setup' );

// WordPress normally picks front-page.html before checking the Page's template.
// Keep that fallback for unseeded sites, but use the assigned storefront layout at /.
add_filter( 'frontpage_template_hierarchy', function ( array $templates ): array {
	return is_page() && 'page-storefront' === get_page_template_slug()
		? array( 'page-storefront' )
		: $templates;
} );

/**
 * Front-end assets.
 *
 * Kept deliberately small: theme.json carries the design system, so these
 * files only hold what tokens cannot express (animation, a few components).
 */
function offlineops_assets(): void {
	wp_enqueue_style(
		'offlineops-fonts',
		OFFLINEOPS_URI . '/assets/css/fonts.css',
		array(),
		OFFLINEOPS_VERSION
	);

	wp_enqueue_style(
		'offlineops-app',
		OFFLINEOPS_URI . '/assets/css/app.css',
		array( 'offlineops-fonts' ),
		OFFLINEOPS_VERSION
	);

	wp_enqueue_script( 'offlineops-header-menu', OFFLINEOPS_URI . '/assets/js/header-menu.js', array(), OFFLINEOPS_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
	if ( offlineops_woo_active() ) {
		wp_enqueue_script( 'offlineops-product-search', OFFLINEOPS_URI . '/assets/js/product-search.js', array(), OFFLINEOPS_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
	}

	// Scroll reveal. Deferred, ~1KB, no-ops under prefers-reduced-motion.
	wp_enqueue_script(
		'offlineops-reveal',
		OFFLINEOPS_URI . '/assets/js/reveal.js',
		array(),
		OFFLINEOPS_VERSION,
		array( 'strategy' => 'defer', 'in_footer' => true )
	);

	// Arrows for the horizontal product and category rows. They scroll natively
	// without this; it only adds buttons for people on a mouse.
	wp_enqueue_script(
		'offlineops-product-row',
		OFFLINEOPS_URI . '/assets/js/product-row.js',
		array(),
		OFFLINEOPS_VERSION,
		array( 'strategy' => 'defer', 'in_footer' => true )
	);
}
add_action( 'wp_enqueue_scripts', 'offlineops_assets' );

/**
 * Register the pattern category our section patterns group under.
 */
function offlineops_pattern_categories(): void {
	register_block_pattern_category( 'offlineops-sections', array(
		'label' => __( 'OfflineOps sections', 'offlineops' ),
	) );
}
add_action( 'init', 'offlineops_pattern_categories' );

/**
 * Trim WooCommerce's admin noise so the client's dashboard stays legible.
 */
function offlineops_quiet_woo_admin(): void {
	remove_action( 'admin_notices', array( 'WC_Admin_Notices', 'output_custom_notices' ) );
}
add_action( 'admin_init', 'offlineops_quiet_woo_admin', 20 );

/**
 * Keep the block archives, but let Woo load the PHP product detail template
 * even if a Single Product customization is still saved in the Site Editor.
 */
add_filter( 'woocommerce_has_block_template', static function ( bool $has_template, string $name ): bool {
	return 'single-product' !== $name;
}, 10, 2 );

/**
 * Preload the variable font.
 *
 * font-display:swap means text paints in a fallback first; preloading starts
 * the fetch in the document head so that swap happens as early as possible.
 */
function offlineops_preload_font(): void {
	printf(
		'<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
		esc_url( OFFLINEOPS_URI . '/assets/fonts/IRANYekanX-FaNum-VF.woff2' )
	);
}
add_action( 'wp_head', 'offlineops_preload_font', 1 );
