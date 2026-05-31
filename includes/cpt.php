<?php
if ( ! defined( 'ABSPATH' ) ) exit;

// ── Custom Post Type: nvl_video ───────────────────────────────────────────────
add_action( 'init', function () {
    register_post_type( 'nvl_video', [
        'labels' => [
            'name'          => __( 'Videos', 'nexus-video-library' ),
            'singular_name' => __( 'Video', 'nexus-video-library' ),
        ],
        'public'              => false,
        'show_ui'             => false,
        'show_in_menu'        => false,
        'show_in_rest'        => false,
        'supports'            => [ 'title', 'thumbnail' ],
        'has_archive'         => false,
        'rewrite'             => false,
        'capability_type'     => 'post',
        'map_meta_cap'        => true,
    ] );

    // ── Taxonomy: nvl_folder ─────────────────────────────────────────────────
    register_taxonomy( 'nvl_folder', 'nvl_video', [
        'labels' => [
            'name'          => __( 'Folders', 'nexus-video-library' ),
            'singular_name' => __( 'Folder', 'nexus-video-library' ),
        ],
        'public'            => false,
        'show_ui'           => false,
        'show_in_rest'      => false,
        'hierarchical'      => false,
        'rewrite'           => false,
    ] );
} );
