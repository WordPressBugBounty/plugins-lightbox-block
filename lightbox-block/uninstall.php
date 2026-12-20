<?php
if ( ! defined( 'ABSPATH' ) ) exit;

// Runs when Lightbox Block is deleted from the Plugins screen.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) exit;

// Nothing is deleted unless an administrator turned on "Delete data on uninstall" (Lightbox → Settings → Uninstall).
$bpllb_options = get_option( 'bpllb_options', [] );
if ( ! is_array( $bpllb_options ) || empty( $bpllb_options['delete_data_on_uninstall'] ) ) {
	return;
}

// Lightbox Block Pro uses the same lightboxes and settings. While it is installed, active or not, everything stays.
// Pro's text domain is "lightbox"; a renamed Pro folder is found by it too.
if ( ! function_exists( 'get_plugins' ) ) {
	require_once ABSPATH . 'wp-admin/includes/plugin.php';
}
foreach ( get_plugins() as $bpllb_file => $bpllb_data ) {
	if ( WP_UNINSTALL_PLUGIN === $bpllb_file ) {
		continue;
	}
	if ( 0 === strpos( $bpllb_file, 'lightbox-block-pro/' ) || in_array( $bpllb_data['TextDomain'] ?? '', [ 'lightbox-block', 'lightbox' ], true ) ) {
		return;
	}
}

// The lightboxes (the `lbb` post type), in every status, with their meta and revisions.
$bpllb_ids = get_posts( [
	'post_type'      => 'lbb',
	'posts_per_page' => -1,
	'fields'         => 'ids',
	'post_status'    => array_keys( get_post_stati() ),
] );
foreach ( $bpllb_ids as $bpllb_id ) {
	wp_delete_post( $bpllb_id, true );
}

// The .webp copies made for gallery images; the original JPG/PNG files stay in the Media Library.
require_once __DIR__ . '/inc/WebP.php';
$bpllb_webp_ids = get_posts( [
	'post_type'      => 'attachment',
	'post_status'    => 'any',
	'posts_per_page' => -1,
	'fields'         => 'ids',
	'meta_key'       => '_lbb_webp', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- one-time cleanup on uninstall.
] );
foreach ( $bpllb_webp_ids as $bpllb_id ) {
	BPLLB_WebP::deleteCopies( $bpllb_id );
}
delete_post_meta_by_key( '_lbb_webp' );
wp_clear_scheduled_hook( 'lbb_webp_convert' );
delete_option( 'lbb_webp_queue' );
delete_transient( 'lbb_webp_gallery_ids' );

// Settings: Auto Lightbox, Image Protection, and this switch.
delete_option( 'lbb_auto_lightbox' );
delete_option( 'lbb_protection' );
delete_option( 'bpllb_options' );

// Left by the usage-data opt-in that earlier versions had (fs_lite_accounts is shared with other plugins and stays).
delete_option( 'lightbox-block-opt_in' );
delete_option( 'lightbox-block-info-check' );
delete_option( 'lightbox-block-marketing-allowed' );
delete_option( 'lightbox-block-redirect' );

// Left by the Black Friday notice that earlier versions had.
delete_metadata( 'user', 0, 'lbb_bfcm_2026_dismissed', '', true );
