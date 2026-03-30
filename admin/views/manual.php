<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
<div class="vsi-admin-wrap">

    <div class="vsi-header">
        <div class="vsi-header-inner">
            <div class="vsi-logo">
                <span class="dashicons dashicons-edit-large"></span>
                <h1>Manual Video Add</h1>
            </div>
            <a href="<?php echo admin_url('admin.php?page=vsi-dashboard'); ?>" class="vsi-back-btn">← Dashboard</a>
        </div>
    </div>

    <div class="vsi-content">

        <div class="vsi-seo-banner vsi-seo-<?php echo esc_attr( $seo->get_detected_plugin() ); ?>">
            🔍 SEO Plugin: <strong><?php echo esc_html( $seo->get_plugin_display_name() ); ?></strong>
            — Har post pe automatically SEO meta set hogi
        </div>

        <!-- Common Settings -->
        <div class="vsi-manual-common-card">
            <h2>⚙️ Common Settings <span class="vsi-badge-info">Sabhi posts pe apply hoga</span></h2>
            <div class="vsi-common-grid">
                <div class="vsi-field-group">
                    <label for="vsiCommonKeyword">
                        🔑 Common Focus Keyword
                        <span class="vsi-field-hint">Yeh keyword sabhi posts ke SEO mein add hoga</span>
                    </label>
                    <input type="text" id="vsiCommonKeyword" placeholder="e.g. bangla video, tutorial, news..." class="vsi-input-full">
                </div>
                <div class="vsi-common-row">
                    <div class="vsi-field-group">
                        <label for="vsiCommonTags">🏷️ Common Tags</label>
                        <input type="text" id="vsiCommonTags" placeholder="tag1, tag2, tag3" class="vsi-input-full">
                    </div>
                    <div class="vsi-field-group">
                        <label for="vsiCommonCategory">📁 Common Category</label>
                        <input type="text" id="vsiCommonCategory" placeholder="e.g. Videos, Entertainment" class="vsi-input-full">
                    </div>
                </div>
            </div>
        </div>

        <!-- URL Entry Area -->
        <div class="vsi-manual-main-card">
            <div class="vsi-manual-header">
                <h2>🔗 Video Links Add Karo</h2>
                <div class="vsi-manual-actions-top">
                    <button type="button" id="vsiBulkPasteBtn" class="vsi-btn-outline vsi-btn-sm">
                        📋 Bulk Paste (Multiple URLs)
                    </button>
                    <button type="button" id="vsiAddUrlBtn" class="vsi-btn-primary vsi-btn-sm">
                        + URL Add Karo
                    </button>
                </div>
            </div>
            <p class="vsi-manual-hint">URL daalne ke baad <strong>Fetch</strong> dabao — title, description aur keywords automatically fill ho jaayenge.</p>

            <!-- Bulk Paste Panel (hidden by default) -->
            <div id="vsiBulkPanel" style="display:none;" class="vsi-bulk-panel">
                <label>Ek ek URL alag line mein paste karo:</label>
                <textarea id="vsiBulkText" rows="6" placeholder="https://youtube.com/watch?v=xxx&#10;https://vimeo.com/123456&#10;https://thekamababa.com/bangla&#10;..." class="vsi-textarea-full"></textarea>
                <div class="vsi-bulk-actions">
                    <button type="button" id="vsiBulkAddBtn" class="vsi-btn-primary">✅ Add All URLs</button>
                    <button type="button" id="vsiBulkCancelBtn" class="vsi-btn-secondary">Cancel</button>
                </div>
            </div>

            <!-- URL Entries Container -->
            <div id="vsiUrlEntries">
                <!-- Entry rows injected here by JS -->
            </div>

            <div id="vsiEmptyState" class="vsi-empty-urls">
                <span>🎬</span>
                <p>Koi URL nahi add kiya gaya. Upar "+ URL Add Karo" button dabao ya "Bulk Paste" karein.</p>
            </div>
        </div>

        <!-- Submit Bar (sticky bottom) -->
        <div class="vsi-submit-bar" id="vsiSubmitBar" style="display:none;">
            <div class="vsi-submit-bar-inner">
                <span id="vsiUrlCountLabel" class="vsi-count-label">0 URLs ready</span>
                <div class="vsi-submit-bar-actions">
                    <button type="button" id="vsiFetchAllBtn" class="vsi-btn-secondary">
                        🔄 Fetch All (Auto-fill)
                    </button>
                    <button type="button" id="vsiManualImportBtn" class="vsi-btn-primary vsi-btn-lg">
                        🚀 Publish All Posts
                    </button>
                </div>
            </div>
        </div>

        <!-- Progress -->
        <div id="vsiManualProgress" style="display:none;" class="vsi-progress-card">
            <h2>⏳ Publishing...</h2>
            <div class="vsi-progress-bar-wrap">
                <div class="vsi-progress-bar" id="vsiManualProgressBar"><span id="vsiManualProgressText">0%</span></div>
            </div>
            <p id="vsiManualStatusMsg" class="vsi-status-msg">Preparing...</p>
        </div>

        <!-- Results -->
        <div id="vsiManualResults" style="display:none;" class="vsi-results-card">
            <h2>✅ Done!</h2>
            <div class="vsi-result-stats">
                <div class="vsi-stat-mini vsi-stat-green"><span id="vsiMSuccessCount">0</span><label>Success</label></div>
                <div class="vsi-stat-mini vsi-stat-red">  <span id="vsiMFailCount">0</span>   <label>Failed</label></div>
                <div class="vsi-stat-mini vsi-stat-blue">  <span id="vsiMTotalCount">0</span>  <label>Total</label></div>
            </div>
            <div id="vsiManualResultLog" class="vsi-result-log"></div>
            <div class="vsi-result-actions">
                <a href="<?php echo admin_url('edit.php'); ?>" class="vsi-btn-primary">📋 All Posts Dekhein</a>
                <button type="button" id="vsiManualReset" class="vsi-btn-secondary">🔁 Reset</button>
            </div>
        </div>

    </div>
</div>

<!-- URL Entry Template (hidden, cloned by JS) -->
<template id="vsiEntryTemplate">
    <div class="vsi-url-entry" data-index="">
        <div class="vsi-entry-header">
            <span class="vsi-entry-num">#<em class="vsi-num">1</em></span>
            <div class="vsi-entry-url-row">
                <input type="url" class="vsi-url-input vsi-input-full" placeholder="https://youtube.com/watch?v=... ya koi bhi video page URL">
                <button type="button" class="vsi-fetch-btn vsi-btn-secondary vsi-btn-sm">🔍 Fetch</button>
            </div>
            <button type="button" class="vsi-remove-entry vsi-remove-btn" title="Remove">✕</button>
        </div>

        <!-- Fetched / editable fields -->
        <div class="vsi-entry-fields" style="display:none;">
            <div class="vsi-fetched-badge" style="display:none;">✅ Auto-fetched</div>
            <div class="vsi-fields-grid">
                <div class="vsi-field-group vsi-col-full">
                    <label>📝 Title</label>
                    <input type="text" class="vsi-field-title vsi-input-full" placeholder="Post title (auto-fill hoga)">
                </div>
                <div class="vsi-field-group vsi-col-full">
                    <label>📄 Description</label>
                    <textarea class="vsi-field-desc vsi-textarea-full" rows="3" placeholder="Description (auto-fill hoga)"></textarea>
                </div>
                <div class="vsi-field-group">
                    <label>🔑 Focus Keyword <span class="vsi-kw-hint">(common keyword se override hoga agar khali)</span></label>
                    <input type="text" class="vsi-field-kw vsi-input-full" placeholder="e.g. best tutorial 2024">
                </div>
                <div class="vsi-field-group">
                    <label>🏷️ Tags</label>
                    <input type="text" class="vsi-field-tags vsi-input-full" placeholder="tag1, tag2, tag3">
                </div>
                <div class="vsi-field-group">
                    <label>📁 Category</label>
                    <input type="text" class="vsi-field-cat vsi-input-full" placeholder="Category name">
                </div>
                <div class="vsi-field-group vsi-thumbnail-preview">
                    <label>🖼️ Thumbnail</label>
                    <img class="vsi-thumb-img" src="" alt="" style="display:none; max-width:160px; border-radius:6px;">
                    <span class="vsi-no-thumb" style="font-size:12px;color:#94a3b8;">Auto-fetch pe thumbnail dikh jayega</span>
                </div>
            </div>
            <div class="vsi-platform-info"></div>
        </div>
        <div class="vsi-entry-loading" style="display:none;">
            <span class="vsi-spinner-dark"></span> Fetching info...
        </div>
    </div>
</template>
