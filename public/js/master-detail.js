(function(){
    const mq = window.matchMedia('(min-width: 900px) and (orientation: landscape)');

    function isLiteMode() {
        const conn = navigator.connection || navigator.mozConnection || navigator.webkitConnection;
        return !!(conn && (conn.saveData || /2g/.test(conn.effectiveType || '')));
    }

    function initShell(shell) {
        if (!shell) return;
        const detail = shell.querySelector('.md-detail');
        const detailContent = shell.querySelector('.md-detail-content') || detail;
        const backBtn = shell.querySelector('.md-back');
        const cache = new Map();
        let abortController = null;

        function applyMode() {
            const split = mq.matches;
            shell.classList.toggle('md-split', split);
            if (split) {
                shell.classList.remove('md-drill');
                if (backBtn) backBtn.setAttribute('aria-hidden', 'true');
            } else {
                if (backBtn) backBtn.removeAttribute('aria-hidden');
            }
        }

        function showList() {
            shell.classList.remove('md-drill');
        }

        function showDetail() {
            if (!mq.matches) {
                shell.classList.add('md-drill');
            }
        }

        function setDetailText(text) {
            if (detailContent) {
                detailContent.textContent = String(text || '');
                detailContent.classList.remove('text-muted');
            }
            showDetail();
        }

        function setDetailFromTemplate(template) {
            if (!detailContent || !template) return;
            const nodes = Array.from(template.childNodes).map((node) => node.cloneNode(true));
            detailContent.replaceChildren(...nodes);
            detailContent.classList.remove('text-muted');
            showDetail();
        }

        function loadDetail(url) {
            if (!url) return;
            if (cache.has(url)) {
                setDetailText(cache.get(url));
                return;
            }
            
            // Cancel any in-flight request
            if (abortController) {
                abortController.abort();
            }
            abortController = new AbortController();
            
            if (detailContent) {
                detailContent.textContent = 'Loading...';
                detailContent.classList.add('text-muted');
            }
            fetch(url, { 
                headers: { 'X-Requested-With': 'fetch' },
                signal: abortController.signal
            })
                .then((res) => res.ok ? res.text() : Promise.reject(res.status))
                .then((html) => {
                    cache.set(url, html);
                    setDetailText(html);
                })
                .catch((err) => {
                    // Ignore abort errors
                    if (err.name === 'AbortError') return;
                    if (detailContent) {
                        detailContent.textContent = 'Unable to load details.';
                        detailContent.classList.add('text-muted');
                    }
                });
        }

        shell.addEventListener('click', (e) => {
            const target = e.target;
            if (!(target instanceof Element)) return;
            const item = target.closest('.md-item');
            const templateBtn = target.closest('[data-detail-template]');
            if (item && item.getAttribute('data-detail-url')) {
                e.preventDefault();
                loadDetail(item.getAttribute('data-detail-url'));
                return;
            }
            if (item && item.getAttribute('data-detail-html')) {
                e.preventDefault();
                setDetailText(item.getAttribute('data-detail-html'));
                return;
            }
            if (templateBtn) {
                const key = templateBtn.getAttribute('data-detail-template');
                if (!key) return;
                const template = document.getElementById('md-template-' + key);
                if (template) {
                    setDetailFromTemplate(template);
                }
            }
        });

        if (backBtn) {
            backBtn.addEventListener('click', () => showList());
        }

        if (isLiteMode()) {
            shell.classList.add('md-lite');
        }

        applyMode();
        mq.addEventListener('change', applyMode);
    }

    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('.md-shell').forEach(initShell);
    });
})();
