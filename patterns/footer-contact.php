<?php
/**
 * Title: Footer contact
 * Slug: offlineops/footer-contact
 * Inserter: no
 *
 * Reads Store Settings, so the client edits contact details in one place
 * rather than hunting through template parts.
 */
$oo_phone   = offlineops_option( 'phone' );
$oo_email   = offlineops_option( 'email' );
$oo_address = offlineops_option( 'address' );
?>
<!-- wp:group {"style":{"spacing":{"blockGap":"var:preset|spacing|20"}},"layout":{"type":"flex","orientation":"vertical"},"fontSize":"sm"} -->
<div class="wp-block-group has-sm-font-size">
<?php if ( $oo_address ) : ?>
	<!-- wp:paragraph {"textColor":"muted"} -->
	<p class="has-muted-color has-text-color"><?php echo nl2br( esc_html( $oo_address ) ); ?></p>
	<!-- /wp:paragraph -->
<?php endif; ?>
<?php if ( $oo_phone ) : ?>
	<!-- wp:paragraph -->
	<p><a href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', $oo_phone ) ); ?>"><?php echo esc_html( $oo_phone ); ?></a></p>
	<!-- /wp:paragraph -->
<?php endif; ?>
<?php if ( $oo_email ) : ?>
	<!-- wp:paragraph -->
	<p><a href="mailto:<?php echo esc_attr( $oo_email ); ?>"><?php echo esc_html( $oo_email ); ?></a></p>
	<!-- /wp:paragraph -->
<?php endif; ?>
</div>
<!-- /wp:group -->
