<?php
/**
 * Dynamic blocks for the about and contact pages.
 *
 * The copy for both pages lives in Store Settings, under its own tab, so the
 * client edits it in one place and never has to open the block editor. These
 * blocks render it. Each one skips any part it has no content for, rather
 * than emitting an empty heading — the same rule the slider follows for an
 * unfilled slide.
 *
 * @package OfflineOps
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A textarea into paragraphs.
 *
 * A blank line starts a new paragraph; a single newline becomes a <br>. That
 * is what someone typing into a textarea expects, and it keeps the option a
 * plain string rather than making the client learn markup.
 */
function offlineops_paragraphs( string $text, string $class = '' ): string {
	$text = trim( $text );
	if ( '' === $text ) {
		return '';
	}
	$attr  = $class ? ' class="' . esc_attr( $class ) . '"' : '';
	$out   = '';
	foreach ( preg_split( '/\R\s*\R/', $text ) as $chunk ) {
		$chunk = trim( (string) $chunk );
		if ( '' === $chunk ) {
			continue;
		}
		$out .= '<p' . $attr . '>' . nl2br( esc_html( $chunk ) ) . '</p>';
	}
	return $out;
}

/**
 * The footer's social icons, reused verbatim.
 *
 * Reading the registered pattern rather than rebuilding the markup: the
 * pattern already decides which networks are filled in and renders core's
 * own icons, so the contact page and the footer cannot drift apart.
 */
function offlineops_social_markup(): string {
	if ( ! class_exists( 'WP_Block_Patterns_Registry' ) ) {
		return '';
	}
	$pattern = WP_Block_Patterns_Registry::get_instance()->get_registered( 'offlineops/footer-social' );
	if ( ! $pattern || empty( $pattern['content'] ) ) {
		return '';
	}
	return do_blocks( $pattern['content'] );
}

/**
 * Shown only to someone who can fix it, in the editor and on the front end.
 * A client looking at a blank section needs to know where the words go.
 */
function offlineops_block_hint( string $message ): string {
	if ( ! current_user_can( OFFLINEOPS_CAP ) ) {
		return '';
	}
	return sprintf(
		'<div class="oo-block-hint"><p>%s</p><p><a href="%s">%s</a></p></div>',
		esc_html( $message ),
		esc_url( admin_url( 'admin.php?page=offlineops-settings' ) ),
		esc_html__( 'رفتن به تنظیمات فروشگاه', 'offlineops' )
	);
}

/**
 * Load the page stylesheet.
 *
 * Called from each render callback rather than from wp_enqueue_scripts behind
 * has_block(): that only inspects the current post's content, and these
 * blocks can sit in a template as easily as in a page — the trap that once
 * shipped the slider without its script.
 */
function offlineops_page_styles(): void {
	wp_enqueue_style( 'offlineops-pages' );
}

function offlineops_register_page_blocks(): void {
	wp_register_script(
		'offlineops-page-blocks',
		OFFLINEOPS_URI . '/assets/js/editor-page-blocks.js',
		array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-server-side-render' ),
		OFFLINEOPS_VERSION,
		true
	);
	wp_localize_script( 'offlineops-page-blocks', 'offlineopsPageBlocks', array(
		'settingsUrl' => admin_url( 'admin.php?page=offlineops-settings' ),
	) );

	wp_register_style(
		'offlineops-pages',
		OFFLINEOPS_URI . '/assets/css/pages.css',
		array( 'offlineops-app' ),
		OFFLINEOPS_VERSION
	);

	$common = array(
		'api_version'   => 3,
		'category'      => 'offlineops-sections',
		'editor_script' => 'offlineops-page-blocks',
		'supports'      => array( 'html' => false, 'align' => array( 'wide', 'full' ) ),
	);

	register_block_type( 'offlineops/contact-info', $common + array(
		'title'           => __( 'تماس — اطلاعات', 'offlineops' ),
		'icon'            => 'phone',
		'description'     => __( 'نشانی، تلفن، ایمیل و ساعات کاری از تنظیمات فروشگاه.', 'offlineops' ),
		'attributes'      => array( 'align' => array( 'type' => 'string', 'default' => 'wide' ) ),
		'render_callback' => 'offlineops_render_contact_info',
	) );

	register_block_type( 'offlineops/contact-form-section', $common + array(
		'title'           => __( 'تماس — فرم', 'offlineops' ),
		'icon'            => 'feedback',
		'description'     => __( 'عنوان و توضیح از تنظیمات، فرم از افزونه فرم تماس.', 'offlineops' ),
		'attributes'      => array( 'align' => array( 'type' => 'string', 'default' => 'wide' ) ),
		'render_callback' => 'offlineops_render_contact_form_section',
	) );

	register_block_type( 'offlineops/contact-map', $common + array(
		'title'           => __( 'تماس — نقشه', 'offlineops' ),
		'icon'            => 'location-alt',
		'description'     => __( 'اگر نشانی نقشه در تنظیمات خالی باشد، چیزی نمایش داده نمی‌شود.', 'offlineops' ),
		'attributes'      => array( 'align' => array( 'type' => 'string', 'default' => 'wide' ) ),
		'render_callback' => 'offlineops_render_contact_map',
	) );

	register_block_type( 'offlineops/about-story', $common + array(
		'title'           => __( 'درباره — داستان', 'offlineops' ),
		'icon'            => 'book',
		'description'     => __( 'چکیده، متن داستان و تصویر، از تنظیمات فروشگاه.', 'offlineops' ),
		'attributes'      => array( 'align' => array( 'type' => 'string', 'default' => 'wide' ) ),
		'render_callback' => 'offlineops_render_about_story',
	) );

	register_block_type( 'offlineops/about-values', $common + array(
		'title'           => __( 'درباره — ارزش‌ها', 'offlineops' ),
		'icon'            => 'awards',
		'description'     => __( 'سه ستون ارزش، از تنظیمات فروشگاه.', 'offlineops' ),
		'attributes'      => array( 'align' => array( 'type' => 'string', 'default' => 'full' ) ),
		'render_callback' => 'offlineops_render_about_values',
	) );

	register_block_type( 'offlineops/about-cta', $common + array(
		'title'           => __( 'درباره — فراخوان', 'offlineops' ),
		'icon'            => 'megaphone',
		'description'     => __( 'نوار رنگی پایان صفحه، از تنظیمات فروشگاه.', 'offlineops' ),
		'attributes'      => array( 'align' => array( 'type' => 'string', 'default' => 'full' ) ),
		'render_callback' => 'offlineops_render_about_cta',
	) );
}
add_action( 'init', 'offlineops_register_page_blocks', 20 );

/* ---------- Contact ---------- */

function offlineops_render_contact_info( array $attrs = array() ): string {
	offlineops_page_styles();

	$intro   = trim( (string) offlineops_option( 'contact_intro' ) );
	$address = trim( (string) offlineops_option( 'address' ) );
	$phone   = trim( (string) offlineops_option( 'phone' ) );
	$email   = trim( (string) offlineops_option( 'email' ) );
	$hours   = trim( (string) offlineops_option( 'contact_hours' ) );
	$social  = offlineops_social_markup();

	$cards = array();

	if ( $address ) {
		$cards[] = array(
			'label' => __( 'نشانی', 'offlineops' ),
			'body'  => '<p class="oo-info__value">' . nl2br( esc_html( $address ) ) . '</p>',
		);
	}
	if ( $phone ) {
		// dir=ltr: a phone number reads left to right even in Persian text,
		// and bidi reordering otherwise moves the leading zero to the end.
		$cards[] = array(
			'label' => __( 'تلفن', 'offlineops' ),
			'body'  => sprintf(
				'<p class="oo-info__value"><a dir="ltr" href="tel:%s">%s</a></p>',
				esc_attr( preg_replace( '/[^0-9+]/', '', $phone ) ),
				esc_html( $phone )
			),
		);
	}
	if ( $email ) {
		$cards[] = array(
			'label' => __( 'ایمیل', 'offlineops' ),
			'body'  => sprintf(
				'<p class="oo-info__value"><a dir="ltr" href="mailto:%1$s">%1$s</a></p>',
				esc_attr( $email )
			),
		);
	}
	if ( $hours ) {
		$cards[] = array(
			'label' => __( 'ساعات کاری', 'offlineops' ),
			'body'  => '<p class="oo-info__value">' . nl2br( esc_html( $hours ) ) . '</p>',
		);
	}

	if ( ! $cards && ! $intro ) {
		return offlineops_block_hint( __( 'اطلاعات تماس در تنظیمات فروشگاه وارد نشده است.', 'offlineops' ) );
	}

	$out = '<div ' . get_block_wrapper_attributes( array( 'class' => 'oo-info' ) ) . '>';

	if ( $intro ) {
		$out .= offlineops_paragraphs( $intro, 'oo-info__intro oo-reveal' );
	}

	if ( $cards ) {
		$out .= '<div class="oo-info__grid">';
		foreach ( $cards as $card ) {
			$out .= '<div class="oo-info__card oo-reveal">';
			$out .= '<p class="oo-info__label">' . esc_html( $card['label'] ) . '</p>';
			$out .= $card['body']; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
			$out .= '</div>';
		}
		$out .= '</div>';
	}

	if ( $social ) {
		$out .= '<div class="oo-info__social">';
		$out .= '<p class="oo-info__label">' . esc_html__( 'ما را دنبال کنید', 'offlineops' ) . '</p>';
		$out .= $social; // phpcs:ignore WordPress.Security.EscapeOutput -- do_blocks() output.
		$out .= '</div>';
	}

	return $out . '</div>';
}

/**
 * The form, with its heading and standfirst from Store Settings.
 *
 * The form itself belongs to the contact form plugin, so enquiries survive a
 * theme switch. If that plugin is switched off the section disappears rather
 * than leaving a heading above nothing.
 */
function offlineops_render_contact_form_section( array $attrs = array() ): string {
	offlineops_page_styles();

	$registered = class_exists( 'WP_Block_Type_Registry' )
		&& WP_Block_Type_Registry::get_instance()->is_registered( 'offlineops/contact-form' );

	if ( ! $registered ) {
		return offlineops_block_hint( __( 'افزونه «فرم تماس هیربد» فعال نیست، بنابراین فرم نمایش داده نمی‌شود.', 'offlineops' ) );
	}

	$heading = trim( (string) offlineops_option( 'contact_form_heading' ) );
	$intro   = trim( (string) offlineops_option( 'contact_form_intro' ) );

	// id, not just a class: the plugin redirects back to #oo-form after a
	// submission so the visitor lands on the confirmation, not the page top.
	$out = '<div ' . get_block_wrapper_attributes( array( 'class' => 'oo-formsec', 'id' => 'oo-form' ) ) . '>';

	if ( $heading ) {
		$out .= '<h2 class="oo-formsec__heading">' . esc_html( $heading ) . '</h2>';
	}
	if ( $intro ) {
		$out .= offlineops_paragraphs( $intro, 'oo-formsec__intro' );
	}

	$out .= '<div class="oo-formsec__form">' . do_blocks( '<!-- wp:offlineops/contact-form /-->' ) . '</div>';

	return $out . '</div>';
}

function offlineops_render_contact_map( array $attrs = array() ): string {
	offlineops_page_styles();

	$url = trim( (string) offlineops_option( 'contact_map' ) );

	if ( '' === $url ) {
		// The map is optional, so the front end simply skips it — no nag on a
		// live page for a feature the client chose not to use. In the editor
		// an empty block looks broken, so there it says what it is.
		$editing = defined( 'REST_REQUEST' ) && REST_REQUEST;
		return $editing
			? offlineops_block_hint( __( 'نشانی نقشه در تنظیمات وارد نشده است، بنابراین این بخش در سایت نمایش داده نمی‌شود.', 'offlineops' ) )
			: '';
	}
	// Only an http(s) embed. A javascript: or data: URL in an iframe src is
	// script execution on the page, and this value is editable in the admin.
	$scheme = wp_parse_url( $url, PHP_URL_SCHEME );
	if ( ! in_array( $scheme, array( 'http', 'https' ), true ) ) {
		return offlineops_block_hint( __( 'نشانی نقشه معتبر نیست؛ باید با https:// شروع شود.', 'offlineops' ) );
	}

	return sprintf(
		'<figure %s><iframe src="%s" title="%s" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe></figure>',
		get_block_wrapper_attributes( array( 'class' => 'oo-map' ) ),
		esc_url( $url ),
		esc_attr__( 'نقشه محل فروشگاه هیربد', 'offlineops' )
	);
}

/* ---------- About ---------- */

function offlineops_render_about_story( array $attrs = array() ): string {
	offlineops_page_styles();

	$lead    = trim( (string) offlineops_option( 'about_lead' ) );
	$heading = trim( (string) offlineops_option( 'about_story_heading' ) );
	$story   = trim( (string) offlineops_option( 'about_story' ) );
	$image   = absint( offlineops_option( 'about_image' ) );

	if ( '' === $lead && '' === $story && ! $image ) {
		return offlineops_block_hint( __( 'متن صفحه درباره هیربد وارد نشده است.', 'offlineops' ) );
	}

	$out = '<div ' . get_block_wrapper_attributes( array( 'class' => 'oo-story' ) ) . '>';

	if ( $lead ) {
		$out .= offlineops_paragraphs( $lead, 'oo-story__lead oo-reveal' );
	}

	if ( $heading || $story || $image ) {
		// Reveal on the columns, never on the heading alone: a heading fading
		// in beside a paragraph that is already there reads as a fault.
		$out .= '<div class="oo-story__split">';
		$out .= '<div class="oo-story__text oo-reveal">';
		if ( $heading ) {
			$out .= '<h2 class="oo-story__heading">' . esc_html( $heading ) . '</h2>';
		}
		$out .= offlineops_paragraphs( $story );
		$out .= '</div>';

		if ( $image ) {
			$out .= '<figure class="oo-story__media oo-reveal">';
			$out .= wp_get_attachment_image( $image, 'large', false, array(
				'class'    => 'oo-story__img',
				'loading'  => 'lazy',
				'decoding' => 'async',
				// The story image is decorative beside the text it illustrates;
				// a description of it would be read out twice.
				'alt'      => '',
			) );
			$out .= '</figure>';
		}
		$out .= '</div>';
	}

	return $out . '</div>';
}

function offlineops_render_about_values( array $attrs = array() ): string {
	offlineops_page_styles();

	$values = offlineops_about_values();

	if ( ! $values ) {
		return '';
	}

	$heading = trim( (string) offlineops_option( 'about_craft_heading' ) );
	$intro   = trim( (string) offlineops_option( 'about_craft_intro' ) );

	$out  = '<div ' . get_block_wrapper_attributes( array( 'class' => 'oo-values' ) ) . '>';
	$out .= '<div class="oo-values__inner">';

	if ( $heading || $intro ) {
		$out .= '<div class="oo-values__head oo-reveal">';
		if ( $heading ) {
			$out .= '<h2 class="oo-values__heading">' . esc_html( $heading ) . '</h2>';
		}
		if ( $intro ) {
			$out .= offlineops_paragraphs( $intro, 'oo-values__sub' );
		}
		$out .= '</div>';
	}

	$out .= '<div class="oo-values__grid">';
	foreach ( $values as $i => $value ) {
		$out .= '<div class="oo-values__card oo-reveal">';
		$out .= '<p class="oo-values__num" aria-hidden="true">' . esc_html( number_format_i18n( $i + 1 ) ) . '</p>';
		if ( $value['title'] ) {
			$out .= '<h3 class="oo-values__title">' . esc_html( $value['title'] ) . '</h3>';
		}
		$out .= offlineops_paragraphs( $value['text'], 'oo-values__text' );
		$out .= '</div>';
	}
	$out .= '</div></div>';

	return $out . '</div>';
}

function offlineops_render_about_cta( array $attrs = array() ): string {
	offlineops_page_styles();

	$heading = trim( (string) offlineops_option( 'about_cta_heading' ) );
	$text    = trim( (string) offlineops_option( 'about_cta_text' ) );
	$label   = trim( (string) offlineops_option( 'about_cta_label' ) );
	$url     = trim( (string) offlineops_option( 'about_cta_url' ) );

	if ( '' === $heading && '' === $text && '' === $label ) {
		return '';
	}

	$out  = '<div ' . get_block_wrapper_attributes( array( 'class' => 'oo-cta' ) ) . '>';
	$out .= '<div class="oo-cta__inner oo-reveal">';

	if ( $heading ) {
		$out .= '<h2 class="oo-cta__heading">' . esc_html( $heading ) . '</h2>';
	}
	if ( $text ) {
		$out .= offlineops_paragraphs( $text, 'oo-cta__text' );
	}
	// A button with no destination is a dead control; render it only paired.
	if ( $label && $url ) {
		$out .= sprintf(
			'<a class="oo-cta__button wp-element-button" href="%s">%s</a>',
			esc_url( $url ),
			esc_html( $label )
		);
	}

	return $out . '</div></div>';
}
