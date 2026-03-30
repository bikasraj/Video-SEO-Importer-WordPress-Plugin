<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class VSI_Post_Creator {

    private $video_meta_handler;
    private $seo_handler;
    private $settings;

    public function __construct() {
        $this->video_meta_handler = new VSI_Video_Meta();
        $this->seo_handler        = new VSI_SEO_Handler();
        $this->settings           = get_option( 'vsi_settings', array() );
    }

    /**
     * Create a single video post from row data
     * Returns post_id or WP_Error
     */
    public function create_post( $row_data ) {
        $parser   = new VSI_CSV_Parser();
        $norm     = $parser->normalize_row( $row_data );

        $video_url = $norm['video_url'];
        if ( empty( $video_url ) || ! filter_var( $video_url, FILTER_VALIDATE_URL ) ) {
            return new WP_Error( 'invalid_url', 'Valid video URL nahi mila: ' . $video_url );
        }

        // Extract video meta
        $vmeta = $this->video_meta_handler->extract( $video_url );
        if ( ! $vmeta || ! $vmeta['is_valid'] ) {
            return new WP_Error( 'unsupported_url', 'Video URL support nahi hai: ' . $video_url );
        }

        // Build title — prefer CSV, then scraped page title, then URL-based
        $scraped_title = $vmeta['scraped_title']       ?? '';
        $scraped_desc  = $vmeta['scraped_description'] ?? '';

        $title = ! empty( $norm['title'] )
            ? $norm['title']
            : ( ! empty( $scraped_title ) ? $scraped_title
                : ucwords( str_replace( array( '-', '_' ), ' ', basename( parse_url( $video_url, PHP_URL_PATH ) ) ) ) );
        if ( empty( trim( $title ) ) ) $title = 'Video Post - ' . date( 'Y-m-d H:i' );

        // Check duplicate by video URL (more reliable than title)
        $url_check = get_posts( array(
            'post_type'      => 'post',
            'meta_key'       => '_vsi_video_url',
            'meta_value'     => $video_url,
            'fields'         => 'ids',
            'posts_per_page' => 1,
        ) );
        if ( ! empty( $url_check ) ) {
            return new WP_Error( 'duplicate', 'Yeh video already post hai (ID: ' . $url_check[0] . ')' );
        }

        // Build description — prefer CSV, then scraped OG description, then fallback
        $description = ! empty( $norm['description'] )
            ? $norm['description']
            : ( ! empty( $scraped_desc ) ? $scraped_desc : $title . ' - Watch this amazing video.' );
        $focus_kw    = ! empty( $norm['focus_keyword'] ) ? $norm['focus_keyword'] : strtolower( $title );

        // Build SEO-optimized post content
        $content = $this->build_post_content( $vmeta, $title, $description, $focus_kw );

        // Determine post type from settings (default: 'video' if registered, else 'post')
        $post_type = $this->settings['post_type'] ?? 'post';
        if ( ! post_type_exists( $post_type ) ) {
            $post_type = 'post';
        }

        // Detect taxonomy slugs for this post type
        $cat_taxonomy = $this->get_category_taxonomy( $post_type );
        $tag_taxonomy = $this->get_tag_taxonomy( $post_type );

        // Determine category term
        $cat_id = $this->get_or_create_term( $norm['category'], $cat_taxonomy );

        // Post status & author
        $status = $this->settings['post_status'] ?? 'publish';
        $author = $this->settings['post_author'] ?? get_current_user_id();

        // Build post array
        $post_data = array(
            'post_title'   => sanitize_text_field( $title ),
            'post_content' => $content,
            'post_excerpt' => sanitize_textarea_field( wp_trim_words( $description, 30 ) ),
            'post_status'  => $status,
            'post_author'  => $author,
            'post_type'    => $post_type,
        );

        // For standard 'post' type, use post_category
        if ( $post_type === 'post' && $cat_id ) {
            $post_data['post_category'] = array( $cat_id );
        }

        $post_id = wp_insert_post( $post_data, true );
        if ( is_wp_error( $post_id ) ) return $post_id;

        // Assign category term for custom post types
        if ( $post_type !== 'post' && $cat_id && $cat_taxonomy ) {
            wp_set_object_terms( $post_id, array( (int) $cat_id ), $cat_taxonomy );
        }

        // Save video meta
        update_post_meta( $post_id, '_vsi_video_url',      esc_url_raw( $video_url ) );
        update_post_meta( $post_id, '_vsi_platform',       sanitize_text_field( $vmeta['platform'] ) );
        update_post_meta( $post_id, '_vsi_video_id',       sanitize_text_field( $vmeta['video_id'] ?? '' ) );
        update_post_meta( $post_id, '_vsi_embed_url',      esc_url_raw( $vmeta['embed_url'] ?? '' ) );
        update_post_meta( $post_id, '_vsi_thumbnail_url',  esc_url_raw( $vmeta['thumbnail'] ?? '' ) );
        update_post_meta( $post_id, '_vsi_imported',       '1' );

        // Add tags using the correct taxonomy
        if ( ! empty( $norm['tags'] ) && $tag_taxonomy ) {
            $tags = array_map( 'trim', explode( ',', $norm['tags'] ) );
            wp_set_object_terms( $post_id, $tags, $tag_taxonomy, false );
        }

        // SEO meta
        $seo_data = array(
            'title'         => $title . ' - Video',
            'seo_title'     => $title . ' | Video',
            'description'   => $description,
            'focus_keyword' => $focus_kw,
            'post_id'       => $post_id,
            'thumbnail'     => $vmeta['thumbnail'] ?? '',
            'embed_url'     => $vmeta['embed_url'] ?? $video_url,
            'video_url'     => $video_url,
        );
        $schema = $this->seo_handler->build_video_schema( $seo_data );
        $seo_data['schema'] = $schema;
        $this->seo_handler->apply_seo_meta( $post_id, $seo_data );

        // Featured image — try video thumbnail first, then scraped og:image
        $thumb_url = $vmeta['thumbnail'] ?? '';
        if ( empty( $thumb_url ) && ! empty( $vmeta['scraped_thumbnail'] ) ) {
            $thumb_url = $vmeta['scraped_thumbnail'];
        }
        if ( ! empty( $this->settings['auto_thumbnail'] ) && ! empty( $thumb_url ) ) {
            $this->video_meta_handler->set_featured_image( $post_id, $thumb_url, $title );
        }

        return $post_id;
    }

    private function build_post_content( $vmeta, $title, $description, $focus_kw ) {
        $platform    = $vmeta['platform'];
        $embed_url   = $vmeta['embed_url'] ?? '';
        $video_url   = $vmeta['url'];
        $platform_label = ucfirst( $platform );

        ob_start();
        ?>
<!-- wp:html -->
<div class="vsi-post-wrapper">

    <!-- Video Player Block -->
    <div class="vsi-player-block">
        <?php echo $vmeta['iframe_code']; ?>
    </div>

    <!-- Video Description -->
    <div class="vsi-description-block">
        <h2 class="vsi-section-heading">Video Overview</h2>
        <p class="vsi-description-text"><?php echo wp_kses_post( nl2br( $description ) ); ?></p>
    </div>

    <!-- Watch Info -->
    <div class="vsi-watch-info">
        <div class="vsi-info-badge">
            <span class="vsi-platform-icon vsi-platform-<?php echo esc_attr( $platform ); ?>"></span>
            <span>Platform: <strong><?php echo esc_html( $platform_label ); ?></strong></span>
        </div>
        <a href="<?php echo esc_url( $video_url ); ?>" target="_blank" rel="noopener noreferrer" class="vsi-original-link">
            ▶ Original Video Dekhein
        </a>
    </div>

</div>
<!-- /wp:html -->
        <?php
        return ob_get_clean();
    }

    /**
     * Find the category-like taxonomy for a post type.
     * Returns taxonomy slug or null.
     */
    private function get_category_taxonomy( $post_type ) {
        if ( $post_type === 'post' ) return 'category';
        // Common patterns used by video plugins
        $candidates = array(
            $post_type . '_category',
            $post_type . '_cat',
            $post_type . '-category',
            'video_category',
            'video-category',
        );
        foreach ( $candidates as $tax ) {
            if ( taxonomy_exists( $tax ) ) return $tax;
        }
        // Fallback: any registered taxonomy for this post type that is hierarchical
        $taxes = get_object_taxonomies( $post_type, 'objects' );
        foreach ( $taxes as $tax ) {
            if ( $tax->hierarchical ) return $tax->name;
        }
        return null;
    }

    /**
     * Find the tag-like taxonomy for a post type.
     */
    private function get_tag_taxonomy( $post_type ) {
        if ( $post_type === 'post' ) return 'post_tag';
        $candidates = array(
            $post_type . '_tag',
            $post_type . '_tags',
            $post_type . '-tag',
            'video_tag',
            'video-tag',
            'video_tags',
        );
        foreach ( $candidates as $tax ) {
            if ( taxonomy_exists( $tax ) ) return $tax;
        }
        // Fallback: any non-hierarchical taxonomy
        $taxes = get_object_taxonomies( $post_type, 'objects' );
        foreach ( $taxes as $tax ) {
            if ( ! $tax->hierarchical ) return $tax->name;
        }
        return 'post_tag';
    }

    /**
     * Get or create a term in the given taxonomy.
     * Returns term_id or null.
     */
    private function get_or_create_term( $term_name, $taxonomy ) {
        if ( ! $taxonomy ) return null;

        // Default fallback for standard category
        if ( $taxonomy === 'category' ) {
            $default = $this->settings['default_category'] ?? get_option( 'default_category' );
        } else {
            $default = null;
        }

        if ( empty( $term_name ) ) return $default;

        $term = get_term_by( 'name', $term_name, $taxonomy );
        if ( $term ) return $term->term_id;

        $new_term = wp_insert_term( sanitize_text_field( $term_name ), $taxonomy );
        if ( is_wp_error( $new_term ) ) return $default;
        return $new_term['term_id'];
    }
}
