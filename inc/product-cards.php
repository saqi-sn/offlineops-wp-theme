<?php
/**
 * PHP product cards inside the theme's WooCommerce collections.
 *
 * @package OfflineOps
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Keep Woo's collection queries, filters and pagination, but skip card hydration. */
function offlineops_product_template_args( array $args, string $name ): array {
	if ( 'woocommerce/product-template' !== $name || ! is_callable( $args['render_callback'] ?? null ) ) {
		return $args;
	}

	$original = $args['render_callback'];
	$args['attributes']['offlineopsCards'] = array( 'type' => 'boolean' );
	$args['render_callback'] = static function ( $attrs, $content, $block ) use ( $original ) {
		if ( empty( $attrs['offlineopsCards'] ) || ! class_exists( Automattic\WooCommerce\Blocks\BlockTypes\ProductCollection\Utils::class ) ) {
			return $original( $attrs, $content, $block );
		}

		return offlineops_render_product_cards( $block );
	};

	return $args;
}
add_filter( 'register_block_type_args', 'offlineops_product_template_args', 10, 2 );

function offlineops_render_product_cards( WP_Block $block ): string {
	$query = Automattic\WooCommerce\Blocks\BlockTypes\ProductCollection\Utils::prepare_and_execute_query( $block );
	if ( empty( $query->posts ) ) {
		return '';
	}

	$columns          = max( 1, (int) ( $block->context['displayLayout']['columns'] ?? 3 ) );
	$show_categories  = (bool) offlineops_option( 'card_categories' );
	$show_rating      = offlineops_option( 'card_rating' ) && wc_review_ratings_enabled();
	$show_swatches    = (bool) offlineops_option( 'card_swatches' );
	$previous_product = $GLOBALS['product'] ?? null;

	ob_start();
	try {
		foreach ( $query->posts as $post ) {
			$product = wc_get_product( $post );
			if ( ! $product ) {
				continue;
			}

			$GLOBALS['product'] = $product;
			offlineops_render_product_card( $product, $show_categories, $show_rating, $show_swatches );
		}
	} finally {
		$GLOBALS['product'] = $previous_product;
		$cards = (string) ob_get_clean();
	}

	if ( '' === $cards ) {
		return '';
	}

	return sprintf(
		'<ul %s>%s</ul>',
		get_block_wrapper_attributes( array(
			'class'              => 'wc-block-product-template wc-block-product-template__responsive columns-' . $columns,
			'data-wp-on--scroll' => 'actions.watchScroll',
			'data-wp-init'       => 'callbacks.initResizeObserver',
		) ),
		$cards
	);
}

function offlineops_render_product_card( WC_Product $product, bool $show_categories, bool $show_rating, bool $show_swatches, bool $allow_ajax = true ): void {
	$id       = $product->get_id();
	$url      = $product->get_permalink();
	$title    = get_the_title( $id );
	$rating   = $show_rating && $product->get_reviews_allowed() ? $product->get_average_rating() : 0;
	$discount     = offlineops_product_discount_percent( $product );
	$out_of_stock = ! $product->is_in_stock();
	$badge_class  = 'oo-card__badges' . ( $out_of_stock ? ' is-out-of-stock' : '' );
	?>
	<li class="wc-block-product product" data-wp-key="product-item-<?php echo esc_attr( $id ); ?>">
		<div class="wc-block-components-product-image oo-card__media">
			<a href="<?php echo esc_url( $url ); ?>" aria-label="<?php echo esc_attr( $title ); ?>">
				<?php echo wp_kses_post( $product->get_image( 'woocommerce_thumbnail', array( 'alt' => '' ) ) ); ?>
			</a>
			<?php if ( $discount > 0 || $out_of_stock ) : ?>
				<div class="<?php echo esc_attr( $badge_class ); ?>">
					<?php if ( $discount > 0 ) : ?>
						<span class="wc-block-components-product-sale-badge">
							<?php /* translators: %s: discount percentage as a number. */ ?>
							<?php echo esc_html( sprintf( $product->is_type( 'variable' ) ? __( 'تا %s٪ تخفیف', 'offlineops' ) : __( '%s٪ تخفیف', 'offlineops' ), number_format_i18n( $discount ) ) ); ?>
						</span>
					<?php endif; ?>
					<?php if ( $out_of_stock ) : ?>
						<span class="oo-card__stock-badge"><?php esc_html_e( 'ناموجود', 'offlineops' ); ?></span>
					<?php endif; ?>
				</div>
			<?php endif; ?>
		</div>
		<div class="oo-card__body">
			<div class="oo-card__head">
				<h3 class="oo-card__title has-sm-font-size"><a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $title ); ?></a></h3>
				<?php if ( $rating > 0 ) : ?>
					<span class="oo-card__rating has-xs-font-size" role="img" aria-label="<?php echo esc_attr( sprintf( __( 'Rated %s out of 5', 'woocommerce' ), $rating ) ); ?>">
						<span aria-hidden="true">★ <?php echo esc_html( number_format_i18n( (float) $rating, 1 ) ); ?></span>
					</span>
				<?php endif; ?>
			</div>
			<?php if ( $show_categories ) : ?>
				<?php echo wp_kses_post( wc_get_product_category_list( $id, '، ', '<div class="oo-card__cat has-xs-font-size has-muted-color">', '</div>' ) ); ?>
			<?php endif; ?>
			<div class="oo-card__foot">
				<div class="wc-block-components-product-price has-sm-font-size"><?php echo wp_kses_post( $product->get_price_html() ); ?></div>
				<?php if ( $show_swatches ) : ?>
					<?php echo offlineops_product_card_swatches( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by the renderer. ?>
				<?php endif; ?>
			</div>
		</div>
		<div class="wp-block-button wc-block-components-product-button oo-card__cta has-xs-font-size">
			<?php
			woocommerce_template_loop_add_to_cart( array(
				'class'                 => offlineops_product_card_button_class( $product, $allow_ajax ),
				// A product can appear in multiple rows; Woo's description ID is product-scoped.
				'aria_describedby_text' => null,
			) );
			?>
		</div>
	</li>
	<?php
}

function offlineops_product_discount_percent( WC_Product $product ): int {
	$percentage = static function ( $regular, $sale ): int {
		if ( ! is_numeric( $regular ) || ! is_numeric( $sale ) || $regular <= 0 || $sale < 0 || $sale >= $regular ) {
			return 0;
		}
		return max( 1, (int) round( ( 1 - ( $sale / $regular ) ) * 100 ) );
	};

	if ( ! $product->is_type( 'variable' ) ) {
		return $product->is_on_sale() ? $percentage( $product->get_regular_price(), $product->get_sale_price() ) : 0;
	}

	// Compare each active sale with the regular price of that same variation.
	$prices  = $product->get_variation_prices();
	$maximum = 0;
	foreach ( $prices['sale_price'] as $id => $sale ) {
		$maximum = max( $maximum, $percentage( $prices['regular_price'][ $id ], $sale ) );
	}
	return $maximum;
}

/** Return the same product-card markup for the header's live search. */
function offlineops_product_search( WP_REST_Request $request ): WP_REST_Response {
	$term = sanitize_text_field( (string) $request->get_param( 'q' ) );
	if ( 1 !== preg_match( '/^.{2,100}$/us', $term ) ) {
		return new WP_REST_Response( array( 'html' => '', 'count' => 0 ) );
	}

	$visibility = wc_get_product_visibility_term_ids();
	$excluded   = array( $visibility['exclude-from-search'] );
	if ( 'yes' === get_option( 'woocommerce_hide_out_of_stock_items' ) ) {
		$excluded[] = $visibility['outofstock'];
	}
	$query = new WP_Query( array(
		'post_type'      => 'product',
		'post_status'    => 'publish',
		's'              => $term,
		'posts_per_page' => 6,
		'no_found_rows'  => true,
		'has_password'   => false,
		'tax_query'      => array( array(
			'taxonomy' => 'product_visibility',
			'field'    => 'term_taxonomy_id',
			'terms'    => $excluded,
			'operator' => 'NOT IN',
		) ),
	) );
	$show_categories = (bool) offlineops_option( 'card_categories' );
	$show_rating     = offlineops_option( 'card_rating' ) && wc_review_ratings_enabled();
	$show_swatches   = (bool) offlineops_option( 'card_swatches' );
	$previous        = $GLOBALS['product'] ?? null;
	$add_to_cart_url = static function ( string $url, WC_Product $product ): string {
		// Woo's simple-product fallback normally points back to the current request (our REST route).
		if ( $product->is_type( 'simple' ) && $product->is_purchasable() && $product->is_in_stock() ) {
			return add_query_arg( 'add-to-cart', $product->get_id(), $product->get_permalink() );
		}
		return $url;
	};
	add_filter( 'woocommerce_product_add_to_cart_url', $add_to_cart_url, 10, 2 );
	ob_start();
	$count = 0;
	try {
		foreach ( $query->posts as $post ) {
			$product = wc_get_product( $post->ID );
			if ( ! $product ) {
				continue;
			}
			$GLOBALS['product'] = $product;
			// Search also runs on non-shop pages that intentionally omit Woo's AJAX scripts.
			offlineops_render_product_card( $product, $show_categories, $show_rating, $show_swatches, false );
			++$count;
		}
	} finally {
		remove_filter( 'woocommerce_product_add_to_cart_url', $add_to_cart_url, 10 );
		$GLOBALS['product'] = $previous;
		$cards = (string) ob_get_clean();
	}
	return rest_ensure_response( array(
		'html'  => $cards ? '<ul class="wc-block-product-template oo-search__grid">' . $cards . '</ul>' : '',
		'count' => $count,
				/* translators: %s: number of product previews shown. */
				'summary' => sprintf( _n( '%s محصول در پیش‌نمایش', '%s محصول در پیش‌نمایش', $count, 'offlineops' ), number_format_i18n( $count ) ),
	) );
}

add_action( 'rest_api_init', static function (): void {
	register_rest_route( 'offlineops/v1', '/products', array(
		'methods'             => WP_REST_Server::READABLE,
		'callback'            => 'offlineops_product_search',
		'permission_callback' => '__return_true',
		'args'                => array( 'q' => array( 'type' => 'string', 'maxLength' => 100 ) ),
	) );
} );

function offlineops_product_card_button_class( WC_Product $product, bool $allow_ajax = true ): string {
	$classes = 'wp-block-button__link wp-element-button wc-block-components-product-button__button product_type_' . $product->get_type();
	if ( $allow_ajax && $product->supports( 'ajax_add_to_cart' ) && $product->is_purchasable() && $product->is_in_stock()
		&& 'yes' === get_option( 'woocommerce_enable_ajax_add_to_cart' ) && 'yes' !== get_option( 'woocommerce_cart_redirect_after_add' ) ) {
		wp_enqueue_script( 'wc-add-to-cart' );
		$classes .= ' add_to_cart_button ajax_add_to_cart';
	}
	return $classes;
}
