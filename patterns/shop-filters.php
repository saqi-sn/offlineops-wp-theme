<?php
/**
 * Title: فیلترهای فروشگاه
 * Slug: offlineops/shop-filters
 * Inserter: no
 *
 * Woo's filter blocks are not self-closing: each needs a wrapper div, an
 * optional header group and an inner display block (checkbox-list, chips or
 * price-slider). Written self-closing they register but render nothing.
 * They also declare ancestor "woocommerce/product-filters", so they must sit
 * inside that block.
 *
 * attributeId is numeric and differs per install, so it is resolved here
 * rather than hardcoded into template markup.
 */
// Patterns are evaluated whenever a template is resolved — including by
// inc/pattern-context.php, which walks every template it is handed. Without
// this guard a site with WooCommerce switched off fatals before it can render
// anything at all.
if ( ! function_exists( 'wc_attribute_taxonomy_id_by_name' ) ) {
	return;
}

$oo_attrs = array();
foreach ( array( 'color', 'size' ) as $oo_slug ) {
	$oo_id = wc_attribute_taxonomy_id_by_name( $oo_slug );
	if ( ! $oo_id ) {
		continue;
	}
	$oo_tax                = wc_attribute_taxonomy_name( $oo_slug );
	$oo_obj                = wc_get_attribute( $oo_id );
	$oo_attrs[ $oo_slug ]  = array(
		'id'    => (int) $oo_id,
		'label' => $oo_obj ? $oo_obj->name : $oo_slug,
		'chips' => 'color' === $oo_slug,
	);
}
?>
<!-- wp:woocommerce/product-filter-price -->
<div class="wp-block-woocommerce-product-filter-price">
	<!-- wp:group {"metadata":{"name":"Header"},"style":{"spacing":{"blockGap":"0"}},"layout":{"type":"flex","flexWrap":"nowrap"}} -->
	<div class="wp-block-group">
		<!-- wp:heading {"level":3,"fontSize":"sm"} -->
		<h3 class="wp-block-heading has-sm-font-size">قیمت</h3>
		<!-- /wp:heading -->
	</div>
	<!-- /wp:group -->
	<!-- wp:woocommerce/product-filter-price-slider {"lock":{"remove":true}} -->
	<div class="wp-block-woocommerce-product-filter-price-slider"></div>
	<!-- /wp:woocommerce/product-filter-price-slider -->
</div>
<!-- /wp:woocommerce/product-filter-price -->

<?php foreach ( $oo_attrs as $oo_a ) : ?>
<!-- wp:woocommerce/product-filter-attribute {"attributeId":<?php echo (int) $oo_a['id']; ?>,"showCounts":true,"hideEmpty":true} -->
<div class="wp-block-woocommerce-product-filter-attribute">
	<!-- wp:group {"metadata":{"name":"Header"},"style":{"spacing":{"blockGap":"0"}},"layout":{"type":"flex","flexWrap":"nowrap"}} -->
	<div class="wp-block-group">
		<!-- wp:heading {"level":3,"fontSize":"sm"} -->
		<h3 class="wp-block-heading has-sm-font-size"><?php echo esc_html( $oo_a['label'] ); ?></h3>
		<!-- /wp:heading -->
	</div>
	<!-- /wp:group -->
	<?php if ( $oo_a['chips'] ) : ?>
	<!-- wp:woocommerce/product-filter-chips {"lock":{"remove":true}} -->
	<div class="wp-block-woocommerce-product-filter-chips wc-block-product-filter-chips"></div>
	<!-- /wp:woocommerce/product-filter-chips -->
	<?php else : ?>
	<!-- wp:woocommerce/product-filter-checkbox-list {"lock":{"remove":true}} -->
	<div class="wp-block-woocommerce-product-filter-checkbox-list wc-block-product-filter-checkbox-list"></div>
	<!-- /wp:woocommerce/product-filter-checkbox-list -->
	<?php endif; ?>
</div>
<!-- /wp:woocommerce/product-filter-attribute -->
<?php endforeach; ?>

<!-- wp:woocommerce/product-filter-status -->
<div class="wp-block-woocommerce-product-filter-status">
	<!-- wp:group {"metadata":{"name":"Header"},"style":{"spacing":{"blockGap":"0"}},"layout":{"type":"flex","flexWrap":"nowrap"}} -->
	<div class="wp-block-group">
		<!-- wp:heading {"level":3,"fontSize":"sm"} -->
		<h3 class="wp-block-heading has-sm-font-size">وضعیت</h3>
		<!-- /wp:heading -->
	</div>
	<!-- /wp:group -->
	<!-- wp:woocommerce/product-filter-checkbox-list {"lock":{"remove":true}} -->
	<div class="wp-block-woocommerce-product-filter-checkbox-list wc-block-product-filter-checkbox-list"></div>
	<!-- /wp:woocommerce/product-filter-checkbox-list -->
</div>
<!-- /wp:woocommerce/product-filter-status -->

<!-- wp:woocommerce/product-filter-active -->
<div class="wp-block-woocommerce-product-filter-active">
	<!-- wp:woocommerce/product-filter-removable-chips {"lock":{"remove":true}} -->
	<div class="wp-block-woocommerce-product-filter-removable-chips wc-block-product-filter-removable-chips"></div>
	<!-- /wp:woocommerce/product-filter-removable-chips -->
</div>
<!-- /wp:woocommerce/product-filter-active -->

<!-- wp:woocommerce/product-filter-clear-button /-->
