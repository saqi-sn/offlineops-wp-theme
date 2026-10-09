<?php
/**
 * Bridge: Store Settings -> CSS custom properties.
 *
 * theme.json generates --wp--preset--color--* for every palette entry. We
 * redefine the two client-controlled ones at :root, so a colour change in the
 * admin propagates everywhere the token is used — front end and editor alike —
 * without touching theme.json.
 *
 * @package Hirbod
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shift a hex colour toward black by $amount (0-1). Used to derive the
 * hover/active shade so the client only has to pick one colour.
 */
function hirbod_darken( string $hex, float $amount = 0.18 ): string {
	$hex = ltrim( $hex, '#' );
	if ( 3 === strlen( $hex ) ) {
		$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
	}
	if ( ! preg_match( '/^[0-9a-fA-F]{6}$/', $hex ) ) {
		return '#' . $hex;
	}
	$out = '#';
	foreach ( array( 0, 2, 4 ) as $i ) {
		$c    = hexdec( substr( $hex, $i, 2 ) );
		$c    = max( 0, min( 255, (int) round( $c * ( 1 - $amount ) ) ) );
		$out .= str_pad( dechex( $c ), 2, '0', STR_PAD_LEFT );
	}
	return $out;
}

/**
 * Relative luminance per WCAG, used to pick readable text on a brand colour.
 */
function hirbod_luminance( string $hex ): float {
	$hex = ltrim( $hex, '#' );
	if ( 3 === strlen( $hex ) ) {
		$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
	}
	if ( ! preg_match( '/^[0-9a-fA-F]{6}$/', $hex ) ) {
		return 0.0;
	}
	$chan = array();
	foreach ( array( 0, 2, 4 ) as $i ) {
		$c      = hexdec( substr( $hex, $i, 2 ) ) / 255;
		$chan[] = $c <= 0.03928 ? $c / 12.92 : pow( ( $c + 0.055 ) / 1.055, 2.4 );
	}
	return 0.2126 * $chan[0] + 0.7152 * $chan[1] + 0.0722 * $chan[2];
}

/**
 * Build the :root override block.
 */
function hirbod_css_vars(): string {
	$primary = (string) hirbod_option( 'color_primary' );
	$accent  = (string) hirbod_option( 'color_accent' );

	// Text that sits on top of the brand colour, chosen for contrast rather
	// than assumed white — a pale brand colour would otherwise be unreadable.
	$on_primary = hirbod_luminance( $primary ) > 0.45 ? '#171614' : '#ffffff';

	$vars = array(
		'--wp--preset--color--primary'      => $primary,
		'--wp--preset--color--primary-dark' => hirbod_darken( $primary ),
		'--wp--preset--color--accent'       => $accent,
		'--hb-on-primary'                   => $on_primary,
		'--hb-logo-width'                   => absint( hirbod_option( 'logo_width' ) ) . 'px',
	);

	$out = '';
	foreach ( $vars as $k => $v ) {
		$out .= sprintf( '%s:%s;', $k, $v );
	}
	return ':root{' . $out . '}';
}

/** Front end. */
function hirbod_print_css_vars(): void {
	wp_add_inline_style( 'hirbod-app', hirbod_css_vars() );
}
add_action( 'wp_enqueue_scripts', 'hirbod_print_css_vars', 20 );

/** Editor, so the client previews their real colours while editing. */
function hirbod_editor_css_vars(): void {
	add_editor_style( 'assets/css/editor.css' );
	wp_add_inline_style( 'wp-block-library', hirbod_css_vars() );
}
add_action( 'admin_init', 'hirbod_editor_css_vars' );
