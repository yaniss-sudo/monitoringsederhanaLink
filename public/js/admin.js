window.showAdminToast = function (msg) {
    var el = document.getElementById('adm-toast');
    if (!el) return;
    el.textContent = msg;
    el.classList.add('show');
    clearTimeout(window._admToastTimer);
    window._admToastTimer = setTimeout(function () {
        el.classList.remove('show');
    }, 2200);
};

window.copyAdminText = function (text, successMsg) {
    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(text).then(function () {
            window.showAdminToast(successMsg || 'Tersalin ✓');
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
            window.showAdminToast(successMsg || 'Tersalin ✓');
        } catch (e) {}
        document.body.removeChild(ta);
    }
};
