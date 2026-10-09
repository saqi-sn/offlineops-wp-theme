<?php
/**
 * Dynamic blocks.
 *
 * @package Hirbod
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
function hirbod_register_blocks(): void {
	register_block_type( 'hirbod/slider', array(
		'api_version'     => 3,
		'title'           => __( 'اسلایدر صفحه اصلی', 'hirbod' ),
		'category'        => 'hirbod-sections',
		'icon'            => 'images-alt2',
		'description'     => __( 'Slides are managed in Store Settings.', 'hirbod' ),
		'supports'        => array( 'html' => false, 'align' => array( 'full' ) ),
		'attributes'      => array(
			'align'    => array( 'type' => 'string', 'default' => 'full' ),
			'autoplay' => array( 'type' => 'boolean', 'default' => true ),
		),
		'render_callback' => 'hirbod_render_slider',
	) );

	register_block_type( 'hirbod/category-tiles', array(
		'api_version'     => 3,
		'title'           => __( 'کاشی‌های دسته‌بندی', 'hirbod' ),
		'category'        => 'hirbod-sections',
		'icon'            => 'grid-view',
		'description'     => __( 'Product categories as image tiles. Updates itself as categories change.', 'hirbod' ),
		'supports'        => array( 'html' => false, 'align' => array( 'wide', 'full' ) ),
		'attributes'      => array(
			'align'   => array( 'type' => 'string',  'default' => 'wide' ),
			'columns' => array( 'type' => 'number',  'default' => 3 ),
			'limit'   => array( 'type' => 'number',  'default' => 6 ),
		),
		'render_callback' => 'hirbod_render_category_tiles',
	) );
}
add_action( 'init', 'hirbod_register_blocks' );

function hirbod_render_slider( array $attrs = array() ): string {
	$slides = hirbod_slides();

	if ( empty( $slides ) ) {
		// Only nag someone who can actually fix it.
		if ( current_user_can( HIRBOD_CAP ) ) {
			return sprintf(
				'<div class="hb-slider hb-slider--empty alignfull"><p>%s</p></div>',
				esc_html__( 'اسلایدی تعریف نشده است. از «تنظیمات فروشگاه» اسلایدها را اضافه کنید.', 'hirbod' )
			);
		}
		return '';
	}

	$autoplay = ! empty( $attrs['autoplay'] );
	$multi    = count( $slides ) > 1;

	// Enqueued here, not on wp_enqueue_scripts behind has_block(): that
	// checks the current post's content, and this block lives in a
	// template, so the condition never matched and the slider shipped
	// without its script — rendering correctly but doing nothing.
	if ( $multi ) {
		wp_enqueue_script(
			'hirbod-slider',
			HIRBOD_URI . '/assets/js/slider.js',
			array(),
			HIRBOD_VERSION,
			array( 'strategy' => 'defer', 'in_footer' => true )
		);
	}

	// A dynamic block does not get its align class for free: the wrapper
	// attributes have to be emitted by the callback, or alignfull is dropped
	// and the slider renders at content width.
	$wrapper = get_block_wrapper_attributes( array(
		'class'                 => 'hb-slider' . ( $multi ? '' : ' is-single' ),
		'data-autoplay'         => $autoplay && $multi ? '1' : '0',
		'role'                  => $multi ? 'region' : null,
		'aria-roledescription'  => $multi ? 'carousel' : null,
		'aria-label'            => $multi ? __( 'بنرهای فروشگاه', 'hirbod' ) : null,
	) );
	$out = '<div ' . $wrapper . '>';
	$out .= '<div class="hb-slider__track">';

	foreach ( $slides as $i => $slide ) {
		$out .= sprintf(
			'<div class="hb-slider__slide" id="hb-slide-%1$d" role="group" aria-roledescription="slide" aria-label="%2$s">',
			$i + 1,
			/* translators: 1: slide number, 2: total slides. */
			esc_attr( sprintf( __( 'اسلاید %1$d از %2$d', 'hirbod' ), $i + 1, count( $slides ) ) )
		);

		if ( $slide['image'] ) {
			$out .= wp_get_attachment_image(
				$slide['image'],
				'full',
				false,
				array(
					'class'    => 'hb-slider__img',
					// The first slide is above the fold on the home page;
					// lazy-loading it would delay LCP.
					'loading'  => 0 === $i ? 'eager' : 'lazy',
					'decoding' => 'async',
					'alt'      => $slide['title'],
				)
			);
		}

		if ( $slide['title'] || $slide['text'] || $slide['cta'] ) {
			$out .= '<div class="hb-slider__body"><div class="hb-slider__inner">';
			if ( $slide['title'] ) {
				$out .= '<h2 class="hb-slider__title">' . esc_html( $slide['title'] ) . '</h2>';
			}
			if ( $slide['text'] ) {
				$out .= '<p class="hb-slider__text">' . esc_html( $slide['text'] ) . '</p>';
			}
			if ( $slide['cta'] && $slide['url'] ) {
				$out .= sprintf(
					'<a class="hb-slider__cta wp-element-button" href="%s">%s</a>',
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
		$out .= '<div class="hb-slider__nav">';
		$out .= sprintf(
			'<button class="hb-slider__arrow" data-dir="prev" aria-label="%s"></button>',
			esc_attr__( 'قبلی', 'hirbod' )
		);
		$out .= '<div class="hb-slider__dots" role="tablist">';
		foreach ( $slides as $i => $unused ) {
			$out .= sprintf(
				'<button class="hb-slider__dot%1$s" role="tab" data-index="%2$d" aria-controls="hb-slide-%3$d" aria-selected="%4$s" aria-label="%5$s"></button>',
				0 === $i ? ' is-active' : '',
				$i,
				$i + 1,
				0 === $i ? 'true' : 'false',
				/* translators: %d: slide number. */
				esc_attr( sprintf( __( 'رفتن به اسلاید %d', 'hirbod' ), $i + 1 ) )
			);
		}
		$out .= '</div>';
		$out .= sprintf(
			'<button class="hb-slider__arrow" data-dir="next" aria-label="%s"></button>',
			esc_attr__( 'بعدی', 'hirbod' )
		);
		$out .= '</div>';
	}

	$out .= '</div>';
	return $out;
}


/**
 * Product categories as image tiles.
 *
 * Dynamic rather than hand-placed columns, so adding a category in the admin
 * updates the home page with no editing. Empty categories are skipped —
 * a tile leading to "no products found" is worse than no tile.
 */
function hirbod_render_category_tiles( array $attrs = array() ): string {
	$limit   = max( 1, absint( $attrs['limit'] ?? 6 ) );
	$columns = max( 1, min( 6, absint( $attrs['columns'] ?? 3 ) ) );

	$terms = get_terms( array(
		'taxonomy'   => 'product_cat',
		'hide_empty' => true,
		'number'     => $limit,
		'parent'     => 0,
		'orderby'    => 'menu_order',
	) );

	if ( is_wp_error( $terms ) || empty( $terms ) ) {
		return '';
	}

	$out = sprintf(
		'<div class="wp-block-hirbod-category-tiles hb-cats" style="--hb-cat-cols:%d">',
		$columns
	);

	foreach ( $terms as $term ) {
		$thumb_id = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
		$img      = $thumb_id
			? wp_get_attachment_image( $thumb_id, 'woocommerce_thumbnail', false, array(
				'class' => 'hb-cat__img', 'loading' => 'lazy', 'decoding' => 'async', 'alt' => '',
			) )
			: '';

		$out .= sprintf(
			'<a class="hb-cat hb-reveal" href="%1$s"><span class="hb-cat__media">%2$s</span><span class="hb-cat__body"><span class="hb-cat__name">%3$s</span><span class="hb-cat__count">%4$s</span></span></a>',
			esc_url( get_term_link( $term ) ),
			$img, // phpcs:ignore WordPress.Security.EscapeOutput -- wp_get_attachment_image() is safe.
			esc_html( $term->name ),
			/* translators: %s: number of products. */
			esc_html( sprintf( _n( '%s محصول', '%s محصول', $term->count, 'hirbod' ), number_format_i18n( $term->count ) ) )
		);
	}

	return $out . '</div>';
}


