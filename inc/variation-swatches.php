<?php
/**
 * Variation swatches — colour and label, no plugin.
 *
 * WooCommerce ships dropdowns only. Rather than add a swatch plugin (an
 * upsell-driven dependency the client inherits and that breaks on Woo
 * updates), this keeps Woo's own <select> in the DOM but visually hidden and
 * drives it from the swatches. Every piece of Woo's variation logic — price
 * updates, stock state, gallery swapping, add-to-cart validation — keeps
 * working untouched, because as far as Woo is concerned the select is still
 * the control.
 *
 * Swatch type is per-attribute, set on the attribute edit screen:
 *   Products > Attributes > (edit) > Display type
 * Colours are set per-term: Products > Attributes > Configure terms.
 *
 * @package OfflineOps
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const OFFLINEOPS_SWATCH_META = 'offlineops_swatch_color';
const OFFLINEOPS_SWATCH_TYPE = 'offlineops_swatch_type';

/* -------------------------------------------------------------------------
 * Admin: swatch type per attribute
 * ---------------------------------------------------------------------- */

/**
 * Add a "Display type" select to the Add/Edit Attribute screens.
 *
 * Woo has no hook on these screens, so the field is injected with a small
 * inline script. Saving is handled on the woocommerce_attribute_* actions,
 * which do exist.
 */
function offlineops_attribute_type_field(): void {
	$screen = get_current_screen();
	if ( ! $screen || 'product_page_product_attributes' !== $screen->id ) {
		return;
	}
	$edit_id = isset( $_GET['edit'] ) ? absint( $_GET['edit'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$current = $edit_id ? get_option( OFFLINEOPS_SWATCH_TYPE . '_' . $edit_id, 'select' ) : 'select';
	?>
	<script>
	( function () {
		var form = document.querySelector( 'form#addtag, form#edittag, .wc-attribute-form, form[id*="attribute"]' ),
			anchor = document.querySelector( '#attribute_orderby' );
		if ( ! anchor ) { return; }
		var row = anchor.closest( 'tr, .form-field' );
		if ( ! row ) { return; }

		var opts = <?php echo wp_json_encode( array(
			'select' => __( 'Dropdown (default)', 'offlineops' ),
			'color'  => __( 'Colour swatches', 'offlineops' ),
			'label'  => __( 'Label swatches', 'offlineops' ),
		) ); ?>;
		var current = <?php echo wp_json_encode( $current ); ?>;

		var clone = row.cloneNode( false ),
			isTable = row.tagName === 'TR',
			html = '';

		var select = '<select name="offlineops_swatch_type" id="offlineops_swatch_type">';
		Object.keys( opts ).forEach( function ( k ) {
			select += '<option value="' + k + '"' + ( k === current ? ' selected' : '' ) + '>' + opts[ k ] + '</option>';
		} );
		select += '</select>';

		var label = <?php echo wp_json_encode( __( 'Display type', 'offlineops' ) ); ?>,
			help  = <?php echo wp_json_encode( __( 'How this attribute appears on the product page.', 'offlineops' ) ); ?>;

		if ( isTable ) {
			html = '<th scope="row"><label for="offlineops_swatch_type">' + label + '</label></th>' +
			       '<td>' + select + '<p class="description">' + help + '</p></td>';
		} else {
			html = '<label for="offlineops_swatch_type">' + label + '</label>' + select +
			       '<p class="description">' + help + '</p>';
		}
		clone.innerHTML = html;
		row.parentNode.insertBefore( clone, row.nextSibling );
	}() );
	</script>
	<?php
}
add_action( 'admin_footer', 'offlineops_attribute_type_field' );

function offlineops_save_attribute_type( int $id ): void {
	if ( ! current_user_can( 'manage_product_terms' ) ) {
		return;
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Woo verifies before firing this action.
	$type = isset( $_POST['offlineops_swatch_type'] ) ? sanitize_key( wp_unslash( $_POST['offlineops_swatch_type'] ) ) : 'select';
	if ( ! in_array( $type, array( 'select', 'color', 'label' ), true ) ) {
		$type = 'select';
	}
	update_option( OFFLINEOPS_SWATCH_TYPE . '_' . $id, $type );
}
add_action( 'woocommerce_attribute_added', 'offlineops_save_attribute_type' );
add_action( 'woocommerce_attribute_updated', 'offlineops_save_attribute_type' );

/** Look up the configured swatch type for a taxonomy like "pa_color". */
function offlineops_swatch_type( string $taxonomy ): string {
	$id = wc_attribute_taxonomy_id_by_name( $taxonomy );
	if ( ! $id ) {
		return 'select';
	}
	return (string) get_option( OFFLINEOPS_SWATCH_TYPE . '_' . $id, 'select' );
}

/* -------------------------------------------------------------------------
 * Admin: colour picker per term
 * ---------------------------------------------------------------------- */

/**
 * Attach a colour field to every attribute taxonomy configured as colour type.
 */
function offlineops_term_color_fields(): void {
	foreach ( wc_get_attribute_taxonomies() as $tax ) {
		$taxonomy = wc_attribute_taxonomy_name( $tax->attribute_name );
		if ( 'color' !== offlineops_swatch_type( $taxonomy ) ) {
			continue;
		}
		add_action( "{$taxonomy}_add_form_fields", 'offlineops_term_color_add' );
		add_action( "{$taxonomy}_edit_form_fields", 'offlineops_term_color_edit' );
		add_action( "created_{$taxonomy}", 'offlineops_term_color_save' );
		add_action( "edited_{$taxonomy}", 'offlineops_term_color_save' );
	}
}
add_action( 'admin_init', 'offlineops_term_color_fields' );

function offlineops_term_color_add(): void {
	?>
	<div class="form-field">
		<label for="<?php echo esc_attr( OFFLINEOPS_SWATCH_META ); ?>"><?php esc_html_e( 'Swatch colour', 'offlineops' ); ?></label>
		<input type="text" name="<?php echo esc_attr( OFFLINEOPS_SWATCH_META ); ?>" id="<?php echo esc_attr( OFFLINEOPS_SWATCH_META ); ?>" value="" class="offlineops-term-color">
		<p><?php esc_html_e( 'The colour shown on the product page for this option.', 'offlineops' ); ?></p>
	</div>
	<?php
}

function offlineops_term_color_edit( WP_Term $term ): void {
	$value = get_term_meta( $term->term_id, OFFLINEOPS_SWATCH_META, true );
	?>
	<tr class="form-field">
		<th scope="row"><label for="<?php echo esc_attr( OFFLINEOPS_SWATCH_META ); ?>"><?php esc_html_e( 'Swatch colour', 'offlineops' ); ?></label></th>
		<td>
			<input type="text" name="<?php echo esc_attr( OFFLINEOPS_SWATCH_META ); ?>" id="<?php echo esc_attr( OFFLINEOPS_SWATCH_META ); ?>" value="<?php echo esc_attr( $value ); ?>" class="offlineops-term-color">
			<p class="description"><?php esc_html_e( 'The colour shown on the product page for this option.', 'offlineops' ); ?></p>
		</td>
	</tr>
	<?php
}

function offlineops_term_color_save( int $term_id ): void {
	if ( ! current_user_can( 'manage_product_terms' ) ) {
		return;
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- core verifies before firing this action.
	if ( ! isset( $_POST[ OFFLINEOPS_SWATCH_META ] ) ) {
		return;
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Missing
	$color = sanitize_hex_color( wp_unslash( $_POST[ OFFLINEOPS_SWATCH_META ] ) );
	if ( $color ) {
		update_term_meta( $term_id, OFFLINEOPS_SWATCH_META, $color );
	} else {
		delete_term_meta( $term_id, OFFLINEOPS_SWATCH_META );
	}
}

/** Colour picker on the attribute term screens. */
function offlineops_term_admin_assets( string $hook ): void {
	if ( 'edit-tags.php' !== $hook && 'term.php' !== $hook ) {
		return;
	}
	wp_enqueue_style( 'wp-color-picker' );
	wp_add_inline_script(
		'wp-color-picker',
		'jQuery(function($){ $(".offlineops-term-color").wpColorPicker(); });'
	);
	wp_enqueue_script( 'wp-color-picker' );
}
add_action( 'admin_enqueue_scripts', 'offlineops_term_admin_assets' );

/* -------------------------------------------------------------------------
 * Front end
 * ---------------------------------------------------------------------- */

/**
 * Render swatches alongside Woo's select.
 *
 * The select is kept and only visually hidden, so Woo's own variation script
 * continues to drive price, stock, gallery and validation from it.
 */
function offlineops_render_swatches( string $html, array $args ): string {
	$taxonomy = $args['attribute'] ?? '';
	$type     = $taxonomy ? offlineops_swatch_type( $taxonomy ) : 'select';

	if ( 'select' === $type || empty( $args['options'] ) || ! taxonomy_exists( $taxonomy ) ) {
		return $html;
	}

	$product  = $args['product'] ?? null;
	$selected = $args['selected'] ?? '';
	$terms    = wc_get_product_terms( $product ? $product->get_id() : 0, $taxonomy, array( 'fields' => 'all' ) );
	if ( empty( $terms ) ) {
		return $html;
	}

	$buttons = '';
	$has_color = false;
	foreach ( $terms as $term ) {
		if ( ! in_array( $term->slug, $args['options'], true ) ) {
			continue;
		}
		$is_sel = ( $selected === $term->slug );
		$color  = 'color' === $type ? sanitize_hex_color( get_term_meta( $term->term_id, OFFLINEOPS_SWATCH_META, true ) ) : '';
		$has_color = $has_color || $color;

		$inner = $color
			? sprintf( '<span class="oo-swatch__chip" style="background:%s"></span>', esc_attr( $color ) )
			: esc_html( $term->name );

		$buttons .= sprintf(
			'<button type="button" class="oo-swatch oo-swatch--%1$s%2$s" data-value="%3$s" title="%4$s" aria-pressed="%5$s">%6$s<span class="screen-reader-text">%4$s</span></button>',
			$color ? 'color' : 'label',
			$is_sel ? ' is-selected' : '',
			esc_attr( $term->slug ),
			esc_attr( $term->name ),
			$is_sel ? 'true' : 'false',
			$inner // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts above.
		);
	}

	if ( '' === $buttons || ( 'color' === $type && ! $has_color ) ) {
		return $html;
	}

	return sprintf(
		'<div class="oo-swatches" data-attribute="%s" role="group">%s</div>%s',
		esc_attr( $taxonomy ),
		$buttons, // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts above.
		$html
	);
}
add_filter( 'woocommerce_dropdown_variation_attribute_options_html', 'offlineops_render_swatches', 10, 2 );

/** Swatch behaviour, only on variable product pages. */
function offlineops_swatch_assets(): void {
	if ( ! is_product() ) {
		return;
	}
	global $product;
	if ( ! $product instanceof WC_Product || ! $product->is_type( 'variable' ) ) {
		return;
	}
	wp_enqueue_script(
		'offlineops-swatches',
		OFFLINEOPS_URI . '/assets/js/swatches.js',
		array( 'wc-add-to-cart-variation' ),
		OFFLINEOPS_VERSION,
		true
	);
}
add_action( 'wp_enqueue_scripts', 'offlineops_swatch_assets', 20 );
