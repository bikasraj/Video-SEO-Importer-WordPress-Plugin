<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
<div class="vsi-admin-wrap">

    <div class="vsi-header">
        <div class="vsi-header-inner">
            <div class="vsi-logo">
                <span class="dashicons dashicons-video-alt3"></span>
                <h1>Video SEO Importer</h1>
            </div>
            <div class="vsi-version">v<?php echo VSI_VERSION; ?></div>
        </div>
    </div>

    <div class="vsi-content">

        <!-- SEO Plugin Status Banner -->
        <div class="vsi-seo-banner vsi-seo-<?php echo esc_attr( $seo->get_detected_plugin() ); ?>">
            <span class="vsi-seo-icon">🔍</span>
            <div>
                <strong>SEO Plugin Detected:</strong>
                <span><?php echo esc_html( $seo->get_plugin_display_name() ); ?></span>
                <?php if ( $seo->get_detected_plugin() !== 'none' ) : ?>
                    <span class="vsi-badge-active">✓ Active</span>
                <?php endif; ?>
            </div>
        </div>

        <!-- Stats Cards -->
        <div class="vsi-stats-grid">
            <div class="vsi-stat-card vsi-stat-blue">
                <div class="vsi-stat-icon">📥</div>
                <div class="vsi-stat-info">
                    <span class="vsi-stat-number"><?php echo $total_imports; ?></span>
                    <span class="vsi-stat-label">Total Imports</span>
                </div>
            </div>
            <div class="vsi-stat-card vsi-stat-green">
                <div class="vsi-stat-icon">✅</div>
                <div class="vsi-stat-info">
                    <span class="vsi-stat-number"><?php echo $total_imported; ?></span>
                    <span class="vsi-stat-label">Videos Imported</span>
                </div>
            </div>
            <div class="vsi-stat-card vsi-stat-purple">
                <div class="vsi-stat-icon">🎬</div>
                <div class="vsi-stat-info">
                    <span class="vsi-stat-number"><?php echo $video_posts; ?></span>
                    <span class="vsi-stat-label">Video Posts</span>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="vsi-quick-actions">
            <h2>Quick Actions</h2>
            <div class="vsi-action-grid">
                <a href="<?php echo admin_url('admin.php?page=vsi-import'); ?>" class="vsi-action-btn vsi-btn-primary">
                    <span class="dashicons dashicons-upload"></span>
                    CSV Import
                </a>
                <a href="<?php echo admin_url('admin.php?page=vsi-manual'); ?>" class="vsi-action-btn vsi-btn-primary" style="background:#7c3aed;">
                    <span class="dashicons dashicons-edit-large"></span>
                    Manual Add
                </a>
                <a href="<?php echo admin_url('admin.php?page=vsi-logs'); ?>" class="vsi-action-btn vsi-btn-secondary">
                    <span class="dashicons dashicons-list-view"></span>
                    View Logs
                </a>
                <a href="<?php echo admin_url('admin.php?page=vsi-settings'); ?>" class="vsi-action-btn vsi-btn-secondary">
                    <span class="dashicons dashicons-admin-settings"></span>
                    Settings
                </a>
                <a href="<?php echo esc_url( wp_nonce_url( admin_url('admin-ajax.php?action=vsi_download_sample'), 'vsi_sample_csv' ) ); ?>" class="vsi-action-btn vsi-btn-outline">
                    <span class="dashicons dashicons-download"></span>
                    Sample CSV
                </a>
            </div>
        </div>

        <!-- Supported Platforms -->
        <div class="vsi-platforms-card">
            <h2>Supported Platforms</h2>
            <div class="vsi-platform-list">
                <div class="vsi-platform-item">
                    <img src="https://www.youtube.com/favicon.ico" alt="YouTube" width="24">
                    <span>YouTube</span>
                    <span class="vsi-badge-active">✓</span>
                </div>
                <div class="vsi-platform-item">
                    <img src="https://vimeo.com/favicon.ico" alt="Vimeo" width="24">
                    <span>Vimeo</span>
                    <span class="vsi-badge-active">✓</span>
                </div>
                <div class="vsi-platform-item">
                    <img src="https://www.dailymotion.com/favicon.ico" alt="Dailymotion" width="24">
                    <span>Dailymotion</span>
                    <span class="vsi-badge-active">✓</span>
                </div>
                <div class="vsi-platform-item">
                    <span>🎥</span>
                    <span>Direct MP4/WebM</span>
                    <span class="vsi-badge-active">✓</span>
                </div>
                <div class="vsi-platform-item">
                    <span>🔗</span>
                    <span>oEmbed (Others)</span>
                    <span class="vsi-badge-active">✓</span>
                </div>
            </div>
        </div>

        <!-- CSV Format Info -->
        <div class="vsi-csv-info-card">
            <h2>CSV Format</h2>
            <p>Aapki CSV file mein yeh columns ho sakte hain:</p>
            <table class="vsi-table">
                <thead><tr><th>Column</th><th>Required?</th><th>Description</th></tr></thead>
                <tbody>
                    <tr><td><code>video_url</code></td><td><span class="vsi-req">✓ Required</span></td><td>Video ka full URL</td></tr>
                    <tr><td><code>title</code></td><td>Optional</td><td>Post title (nahi doge to auto-generate hoga)</td></tr>
                    <tr><td><code>description</code></td><td>Optional</td><td>Video description / post content</td></tr>
                    <tr><td><code>focus_keyword</code></td><td>Optional</td><td>SEO focus keyword</td></tr>
                    <tr><td><code>tags</code></td><td>Optional</td><td>Comma-separated tags</td></tr>
                    <tr><td><code>category</code></td><td>Optional</td><td>Category name</td></tr>
                </tbody>
            </table>
        </div>

    </div>
</div>
