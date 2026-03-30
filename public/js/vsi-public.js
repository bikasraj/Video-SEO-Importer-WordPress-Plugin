/**
 * VSI Public JS - Lazy load iframes, add platform badges
 */
(function () {
    'use strict';

    function init() {
        addPlatformBadges();
        lazyLoadIframes();
        addShareButtons();
        fixContainerHeight();
    }

    /* Add platform badges above video */
    function addPlatformBadges() {
        document.querySelectorAll('[class*="vsi-platform-"]').forEach(function (el) {
            var match = el.className.match(/vsi-platform-(\w+)/);
            if (!match) return;
            var platform = match[1];
            var labels = {
                youtube: '▶ YouTube', vimeo: '⬡ Vimeo',
                dailymotion: '◉ Dailymotion', direct: '🎬 Direct Video', oembed: '🔗 Embed'
            };
            var label = labels[platform] || platform;
            var badge = document.createElement('span');
            badge.className = 'vsi-platform-badge vsi-badge-' + platform;
            badge.textContent = label;
            el.parentNode && el.parentNode.insertBefore(badge, el);
        });
    }

    /* Lazy load iframes using Intersection Observer */
    function lazyLoadIframes() {
        if (!('IntersectionObserver' in window)) return;

        var iframes = document.querySelectorAll('.vsi-video-container iframe');
        var observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    var iframe = entry.target;
                    if (iframe.getAttribute('data-src')) {
                        iframe.src = iframe.getAttribute('data-src');
                        iframe.removeAttribute('data-src');
                    }
                    observer.unobserve(iframe);
                }
            });
        }, { rootMargin: '200px 0px' });

        iframes.forEach(function (iframe) { observer.observe(iframe); });
    }

    /* Add share buttons */
    function addShareButtons() {
        var wrapper = document.querySelector('.vsi-post-wrapper');
        if (!wrapper) return;

        var pageUrl   = encodeURIComponent(window.location.href);
        var pageTitle = encodeURIComponent(document.title);

        var strip = document.createElement('div');
        strip.className = 'vsi-share-strip';
        strip.innerHTML =
            '<span class="vsi-share-label">Share:</span>' +
            '<a href="https://twitter.com/intent/tweet?url=' + pageUrl + '&text=' + pageTitle + '" target="_blank" rel="noopener" class="vsi-share-btn vsi-share-twitter">🐦 Twitter</a>' +
            '<a href="https://www.facebook.com/sharer/sharer.php?u=' + pageUrl + '" target="_blank" rel="noopener" class="vsi-share-btn vsi-share-facebook">👍 Facebook</a>' +
            '<a href="https://api.whatsapp.com/send?text=' + pageTitle + ' ' + pageUrl + '" target="_blank" rel="noopener" class="vsi-share-btn vsi-share-whatsapp">💬 WhatsApp</a>';

        wrapper.appendChild(strip);
    }

    /* Fix aspect ratio on window resize */
    function fixContainerHeight() {
        // Already handled by padding-bottom: 56.25% in CSS
        // This function handles edge cases for some themes
        var containers = document.querySelectorAll('.vsi-video-container');
        containers.forEach(function (c) {
            if (c.offsetWidth && !c.style.paddingBottom) {
                c.style.paddingBottom = '56.25%';
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
