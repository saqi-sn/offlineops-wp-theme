<?php
/** PHP storefront product page; WooCommerce owns the product content hooks. */
defined( 'ABSPATH' ) || exit;

// Render chrome before wp_head() so the cart can enqueue its own assets.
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
<a class="skip-link screen-reader-text" href="#oo-product-main"><?php esc_html_e( 'Skip to content', 'offlineops' ); ?></a>
<?php echo $header; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by the chrome renderer. ?>
<main id="oo-product-main" class="oo-product-main woocommerce">
	<?php
	woocommerce_breadcrumb();
	while ( have_posts() ) {
		the_post();
		wc_get_template_part( 'content', 'single-product' );
	}
	?>
</main>
<?php echo offlineops_render_footer(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by the chrome renderer. ?>
<?php wp_footer(); ?>
</body>
</html>
