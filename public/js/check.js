document.addEventListener('DOMContentLoaded', function () {
    var root = document.getElementById('check-root');
    var input = document.getElementById('code');
    var form = document.getElementById('check-form');
    var historyWrap = document.getElementById('ck-history');
    var submitBtn = document.getElementById('check-submit-btn');

    if (!input || !form) return;

    // Otomatis kapital & hapus spasi saat mengetik
    input.addEventListener('input', function () {
        var pos = input.selectionStart;
        input.value = input.value.toUpperCase().replace(/\s+/g, '');
        if (typeof pos === 'number') {
            input.setSelectionRange(pos, pos);
        }
    });

    // Simpan riwayat 3 kode terakhir di localStorage
    function getHistory() {
        try {
            return JSON.parse(localStorage.getItem('wids_checked_codes') || '[]');
        } catch (e) {
            return [];
        }
    }

    function saveHistory(code) {
        if (!code) return;
        var list = getHistory().filter(function (c) { return c !== code; });
        list.unshift(code);
        try {
            localStorage.setItem('wids_checked_codes', JSON.stringify(list.slice(0, 3)));
        } catch (e) {}
    }

    var resultCode = root ? root.getAttribute('data-result-code') : '';
    if (resultCode) {
        saveHistory(resultCode);
    }

    form.addEventListener('submit', function () {
        saveHistory(input.value.trim());
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="ck-spin" aria-hidden="true"></span><span>Memeriksa voucher...</span>';
        }
    });

    var recent = getHistory();
    if (recent.length && historyWrap) {
        historyWrap.classList.add('is-shown');
        var label = document.createElement('span');
        label.className = 'muted ck-history-label';
        label.textContent = 'Terakhir:';
        historyWrap.appendChild(label);

        recent.forEach(function (c) {
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'ck-chip';
            btn.textContent = c;
            btn.addEventListener('click', function () {
                input.value = c;
                form.submit();
            });
            historyWrap.appendChild(btn);
        });
    }

    // Hitung mundur detik langsung untuk voucher aktif
    var clock = document.getElementById('live-remaining');
    if (clock) {
        var sec = parseInt(clock.getAttribute('data-seconds'), 10);
        function renderClock() {
            if (isNaN(sec) || sec <= 0) {
                clock.textContent = '00:00:00 (Habis)';
                return;
            }
            var h = Math.floor(sec / 3600);
            var m = Math.floor((sec % 3600) / 60);
            var s = sec % 60;
            clock.textContent =
                String(h).padStart(2, '0') + ':' +
                String(m).padStart(2, '0') + ':' +
                String(s).padStart(2, '0');
            sec--;
        }
        renderClock();
        setInterval(renderClock, 1000);
    }
});
