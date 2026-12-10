<?php
/**
 * PHP header, footer and announcement bar for the block templates.
 *
 * @package OfflineOps
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Mirror the Store Settings logo into core's custom_logo theme mod.
 *
 * Keep core's logo setting in sync for other consumers of the site logo.
 */
function offlineops_sync_logo( $old_value, $value ): void {
	$id = isset( $value['logo'] ) ? absint( $value['logo'] ) : 0;
	if ( $id ) {
		set_theme_mod( 'custom_logo', $id );
	} else {
		remove_theme_mod( 'custom_logo' );
	}
}
add_action( 'update_option_' . OFFLINEOPS_OPTION, 'offlineops_sync_logo', 10, 2 );

/**
 * Announcement bar.
 *
 * Rendered on wp_body_open rather than as a template part, because whether it
 * appears at all is a client setting and template parts cannot branch.
 */
function offlineops_announcement_bar(): void {
	if ( ! offlineops_option( 'announce_on' ) ) {
		return;
	}
	$text = trim( (string) offlineops_option( 'announce_text' ) );
	if ( '' === $text ) {
		return;
	}
	$url = (string) offlineops_option( 'announce_url' );

	echo '<div class="oo-announce">';
	if ( $url ) {
		printf( '<a href="%s">%s</a>', esc_url( $url ), esc_html( $text ) );
	} else {
		echo esc_html( $text );
	}
	echo '</div>';
}
add_action( 'wp_body_open', 'offlineops_announcement_bar' );

function offlineops_chrome_menu_choices(): array {
	$choices = array( '' => __( 'Default: Shop, About, Contact', 'offlineops' ) );
	foreach ( wp_get_nav_menus() as $menu ) {
		$choices[ $menu->term_id ] = $menu->name;
	}
	return $choices;
}

/** Build the default Shop dropdown from the WooCommerce category tree. */
function offlineops_shop_submenu(): string {
	if ( ! offlineops_woo_active() || ! taxonomy_exists( 'product_cat' ) ) {
		return '';
	}

	$terms = get_terms( array(
		'taxonomy'   => 'product_cat',
		'hide_empty' => true,
		'orderby'    => 'menu_order',
	) );
	if ( is_wp_error( $terms ) ) {
		return '';
	}

	$children = array();
	foreach ( $terms as $term ) {
		$children[ $term->parent ][] = $term;
	}

	$render = static function ( int $parent ) use ( &$render, $children ): string {
		$items = '';
		foreach ( $children[ $parent ] ?? array() as $term ) {
			$url = get_term_link( $term );
			if ( is_wp_error( $url ) ) {
				continue;
			}
			$submenu = $render( $term->term_id );
			$items  .= sprintf(
				'<li%s><a href="%s"%s>%s</a>%s</li>',
				$submenu ? ' class="menu-item-has-children"' : '',
				esc_url( $url ),
				is_tax( 'product_cat', $term->term_id ) ? ' aria-current="page"' : '',
				esc_html( $term->name ),
				$submenu
			);
		}
		return $items ? '<ul class="sub-menu">' . $items . '</ul>' : '';
	};

	return $render( 0 );
}

function offlineops_chrome_menu( string $location ): void {
	$label = 'header' === $location ? __( 'منوی اصلی', 'offlineops' ) : __( 'دسترسی سریع', 'offlineops' );
	$id = absint( offlineops_option( $location . '_menu' ) );
	$menu = $id ? wp_nav_menu( array(
		'menu'           => $id,
		'container'      => false,
		'menu_id'        => 'oo-' . $location . '-menu',
		'menu_class'     => 'oo-chrome-menu',
		'fallback_cb'    => false,
		'echo'           => false,
	) ) : '';

	printf( '<nav class="oo-%s__nav" aria-label="%s"%s>', esc_attr( $location ), esc_attr( $label ), 'header' === $location ? ' data-submenu-label="' . esc_attr__( 'زیرمنو:', 'offlineops' ) . '"' : '' );
	if ( $menu ) {
		echo $menu; // phpcs:ignore WordPress.Security.EscapeOutput -- wp_nav_menu() markup.
	} else {
		$shop = offlineops_woo_active() ? wc_get_page_permalink( 'shop', home_url( '/shop/' ) ) : home_url( '/shop/' );
		echo '<ul class="oo-chrome-menu">';
		$submenu = 'header' === $location ? offlineops_shop_submenu() : '';
		printf( '<li%s><a href="%s"%s>%s</a>%s</li>',
			$submenu ? ' class="menu-item-has-children"' : '',
			esc_url( $shop ),
			offlineops_woo_active() && is_shop() ? ' aria-current="page"' : '',
			esc_html__( 'فروشگاه', 'offlineops' ),
			$submenu // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by offlineops_shop_submenu().
		);
		foreach ( array( home_url( '/about/' ) => __( 'درباره ما', 'offlineops' ), home_url( '/contact/' ) => __( 'تماس با ما', 'offlineops' ) ) as $url => $text ) {
			printf( '<li><a href="%s">%s</a></li>', esc_url( $url ), esc_html( $text ) );
		}
		echo '</ul>';
	}
	echo '</nav>';
}

/** Only official endpoints can be embedded; never accept arbitrary embed HTML. */
function offlineops_enamad_url( $value ): string {
	if ( ! is_string( $value ) ) {
		return '';
	}
	$url = esc_url_raw( trim( $value ), array( 'https' ) );
	$parts = wp_parse_url( $url );
	$hosts = array( 'enamad.ir', 'www.enamad.ir', 'trustseal.enamad.ir' );
	if ( 'https' !== ( $parts['scheme'] ?? '' ) || ! in_array( strtolower( $parts['host'] ?? '' ), $hosts, true ) || isset( $parts['user'] ) || isset( $parts['pass'] ) || isset( $parts['port'] ) ) {
		return '';
	}
	return $url;
}

function offlineops_render_enamad(): void {
	if ( ! offlineops_option( 'enamad_enabled' ) ) {
		return;
	}
	$link = offlineops_enamad_url( offlineops_option( 'enamad_link' ) );
	if ( ! $link ) {
		return;
	}
	if ( wp_is_serving_rest_request() ) {
		echo '<p>' . esc_html__( 'eNAMAD', 'offlineops' ) . '</p>';
		return;
	}

	$script = offlineops_enamad_url( offlineops_option( 'enamad_script' ) );
	if ( $script ) {
		wp_enqueue_script( 'offlineops-enamad', $script, array(), null, array( 'in_footer' => true, 'strategy' => 'defer' ) );
	}
	$image = offlineops_enamad_url( offlineops_option( 'enamad_image' ) );
	$label = __( 'نماد اعتماد الکترونیکی', 'offlineops' );
	printf( '<a class="oo-enamad" href="%s" target="_blank" rel="noopener noreferrer">', esc_url( $link ) );
	if ( $image ) {
		printf( '<img src="%s" alt="%s" width="100" height="100" loading="lazy" decoding="async">', esc_url( $image ), esc_attr( $label ) );
	} else {
		echo esc_html( $label );
	}
	echo '</a>';
}

function offlineops_render_header(): string {
	$name          = get_bloginfo( 'name' );
	$menu_id       = wp_unique_id( 'oo-header-dialog-' );
	$search_id     = wp_unique_id( 'oo-search-dialog-' );
	$search_input  = wp_unique_id( 'oo-search-input-' );
	$logo = (int) offlineops_option( 'logo' ) ?: (int) get_theme_mod( 'custom_logo' );
	$image = $logo ? wp_get_attachment_image( $logo, 'full', false, array( 'alt' => $name, 'fetchpriority' => 'auto' ) ) : '';
	ob_start();
	?>
	<header class="oo-header">
		<div class="oo-chrome-inner oo-header__inner">
			<a class="oo-logo" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php
				if ( $image ) {
					echo $image; // phpcs:ignore WordPress.Security.EscapeOutput -- wp_get_attachment_image() markup.
				} else {
					echo esc_html( $name );
				}
			?></a>
			<button type="button" class="oo-header__toggle" aria-controls="<?php echo esc_attr( $menu_id ); ?>" aria-expanded="false" aria-haspopup="dialog" aria-label="<?php esc_attr_e( 'منوی اصلی', 'offlineops' ); ?>">
				<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
			</button>
			<?php offlineops_chrome_menu( 'header' ); ?>
			<dialog class="oo-header__dialog" id="<?php echo esc_attr( $menu_id ); ?>" aria-label="<?php esc_attr_e( 'منوی اصلی', 'offlineops' ); ?>">
				<button type="button" class="oo-header__close" aria-label="<?php esc_attr_e( 'بستن منو', 'offlineops' ); ?>" autofocus>
					<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>
				</button>
			</dialog>
			<?php if ( offlineops_woo_active() ) : ?>
				<div class="oo-header__actions">
					<a class="oo-search__toggle" href="<?php echo esc_url( add_query_arg( array( 's' => '', 'post_type' => 'product' ), home_url( '/' ) ) ); ?>" aria-label="<?php esc_attr_e( 'جستجو', 'offlineops' ); ?>" data-dialog="<?php echo esc_attr( $search_id ); ?>">
						<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.3"/><path d="m16 16 4.5 4.5"/></svg>
					</a>
					<a href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>" aria-label="<?php esc_attr_e( 'حساب کاربری', 'offlineops' ); ?>">
						<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><circle cx="12" cy="8" r="3.5"/><path d="M4 21c0-4 3.6-7 8-7s8 3 8 7"/></svg>
					</a>
					<?php if ( wp_is_serving_rest_request() ) : ?>
						<a href="<?php echo esc_url( wc_get_cart_url() ); ?>"><?php esc_html_e( 'سبد خرید', 'offlineops' ); ?></a>
					<?php elseif ( offlineops_light_cart_enabled() ) : ?>
						<?php echo offlineops_render_cart_link(); // phpcs:ignore WordPress.Security.EscapeOutput -- Escaped by the cart renderer. ?>
					<?php else : ?>
						<?php echo do_blocks( '<!-- wp:woocommerce/mini-cart {"hasHiddenPrice":false} /-->' ); // phpcs:ignore WordPress.Security.EscapeOutput -- WooCommerce fallback. ?>
					<?php endif; ?>
				</div>
				<dialog class="oo-search" id="<?php echo esc_attr( $search_id ); ?>" aria-label="<?php esc_attr_e( 'جستجوی محصولات', 'offlineops' ); ?>" data-endpoint="<?php echo esc_url( rest_url( 'offlineops/v1/products' ) ); ?>">
					<div class="oo-search__panel">
						<button type="button" class="oo-search__close" aria-label="<?php esc_attr_e( 'بستن جستجو', 'offlineops' ); ?>">×</button>
						<form class="oo-search__form" id="<?php echo esc_attr( $search_input . '-form' ); ?>" role="search" aria-label="<?php esc_attr_e( 'جستجوی محصولات فروشگاه', 'offlineops' ); ?>" action="<?php echo esc_url( home_url( '/' ) ); ?>" method="get">
							<input type="hidden" name="post_type" value="product">
							<label for="<?php echo esc_attr( $search_input ); ?>"><?php esc_html_e( 'جستجوی محصولات', 'offlineops' ); ?></label>
							<input id="<?php echo esc_attr( $search_input ); ?>" class="oo-search__input" type="search" name="s" maxlength="100" required autocomplete="off" autofocus placeholder="<?php esc_attr_e( 'نام محصول را بنویسید…', 'offlineops' ); ?>">
						</form>
						<p class="oo-search__hint" role="status" data-idle="<?php esc_attr_e( 'برای جستجو دست‌کم دو حرف وارد کنید.', 'offlineops' ); ?>" data-loading="<?php esc_attr_e( 'در حال جستجو…', 'offlineops' ); ?>" data-empty="<?php esc_attr_e( 'محصولی پیدا نشد.', 'offlineops' ); ?>" data-error="<?php esc_attr_e( 'جستجو انجام نشد. دوباره تلاش کنید.', 'offlineops' ); ?>"><?php esc_html_e( 'برای جستجو دست‌کم دو حرف وارد کنید.', 'offlineops' ); ?></p>
						<div class="oo-search__results"></div>
						<button class="oo-search__all wp-element-button" type="submit" form="<?php echo esc_attr( $search_input . '-form' ); ?>" hidden><?php esc_html_e( 'مشاهده همه نتایج', 'offlineops' ); ?></button>
					</div>
				</dialog>
			<?php endif; ?>
		</div>
	</header>
	<?php
	return ob_get_clean();
}

// Core can render the Search block as either a <form> or a <search> landmark.
add_filter( 'render_block_core/search', static function ( string $html, array $block ): string {
	$tag = new WP_HTML_Tag_Processor( $html );
	while ( $tag->next_tag() ) {
		if ( 'SEARCH' !== $tag->get_tag() && 'search' !== $tag->get_attribute( 'role' ) ) {
			continue;
		}
		if ( null === $tag->get_attribute( 'aria-label' ) && null === $tag->get_attribute( 'aria-labelledby' ) ) {
			$label = trim( wp_strip_all_tags( $block['attrs']['label'] ?? '' ) );
			$tag->set_attribute( 'aria-label', $label ?: __( 'جستجو در سایت', 'offlineops' ) );
		}
		return $tag->get_updated_html();
	}
	return $html;
}, 10, 2 );

function offlineops_render_footer(): string {
	$name = get_bloginfo( 'name' );
	$phone = (string) offlineops_option( 'phone' );
	$email = (string) offlineops_option( 'email' );
	$address = (string) offlineops_option( 'address' );
	$tel = preg_replace( '/[^0-9+]/', '', strtr( $phone, array_combine( preg_split( '//u', '۰۱۲۳۴۵۶۷۸۹٠١٢٣٤٥٦٧٨٩', -1, PREG_SPLIT_NO_EMPTY ), str_split( '01234567890123456789' ) ) ) );
	/* translators: %s: site name. */
	$copy = offlineops_option( 'copyright' ) ?: sprintf( __( 'تمامی حقوق برای %s محفوظ است.', 'offlineops' ), $name );
	ob_start();
	?>
	<footer class="oo-footer">
		<div class="oo-chrome-inner">
			<div class="oo-footer__columns">
				<div>
					<h2><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo esc_html( $name ); ?></a></h2>
					<?php if ( $address || $phone || $email ) : ?>
						<address>
							<?php if ( $address ) : ?><p><?php echo nl2br( esc_html( $address ) ); ?></p><?php endif; ?>
							<?php if ( $phone ) : ?><p><?php if ( $tel ) : ?><a dir="ltr" href="<?php echo esc_url( 'tel:' . $tel ); ?>"><?php echo esc_html( $phone ); ?></a><?php else : ?><?php echo esc_html( $phone ); ?><?php endif; ?></p><?php endif; ?>
							<?php if ( $email ) : ?><p><a dir="ltr" href="<?php echo esc_url( 'mailto:' . $email ); ?>"><?php echo esc_html( $email ); ?></a></p><?php endif; ?>
						</address>
					<?php endif; ?>
				</div>
				<div>
					<h3><?php esc_html_e( 'دسترسی سریع', 'offlineops' ); ?></h3>
					<?php offlineops_chrome_menu( 'footer' ); ?>
				</div>
				<div>
					<?php
					$social = array();
					foreach ( array( 'Instagram', 'Telegram', 'WhatsApp', 'LinkedIn' ) as $network ) {
						$url = offlineops_option( strtolower( $network ) );
						if ( $url ) {
							$social[ $network ] = $url;
						}
					}
					if ( $social ) :
						?>
						<h3><?php esc_html_e( 'ما را دنبال کنید', 'offlineops' ); ?></h3>
						<ul class="oo-chrome-menu">
							<?php foreach ( $social as $network => $url ) : ?>
								<li><a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $network ); ?></a></li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
					<?php offlineops_render_enamad(); ?>
				</div>
			</div>
			<p class="oo-footer__copy"><?php echo esc_html( $copy ); ?></p>
		</div>
	</footer>
	<?php
	return ob_get_clean();
}

/** Honor existing block templates, including ones already saved in the Site Editor. */
function offlineops_render_chrome_part( $pre, array $block ) {
	if ( null !== $pre || 'core/template-part' !== ( $block['blockName'] ?? '' ) ) {
		return $pre;
	}
	$attrs = $block['attrs'] ?? array();
	if ( isset( $attrs['theme'] ) && ! in_array( $attrs['theme'], array( get_template(), get_stylesheet() ), true ) ) {
		return $pre;
	}
	switch ( $attrs['slug'] ?? '' ) {
		case 'header':
			return offlineops_render_header();
		case 'footer':
			return offlineops_render_footer();
	}
	return $pre;
}
add_filter( 'pre_render_block', 'offlineops_render_chrome_part', 10, 2 );

// The file-based template parts also preview the PHP shell in the Site Editor.
add_action( 'init', function () {
	foreach ( array( 'header', 'footer' ) as $part ) {
		register_block_type( 'offlineops/site-' . $part, array(
			'api_version'     => 3,
			'editor_script'   => 'offlineops-page-blocks',
			'supports'        => array( 'inserter' => false, 'html' => false ),
			'render_callback' => 'offlineops_render_' . $part,
		) );
	}
} );
