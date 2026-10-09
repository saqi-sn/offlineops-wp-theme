<?php
/**
 * Things a block template part cannot express.
 *
 * Template parts are static HTML, so anything conditional on a Store Setting
 * (the announcement bar) or anything that has to reach core's own storage
 * (the logo) is wired up here instead.
 *
 * @package Hirbod
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Mirror the Store Settings logo into core's custom_logo theme mod.
 *
 * This lets the header template part use the stock wp:site-logo block, which
 * brings correct markup, srcset and accessibility for free, while the client
 * still sets the logo from the one page they were shown.
 */
function hirbod_sync_logo( $old_value, $value ): void {
	$id = isset( $value['logo'] ) ? absint( $value['logo'] ) : 0;
	if ( $id ) {
		set_theme_mod( 'custom_logo', $id );
	} else {
		remove_theme_mod( 'custom_logo' );
	}
}
add_action( 'update_option_' . HIRBOD_OPTION, 'hirbod_sync_logo', 10, 2 );

/**
 * Announcement bar.
 *
 * Rendered on wp_body_open rather than as a template part, because whether it
 * appears at all is a client setting and template parts cannot branch.
 */
function hirbod_announcement_bar(): void {
	if ( ! hirbod_option( 'announce_on' ) ) {
		return;
	}
	$text = trim( (string) hirbod_option( 'announce_text' ) );
	if ( '' === $text ) {
		return;
	}
	$url = (string) hirbod_option( 'announce_url' );

	echo '<div class="hb-announce">';
	if ( $url ) {
		printf( '<a href="%s">%s</a>', esc_url( $url ), esc_html( $text ) );
	} else {
		echo esc_html( $text );
	}
	echo '</div>';
}
add_action( 'wp_body_open', 'hirbod_announcement_bar' );

/**
 * Skip link, before anything else in the body.
 */
function hirbod_skip_link(): void {
	printf(
		'<a class="skip-link screen-reader-text" href="#wp--skip-link--target">%s</a>',
		esc_html__( 'Skip to content', 'hirbod' )
	);
}
add_action( 'wp_body_open', 'hirbod_skip_link', 1 );
