<?php
/**
 * Store Settings — the client-facing options page.
 *
 * Built on the WordPress Settings API rather than ACF so the handed-over site
 * carries no plugin licence and nothing to renew. Everything lives in a single
 * option row (an array) to keep wp_options tidy.
 *
 * @package OfflineOps
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const OFFLINEOPS_OPTION    = 'offlineops_settings';
const OFFLINEOPS_GROUP     = 'offlineops_settings_group';
/** Editors get this cap below, so the client never needs an admin account. */
const OFFLINEOPS_CAP       = 'edit_theme_options';

/**
 * Field definitions. The single source of truth: the form, the sanitizer and
 * the defaults are all generated from this, so adding a field means editing
 * one array.
 *
 * type: text | textarea | url | email | color | media | checkbox | number
 */
function offlineops_fields(): array {
	return array(
		'brand' => array(
			'tab'    => 'general',
			'title'  => __( 'Brand', 'offlineops' ),
			'desc'   => __( 'Logo, brand colours, and storefront styling.', 'offlineops' ),
			'fields' => array(
				'logo'          => array( 'type' => 'media',  'label' => __( 'Logo', 'offlineops' ), 'default' => 0 ),
				'logo_width'    => array( 'type' => 'text',   'label' => __( 'Logo width (px)', 'offlineops' ), 'default' => '150' ),
				'color_primary' => array( 'type' => 'color',  'label' => __( 'Primary colour', 'offlineops' ), 'default' => '#1f6f5c' ),
				'color_accent'  => array( 'type' => 'color',  'label' => __( 'Accent colour', 'offlineops' ), 'default' => '#c2703d' ),
								'border_radius' => array( 'type' => 'number', 'label' => __( 'Site-wide border radius (px)', 'offlineops' ), 'default' => '', 'min' => 0, 'max' => 999, 'desc' => __( 'Leave blank to keep the theme’s default shapes, or enter 0 for square corners.', 'offlineops' ) ),
			),
		),
		'announcement' => array(
			'tab'    => 'general',
			'title'  => __( 'Announcement bar', 'offlineops' ),
			'desc'   => __( 'The strip above the header. Leave disabled to hide it.', 'offlineops' ),
			'fields' => array(
				'announce_on'   => array( 'type' => 'checkbox', 'label' => __( 'Show announcement bar', 'offlineops' ), 'default' => 0 ),
				'announce_text' => array( 'type' => 'text',     'label' => __( 'Text', 'offlineops' ), 'default' => '' ),
				'announce_url'  => array( 'type' => 'url',      'label' => __( 'Link (optional)', 'offlineops' ), 'default' => '' ),
			),
		),
		'header' => array(
			'tab'    => 'general',
			'title'  => __( 'Header', 'offlineops' ),
			'desc'   => __( 'The default Shop dropdown lists product categories. To customize the header, create a menu under Appearance → Menus and select it here.', 'offlineops' ),
			'fields' => array(
				'header_menu' => array( 'type' => 'select', 'choices_cb' => 'offlineops_chrome_menu_choices', 'label' => __( 'Header menu', 'offlineops' ), 'default' => '' ),
			),
		),
		'category_slider' => array(
			'tab'    => 'home',
			'title'  => __( 'Category slider', 'offlineops' ),
			'fields' => array(
				'category_slider_on' => array( 'type' => 'checkbox', 'label' => __( 'Show category slider', 'offlineops' ), 'default' => 1 ),
				'category_slider_terms' => array( 'type' => 'category_checklist', 'label' => __( 'Categories shown on the homepage', 'offlineops' ), 'default' => null ),
				'category_tile_counts' => array( 'type' => 'checkbox', 'label' => __( 'Show product counts on category tiles', 'offlineops' ), 'default' => 0 ),
			),
		),
		'slider' => array(
			'tab'    => 'home',
			'title'  => __( 'اسلایدر صفحه اصلی', 'offlineops' ),
			'desc'   => __( 'Up to four slides. Leave a slide\'s image empty to skip it. Fixed slots rather than an add/remove repeater: fewer moving parts, and nothing for a client to break.', 'offlineops' ),
			'fields' => offlineops_slide_fields(),
		),
		'home_rows' => array(
			'tab'    => 'home',
			'title'  => __( 'ردیف‌های محصولات صفحه اصلی', 'offlineops' ),
			'desc'   => __( 'هفت ردیف، هر کدام یک دسته‌بندی. ردیف «تخفیف‌های ویژه» خودکار است و جزو این هفت‌تا نیست. هر ردیف حداکثر ۱۲ محصول نشان می‌دهد.', 'offlineops' ),
			'fields' => offlineops_home_row_fields(),
		),
		'features' => array(
			'tab'    => 'home',
			'title'  => __( 'نوار مزیت‌ها', 'offlineops' ),
			'desc'   => __( 'The reassurance row above the footer. Clear a column\'s title and text to drop it; clear all three and the row disappears rather than leaving an empty band.', 'offlineops' ),
			'fields' => offlineops_feature_fields(),
		),
		'contact' => array(
			'tab'    => 'contact',
			'title'  => __( 'Contact', 'offlineops' ),
			'desc'   => __( 'Shown in the footer and on the contact page.', 'offlineops' ),
			'fields' => array(
				'phone'   => array( 'type' => 'text',     'label' => __( 'Phone', 'offlineops' ), 'default' => '' ),
				'email'   => array( 'type' => 'email',    'label' => __( 'Email', 'offlineops' ), 'default' => '' ),
				'address' => array( 'type' => 'textarea', 'label' => __( 'Address', 'offlineops' ), 'default' => '' ),
			),
		),
		'contact_page' => array(
			'tab'    => 'contact',
			'title'  => __( 'محتوای صفحه تماس با ما', 'offlineops' ),
			'desc'   => __( 'The words on the contact page itself. The phone, email and address above are shared with the footer and are not repeated here.', 'offlineops' ),
			'fields' => array(
				'contact_intro'        => array( 'type' => 'textarea', 'label' => __( 'متن معرفی', 'offlineops' ),         'default' => '' ),
				'contact_hours'        => array( 'type' => 'textarea', 'label' => __( 'ساعات کاری (هر سطر یک خط)', 'offlineops' ), 'default' => '' ),
				'contact_form_heading' => array( 'type' => 'text',     'label' => __( 'عنوان فرم', 'offlineops' ),         'default' => 'ارسال پیام' ),
				'contact_form_intro'   => array( 'type' => 'textarea', 'label' => __( 'توضیح بالای فرم', 'offlineops' ),   'default' => '' ),
				'contact_map'          => array( 'type' => 'embed',    'label' => __( 'نقشه (اختیاری)', 'offlineops' ), 'default' => '' ),
			),
		),
		'social' => array(
			'tab'    => 'contact',
			'title'  => __( 'Social links', 'offlineops' ),
			'desc'   => __( 'Leave a field empty to hide that icon.', 'offlineops' ),
			'fields' => array(
				'instagram' => array( 'type' => 'url', 'label' => 'Instagram', 'default' => '' ),
				'telegram'  => array( 'type' => 'url', 'label' => 'Telegram',  'default' => '' ),
				'whatsapp'  => array( 'type' => 'url', 'label' => 'WhatsApp',  'default' => '' ),
				'linkedin'  => array( 'type' => 'url', 'label' => 'LinkedIn',  'default' => '' ),
			),
		),
		'product_card' => array(
			'tab'    => 'general',
			'title'  => __( 'کارت محصول', 'offlineops' ),
			'desc'   => __( 'Applies everywhere products are listed — shop, categories, search and the home page rows.', 'offlineops' ),
			'fields' => array(
				'card_categories' => array(
					'type'    => 'checkbox',
					'label'   => __( 'نمایش دسته‌بندی‌ها روی کارت محصول', 'offlineops' ),
					'default' => 0,
				),
				'card_rating' => array(
					'type'    => 'checkbox',
					'label'   => __( 'نمایش امتیاز روی کارت محصول', 'offlineops' ),
					'default' => 0,
				),
				'card_swatches' => array(
					'type'    => 'checkbox',
					'label'   => __( 'نمایش رنگ‌های متغیر روی کارت محصول', 'offlineops' ),
					'default' => 0,
				),
			),
		),
		'category_archives' => array(
			'tab'    => 'general',
			'title'  => __( 'صفحات دسته‌بندی محصولات', 'offlineops' ),
			'fields' => array(
				'category_page_size' => array(
					'type'    => 'number',
					'label'   => __( 'تعداد محصولات در هر بار بارگذاری', 'offlineops' ),
					'default' => '4',
					'min'     => 1,
					'max'     => 48,
				),
			),
		),
		'footer' => array(
			'tab'    => 'general',
			'title'  => __( 'Footer', 'offlineops' ),
			'fields' => array(
				'footer_menu' => array( 'type' => 'select', 'choices_cb' => 'offlineops_chrome_menu_choices', 'label' => __( 'Footer menu', 'offlineops' ), 'default' => '' ),
				'copyright'   => array( 'type' => 'text', 'label' => __( 'Copyright line', 'offlineops' ), 'default' => '' ),
			),
			'desc' => __( 'Contact details and social links are shared with the Contact tab.', 'offlineops' ),
		),
		'enamad' => array(
			'tab'    => 'general',
			'title'  => __( 'eNAMAD', 'offlineops' ),
			'desc'   => __( 'Enter the HTTPS verification and badge URLs issued by eNAMAD, not the embed HTML. Supply a script URL only if required by your official integration; it loads deferred.', 'offlineops' ),
			'fields' => array(
				'enamad_enabled' => array( 'type' => 'checkbox', 'label' => __( 'Show eNAMAD in footer', 'offlineops' ), 'default' => 0 ),
				'enamad_link'    => array( 'type' => 'enamad_url', 'label' => __( 'Verification URL', 'offlineops' ), 'default' => '' ),
				'enamad_image'   => array( 'type' => 'enamad_url', 'label' => __( 'Badge image URL (optional)', 'offlineops' ), 'default' => '' ),
				'enamad_script'  => array( 'type' => 'enamad_url', 'label' => __( 'Official script URL (optional)', 'offlineops' ), 'default' => '' ),
			),
		),
		'about_page' => array(
			'tab'    => 'about',
			'title'  => __( 'محتوای صفحه درباره هیربد', 'offlineops' ),
			'desc'   => __( 'Every word on the about page. Leave a field empty and that part of the page is skipped rather than rendering an empty heading.', 'offlineops' ),
			'fields' => array(
				'about_lead'          => array( 'type' => 'textarea', 'label' => __( 'خط اول (چکیده)', 'offlineops' ),        'default' => '' ),
				'about_image'         => array( 'type' => 'media',    'label' => __( 'تصویر بخش داستان', 'offlineops' ),      'default' => 0 ),
				'about_story_heading' => array( 'type' => 'text',     'label' => __( 'عنوان داستان', 'offlineops' ),          'default' => '' ),
				'about_story'         => array( 'type' => 'textarea', 'label' => __( 'متن داستان (خط خالی = پاراگراف جدید)', 'offlineops' ), 'default' => '' ),
				'about_craft_heading' => array( 'type' => 'text',     'label' => __( 'عنوان بخش ارزش‌ها', 'offlineops' ),      'default' => '' ),
				'about_craft_intro'   => array( 'type' => 'textarea', 'label' => __( 'زیرعنوان بخش ارزش‌ها', 'offlineops' ),   'default' => '' ),
			) + offlineops_about_value_fields() + array(
				'about_cta_heading'   => array( 'type' => 'text',     'label' => __( 'فراخوان — عنوان', 'offlineops' ),       'default' => '' ),
				'about_cta_text'      => array( 'type' => 'textarea', 'label' => __( 'فراخوان — متن', 'offlineops' ),         'default' => '' ),
				'about_cta_label'     => array( 'type' => 'text',     'label' => __( 'فراخوان — متن دکمه', 'offlineops' ),    'default' => '' ),
				'about_cta_url'       => array( 'type' => 'url',      'label' => __( 'فراخوان — لینک دکمه', 'offlineops' ),   'default' => '' ),
			),
		),
	);
}

/**
 * The tabs the settings page is split across.
 *
 * Six sections on one scrolling page was already long; adding the full copy
 * for two pages would have made the slider impossible to find.
 */
function offlineops_tabs(): array {
	return array(
		'general' => __( 'عمومی', 'offlineops' ),
		'home'    => __( 'صفحه اصلی', 'offlineops' ),
		'contact' => __( 'تماس با ما', 'offlineops' ),
		'about'   => __( 'درباره هیربد', 'offlineops' ),
	);
}

/** Which tab a field belongs to, slug => tab. */
function offlineops_field_tabs(): array {
	$map = array();
	foreach ( offlineops_fields() as $section ) {
		foreach ( $section['fields'] as $slug => $def ) {
			$map[ $slug ] = $section['tab'] ?? 'general';
		}
	}
	return $map;
}

/**
 * The three value columns, generated so the slots stay identical — the same
 * reasoning as the slider's fixed slots rather than a repeater.
 */
function offlineops_about_value_fields(): array {
	$out = array();
	for ( $i = 1; $i <= 3; $i++ ) {
		/* translators: %d: column number. */
		$n = sprintf( __( 'ارزش %d', 'offlineops' ), $i );
		$out[ "about_value{$i}_title" ] = array( 'type' => 'text',     'label' => $n . ' — ' . __( 'عنوان', 'offlineops' ), 'default' => '' );
		$out[ "about_value{$i}_text" ]  = array( 'type' => 'textarea', 'label' => $n . ' — ' . __( 'متن', 'offlineops' ),   'default' => '' );
	}
	return $out;
}

/**
 * The filled-in value columns, in order.
 */
function offlineops_about_values(): array {
	$values = array();
	for ( $i = 1; $i <= 3; $i++ ) {
		$title = trim( (string) offlineops_option( "about_value{$i}_title" ) );
		$text  = trim( (string) offlineops_option( "about_value{$i}_text" ) );
		if ( '' === $title && '' === $text ) {
			continue;
		}
		$values[] = array( 'title' => $title, 'text' => $text );
	}
	return $values;
}


/**
 * The icons the feature columns can choose from.
 *
 * Inline SVG rather than an icon font: no extra request, no FOUT, and the
 * stroke inherits currentColor so the icon follows the design tokens instead
 * of carrying its own palette. Drawn on a 24x24 grid at stroke-width 1.5 so
 * they sit at the same visual weight as the body text.
 *
 * Keys are stored in the option, so renaming one orphans a client's choice —
 * add new icons rather than renaming these.
 *
 * @return array<string, array{label: string, path: string}>
 */
function offlineops_feature_icons(): array {
	return array(
		'truck'    => array(
			'label' => __( 'ارسال', 'offlineops' ),
			'path'  => '<path d="M3 7.5h9.5v9H3z"/><path d="M12.5 10.5H17l3 3v3h-7.5z"/><circle cx="7" cy="18" r="1.8"/><circle cx="16.5" cy="18" r="1.8"/>',
		),
		'shield'   => array(
			'label' => __( 'ضمانت', 'offlineops' ),
			'path'  => '<path d="M12 3.2l7 2.6v5.4c0 4.2-2.9 7.6-7 9.6-4.1-2-7-5.4-7-9.6V5.8z"/><path d="M9 12.2l2.2 2.2L15.4 10"/>',
		),
		'headset'  => array(
			'label' => __( 'پشتیبانی', 'offlineops' ),
			'path'  => '<path d="M4.5 13.5v-1.8a7.5 7.5 0 0 1 15 0v1.8"/><path d="M4.5 12.8h1.8v5H4.5a1.8 1.8 0 0 1-1.8-1.8v-1.4a1.8 1.8 0 0 1 1.8-1.8z"/><path d="M19.5 12.8h-1.8v5h1.8a1.8 1.8 0 0 0 1.8-1.8v-1.4a1.8 1.8 0 0 0-1.8-1.8z"/><path d="M19 17.8v.7a2.5 2.5 0 0 1-2.5 2.5H13"/>',
		),
		'return'   => array(
			'label' => __( 'بازگشت کالا', 'offlineops' ),
			'path'  => '<path d="M3.5 12a8.5 8.5 0 1 1 2.6 6.1"/><path d="M3.2 19.2v-5h5"/>',
		),
		'wallet'   => array(
			'label' => __( 'پرداخت', 'offlineops' ),
			'path'  => '<path d="M3.5 7.5h17v11h-17z"/><path d="M3.5 7.5l12-3v3"/><circle cx="16.8" cy="13" r="1.2"/>',
		),
		'wood'     => array(
			'label' => __( 'چوب طبیعی', 'offlineops' ),
			'path'  => '<path d="M12 21V9"/><path d="M12 12.5c0-3 2.4-5.4 5.4-5.4 0 3-2.4 5.4-5.4 5.4z"/><path d="M12 15c0-3-2.4-5.4-5.4-5.4 0 3 2.4 5.4 5.4 5.4z"/><path d="M12 9c0-2.6 1.3-4.6 3-5.8"/>',
		),
		'ruler'    => array(
			'label' => __( 'سفارشی‌سازی', 'offlineops' ),
			'path'  => '<path d="M3.2 15.4L15.4 3.2l5.4 5.4L8.6 20.8z"/><path d="M7.4 11l2 2"/><path d="M10.4 8l2 2"/><path d="M13.4 5l2 2"/>',
		),
		'clock'    => array(
			'label' => __( 'زمان', 'offlineops' ),
			'path'  => '<circle cx="12" cy="12" r="8.6"/><path d="M12 7v5.3l3.3 2"/>',
		),
	);
}

/**
 * One feature icon as inline SVG.
 *
 * aria-hidden because the heading beside it already carries the meaning;
 * announcing the icon too would just repeat it to a screen reader.
 */
function offlineops_feature_icon_svg( string $slug ): string {
	$icons = offlineops_feature_icons();
	if ( ! isset( $icons[ $slug ] ) ) {
		return '';
	}
	return sprintf(
		'<svg class="oo-feature__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">%s</svg>',
		$icons[ $slug ]['path']
	);
}

/**
 * The three feature columns, generated so the slots stay identical — the same
 * reasoning as the slider's fixed slots rather than a repeater.
 */
function offlineops_feature_fields(): array {
	// "none" rather than an empty string: offlineops_option() treats '' as unset
	// and hands back the default, so an empty key would make "no icon"
	// impossible to choose — it would snap straight back to the default icon.
	$choices  = array( 'none' => __( 'بدون آیکون', 'offlineops' ) );
	foreach ( offlineops_feature_icons() as $slug => $icon ) {
		$choices[ $slug ] = $icon['label'];
	}

	$defaults = array(
		1 => array( 'truck',   'ارسال سریع',   'ارسال به سراسر کشور در کوتاه‌ترین زمان' ),
		2 => array( 'shield',  'ضمانت اصالت',  'تضمین اصل بودن تمام محصولات' ),
		3 => array( 'headset', 'پشتیبانی',     'پاسخگویی در تمام روزهای هفته' ),
	);

	$out = array();
	for ( $i = 1; $i <= 3; $i++ ) {
		/* translators: %d: column number. */
		$n = sprintf( __( 'مزیت %d', 'offlineops' ), $i );
		$out[ "feature{$i}_icon" ]  = array( 'type' => 'select',   'label' => $n . ' — ' . __( 'آیکون', 'offlineops' ), 'default' => $defaults[ $i ][0], 'choices' => $choices );
		$out[ "feature{$i}_title" ] = array( 'type' => 'text',     'label' => $n . ' — ' . __( 'عنوان', 'offlineops' ), 'default' => $defaults[ $i ][1] );
		$out[ "feature{$i}_text" ]  = array( 'type' => 'textarea', 'label' => $n . ' — ' . __( 'متن', 'offlineops' ),   'default' => $defaults[ $i ][2] );
	}
	return $out;
}

/**
 * The filled-in feature columns, in order.
 */
function offlineops_features(): array {
	$features = array();
	for ( $i = 1; $i <= 3; $i++ ) {
		// Raw, not offlineops_option(): these fields ship with real defaults, and
		// emptying one has to mean "drop this column" rather than "show the
		// default again" — see offlineops_option_raw().
		$title = trim( (string) offlineops_option_raw( "feature{$i}_title" ) );
		$text  = trim( (string) offlineops_option_raw( "feature{$i}_text" ) );
		if ( '' === $title && '' === $text ) {
			continue;
		}
		$features[] = array(
			'icon'  => (string) offlineops_option_raw( "feature{$i}_icon" ),
			'title' => $title,
			'text'  => $text,
		);
	}
	return $features;
}

/**
 * A select field's options.
 *
 * Supports a "choices_cb" callback as well as a literal "choices" array,
 * because the home-page rows list every product category and that means a
 * term query. offlineops_fields() is called on nearly every option read, so
 * building those choices eagerly would put a term query behind each one.
 * Resolved here instead, which only happens when a field is rendered or
 * sanitized.
 *
 * @param array $def Field definition.
 * @return array<string, string>
 */
function offlineops_field_choices( array $def ): array {
	if ( isset( $def['choices_cb'] ) && is_callable( $def['choices_cb'] ) ) {
		return (array) call_user_func( $def['choices_cb'] );
	}
	return (array) ( $def['choices'] ?? array() );
}

/**
 * Product categories, as select options.
 *
 * Slugs rather than term IDs: an ID is only meaningful on the database it was
 * written against, and these settings are meant to travel with the theme.
 */
function offlineops_product_cat_choices(): array {
	$choices = array( 'none' => __( '— این ردیف را نشان نده —', 'offlineops' ) );

	if ( ! taxonomy_exists( 'product_cat' ) ) {
		return $choices;
	}

	$terms = get_terms( array(
		'taxonomy'   => 'product_cat',
		'hide_empty' => false,
		'number'     => 100,
	) );

	if ( is_wp_error( $terms ) ) {
		return $choices;
	}

	foreach ( $terms as $term ) {
		$choices[ $term->slug ] = $term->name;
	}
	return $choices;
}

/**
 * The seven home-page category rows, keyed by slot and skipping unset slots.
 *
 * The on-sale row is not one of these — it is automatic and always first.
 */
function offlineops_home_rows(): array {
	$rows = array();
	for ( $i = 1; $i <= 7; $i++ ) {
		$cat = trim( (string) offlineops_option_raw( "row{$i}_cat" ) );
		if ( '' === $cat || 'none' === $cat ) {
			continue;
		}
		$rows[ $i ] = array(
			'cat'   => $cat,
			'title' => trim( (string) offlineops_option_raw( "row{$i}_title" ) ),
			'sub'   => trim( (string) offlineops_option_raw( "row{$i}_sub" ) ),
		);
	}
	return $rows;
}

/**
 * Seven identical row slots. Same fixed-slot reasoning as the slider.
 */
function offlineops_home_row_fields(): array {
	$default_categories = array( 1 => 'sofas', 2 => 'beds' );
	$legacy_copy = array(
		1 => array( 'جدیدترین مبل‌ها', 'تازه‌ترین مدل‌های مبلمان نشیمن' ),
		2 => array( 'جدیدترین تخت‌خواب‌ها', 'تازه‌ترین مدل‌های تخت‌خواب' ),
	);

	$out = array();
	for ( $i = 1; $i <= 7; $i++ ) {
		/* translators: %d: row number. */
		$n = sprintf( __( 'ردیف %d', 'offlineops' ), $i );
		$out[ "row{$i}_cat" ]   = array( 'type' => 'select', 'label' => $n . ' — ' . __( 'دسته‌بندی', 'offlineops' ), 'default' => $default_categories[ $i ] ?? 'none', 'choices_cb' => 'offlineops_product_cat_choices' );
		$out[ "row{$i}_title" ] = array( 'type' => 'text',   'label' => $n . ' — ' . __( 'عنوان', 'offlineops' ),     'default' => '' );
		$out[ "row{$i}_sub" ]   = array( 'type' => 'text',   'label' => $n . ' — ' . __( 'زیرعنوان', 'offlineops' ),  'default' => '' );
		if ( isset( $legacy_copy[ $i ] ) ) {
			$out[ "row{$i}_title" ]['legacy_default'] = $legacy_copy[ $i ][0];
			$out[ "row{$i}_sub" ]['legacy_default'] = $legacy_copy[ $i ][1];
		}
	}
	return $out;
}

/**
 * Slide fields, generated so four slots stay identical and adding a fifth is
 * a one-character change.
 */
function offlineops_slide_fields(): array {
	$out = array();
	for ( $i = 1; $i <= 4; $i++ ) {
		/* translators: %d: slide number. */
		$n = sprintf( __( 'اسلاید %d', 'offlineops' ), $i );
		$out[ "slide{$i}_image" ] = array( 'type' => 'media',    'label' => $n . ' — ' . __( 'تصویر', 'offlineops' ),      'default' => 0 );
		$out[ "slide{$i}_title" ] = array( 'type' => 'text',     'label' => $n . ' — ' . __( 'عنوان', 'offlineops' ),      'default' => '' );
		$out[ "slide{$i}_text" ]  = array( 'type' => 'textarea', 'label' => $n . ' — ' . __( 'توضیح', 'offlineops' ),      'default' => '' );
		$out[ "slide{$i}_cta" ]   = array( 'type' => 'text',     'label' => $n . ' — ' . __( 'متن دکمه', 'offlineops' ),   'default' => '' );
		$out[ "slide{$i}_url" ]   = array( 'type' => 'url',      'label' => $n . ' — ' . __( 'لینک دکمه', 'offlineops' ),  'default' => '' );
	}
	return $out;
}

/**
 * Slides that are actually filled in, in order.
 */
function offlineops_slides(): array {
	$slides = array();
	for ( $i = 1; $i <= 4; $i++ ) {
		$img   = absint( offlineops_option( "slide{$i}_image" ) );
		$title = trim( (string) offlineops_option( "slide{$i}_title" ) );
		// A slide needs something to show; an empty slot is simply skipped.
		if ( ! $img && '' === $title ) {
			continue;
		}
		$slides[] = array(
			'image' => $img,
			'title' => $title,
			'text'  => trim( (string) offlineops_option( "slide{$i}_text" ) ),
			'cta'   => trim( (string) offlineops_option( "slide{$i}_cta" ) ),
			'url'   => (string) offlineops_option( "slide{$i}_url" ),
		);
	}
	return $slides;
}

/** Flattened slug => definition map. */
function offlineops_flat_fields(): array {
	$flat = array();
	foreach ( offlineops_fields() as $section ) {
		foreach ( $section['fields'] as $slug => $def ) {
			$flat[ $slug ] = $def;
		}
	}
	return $flat;
}

/**
 * Read one setting, falling back to its declared default.
 *
 * @param string $key Field slug.
 * @return mixed
 */
function offlineops_option( string $key ) {
	static $cache = null;
	if ( null === $cache ) {
		$cache = get_option( OFFLINEOPS_OPTION, array() );
		if ( ! is_array( $cache ) ) {
			$cache = array();
		}
	}
	$defs = offlineops_flat_fields();
	if ( isset( $cache[ $key ] ) && '' !== $cache[ $key ] ) {
		return $cache[ $key ];
	}
	return $defs[ $key ]['default'] ?? '';
}

/**
 * Read one setting *without* the "empty means unset" fallback.
 *
 * offlineops_option() hands back the declared default whenever the stored value is
 * an empty string. That is right for most fields, but it makes any field with
 * a non-empty default impossible to clear: emptying it just restores the
 * default on the next render, so the client cannot remove the thing.
 *
 * Where clearing a field is a meaningful instruction — the feature columns,
 * which are dropped when emptied — read the stored value instead and fall back
 * to the default only when the key has never been saved at all. The sanitizer
 * writes every field on every save, so "key absent" means a fresh install that
 * has never visited the settings page, and "key present but empty" means the
 * client deliberately cleared it. Those are different intents and this is what
 * tells them apart.
 *
 * @param string $key Field slug.
 * @return mixed
 */
function offlineops_option_raw( string $key ) {
	$saved = get_option( OFFLINEOPS_OPTION, array() );
	$def   = offlineops_flat_fields()[ $key ] ?? array();
	if ( is_array( $saved ) && array_key_exists( $key, $saved ) ) {
		// Older settings saves could persist the demo copy as if it were custom text.
		if ( isset( $def['legacy_default'] ) && $def['legacy_default'] === $saved[ $key ] ) {
			return $def['default'];
		}
		return $saved[ $key ];
	}
	return $def['default'] ?? '';
}

/** Let Editors reach the page, so the client never needs an administrator login. */
function offlineops_grant_cap(): void {
	$role = get_role( 'editor' );
	if ( $role && ! $role->has_cap( OFFLINEOPS_CAP ) ) {
		$role->add_cap( OFFLINEOPS_CAP );
	}
}
add_action( 'after_switch_theme', 'offlineops_grant_cap' );

/** Top-level menu — discoverable for a non-technical client. */
function offlineops_menu(): void {
	add_menu_page(
		__( 'Store Settings', 'offlineops' ),
		__( 'Store Settings', 'offlineops' ),
		OFFLINEOPS_CAP,
		'offlineops-settings',
		'offlineops_render_page',
		'dashicons-admin-customizer',
		59
	);
}
add_action( 'admin_menu', 'offlineops_menu' );

function offlineops_register_settings(): void {
	register_setting( OFFLINEOPS_GROUP, OFFLINEOPS_OPTION, array(
		'type'              => 'array',
		'sanitize_callback' => 'offlineops_sanitize',
		'default'           => array(),
	) );

	foreach ( offlineops_fields() as $section_slug => $section ) {
		// A settings page per tab, so do_settings_sections() can render one
		// tab without the others leaking onto it.
		$page = 'offlineops-settings-' . ( $section['tab'] ?? 'general' );

		add_settings_section(
			"offlineops_{$section_slug}",
			$section['title'],
			static function () use ( $section ) {
				if ( ! empty( $section['desc'] ) ) {
					echo '<p class="description">' . esc_html( $section['desc'] ) . '</p>';
				}
			},
			$page
		);

		foreach ( $section['fields'] as $slug => $def ) {
			add_settings_field(
				$slug,
				esc_html( $def['label'] ),
				'offlineops_render_field',
				$page,
				"offlineops_{$section_slug}",
				array( 'slug' => $slug, 'def' => $def, 'label_for' => "offlineops_{$slug}" )
			);
		}
	}
}
add_action( 'admin_init', 'offlineops_register_settings' );

/**
 * Sanitize every field according to its declared type.
 *
 * Merges onto what is already stored rather than rebuilding from scratch.
 * All four tabs share one option row, but only the tab on screen is in the
 * POST — rebuilding from $input alone would read every absent field as empty
 * and wipe the other three tabs on every save.
 *
 * @param mixed $input Raw POST payload.
 * @return array
 */
function offlineops_sanitize( $input ): array {
	$stored = get_option( OFFLINEOPS_OPTION, array() );
	if ( ! is_array( $stored ) ) {
		$stored = array();
	}
	if ( ! is_array( $input ) ) {
		return $stored;
	}

	$tabs       = offlineops_tabs();
	$submitted  = isset( $input['_tab'] ) ? sanitize_key( $input['_tab'] ) : '';
	// An unrecognised tab means the whole payload is in play — which is what
	// a programmatic update_option() looks like, and the seeder does that.
	$scope      = isset( $tabs[ $submitted ] ) ? $submitted : '';
	$field_tabs = offlineops_field_tabs();

	$clean = $stored;

	foreach ( offlineops_flat_fields() as $slug => $def ) {
		if ( '' !== $scope && ( $field_tabs[ $slug ] ?? 'general' ) !== $scope ) {
			continue;
		}
		$raw = $input[ $slug ] ?? '';

		switch ( $def['type'] ) {
			case 'checkbox':
				$clean[ $slug ] = empty( $raw ) ? 0 : 1;
				// Partial programmatic writes must not turn off the default-on slider.
				if ( 'category_slider_on' === $slug && '' === $scope && ! array_key_exists( $slug, $input ) ) {
					$clean[ $slug ] = $stored[ $slug ] ?? $def['default'];
				}
				break;
			case 'category_checklist':
				if ( is_array( $raw ) && taxonomy_exists( 'product_cat' ) ) {
					$ids = array_filter( array_map( 'absint', array_filter( $raw, 'is_scalar' ) ) );
					$clean[ $slug ] = array_values( array_unique( array_filter( $ids, static function ( int $id ): bool {
						return (bool) term_exists( $id, 'product_cat' );
					} ) ) );
				}
				break;
			case 'media':
				$clean[ $slug ] = absint( $raw );
				break;
			case 'select':
				// Only ever store a key the field actually offers, so a
				// tampered POST cannot put an arbitrary string in the option.
				$choices        = offlineops_field_choices( $def );
				$clean[ $slug ] = isset( $choices[ $raw ] ) ? (string) $raw : $def['default'];
				break;
			case 'number':
				$clean[ $slug ] = offlineops_setting_number( $raw, $def['min'], $def['max'] );
				break;
			case 'color':
				$hex            = sanitize_hex_color( $raw );
				$clean[ $slug ] = $hex ?: $def['default'];
				break;
			case 'url':
				$clean[ $slug ] = esc_url_raw( trim( $raw ) );
				break;
			case 'enamad_url':
				$clean[ $slug ] = offlineops_enamad_url( $raw );
				if ( is_string( $raw ) && '' !== trim( $raw ) && '' === $clean[ $slug ] ) {
					$clean[ $slug ] = $stored[ $slug ] ?? '';
					add_settings_error( OFFLINEOPS_OPTION, 'offlineops_' . $slug, sprintf(
						/* translators: %s: settings field label. */
						__( '%s must be an HTTPS URL on an official eNAMAD host.', 'offlineops' ),
						$def['label']
					) );
				}
				break;
			case 'embed':
				$clean[ $slug ] = offlineops_embed_src( (string) $raw );
				break;
			case 'email':
				$clean[ $slug ] = sanitize_email( $raw );
				break;
			case 'textarea':
				$clean[ $slug ] = sanitize_textarea_field( $raw );
				break;
			default:
				$clean[ $slug ] = sanitize_text_field( $raw );
		}
	}

	// Bookkeeping, not a setting.
	unset( $clean['_tab'] );

	return $clean;
}

function offlineops_setting_number( $value, int $min, int $max ): string {
	if ( ! ( is_int( $value ) || is_string( $value ) ) || ! preg_match( '/^\d+$/D', trim( (string) $value ) ) ) {
		return '';
	}
	return (string) min( $max, max( $min, (int) $value ) );
}

/**
 * The src of a map embed.
 *
 * Neshan and Google both hand you a whole <iframe ...></iframe> snippet, so
 * that is what anyone actually has on their clipboard — the field used to be
 * an <input type="url">, which simply refused to accept it. Take either the
 * snippet or a bare address and store the address.
 *
 * Only http(s) survives: this value ends up in an iframe src, where a
 * javascript: or data: URL would be script execution on the page.
 *
 * @param string $raw Pasted embed code or URL.
 * @return string A clean URL, or '' if there is nothing usable.
 */
function offlineops_embed_src( string $raw ): string {
	$raw = trim( $raw );
	if ( '' === $raw ) {
		return '';
	}

	// A pasted snippet: take the src and discard the provider's own width,
	// height and styling, which would fight the stylesheet's aspect ratio.
	if ( preg_match( '/<iframe[^>]*\ssrc=["\']([^"\']+)["\']/i', $raw, $m ) ) {
		$raw = $m[1];
	}

	// Providers often emit &amp; inside the snippet's query string.
	$raw = trim( html_entity_decode( $raw, ENT_QUOTES, 'UTF-8' ) );

	// A bare domain pasted without a scheme is a typo, not a refusal: add the
	// scheme when it plausibly is one, rather than making the client wonder
	// why nothing saved. A string with a space in it is prose, not a host.
	if ( '' !== $raw && ! preg_match( '#^[a-z][a-z0-9+.-]*:#i', $raw )
		&& ! preg_match( '/\s/', $raw ) && str_contains( $raw, '.' ) ) {
		$raw = 'https://' . ltrim( $raw, '/' );
	}

	// Insist on a scheme and a host before trusting it. esc_url_raw() would
	// otherwise turn a sentence into http://ask%20the%20office, which renders
	// as a broken frame rather than as the mistake it is.
	$parts = wp_parse_url( $raw );
	$url   = ( ! empty( $parts['host'] ) && in_array( $parts['scheme'] ?? '', array( 'http', 'https' ), true ) )
		? esc_url_raw( $raw, array( 'http', 'https' ) )
		: '';

	// Say so, rather than blanking the field and leaving them to guess. Only
	// when they actually typed something — clearing the field is deliberate.
	if ( '' === $url && function_exists( 'add_settings_error' ) ) {
		add_settings_error(
			OFFLINEOPS_OPTION,
			'offlineops_map_invalid',
			__( 'کد نقشه شناسایی نشد و ذخیره نشد. کل کد <iframe> را از نشان یا گوگل مپ کپی کنید، یا نشانی کامل را که با https:// شروع می‌شود وارد کنید.', 'offlineops' ),
			'error'
		);
	}

	return $url;
}

/** Render one field row. */
function offlineops_render_field( array $args ): void {
	$slug  = $args['slug'];
	$def   = $args['def'];
	$name  = OFFLINEOPS_OPTION . "[{$slug}]";
	$id    = "offlineops_{$slug}";
	$value = preg_match( '/^row[1-5]_(?:cat|title|sub)$/D', $slug ) ? offlineops_option_raw( $slug ) : offlineops_option( $slug );

	switch ( $def['type'] ) {
		case 'checkbox':
			printf(
				'<label><input type="checkbox" id="%s" name="%s" value="1" %s> %s</label>',
				esc_attr( $id ),
				esc_attr( $name ),
				checked( 1, (int) $value, false ),
				esc_html__( 'Enabled', 'offlineops' )
			);
			break;

		case 'category_checklist':
			$terms = taxonomy_exists( 'product_cat' ) ? get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false ) ) : array();
			if ( ! $terms || is_wp_error( $terms ) ) {
				echo esc_html__( 'No product categories are available.', 'offlineops' );
				break;
			}
			$selected = is_array( $value ) ? $value : wp_list_pluck( offlineops_category_slider_terms(), 'term_id' );
			printf( '<fieldset id="%1$s"><legend class="screen-reader-text">%2$s</legend><input type="hidden" name="%3$s[]" value="">', esc_attr( $id ), esc_html( $def['label'] ), esc_attr( $name ) );
			foreach ( $terms as $term ) {
				printf( '<label><input type="checkbox" name="%1$s[]" value="%2$d" %3$s> %4$s</label><br>', esc_attr( $name ), $term->term_id, checked( in_array( (int) $term->term_id, $selected, true ), true, false ), esc_html( $term->name ) );
			}
			echo '</fieldset>';
			break;

		case 'textarea':
			printf(
				'<textarea id="%s" name="%s" rows="3" class="large-text">%s</textarea>',
				esc_attr( $id ),
				esc_attr( $name ),
				esc_textarea( $value )
			);
			break;

		case 'embed':
			printf(
				'<textarea id="%s" name="%s" rows="3" class="large-text" dir="ltr" placeholder="%s">%s</textarea>',
				esc_attr( $id ),
				esc_attr( $name ),
				esc_attr__( '<iframe src="https://..."></iframe>', 'offlineops' ),
				esc_textarea( $value )
			);
			echo '<p class="description">' . esc_html__(
				'کد نقشه را از نشان یا گوگل مپ کپی کنید و همین‌جا بچسبانید — کل کد <iframe> یا فقط نشانی، هر دو کار می‌کند. برای حذف نقشه، این کادر را خالی بگذارید.',
				'offlineops'
			) . '</p>';
			break;

		case 'select':
			printf( '<select id="%s" name="%s">', esc_attr( $id ), esc_attr( $name ) );
			foreach ( offlineops_field_choices( $def ) as $key => $label ) {
				printf(
					'<option value="%s" %s>%s</option>',
					esc_attr( $key ),
					selected( $key, $value, false ),
					esc_html( $label )
				);
			}
			echo '</select>';
			break;

		case 'number':
			printf(
				'<input type="number" id="%s" name="%s" value="%s" min="%d" max="%d" step="1" aria-describedby="%s-description"><p id="%s-description" class="description">%s</p>',
				esc_attr( $id ),
				esc_attr( $name ),
				esc_attr( $value ),
				$def['min'],
				$def['max'],
				esc_attr( $id ),
				esc_attr( $id ),
				esc_html( $def['desc'] )
			);
			break;

		case 'color':
			printf(
				'<input type="text" id="%s" name="%s" value="%s" class="offlineops-color" data-default-color="%s">',
				esc_attr( $id ),
				esc_attr( $name ),
				esc_attr( $value ),
				esc_attr( $def['default'] )
			);
			break;

		case 'media':
			$img = $value ? wp_get_attachment_image( (int) $value, 'medium', false,
				array( 'style' => 'max-width:200px;height:auto;display:block;margin-bottom:8px;' ) ) : '';
			printf(
				'<div class="offlineops-media" data-target="%1$s">
					<div class="offlineops-media-preview">%2$s</div>
					<input type="hidden" id="%1$s" name="%3$s" value="%4$d">
					<button type="button" class="button offlineops-media-pick">%5$s</button>
					<button type="button" class="button-link offlineops-media-clear" %6$s>%7$s</button>
				</div>',
				esc_attr( $id ),
				$img, // phpcs:ignore WordPress.Security.EscapeOutput -- wp_get_attachment_image() is safe.
				esc_attr( $name ),
				(int) $value,
				esc_html__( 'Choose image', 'offlineops' ),
				$value ? '' : 'style="display:none"',
				esc_html__( 'Remove', 'offlineops' )
			);
			break;

		default:
			printf(
				'<input type="%s" id="%s" name="%s" value="%s" class="regular-text">',
				esc_attr( in_array( $def['type'], array( 'url', 'enamad_url' ), true ) ? 'url' : ( 'email' === $def['type'] ? 'email' : 'text' ) ),
				esc_attr( $id ),
				esc_attr( $name ),
				esc_attr( $value )
			);
	}
}

function offlineops_render_page(): void {
	if ( ! current_user_can( OFFLINEOPS_CAP ) ) {
		wp_die( esc_html__( 'You do not have permission to edit these settings.', 'offlineops' ) );
	}
	$tabs   = offlineops_tabs();
	$active = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'general';
	if ( ! isset( $tabs[ $active ] ) ) {
		$active = 'general';
	}
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Store Settings', 'offlineops' ); ?></h1>

		<nav class="nav-tab-wrapper wp-clearfix" aria-label="<?php esc_attr_e( 'بخش‌های تنظیمات', 'offlineops' ); ?>">
			<?php foreach ( $tabs as $tab_slug => $tab_label ) : ?>
				<?php $is_active = ( $tab_slug === $active ); ?>
				<a class="nav-tab<?php echo $is_active ? ' nav-tab-active' : ''; ?>"
					href="<?php echo esc_url( add_query_arg(
						array( 'page' => 'offlineops-settings', 'tab' => $tab_slug ),
						admin_url( 'admin.php' )
					) ); ?>"
					<?php echo $is_active ? ' aria-current="page"' : ''; ?>>
					<?php echo esc_html( $tab_label ); ?>
				</a>
			<?php endforeach; ?>
		</nav>

		<p class="description" style="max-width:48em;margin-top:1em">
			<?php esc_html_e( 'These settings apply across the whole site. The two page tabs hold the text of the about and contact pages, so the client edits them here rather than in the block editor.', 'offlineops' ); ?>
		</p>

		<form method="post" action="options.php">
			<?php
			settings_fields( OFFLINEOPS_GROUP );
			// Tells the sanitizer which tab's fields are actually in the POST.
			printf(
				'<input type="hidden" name="%s[_tab]" value="%s">',
				esc_attr( OFFLINEOPS_OPTION ),
				esc_attr( $active )
			);
			do_settings_sections( 'offlineops-settings-' . $active );
			submit_button();
			?>
		</form>
	</div>
	<?php
}

/** Colour picker + media modal, only on our page. */
function offlineops_admin_assets( string $hook ): void {
	if ( 'toplevel_page_offlineops-settings' !== $hook ) {
		return;
	}
	wp_enqueue_media();
	wp_enqueue_style( 'wp-color-picker' );
	wp_enqueue_script(
		'offlineops-admin',
		OFFLINEOPS_URI . '/assets/js/admin-settings.js',
		array( 'jquery', 'wp-color-picker' ),
		OFFLINEOPS_VERSION,
		true
	);
}
add_action( 'admin_enqueue_scripts', 'offlineops_admin_assets' );
