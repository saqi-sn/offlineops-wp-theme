<?php
/**
 * Title: Footer copyright
 * Slug: hirbod/footer-copyright
 * Inserter: no
 */
$hb_copy = hirbod_option( 'copyright' );
if ( ! $hb_copy ) {
	/* translators: %s: site name. */
	$hb_copy = sprintf( __( 'تمامی حقوق برای %s محفوظ است.', 'hirbod' ), get_bloginfo( 'name' ) );
}
?>
<!-- wp:paragraph {"align":"center","fontSize":"xs","textColor":"muted","style":{"spacing":{"margin":{"top":"var:preset|spacing|40"}}}} -->
<p class="has-text-align-center has-muted-color has-text-color has-xs-font-size" style="margin-top:var(--wp--preset--spacing--40)"><?php echo esc_html( $hb_copy ); ?></p>
<!-- /wp:paragraph -->
