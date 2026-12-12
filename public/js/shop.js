window.showToast = function (msg) {
    var el = document.getElementById('glass-toast');
    if (!el) return;
    el.textContent = msg;
    el.classList.add('show');
    clearTimeout(window._toastTimer);
    window._toastTimer = setTimeout(function () {
        el.classList.remove('show');
    }, 2200);
};

window.copyText = function (text, successMsg) {
    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(text).then(function () {
            window.showToast(successMsg || 'Tersalin ✓');
        });
    } else {
        var ta = document.createElement('textarea');
        ta.value = text;
        ta.style.position = 'fixed';
        ta.style.opacity = '0';
        document.body.appendChild(ta);
        ta.select();
        try {
            document.execCommand('copy');
            window.showToast(successMsg || 'Tersalin ✓');
        } catch (e) {}
        document.body.removeChild(ta);
    }
};

document.addEventListener('DOMContentLoaded', function () {
    var cards = document.querySelectorAll('.grid .card');
    if (!cards.length) return;

    cards.forEach(function (card, idx) {
        card.classList.add('reveal-item');
        card.style.transitionDelay = Math.min(idx * 65, 450) + 'ms';
        requestAnimationFrame(function () {
            requestAnimationFrame(function () {
                card.classList.add('is-visible');
            });
        });
    });
});
