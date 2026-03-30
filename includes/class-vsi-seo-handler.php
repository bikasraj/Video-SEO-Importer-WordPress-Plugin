<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class VSI_SEO_Handler {

    private $detected_plugin = null;

    public function __construct() {
        $this->detected_plugin = $this->detect_seo_plugin();
    }

    /**
     * Detect which SEO plugin is active
     */
    public function detect_seo_plugin() {
        if ( defined( 'RANK_MATH_VERSION' ) || class_exists( 'RankMath' ) ) {
            return 'rankmath';
        }
        if ( defined( 'WPSEO_VERSION' ) || class_exists( 'WPSEO_Options' ) ) {
            return 'yoast';
        }
        if ( class_exists( 'All_in_One_SEO_Pack' ) || defined( 'AIOSEO_VERSION' ) ) {
            return 'aioseo';
        }
        if ( class_exists( 'Slim_SEO' ) || defined( 'SLIM_SEO_VER' ) ) {
            return 'slimseo';
        }
        return 'none';
    }

    public function get_detected_plugin() {
        return $this->detected_plugin;
    }

    public function get_plugin_display_name() {
        $names = array(
            'rankmath' => 'Rank Math SEO',
            'yoast'    => 'Yoast SEO',
            'aioseo'   => 'All in One SEO',
            'slimseo'  => 'Slim SEO',
            'none'     => 'Koi SEO plugin detect nahi hua (Schema manually add hoga)',
        );
        return $names[ $this->detected_plugin ] ?? 'Unknown';
    }

    /**
     * Apply SEO meta to a post
     */
    public function apply_seo_meta( $post_id, $seo_data ) {
        $title       = sanitize_text_field( $seo_data['seo_title'] ?? $seo_data['title'] ?? '' );
        $description = sanitize_textarea_field( $seo_data['description'] ?? '' );
        $keyword     = sanitize_text_field( $seo_data['focus_keyword'] ?? '' );
        $schema      = $seo_data['schema'] ?? array();

        switch ( $this->detected_plugin ) {
            case 'yoast':
                $this->apply_yoast( $post_id, $title, $description, $keyword );
                break;
            case 'rankmath':
                $this->apply_rankmath( $post_id, $title, $description, $keyword );
                break;
            case 'aioseo':
                $this->apply_aioseo( $post_id, $title, $description, $keyword );
                break;
            default:
                $this->apply_generic( $post_id, $title, $description, $keyword );
                break;
        }

        // Add VideoObject Schema regardless of SEO plugin
        if ( ! empty( $schema ) ) {
            update_post_meta( $post_id, '_vsi_video_schema', json_encode( $schema ) );
        }
    }

    private function apply_yoast( $post_id, $title, $desc, $keyword ) {
        if ( $title )   update_post_meta( $post_id, '_yoast_wpseo_title', $title );
        if ( $desc )    update_post_meta( $post_id, '_yoast_wpseo_metadesc', $desc );
        if ( $keyword ) update_post_meta( $post_id, '_yoast_wpseo_focuskw', $keyword );

        // Mark as pillar content for better SEO
        update_post_meta( $post_id, '_yoast_wpseo_is_cornerstone', '0' );

        // Set canonical
        update_post_meta( $post_id, '_yoast_wpseo_canonical', get_permalink( $post_id ) );

        // Open Graph
        update_post_meta( $post_id, '_yoast_wpseo_opengraph-description', $desc );
        update_post_meta( $post_id, '_yoast_wpseo_twitter-description', $desc );
    }

    private function apply_rankmath( $post_id, $title, $desc, $keyword ) {
        if ( $title )   update_post_meta( $post_id, 'rank_math_title', $title );
        if ( $desc )    update_post_meta( $post_id, 'rank_math_description', $desc );
        if ( $keyword ) update_post_meta( $post_id, 'rank_math_focus_keyword', $keyword );

        // Enable rich snippet / schema
        update_post_meta( $post_id, 'rank_math_rich_snippet', 'video' );
        update_post_meta( $post_id, 'rank_math_snippet_type', 'video' );

        // Robots
        update_post_meta( $post_id, 'rank_math_robots', array( 'index', 'follow' ) );
    }

    private function apply_aioseo( $post_id, $title, $desc, $keyword ) {
        $aioseo_data = array(
            'title'              => $title,
            'description'        => $desc,
            'keywords'           => $keyword,
            'og_title'           => $title,
            'og_description'     => $desc,
            'twitter_title'      => $title,
            'twitter_description'=> $desc,
        );
        update_post_meta( $post_id, '_aioseo_settings', json_encode( $aioseo_data ) );
    }

    private function apply_generic( $post_id, $title, $desc, $keyword ) {
        // Generic meta that most themes/plugins can read
        update_post_meta( $post_id, '_meta_title', $title );
        update_post_meta( $post_id, '_meta_description', $desc );
        update_post_meta( $post_id, '_meta_keywords', $keyword );
        // Standard open graph
        update_post_meta( $post_id, '_og_title', $title );
        update_post_meta( $post_id, '_og_description', $desc );
    }

    /**
     * Build VideoObject JSON-LD Schema
     */
    public function build_video_schema( $data ) {
        $schema = array(
            '@context'     => 'https://schema.org',
            '@type'        => 'VideoObject',
            'name'         => $data['title'] ?? '',
            'description'  => $data['description'] ?? '',
            'thumbnailUrl' => $data['thumbnail'] ?? '',
            'uploadDate'   => gmdate( 'c' ),
            'embedUrl'     => $data['embed_url'] ?? $data['video_url'] ?? '',
            'url'          => get_permalink( $data['post_id'] ?? 0 ),
        );

        if ( ! empty( $data['duration'] ) ) {
            $schema['duration'] = $data['duration'];
        }

        return $schema;
    }

    /**
     * Output schema in head (hooked via wp_head)
     */
    public static function output_schema( $post_id ) {
        $schema_json = get_post_meta( $post_id, '_vsi_video_schema', true );
        if ( ! $schema_json ) return;

        echo '<script type="application/ld+json">' . wp_json_encode( json_decode( $schema_json ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>' . "\n";
    }
}
