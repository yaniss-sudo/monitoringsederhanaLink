/* AXEN — gerak halus lintas halaman: muncul saat scroll + kemiringan kartu mengikuti kursor.
   Semuanya opsional: kalau JS gagal, halaman tetap tampil normal. */
(function () {
    'use strict';
    var reduce = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
    var fine = window.matchMedia && matchMedia('(hover: hover) and (pointer: fine)').matches;

    /* 1) Muncul saat masuk layar (hanya elemen di bawah lipatan yang disembunyikan dulu) */
    function setupReveal() {
        if (reduce || !('IntersectionObserver' in window)) return;
        var sel = [
            '.lp-section > h2', '.lp-section-head', '.lp-steps > li', '.lp-pkg-card', '.lp-faq', '.lp-help',
            '.oc-wrap > *', '.ck-wrap > *', '.os-wrap > *', '.admin-main .page-header', '.admin-main .card'
        ].join(',');
        var vh = window.innerHeight;
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (e) {
                if (!e.isIntersecting) return;
                e.target.classList.add('is-in');
                io.unobserve(e.target);
            });
        }, { threshold: 0.12, rootMargin: '0px 0px -6% 0px' });

        var groups = new Map();
        document.querySelectorAll(sel).forEach(function (el) {
            var r = el.getBoundingClientRect();
            if (r.top < vh * 0.92) return;                   // sudah terlihat: biarkan
            var p = el.parentElement, n = groups.get(p) || 0;
            groups.set(p, n + 1);
            el.setAttribute('data-rv', '');
            el.style.setProperty('--rv-d', Math.min(n, 5) * 0.07 + 's');
            io.observe(el);
        });
    }

    /* 2) Kartu interaktif miring 3D mengikuti kursor (hanya mouse/trackpad) */
    function setupTilt() {
        if (reduce || !fine) return;
        var MAX = 5; // derajat
        document.querySelectorAll('.card.interactive').forEach(function (card) {
            var raf = 0;
            card.addEventListener('pointermove', function (e) {
                if (raf) return;
                raf = requestAnimationFrame(function () {
                    raf = 0;
                    var r = card.getBoundingClientRect();
                    var x = (e.clientX - r.left) / r.width - 0.5;
                    var y = (e.clientY - r.top) / r.height - 0.5;
                    card.style.setProperty('--ry', (x * MAX * 2).toFixed(2) + 'deg');
                    card.style.setProperty('--rx', (-y * MAX * 2).toFixed(2) + 'deg');
                });
            });
            card.addEventListener('pointerleave', function () {
                card.style.setProperty('--rx', '0deg');
                card.style.setProperty('--ry', '0deg');
            });
        });
    }

    function init() { setupReveal(); setupTilt(); }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
})();
