<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class VSI_Public {

    public function __construct() {
        add_action( 'wp_enqueue_scripts',  array( $this, 'enqueue_assets' ) );
        add_action( 'wp_head',             array( $this, 'output_video_schema' ) );
        add_filter( 'the_content',         array( $this, 'maybe_inject_styles' ), 5 );
    }

    public function enqueue_assets() {
        if ( ! $this->is_video_post() ) return;

        $settings = get_option( 'vsi_settings', array() );
        $color    = $settings['player_color'] ?? '#e63946';
        $style    = $settings['player_style'] ?? 'modern';

        wp_enqueue_style(
            'vsi-public',
            VSI_PLUGIN_URL . 'public/css/vsi-public.css',
            array(), VSI_VERSION
        );
        wp_add_inline_style( 'vsi-public', "
            :root {
                --vsi-accent: {$color};
                --vsi-accent-rgb: " . $this->hex_to_rgb( $color ) . ";
            }
        " );
        wp_enqueue_script(
            'vsi-public',
            VSI_PLUGIN_URL . 'public/js/vsi-public.js',
            array(), VSI_VERSION, true
        );
    }

    public function output_video_schema() {
        if ( ! is_singular() ) return;
        $post_id = get_the_ID();
        if ( ! get_post_meta( $post_id, '_vsi_imported', true ) ) return;
        VSI_SEO_Handler::output_schema( $post_id );
    }

    public function maybe_inject_styles( $content ) {
        return $content;
    }

    private function is_video_post() {
        if ( ! is_singular() ) return false;
        return (bool) get_post_meta( get_the_ID(), '_vsi_imported', true );
    }

    private function hex_to_rgb( $hex ) {
        $hex = ltrim( $hex, '#' );
        if ( strlen( $hex ) === 3 ) {
            $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
        }
        $r = hexdec( substr( $hex, 0, 2 ) );
        $g = hexdec( substr( $hex, 2, 2 ) );
        $b = hexdec( substr( $hex, 4, 2 ) );
        return "$r, $g, $b";
    }
}
