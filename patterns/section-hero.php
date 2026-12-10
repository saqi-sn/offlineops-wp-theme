<?php
/**
 * Title: بخش — هیرو
 * Slug: offlineops/section-hero
 * Categories: offlineops-sections
 * Description: Full-width hero with heading, supporting line and a button.
 *
 * templateLock "contentOnly" lets the client edit the words and the image
 * but not delete the columns or restructure the section.
 */
?>
<!-- wp:cover {"dimRatio":40,"overlayColor":"contrast","minHeight":520,"templateLock":"contentOnly","align":"full","style":{"spacing":{"padding":{"top":"var:preset|spacing|70","bottom":"var:preset|spacing|70"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-cover alignfull" style="padding-top:var(--wp--preset--spacing--70);padding-bottom:var(--wp--preset--spacing--70);min-height:520px">
<span aria-hidden="true" class="wp-block-cover__background has-contrast-background-color has-background-dim-40 has-background-dim"></span>
<div class="wp-block-cover__inner-container">
<!-- wp:heading {"textAlign":"center","level":1,"textColor":"base","fontSize":"3xl","className":"oo-reveal"} -->
<h1 class="wp-block-heading has-text-align-center has-base-color has-text-color has-3xl-font-size oo-reveal">عنوان اصلی فروشگاه</h1>
<!-- /wp:heading -->

<!-- wp:paragraph {"align":"center","textColor":"base","fontSize":"lg","className":"oo-reveal","style":{"spacing":{"margin":{"top":"var:preset|spacing|30"}}}} -->
<p class="has-text-align-center has-base-color has-text-color has-lg-font-size oo-reveal" style="margin-top:var(--wp--preset--spacing--30)">یک جمله کوتاه درباره محصولات و ارزش فروشگاه شما.</p>
<!-- /wp:paragraph -->

<!-- wp:buttons {"layout":{"type":"flex","justifyContent":"center"},"style":{"spacing":{"margin":{"top":"var:preset|spacing|50"}}}} -->
<div class="wp-block-buttons" style="margin-top:var(--wp--preset--spacing--50)">
<!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button">مشاهده محصولات</a></div>
<!-- /wp:button -->
</div>
<!-- /wp:buttons -->
</div>
</div>
<!-- /wp:cover -->
