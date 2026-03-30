<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class VSI_Admin {

    public function __construct() {
        add_action( 'admin_menu',            array( $this, 'add_menu_pages' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
        add_action( 'wp_ajax_vsi_import_csv',       array( $this, 'ajax_import_csv' ) );
        add_action( 'wp_ajax_vsi_save_settings',    array( $this, 'ajax_save_settings' ) );
        add_action( 'wp_ajax_vsi_download_sample',  array( $this, 'download_sample_csv' ) );
        add_action( 'wp_ajax_vsi_fetch_url_meta',   array( $this, 'ajax_fetch_url_meta' ) );
        add_action( 'wp_ajax_vsi_manual_import',    array( $this, 'ajax_manual_import' ) );
    }

    public function add_menu_pages() {
        add_menu_page(
            'Video SEO Importer',
            'Video Importer',
            'manage_options',
            'vsi-dashboard',
            array( $this, 'render_dashboard' ),
            'dashicons-video-alt3',
            30
        );
        add_submenu_page( 'vsi-dashboard', 'Import Videos', 'Import Videos', 'manage_options', 'vsi-import',   array( $this, 'render_import' ) );
        add_submenu_page( 'vsi-dashboard', 'Manual Add',    '✏️ Manual Add',  'manage_options', 'vsi-manual',   array( $this, 'render_manual' ) );
        add_submenu_page( 'vsi-dashboard', 'Import Logs',   'Import Logs',   'manage_options', 'vsi-logs',     array( $this, 'render_logs' ) );
        add_submenu_page( 'vsi-dashboard', 'Settings',      'Settings',      'manage_options', 'vsi-settings', array( $this, 'render_settings' ) );
    }

    public function enqueue_assets( $hook ) {
        // Match any VSI admin page
        if ( strpos( $hook, 'vsi' ) === false ) return;

        wp_enqueue_style( 'vsi-admin-css', VSI_PLUGIN_URL . 'admin/admin.css', array(), VSI_VERSION );
        wp_enqueue_script( 'vsi-admin-js', VSI_PLUGIN_URL . 'admin/admin.js', array( 'jquery' ), VSI_VERSION, true );

        // Safe SEO plugin detection — wrapped in try/catch
        $seo_plugin = 'none';
        $seo_name   = 'None';
        try {
            $seo        = new VSI_SEO_Handler();
            $seo_plugin = $seo->get_detected_plugin();
            $seo_name   = $seo->get_plugin_display_name();
        } catch ( Exception $e ) {
            // silently ignore
        }

        wp_localize_script( 'vsi-admin-js', 'VSI', array(
            'ajax_url'   => admin_url( 'admin-ajax.php' ),
            'nonce'      => wp_create_nonce( 'vsi_nonce' ),
            'seo_plugin' => $seo_plugin,
            'seo_name'   => $seo_name,
            'strings'    => array(
                'importing' => 'Import ho raha hai...',
                'success'   => 'posts successfully create ho gaye!',
                'error'     => 'Kuch galat hua:',
                'confirm'   => 'Kya aap sure hain? Yeh import start karega.',
            ),
        ) );
    }

    // ─── AJAX: Import CSV ───────────────────────────────────────────────────
    public function ajax_import_csv() {
        check_ajax_referer( 'vsi_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'Permission denied.' );

        if ( empty( $_FILES['vsi_csv_file'] ) ) {
            wp_send_json_error( 'Koi file upload nahi hui.' );
        }

        $file = $_FILES['vsi_csv_file'];
        $ext  = strtolower( pathinfo( $file['name'], PATHINFO_EXTENSION ) );
        if ( ! in_array( $ext, array( 'csv', 'xlsx', 'xls' ) ) ) {
            wp_send_json_error( 'Sirf CSV ya Excel file allowed hai.' );
        }

        $parser = new VSI_CSV_Parser();
        $rows   = $parser->parse_file( $file['tmp_name'], $ext );
        if ( is_wp_error( $rows ) ) {
            wp_send_json_error( $rows->get_error_message() );
        }

        $creator     = new VSI_Post_Creator();
        $success     = 0; $fail = 0; $log = array(); $created_ids = array();

        foreach ( $rows as $i => $row ) {
            $result = $creator->create_post( $row );
            if ( is_wp_error( $result ) ) {
                $fail++;
                $log[] = array( 'row' => $i + 1, 'status' => 'fail', 'msg' => $result->get_error_message() );
            } else {
                $success++;
                $created_ids[] = $result;
                $log[] = array(
                    'row'     => $i + 1,
                    'status'  => 'success',
                    'msg'     => 'Post created',
                    'post_id' => $result,
                    'url'     => get_permalink( $result ),
                    'title'   => get_the_title( $result ),
                );
            }
        }

        global $wpdb;
        $wpdb->insert(
            $wpdb->prefix . 'vsi_import_logs',
            array(
                'filename'      => sanitize_file_name( $file['name'] ),
                'total_rows'    => count( $rows ),
                'success_count' => $success,
                'fail_count'    => $fail,
                'status'        => 'completed',
                'log_data'      => wp_json_encode( $log ),
            )
        );

        wp_send_json_success( array(
            'total'       => count( $rows ),
            'success'     => $success,
            'fail'        => $fail,
            'log'         => $log,
            'created_ids' => $created_ids,
        ) );
    }

    // ─── AJAX: Save Settings ────────────────────────────────────────────────
    public function ajax_save_settings() {
        check_ajax_referer( 'vsi_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'Permission denied.' );

        $settings = array(
            'post_type'        => sanitize_key( $_POST['post_type'] ?? 'post' ),
            'post_status'      => sanitize_text_field( $_POST['post_status'] ?? 'publish' ),
            'post_author'      => intval( $_POST['post_author'] ?? get_current_user_id() ),
            'default_category' => intval( $_POST['default_category'] ?? get_option( 'default_category' ) ),
            'add_schema'       => intval( $_POST['add_schema'] ?? 1 ),
            'auto_thumbnail'   => intval( $_POST['auto_thumbnail'] ?? 1 ),
            'player_style'     => sanitize_text_field( $_POST['player_style'] ?? 'modern' ),
            'player_color'     => sanitize_hex_color( $_POST['player_color'] ?? '#e63946' ),
        );
        update_option( 'vsi_settings', $settings );
        wp_send_json_success( 'Settings save ho gayi!' );
    }

    // ─── AJAX: Download Sample CSV ──────────────────────────────────────────
    public function download_sample_csv() {
        check_admin_referer( 'vsi_sample_csv' );
        if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Permission denied.' );

        header( 'Content-Type: text/csv; charset=utf-8' );
        header( 'Content-Disposition: attachment; filename=video-import-sample.csv' );
        echo VSI_CSV_Parser::get_sample_csv();
        exit;
    }

    // ─── PAGE: Dashboard ────────────────────────────────────────────────────
    public function render_dashboard() {
        global $wpdb;
        $total_imported = (int) $wpdb->get_var( "SELECT SUM(success_count) FROM {$wpdb->prefix}vsi_import_logs" );
        $total_imports  = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}vsi_import_logs" );
        $video_posts    = (int) $wpdb->get_var( "SELECT COUNT(DISTINCT post_id) FROM {$wpdb->postmeta} WHERE meta_key='_vsi_imported'" );
        $seo            = new VSI_SEO_Handler();
        include VSI_PLUGIN_DIR . 'admin/views/dashboard.php';
    }

    public function render_import() {
        $seo = new VSI_SEO_Handler();
        include VSI_PLUGIN_DIR . 'admin/views/import.php';
    }

    public function render_logs() {
        global $wpdb;
        $logs = $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}vsi_import_logs ORDER BY import_date DESC LIMIT 50" );
        include VSI_PLUGIN_DIR . 'admin/views/logs.php';
    }

    public function render_settings() {
        // Wrap everything in try/catch so WordPress never shows "Cannot load" on PHP errors
        try {
            $settings = wp_parse_args(
                get_option( 'vsi_settings', array() ),
                array(
                    'post_type'        => 'post',
                    'post_status'      => 'publish',
                    'post_author'      => get_current_user_id(),
                    'default_category' => get_option( 'default_category' ),
                    'add_schema'       => 1,
                    'auto_thumbnail'   => 1,
                    'player_style'     => 'modern',
                    'player_color'     => '#e63946',
                )
            );
            $authors = get_users( array( 'role__in' => array( 'administrator', 'editor', 'author' ) ) );
            $cats    = get_categories( array( 'hide_empty' => false ) );
            $seo     = new VSI_SEO_Handler();
            include VSI_PLUGIN_DIR . 'admin/views/settings.php';
        } catch ( Exception $e ) {
            echo '<div class="wrap"><div class="notice notice-error"><p><strong>VSI Settings Error:</strong> ' . esc_html( $e->getMessage() ) . '</p></div></div>';
        }
    }

    // ─── PAGE: Manual Add ───────────────────────────────────────────────────
    public function render_manual() {
        $seo = new VSI_SEO_Handler();
        include VSI_PLUGIN_DIR . 'admin/views/manual.php';
    }

    // ─── AJAX: Fetch meta for a single URL ──────────────────────────────────
    public function ajax_fetch_url_meta() {
        check_ajax_referer( 'vsi_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'Permission denied.' );

        $url = esc_url_raw( trim( $_POST['url'] ?? '' ) );
        if ( empty( $url ) || ! filter_var( $url, FILTER_VALIDATE_URL ) ) {
            wp_send_json_error( 'Valid URL nahi hai.' );
        }

        $handler = new VSI_Video_Meta();
        $vmeta   = $handler->extract( $url );

        $title       = $vmeta['scraped_title']       ?? '';
        $description = $vmeta['scraped_description'] ?? '';
        $thumbnail   = $vmeta['thumbnail']           ?? '';
        $platform    = $vmeta['platform']            ?? 'unknown';

        if ( empty( $title ) ) {
            $resp = wp_remote_get( $url, array(
                'timeout'    => 12,
                'user-agent' => 'Mozilla/5.0 (compatible; WordPress/' . get_bloginfo( 'version' ) . ';)',
            ) );
            if ( ! is_wp_error( $resp ) ) {
                $body = wp_remote_retrieve_body( $resp );
                if ( preg_match( '/<title[^>]*>(.*?)<\/title>/si', $body, $m ) )
                    $title = html_entity_decode( trim( $m[1] ), ENT_QUOTES, 'UTF-8' );
                if ( empty( $description ) && preg_match( '/<meta[^>]+(?:property=["\']og:description["\']|name=["\']description["\'])[^>]+content=["\']([^"\']+)["\'][^>]*>/i', $body, $m ) )
                    $description = html_entity_decode( trim( $m[1] ), ENT_QUOTES, 'UTF-8' );
                if ( empty( $thumbnail ) && preg_match( '/<meta[^>]+property=["\']og:image["\'][^>]+content=["\']([^"\']+)["\'][^>]*>/i', $body, $m ) )
                    $thumbnail = $m[1];
                $keywords = '';
                if ( preg_match( '/<meta[^>]+name=["\']keywords["\'][^>]+content=["\']([^"\']+)["\'][^>]*>/i', $body, $m ) )
                    $keywords = html_entity_decode( trim( $m[1] ), ENT_QUOTES, 'UTF-8' );
            }
        }

        $focus_keyword = ! empty( $keywords ) ? $keywords : strtolower( wp_trim_words( $title, 4, '' ) );

        wp_send_json_success( array(
            'title'         => $title,
            'description'   => $description,
            'thumbnail'     => $thumbnail,
            'platform'      => $platform,
            'focus_keyword' => $focus_keyword,
            'is_valid'      => ! empty( $vmeta['is_valid'] ),
        ) );
    }

    // ─── AJAX: Manual Import ────────────────────────────────────────────────
    public function ajax_manual_import() {
        check_ajax_referer( 'vsi_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'Permission denied.' );

        $entries        = $_POST['entries']         ?? array();
        $common_keyword = sanitize_text_field( $_POST['common_keyword']  ?? '' );
        $common_tags    = sanitize_text_field( $_POST['common_tags']     ?? '' );
        $common_cat     = sanitize_text_field( $_POST['common_category'] ?? '' );

        if ( empty( $entries ) || ! is_array( $entries ) ) {
            wp_send_json_error( 'Koi URL nahi mila.' );
        }

        $creator = new VSI_Post_Creator();
        $success = 0; $fail = 0; $log = array();

        foreach ( $entries as $entry ) {
            $url = esc_url_raw( trim( $entry['url'] ?? '' ) );
            if ( empty( $url ) ) continue;

            $row = array(
                'video_url'     => $url,
                'title'         => sanitize_text_field( $entry['title']         ?? '' ),
                'description'   => sanitize_textarea_field( $entry['description'] ?? '' ),
                'focus_keyword' => sanitize_text_field( ! empty( $entry['focus_keyword'] ) ? $entry['focus_keyword'] : $common_keyword ),
                'tags'          => sanitize_text_field( ! empty( $entry['tags'] )           ? $entry['tags']          : $common_tags ),
                'category'      => sanitize_text_field( ! empty( $entry['category'] )       ? $entry['category']      : $common_cat ),
            );

            if ( ! empty( $common_keyword ) && ! empty( $row['focus_keyword'] ) && $row['focus_keyword'] !== $common_keyword ) {
                $row['focus_keyword'] = $common_keyword . ', ' . $row['focus_keyword'];
            }

            $result = $creator->create_post( $row );

            if ( is_wp_error( $result ) ) {
                $fail++;
                $log[] = array( 'url' => $url, 'status' => 'fail', 'msg' => $result->get_error_message() );
            } else {
                $success++;
                $log[] = array(
                    'url'      => $url,
                    'status'   => 'success',
                    'msg'      => 'Post created',
                    'post_id'  => $result,
                    'post_url' => get_permalink( $result ),
                    'title'    => get_the_title( $result ),
                );
            }
        }

        global $wpdb;
        $wpdb->insert( $wpdb->prefix . 'vsi_import_logs', array(
            'filename'      => 'Manual Import (' . count( $entries ) . ' URLs)',
            'total_rows'    => count( $entries ),
            'success_count' => $success,
            'fail_count'    => $fail,
            'status'        => 'completed',
            'log_data'      => wp_json_encode( $log ),
        ) );

        wp_send_json_success( array(
            'total'   => count( $entries ),
            'success' => $success,
            'fail'    => $fail,
            'log'     => $log,
        ) );
    }
}
