<?php
/**
 * Contact form — the form on the "تماس با ما" page.
 *
 * Stores every enquiry as an oo_enquiry post and emails a copy. No external
 * service, no licence, no captcha.
 *
 * Submissions are stored first and mailed second. Mail on a fresh server
 * silently fails until SMTP is configured, and an enquiry that exists only in
 * a lost email is a lost customer — the database copy is the source of truth.
 *
 * This was a separate plugin, moved into the theme so that installing the
 * theme brings the contact page with it. One consequence to know about: the
 * oo_enquiry post type is registered here, so switching themes stops the
 * enquiry screen appearing. The records are not deleted — they stay in
 * wp_posts and reappear if this theme (or the old plugin) is active again —
 * but export them before a theme change rather than after.
 *
 * @package OfflineOps
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* Versioned with the theme, so one bump busts every cached asset. */
const OFFLINEOPS_CF_VERSION = OFFLINEOPS_VERSION;
const OFFLINEOPS_CF_CPT     = 'oo_enquiry';
/** Submissions faster than this are bots, not people filling in four fields. */
const OFFLINEOPS_CF_MIN_SECONDS = 3;
/** A form left open longer than this gets a fresh nonce rather than an error. */
const OFFLINEOPS_CF_MAX_SECONDS = 7200;

define( 'OFFLINEOPS_CF_URI', OFFLINEOPS_URI . '/' );

/**
 * Where enquiries live.
 *
 * Not public: these are private records, so no archive, no single view and no
 * presence in search or sitemaps. show_in_rest stays false so the admin screen
 * is the classic one — the block editor on an enquiry would invite editing a
 * record that should only ever be read.
 */
function offlineops_cf_register_cpt(): void {
	register_post_type( OFFLINEOPS_CF_CPT, array(
		'labels' => array(
			'name'               => __( 'پیام‌های تماس', 'offlineops' ),
			'singular_name'      => __( 'پیام تماس', 'offlineops' ),
			'menu_name'          => __( 'پیام‌های تماس', 'offlineops' ),
			'all_items'          => __( 'همه پیام‌ها', 'offlineops' ),
			'edit_item'          => __( 'مشاهده پیام', 'offlineops' ),
			'view_item'          => __( 'مشاهده پیام', 'offlineops' ),
			'search_items'       => __( 'جست‌وجوی پیام‌ها', 'offlineops' ),
			'not_found'          => __( 'هنوز پیامی دریافت نشده است.', 'offlineops' ),
			'not_found_in_trash' => __( 'پیامی در زباله‌دان نیست.', 'offlineops' ),
		),
		'public'              => false,
		'show_ui'             => true,
		'show_in_menu'        => true,
		'show_in_rest'        => false,
		'exclude_from_search' => true,
		'publicly_queryable'  => false,
		'has_archive'         => false,
		'rewrite'             => false,
		'menu_icon'           => 'dashicons-email-alt',
		'menu_position'       => 58,
		'supports'            => array( 'title' ),
		'capability_type'     => 'post',
		'map_meta_cap'        => true,
		// Nothing creates an enquiry but the form itself.
		'capabilities'        => array( 'create_posts' => 'do_not_allow' ),
	) );
}
add_action( 'init', 'offlineops_cf_register_cpt' );

/**
 * The form block.
 *
 * Dynamic because the markup carries a nonce and a timestamp, which cannot be
 * saved into post content — a cached nonce is an expired nonce.
 */
function offlineops_cf_register_block(): void {
	wp_register_script(
		'offlineops-cf-editor',
		OFFLINEOPS_CF_URI . 'assets/js/contact-form-editor.js',
		array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-server-side-render' ),
		OFFLINEOPS_CF_VERSION,
		true
	);

	wp_register_style(
		'offlineops-cf',
		OFFLINEOPS_CF_URI . 'assets/css/contact-form.css',
		array(),
		OFFLINEOPS_CF_VERSION
	);

	register_block_type( 'offlineops/contact-form', array(
		'api_version'     => 3,
		'title'           => __( 'فرم تماس', 'offlineops' ),
		'category'        => 'offlineops-sections',
		'icon'            => 'email-alt',
		'description'     => __( 'پیام‌ها در «پیام‌های تماس» ذخیره می‌شوند.', 'offlineops' ),
		'supports'        => array( 'html' => false, 'align' => array( 'wide' ) ),
		'editor_script'   => 'offlineops-cf-editor',
		// No explicit `align` attribute: the align support registers one, and
		// declaring it with a default of '' makes WP emit a bare `align` class.
		'render_callback' => 'offlineops_cf_render_form',
	) );
}
add_action( 'init', 'offlineops_cf_register_block' );

/**
 * The category the block groups under is registered by the theme. Register it
 * here too, defensively: with the theme inactive the block would otherwise
 * land in an undefined category and vanish from the inserter.
 */
function offlineops_cf_pattern_category(): void {
	if ( ! WP_Block_Pattern_Categories_Registry::get_instance()->is_registered( 'offlineops-sections' ) ) {
		register_block_pattern_category( 'offlineops-sections', array( 'label' => __( 'OfflineOps sections', 'offlineops' ) ) );
	}
}
add_action( 'init', 'offlineops_cf_pattern_category', 20 );

/**
 * Normalise Persian and Arabic-Indic digits to ASCII.
 *
 * Iranian keyboards produce ۰-۹ and some produce ٠-٩. A phone number typed
 * either way is the same number, and storing it unnormalised means tel: links
 * do not dial and two records for one customer never match.
 */
function offlineops_cf_latin_digits( string $value ): string {
	$fa = array( '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹' );
	$ar = array( '٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩' );
	$en = array( '0', '1', '2', '3', '4', '5', '6', '7', '8', '9' );
	return str_replace( $ar, $en, str_replace( $fa, $en, $value ) );
}

/**
 * An Iranian mobile or landline number, or false.
 *
 * Deliberately permissive about separators — people type spaces and dashes —
 * and strict about the shape that remains.
 */
function offlineops_cf_clean_phone( string $raw ): string|false {
	$digits = preg_replace( '/[^0-9+]/', '', offlineops_cf_latin_digits( $raw ) );
	$digits = preg_replace( '/^(?:\+98|0098|98)/', '0', (string) $digits );
	if ( ! preg_match( '/^0\d{9,10}$/', (string) $digits ) ) {
		return false;
	}
	return $digits;
}

/** A tamper-proof "when was this form drawn" stamp. */
function offlineops_cf_stamp(): array {
	$t = (string) time();
	return array( $t, wp_hash( 'offlineops_cf_' . $t ) );
}

function offlineops_cf_render_form( array $attrs = array() ): string {
	// Enqueued here, not on wp_enqueue_scripts: the block can sit in a
	// template as easily as in post content, and has_block() only ever
	// inspects the current post's content.
	wp_enqueue_style( 'offlineops-cf' );

	[ $stamp, $stamp_hash ] = offlineops_cf_stamp();

	$state  = offlineops_cf_take_state();
	$errors = $state['errors'] ?? array();
	$old    = $state['old'] ?? array();
	$sent   = ! empty( $state['sent'] );

	$wrapper = get_block_wrapper_attributes( array( 'class' => 'oo-form-wrap' ) );
	$out     = '<div ' . $wrapper . '>';

	if ( $sent ) {
		// A success message where the form was, not a notice above it: the
		// form is gone, so there is nothing to scroll past to be sure.
		$out .= '<div class="oo-form__done" role="status">';
		$out .= '<p class="oo-form__done-title">' . esc_html__( 'پیام شما دریافت شد.', 'offlineops' ) . '</p>';
		$out .= '<p class="oo-form__done-text">' . esc_html__( 'همکاران ما در اولین فرصت با شما تماس می‌گیرند.', 'offlineops' ) . '</p>';
		$out .= '</div></div>';
		return $out;
	}

	if ( ! empty( $errors['_form'] ) ) {
		$out .= '<p class="oo-form__alert" role="alert">' . esc_html( $errors['_form'] ) . '</p>';
	}

	$fields = array(
		'name'    => array( 'label' => __( 'نام و نام خانوادگی', 'offlineops' ), 'type' => 'text',  'required' => true,  'autocomplete' => 'name' ),
		'phone'   => array( 'label' => __( 'شماره تماس', 'offlineops' ),         'type' => 'tel',   'required' => true,  'autocomplete' => 'tel' ),
		'email'   => array( 'label' => __( 'ایمیل', 'offlineops' ),              'type' => 'email', 'required' => false, 'autocomplete' => 'email' ),
		'message' => array( 'label' => __( 'پیام شما', 'offlineops' ),           'type' => 'textarea', 'required' => true, 'autocomplete' => '' ),
	);

	$out .= sprintf(
		'<form class="oo-form" method="post" action="%s" novalidate>',
		esc_url( admin_url( 'admin-post.php' ) )
	);

	foreach ( $fields as $key => $def ) {
		$id    = 'oo-' . $key;
		$err   = $errors[ $key ] ?? '';
		$value = $old[ $key ] ?? '';

		$out .= '<p class="oo-form__row' . ( $err ? ' has-error' : '' ) . '">';
		$out .= sprintf(
			'<label class="oo-form__label" for="%s">%s%s</label>',
			esc_attr( $id ),
			esc_html( $def['label'] ),
			$def['required']
				? ' <span class="oo-form__req" aria-hidden="true">*</span>'
				: ' <span class="oo-form__opt">' . esc_html__( '(اختیاری)', 'offlineops' ) . '</span>'
		);

		$shared = sprintf(
			'id="%s" name="%s" %s %s %s',
			esc_attr( $id ),
			esc_attr( $key ),
			$def['required'] ? 'required aria-required="true"' : '',
			$err ? 'aria-invalid="true" aria-describedby="' . esc_attr( $id ) . '-err"' : '',
			$def['autocomplete'] ? 'autocomplete="' . esc_attr( $def['autocomplete'] ) . '"' : ''
		);

		if ( 'textarea' === $def['type'] ) {
			$out .= sprintf( '<textarea class="oo-form__control" rows="6" %s>%s</textarea>', $shared, esc_textarea( $value ) );
		} else {
			// dir=ltr on phone and email: Persian is RTL but a number or an
			// address is read left to right, and bidi reordering mangles both.
			$dir   = in_array( $key, array( 'phone', 'email' ), true ) ? ' dir="ltr"' : '';
			$out  .= sprintf(
				'<input class="oo-form__control" type="%s" value="%s"%s %s>',
				esc_attr( $def['type'] ),
				esc_attr( $value ),
				$dir,
				$shared
			);
		}

		if ( $err ) {
			$out .= sprintf(
				'<span class="oo-form__error" id="%s-err">%s</span>',
				esc_attr( $id ),
				esc_html( $err )
			);
		}
		$out .= '</p>';
	}

	// Honeypot. Hidden from sight and from assistive technology, and never
	// a captcha: reCAPTCHA and hCaptcha are unreliable from inside Iran, so
	// a captcha here would block real customers to stop bots.
	$out .= '<p class="oo-form__trap" aria-hidden="true">';
	$out .= '<label for="oo-website">' . esc_html__( 'وب‌سایت', 'offlineops' ) . '</label>';
	$out .= '<input type="text" id="oo-website" name="oo_website" value="" tabindex="-1" autocomplete="off">';
	$out .= '</p>';

	$out .= '<input type="hidden" name="action" value="offlineops_contact_submit">';
	$out .= '<input type="hidden" name="oo_t" value="' . esc_attr( $stamp ) . '">';
	$out .= '<input type="hidden" name="oo_h" value="' . esc_attr( $stamp_hash ) . '">';
	$out .= '<input type="hidden" name="oo_redirect" value="' . esc_url( offlineops_cf_current_url() ) . '">';
	$out .= wp_nonce_field( 'offlineops_contact_submit', 'oo_nonce', true, false );

	$out .= '<p class="oo-form__actions"><button type="submit" class="oo-form__submit wp-element-button">';
	$out .= esc_html__( 'ارسال پیام', 'offlineops' );
	$out .= '</button></p>';

	$out .= '</form></div>';
	return $out;
}

/** The page the form is being rendered on, for the post-submit redirect. */
function offlineops_cf_current_url(): string {
	$id = get_queried_object_id();
	if ( $id && is_singular() ) {
		return (string) get_permalink( $id );
	}
	return home_url( '/' );
}

/**
 * Validation state survives the redirect in a short-lived transient.
 *
 * Query arguments would be simpler but would either lose what the visitor
 * typed or put their message and phone number in the URL — and so into
 * browser history, server logs and any analytics on the page.
 */
function offlineops_cf_put_state( array $state ): string {
	// Lowercase hex, not wp_generate_password(): that returns mixed case, and
	// the token comes back through sanitize_key() below, which lowercases.
	// The two keys then differ — written "offlineops_cf_mqfjz8GCCclX2ZNgsE0W",
	// read "offlineops_cf_mqfjz8gccclx2zngse0w".
	//
	// It still worked on MySQL, which compares option_name case-insensitively
	// under a _ci collation, so the confirmation appeared in development and
	// vanished on any host with a persistent object cache — cache keys are
	// case-sensitive, so the lookup simply missed and the visitor got no
	// message at all after a successful submission.
	$token = bin2hex( random_bytes( 10 ) );
	set_transient( 'offlineops_cf_' . $token, $state, 10 * MINUTE_IN_SECONDS );
	return $token;
}

function offlineops_cf_take_state(): array {
	$token = isset( $_GET['oo_msg'] ) ? sanitize_key( wp_unslash( $_GET['oo_msg'] ) ) : '';
	if ( '' === $token ) {
		return array();
	}
	$state = get_transient( 'offlineops_cf_' . $token );
	if ( ! is_array( $state ) ) {
		return array();
	}
	// Single use: a refresh should not replay the confirmation.
	delete_transient( 'offlineops_cf_' . $token );
	return $state;
}

/**
 * Handle the submission.
 *
 * Post/redirect/get throughout, so a refresh never resubmits and the back
 * button never offers to.
 */
function offlineops_cf_handle(): void {
	$redirect = isset( $_POST['oo_redirect'] )
		? wp_validate_redirect( wp_unslash( $_POST['oo_redirect'] ), home_url( '/' ) )
		: home_url( '/' );

	$fail = static function ( array $errors, array $old ) use ( $redirect ): void {
		$token = offlineops_cf_put_state( array( 'errors' => $errors, 'old' => $old ) );
		wp_safe_redirect( add_query_arg( 'oo_msg', $token, $redirect ) . '#oo-form' );
		exit;
	};

	$old = array(
		'name'    => isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '',
		'phone'   => isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '',
		'email'   => isset( $_POST['email'] ) ? sanitize_text_field( wp_unslash( $_POST['email'] ) ) : '',
		'message' => isset( $_POST['message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message'] ) ) : '',
	);

	// An expired nonce is a stale tab, not an attack. Say so in a way the
	// visitor can act on, and keep what they wrote.
	if ( ! isset( $_POST['oo_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['oo_nonce'] ) ), 'offlineops_contact_submit' ) ) {
		$fail( array( '_form' => __( 'این صفحه مدتی باز بوده است. لطفاً یک بار دیگر ارسال کنید.', 'offlineops' ) ), $old );
	}

	// Spam checks fail silently as success. Telling a bot why it was rejected
	// is how it learns to pass.
	$trap = isset( $_POST['oo_website'] ) ? trim( (string) wp_unslash( $_POST['oo_website'] ) ) : '';
	$t    = isset( $_POST['oo_t'] ) ? (int) wp_unslash( $_POST['oo_t'] ) : 0;
	$h    = isset( $_POST['oo_h'] ) ? (string) wp_unslash( $_POST['oo_h'] ) : '';
	$age  = time() - $t;

	$stamp_ok = $t > 0 && hash_equals( wp_hash( 'offlineops_cf_' . $t ), $h );

	if ( '' !== $trap || ! $stamp_ok || $age < OFFLINEOPS_CF_MIN_SECONDS || $age > OFFLINEOPS_CF_MAX_SECONDS ) {
		$token = offlineops_cf_put_state( array( 'sent' => true ) );
		wp_safe_redirect( add_query_arg( 'oo_msg', $token, $redirect ) . '#oo-form' );
		exit;
	}

	$errors = array();

	if ( '' === $old['name'] ) {
		$errors['name'] = __( 'نام خود را وارد کنید.', 'offlineops' );
	}

	$phone = offlineops_cf_clean_phone( $old['phone'] );
	if ( '' === $old['phone'] ) {
		$errors['phone'] = __( 'شماره تماس را وارد کنید.', 'offlineops' );
	} elseif ( false === $phone ) {
		$errors['phone'] = __( 'شماره تماس معتبر نیست. مثال: ۰۹۱۲۳۴۵۶۷۸۹', 'offlineops' );
	}

	// Optional, but a malformed address means the reply never arrives — so
	// it is worth stopping on rather than storing something undeliverable.
	$email = '';
	if ( '' !== $old['email'] ) {
		$email = sanitize_email( $old['email'] );
		if ( ! is_email( $email ) ) {
			$errors['email'] = __( 'ایمیل معتبر نیست.', 'offlineops' );
		}
	}

	if ( '' === $old['message'] ) {
		$errors['message'] = __( 'متن پیام را وارد کنید.', 'offlineops' );
	}

	if ( $errors ) {
		$fail( $errors, $old );
	}

	$post_id = wp_insert_post( array(
		'post_type'    => OFFLINEOPS_CF_CPT,
		'post_status'  => 'publish',
		'post_title'   => sprintf(
			/* translators: 1: sender name, 2: date. */
			__( '%1$s — %2$s', 'offlineops' ),
			$old['name'],
			wp_date( 'Y/m/d H:i' )
		),
		// In post_content as well as meta, so the admin search finds it.
		'post_content' => $old['message'],
	), true );

	if ( is_wp_error( $post_id ) ) {
		$fail( array( '_form' => __( 'ذخیره پیام ممکن نشد. لطفاً تلفنی تماس بگیرید.', 'offlineops' ) ), $old );
	}

	update_post_meta( $post_id, '_oo_name', $old['name'] );
	update_post_meta( $post_id, '_oo_phone', (string) $phone );
	update_post_meta( $post_id, '_oo_email', $email );

	// Stored first, mailed second — and the result recorded, so the admin
	// screen shows whether the copy actually left the server.
	$sent = offlineops_cf_notify( $old['name'], (string) $phone, $email, $old['message'] );
	update_post_meta( $post_id, '_oo_mail_sent', $sent ? 1 : 0 );

	$token = offlineops_cf_put_state( array( 'sent' => true ) );
	wp_safe_redirect( add_query_arg( 'oo_msg', $token, $redirect ) . '#oo-form' );
	exit;
}
add_action( 'admin_post_nopriv_offlineops_contact_submit', 'offlineops_cf_handle' );
add_action( 'admin_post_offlineops_contact_submit', 'offlineops_cf_handle' );

/**
 * Email a copy to the shop.
 *
 * The enquirer's address goes in Reply-To, never in From: a From header on a
 * domain the server cannot sign fails SPF and DKIM and lands the whole
 * message in spam.
 */
function offlineops_cf_notify( string $name, string $phone, string $email, string $message ): bool {
	$to = get_option( 'admin_email' );
	/** Lets the client send enquiries somewhere other than the admin address. */
	$to = apply_filters( 'offlineops_cf_recipient', $to );

	$subject = sprintf(
		/* translators: %s: sender name. */
		__( 'پیام تماس از %s', 'offlineops' ),
		$name
	);

	$lines = array(
		__( 'نام:', 'offlineops' ) . ' ' . $name,
		__( 'تلفن:', 'offlineops' ) . ' ' . $phone,
		__( 'ایمیل:', 'offlineops' ) . ' ' . ( $email ?: '—' ),
		'',
		__( 'پیام:', 'offlineops' ),
		$message,
		'',
		__( 'این پیام در پیشخوان، بخش «پیام‌های تماس» نیز ذخیره شده است.', 'offlineops' ),
	);

	$headers = array( 'Content-Type: text/plain; charset=UTF-8' );
	if ( $email ) {
		$headers[] = 'Reply-To: ' . $name . ' <' . $email . '>';
	}

	return (bool) wp_mail( $to, $subject, implode( "\n", $lines ), $headers );
}

/* ---------- Admin: reading enquiries ---------- */

function offlineops_cf_columns( array $cols ): array {
	return array(
		'cb'        => $cols['cb'] ?? '',
		'title'     => __( 'فرستنده', 'offlineops' ),
		'oo_phone'  => __( 'تلفن', 'offlineops' ),
		'oo_email'  => __( 'ایمیل', 'offlineops' ),
		'oo_msg'    => __( 'پیام', 'offlineops' ),
		'oo_mail'   => __( 'ایمیل اطلاع‌رسانی', 'offlineops' ),
		'date'      => __( 'تاریخ', 'offlineops' ),
	);
}
add_filter( 'manage_' . OFFLINEOPS_CF_CPT . '_posts_columns', 'offlineops_cf_columns' );

function offlineops_cf_column( string $col, int $post_id ): void {
	switch ( $col ) {
		case 'oo_phone':
			$phone = (string) get_post_meta( $post_id, '_oo_phone', true );
			if ( $phone ) {
				printf( '<a href="tel:%1$s" dir="ltr">%1$s</a>', esc_attr( $phone ) );
			}
			break;
		case 'oo_email':
			$email = (string) get_post_meta( $post_id, '_oo_email', true );
			echo $email
				? sprintf( '<a href="mailto:%1$s" dir="ltr">%1$s</a>', esc_attr( $email ) )
				: '—';
			break;
		case 'oo_msg':
			echo esc_html( wp_trim_words( (string) get_post_field( 'post_content', $post_id ), 14, '…' ) );
			break;
		case 'oo_mail':
			// The single most useful column on a fresh server: it is how you
			// find out that mail is silently not going anywhere.
			$sent = get_post_meta( $post_id, '_oo_mail_sent', true );
			if ( '' === $sent ) {
				echo '—';
			} elseif ( $sent ) {
				echo '<span style="color:#1f6f5c">' . esc_html__( 'ارسال شد', 'offlineops' ) . '</span>';
			} else {
				echo '<strong style="color:#9c2f2f">' . esc_html__( 'ارسال نشد', 'offlineops' ) . '</strong>';
			}
			break;
	}
}
add_action( 'manage_' . OFFLINEOPS_CF_CPT . '_posts_custom_column', 'offlineops_cf_column', 10, 2 );

/** A read-only panel, because an enquiry is a record and not a draft. */
function offlineops_cf_meta_box(): void {
	add_meta_box(
		'offlineops_cf_detail',
		__( 'جزئیات پیام', 'offlineops' ),
		static function ( WP_Post $post ): void {
			$phone = (string) get_post_meta( $post->ID, '_oo_phone', true );
			$email = (string) get_post_meta( $post->ID, '_oo_email', true );
			$rows  = array(
				__( 'نام', 'offlineops' )  => esc_html( (string) get_post_meta( $post->ID, '_oo_name', true ) ),
				__( 'تلفن', 'offlineops' ) => $phone ? '<a href="tel:' . esc_attr( $phone ) . '" dir="ltr">' . esc_html( $phone ) . '</a>' : '—',
				__( 'ایمیل', 'offlineops' ) => $email ? '<a href="mailto:' . esc_attr( $email ) . '" dir="ltr">' . esc_html( $email ) . '</a>' : '—',
			);
			echo '<table class="widefat striped" style="max-width:40em"><tbody>';
			foreach ( $rows as $label => $value ) {
				printf(
					'<tr><th scope="row" style="width:8em">%s</th><td>%s</td></tr>',
					esc_html( $label ),
					$value // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
				);
			}
			echo '</tbody></table>';
			echo '<h4 style="margin-block-end:.4em">' . esc_html__( 'پیام', 'offlineops' ) . '</h4>';
			echo '<div style="white-space:pre-wrap;background:#fff;border:1px solid #dcdcde;border-radius:4px;padding:12px;max-width:40em">';
			echo esc_html( $post->post_content );
			echo '</div>';
		},
		OFFLINEOPS_CF_CPT,
		'normal',
		'high'
	);
}
add_action( 'add_meta_boxes_' . OFFLINEOPS_CF_CPT, 'offlineops_cf_meta_box' );

/**
 * Warn, once, where it is relevant, that mail is going nowhere.
 *
 * A contact form that stores but never delivers looks like it works, which is
 * exactly how enquiries get missed for a fortnight.
 */
function offlineops_cf_mail_notice(): void {
	$screen = get_current_screen();
	if ( ! $screen || OFFLINEOPS_CF_CPT !== $screen->post_type ) {
		return;
	}
	$failed = get_posts( array(
		'post_type'      => OFFLINEOPS_CF_CPT,
		'posts_per_page' => 1,
		'fields'         => 'ids',
		'meta_key'       => '_oo_mail_sent',
		'meta_value'     => '0',
	) );
	if ( ! $failed ) {
		return;
	}
	printf(
		'<div class="notice notice-warning"><p>%s</p></div>',
		esc_html__( 'برای بعضی پیام‌ها ایمیل اطلاع‌رسانی ارسال نشده است. تا زمانی که SMTP تنظیم نشود، پیام‌ها فقط در همین صفحه ذخیره می‌شوند.', 'offlineops' )
	);
}
add_action( 'admin_notices', 'offlineops_cf_mail_notice' );

/** Flush rewrites once on activation; the CPT has none, but the menu needs the cap map. */
function offlineops_cf_activate(): void {
	offlineops_cf_register_cpt();
	flush_rewrite_rules();
}
// A theme cannot use register_activation_hook; this is the same moment.
add_action( 'after_switch_theme', 'offlineops_cf_activate' );
