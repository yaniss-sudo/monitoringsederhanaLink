document.addEventListener('DOMContentLoaded', function () {
    // Animasi masuk bertahap untuk kartu langkah penggunaan
    var stepCards = document.querySelectorAll('.lp-steps .card');
    stepCards.forEach(function (card, idx) {
        card.classList.add('reveal-item');
        card.style.transitionDelay = (idx * 75) + 'ms';
        requestAnimationFrame(function () {
            requestAnimationFrame(function () {
                card.classList.add('is-visible');
            });
        });
    });

    // Filter paket instan
    var input = document.getElementById('pkg-filter');
    var pkgCards = document.querySelectorAll('.lp-pkg-card');
    var empty = document.getElementById('pkg-empty');

    if (input && pkgCards.length) {
        input.addEventListener('input', function () {
            var q = input.value.trim().toLowerCase();
            var visible = 0;
            pkgCards.forEach(function (card) {
                var match = card.getAttribute('data-search').indexOf(q) !== -1;
                card.classList.toggle('hidden', !match);
                if (match) visible++;
            });
            if (empty) {
                empty.style.display = visible === 0 ? 'block' : 'none';
            }
        });
    }

    // Auto-close item FAQ lain saat salah satu dibuka
    var faqItems = document.querySelectorAll('#faq-list details');
    faqItems.forEach(function (el) {
        el.addEventListener('toggle', function () {
            if (!el.open) return;
            faqItems.forEach(function (other) {
                if (other !== el) other.removeAttribute('open');
            });
        });
    });
});
