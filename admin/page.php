<?php
if ( ! defined( 'ABSPATH' ) ) exit;

// Fetch all folders and videos for initial render
$folders = get_terms( [ 'taxonomy' => 'nvl_folder', 'hide_empty' => false, 'orderby' => 'name' ] );
if ( is_wp_error( $folders ) ) $folders = [];

$all_videos = get_posts( [
    'post_type'      => 'nvl_video',
    'posts_per_page' => -1,
    'post_status'    => 'publish',
    'orderby'        => 'date',
    'order'          => 'DESC',
] );
?>
<div class="wrap nvl-wrap" id="nvl-admin-root">

    <!-- ── Page header ───────────────────────────────────────────────────── -->
    <div class="nvl-page-header">
        <h1><?php esc_html_e( 'Nexus Video Library', 'nexus-video-library' ); ?></h1>
        <div class="nvl-header-actions">
            <label id="nvl-select-all-wrap" class="nvl-select-all-label" style="display:none;">
                <input type="checkbox" id="nvl-select-all">
                <span><?php esc_html_e( 'Select All', 'nexus-video-library' ); ?></span>
            </label>
            <button type="button" class="nvl-btn nvl-btn-danger" id="nvl-btn-bulk-delete" style="display:none;">
                <?php esc_html_e( 'Delete Selected', 'nexus-video-library' ); ?>
            </button>
            <button type="button" class="nvl-btn nvl-btn-primary" id="nvl-btn-add-videos">
                + <?php esc_html_e( 'Add Videos', 'nexus-video-library' ); ?>
            </button>
        </div>
    </div>

    <!-- ── Add Video Form ────────────────────────────────────────────────── -->
    <div class="nvl-card" id="nvl-add-form-wrap" style="display:none;">
        <h3><?php esc_html_e( 'Add Vimeo Videos', 'nexus-video-library' ); ?></h3>
        <div class="nvl-add-form-grid">
            <div class="nvl-add-form-left">
                <label class="nvl-field-label"><?php esc_html_e( 'Vimeo URLs (one per line)', 'nexus-video-library' ); ?></label>
                <textarea id="nvl-vf-urls" placeholder="https://vimeo.com/123456789&#10;https://vimeo.com/987654321"></textarea>
                <p class="nvl-helper-text">
                    <?php esc_html_e( 'Paste multiple URLs at once. Title, thumbnail and duration will be auto-fetched.', 'nexus-video-library' ); ?>
                </p>
                <p class="nvl-helper-note">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="vertical-align:-2px;"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    <?php esc_html_e( 'Only Vimeo videos are supported at this time.', 'nexus-video-library' ); ?>
                </p>
            </div>
            <div class="nvl-add-form-right">
                <label class="nvl-field-label"><?php esc_html_e( 'Assign to Folder', 'nexus-video-library' ); ?></label>
                <select id="nvl-vf-folder">
                    <option value=""><?php esc_html_e( '— Create New Folder —', 'nexus-video-library' ); ?></option>
                    <?php foreach ( $folders as $f ) : ?>
                    <option value="<?php echo esc_attr( $f->term_id ); ?>"><?php echo esc_html( $f->name ); ?></option>
                    <?php endforeach; ?>
                </select>

                <label class="nvl-field-label" id="nvl-new-folder-label"><?php esc_html_e( 'New Folder Name', 'nexus-video-library' ); ?></label>
                <input type="text" id="nvl-vf-new-folder" placeholder="<?php esc_attr_e( 'e.g. Summer 2026 Campaign', 'nexus-video-library' ); ?>">

                <div class="nvl-add-form-actions">
                    <button type="button" class="nvl-btn nvl-btn-secondary" id="nvl-vf-cancel"><?php esc_html_e( 'Cancel', 'nexus-video-library' ); ?></button>
                    <button type="button" class="nvl-btn nvl-btn-primary" id="nvl-vf-submit"><?php esc_html_e( 'Add Videos', 'nexus-video-library' ); ?></button>
                </div>
            </div>
        </div>
    </div>

    <!-- ── Filter Bar ────────────────────────────────────────────────────── -->
    <div class="nvl-card nvl-filter-bar">
        <div class="nvl-filter-left">
            <select id="nvl-filter-folder-select">
                <option value=""><?php esc_html_e( '— All Folders —', 'nexus-video-library' ); ?></option>
                <?php foreach ( $folders as $f ) : ?>
                <option value="<?php echo esc_attr( $f->term_id ); ?>"><?php echo esc_html( $f->name ); ?></option>
                <?php endforeach; ?>
            </select>
            <button type="button" class="nvl-btn nvl-btn-danger nvl-btn-sm" id="nvl-btn-delete-folder" style="display:none;" title="Delete this folder and all its videos">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M3 6h18M9 6V4h6v2M19 6l-1 14H6L5 6"/></svg>
                <?php esc_html_e( 'Delete Folder', 'nexus-video-library' ); ?>
            </button>
        </div>
        <div class="nvl-filter-right">
            <input type="text" id="nvl-search-input" placeholder="<?php esc_attr_e( 'Search videos…', 'nexus-video-library' ); ?>">
            <button type="button" class="nvl-btn nvl-btn-secondary" id="nvl-search-btn"><?php esc_html_e( 'Search', 'nexus-video-library' ); ?></button>
        </div>
    </div>

    <!-- ── Main Content Area ─────────────────────────────────────────────── -->
    <div id="nvl-main-area" class="nvl-main-area nvl-main-area--split">

        <!-- Grid -->
        <div id="nvl-grid-wrap">
            <div class="nvl-video-grid" id="nvl-video-grid">
                <?php if ( empty( $all_videos ) ) : ?>
                <p class="nvl-empty-state"><?php esc_html_e( 'No videos yet. Click "+ Add Videos" to get started.', 'nexus-video-library' ); ?></p>
                <?php else : foreach ( $all_videos as $v ) :
                    $vid   = nvl_post_to_array( $v->ID );
                    $thumb = $vid['thumb'] ?: '';
                    $dur   = $vid['duration'];
                    $fid   = $vid['folder_id'];
                ?>
                <div class="nvl-card-item" data-id="<?php echo esc_attr( $vid['id'] ); ?>" data-folder-id="<?php echo esc_attr( $fid ); ?>">
                    <div class="nvl-card-thumb" style="<?php echo $thumb ? 'background-image:url(' . esc_url($thumb) . ')' : ''; ?>">
                        <?php if ( $dur ) : ?>
                        <span class="nvl-duration-badge"><?php echo esc_html( $dur ); ?></span>
                        <?php endif; ?>
                        <div class="nvl-card-actions">
                            <button class="nvl-action-btn nvl-delete-btn" data-id="<?php echo esc_attr( $vid['id'] ); ?>" title="Delete">
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M3 6h18M9 6V4h6v2M19 6l-1 14H6L5 6"/></svg>
                            </button>
                        </div>
                        <label class="nvl-card-check-wrap" title="Select">
                            <input type="checkbox" class="nvl-card-checkbox" data-id="<?php echo esc_attr( $vid['id'] ); ?>">
                            <span class="nvl-card-check-mark"></span>
                        </label>
                        <div class="nvl-card-overlay"></div>
                    </div>
                </div>
                <?php endforeach; endif; ?>
            </div>
        </div>

        <!-- Detail Panel (always visible) -->
        <div id="nvl-detail-panel">
            <div class="nvl-card nvl-detail-card">
                <h3 class="nvl-detail-title"><?php esc_html_e( 'Video Details', 'nexus-video-library' ); ?></h3>

                <!-- Placeholder shown when no video is selected -->
                <div id="nvl-dp-placeholder" class="nvl-dp-placeholder">
                    <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="#c3c4c7" stroke-width="1.5"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/><polygon points="10 9 15 12 10 15"/></svg>
                    <p><?php esc_html_e( 'Click a video to view and edit its details.', 'nexus-video-library' ); ?></p>
                </div>

                <!-- Fields (hidden until a video is selected) -->
                <div id="nvl-dp-fields" style="display:none;">
                    <div class="nvl-detail-thumb-wrap">
                        <div id="nvl-dp-thumb-img" class="nvl-detail-thumb-img"></div>
                    </div>

                    <div class="nvl-detail-fields">
                        <label class="nvl-field-label"><?php esc_html_e( 'Title', 'nexus-video-library' ); ?></label>
                        <input type="text" id="nvl-dp-title" class="nvl-input">

                        <label class="nvl-field-label"><?php esc_html_e( 'Vimeo URL', 'nexus-video-library' ); ?></label>
                        <div id="nvl-dp-url" class="nvl-readonly-field"></div>

                        <label class="nvl-field-label"><?php esc_html_e( 'Duration', 'nexus-video-library' ); ?></label>
                        <div id="nvl-dp-duration" class="nvl-readonly-field"></div>

                        <label class="nvl-field-label"><?php esc_html_e( 'Folder', 'nexus-video-library' ); ?></label>
                        <select id="nvl-dp-folder" class="nvl-input">
                            <option value=""><?php esc_html_e( '— No Folder —', 'nexus-video-library' ); ?></option>
                            <?php foreach ( $folders as $f ) : ?>
                            <option value="<?php echo esc_attr( $f->term_id ); ?>"><?php echo esc_html( $f->name ); ?></option>
                            <?php endforeach; ?>
                        </select>

                        <label class="nvl-field-label"><?php esc_html_e( 'Order', 'nexus-video-library' ); ?></label>
                        <input type="number" id="nvl-dp-order" class="nvl-input" min="0" step="1">
                    </div>

                    <div class="nvl-detail-actions">
                        <button type="button" class="nvl-btn nvl-btn-secondary" id="nvl-dp-refresh">
                            <?php esc_html_e( 'Refresh Meta', 'nexus-video-library' ); ?>
                        </button>
                        <button type="button" class="nvl-btn nvl-btn-primary" id="nvl-dp-save">
                            <?php esc_html_e( 'Save', 'nexus-video-library' ); ?>
                        </button>
                        <button type="button" class="nvl-btn nvl-btn-danger" id="nvl-dp-delete">
                            <?php esc_html_e( 'Delete', 'nexus-video-library' ); ?>
                        </button>
                    </div>
                </div>

                <input type="hidden" id="nvl-dp-current-id" value="">
            </div>
        </div>

    </div><!-- /.nvl-main-area -->

    <!-- Folder data for JS -->
    <script>
    var nvlFolders = <?php echo wp_json_encode( array_map( fn($f) => ['id' => $f->term_id, 'name' => $f->name], $folders ) ); ?>;
    </script>
</div>
