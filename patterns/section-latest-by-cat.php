<?php
/**
 * Title: بخش — جدیدترین‌های یک دسته
 * Slug: offlineops/section-latest-by-cat
 * Inserter: no
 *
 * Shared body for the per-category sections. Caller sets $oo_cat_slug,
 * $oo_cat_heading and $oo_cat_sub before including. Category IDs are resolved
 * here rather than written into template markup, which would only be correct
 * on the database they were written against.
 */
$oo_slug    = $oo_cat_slug    ?? '';
$oo_heading = $oo_cat_heading ?? '';
$oo_sub     = $oo_cat_sub     ?? '';
$oo_term    = $oo_slug ? get_term_by( 'slug', $oo_slug, 'product_cat' ) : null;

// No category, no section — better than an empty heading over nothing.
if ( ! $oo_term || is_wp_error( $oo_term ) || ! $oo_term->count ) {
	return;
}
$oo_query = array(
	'perPage' => 12, 'pages' => 1, 'offset' => 0, 'postType' => 'product',
	'order' => 'desc', 'orderBy' => 'date', 'inherit' => false,
	'woocommerceStockStatus' => array( 'instock', 'onbackorder' ),
	'woocommerceAttributes'  => array(),
	'isProductCollectionBlock' => true,
	'taxQuery' => array( 'product_cat' => array( (int) $oo_term->term_id ) ),
);
?>
<!-- wp:group {"align":"full","style":{"spacing":{"padding":{"top":"var:preset|spacing|70","bottom":"var:preset|spacing|70"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull" style="padding-top:var(--wp--preset--spacing--70);padding-bottom:var(--wp--preset--spacing--70)">
<!-- wp:group {"align":"wide","style":{"spacing":{"margin":{"bottom":"var:preset|spacing|50"}}},"layout":{"type":"flex","justifyContent":"space-between","verticalAlignment":"bottom","flexWrap":"wrap"}} -->
<div class="wp-block-group alignwide" style="margin-bottom:var(--wp--preset--spacing--50)">
<!-- wp:group {"layout":{"type":"constrained"}} -->
<div class="wp-block-group">
<?php if ( '' !== $oo_heading ) : ?>
<!-- wp:heading {"fontSize":"2xl","className":"oo-reveal"} -->
<h2 class="wp-block-heading has-2xl-font-size oo-reveal"><?php echo esc_html( $oo_heading ); ?></h2>
<!-- /wp:heading -->
<?php endif; ?>
<?php if ( $oo_sub ) : ?>
<!-- wp:paragraph {"fontSize":"sm","textColor":"muted"} -->
<p class="has-muted-color has-text-color has-sm-font-size"><?php echo esc_html( $oo_sub ); ?></p>
<!-- /wp:paragraph -->
<?php endif; ?>
</div>
<!-- /wp:group -->
<!-- wp:buttons -->
<div class="wp-block-buttons">
<!-- wp:button {"className":"is-style-outline","fontSize":"xs"} -->
<div class="wp-block-button has-custom-font-size is-style-outline has-xs-font-size"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( get_term_link( $oo_term ) ); ?>">مشاهده همه</a></div>
<!-- /wp:button -->
</div>
<!-- /wp:buttons -->
</div>
<!-- /wp:group -->

<!-- wp:woocommerce/product-collection {"className":"oo-row","queryId":<?php echo (int) ( 10 + $oo_term->term_id ); ?>,"query":<?php echo wp_json_encode( $oo_query ); ?>,"tagName":"div","displayLayout":{"type":"flex","columns":4,"shrinkColumns":true},"align":"wide"} -->
<div class="wp-block-woocommerce-product-collection oo-row alignwide">
<!-- wp:woocommerce/product-template {"offlineopsCards":true} /-->
</div>
<!-- /wp:woocommerce/product-collection -->
</div>
<!-- /wp:group -->
