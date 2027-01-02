/* Minivolt admin - global scripts (tooltip, sidebar, toasts, confirm, tables) */
(function () {
            var btn = document.getElementById('userMenuBtn');
            var panel = document.getElementById('userMenuPanel');
            btn.addEventListener('click', function (e) {
                e.stopPropagation();
                panel.classList.toggle('hidden');
            });
            document.addEventListener('click', function () {
                panel.classList.add('hidden');
            });
        })();
(function () {
            var sb = document.getElementById('sidebar');
            var btn = document.getElementById('sidebarToggle');
            function apply(collapsed) {
                sb.classList.toggle('collapsed', collapsed);
                try { localStorage.setItem('hcms_sidebar', collapsed ? 'collapsed' : 'expanded'); } catch (e) {}
            }
            btn.addEventListener('click', function () {
                if (tip) tip.classList.remove('show');
                apply(!sb.classList.contains('collapsed'));
            });
            // Tooltip menu saat collapse (elemen fixed -> tidak menciptakan overflow)
            var tip = document.getElementById('hcms-tooltip');
            document.addEventListener('mouseover', function (e) {
                var item = e.target.closest ? e.target.closest('#sidebar .menu-item') : null;
                if (!tip) return;
                if (item && sb.classList.contains('collapsed') && item.dataset.label) {
                    var r = item.getBoundingClientRect();
                    tip.textContent = item.dataset.label;
                    tip.style.left = (r.right + 10) + 'px';
                    tip.style.top = Math.round(r.top + r.height / 2) + 'px';
                    tip.classList.add('show');
                } else if (!e.target.closest || !e.target.closest('#hcms-tooltip')) {
                    tip.classList.remove('show');
                }
            });
            window.addEventListener('scroll', function () { if (tip) tip.classList.remove('show'); }, true);
            try { apply(localStorage.getItem('hcms_sidebar') === 'collapsed'); } catch (e) {}
        })();
(function () {
    var modal = document.getElementById('confirm-modal');
    var card = document.getElementById('confirm-card');
    var msg = document.getElementById('confirm-message');
    var okBtn = document.getElementById('confirm-ok');
    var cancelBtn = document.getElementById('confirm-cancel');
    var resolver = null;

    function open(message, opts) {
        opts = opts || {};
        msg.textContent = message;
        okBtn.textContent = opts.confirmText || 'Yes, delete';
        modal.classList.remove('hidden', 'closing');
        modal.classList.add('open');
        modal.setAttribute('aria-hidden', 'false');
        cancelBtn.focus();
    }
    function close(result) {
        modal.classList.add('closing');
        setTimeout(function () {
            modal.classList.remove('open', 'closing');
            modal.classList.add('hidden');
            modal.setAttribute('aria-hidden', 'true');
            if (resolver) { resolver(result); resolver = null; }
        }, 180);
    }

    window.hcmsConfirm = function (message, opts) {
        return new Promise(function (resolve) {
            resolver = resolve;
            open(message, opts);
        });
    };

    okBtn.addEventListener('click', function () { close(true); });
    cancelBtn.addEventListener('click', function () { close(false); });
    document.getElementById('confirm-overlay').addEventListener('click', function () { close(false); });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && modal.classList.contains('open')) close(false);
    });

    // Semua form dengan data-confirm melewati dialog konfirmasi (bukan confirm() bawaan).
    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (form && form.matches && form.matches('form[data-confirm]') && !form.dataset.confirmed) {
            e.preventDefault();
            hcmsConfirm(form.dataset.confirm).then(function (ok) {
                if (ok) {
                    form.dataset.confirmed = '1';
                    form.submit();
                }
            });
        }
    }, true);
})();
(function () {
    var container = document.getElementById('hcms-toasts');
    function hcmsToast(message, type) {
        var el = document.createElement('div');
        el.className = 'hcms-toast ' + (type || 'success');
        el.innerHTML = '<span class="dot"></span><span></span>';
        el.lastElementChild.textContent = message;
        container.appendChild(el);
        scheduleHide(el);
    }
    function scheduleHide(el) {
        setTimeout(function () {
            el.classList.add('leaving');
            setTimeout(function () { el.remove(); }, 260);
        }, 3000);
    }
    container.querySelectorAll('.hcms-toast[data-autohide]').forEach(scheduleHide);
    window.hcmsToast = hcmsToast;
})();
/* ===== Tabel: search expandable + debounce + skeleton + sort/pager skeleton ===== */
(function () {
    var skel = document.getElementById('mv-skeleton');
    var wrap = document.querySelector('[data-mv-table-wrap]');

    function showSkeleton() {
        if (wrap) wrap.classList.add('hidden');
        if (skel) skel.classList.remove('hidden');
    }

    // klik di luar search yang kosong -> collapse
    document.addEventListener('click', function (e) {
        if (!e.target.closest('input.mv-search')) {
            document.querySelectorAll('input.mv-search').forEach(function (i2) {
                if (i2.value === '') i2.classList.remove('mv-open');
            });
        }
    });

    // klik header sortir & link paginasi
    document.addEventListener('click', function (e) {
        var a = e.target.closest('a');
        if (!a || !skel) return;
        var href = a.getAttribute('href') || '';
        if (href.indexOf('sort=') !== -1 || href.indexOf('page=') !== -1) {
            e.preventDefault();
            showSkeleton();
            setTimeout(function () { location.href = href; }, 60);
        }
    });

    // search expandable + debounce
    document.querySelectorAll('input.mv-search').forEach(function (input) {
        var param = input.dataset.param || 'q';
        var timer = null;
        var caretKey = 'mv_search_caret_' + param + '_' + location.pathname;
        var wrapEl = input.closest('.mv-search-wrap');

        function expand() {
            input.classList.add('mv-open');
            if (wrapEl) wrapEl.classList.add('mv-open');
            input.placeholder = 'Search...';
        }
        function collapse() {
            input.classList.remove('mv-open');
            if (wrapEl) wrapEl.classList.remove('mv-open');
            input.placeholder = '';
        }
        if (input.value !== '') { expand(); }

        input.addEventListener('focus', expand);
        input.addEventListener('click', expand);
        input.addEventListener('blur', function () { if (input.value === '') collapse(); });

        input.addEventListener('input', function () {
            clearTimeout(timer);
            expand();
            timer = setTimeout(function () {
                var url = new URL(location.href);
                if (input.value === '') url.searchParams.delete(param); else url.searchParams.set(param, input.value);
                url.searchParams.delete('page');
                try { sessionStorage.setItem(caretKey, String(input.selectionStart)); } catch (e) {}
                showSkeleton();
                setTimeout(function () { location.href = url.toString(); }, 80);
            }, 400);
        });

        // pulihkan caret setelah reload hasil
        var caret = null;
        try { caret = sessionStorage.getItem(caretKey); } catch (e) {}
        if (caret !== null && input.value !== '') {
            try { sessionStorage.removeItem(caretKey); } catch (e) {}
            input.focus();
            input.setSelectionRange(parseInt(caret, 10) || 0, parseInt(caret, 10) || 0);
        }
    });
})();
/* API docs: tombol copy cURL */
(function () {
    var btn = document.getElementById('copy-curl');
    function copied() {
        if (window.hcmsToast) window.hcmsToast('cURL command copied to clipboard.', 'success');
    }
    function fallback(text) {
        var ta = document.createElement('textarea');
        ta.value = text;
        ta.style.position = 'fixed';
        ta.style.opacity = '0';
        document.body.appendChild(ta);
        ta.select();
        document.execCommand('copy');
        ta.remove();
        copied();
    }
    btn.addEventListener('click', function () {
        var text = document.getElementById('curl-command').textContent.trim();
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).then(copied, function () { fallback(text); });
        } else {
            fallback(text);
        }
    });
})();
