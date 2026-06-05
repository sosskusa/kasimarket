/* ===============================================================
   KasiMarket - Main Site JavaScript
   Plain JS + jQuery for AJAX. No framework.
   =============================================================== */

(function () {
    'use strict';

    /* ------ Mobile nav toggle ------------------------------ */
    var toggle = document.querySelector('.menu-toggle');
    var navLinks = document.querySelector('.nav-links');
    if (toggle && navLinks) {
        toggle.addEventListener('click', function () {
            navLinks.classList.toggle('open');
        });
    }

    /* ------ Auto-dismiss flash messages -------------------- */
    document.querySelectorAll('.alert.auto-dismiss').forEach(function (el) {
        setTimeout(function () {
            el.style.transition = 'opacity 0.5s';
            el.style.opacity = '0';
            setTimeout(function () { el.remove(); }, 500);
        }, 4000);
    });

    /* ------ Confirm before destructive actions ------------- */
    document.querySelectorAll('[data-confirm]').forEach(function (el) {
        el.addEventListener('click', function (e) {
            if (!confirm(el.getAttribute('data-confirm'))) {
                e.preventDefault();
            }
        });
    });

    /* ------ Live search suggestions (jQuery AJAX) ---------- */
    if (window.jQuery) {
        var $searchInput = jQuery('#nav-search-input');
        if ($searchInput.length) {
            var $suggest = jQuery('<div class="search-suggest"></div>').appendTo('body').hide();
            var timer = null;
            var base = window.BASE_URL || '';

            $searchInput.on('input', function () {
                clearTimeout(timer);
                var q = jQuery.trim($searchInput.val());
                if (q.length < 2) { $suggest.hide(); return; }
                timer = setTimeout(function () {
                    jQuery.getJSON(base + '/api-search.php', { q: q }, function (data) {
                        if (!data.results || !data.results.length) { $suggest.hide(); return; }
                        var html = '';
                        data.results.forEach(function (p) {
                            html += '<a href="' + base + '/product.php?id=' + p.id + '" class="suggest-item">' +
                                    '<span>' + escapeHtml(p.title) + '</span>' +
                                    '<strong>R ' + Number(p.price).toFixed(2) + '</strong></a>';
                        });
                        var rect = $searchInput[0].getBoundingClientRect();
                        $suggest.html(html).css({
                            position: 'absolute',
                            top: rect.bottom + window.scrollY + 'px',
                            left: rect.left + 'px',
                            width: rect.width + 'px'
                        }).show();
                    });
                }, 250);
            });

            jQuery(document).on('click', function (e) {
                if (!jQuery(e.target).closest('#nav-search-input, .search-suggest').length) {
                    $suggest.hide();
                }
            });
        }
    }

    /* ------ Helper ----------------------------------------- */
    function escapeHtml(s) {
        return String(s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    /* ------ Image preview before upload -------------------- */
    document.querySelectorAll('input[type=file][data-preview]').forEach(function (input) {
        var previewId = input.getAttribute('data-preview');
        var previewEl = document.getElementById(previewId);
        if (!previewEl) return;
        input.addEventListener('change', function () {
            var file = input.files && input.files[0];
            if (!file) return;
            var reader = new FileReader();
            reader.onload = function (e) {
                previewEl.innerHTML = '<img src="' + e.target.result + '" alt="preview" />';
            };
            reader.readAsDataURL(file);
        });
    });
})();

/* ------ Suggest dropdown styling ------------------------- */
var styleEl = document.createElement('style');
styleEl.textContent =
'.search-suggest { background: white; border: 1px solid #E5E5E5; border-radius: 8px; box-shadow: 0 10px 25px rgba(0,0,0,0.08); z-index: 200; max-height: 320px; overflow-y: auto; }' +
'.suggest-item { display: flex; justify-content: space-between; align-items: center; padding: 10px 14px; color: #171717; border-bottom: 1px solid #F4F4F1; font-size: 0.9rem; text-decoration: none; }' +
'.suggest-item:hover { background: #FAFAF7; }' +
'.suggest-item:last-child { border-bottom: none; }';
document.head.appendChild(styleEl);
