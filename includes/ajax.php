<?php
if ( ! defined( 'ABSPATH' ) ) exit;

// ── Helpers ───────────────────────────────────────────────────────────────────

/**
 * Fetch Vimeo oEmbed data for a given video URL.
 */
function nvl_fetch_vimeo_meta( $url ) {
    // Extract Vimeo ID
    if ( ! preg_match( '/vimeo\.com\/(\d+)/', $url, $m ) ) return false;
    $id = $m[1];

    $oembed_url = 'https://vimeo.com/api/oembed.json?url=' . rawurlencode( 'https://vimeo.com/' . $id ) . '&width=1280';
    $resp = wp_remote_get( $oembed_url, [ 'timeout' => 15 ] );
    if ( is_wp_error( $resp ) || wp_remote_retrieve_response_code( $resp ) !== 200 ) return false;

    $data = json_decode( wp_remote_retrieve_body( $resp ), true );
    if ( empty( $data ) ) return false;

    // Duration from a separate endpoint
    $duration_str = '';
    $video_api = wp_remote_get( "https://vimeo.com/api/v2/video/{$id}.json", [ 'timeout' => 10 ] );
    if ( ! is_wp_error( $video_api ) && wp_remote_retrieve_response_code( $video_api ) === 200 ) {
        $vdata = json_decode( wp_remote_retrieve_body( $video_api ), true );
        if ( ! empty( $vdata[0]['duration'] ) ) {
            $secs = (int) $vdata[0]['duration'];
            $duration_str = floor( $secs / 60 ) . ':' . str_pad( $secs % 60, 2, '0', STR_PAD_LEFT );
        }
    }

    // Prefer the largest thumbnail
    $thumb = $data['thumbnail_url'] ?? '';
    // Vimeo oembed thumb is usually _640. Try to upgrade to _1280
    $thumb = preg_replace( '/_\d+\.jpg$/', '_1280.jpg', $thumb );

    return [
        'title'    => $data['title']  ?? ( 'Vimeo ' . $id ),
        'thumb'    => $thumb,
        'duration' => $duration_str,
        'vimeo_id' => $id,
    ];
}

/**
 * Get or create a folder term.
 */
function nvl_get_or_create_folder( $name ) {
    $name = sanitize_text_field( trim( $name ) );
    if ( ! $name ) return 0;
    $term = get_term_by( 'name', $name, 'nvl_folder' );
    if ( $term ) return $term->term_id;
    $result = wp_insert_term( $name, 'nvl_folder' );
    return is_wp_error( $result ) ? 0 : $result['term_id'];
}

/**
 * Serialize a video post into an array for JSON responses.
 */
function nvl_post_to_array( $post_id ) {
    $folders = get_the_terms( $post_id, 'nvl_folder' );
    $folder  = ( $folders && ! is_wp_error( $folders ) ) ? $folders[0] : null;

    return [
        'id'        => $post_id,
        'title'     => get_the_title( $post_id ),
        'url'       => get_post_meta( $post_id, '_nvl_vimeo_url',  true ) ?: '',
        'thumb'     => get_post_meta( $post_id, '_nvl_thumb_url',  true ) ?: '',
        'duration'  => get_post_meta( $post_id, '_nvl_duration',   true ) ?: '',
        'order'     => (int) ( get_post_meta( $post_id, '_nvl_order', true ) ?: 0 ),
        'folder_id' => $folder ? (int) $folder->term_id : 0,
        'folder'    => $folder ? $folder->name : '',
    ];
}

// ── AJAX: Add Videos ──────────────────────────────────────────────────────────
add_action( 'wp_ajax_nvl_add_videos', function () {
    check_ajax_referer( 'nvl_ajax', 'nonce' );
    if ( ! current_user_can( 'upload_files' ) ) wp_send_json_error( 'Permission denied.' );

    $raw_urls  = sanitize_textarea_field( $_POST['urls'] ?? '' );
    $folder_id = intval( $_POST['folder_id'] ?? 0 );
    $new_folder= sanitize_text_field( $_POST['new_folder'] ?? '' );

    if ( $new_folder ) {
        $folder_id = nvl_get_or_create_folder( $new_folder );
    } elseif ( ! $folder_id && isset( $_POST['folder_name'] ) ) {
        $folder_id = nvl_get_or_create_folder( sanitize_text_field( $_POST['folder_name'] ) );
    }

    $urls = array_filter( array_map( 'trim', explode( "\n", $raw_urls ) ) );
    if ( empty( $urls ) ) wp_send_json_error( 'No URLs provided.' );

    $created = [];
    foreach ( $urls as $url ) {
        // dedup check
        $existing = get_posts( [
            'post_type'   => 'nvl_video',
            'meta_key'    => '_nvl_vimeo_url',
            'meta_value'  => $url,
            'numberposts' => 1,
            'post_status' => 'any',
            'fields'      => 'ids',
        ] );
        if ( $existing ) continue;

        $meta = nvl_fetch_vimeo_meta( $url );
        $title = $meta ? $meta['title'] : ( 'Video — ' . $url );

        $post_id = wp_insert_post( [
            'post_type'   => 'nvl_video',
            'post_title'  => $title,
            'post_status' => 'publish',
        ] );
        if ( is_wp_error( $post_id ) ) continue;

        update_post_meta( $post_id, '_nvl_vimeo_url', $url );
        if ( $meta ) {
            update_post_meta( $post_id, '_nvl_thumb_url', $meta['thumb'] );
            update_post_meta( $post_id, '_nvl_duration',  $meta['duration'] );
        }
        if ( $folder_id ) {
            wp_set_object_terms( $post_id, (int) $folder_id, 'nvl_folder' );
        }

        $created[] = nvl_post_to_array( $post_id );
    }

    wp_send_json_success( [
        'created'    => $created,
        'folder_id'  => $folder_id,
        'folder_name'=> $new_folder ? sanitize_text_field( $new_folder ) : '',
    ] );
} );

// ── AJAX: Save Video ──────────────────────────────────────────────────────────
add_action( 'wp_ajax_nvl_save_video', function () {
    check_ajax_referer( 'nvl_ajax', 'nonce' );
    if ( ! current_user_can( 'upload_files' ) ) wp_send_json_error( 'Permission denied.' );

    $post_id   = intval( $_POST['id'] ?? 0 );
    $title     = sanitize_text_field( $_POST['title'] ?? '' );
    $folder_id = intval( $_POST['folder_id'] ?? 0 );
    $order     = intval( $_POST['order'] ?? 0 );

    if ( get_post_type( $post_id ) !== 'nvl_video' ) wp_send_json_error( 'Invalid item.' );

    wp_update_post( [ 'ID' => $post_id, 'post_title' => $title ] );
    update_post_meta( $post_id, '_nvl_order', $order );

    if ( $folder_id ) {
        wp_set_object_terms( $post_id, $folder_id, 'nvl_folder' );
    } else {
        wp_set_object_terms( $post_id, [], 'nvl_folder' );
    }

    wp_send_json_success( nvl_post_to_array( $post_id ) );
} );

// ── AJAX: Delete Video ────────────────────────────────────────────────────────
add_action( 'wp_ajax_nvl_delete_video', function () {
    check_ajax_referer( 'nvl_ajax', 'nonce' );
    if ( ! current_user_can( 'upload_files' ) ) wp_send_json_error( 'Permission denied.' );

    $post_id = intval( $_POST['id'] ?? 0 );
    if ( get_post_type( $post_id ) !== 'nvl_video' ) wp_send_json_error( 'Invalid item.' );

    wp_delete_post( $post_id, true );
    wp_send_json_success( [ 'deleted' => $post_id ] );
} );

// ── AJAX: Refresh Meta ────────────────────────────────────────────────────────
add_action( 'wp_ajax_nvl_refresh_meta', function () {
    check_ajax_referer( 'nvl_ajax', 'nonce' );
    if ( ! current_user_can( 'upload_files' ) ) wp_send_json_error( 'Permission denied.' );

    $post_id = intval( $_POST['id'] ?? 0 );
    if ( get_post_type( $post_id ) !== 'nvl_video' ) wp_send_json_error( 'Invalid item.' );

    $url  = get_post_meta( $post_id, '_nvl_vimeo_url', true );
    $meta = nvl_fetch_vimeo_meta( $url );
    if ( ! $meta ) wp_send_json_error( 'Could not fetch Vimeo metadata.' );

    wp_update_post( [ 'ID' => $post_id, 'post_title' => $meta['title'] ] );
    update_post_meta( $post_id, '_nvl_thumb_url', $meta['thumb'] );
    update_post_meta( $post_id, '_nvl_duration',  $meta['duration'] );

    wp_send_json_success( nvl_post_to_array( $post_id ) );
} );

// ── AJAX: Get All Videos (for initial admin page load) ────────────────────────
add_action( 'wp_ajax_nvl_get_videos', function () {
    check_ajax_referer( 'nvl_ajax', 'nonce' );
    if ( ! current_user_can( 'upload_files' ) ) wp_send_json_error( 'Permission denied.' );

    $folder_id = intval( $_POST['folder_id'] ?? 0 );
    $search    = sanitize_text_field( $_POST['search'] ?? '' );

    $args = [
        'post_type'      => 'nvl_video',
        'posts_per_page' => -1,
        'post_status'    => 'publish',
        'orderby'        => 'date',
        'order'          => 'DESC',
    ];
    if ( $folder_id ) {
        $args['tax_query'] = [[
            'taxonomy' => 'nvl_folder',
            'field'    => 'term_id',
            'terms'    => $folder_id,
        ]];
    }
    if ( $search ) {
        $args['s'] = $search;
    }

    $posts  = get_posts( $args );
    $videos = array_map( fn( $p ) => nvl_post_to_array( $p->ID ), $posts );
    wp_send_json_success( [ 'videos' => $videos ] );
} );

// ── AJAX: Delete Folder (+ all its videos) ────────────────────────────────
add_action( 'wp_ajax_nvl_delete_folder', function () {
    check_ajax_referer( 'nvl_ajax', 'nonce' );
    if ( ! current_user_can( 'upload_files' ) ) wp_send_json_error( 'Permission denied.' );

    $folder_id = intval( $_POST['folder_id'] ?? 0 );
    if ( ! $folder_id || ! term_exists( $folder_id, 'nvl_folder' ) ) {
        wp_send_json_error( 'Invalid folder.' );
    }

    // Fetch all videos in this folder
    $posts = get_posts( [
        'post_type'      => 'nvl_video',
        'posts_per_page' => -1,
        'post_status'    => 'any',
        'fields'         => 'ids',
        'tax_query'      => [[ 'taxonomy' => 'nvl_folder', 'field' => 'term_id', 'terms' => $folder_id ]],
    ] );

    $deleted_count = 0;
    foreach ( $posts as $post_id ) {
        if ( wp_delete_post( $post_id, true ) ) $deleted_count++;
    }

    // Delete the taxonomy term
    wp_delete_term( $folder_id, 'nvl_folder' );

    wp_send_json_success( [ 'deleted_videos' => $deleted_count ] );
} );
