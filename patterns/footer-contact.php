<?php
/**
 * Title: Footer contact
 * Slug: hirbod/footer-contact
 * Inserter: no
 *
 * Reads Store Settings, so the client edits contact details in one place
 * rather than hunting through template parts.
 */
$hb_phone   = hirbod_option( 'phone' );
$hb_email   = hirbod_option( 'email' );
$hb_address = hirbod_option( 'address' );
?>
<!-- wp:group {"style":{"spacing":{"blockGap":"var:preset|spacing|20"}},"layout":{"type":"flex","orientation":"vertical"},"fontSize":"sm"} -->
<div class="wp-block-group has-sm-font-size">
<?php if ( $hb_address ) : ?>
	<!-- wp:paragraph {"textColor":"muted"} -->
	<p class="has-muted-color has-text-color"><?php echo nl2br( esc_html( $hb_address ) ); ?></p>
	<!-- /wp:paragraph -->
<?php endif; ?>
<?php if ( $hb_phone ) : ?>
	<!-- wp:paragraph -->
	<p><a href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', $hb_phone ) ); ?>"><?php echo esc_html( $hb_phone ); ?></a></p>
	<!-- /wp:paragraph -->
<?php endif; ?>
<?php if ( $hb_email ) : ?>
	<!-- wp:paragraph -->
	<p><a href="mailto:<?php echo esc_attr( $hb_email ); ?>"><?php echo esc_html( $hb_email ); ?></a></p>
	<!-- /wp:paragraph -->
<?php endif; ?>
</div>
<!-- /wp:group -->
