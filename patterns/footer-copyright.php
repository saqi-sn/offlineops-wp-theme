<?php
/**
 * Title: Footer copyright
 * Slug: offlineops/footer-copyright
 * Inserter: no
 */
$oo_copy = offlineops_option( 'copyright' );
if ( ! $oo_copy ) {
	/* translators: %s: site name. */
	$oo_copy = sprintf( __( 'تمامی حقوق برای %s محفوظ است.', 'offlineops' ), get_bloginfo( 'name' ) );
}
?>
<!-- wp:paragraph {"align":"center","fontSize":"xs","textColor":"muted","style":{"spacing":{"margin":{"top":"var:preset|spacing|40"}}}} -->
<p class="has-text-align-center has-muted-color has-text-color has-xs-font-size" style="margin-top:var(--wp--preset--spacing--40)"><?php echo esc_html( $oo_copy ); ?></p>
<!-- /wp:paragraph -->
