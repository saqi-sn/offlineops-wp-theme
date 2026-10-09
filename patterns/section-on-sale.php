<?php
/**
 * Title: بخش — تخفیف‌ها
 * Slug: hirbod/section-on-sale
 * Categories: hirbod-sections
 * Description: Products currently on sale, pulled automatically.
 */
?>
<!-- wp:group {"align":"full","templateLock":"contentOnly","style":{"spacing":{"padding":{"top":"var:preset|spacing|70","bottom":"var:preset|spacing|70"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull" style="padding-top:var(--wp--preset--spacing--70);padding-bottom:var(--wp--preset--spacing--70)">
<!-- wp:heading {"textAlign":"center","fontSize":"2xl","className":"hb-reveal"} -->
<h2 class="wp-block-heading has-text-align-center has-2xl-font-size hb-reveal">تخفیف‌های ویژه</h2>
<!-- /wp:heading -->
<!-- wp:paragraph {"align":"center","fontSize":"sm","textColor":"muted","className":"hb-reveal","style":{"spacing":{"margin":{"bottom":"var:preset|spacing|60"}}}} -->
<p class="has-text-align-center has-muted-color has-text-color has-sm-font-size hb-reveal" style="margin-bottom:var(--wp--preset--spacing--60)">محصولاتی که هم‌اکنون با قیمت ویژه عرضه می‌شوند</p>
<!-- /wp:paragraph -->

<!-- wp:woocommerce/product-collection {"queryId":2,"query":{"perPage":4,"pages":1,"offset":0,"postType":"product","order":"desc","orderBy":"date","inherit":false,"woocommerceOnSale":true,"woocommerceStockStatus":["instock","onbackorder"],"woocommerceAttributes":[],"isProductCollectionBlock":true,"taxQuery":{}},"collection":"woocommerce/product-collection/on-sale","tagName":"div","displayLayout":{"type":"flex","columns":4,"shrinkColumns":true},"align":"wide"} -->
<div class="wp-block-woocommerce-product-collection alignwide">
<!-- wp:woocommerce/product-template -->
<!-- wp:woocommerce/product-image {"showSaleBadge":false,"isDescendentOfQueryLoop":true,"style":{"border":{"radius":"8px"}}} -->
<!-- wp:woocommerce/product-sale-badge {"isDescendentOfQueryLoop":true,"align":"right"} /-->
<!-- /wp:woocommerce/product-image -->
<!-- wp:post-title {"level":3,"isLink":true,"fontSize":"sm","style":{"typography":{"fontWeight":"500","lineHeight":"1.6"},"spacing":{"margin":{"top":"var:preset|spacing|30"}}},"__woocommerceNamespace":"woocommerce/product-collection/product-title"} /-->
<!-- wp:woocommerce/product-price {"isDescendentOfQueryLoop":true,"fontSize":"sm","style":{"typography":{"fontWeight":"700"}}} /-->
<!-- /wp:woocommerce/product-template -->
<!-- wp:woocommerce/product-collection-no-results -->
<!-- wp:paragraph {"align":"center","textColor":"muted"} -->
<p class="has-text-align-center has-muted-color has-text-color">در حال حاضر محصول تخفیف‌داری موجود نیست.</p>
<!-- /wp:paragraph -->
<!-- /wp:woocommerce/product-collection-no-results -->
</div>
<!-- /wp:woocommerce/product-collection -->
</div>
<!-- /wp:group -->
