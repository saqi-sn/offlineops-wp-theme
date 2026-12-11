<?php
/**
 * Dynamic blocks.
 *
 * @package OfflineOps
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Hero slider, driven entirely by Store Settings.
 *
 * A dynamic block rather than a pattern of static markup, because the slides
 * live in options: the client edits them in one place and every placement
 * updates. Rendering server-side also means the first slide is in the HTML,
 * so it is not a blank box until JavaScript runs.
 */
function offlineops_register_blocks(): void {
	$editor = array( 'editor_script' => 'offlineops-page-blocks' );
	register_block_type( 'offlineops/slider', array(
		'api_version'     => 3,
		'title'           => __( 'اسلایدر صفحه اصلی', 'offlineops' ),
		'category'        => 'offlineops-sections',
		'icon'            => 'images-alt2',
		'description'     => __( 'Slides are managed in Store Settings.', 'offlineops' ),
		'supports'        => array( 'html' => false, 'align' => array( 'wide' ) ),
		'attributes'      => array(
			'align'    => array( 'type' => 'string', 'default' => 'wide' ),
			'autoplay' => array( 'type' => 'boolean', 'default' => true ),
		),
		'render_callback' => 'offlineops_render_slider',
	) + $editor );

	register_block_type( 'offlineops/category-tiles', array(
		'api_version'     => 3,
		'title'           => __( 'کاشی‌های دسته‌بندی', 'offlineops' ),
		'category'        => 'offlineops-sections',
		'icon'            => 'grid-view',
		'description'     => __( 'Product categories as image tiles. Updates itself as categories change.', 'offlineops' ),
		'supports'        => array( 'html' => false, 'align' => array( 'wide', 'full' ) ),
		'attributes'      => array(
			'align'   => array( 'type' => 'string',  'default' => 'wide' ),

			'limit'   => array( 'type' => 'number',  'default' => 6 ),
		),
		'render_callback' => 'offlineops_render_category_tiles',
	) + $editor );

	register_block_type( 'offlineops/features', array(
		'api_version'     => 3,
		'title'           => __( 'نوار مزیت‌ها', 'offlineops' ),
		'category'        => 'offlineops-sections',
		'icon'            => 'awards',
		'description'     => __( 'Reassurance columns. Icons and wording are managed in Store Settings.', 'offlineops' ),
		'supports'        => array( 'html' => false, 'align' => array( 'wide', 'full' ) ),
		'attributes'      => array(
			'align' => array( 'type' => 'string', 'default' => 'wide' ),
		),
		'render_callback' => 'offlineops_render_features',
	) + $editor );

	register_block_type( 'offlineops/home-product-rows', array(
		'api_version'     => 3,
		'title'           => __( 'ردیف‌های محصولات صفحه اصلی', 'offlineops' ),
		'category'        => 'offlineops-sections',
		'icon'            => 'screenoptions',
		'supports'        => array( 'html' => false, 'align' => array( 'full' ) ),
		'attributes'      => array(
			'align' => array( 'type' => 'string', 'default' => 'full' ),
			'slot'  => array( 'type' => 'integer' ),
		),
		'render_callback' => 'offlineops_render_home_product_rows',
	) + $editor );

	register_block_type( 'offlineops/home-features', array(
		'api_version'     => 3,
		'title'           => __( 'بخش مزیت‌ها', 'offlineops' ),
		'category'        => 'offlineops-sections',
		'icon'            => 'awards',
		'supports'        => array( 'html' => false, 'align' => array( 'full' ) ),
		'attributes'      => array( 'align' => array( 'type' => 'string', 'default' => 'full' ) ),
		'render_callback' => static function (): string {
			return render_block_core_pattern( array( 'slug' => 'offlineops/section-features' ) );
		},
	) + $editor );

	// Older saved templates can still reference the original individual rows.
	foreach ( array( 'hirbod', 'offlineops' ) as $namespace ) {
		foreach ( array( 'sofas' => 1, 'beds' => 2 ) as $category => $slot ) {
			register_block_pattern( "$namespace/section-latest-$category", array(
				'title'    => sprintf( __( 'Product row %d', 'offlineops' ), $slot ),
				'inserter' => false,
				'content'  => sprintf( '<!-- wp:offlineops/home-product-rows {"align":"full","slot":%d} /-->', $slot ),
			) );
		}
	}

	register_block_type( 'offlineops/product-swatches', array(
		'api_version'     => 3,
		'title'           => __( 'رنگ‌های محصول', 'offlineops' ),
		'category'        => 'offlineops-sections',
		'icon'            => 'art',
		'description'     => __( 'Colour dots on a product card. Can be switched off in Store Settings.', 'offlineops' ),
		'supports'        => array( 'html' => false, 'inserter' => false ),
		// Without this the block cannot tell which product it is inside, and
		// every card would render the same swatches.
		'uses_context'    => array( 'postId' ),
		'render_callback' => 'offlineops_render_product_swatches',
	) );
}
add_action( 'init', 'offlineops_register_blocks' );

function offlineops_render_home_product_rows( array $attrs ): string {
	$rows = offlineops_home_rows();
	if ( isset( $attrs['slot'] ) ) {
		$rows = isset( $rows[ $attrs['slot'] ] ) ? array( $rows[ $attrs['slot'] ] ) : array();
	}

	ob_start();
	foreach ( $rows as $row ) {
		$oo_cat_slug    = $row['cat'];
		$oo_cat_heading = $row['title'];
		$oo_cat_sub     = $row['sub'];
		require OFFLINEOPS_DIR . '/patterns/section-latest-by-cat.php';
	}
	return do_blocks( ob_get_clean() );
}

function offlineops_enqueue_row_assets(): void {
	wp_enqueue_style( 'offlineops-product-row', OFFLINEOPS_URI . '/assets/css/product-row.css', array( 'offlineops-app' ), OFFLINEOPS_VERSION );
	wp_enqueue_script( 'offlineops-product-row', OFFLINEOPS_URI . '/assets/js/product-row.js', array(), OFFLINEOPS_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
}

// Match rendered rows, including collections inserted in saved patterns and templates.
add_filter( 'render_block_woocommerce/product-collection', static function ( string $html, array $block ): string {
	$classes = preg_split( '/\s+/', $block['attrs']['className'] ?? '', -1, PREG_SPLIT_NO_EMPTY );
	if ( in_array( 'oo-row', $classes, true ) ) {
		offlineops_enqueue_row_assets();
	}
	return $html;
}, 10, 2 );

function offlineops_render_slider( array $attrs = array() ): string {
	static $hero_preloaded = false;
	$slides = offlineops_slides();

	// Only show the empty state to someone who can configure slides.
	if ( empty( $slides ) && ! current_user_can( OFFLINEOPS_CAP ) ) {
		return '';
	}

	wp_enqueue_style( 'offlineops-slider', OFFLINEOPS_URI . '/assets/css/slider.css', array( 'offlineops-app' ), OFFLINEOPS_VERSION );
	if ( empty( $slides ) ) {
		return sprintf(
			'<div class="oo-slider oo-slider--empty alignwide"><p>%s</p></div>',
			esc_html__( 'اسلایدی تعریف نشده است. از «تنظیمات فروشگاه» اسلایدها را اضافه کنید.', 'offlineops' )
		);
	}
	$autoplay = ! empty( $attrs['autoplay'] );
	$multi    = count( $slides ) > 1;

	_prime_post_caches( array_unique( array_filter( array_column( $slides, 'image' ) ) ), false, true );

	// Enqueued here, not on wp_enqueue_scripts behind has_block(): that
	// checks the current post's content, and this block lives in a
	// template, so the condition never matched and the slider shipped
	// without its script — rendering correctly but doing nothing.
	if ( $multi ) {
		wp_enqueue_script(
			'offlineops-slider',
			OFFLINEOPS_URI . '/assets/js/slider.js',
			array(),
			OFFLINEOPS_VERSION,
			array( 'strategy' => 'defer', 'in_footer' => true )
		);
	}

	$wrapper = get_block_wrapper_attributes( array(
		'class'                 => 'oo-slider' . ( $multi ? '' : ' is-single' ),
		'data-autoplay'         => $autoplay && $multi ? '1' : '0',
		'role'                  => $multi ? 'region' : null,
		'aria-roledescription'  => $multi ? 'carousel' : null,
		'aria-label'            => $multi ? __( 'بنرهای فروشگاه', 'offlineops' ) : null,
	) );
	// Seeded homepages may still have the original full-bleed alignment saved.
	$tag = new WP_HTML_Tag_Processor( '<div ' . $wrapper . '>' );
	$tag->next_tag();
	$tag->remove_class( 'alignfull' );
	$tag->add_class( 'alignwide' );
	$out = $tag->get_updated_html();
	$out .= '<div class="oo-slider__track">';

	foreach ( $slides as $i => $slide ) {
		$out .= sprintf(
			'<div class="oo-slider__slide" id="oo-slide-%1$d" role="group" aria-roledescription="slide" aria-label="%2$s">',
			$i + 1,
			/* translators: 1: slide number, 2: total slides. */
			esc_attr( sprintf( __( 'اسلاید %1$d از %2$d', 'offlineops' ), $i + 1, count( $slides ) ) )
		);

		if ( $slide['image'] ) {
			$is_hero = 0 === $i && is_front_page() && ! $hero_preloaded;
			$image   = wp_get_attachment_image(
				$slide['image'],
				'full',
				false,
				array(
					'class'         => 'oo-slider__img',
					// The first slide is above the fold on the home page;
					// lazy-loading it would delay LCP.
					'loading'       => 0 === $i ? 'eager' : 'lazy',
					'fetchpriority' => $is_hero ? 'high' : false,
					// Match the theme's wide layout, gutters and mobile slider inset.
					'sizes'         => '(max-width: 600px) calc(100vw - 2 * clamp(1rem, 4vw, 2.5rem) - 1rem), min(1240px, calc(100vw - 2 * clamp(1rem, 4vw, 2.5rem)))',
					'decoding'      => 'async',
					'alt'           => $slide['title'],
				)
			);
			$out .= $image;

			// Block templates render before wp_head(). Use the rendered image's
			// candidates so the preload doesn't fetch a different size.
			if ( $is_hero && $image && ! did_action( 'wp_head' ) ) {
				$tag = new WP_HTML_Tag_Processor( $image );
				if ( $tag->next_tag( 'IMG' ) && $tag->get_attribute( 'src' ) ) {
					$preload = array( 'as' => 'image', 'fetchpriority' => 'high' );
					$srcset  = $tag->get_attribute( 'srcset' );
					if ( $srcset ) {
						$preload['imagesrcset'] = $srcset;
						$preload['imagesizes']  = $tag->get_attribute( 'sizes' );
					} else {
						$preload['href'] = $tag->get_attribute( 'src' );
					}
					add_filter( 'wp_preload_resources', static function ( array $resources ) use ( $preload ): array {
						$resources[] = $preload;
						return $resources;
					} );
					$hero_preloaded = true;
				}
			}
		}

		if ( $slide['title'] || $slide['text'] || $slide['cta'] ) {
			$out .= '<div class="oo-slider__body"><div class="oo-slider__inner">';
			if ( $slide['title'] ) {
				$out .= '<h2 class="oo-slider__title">' . esc_html( $slide['title'] ) . '</h2>';
			}
			if ( $slide['text'] ) {
				$out .= '<p class="oo-slider__text">' . esc_html( $slide['text'] ) . '</p>';
			}
			if ( $slide['cta'] && $slide['url'] ) {
				$out .= sprintf(
					'<a class="oo-slider__cta wp-element-button" href="%s">%s</a>',
					esc_url( $slide['url'] ),
					esc_html( $slide['cta'] )
				);
			}
			$out .= '</div></div>';
		}
		$out .= '</div>';
	}
	$out .= '</div>';

	if ( $multi ) {
		$chevron = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M9 5l7 7-7 7"/></svg>';
		$out .= '<div class="oo-slider__nav">';
		$out .= sprintf(
			'<button type="button" class="oo-row__arrow oo-slider__arrow" data-dir="prev" aria-label="%s">' . $chevron . '</button>',
			esc_attr__( 'قبلی', 'offlineops' )
		);
		$out .= '<div class="oo-slider__dots" role="tablist">';
		foreach ( $slides as $i => $unused ) {
			$out .= sprintf(
				'<button class="oo-slider__dot%1$s" role="tab" data-index="%2$d" aria-controls="oo-slide-%3$d" aria-selected="%4$s" aria-label="%5$s"></button>',
				0 === $i ? ' is-active' : '',
				$i,
				$i + 1,
				0 === $i ? 'true' : 'false',
				/* translators: %d: slide number. */
				esc_attr( sprintf( __( 'رفتن به اسلاید %d', 'offlineops' ), $i + 1 ) )
			);
		}
		$out .= '</div>';
		$out .= sprintf(
			'<button type="button" class="oo-row__arrow oo-slider__arrow" data-dir="next" aria-label="%s">' . $chevron . '</button>',
			esc_attr__( 'بعدی', 'offlineops' )
		);
		$out .= '</div>';
	}

	$out .= '</div>';
	return $out;
}


/**
 * Resolve the saved category checklist, or the original automatic selection.
 */
function offlineops_category_slider_terms( int $limit = 6 ): array {
	if ( ! taxonomy_exists( 'product_cat' ) ) {
		return array();
	}

	$selected = offlineops_option( 'category_slider_terms' );
	$args = array( 'taxonomy' => 'product_cat', 'orderby' => 'menu_order' );
	if ( is_array( $selected ) ) {
		if ( ! $selected ) {
			return array();
		}
		$args += array( 'include' => $selected, 'hide_empty' => false );
	} else {
		// Until the checklist is saved, preserve the original automatic selection.
		$args += array( 'parent' => 0, 'hide_empty' => true, 'number' => $limit );
	}

	$terms = get_terms( $args );
	return is_wp_error( $terms ) ? array() : $terms;
}

function offlineops_render_category_tiles( array $attrs = array() ): string {
	if ( ! offlineops_option( 'category_slider_on' ) ) {
		return '';
	}

	$align  = 'full' === ( $attrs['align'] ?? '' ) ? 'alignfull' : 'alignwide';
	$counts = offlineops_option( 'category_tile_counts' );
	$terms  = offlineops_category_slider_terms( max( 1, absint( $attrs['limit'] ?? 6 ) ) );

	if ( ! $terms ) {
		return '';
	}

	offlineops_enqueue_row_assets();
	$thumb_ids = array();
	foreach ( $terms as $term ) {
		$thumb_ids[ $term->term_id ] = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
	}
	_prime_post_caches( array_unique( array_filter( $thumb_ids ) ), false, true );

	$out = sprintf(
		'<div class="wp-block-offlineops-category-tiles oo-categories %s"><div class="oo-cats" role="region" aria-label="%s" tabindex="0">',
		esc_attr( $align ),
		esc_attr__( 'دسته‌بندی محصولات', 'offlineops' )
	);

	foreach ( $terms as $term ) {
		$thumb_id = $thumb_ids[ $term->term_id ];
		$img      = $thumb_id
			? wp_get_attachment_image( $thumb_id, 'woocommerce_thumbnail', false, array(
				'class' => 'oo-cat__img', 'loading' => 'lazy', 'decoding' => 'async', 'alt' => '',
			) )
			: '';

		$count = '';
		if ( $counts ) {
			/* translators: %s: number of products. */
			$count = '<span class="oo-cat__count">' . esc_html( sprintf( _n( '%s محصول', '%s محصول', $term->count, 'offlineops' ), number_format_i18n( $term->count ) ) ) . '</span>';
		}
		$url = get_term_link( $term );
		if ( is_wp_error( $url ) ) {
			continue;
		}
		$out .= sprintf(
			'<a class="oo-cat" href="%1$s"><span class="oo-cat__media">%2$s</span><span class="oo-cat__body"><span class="oo-cat__name">%3$s</span>%4$s</span></a>',
			esc_url( $url ),
			$img, // phpcs:ignore WordPress.Security.EscapeOutput -- wp_get_attachment_image() is safe.
			esc_html( $term->name ),
			$count
		);
	}

	return $out . '</div></div>';
}

// The seeded homepage stores a padded group around the slider. Remove that
// group too when its only block has rendered nothing, including on saved pages.
add_filter( 'render_block_core/group', static function ( string $html, array $block ): string {
	$children = $block['innerBlocks'] ?? array();
	if ( 1 !== count( $children ) || 'offlineops/category-tiles' !== $children[0]['blockName'] ) {
		return $html;
	}
	$tags = new WP_HTML_Tag_Processor( $html );
	return $tags->next_tag( array( 'class_name' => 'oo-categories' ) ) ? $html : '';
}, 10, 2 );



/**
 * The reassurance row above the footer.
 *
 * Dynamic rather than a pattern of static markup, for the same reason as the
 * slider: the wording and icons live in Store Settings, so the client edits
 * them in one place instead of hunting through the page. An empty row renders
 * nothing at all rather than an empty band.
 */
function offlineops_render_features( array $attrs = array() ): string {
	$features = offlineops_features();

	if ( empty( $features ) ) {
		return '';
	}

	// A dynamic block does not get its align class for free; the callback has
	// to emit the wrapper attributes or the alignment is dropped.
	$wrapper = get_block_wrapper_attributes( array( 'class' => 'oo-features' ) );
	$out     = '<div ' . $wrapper . '>';

	foreach ( $features as $feature ) {
		$out .= '<div class="oo-feature oo-reveal">';
		$out .= offlineops_feature_icon_svg( $feature['icon'] );
		if ( $feature['title'] ) {
			$out .= '<h3 class="oo-feature__title">' . esc_html( $feature['title'] ) . '</h3>';
		}
		if ( $feature['text'] ) {
			$out .= '<p class="oo-feature__text">' . esc_html( $feature['text'] ) . '</p>';
		}
		$out .= '</div>';
	}

	return $out . '</div>';
}

/**
 * Colour dots for a product card.
 *
 * Reads the same term meta the variation swatches use, so a colour is defined
 * once on the attribute term and both the card and the single product page
 * follow it. Only taxonomies configured as the "colour" swatch type are
 * considered — a size or material attribute has nothing to show as a dot.
 *
 * Renders nothing at all when the product has no colour terms, so a catalogue
 * that does not use colour attributes is unaffected rather than showing gaps.
 */
function offlineops_render_product_swatches( array $attrs, string $content, WP_Block $block ): string {
	if ( ! offlineops_option( 'card_swatches' ) ) {
		return '';
	}

	// offlineops_swatch_type() lives in variation-swatches.php, which is only
	// loaded when WooCommerce is, so check both before using either.
	if ( ! offlineops_woo_active() || ! function_exists( 'offlineops_swatch_type' ) ) {
		return '';
	}

	$post_id = (int) ( $block->context['postId'] ?? 0 );
	$product = $post_id ? wc_get_product( $post_id ) : null;

	if ( ! $product instanceof WC_Product ) {
		return '';
	}

	return offlineops_product_card_swatches( $product );
}

function offlineops_product_card_swatches( WC_Product $product ): string {
	$dots = array();
	foreach ( $product->get_attributes() as $taxonomy => $attribute ) {
		if ( ! $attribute instanceof WC_Product_Attribute || ! $attribute->is_taxonomy() ) {
			continue;
		}
		if ( 'color' !== offlineops_swatch_type( (string) $taxonomy ) ) {
			continue;
		}
		foreach ( $attribute->get_terms() as $term ) {
			$color = sanitize_hex_color( get_term_meta( $term->term_id, OFFLINEOPS_SWATCH_META, true ) );
			if ( ! $color ) {
				continue;
			}
			$dots[ $term->term_id ] = array( 'name' => $term->name, 'color' => $color );
		}
	}

	if ( empty( $dots ) ) {
		return '';
	}

	// More than a handful stops reading as "a few colours" and starts
	// crowding the price it sits beside.
	$limit     = 4;
	$remainder = max( 0, count( $dots ) - $limit );
	$shown     = array_slice( $dots, 0, $limit );

	$out = sprintf(
		'<div class="wp-block-offlineops-product-swatches oo-card__swatches" role="img" aria-label="%s">',
		/* translators: %s: comma-separated colour names. */
		esc_attr( sprintf(
			__( 'رنگ‌های موجود: %s', 'offlineops' ),
			implode( '، ', wp_list_pluck( $dots, 'name' ) )
		) )
	);

	foreach ( $shown as $dot ) {
		// aria-hidden: the group above already announces the colour names, so
		// each dot would otherwise repeat them one at a time.
		$out .= sprintf(
			'<span class="oo-card__swatch" style="--oo-swatch:%s" aria-hidden="true"></span>',
			esc_attr( $dot['color'] )
		);
	}

	if ( $remainder ) {
		$out .= sprintf(
			'<span class="oo-card__swatch-more" aria-hidden="true">%s+</span>',
			esc_html( number_format_i18n( $remainder ) )
		);
	}

	return $out . '</div>';
}
