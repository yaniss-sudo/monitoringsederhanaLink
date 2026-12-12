document.addEventListener('DOMContentLoaded', function () {
    function formatDuration(mins) {
        var m = parseInt(mins, 10);
        if (isNaN(m) || m <= 0) return '';
        if (m < 60) return m + ' menit';
        var days = Math.floor(m / 1440);
        var remH = Math.floor((m % 1440) / 60);
        var remM = m % 60;
        var parts = [];
        if (days > 0) parts.push(days + ' hari');
        if (remH > 0) parts.push(remH + ' jam');
        if (remM > 0) parts.push(remM + ' mnt');
        return parts.join(' ');
    }

    // Pratinjau otomatis konversi menit -> jam/hari pada setiap input durasi
    var durInputs = document.querySelectorAll('input[name="duration_minutes"]');
    durInputs.forEach(function (input) {
        var wrapper = input.parentElement;
        var label = wrapper ? wrapper.querySelector('label') : null;
        if (!label) return;

        var hint = document.createElement('span');
        hint.className = 'ap-dur-preview';
        label.appendChild(hint);

        function sync() {
            var text = formatDuration(input.value);
            hint.textContent = text ? '(' + text + ')' : '';
        }

        input.addEventListener('input', sync);
        sync();
    });

    // Konfirmasi sebelum menghapus paket
    document.addEventListener('submit', function (e) {
        var form = e.target.closest('form[data-confirm]');
        if (form) {
            var msg = form.getAttribute('data-confirm');
            if (msg && !window.confirm(msg)) {
                e.preventDefault();
                return;
            }
        }

        // Cegah double-submit pada form tambah / simpan paket
        var targetForm = e.target;
        if (targetForm.matches('[data-loading-form]')) {
            var btn = targetForm.querySelector('button[type="submit"]') ||
                      document.querySelector('button[form="' + targetForm.id + '"]');
            if (btn && !btn.disabled) {
                btn.disabled = true;
                btn.innerHTML = '<span class="ap-spin" aria-hidden="true"></span><span>Menyimpan...</span>';
            }
        }
    });
});
