/* ===============================================================
   KasiMarket - Admin JavaScript
   =============================================================== */

(function () {
    'use strict';

    /* ------ Sidebar toggle on mobile ----------------------- */
    var sidebarToggle = document.getElementById('admin-sidebar-toggle');
    var sidebar = document.querySelector('.admin-sidebar');
    if (sidebarToggle && sidebar) {
        sidebarToggle.addEventListener('click', function () {
            sidebar.classList.toggle('open');
        });
    }

    /* ------ Modal open/close ------------------------------- */
    document.querySelectorAll('[data-open-modal]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var id = btn.getAttribute('data-open-modal');
            var modal = document.getElementById(id);
            if (!modal) return;
            modal.classList.add('open');

            // If this button carries data-fields, pre-fill the form inside the modal
            var fields = btn.getAttribute('data-fields');
            if (fields) {
                try {
                    var data = JSON.parse(fields);
                    Object.keys(data).forEach(function (key) {
                        var input = modal.querySelector('[name=' + key + ']');
                        if (input) input.value = data[key];
                    });
                } catch (e) { /* ignore */ }
            }
        });
    });

    document.querySelectorAll('.modal-backdrop').forEach(function (m) {
        m.addEventListener('click', function (e) {
            if (e.target === m) m.classList.remove('open');
        });
        m.querySelectorAll('[data-close-modal]').forEach(function (btn) {
            btn.addEventListener('click', function () { m.classList.remove('open'); });
        });
    });

    /* ------ Confirm destructive admin actions -------------- */
    document.querySelectorAll('[data-confirm]').forEach(function (el) {
        el.addEventListener('click', function (e) {
            if (!confirm(el.getAttribute('data-confirm'))) {
                e.preventDefault();
            }
        });
    });

    /* ------ Live table filter (client-side) ---------------- */
    var filter = document.getElementById('table-filter');
    if (filter) {
        filter.addEventListener('input', function () {
            var q = filter.value.toLowerCase();
            document.querySelectorAll('.data-table tbody tr').forEach(function (tr) {
                tr.style.display = tr.textContent.toLowerCase().indexOf(q) > -1 ? '' : 'none';
            });
        });
    }
})();
