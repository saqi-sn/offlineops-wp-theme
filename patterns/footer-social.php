<?php
/**
 * Title: Footer social
 * Slug: hirbod/footer-social
 * Inserter: no
 *
 * Only renders icons for networks the client has actually filled in.
 */
$hb_social = array(
	'instagram' => 'instagram',
	'telegram'  => 'telegram',
	'whatsapp'  => 'whatsapp',
	'linkedin'  => 'linkedin',
);
$hb_any = false;
foreach ( $hb_social as $hb_key => $hb_service ) {
	if ( hirbod_option( $hb_key ) ) {
		$hb_any = true;
		break;
	}
}
if ( ! $hb_any ) {
	return;
}
?>
<!-- wp:social-links {"iconColor":"contrast","iconColorValue":"var(--wp--preset--color--contrast)","className":"is-style-logos-only","layout":{"type":"flex"}} -->
<ul class="wp-block-social-links has-icon-color is-style-logos-only">
<?php foreach ( $hb_social as $hb_key => $hb_service ) : ?>
	<?php $hb_url = hirbod_option( $hb_key ); ?>
	<?php if ( $hb_url ) : ?>
		<!-- wp:social-link {"url":"<?php echo esc_url( $hb_url ); ?>","service":"<?php echo esc_attr( $hb_service ); ?>"} /-->
	<?php endif; ?>
<?php endforeach; ?>
</ul>
<!-- /wp:social-links -->
