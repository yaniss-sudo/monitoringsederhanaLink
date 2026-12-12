document.addEventListener('DOMContentLoaded', function () {
    var root = document.getElementById('order-root');

    // Tombol salin teks & tautan
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-copy]');
        if (!btn) return;
        var text = btn.getAttribute('data-copy');
        if (text === '__URL__') {
            text = window.location.href;
        }
        var msg = btn.getAttribute('data-copy-msg') || 'Tersalin ✓';
        if (typeof window.copyText === 'function') {
            window.copyText(text, msg);
        }
    });

    // Hitung mundur 20 detik
    var refreshSec = document.getElementById('refresh-sec');
    if (refreshSec) {
        var sec = 20;
        setInterval(function () {
            if (sec > 1) {
                sec--;
                refreshSec.textContent = sec;
            }
        }, 1000);
    }

    // Fast polling setiap 3 detik saat menunggu pembayaran / penerbitan voucher
    if (root && root.getAttribute('data-waiting') === '1') {
        var statusUrl = root.getAttribute('data-status-url');
        var initialStatus = root.getAttribute('data-initial-status');
        if (statusUrl) {
            setInterval(async function () {
                try {
                    var res = await fetch(statusUrl, { headers: { 'Accept': 'application/json' } });
                    if (!res.ok) return;
                    var data = await res.json();
                    if (data.status !== initialStatus || data.voucher_code) {
                        window.location.reload();
                    }
                } catch (e) {}
            }, 3000);
        }
    }

    // Pratinjau foto bukti & cegah double-submit saat OCR memproses
    var proofInput = document.getElementById('proof-input');
    var previewWrap = document.getElementById('proof-preview-wrap');
    var previewImg = document.getElementById('proof-preview-img');
    var uploadForm = document.getElementById('proof-upload-form');
    var submitBtn = document.getElementById('proof-submit-btn');

    if (proofInput && previewWrap && previewImg) {
        proofInput.addEventListener('change', function () {
            var file = this.files && this.files[0];
            if (!file) {
                previewWrap.classList.remove('is-shown');
                return;
            }
            previewImg.src = URL.createObjectURL(file);
            previewWrap.classList.add('is-shown');
        });
    }

    if (uploadForm && submitBtn) {
        uploadForm.addEventListener('submit', function () {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="os-spin" aria-hidden="true"></span><span>Memindai & memverifikasi bukti...</span>';
        });
    }

    // Modal zoom QRIS
    var qrisTrigger = document.getElementById('qris-trigger');
    var qrisModal = document.getElementById('qris-modal');
    if (qrisTrigger && qrisModal) {
        qrisTrigger.addEventListener('click', function () {
            qrisModal.classList.add('open');
        });
        qrisModal.addEventListener('click', function () {
            qrisModal.classList.remove('open');
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                qrisModal.classList.remove('open');
            }
        });
    }
});
