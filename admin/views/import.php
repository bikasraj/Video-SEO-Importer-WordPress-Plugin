<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
<div class="vsi-admin-wrap">
    <div class="vsi-header">
        <div class="vsi-header-inner">
            <div class="vsi-logo">
                <span class="dashicons dashicons-upload"></span>
                <h1>Import Videos</h1>
            </div>
            <a href="<?php echo admin_url('admin.php?page=vsi-dashboard'); ?>" class="vsi-back-btn">← Dashboard</a>
        </div>
    </div>

    <div class="vsi-content">

        <!-- SEO Info Bar -->
        <div class="vsi-seo-banner vsi-seo-<?php echo esc_attr( $seo->get_detected_plugin() ); ?>">
            🔍 SEO Plugin: <strong><?php echo esc_html( $seo->get_plugin_display_name() ); ?></strong>
            — Import ke waqt automatically SEO meta set hogi
        </div>

        <!-- Upload Form -->
        <div class="vsi-import-card">
            <h2>📁 CSV/Excel File Upload Karo</h2>
            <p>Apni sheet upload karo jisme video URLs ki list hai. Plugin automatically posts banayega.</p>

            <div class="vsi-upload-zone" id="vsiDropZone">
                <div class="vsi-upload-inner">
                    <span class="vsi-upload-icon">📂</span>
                    <p class="vsi-upload-text">CSV ya Excel file yahan drag karo ya click karo</p>
                    <p class="vsi-upload-hint">Supported: .csv, .xlsx, .xls — Max: 10MB</p>
                    <input type="file" id="vsiFileInput" accept=".csv,.xlsx,.xls" style="display:none;">
                    <button type="button" class="vsi-btn-primary vsi-btn-lg" id="vsiBrowseBtn">File Browse Karo</button>
                </div>
            </div>

            <div id="vsiFileInfo" style="display:none;" class="vsi-file-info">
                <span class="vsi-file-icon">📄</span>
                <span id="vsiFileName"></span>
                <button type="button" id="vsiRemoveFile" class="vsi-remove-btn">✕</button>
            </div>

            <!-- Import Options -->
            <div class="vsi-import-options">
                <h3>Import Options</h3>
                <div class="vsi-options-grid">
                    <label class="vsi-option-check">
                        <input type="checkbox" id="vsiSkipDuplicates" checked>
                        Duplicate posts skip karo
                    </label>
                    <label class="vsi-option-check">
                        <input type="checkbox" id="vsiAutoThumbnail" checked>
                        Auto thumbnail download karo
                    </label>
                    <label class="vsi-option-check">
                        <input type="checkbox" id="vsiAddSchema" checked>
                        VideoObject Schema add karo
                    </label>
                </div>
            </div>

            <button type="button" id="vsiStartImport" class="vsi-btn-primary vsi-btn-xl" disabled>
                <span class="dashicons dashicons-controls-play"></span>
                Import Start Karo
            </button>
        </div>

        <!-- Progress Section -->
        <div id="vsiProgressSection" style="display:none;" class="vsi-progress-card">
            <h2>⏳ Import Progress</h2>
            <div class="vsi-progress-bar-wrap">
                <div class="vsi-progress-bar" id="vsiProgressBar">
                    <span id="vsiProgressText">0%</span>
                </div>
            </div>
            <p id="vsiStatusMsg" class="vsi-status-msg">Preparing...</p>
        </div>

        <!-- Results Section -->
        <div id="vsiResultsSection" style="display:none;" class="vsi-results-card">
            <h2>✅ Import Complete!</h2>

            <div class="vsi-result-stats">
                <div class="vsi-stat-mini vsi-stat-green">
                    <span id="vsiSuccessCount">0</span>
                    <label>Success</label>
                </div>
                <div class="vsi-stat-mini vsi-stat-red">
                    <span id="vsiFailCount">0</span>
                    <label>Failed</label>
                </div>
                <div class="vsi-stat-mini vsi-stat-blue">
                    <span id="vsiTotalCount">0</span>
                    <label>Total</label>
                </div>
            </div>

            <div id="vsiResultLog" class="vsi-result-log"></div>

            <div class="vsi-result-actions">
                <a href="<?php echo admin_url('edit.php'); ?>" class="vsi-btn-primary">View All Posts</a>
                <button type="button" id="vsiNewImport" class="vsi-btn-secondary">New Import</button>
            </div>
        </div>

        <!-- Sample CSV Card -->
        <div class="vsi-sample-card">
            <h3>💡 Sample CSV Format</h3>
            <pre class="vsi-code-preview">video_url,title,description,tags,category,focus_keyword
https://youtube.com/watch?v=xxx,"My Video Title","Video description here","tag1,tag2","Education","main keyword"
https://vimeo.com/123456,"Another Video","Description","vimeo,video","Tech","vimeo tutorial"</pre>
            <a href="<?php echo esc_url( wp_nonce_url( admin_url('admin-ajax.php?action=vsi_download_sample'), 'vsi_sample_csv' ) ); ?>" class="vsi-btn-outline">
                ⬇ Sample CSV Download Karo
            </a>
        </div>

    </div>
</div>
