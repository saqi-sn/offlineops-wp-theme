<?php
/** PHP storefront cart; WooCommerce owns the form, notices and totals. */
defined( 'ABSPATH' ) || exit;

// Render chrome before wp_head() so the cart link can enqueue its assets.
$header = offlineops_render_header();
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link screen-reader-text" href="#oo-cart-main"><?php esc_html_e( 'Skip to content', 'offlineops' ); ?></a>
<?php echo $header; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by the chrome renderer. ?>
<main id="oo-cart-main" class="oo-chrome-inner" tabindex="-1">
	<h1 class="wp-block-post-title"><?php echo esc_html( get_the_title() ); ?></h1>
	<?php echo do_shortcode( '[woocommerce_cart]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WooCommerce cart markup. ?>
</main>
<?php echo offlineops_render_footer(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by the chrome renderer. ?>
<?php wp_footer(); ?>
</body>
</html>
