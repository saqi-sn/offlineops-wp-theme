<?php
/**
 * Required and recommended plugins.
 *
 * A hand-rolled check rather than TGM Plugin Activation: TGM is ~3,000 lines
 * of unmaintained library for what is, here, a list of four plugins and two
 * buttons. The theme's whole premise is that the client inherits no licences
 * and no vendored code, and that applies to its own dependencies too.
 *
 * Everything listed comes from wordpress.org and is installed through core's
 * own installer. Nothing is installed silently. Every action is a button press by somebody
 * who already has install rights, and the notice can be dismissed.
 *
 * @package OfflineOps
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const OFFLINEOPS_PLUGINS_PAGE = 'offlineops-plugins';

/**
 * What the theme needs, and why.
 *
 * "file" is the plugin's entry point relative to wp-content/plugins, which is
 * how WordPress identifies an installed plugin — the directory name alone is
 * not enough, because it is not always the slug.
 *
 * @return array<string, array>
 */
function offlineops_required_plugins(): array {
	return array(
		'woocommerce' => array(
			'name'     => 'WooCommerce',
			'file'     => 'woocommerce/woocommerce.php',
			'source'   => 'wordpress.org',
			'required' => true,
			'why'      => __( 'فروشگاه، محصولات، سبد خرید و پرداخت. بدون آن بیشتر قالب کار نمی‌کند.', 'offlineops' ),
		),
		'persian-woocommerce' => array(
			'name'     => 'Persian WooCommerce',
			// The entry file is not named after the directory here.
			'file'     => 'persian-woocommerce/woocommerce-persian.php',
			'source'   => 'wordpress.org',
			'required' => true,
			'why'      => __( 'تاریخ شمسی، درگاه‌های ایرانی، استان و شهر، و واحد پول تومان.', 'offlineops' ),
		),
		'autodescription' => array(
			'name'     => 'The SEO Framework',
			'file'     => 'autodescription/autodescription.php',
			'source'   => 'wordpress.org',
			'required' => false,
			'why'      => __( 'عنوان و توضیحات متا. اختیاری، اما بدون آن سایت در نتایج جستجو ضعیف ظاهر می‌شود.', 'offlineops' ),
		),
	);
}

/**
 * One plugin's state: missing, installed-but-off, or active.
 */
function offlineops_plugin_state( array $plugin ): string {
	if ( ! function_exists( 'is_plugin_active' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}
	if ( is_plugin_active( $plugin['file'] ) ) {
		return 'active';
	}
	// A file check, not get_plugins(): that reads and parses every plugin
	// header on disk, which is a lot of work to answer one question.
	if ( file_exists( WP_PLUGIN_DIR . '/' . $plugin['file'] ) ) {
		return 'inactive';
	}
	return 'missing';
}

/** The ones still needing attention, required first. */
function offlineops_plugins_outstanding(): array {
	$out = array();
	foreach ( offlineops_required_plugins() as $slug => $plugin ) {
		if ( 'active' !== offlineops_plugin_state( $plugin ) ) {
			$out[ $slug ] = $plugin;
		}
	}
	return $out;
}

/* -------------------------------------------------------------------------
 * The screen
 * ---------------------------------------------------------------------- */

function offlineops_plugins_menu(): void {
	add_theme_page(
		__( 'افزونه‌های قالب', 'offlineops' ),
		__( 'افزونه‌های قالب', 'offlineops' ),
		'install_plugins',
		OFFLINEOPS_PLUGINS_PAGE,
		'offlineops_plugins_screen'
	);
}
add_action( 'admin_menu', 'offlineops_plugins_menu' );

/**
 * Nag, but only where it is actionable and only about what is missing.
 */
function offlineops_plugins_notice(): void {
	if ( ! current_user_can( 'install_plugins' ) ) {
		return;
	}

	$screen = get_current_screen();
	// Not on the screen that already lists them, and not while the user is in
	// the middle of managing plugins.
	if ( $screen && in_array( $screen->id, array( 'appearance_page_' . OFFLINEOPS_PLUGINS_PAGE, 'plugins', 'plugin-install', 'update' ), true ) ) {
		return;
	}

	if ( get_user_meta( get_current_user_id(), 'offlineops_plugins_notice_off', true ) ) {
		return;
	}

	$missing = array_filter( offlineops_plugins_outstanding(), static fn( $p ) => $p['required'] );
	if ( empty( $missing ) ) {
		return;
	}

	printf(
		'<div class="notice notice-warning is-dismissible offlineops-plugins-notice"><p><strong>%s</strong> %s</p><p>%s <a href="%s" class="button button-primary">%s</a> <a href="%s" class="offlineops-plugins-dismiss">%s</a></p></div>',
		esc_html__( 'قالب هیربد', 'offlineops' ),
		esc_html(
			sprintf(
				/* translators: %s: comma-separated plugin names. */
				__( 'برای کار کامل قالب به این افزونه‌ها نیاز است: %s', 'offlineops' ),
				implode( '، ', wp_list_pluck( $missing, 'name' ) )
			)
		),
		'',
		esc_url( admin_url( 'themes.php?page=' . OFFLINEOPS_PLUGINS_PAGE ) ),
		esc_html__( 'نصب افزونه‌ها', 'offlineops' ),
		esc_url( wp_nonce_url( admin_url( 'themes.php?page=' . OFFLINEOPS_PLUGINS_PAGE . '&offlineops_dismiss=1' ), 'offlineops_plugins_dismiss' ) ),
		esc_html__( 'دیگر یادآوری نکن', 'offlineops' )
	);
}
add_action( 'admin_notices', 'offlineops_plugins_notice' );

/** Remember a dismissal against the user, not the site. */
function offlineops_plugins_handle_dismiss(): void {
	if ( ! isset( $_GET['offlineops_dismiss'] ) || ! current_user_can( 'install_plugins' ) ) {
		return;
	}
	check_admin_referer( 'offlineops_plugins_dismiss' );
	update_user_meta( get_current_user_id(), 'offlineops_plugins_notice_off', 1 );
	wp_safe_redirect( admin_url( 'themes.php?page=' . OFFLINEOPS_PLUGINS_PAGE ) );
	exit;
}
add_action( 'admin_init', 'offlineops_plugins_handle_dismiss' );

/** The action link for one plugin, given where it currently stands. */
function offlineops_plugin_action( string $slug, array $plugin, string $state ): string {
	if ( 'active' === $state ) {
		return '<span class="offlineops-plugin-ok">' . esc_html__( 'فعال', 'offlineops' ) . '</span>';
	}

	if ( 'inactive' === $state ) {
		$url = wp_nonce_url(
			self_admin_url( 'plugins.php?action=activate&plugin=' . rawurlencode( $plugin['file'] ) ),
			'activate-plugin_' . $plugin['file']
		);
		return '<a class="button button-primary" href="' . esc_url( $url ) . '">' . esc_html__( 'فعال‌سازی', 'offlineops' ) . '</a>';
	}

	$url = wp_nonce_url(
		self_admin_url( 'update.php?action=install-plugin&plugin=' . $slug ),
		'install-plugin_' . $slug
	);
	return '<a class="button button-primary" href="' . esc_url( $url ) . '">' . esc_html__( 'نصب', 'offlineops' ) . '</a>';
}

function offlineops_plugins_screen(): void {
	if ( ! current_user_can( 'install_plugins' ) ) {
		wp_die( esc_html__( 'شما اجازه نصب افزونه را ندارید.', 'offlineops' ) );
	}

	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'افزونه‌های قالب هیربد', 'offlineops' ); ?></h1>
		<p class="description" style="max-width:52em">
			<?php esc_html_e( 'این فهرست فقط وضعیت را نشان می‌دهد؛ هیچ افزونه‌ای خودبه‌خود نصب نمی‌شود.', 'offlineops' ); ?>
		</p>


		<table class="widefat striped" style="max-width:62em;margin-top:1em">
			<thead>
				<tr>
					<th><?php esc_html_e( 'افزونه', 'offlineops' ); ?></th>
					<th style="width:8em"><?php esc_html_e( 'وضعیت', 'offlineops' ); ?></th>
					<th style="width:11em"><?php esc_html_e( 'اقدام', 'offlineops' ); ?></th>
				</tr>
			</thead>
			<tbody>
			<?php foreach ( offlineops_required_plugins() as $slug => $plugin ) :
				$state = offlineops_plugin_state( $plugin ); ?>
				<tr>
					<td>
						<strong><?php echo esc_html( $plugin['name'] ); ?></strong>
						<?php if ( $plugin['required'] ) : ?>
							<span style="color:#b32d2e">&nbsp;<?php esc_html_e( '(الزامی)', 'offlineops' ); ?></span>
						<?php else : ?>
							<span class="description">&nbsp;<?php esc_html_e( '(پیشنهادی)', 'offlineops' ); ?></span>
						<?php endif; ?>
						<p class="description" style="margin:.3em 0 0"><?php echo esc_html( $plugin['why'] ); ?></p>
					</td>
					<td>
						<?php
						echo esc_html(
							array(
								'active'   => __( 'فعال', 'offlineops' ),
								'inactive' => __( 'نصب‌شده', 'offlineops' ),
								'missing'  => __( 'نصب نشده', 'offlineops' ),
							)[ $state ]
						);
						?>
					</td>
					<td><?php echo wp_kses_post( offlineops_plugin_action( $slug, $plugin, $state ) ); ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<?php
}
