<?php
/**
 * Title: بخش — جدیدترین‌های یک دسته
 * Slug: hirbod/section-latest-by-cat
 * Inserter: no
 *
 * Shared body for the per-category sections. Caller sets $hb_cat_slug,
 * $hb_cat_heading and $hb_cat_sub before including. Category IDs are resolved
 * here rather than written into template markup, which would only be correct
 * on the database they were written against.
 */
$hb_slug    = $hb_cat_slug    ?? '';
$hb_heading = $hb_cat_heading ?? '';
$hb_sub     = $hb_cat_sub     ?? '';
$hb_term    = $hb_slug ? get_term_by( 'slug', $hb_slug, 'product_cat' ) : null;

// No category, no section — better than an empty heading over nothing.
if ( ! $hb_term || is_wp_error( $hb_term ) || ! $hb_term->count ) {
	return;
}
$hb_query = array(
	'perPage' => 4, 'pages' => 1, 'offset' => 0, 'postType' => 'product',
	'order' => 'desc', 'orderBy' => 'date', 'inherit' => false,
	'woocommerceStockStatus' => array( 'instock', 'onbackorder' ),
	'woocommerceAttributes'  => array(),
	'isProductCollectionBlock' => true,
	'taxQuery' => array( 'product_cat' => array( (int) $hb_term->term_id ) ),
);
?>
<!-- wp:group {"align":"full","style":{"spacing":{"padding":{"top":"var:preset|spacing|70","bottom":"var:preset|spacing|70"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull" style="padding-top:var(--wp--preset--spacing--70);padding-bottom:var(--wp--preset--spacing--70)">
<!-- wp:group {"align":"wide","style":{"spacing":{"margin":{"bottom":"var:preset|spacing|50"}}},"layout":{"type":"flex","justifyContent":"space-between","verticalAlignment":"bottom","flexWrap":"wrap"}} -->
<div class="wp-block-group alignwide" style="margin-bottom:var(--wp--preset--spacing--50)">
<!-- wp:group {"layout":{"type":"constrained"}} -->
<div class="wp-block-group">
<!-- wp:heading {"fontSize":"2xl","className":"hb-reveal"} -->
<h2 class="wp-block-heading has-2xl-font-size hb-reveal"><?php echo esc_html( $hb_heading ); ?></h2>
<!-- /wp:heading -->
<?php if ( $hb_sub ) : ?>
<!-- wp:paragraph {"fontSize":"sm","textColor":"muted"} -->
<p class="has-muted-color has-text-color has-sm-font-size"><?php echo esc_html( $hb_sub ); ?></p>
<!-- /wp:paragraph -->
<?php endif; ?>
</div>
<!-- /wp:group -->
<!-- wp:paragraph {"fontSize":"sm"} -->
<p class="has-sm-font-size"><a href="<?php echo esc_url( get_term_link( $hb_term ) ); ?>">مشاهده همه</a></p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->

<!-- wp:woocommerce/product-collection {"queryId":<?php echo (int) ( 10 + $hb_term->term_id ); ?>,"query":<?php echo wp_json_encode( $hb_query ); ?>,"tagName":"div","displayLayout":{"type":"flex","columns":4,"shrinkColumns":true},"align":"wide"} -->
<div class="wp-block-woocommerce-product-collection alignwide">
<!-- wp:woocommerce/product-template -->
<!-- wp:woocommerce/product-image {"showSaleBadge":false,"isDescendentOfQueryLoop":true,"style":{"border":{"radius":"8px"}}} -->
<!-- wp:woocommerce/product-sale-badge {"isDescendentOfQueryLoop":true,"align":"right"} /-->
<!-- /wp:woocommerce/product-image -->
<!-- wp:post-title {"level":3,"isLink":true,"fontSize":"sm","style":{"typography":{"fontWeight":"500","lineHeight":"1.6"},"spacing":{"margin":{"top":"var:preset|spacing|30"}}},"__woocommerceNamespace":"woocommerce/product-collection/product-title"} /-->
<!-- wp:woocommerce/product-price {"isDescendentOfQueryLoop":true,"fontSize":"sm","style":{"typography":{"fontWeight":"700"}}} /-->
<!-- /wp:woocommerce/product-template -->
</div>
<!-- /wp:woocommerce/product-collection -->
</div>
<!-- /wp:group -->
