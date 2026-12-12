document.addEventListener('DOMContentLoaded', function () {
    var form = document.getElementById('order-form');
    var nameInput = document.getElementById('customer_name');
    var phoneInput = document.getElementById('customer_phone');
    var phoneHint = document.getElementById('phone-hint');
    var submitBtn = document.getElementById('submit-btn');
    var banner = document.getElementById('autofill-banner');
    var autofillBtn = document.getElementById('autofill-btn');

    if (!form || !nameInput || !phoneInput) return;

    var defaultHint = 'Dipakai admin bila perlu menghubungi kamu soal pesanan ini.';

    // Tawarkan autofill jika ada riwayat di browser
    try {
        var saved = JSON.parse(localStorage.getItem('wids_customer') || 'null');
        if (saved && saved.name && saved.phone && !nameInput.value && !phoneInput.value && banner && autofillBtn) {
            banner.classList.add('is-shown');
            autofillBtn.addEventListener('click', function () {
                nameInput.value = saved.name;
                phoneInput.value = saved.phone;
                phoneInput.dispatchEvent(new Event('input'));
                banner.classList.remove('is-shown');
                if (typeof window.showToast === 'function') {
                    window.showToast('Data pelanggan terisi ✓');
                }
            });
        }
    } catch (e) {}

    // Pratinjau format nomor WhatsApp
    function updatePhoneHint() {
        if (!phoneHint) return;
        var digits = phoneInput.value.replace(/\D/g, '');
        if (!digits) {
            phoneHint.textContent = defaultHint;
            phoneHint.classList.remove('is-formatted');
            return;
        }
        if (digits.startsWith('0')) {
            digits = '62' + digits.slice(1);
        }
        phoneHint.textContent = 'Format WhatsApp: +' + digits;
        phoneHint.classList.add('is-formatted');
    }

    phoneInput.addEventListener('input', updatePhoneHint);
    if (phoneInput.value) updatePhoneHint();

    // Simpan data & cegah double-submit
    form.addEventListener('submit', function () {
        try {
            localStorage.setItem('wids_customer', JSON.stringify({
                name: nameInput.value.trim(),
                phone: phoneInput.value.trim()
            }));
        } catch (e) {}

        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="oc-spin" aria-hidden="true"></span><span>Membuat pesanan...</span>';
        }
    });
});
