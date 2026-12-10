<?php
/**
 * GitHub release updates for the installed OfflineOps parent theme.
 *
 * @package OfflineOps
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const OFFLINEOPS_UPDATE_URI = 'https://github.com/saqi-sn/offlineops-wp-theme';
const OFFLINEOPS_UPDATE_RESULT = 'offlineops_last_manual_release';

/** @return array|WP_Error Release data, or an empty array when no release exists. */
function offlineops_fetch_latest_release() {
	$response = wp_remote_get( 'https://api.github.com/repos/saqi-sn/offlineops-wp-theme/releases/latest', array(
		'timeout'             => 8,
		'redirection'         => 0,
		'limit_response_size' => 256 * 1024,
		'headers'             => array( 'Accept' => 'application/vnd.github+json' ),
	) );
	$status = wp_remote_retrieve_response_code( $response );
	if ( 404 === $status ) {
		return array();
	}
	if ( 200 !== $status ) {
		return new WP_Error( 'offlineops_update_unreachable' );
	}

	$release = json_decode( wp_remote_retrieve_body( $response ), true );
	$tag     = $release['tag_name'] ?? '';
	if ( ! is_string( $tag ) || ! preg_match( '/\Av((?:0|[1-9][0-9]*)\.(?:0|[1-9][0-9]*)\.(?:0|[1-9][0-9]*))\z/', $tag, $match )
		|| false !== ( $release['draft'] ?? null ) || false !== ( $release['prerelease'] ?? null ) ) {
		return new WP_Error( 'offlineops_update_invalid' );
	}

	$version = $match[1];
	$name    = "offlineops-{$version}.zip";
	$package = OFFLINEOPS_UPDATE_URI . "/releases/download/{$tag}/{$name}";
	foreach ( (array) ( $release['assets'] ?? array() ) as $asset ) {
		if ( $name !== ( $asset['name'] ?? '' ) || $package !== ( $asset['browser_download_url'] ?? '' ) || 'uploaded' !== ( $asset['state'] ?? '' ) ) {
			continue;
		}
		return array(
			'id'          => OFFLINEOPS_UPDATE_URI,
			'theme'       => 'offlineops',
			'version'     => $version,
			'new_version' => $version,
			'url'         => OFFLINEOPS_UPDATE_URI . "/releases/tag/{$tag}",
			'package'     => $package,
		);

	}

	return new WP_Error( 'offlineops_update_invalid' );
}

add_filter( 'update_themes_github.com', function ( $update, array $theme, string $stylesheet ) {
	if ( 'offlineops' !== $stylesheet || OFFLINEOPS_UPDATE_URI !== ( $theme['UpdateURI'] ?? '' ) ) {
		return $update;
	}
	// Core can rebuild its update list on cron or in wp-admin without calling GitHub.
	$release = get_site_option( OFFLINEOPS_UPDATE_RESULT, array() );
	return $release ?: $update;
}, 10, 3 );

add_filter( 'auto_update_theme', function ( $update, $item ) {
	return 'offlineops' === ( $item->theme ?? '' ) ? false : $update;
}, 10, 2 );

// Validate the downloaded release before WordPress moves the installed theme to its backup directory.
add_filter( 'upgrader_source_selection', function ( $source, $remote_source, $upgrader, array $extra ) {
	if ( is_wp_error( $source ) || ! $upgrader instanceof Theme_Upgrader || 'offlineops' !== ( $extra['theme'] ?? '' ) ) {
		return $source;
	}
	$update = get_site_transient( 'update_themes' )->response['offlineops'] ?? array();
	if ( OFFLINEOPS_UPDATE_URI !== ( $update['id'] ?? '' ) ) {
		return $source;
	}
	if ( 'offlineops' !== basename( untrailingslashit( $source ) ) ) {
		return new WP_Error( 'offlineops_update_folder', __( 'The OfflineOps update ZIP must contain an offlineops folder.', 'offlineops' ) );
	}
	$checked = $upgrader->check_package( $source );
	if ( is_wp_error( $checked ) ) {
		return $checked;
	}
	if ( ( $upgrader->new_theme_data['Version'] ?? '' ) !== ( $update['new_version'] ?? '' ) ) {
		return new WP_Error( 'offlineops_update_version', __( 'The OfflineOps ZIP version does not match the GitHub release.', 'offlineops' ) );
	}
	return $source;
}, 20, 4 );

function offlineops_can_check_theme_updates(): bool {
	return 'offlineops' === get_template() && current_user_can( 'update_themes' ) && wp_is_file_mod_allowed( 'update_themes' );
}

add_action( 'admin_post_offlineops_check_theme_update', function (): void {
	if ( ! offlineops_can_check_theme_updates() || 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
		wp_die( esc_html__( 'You are not allowed to check for OfflineOps updates.', 'offlineops' ), '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'offlineops_check_theme_update' );

	$release = offlineops_fetch_latest_release();
	if ( is_wp_error( $release ) ) {
		$status = $release->get_error_code();
	} else {
		update_site_option( OFFLINEOPS_UPDATE_RESULT, $release );
		// Update only our entry so a manual check also works if WordPress.org is unreachable.
		$updates = get_site_transient( 'update_themes' );
		$updates = is_object( $updates ) ? $updates : new stdClass();
		$updates->checked['offlineops'] = OFFLINEOPS_VERSION;
		unset( $updates->response['offlineops'], $updates->no_update['offlineops'] );
		if ( ! $release ) {
			$status = 'no_release';
		} elseif ( version_compare( $release['new_version'], OFFLINEOPS_VERSION, '>' ) ) {
			$updates->response['offlineops'] = $release;
			$status = 'available';
		} else {
			$updates->no_update['offlineops'] = $release;
			$status = 'current';
		}
		set_site_transient( 'update_themes', $updates );
	}

	$screen = is_multisite() ? network_admin_url( 'themes.php' ) : admin_url( 'themes.php' );
	wp_safe_redirect( add_query_arg( 'offlineops_update', $status, $screen ), 303 );
	exit;
} );

function offlineops_theme_update_notice(): void {
	$screen = get_current_screen();
	if ( ! $screen || ! in_array( $screen->id, array( 'themes', 'themes-network' ), true ) || ! offlineops_can_check_theme_updates() ) {
		return;
	}
	$messages = array(
		'available'                    => __( 'An OfflineOps update is available. Use the Update now link for the theme below.', 'offlineops' ),
		'current'                      => __( 'OfflineOps is up to date.', 'offlineops' ),
		'no_release'                   => __( 'No published OfflineOps release was found on GitHub.', 'offlineops' ),
		'offlineops_update_unreachable' => __( 'Could not reach GitHub or GitHub rate-limited the check. Try again later.', 'offlineops' ),
		'offlineops_update_invalid'     => __( 'The latest OfflineOps release does not have a valid theme ZIP. Contact the theme maintainer.', 'offlineops' ),
	);
	$status = isset( $_GET['offlineops_update'] ) && is_string( $_GET['offlineops_update'] ) ? sanitize_key( wp_unslash( $_GET['offlineops_update'] ) ) : '';
	?>
	<div class="notice notice-info">
		<p>
			<?php
			/* translators: %s: Installed theme version. */
			printf( esc_html__( 'OfflineOps version %s', 'offlineops' ), esc_html( OFFLINEOPS_VERSION ) );
			if ( isset( $messages[ $status ] ) ) {
				echo ' — ' . esc_html( $messages[ $status ] );
			}
			?>
		</p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="offlineops_check_theme_update">
			<?php wp_nonce_field( 'offlineops_check_theme_update' ); ?>
			<p><button type="submit" class="button"><?php esc_html_e( 'Check for OfflineOps updates', 'offlineops' ); ?></button></p>
		</form>
	</div>
	<?php
}
add_action( 'admin_notices', 'offlineops_theme_update_notice' );
add_action( 'network_admin_notices', 'offlineops_theme_update_notice' );
