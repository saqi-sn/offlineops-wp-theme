<?php
/**
 * Title: کارت محصول
 * Slug: offlineops/product-card
 * Inserter: no
 *
 * The product card, in one place. It was six near-identical copies across
 * templates/ and patterns/ before, which is why the earlier redesigns kept
 * drifting apart between the shop and the home page.
 *
 * This must sit inside woocommerce/product-template: every block here reads
 * postId from its context. That context survives the pattern boundary only
 * because inc/pattern-context.php flattens wp:pattern into the template before
 * render — without it each block renders context-blind and the card collapses
 * to nothing. See trap 8 in docs/HANDOFF-design-fixes.md.
 *
 * Deliberately no wishlist, compare or quick view: three more things to style,
 * explain and support, none of which sell furniture.
 */
?>
<!-- wp:woocommerce/product-image {"showSaleBadge":false,"isDescendentOfQueryLoop":true,"imageSizing":"thumbnail","className":"oo-card__media"} -->
<!-- wp:woocommerce/product-sale-badge {"isDescendentOfQueryLoop":true} /-->
<!-- /wp:woocommerce/product-image -->

<!-- wp:group {"className":"oo-card__body","style":{"spacing":{"blockGap":"var:preset|spacing|20"}},"layout":{"type":"default"}} -->
<div class="wp-block-group oo-card__body">
<!-- wp:group {"className":"oo-card__head","style":{"spacing":{"blockGap":"var:preset|spacing|30"}},"layout":{"type":"flex","flexWrap":"nowrap","justifyContent":"space-between","verticalAlignment":"top"}} -->
<div class="wp-block-group oo-card__head">
<!-- wp:post-title {"level":3,"isLink":true,"fontSize":"sm","style":{"typography":{"fontWeight":"700","lineHeight":"1.5"},"spacing":{"margin":{"top":"0","bottom":"0"}}},"__woocommerceNamespace":"woocommerce/product-collection/product-title"} /-->
<!-- wp:woocommerce/product-rating {"isDescendentOfQueryLoop":true,"fontSize":"xs"} /-->
</div>
<!-- /wp:group -->

<!-- wp:post-terms {"term":"product_cat","separator":"، ","className":"oo-card__cat","fontSize":"xs","textColor":"muted"} /-->

<!-- wp:group {"className":"oo-card__foot","style":{"spacing":{"blockGap":"var:preset|spacing|20"}},"layout":{"type":"flex","flexWrap":"wrap","justifyContent":"space-between","verticalAlignment":"center"}} -->
<div class="wp-block-group oo-card__foot">
<!-- wp:woocommerce/product-price {"isDescendentOfQueryLoop":true,"fontSize":"sm","style":{"typography":{"fontWeight":"700"}}} /-->
<!-- wp:offlineops/product-swatches /-->
</div>
<!-- /wp:group -->

</div>
<!-- /wp:group -->

<!-- wp:woocommerce/product-button {"isDescendentOfQueryLoop":true,"fontSize":"xs","className":"oo-card__cta"} /-->
