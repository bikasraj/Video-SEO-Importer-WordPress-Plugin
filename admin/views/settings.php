<?php
if ( ! defined( 'ABSPATH' ) ) exit;

// Ensure $settings always has all keys with defaults
$settings = wp_parse_args(
    isset( $settings ) ? $settings : get_option( 'vsi_settings', array() ),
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

$saved_ok  = isset( $_GET['vsi_saved'] ) && $_GET['vsi_saved'] === '1';

// Handle form submit
if ( isset( $_POST['vsi_save_settings_submit'] ) ) {
    check_admin_referer( 'vsi_save_settings_action' );
    if ( current_user_can( 'manage_options' ) ) {
        $new_settings = array(
            'post_type'        => sanitize_key( $_POST['post_type']        ?? 'post' ),
            'post_status'      => sanitize_text_field( $_POST['post_status']      ?? 'publish' ),
            'post_author'      => intval( $_POST['post_author']      ?? get_current_user_id() ),
            'default_category' => intval( $_POST['default_category'] ?? get_option('default_category') ),
            'add_schema'       => isset( $_POST['add_schema'] )      ? 1 : 0,
            'auto_thumbnail'   => isset( $_POST['auto_thumbnail'] )  ? 1 : 0,
            'player_style'     => sanitize_text_field( $_POST['player_style']     ?? 'modern' ),
            'player_color'     => sanitize_hex_color( $_POST['player_color']      ?? '#e63946' ),
        );
        update_option( 'vsi_settings', $new_settings );

        // PRG pattern: redirect after POST to avoid re-submit & "Cannot load" error
        wp_safe_redirect( add_query_arg( array(
            'page'      => 'vsi-settings',
            'vsi_saved' => '1',
        ), admin_url( 'admin.php' ) ) );
        exit;
    }
}
?>
<div class="vsi-admin-wrap">
    <div class="vsi-header">
        <div class="vsi-header-inner">
            <div class="vsi-logo">
                <span class="dashicons dashicons-admin-settings"></span>
                <h1>Settings</h1>
            </div>
        </div>
    </div>

    <div class="vsi-content">

        <div class="vsi-seo-banner vsi-seo-<?php echo esc_attr( $seo->get_detected_plugin() ); ?>">
            🔍 Active SEO Plugin: <strong><?php echo esc_html( $seo->get_plugin_display_name() ); ?></strong>
        </div>

        <?php if ( $saved_ok ) : ?>
            <div class="vsi-settings-saved" style="display:block; margin-bottom:16px;">✅ Settings save ho gayi!</div>
        <?php endif; ?>

        <div class="vsi-settings-card">

            <form method="post" action="<?php echo esc_url( admin_url( 'admin.php?page=vsi-settings' ) ); ?>">
                <?php wp_nonce_field( 'vsi_save_settings_action' ); ?>

                <!-- ── Post Settings ── -->
                <div class="vsi-settings-section">
                    <h3>📝 Post Settings</h3>

                    <div class="vsi-field-row">
                        <label for="vsi_post_type">Post Type</label>
                        <select id="vsi_post_type" name="post_type">
                            <?php
                            $saved_pt = $settings['post_type'] ?? 'post';
                            $all_pts  = get_post_types( array( 'public' => true ), 'objects' );
                            $priority = array( 'video', 'videos', 'post' );
                            $sorted   = array();
                            foreach ( $priority as $p ) {
                                if ( isset( $all_pts[$p] ) ) { $sorted[$p] = $all_pts[$p]; unset( $all_pts[$p] ); }
                            }
                            $all_pts = array_merge( $sorted, $all_pts );
                            foreach ( $all_pts as $pt ) :
                                if ( in_array( $pt->name, array( 'attachment' ) ) ) continue;
                            ?>
                                <option value="<?php echo esc_attr( $pt->name ); ?>" <?php selected( $saved_pt, $pt->name ); ?>>
                                    <?php echo esc_html( $pt->labels->singular_name . '  (' . $pt->name . ')' ); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <span class="vsi-field-hint">Imported videos kahan jaayenge</span>
                    </div>

                    <div class="vsi-field-row">
                        <label for="vsi_post_status">Post Status</label>
                        <select id="vsi_post_status" name="post_status">
                            <option value="publish" <?php selected( $settings['post_status'] ?? 'publish', 'publish' ); ?>>Publish (Turant live)</option>
                            <option value="draft"   <?php selected( $settings['post_status'] ?? 'publish', 'draft'   ); ?>>Draft</option>
                            <option value="pending" <?php selected( $settings['post_status'] ?? 'publish', 'pending' ); ?>>Pending Review</option>
                        </select>
                    </div>

                    <div class="vsi-field-row">
                        <label for="vsi_post_author">Default Author</label>
                        <select id="vsi_post_author" name="post_author">
                            <?php foreach ( $authors as $author ) : ?>
                                <option value="<?php echo (int) $author->ID; ?>" <?php selected( $settings['post_author'] ?? get_current_user_id(), $author->ID ); ?>>
                                    <?php echo esc_html( $author->display_name ); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="vsi-field-row">
                        <label for="vsi_default_category">Default Category</label>
                        <select id="vsi_default_category" name="default_category">
                            <?php foreach ( $cats as $cat ) : ?>
                                <option value="<?php echo (int) $cat->term_id; ?>" <?php selected( $settings['default_category'] ?? get_option('default_category'), $cat->term_id ); ?>>
                                    <?php echo esc_html( $cat->name ); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <!-- ── Player Settings ── -->
                <div class="vsi-settings-section">
                    <h3>🎨 Video Player Settings</h3>

                    <div class="vsi-field-row">
                        <label for="vsi_player_style">Player Style</label>
                        <select id="vsi_player_style" name="player_style">
                            <option value="modern"  <?php selected( $settings['player_style'] ?? 'modern', 'modern'  ); ?>>Modern (Recommended)</option>
                            <option value="minimal" <?php selected( $settings['player_style'] ?? 'modern', 'minimal' ); ?>>Minimal</option>
                            <option value="cinema"  <?php selected( $settings['player_style'] ?? 'modern', 'cinema'  ); ?>>Cinema Dark</option>
                        </select>
                    </div>

                    <div class="vsi-field-row">
                        <label for="vsi_player_color">Accent Color</label>
                        <input type="color" id="vsi_player_color" name="player_color"
                               value="<?php echo esc_attr( $settings['player_color'] ?? '#e63946' ); ?>">
                        <span class="vsi-field-hint">Player accent color</span>
                    </div>
                </div>

                <!-- ── SEO & Media ── -->
                <div class="vsi-settings-section">
                    <h3>⚙️ SEO & Media Options</h3>

                    <div class="vsi-field-row">
                        <label class="vsi-toggle-label">
                            <input type="checkbox" id="vsi_add_schema" name="add_schema" value="1"
                                <?php checked( $settings['add_schema'] ?? 1, 1 ); ?>>
                            <span class="vsi-toggle"></span>
                            VideoObject JSON-LD Schema add karo
                        </label>
                        <span class="vsi-field-hint">Google video search mein better indexing ke liye</span>
                    </div>

                    <div class="vsi-field-row">
                        <label class="vsi-toggle-label">
                            <input type="checkbox" id="vsi_auto_thumbnail" name="auto_thumbnail" value="1"
                                <?php checked( $settings['auto_thumbnail'] ?? 1, 1 ); ?>>
                            <span class="vsi-toggle"></span>
                            Auto thumbnail download karo (Featured Image)
                        </label>
                        <span class="vsi-field-hint">YouTube/Vimeo se automatic thumbnail fetch hogi</span>
                    </div>
                </div>

                <!-- ── Submit ── -->
                <div class="vsi-settings-actions">
                    <button type="submit" name="vsi_save_settings_submit" class="vsi-btn-primary vsi-btn-lg">
                        💾 Settings Save Karo
                    </button>
                </div>

            </form>
        </div>
    </div>
</div>
