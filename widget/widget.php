<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class Nexus_Video_Library_Widget extends \Elementor\Widget_Base {

    public function get_name()       { return 'nexus_video_library'; }
    public function get_title()      { return esc_html__( 'Nexus Video Library', 'nexus-video-library' ); }
    public function get_icon()       { return 'eicon-video-playlist'; }
    public function get_categories() { return [ 'nexus-category' ]; }
    public function get_keywords()   { return [ 'nexus', 'video', 'library', 'vimeo', 'folder', 'playlist' ]; }

    public function get_style_depends()  { return [ 'nvl-widget-css' ]; }
    public function get_script_depends() { return [ 'nvl-widget-js' ]; }

    protected function register_controls() {

        // ── CONTENT: Video Library ────────────────────────────────────────────
        $this->start_controls_section( 'content_section', [
            'label' => esc_html__( 'Video Library', 'nexus-video-library' ),
            'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
        ] );

        $folder_options = [ '' => esc_html__( '— All Folders —', 'nexus-video-library' ) ];
        $terms = get_terms( [ 'taxonomy' => 'nvl_folder', 'hide_empty' => false ] );
        if ( ! is_wp_error( $terms ) ) {
            foreach ( $terms as $t ) {
                $folder_options[ $t->term_id ] = $t->name;
            }
        }

        $this->add_control( 'folders', [
            'label'       => esc_html__( 'Folders to Show', 'nexus-video-library' ),
            'type'        => \Elementor\Controls_Manager::SELECT2,
            'options'     => $folder_options,
            'multiple'    => true,
            'label_block' => true,
            'description' => esc_html__( 'Leave empty to show all folders.', 'nexus-video-library' ),
        ] );

        $this->add_control( 'initial_count', [
            'label'   => esc_html__( 'Initial Videos Per Folder', 'nexus-video-library' ),
            'type'    => \Elementor\Controls_Manager::NUMBER,
            'default' => 5,
            'min'     => 1,
            'max'     => 20,
        ] );

        $this->add_control( 'chunk_size', [
            'label'       => esc_html__( '"Show More" Chunk Size', 'nexus-video-library' ),
            'type'        => \Elementor\Controls_Manager::NUMBER,
            'default'     => 5,
            'min'         => 1,
            'max'         => 20,
            'description' => esc_html__( 'How many extra videos to reveal per click.', 'nexus-video-library' ),
        ] );

        $this->add_control( 'show_video_count', [
            'label'        => esc_html__( 'Show Video Count', 'nexus-video-library' ),
            'type'         => \Elementor\Controls_Manager::SWITCHER,
            'default'      => 'yes',
            'return_value' => 'yes',
        ] );

        $this->add_control( 'show_duration', [
            'label'        => esc_html__( 'Show Duration Badge', 'nexus-video-library' ),
            'type'         => \Elementor\Controls_Manager::SWITCHER,
            'default'      => 'yes',
            'return_value' => 'yes',
        ] );

        $this->add_control( 'orderby', [
            'label'   => esc_html__( 'Order By', 'nexus-video-library' ),
            'type'    => \Elementor\Controls_Manager::SELECT,
            'default' => 'order',
            'options' => [
                'order' => esc_html__( 'Manual Order', 'nexus-video-library' ),
                'date'  => esc_html__( 'Date Added', 'nexus-video-library' ),
                'title' => esc_html__( 'Title', 'nexus-video-library' ),
                'rand'  => esc_html__( 'Random', 'nexus-video-library' ),
            ],
        ] );

        $this->add_control( 'separator_accordion', [
            'type'  => \Elementor\Controls_Manager::DIVIDER,
        ] );

        $this->add_control( 'remember_state', [
            'label'        => esc_html__( 'Remember Expanded State', 'nexus-video-library' ),
            'type'         => \Elementor\Controls_Manager::SWITCHER,
            'default'      => '',     // off by default
            'return_value' => 'yes',
            'description'  => esc_html__( 'When enabled, returning to a folder after switching keeps it at its last expanded count (uses localStorage).', 'nexus-video-library' ),
        ] );

        $this->end_controls_section();

        // ── STYLE: Layout ─────────────────────────────────────────────────────
        $this->start_controls_section( 'style_layout', [
            'label' => esc_html__( 'Layout', 'nexus-video-library' ),
            'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
        ] );

        $this->add_responsive_control( 'columns', [
            'label'          => esc_html__( 'Columns', 'nexus-video-library' ),
            'type'           => \Elementor\Controls_Manager::SLIDER,
            'range'          => [ 'px' => [ 'min' => 1, 'max' => 8, 'step' => 1 ] ],
            'default'        => [ 'size' => 5 ],
            'tablet_default' => [ 'size' => 3 ],
            'mobile_default' => [ 'size' => 2 ],
            'selectors'      => [ '{{WRAPPER}}' => '--nvl-cols: {{SIZE}};' ],
        ] );

        $this->add_responsive_control( 'gap', [
            'label'     => esc_html__( 'Gap', 'nexus-video-library' ),
            'type'      => \Elementor\Controls_Manager::SLIDER,
            'range'     => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
            'default'   => [ 'unit' => 'px', 'size' => 12 ],
            'selectors' => [ '{{WRAPPER}}' => '--nvl-gap: {{SIZE}}{{UNIT}};' ],
        ] );

        $this->add_responsive_control( 'folder_spacing', [
            'label'     => esc_html__( 'Section Spacing', 'nexus-video-library' ),
            'type'      => \Elementor\Controls_Manager::SLIDER,
            'range'     => [ 'px' => [ 'min' => 0, 'max' => 80 ] ],
            'default'   => [ 'unit' => 'px', 'size' => 32 ],
            'selectors' => [ '{{WRAPPER}} .nvl-folder-section' => 'margin-bottom: {{SIZE}}{{UNIT}};' ],
        ] );

        $this->end_controls_section();

        // ── STYLE: Folder Heading ────────────────────────────────────────────
        $this->start_controls_section( 'style_heading', [
            'label' => esc_html__( 'Folder Heading', 'nexus-video-library' ),
            'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
        ] );

        $this->add_control( 'heading_color', [
            'label'     => esc_html__( 'Heading Color', 'nexus-video-library' ),
            'type'      => \Elementor\Controls_Manager::COLOR,
            'default'   => '#060606',
            'selectors' => [ '{{WRAPPER}} .nvl-folder-name' => 'color: {{VALUE}};' ],
        ] );

        $this->add_control( 'heading_accent_color', [
            'label'     => esc_html__( 'First Word Accent Color', 'nexus-video-library' ),
            'type'      => \Elementor\Controls_Manager::COLOR,
            'default'   => '#D63384',
            'selectors' => [ '{{WRAPPER}} .nvl-folder-name em' => 'color: {{VALUE}};' ],
        ] );

        $this->add_control( 'count_color', [
            'label'     => esc_html__( 'Count Color', 'nexus-video-library' ),
            'type'      => \Elementor\Controls_Manager::COLOR,
            'default'   => '#aaaaaa',
            'selectors' => [ '{{WRAPPER}} .nvl-folder-count' => 'color: {{VALUE}};' ],
        ] );

        $this->end_controls_section();

        // ── STYLE: Active Highlight ──────────────────────────────────────────
        $this->start_controls_section( 'style_active', [
            'label' => esc_html__( 'Active Folder Highlight', 'nexus-video-library' ),
            'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
        ] );

        $this->add_control( 'active_bg', [
            'label'     => esc_html__( 'Background Tint', 'nexus-video-library' ),
            'type'      => \Elementor\Controls_Manager::COLOR,
            'default'   => 'rgba(214,51,132,0.04)',
            'selectors' => [ '{{WRAPPER}} .nvl-folder-section.nvl-is-active' => 'background: {{VALUE}};' ],
        ] );

        $this->add_control( 'active_border_color', [
            'label'     => esc_html__( 'Left Border Color', 'nexus-video-library' ),
            'type'      => \Elementor\Controls_Manager::COLOR,
            'default'   => '#D63384',
            'selectors' => [ '{{WRAPPER}} .nvl-folder-section.nvl-is-active' => 'border-left-color: {{VALUE}};' ],
        ] );

        $this->end_controls_section();

        // ── STYLE: Show More Button ──────────────────────────────────────────
        $this->start_controls_section( 'style_showmore', [
            'label' => esc_html__( 'Show More Button', 'nexus-video-library' ),
            'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
        ] );

        $this->add_control( 'showmore_bg', [
            'label'     => esc_html__( 'Button Background', 'nexus-video-library' ),
            'type'      => \Elementor\Controls_Manager::COLOR,
            'default'   => '#D63384',
            'selectors' => [ '{{WRAPPER}} .nvl-show-more-btn' => 'background: {{VALUE}};' ],
        ] );

        $this->add_control( 'showmore_color', [
            'label'     => esc_html__( 'Button Text Color', 'nexus-video-library' ),
            'type'      => \Elementor\Controls_Manager::COLOR,
            'default'   => '#ffffff',
            'selectors' => [ '{{WRAPPER}} .nvl-show-more-btn' => 'color: {{VALUE}};' ],
        ] );

        $this->end_controls_section();
    }

    protected function render() {
        $settings      = $this->get_settings_for_display();
        $folder_ids    = $settings['folders'] ?? [];
        $initial_count = max( 1, intval( $settings['initial_count'] ?? 5 ) );
        $chunk_size    = max( 1, intval( $settings['chunk_size'] ?? 5 ) );
        $show_count    = 'yes' === ( $settings['show_video_count'] ?? 'yes' );
        $show_duration = 'yes' === ( $settings['show_duration'] ?? 'yes' );
        $orderby       = $settings['orderby'] ?? 'order';
        $remember      = 'yes' === ( $settings['remember_state'] ?? '' ) ? 1 : 0;

        $order_map = [
            'order' => [ 'orderby' => 'meta_value_num', 'meta_key' => '_nvl_order', 'order' => 'ASC' ],
            'date'  => [ 'orderby' => 'date',  'order' => 'DESC' ],
            'title' => [ 'orderby' => 'title', 'order' => 'ASC' ],
            'rand'  => [ 'orderby' => 'rand' ],
        ];
        $order_args = $order_map[ $orderby ] ?? $order_map['order'];

        $terms_to_show = [];
        if ( ! empty( $folder_ids ) ) {
            foreach ( (array) $folder_ids as $tid ) {
                $term = get_term( (int) $tid, 'nvl_folder' );
                if ( $term && ! is_wp_error( $term ) ) $terms_to_show[] = $term;
            }
        } else {
            $all_terms = get_terms( [ 'taxonomy' => 'nvl_folder', 'hide_empty' => true ] );
            if ( ! is_wp_error( $all_terms ) ) $terms_to_show = $all_terms;
        }

        if ( empty( $terms_to_show ) ) {
            echo '<p>' . esc_html__( 'No videos found.', 'nexus-video-library' ) . '</p>';
            return;
        }

        $uid = 'nvl-' . $this->get_id();
        ?>
        <div id="<?php echo esc_attr( $uid ); ?>" class="nvl-widget-wrap"
             data-uid="<?php echo esc_attr( $uid ); ?>"
             data-remember="<?php echo esc_attr( $remember ); ?>">

        <?php
        $is_first_section   = true;
        $prev_had_showmore  = false;
        foreach ( $terms_to_show as $term ) :
            $q_args = array_merge( [
                'post_type'      => 'nvl_video',
                'posts_per_page' => -1,
                'post_status'    => 'publish',
                'no_found_rows'  => true,
                'tax_query'      => [[
                    'taxonomy' => 'nvl_folder',
                    'field'    => 'term_id',
                    'terms'    => $term->term_id,
                ]],
            ], $order_args );

            $videos = get_posts( $q_args );
            if ( empty( $videos ) ) continue;

            $total        = count( $videos );
            $extras_total = max( 0, $total - $initial_count );
            $first_chunk  = min( $chunk_size, $extras_total );

            $words      = explode( ' ', $term->name );
            $first_word = array_shift( $words );
            $rest_words = $words ? ' ' . implode( ' ', $words ) : '';
            $folder_slug = sanitize_html_class( $term->slug );
            $state_key   = $uid . '__' . $folder_slug;

            // Draw a divider between folders.
            // Skip if: this is the first folder,
            //          OR the previous folder already has a show-more line.
            if ( ! $is_first_section && ! $prev_had_showmore ) :
        ?>
        <hr class="nvl-section-divider">
        <?php endif; ?>
        <div class="nvl-folder-section"
             data-folder="<?php echo esc_attr( $folder_slug ); ?>"
             data-initial="<?php echo esc_attr( $initial_count ); ?>"
             data-chunk="<?php echo esc_attr( $chunk_size ); ?>"
             data-total="<?php echo esc_attr( $total ); ?>"
             data-extras-total="<?php echo esc_attr( $extras_total ); ?>"
             data-state-key="<?php echo esc_attr( $state_key ); ?>">

            <div class="nvl-folder-heading">
                <h3 class="nvl-folder-name">
                    <em><?php echo esc_html( $first_word ); ?></em><?php echo esc_html( $rest_words ); ?>
                </h3>
                <?php if ( $show_count ) : ?>
                <span class="nvl-folder-count"><?php echo esc_html( $total ); ?> videos</span>
                <?php endif; ?>
            </div>

            <!-- ── Always-visible initial grid ─── -->
            <div class="nvl-video-grid-fe nvl-grid-initial">
                <?php foreach ( array_slice( $videos, 0, $initial_count ) as $post ) :
                    $v_url     = get_post_meta( $post->ID, '_nvl_vimeo_url', true ) ?: '';
                    $thumb     = get_post_meta( $post->ID, '_nvl_thumb_url', true ) ?: '';
                    $dur       = get_post_meta( $post->ID, '_nvl_duration',  true ) ?: '';
                    $title     = get_the_title( $post->ID );
                    $embed_url = '';
                    if ( preg_match( '/vimeo\.com\/(\d+)/', $v_url, $m ) ) {
                        $embed_url = 'https://player.vimeo.com/video/' . $m[1] . '?autoplay=1&title=0&byline=0&portrait=0';
                    }
                ?>
                <div class="nvl-fe-card"
                     data-embed="<?php echo esc_attr( $embed_url ); ?>"
                     title="<?php echo esc_attr( $title ); ?>">
                    <div class="nvl-fe-thumb" style="<?php echo $thumb ? 'background-image:url(' . esc_url( $thumb ) . ')' : ''; ?>">
                        <?php if ( $show_duration && $dur ) : ?>
                        <span class="nvl-fe-duration"><?php echo esc_html( $dur ); ?></span>
                        <?php endif; ?>
                        <div class="nvl-fe-overlay"><div class="nvl-fe-play">
                            <svg viewBox="0 0 24 24" fill="#D63384" width="18" height="18"><path d="M8 5v14l11-7z"/></svg>
                        </div></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <?php if ( $extras_total > 0 ) :
                $extra_videos = array_slice( $videos, $initial_count );
            ?>
            <!-- ── Collapsible extras ─── -->
            <div class="nvl-extras-wrap" style="max-height:0;overflow:hidden;" aria-expanded="false">
                <div class="nvl-video-grid-fe nvl-extras-grid">
                    <?php foreach ( $extra_videos as $ei => $post ) :
                        $v_url     = get_post_meta( $post->ID, '_nvl_vimeo_url', true ) ?: '';
                        $thumb     = get_post_meta( $post->ID, '_nvl_thumb_url', true ) ?: '';
                        $dur       = get_post_meta( $post->ID, '_nvl_duration',  true ) ?: '';
                        $title     = get_the_title( $post->ID );
                        $embed_url = '';
                        if ( preg_match( '/vimeo\.com\/(\d+)/', $v_url, $m ) ) {
                            $embed_url = 'https://player.vimeo.com/video/' . $m[1] . '?autoplay=1&title=0&byline=0&portrait=0';
                        }
                        // ALL extras start hidden — JS reveals them chunk by chunk
                        $chunk_hidden = ' nvl-chunk-hidden';
                    ?>
                    <div class="nvl-fe-card<?php echo esc_attr( $chunk_hidden ); ?>"
                         data-ei="<?php echo esc_attr( $ei ); ?>"
                         data-embed="<?php echo esc_attr( $embed_url ); ?>"
                         title="<?php echo esc_attr( $title ); ?>">
                        <div class="nvl-fe-thumb" style="<?php echo $thumb ? 'background-image:url(' . esc_url( $thumb ) . ')' : ''; ?>">
                            <?php if ( $show_duration && $dur ) : ?>
                            <span class="nvl-fe-duration"><?php echo esc_html( $dur ); ?></span>
                            <?php endif; ?>
                            <div class="nvl-fe-overlay"><div class="nvl-fe-play">
                                <svg viewBox="0 0 24 24" fill="#D63384" width="18" height="18"><path d="M8 5v14l11-7z"/></svg>
                            </div></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- ── Show More / Less button ─── -->
            <div class="nvl-show-more-wrap">
                <div class="nvl-show-more-line"></div>
                <button type="button" class="nvl-show-more-btn"
                        data-extras-shown="<?php echo esc_attr( $first_chunk ); ?>"
                        data-extras-total="<?php echo esc_attr( $extras_total ); ?>">
                    <svg class="nvl-btn-chevron" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="6 9 12 15 18 9"/>
                    </svg>
                    <span class="nvl-btn-label"><?php esc_html_e( 'Show more', 'nexus-video-library' ); ?></span>
                    <span class="nvl-more-count">(+<?php echo esc_html( $first_chunk ); ?>)</span>
                </button>
            </div>
            <?php endif; ?>

        </div><!-- /.nvl-folder-section -->
        <?php
            $is_first_section  = false;
            $prev_had_showmore = $extras_total > 0;
        endforeach; ?>

        </div><!-- /.nvl-widget-wrap -->
        <?php
    }
}
