<?php
/**
 * Store Settings — the client-facing options page.
 *
 * Built on the WordPress Settings API rather than ACF so the handed-over site
 * carries no plugin licence and nothing to renew. Everything lives in a single
 * option row (an array) to keep wp_options tidy.
 *
 * @package Hirbod
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const HIRBOD_OPTION    = 'hirbod_settings';
const HIRBOD_GROUP     = 'hirbod_settings_group';
/** Editors get this cap below, so the client never needs an admin account. */
const HIRBOD_CAP       = 'edit_theme_options';

/**
 * Field definitions. The single source of truth: the form, the sanitizer and
 * the defaults are all generated from this, so adding a field means editing
 * one array.
 *
 * type: text | textarea | url | email | color | media | checkbox
 */
function hirbod_fields(): array {
	return array(
		'brand' => array(
			'title'  => __( 'Brand', 'hirbod' ),
			'desc'   => __( 'Logo and the two colours the site is built from.', 'hirbod' ),
			'fields' => array(
				'logo'          => array( 'type' => 'media',  'label' => __( 'Logo', 'hirbod' ), 'default' => 0 ),
				'logo_width'    => array( 'type' => 'text',   'label' => __( 'Logo width (px)', 'hirbod' ), 'default' => '150' ),
				'color_primary' => array( 'type' => 'color',  'label' => __( 'Primary colour', 'hirbod' ), 'default' => '#1f6f5c' ),
				'color_accent'  => array( 'type' => 'color',  'label' => __( 'Accent colour', 'hirbod' ), 'default' => '#c2703d' ),
			),
		),
		'announcement' => array(
			'title'  => __( 'Announcement bar', 'hirbod' ),
			'desc'   => __( 'The strip above the header. Leave disabled to hide it.', 'hirbod' ),
			'fields' => array(
				'announce_on'   => array( 'type' => 'checkbox', 'label' => __( 'Show announcement bar', 'hirbod' ), 'default' => 0 ),
				'announce_text' => array( 'type' => 'text',     'label' => __( 'Text', 'hirbod' ), 'default' => '' ),
				'announce_url'  => array( 'type' => 'url',      'label' => __( 'Link (optional)', 'hirbod' ), 'default' => '' ),
			),
		),
		'slider' => array(
			'title'  => __( 'اسلایدر صفحه اصلی', 'hirbod' ),
			'desc'   => __( 'Up to four slides. Leave a slide\'s image empty to skip it. Fixed slots rather than an add/remove repeater: fewer moving parts, and nothing for a client to break.', 'hirbod' ),
			'fields' => hirbod_slide_fields(),
		),
		'contact' => array(
			'title'  => __( 'Contact', 'hirbod' ),
			'desc'   => __( 'Shown in the footer and on the contact page.', 'hirbod' ),
			'fields' => array(
				'phone'   => array( 'type' => 'text',     'label' => __( 'Phone', 'hirbod' ), 'default' => '' ),
				'email'   => array( 'type' => 'email',    'label' => __( 'Email', 'hirbod' ), 'default' => '' ),
				'address' => array( 'type' => 'textarea', 'label' => __( 'Address', 'hirbod' ), 'default' => '' ),
			),
		),
		'social' => array(
			'title'  => __( 'Social links', 'hirbod' ),
			'desc'   => __( 'Leave a field empty to hide that icon.', 'hirbod' ),
			'fields' => array(
				'instagram' => array( 'type' => 'url', 'label' => 'Instagram', 'default' => '' ),
				'telegram'  => array( 'type' => 'url', 'label' => 'Telegram',  'default' => '' ),
				'whatsapp'  => array( 'type' => 'url', 'label' => 'WhatsApp',  'default' => '' ),
				'linkedin'  => array( 'type' => 'url', 'label' => 'LinkedIn',  'default' => '' ),
			),
		),
		'footer' => array(
			'title'  => __( 'Footer', 'hirbod' ),
			'fields' => array(
				'copyright' => array( 'type' => 'text', 'label' => __( 'Copyright line', 'hirbod' ), 'default' => '' ),
			),
		),
	);
}


/**
 * Slide fields, generated so four slots stay identical and adding a fifth is
 * a one-character change.
 */
function hirbod_slide_fields(): array {
	$out = array();
	for ( $i = 1; $i <= 4; $i++ ) {
		/* translators: %d: slide number. */
		$n = sprintf( __( 'اسلاید %d', 'hirbod' ), $i );
		$out[ "slide{$i}_image" ] = array( 'type' => 'media',    'label' => $n . ' — ' . __( 'تصویر', 'hirbod' ),      'default' => 0 );
		$out[ "slide{$i}_title" ] = array( 'type' => 'text',     'label' => $n . ' — ' . __( 'عنوان', 'hirbod' ),      'default' => '' );
		$out[ "slide{$i}_text" ]  = array( 'type' => 'textarea', 'label' => $n . ' — ' . __( 'توضیح', 'hirbod' ),      'default' => '' );
		$out[ "slide{$i}_cta" ]   = array( 'type' => 'text',     'label' => $n . ' — ' . __( 'متن دکمه', 'hirbod' ),   'default' => '' );
		$out[ "slide{$i}_url" ]   = array( 'type' => 'url',      'label' => $n . ' — ' . __( 'لینک دکمه', 'hirbod' ),  'default' => '' );
	}
	return $out;
}

/**
 * Slides that are actually filled in, in order.
 */
function hirbod_slides(): array {
	$slides = array();
	for ( $i = 1; $i <= 4; $i++ ) {
		$img   = absint( hirbod_option( "slide{$i}_image" ) );
		$title = trim( (string) hirbod_option( "slide{$i}_title" ) );
		// A slide needs something to show; an empty slot is simply skipped.
		if ( ! $img && '' === $title ) {
			continue;
		}
		$slides[] = array(
			'image' => $img,
			'title' => $title,
			'text'  => trim( (string) hirbod_option( "slide{$i}_text" ) ),
			'cta'   => trim( (string) hirbod_option( "slide{$i}_cta" ) ),
			'url'   => (string) hirbod_option( "slide{$i}_url" ),
		);
	}
	return $slides;
}

/** Flattened slug => definition map. */
function hirbod_flat_fields(): array {
	$flat = array();
	foreach ( hirbod_fields() as $section ) {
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
function hirbod_option( string $key ) {
	static $cache = null;
	if ( null === $cache ) {
		$cache = get_option( HIRBOD_OPTION, array() );
		if ( ! is_array( $cache ) ) {
			$cache = array();
		}
	}
	$defs = hirbod_flat_fields();
	if ( isset( $cache[ $key ] ) && '' !== $cache[ $key ] ) {
		return $cache[ $key ];
	}
	return $defs[ $key ]['default'] ?? '';
}

/** Let Editors reach the page, so the client never needs an administrator login. */
function hirbod_grant_cap(): void {
	$role = get_role( 'editor' );
	if ( $role && ! $role->has_cap( HIRBOD_CAP ) ) {
		$role->add_cap( HIRBOD_CAP );
	}
}
add_action( 'after_switch_theme', 'hirbod_grant_cap' );

/** Top-level menu — discoverable for a non-technical client. */
function hirbod_menu(): void {
	add_menu_page(
		__( 'Store Settings', 'hirbod' ),
		__( 'Store Settings', 'hirbod' ),
		HIRBOD_CAP,
		'hirbod-settings',
		'hirbod_render_page',
		'dashicons-admin-customizer',
		59
	);
}
add_action( 'admin_menu', 'hirbod_menu' );

function hirbod_register_settings(): void {
	register_setting( HIRBOD_GROUP, HIRBOD_OPTION, array(
		'type'              => 'array',
		'sanitize_callback' => 'hirbod_sanitize',
		'default'           => array(),
	) );

	foreach ( hirbod_fields() as $section_slug => $section ) {
		add_settings_section(
			"hirbod_{$section_slug}",
			$section['title'],
			static function () use ( $section ) {
				if ( ! empty( $section['desc'] ) ) {
					echo '<p class="description">' . esc_html( $section['desc'] ) . '</p>';
				}
			},
			'hirbod-settings'
		);

		foreach ( $section['fields'] as $slug => $def ) {
			add_settings_field(
				$slug,
				esc_html( $def['label'] ),
				'hirbod_render_field',
				'hirbod-settings',
				"hirbod_{$section_slug}",
				array( 'slug' => $slug, 'def' => $def, 'label_for' => "hirbod_{$slug}" )
			);
		}
	}
}
add_action( 'admin_init', 'hirbod_register_settings' );

/**
 * Sanitize every field according to its declared type.
 *
 * @param mixed $input Raw POST payload.
 * @return array
 */
function hirbod_sanitize( $input ): array {
	$clean = array();
	if ( ! is_array( $input ) ) {
		return $clean;
	}

	foreach ( hirbod_flat_fields() as $slug => $def ) {
		$raw = $input[ $slug ] ?? '';

		switch ( $def['type'] ) {
			case 'checkbox':
				$clean[ $slug ] = empty( $raw ) ? 0 : 1;
				break;
			case 'media':
				$clean[ $slug ] = absint( $raw );
				break;
			case 'color':
				$hex            = sanitize_hex_color( $raw );
				$clean[ $slug ] = $hex ?: $def['default'];
				break;
			case 'url':
				$clean[ $slug ] = esc_url_raw( trim( $raw ) );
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
	return $clean;
}

/** Render one field row. */
function hirbod_render_field( array $args ): void {
	$slug  = $args['slug'];
	$def   = $args['def'];
	$name  = HIRBOD_OPTION . "[{$slug}]";
	$id    = "hirbod_{$slug}";
	$value = hirbod_option( $slug );

	switch ( $def['type'] ) {
		case 'checkbox':
			printf(
				'<label><input type="checkbox" id="%s" name="%s" value="1" %s> %s</label>',
				esc_attr( $id ),
				esc_attr( $name ),
				checked( 1, (int) $value, false ),
				esc_html__( 'Enabled', 'hirbod' )
			);
			break;

		case 'textarea':
			printf(
				'<textarea id="%s" name="%s" rows="3" class="large-text">%s</textarea>',
				esc_attr( $id ),
				esc_attr( $name ),
				esc_textarea( $value )
			);
			break;

		case 'color':
			printf(
				'<input type="text" id="%s" name="%s" value="%s" class="hirbod-color" data-default-color="%s">',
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
				'<div class="hirbod-media" data-target="%1$s">
					<div class="hirbod-media-preview">%2$s</div>
					<input type="hidden" id="%1$s" name="%3$s" value="%4$d">
					<button type="button" class="button hirbod-media-pick">%5$s</button>
					<button type="button" class="button-link hirbod-media-clear" %6$s>%7$s</button>
				</div>',
				esc_attr( $id ),
				$img, // phpcs:ignore WordPress.Security.EscapeOutput -- wp_get_attachment_image() is safe.
				esc_attr( $name ),
				(int) $value,
				esc_html__( 'Choose image', 'hirbod' ),
				$value ? '' : 'style="display:none"',
				esc_html__( 'Remove', 'hirbod' )
			);
			break;

		default:
			printf(
				'<input type="%s" id="%s" name="%s" value="%s" class="regular-text">',
				esc_attr( 'url' === $def['type'] ? 'url' : ( 'email' === $def['type'] ? 'email' : 'text' ) ),
				esc_attr( $id ),
				esc_attr( $name ),
				esc_attr( $value )
			);
	}
}

function hirbod_render_page(): void {
	if ( ! current_user_can( HIRBOD_CAP ) ) {
		wp_die( esc_html__( 'You do not have permission to edit these settings.', 'hirbod' ) );
	}
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Store Settings', 'hirbod' ); ?></h1>
		<p class="description" style="max-width:48em">
			<?php esc_html_e( 'These settings apply across the whole site. Page content is edited on each page itself.', 'hirbod' ); ?>
		</p>
		<form method="post" action="options.php">
			<?php
			settings_fields( HIRBOD_GROUP );
			do_settings_sections( 'hirbod-settings' );
			submit_button();
			?>
		</form>
	</div>
	<?php
}

/** Colour picker + media modal, only on our page. */
function hirbod_admin_assets( string $hook ): void {
	if ( 'toplevel_page_hirbod-settings' !== $hook ) {
		return;
	}
	wp_enqueue_media();
	wp_enqueue_style( 'wp-color-picker' );
	wp_enqueue_script(
		'hirbod-admin',
		HIRBOD_URI . '/assets/js/admin-settings.js',
		array( 'jquery', 'wp-color-picker' ),
		HIRBOD_VERSION,
		true
	);
}
add_action( 'admin_enqueue_scripts', 'hirbod_admin_assets' );
