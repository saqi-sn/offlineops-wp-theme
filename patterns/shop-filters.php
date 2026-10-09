<?php
/**
 * Title: فیلترهای فروشگاه
 * Slug: hirbod/shop-filters
 * Inserter: no
 *
 * The attribute filter block needs a numeric attributeId, which differs per
 * install. Emitting the markup from PHP resolves it at render time, so the
 * template stays portable instead of carrying an ID that is only correct on
 * one database.
 */
$hb_color_id = wc_attribute_taxonomy_id_by_name( 'color' );
$hb_size_id  = wc_attribute_taxonomy_id_by_name( 'size' );
?>
<!-- wp:group {"className":"hb-filters__inner","style":{"spacing":{"blockGap":"var:preset|spacing|50"}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group hb-filters__inner">

<!-- wp:heading {"level":2,"fontSize":"sm","className":"hb-filters__title"} -->
<h2 class="wp-block-heading has-sm-font-size hb-filters__title">فیلترها</h2>
<!-- /wp:heading -->

<!-- wp:woocommerce/product-filter-price {"className":"hb-filter"} /-->

<?php if ( $hb_color_id ) : ?>
<!-- wp:woocommerce/product-filter-attribute {"attributeId":<?php echo (int) $hb_color_id; ?>,"displayStyle":"woocommerce/product-filter-chips","className":"hb-filter hb-filter--color"} /-->
<?php endif; ?>

<?php if ( $hb_size_id ) : ?>
<!-- wp:woocommerce/product-filter-attribute {"attributeId":<?php echo (int) $hb_size_id; ?>,"displayStyle":"woocommerce/product-filter-chips","className":"hb-filter hb-filter--size"} /-->
<?php endif; ?>

<!-- wp:woocommerce/product-filter-status {"className":"hb-filter"} /-->

<!-- wp:woocommerce/product-filter-active {"className":"hb-filter"} /-->
<!-- wp:woocommerce/product-filter-clear-button {"className":"hb-filter"} /-->
</div>
<!-- /wp:group -->
