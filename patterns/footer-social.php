<?php
/**
 * Title: Footer social
 * Slug: offlineops/footer-social
 * Inserter: no
 *
 * Only renders icons for networks the client has actually filled in.
 */
$oo_social = array(
	'instagram' => 'instagram',
	'telegram'  => 'telegram',
	'whatsapp'  => 'whatsapp',
	'linkedin'  => 'linkedin',
);
$oo_any = false;
foreach ( $oo_social as $oo_key => $oo_service ) {
	if ( offlineops_option( $oo_key ) ) {
		$oo_any = true;
		break;
	}
}
if ( ! $oo_any ) {
	return;
}
?>
<!-- wp:social-links {"iconColor":"contrast","iconColorValue":"var(--wp--preset--color--contrast)","className":"is-style-logos-only","layout":{"type":"flex"}} -->
<ul class="wp-block-social-links has-icon-color is-style-logos-only">
<?php foreach ( $oo_social as $oo_key => $oo_service ) : ?>
	<?php $oo_url = offlineops_option( $oo_key ); ?>
	<?php if ( $oo_url ) : ?>
		<!-- wp:social-link {"url":"<?php echo esc_url( $oo_url ); ?>","service":"<?php echo esc_attr( $oo_service ); ?>"} /-->
	<?php endif; ?>
<?php endforeach; ?>
</ul>
<!-- /wp:social-links -->
