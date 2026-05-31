<?php
/**
 * Plugin Name: Nexus Video Library
 * Description: A Vimeo video library manager for WordPress with an Elementor widget. Addon for Nexus Elements.
 * Plugin URI:  https://yourfreelancesite.com/
 * Version:     1.2.2
 * Author:      Mubashir Zulfiqar
 * Text Domain: nexus-video-library
 */

if ( ! defined( 'ABSPATH' ) ) exit;

define( 'NEXUS_VIDEO_LIBRARY', '1.2.2' );
define( 'NVL_DIR', plugin_dir_path( __FILE__ ) );
define( 'NVL_URL', plugin_dir_url( __FILE__ ) );

// ── Core includes ────────────────────────────────────────────────────────────
require_once NVL_DIR . 'includes/cpt.php';
require_once NVL_DIR . 'includes/ajax.php';

// ── Admin menu & page ─────────────────────────────────────────────────────────
add_action( 'admin_menu', function () {
    add_menu_page(
        __( 'Nexus Video Library', 'nexus-video-library' ),
        __( 'Video Library', 'nexus-video-library' ),
        'upload_files',
        'nexus-video-library',
        'nvl_render_admin_page',
        'dashicons-video-alt3',
        26
    );
} );

function nvl_render_admin_page() {
    require_once NVL_DIR . 'admin/page.php';
}

// ── Admin assets ──────────────────────────────────────────────────────────────
add_action( 'admin_enqueue_scripts', function ( $hook ) {
    if ( $hook !== 'toplevel_page_nexus-video-library' ) return;

    wp_enqueue_style(
        'nvl-admin-css',
        NVL_URL . 'admin/admin.css',
        [],
        NEXUS_VIDEO_LIBRARY
    );
    wp_enqueue_script(
        'nvl-admin-js',
        NVL_URL . 'admin/admin.js',
        [ 'jquery' ],
        NEXUS_VIDEO_LIBRARY,
        true
    );
    wp_localize_script( 'nvl-admin-js', 'nvlAdmin', [
        'ajaxUrl' => admin_url( 'admin-ajax.php' ),
        'nonce'   => wp_create_nonce( 'nvl_ajax' ),
    ] );
} );
