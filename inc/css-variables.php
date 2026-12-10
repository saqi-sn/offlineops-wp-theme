<?php
/**
 * Bridge: Store Settings -> CSS custom properties.
 *
 * theme.json generates --wp--preset--color--* for every palette entry. We
 * override the client-controlled colour and radius tokens for the storefront
 * and editor without changing theme.json.
 *
 * @package OfflineOps
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shift a hex colour toward black by $amount (0-1). Used to derive the
 * hover/active shade so the client only has to pick one colour.
 */
function offlineops_darken( string $hex, float $amount = 0.18 ): string {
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
function offlineops_luminance( string $hex ): float {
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
function offlineops_css_vars(): string {
	$primary = (string) offlineops_option( 'color_primary' );
	$accent  = (string) offlineops_option( 'color_accent' );

	// Text that sits on top of the brand colour, chosen for contrast rather
	// than assumed white — a pale brand colour would otherwise be unreadable.
	$on_primary = offlineops_luminance( $primary ) > 0.45 ? '#171614' : '#ffffff';

	$vars = array(
		'--wp--preset--color--primary'      => $primary,
		'--wp--preset--color--primary-dark' => offlineops_darken( $primary ),
		'--wp--preset--color--accent'       => $accent,
		'--oo-on-primary'                   => $on_primary,
		'--oo-logo-width'                   => absint( offlineops_option( 'logo_width' ) ) . 'px',
	);

	$radius = offlineops_setting_number( offlineops_option( 'border_radius' ), 0, 999 );
	if ( '' !== $radius ) {
		$vars['--oo-radius-circle'] = $radius . 'px';
		foreach ( array( 'sm', 'md', 'lg', 'pill' ) as $size ) {
			$vars[ '--wp--custom--radius--' . $size ] = $radius . 'px';
		}
	}

	$out = '';
	foreach ( $vars as $k => $v ) {
		$out .= sprintf( '%s:%s;', $k, $v );
	}
	// Core can print Global Styles after offlineops-app in block templates.
	return 'html:root{' . $out . '}';
}

/** Front end. */
function offlineops_print_css_vars(): void {
	wp_add_inline_style( 'offlineops-app', offlineops_css_vars() );
}
add_action( 'wp_enqueue_scripts', 'offlineops_print_css_vars', 20 );

/** Editor, so the client previews their real colours while editing. */
function offlineops_editor_css_vars(): void {
	add_editor_style( 'assets/css/editor.css' );
	wp_add_inline_style( 'wp-block-library', offlineops_css_vars() );
}
add_action( 'admin_init', 'offlineops_editor_css_vars' );
