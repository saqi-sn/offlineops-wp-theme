<?php
/** PHP product template routing and product-only assets. */
defined( 'ABSPATH' ) || exit;


add_action( 'wp_enqueue_scripts', function (): void {
	if ( ! is_product() || is_embed() ) {
		return;
	}

	// Woo skips these assets for block themes, even when the product uses PHP.
	if ( current_theme_supports( 'wc-product-gallery-slider' ) ) {
		wp_enqueue_script( 'wc-flexslider' );
	}
	if ( current_theme_supports( 'wc-product-gallery-zoom' ) ) {
		wp_enqueue_script( 'wc-zoom' );
	}
	if ( current_theme_supports( 'wc-product-gallery-lightbox' ) ) {
		wp_enqueue_script( 'wc-photoswipe-ui-default' );
		wp_enqueue_style( 'photoswipe-default-skin' );
		add_action( 'wp_footer', 'woocommerce_photoswipe' );
	}

	wp_enqueue_style( 'offlineops-single-product', OFFLINEOPS_URI . '/assets/css/single-product.css', array( 'offlineops-app' ), OFFLINEOPS_VERSION );
	wp_enqueue_script( 'offlineops-product-gallery', OFFLINEOPS_URI . '/assets/js/product-gallery.js', array( 'wc-single-product' ), OFFLINEOPS_VERSION, true );
	wp_localize_script( 'offlineops-product-gallery', 'offlineopsGallery', array(
		'prev'  => __( 'تصاویر قبلی', 'offlineops' ),
		'next'  => __( 'تصاویر بعدی', 'offlineops' ),
		'photo' => __( 'نمایش تصویر %d', 'offlineops' ),
		'page'  => __( 'صفحه %1$d از %2$d', 'offlineops' ),
	) );
} );

add_action( 'wp', function (): void {
	if ( is_product() && ! is_embed() ) {
		// Blocks in shared chrome or product descriptions must not unhook the classic form and tabs.
		add_filter( 'woocommerce_disable_compatibility_layer', '__return_true' );
		remove_action( 'woocommerce_after_single_product_summary', 'woocommerce_output_related_products', 20 );
		add_action( 'woocommerce_after_single_product_summary', 'offlineops_single_related_products', 20 );
	}
} );

function offlineops_single_related_products(): void {
	global $product;
	if ( ! $product instanceof WC_Product ) {
		return;
	}

	$related = array_filter( array_map( 'wc_get_product', wc_get_related_products( $product->get_id(), 12, $product->get_upsell_ids() ) ), 'wc_products_array_filter_visible' );
	if ( ! $related ) {
		return;
	}

	$original   = $product;
	$categories = (bool) offlineops_option( 'card_categories' );
	$rating     = offlineops_option( 'card_rating' ) && wc_review_ratings_enabled();
	$swatches   = (bool) offlineops_option( 'card_swatches' );
	?>
	<section class="oo-single-related" aria-labelledby="oo-related-heading">
		<h2 id="oo-related-heading"><?php esc_html_e( 'محصولات مرتبط', 'offlineops' ); ?></h2>
		<div class="oo-row">
			<ul class="wc-block-product-template">
				<?php foreach ( $related as $product ) : ?>
					<?php offlineops_render_product_card( $product, $categories, $rating, $swatches ); ?>
				<?php endforeach; ?>
			</ul>
		</div>
	</section>
	<?php
	$product = $original;
}
