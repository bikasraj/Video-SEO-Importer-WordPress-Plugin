<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class VSI_Activator {

    public static function activate() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'vsi_import_logs';
        $charset_collate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS $table_name (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            import_date datetime DEFAULT CURRENT_TIMESTAMP NOT NULL,
            filename varchar(255) NOT NULL,
            total_rows int(11) DEFAULT 0,
            success_count int(11) DEFAULT 0,
            fail_count int(11) DEFAULT 0,
            status varchar(50) DEFAULT 'pending',
            log_data longtext,
            PRIMARY KEY  (id)
        ) $charset_collate;";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta( $sql );

        // Default options
        $defaults = array(
            'post_type'         => 'video',
            'post_status'       => 'publish',
            'post_author'       => get_current_user_id(),
            'default_category'  => get_option('default_category'),
            'add_schema'        => 1,
            'auto_thumbnail'    => 1,
            'player_style'      => 'modern',
            'player_color'      => '#e63946',
        );
        add_option( 'vsi_settings', $defaults );
        add_option( 'vsi_db_version', VSI_VERSION );
    }

    public static function deactivate() {
        // cleanup if needed
    }
}
