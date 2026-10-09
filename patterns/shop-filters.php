<?php
/**
 * Title: فیلترهای فروشگاه
 * Slug: hirbod/shop-filters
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
$hb_attrs = array();
foreach ( array( 'color', 'size' ) as $hb_slug ) {
	$hb_id = wc_attribute_taxonomy_id_by_name( $hb_slug );
	if ( ! $hb_id ) {
		continue;
	}
	$hb_tax                = wc_attribute_taxonomy_name( $hb_slug );
	$hb_obj                = wc_get_attribute( $hb_id );
	$hb_attrs[ $hb_slug ]  = array(
		'id'    => (int) $hb_id,
		'label' => $hb_obj ? $hb_obj->name : $hb_slug,
		'chips' => 'color' === $hb_slug,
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

<?php foreach ( $hb_attrs as $hb_a ) : ?>
<!-- wp:woocommerce/product-filter-attribute {"attributeId":<?php echo (int) $hb_a['id']; ?>,"showCounts":true,"hideEmpty":true} -->
<div class="wp-block-woocommerce-product-filter-attribute">
	<!-- wp:group {"metadata":{"name":"Header"},"style":{"spacing":{"blockGap":"0"}},"layout":{"type":"flex","flexWrap":"nowrap"}} -->
	<div class="wp-block-group">
		<!-- wp:heading {"level":3,"fontSize":"sm"} -->
		<h3 class="wp-block-heading has-sm-font-size"><?php echo esc_html( $hb_a['label'] ); ?></h3>
		<!-- /wp:heading -->
	</div>
	<!-- /wp:group -->
	<?php if ( $hb_a['chips'] ) : ?>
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
