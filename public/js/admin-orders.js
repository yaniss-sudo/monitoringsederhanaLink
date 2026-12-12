document.addEventListener('DOMContentLoaded', function () {
    var modal = document.getElementById('proof-modal');
    var modalImg = document.getElementById('proof-modal-img');
    var modalTitle = document.getElementById('proof-modal-title');
    var closeBtn = document.getElementById('proof-modal-close');

    function openProofModal(src, title) {
        if (!modal || !modalImg || !modalTitle) return;
        modalImg.src = src;
        modalTitle.textContent = 'Bukti Transfer: ' + title;
        modal.classList.add('open');
    }

    function closeProofModal() {
        if (!modal) return;
        modal.classList.remove('open');
    }

    // Delegasi klik untuk tombol "Lihat Bukti" & salin kode voucher
    document.addEventListener('click', function (e) {
        var proofBtn = e.target.closest('[data-proof-src]');
        if (proofBtn) {
            openProofModal(
                proofBtn.getAttribute('data-proof-src'),
                proofBtn.getAttribute('data-proof-title') || ''
            );
            return;
        }

        var copyVoucher = e.target.closest('[data-copy-voucher]');
        if (copyVoucher && typeof window.copyAdminText === 'function') {
            var code = copyVoucher.getAttribute('data-copy-voucher');
            window.copyAdminText(code, 'Voucher ' + code + ' tersalin ✓');
        }
    });

    if (closeBtn) {
        closeBtn.addEventListener('click', closeProofModal);
    }

    if (modal) {
        modal.addEventListener('click', function (e) {
            if (e.target === modal) closeProofModal();
        });
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') closeProofModal();
    });

    // Konfirmasi sebelum menolak pesanan
    document.addEventListener('submit', function (e) {
        var form = e.target.closest('form[data-confirm]');
        if (!form) return;
        var msg = form.getAttribute('data-confirm');
        if (msg && !window.confirm(msg)) {
            e.preventDefault();
        }
    });
});
