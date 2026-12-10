<?php
/**
 * Title: بخش — محصولات منتخب
 * Slug: offlineops/section-product-showcase
 * Categories: offlineops-sections
 * Description: A heading plus a row of hand-picked or newest products.
 */
?>
<!-- wp:group {"align":"full","templateLock":"contentOnly","style":{"spacing":{"padding":{"top":"var:preset|spacing|70","bottom":"var:preset|spacing|70"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull" style="padding-top:var(--wp--preset--spacing--70);padding-bottom:var(--wp--preset--spacing--70)">
<!-- wp:heading {"textAlign":"center","fontSize":"2xl","className":"oo-reveal"} -->
<h2 class="wp-block-heading has-text-align-center has-2xl-font-size oo-reveal">محصولات منتخب</h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"align":"center","fontSize":"sm","textColor":"muted","className":"oo-reveal","style":{"spacing":{"margin":{"bottom":"var:preset|spacing|60"}}}} -->
<p class="has-text-align-center has-muted-color has-text-color has-sm-font-size oo-reveal" style="margin-bottom:var(--wp--preset--spacing--60)">گزیده‌ای از بهترین محصولات فروشگاه</p>
<!-- /wp:paragraph -->

<!-- wp:woocommerce/product-collection {"className":"oo-row","queryId":1,"query":{"perPage":12,"pages":1,"offset":0,"postType":"product","order":"desc","orderBy":"date","inherit":false,"woocommerceStockStatus":["instock","onbackorder"],"woocommerceAttributes":[],"isProductCollectionBlock":true,"taxQuery":{}},"tagName":"div","displayLayout":{"type":"flex","columns":4,"shrinkColumns":true},"align":"wide"} -->
<div class="wp-block-woocommerce-product-collection oo-row alignwide">
<!-- wp:woocommerce/product-template {"offlineopsCards":true} /-->
</div>
<!-- /wp:woocommerce/product-collection -->
</div>
<!-- /wp:group -->
