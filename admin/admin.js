/* global VSI, jQuery */

/* ═══════════════════════════════════════════════════════════════════
   VSI Admin JS  —  Each page has its own isolated init block.
   No early `return` that kills sibling pages.
   ═══════════════════════════════════════════════════════════════════ */

jQuery(document).ready(function ($) {

    /* ─── helper ──────────────────────────────────────────────── */
    function el(id) { return document.getElementById(id); }

    /* ══════════════════════════════════════════════════════════
       1.  CSV IMPORT PAGE
       ══════════════════════════════════════════════════════════ */
    (function initImportPage() {
        var dropZone = el('vsiDropZone');
        if (!dropZone) return;

        var fileInput = el('vsiFileInput');
        var browseBtn = el('vsiBrowseBtn');
        var fileInfo  = el('vsiFileInfo');
        var fileName  = el('vsiFileName');
        var removeBtn = el('vsiRemoveFile');
        var startBtn  = el('vsiStartImport');

        browseBtn.addEventListener('click', function () { fileInput.click(); });
        dropZone.addEventListener('click',  function (e) { if (e.target !== browseBtn) fileInput.click(); });
        dropZone.addEventListener('dragover',  function (e) { e.preventDefault(); this.classList.add('vsi-drag-over'); });
        dropZone.addEventListener('dragleave', function ()  { this.classList.remove('vsi-drag-over'); });
        dropZone.addEventListener('drop', function (e) {
            e.preventDefault(); this.classList.remove('vsi-drag-over');
            if (e.dataTransfer.files.length) setFile(e.dataTransfer.files[0]);
        });
        fileInput.addEventListener('change', function () { if (this.files.length) setFile(this.files[0]); });

        function setFile(file) {
            var ext = file.name.split('.').pop().toLowerCase();
            if (['csv','xlsx','xls'].indexOf(ext) === -1) { alert('Sirf .csv, .xlsx ya .xls file allowed hai.'); return; }
            fileInfo.style.display = 'flex';
            fileName.textContent   = file.name + ' (' + (file.size / 1024).toFixed(1) + ' KB)';
            startBtn.disabled      = false;
            window.vsiSelectedFile = file;
        }

        removeBtn.addEventListener('click', function () {
            fileInput.value = ''; fileInfo.style.display = 'none';
            startBtn.disabled = true; window.vsiSelectedFile = null;
        });

        startBtn.addEventListener('click', function () {
            if (!window.vsiSelectedFile) return;
            if (!confirm(VSI.strings.confirm)) return;

            var fd = new FormData();
            fd.append('action', 'vsi_import_csv');
            fd.append('nonce',  VSI.nonce);
            fd.append('vsi_csv_file', window.vsiSelectedFile);

            el('vsiProgressSection').style.display = 'block';
            startBtn.disabled  = true;
            startBtn.innerHTML = '<span class="vsi-spinner"></span> ' + VSI.strings.importing;

            var bar = el('vsiProgressBar'), txt = el('vsiProgressText'), p = 0;
            var iv = setInterval(function () {
                if (p < 85) { p += Math.random() * 10; bar.style.width = Math.min(p,85)+'%'; txt.textContent = Math.floor(Math.min(p,85))+'%'; }
            }, 300);
            el('vsiStatusMsg').textContent = VSI.strings.importing;

            $.ajax({ url: VSI.ajax_url, type: 'POST', data: fd, processData: false, contentType: false,
                success: function (res) {
                    clearInterval(iv); bar.style.width = '100%'; txt.textContent = '100%';
                    setTimeout(function () {
                        el('vsiProgressSection').style.display = 'none';
                        if (res.success) { showCSVResults(res.data); }
                        else { alert(VSI.strings.error + ' ' + (res.data || 'Unknown error')); startBtn.disabled = false; startBtn.innerHTML = '▶ Import Start Karo'; }
                    }, 500);
                },
                error: function () {
                    clearInterval(iv); alert(VSI.strings.error + ' Server error.');
                    startBtn.disabled = false; startBtn.innerHTML = '▶ Import Start Karo';
                }
            });
        });

        function showCSVResults(data) {
            el('vsiResultsSection').style.display = 'block';
            el('vsiSuccessCount').textContent = data.success;
            el('vsiFailCount').textContent    = data.fail;
            el('vsiTotalCount').textContent   = data.total;
            var html = '';
            (data.log || []).forEach(function (e) {
                var ok = e.status === 'success';
                var link = e.url ? ' — <a href="'+e.url+'" target="_blank">'+e.title+'</a>' : '';
                html += '<div class="vsi-result-item '+(ok?'vsi-result-ok':'vsi-result-err')+'">'+(ok?'✅':'❌')+' Row '+e.row+': '+e.msg+link+'</div>';
            });
            el('vsiResultLog').innerHTML = html;
            el('vsiResultsSection').scrollIntoView({ behavior: 'smooth' });
        }

        var newImportBtn = el('vsiNewImport');
        if (newImportBtn) {
            newImportBtn.addEventListener('click', function () {
                el('vsiResultsSection').style.display = 'none';
                fileInfo.style.display = 'none'; startBtn.disabled = true;
                startBtn.innerHTML = '<span class="dashicons dashicons-controls-play"></span> Import Start Karo';
                window.vsiSelectedFile = null; fileInput.value = '';
            });
        }
    })();

    /* ══════════════════════════════════════════════════════════
       2.  SETTINGS PAGE  — handled by native HTML form, no JS needed
       ══════════════════════════════════════════════════════════ */

    /* ══════════════════════════════════════════════════════════
       3.  MANUAL ADD PAGE
       ══════════════════════════════════════════════════════════ */
    (function initManualPage() {
        var container  = el('vsiUrlEntries');
        var template   = el('vsiEntryTemplate');
        var emptyState = el('vsiEmptyState');
        var submitBar  = el('vsiSubmitBar');
        var countLabel = el('vsiUrlCountLabel');
        var addBtn     = el('vsiAddUrlBtn');
        var bulkBtn    = el('vsiBulkPasteBtn');
        var bulkPanel  = el('vsiBulkPanel');
        var bulkText   = el('vsiBulkText');
        var bulkAddBtn = el('vsiBulkAddBtn');
        var bulkCancel = el('vsiBulkCancelBtn');
        var fetchAllBtn= el('vsiFetchAllBtn');
        var publishBtn = el('vsiManualImportBtn');
        var resetBtn   = el('vsiManualReset');

        if (!container || !addBtn) return;   // not on manual page

        var entryCount = 0;

        /* ── UI refresh ──────────────────────────────────── */
        function refreshUI() {
            var n = container.querySelectorAll('.vsi-url-entry').length;
            if (emptyState) emptyState.style.display = n === 0 ? 'block' : 'none';
            if (submitBar)  submitBar.style.display  = n > 0   ? 'block' : 'none';
            if (countLabel) countLabel.textContent   = n + ' URL' + (n !== 1 ? 's' : '') + ' ready';
        }

        /* ── Add one entry row ───────────────────────────── */
        function addEntry(url) {
            if (!template) { console.error('VSI: #vsiEntryTemplate not found'); return; }
            url = (url || '').trim();
            entryCount++;
            var idx = entryCount;

            var clone = document.importNode(template.content, true);
            var entry = clone.querySelector('.vsi-url-entry');
            entry.setAttribute('data-index', idx);
            entry.querySelector('.vsi-num').textContent = idx;
            if (url) entry.querySelector('.vsi-url-input').value = url;
            container.appendChild(clone);

            var liveEntry = container.querySelector('[data-index="' + idx + '"]');
            bindEntry(liveEntry);
            if (url) { setTimeout(function () { fetchMeta(liveEntry); }, 150); }
            else     { setTimeout(function () { var i = liveEntry.querySelector('.vsi-url-input'); if(i) i.focus(); }, 50); }
            refreshUI();
        }

        /* ── Bind events on one row ──────────────────────── */
        function bindEntry(entry) {
            if (!entry) return;
            entry.querySelector('.vsi-fetch-btn').addEventListener('click', function () { fetchMeta(entry); });
            entry.querySelector('.vsi-url-input').addEventListener('keydown', function (e) {
                if (e.key === 'Enter') { e.preventDefault(); fetchMeta(entry); }
            });
            entry.querySelector('.vsi-remove-entry').addEventListener('click', function () {
                entry.remove(); renumber(); refreshUI();
            });
        }

        function renumber() {
            container.querySelectorAll('.vsi-url-entry').forEach(function (e, i) {
                e.querySelector('.vsi-num').textContent = i + 1;
            });
        }

        /* ── Fetch meta for one row ──────────────────────── */
        function fetchMeta(entry) {
            var urlInput = entry.querySelector('.vsi-url-input');
            var url      = urlInput ? urlInput.value.trim() : '';
            if (!url) { if (urlInput) urlInput.focus(); return; }

            var fields   = entry.querySelector('.vsi-entry-fields');
            var loading  = entry.querySelector('.vsi-entry-loading');
            var fetchBtn = entry.querySelector('.vsi-fetch-btn');

            if (fields)   fields.style.display  = 'none';
            if (loading)  loading.style.display = 'flex';
            if (fetchBtn) fetchBtn.disabled     = true;
            entry.classList.remove('vsi-fetched', 'vsi-fetch-error');

            $.post(VSI.ajax_url, { action: 'vsi_fetch_url_meta', nonce: VSI.nonce, url: url },
                function (res) {
                    if (loading)  loading.style.display = 'none';
                    if (fetchBtn) fetchBtn.disabled     = false;
                    if (fields)   fields.style.display  = 'block';

                    var platInfo = entry.querySelector('.vsi-platform-info');
                    var badge    = entry.querySelector('.vsi-fetched-badge');

                    if (res.success) {
                        var d = res.data;
                        function setV(cls, val) { var e = entry.querySelector(cls); if (e) e.value = val || ''; }
                        setV('.vsi-field-title', d.title);
                        setV('.vsi-field-desc',  d.description);
                        setV('.vsi-field-kw',    d.focus_keyword);

                        if (d.thumbnail) {
                            var img = entry.querySelector('.vsi-thumb-img');
                            var nth = entry.querySelector('.vsi-no-thumb');
                            if (img) { img.src = d.thumbnail; img.style.display = 'block'; }
                            if (nth)   nth.style.display = 'none';
                        }
                        if (platInfo) platInfo.innerHTML = '🎬 Platform: <strong>' + d.platform + '</strong>' + (d.is_valid ? ' <span style="color:#16a34a">✓</span>' : ' <span style="color:#dc2626">⚠</span>');
                        if (badge)    badge.style.display = 'inline-flex';
                        entry.classList.add('vsi-fetched');
                    } else {
                        if (platInfo) platInfo.innerHTML = '<span style="color:#dc2626">⚠ ' + (res.data || 'Fetch failed') + '</span>';
                        if (badge)    badge.style.display = 'none';
                        entry.classList.add('vsi-fetch-error');
                    }
                }
            ).fail(function () {
                if (loading)  loading.style.display = 'none';
                if (fetchBtn) fetchBtn.disabled     = false;
                if (fields)   fields.style.display  = 'block';
                var platInfo = entry.querySelector('.vsi-platform-info');
                if (platInfo) platInfo.innerHTML = '<span style="color:#dc2626">⚠ Network error. Dobara try karein.</span>';
                entry.classList.add('vsi-fetch-error');
            });
        }

        /* ── Button: + URL Add Karo ──────────────────────── */
        addBtn.addEventListener('click', function () { addEntry(''); });

        /* ── Button: Bulk Paste toggle ───────────────────── */
        if (bulkBtn && bulkPanel) {
            bulkBtn.addEventListener('click', function () {
                bulkPanel.style.display = (bulkPanel.style.display === 'none' || bulkPanel.style.display === '') ? 'block' : 'none';
            });
        }
        if (bulkCancel && bulkPanel) {
            bulkCancel.addEventListener('click', function () {
                bulkPanel.style.display = 'none';
                if (bulkText) bulkText.value = '';
            });
        }
        if (bulkAddBtn && bulkText) {
            bulkAddBtn.addEventListener('click', function () {
                var urls = bulkText.value.split('\n')
                    .map(function (u) { return u.trim(); })
                    .filter(function (u) { return u.length > 5 && u.indexOf('http') === 0; });
                if (!urls.length) { alert('Koi valid URL nahi mila. Ensure karo har line pe ek URL ho.'); return; }
                urls.forEach(function (u) { addEntry(u); });
                bulkPanel.style.display = 'none';
                bulkText.value = '';
            });
        }

        /* ── Button: Fetch All ───────────────────────────── */
        if (fetchAllBtn) {
            fetchAllBtn.addEventListener('click', function () {
                var delay = 0;
                container.querySelectorAll('.vsi-url-entry').forEach(function (entry) {
                    var u = entry.querySelector('.vsi-url-input').value.trim();
                    if (u && !entry.classList.contains('vsi-fetched')) {
                        setTimeout(function () { fetchMeta(entry); }, delay);
                        delay += 700;
                    }
                });
            });
        }

        /* ── Button: Publish All ─────────────────────────── */
        if (publishBtn) {
            publishBtn.addEventListener('click', function () {
                var entryData = [];
                container.querySelectorAll('.vsi-url-entry').forEach(function (entry) {
                    var url = entry.querySelector('.vsi-url-input').value.trim();
                    if (!url) return;
                    function getV(cls) { var e = entry.querySelector(cls); return e ? e.value.trim() : ''; }
                    entryData.push({
                        url:           url,
                        title:         getV('.vsi-field-title'),
                        description:   getV('.vsi-field-desc'),
                        focus_keyword: getV('.vsi-field-kw'),
                        tags:          getV('.vsi-field-tags'),
                        category:      getV('.vsi-field-cat'),
                    });
                });
                if (!entryData.length) { alert('Koi valid URL nahi mila.'); return; }
                if (!confirm(entryData.length + ' posts publish karne hain. Continue?')) return;

                var progSec = el('vsiManualProgress');
                var progBar = el('vsiManualProgressBar');
                var progTxt = el('vsiManualProgressText');
                var statMsg = el('vsiManualStatusMsg');

                if (progSec) { progSec.style.display = 'block'; progSec.scrollIntoView({ behavior: 'smooth' }); }
                publishBtn.disabled = true;

                var p = 0, iv = setInterval(function () {
                    if (p < 85) {
                        p += Math.random() * 12;
                        if (progBar) progBar.style.width = Math.min(p,85) + '%';
                        if (progTxt) progTxt.textContent = Math.floor(Math.min(p,85)) + '%';
                        if (statMsg) statMsg.textContent = 'Processing ' + entryData.length + ' URLs...';
                    }
                }, 400);

                function gv(id) { var e = el(id); return e ? e.value.trim() : ''; }
                $.post(VSI.ajax_url, {
                    action:          'vsi_manual_import',
                    nonce:           VSI.nonce,
                    entries:         entryData,
                    common_keyword:  gv('vsiCommonKeyword'),
                    common_tags:     gv('vsiCommonTags'),
                    common_category: gv('vsiCommonCategory'),
                }, function (res) {
                    clearInterval(iv);
                    if (progBar) progBar.style.width = '100%';
                    if (progTxt) progTxt.textContent = '100%';
                    setTimeout(function () {
                        if (progSec) progSec.style.display = 'none';
                        if (res.success) { showManualResults(res.data); }
                        else { alert('Error: ' + (res.data || 'Unknown error')); publishBtn.disabled = false; }
                    }, 500);
                }).fail(function () {
                    clearInterval(iv);
                    if (progSec) progSec.style.display = 'none';
                    alert('Server error. Dobara try karein.');
                    publishBtn.disabled = false;
                });
            });
        }

        function showManualResults(data) {
            var results = el('vsiManualResults');
            if (results) { results.style.display = 'block'; results.scrollIntoView({ behavior: 'smooth' }); }
            if (el('vsiMSuccessCount')) el('vsiMSuccessCount').textContent = data.success;
            if (el('vsiMFailCount'))    el('vsiMFailCount').textContent    = data.fail;
            if (el('vsiMTotalCount'))   el('vsiMTotalCount').textContent   = data.total;
            var html = '';
            (data.log || []).forEach(function (e) {
                var ok = e.status === 'success';
                var link = e.post_url ? ' — <a href="'+e.post_url+'" target="_blank">'+e.title+'</a>' : '';
                html += '<div class="vsi-result-item '+(ok?'vsi-result-ok':'vsi-result-err')+'">'+(ok?'✅':'❌')+' '+e.url+': '+e.msg+link+'</div>';
            });
            if (el('vsiManualResultLog')) el('vsiManualResultLog').innerHTML = html;
            if (submitBar) submitBar.style.display = 'none';
        }

        /* ── Button: Reset ───────────────────────────────── */
        if (resetBtn) {
            resetBtn.addEventListener('click', function () {
                container.innerHTML = ''; entryCount = 0;
                var r = el('vsiManualResults'); if (r) r.style.display = 'none';
                if (publishBtn) publishBtn.disabled = false;
                ['vsiCommonKeyword','vsiCommonTags','vsiCommonCategory'].forEach(function (id) { var e = el(id); if (e) e.value = ''; });
                refreshUI();
                addEntry('');
            });
        }

        /* ── Init: start with one blank row ─────────────── */
        refreshUI();
        addEntry('');

    })();

}); /* end document.ready */
