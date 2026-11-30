/* Modal edit bersama: satu modal diisi dari data-record tombol yang diklik. */
(function () {
    function fill(form, record) {
        Object.entries(record).forEach(([name, value]) => {
            const field = form.elements[name];
            if (!field || name.startsWith('_') || field.type === 'password') return;
            const text = value === null || value === undefined ? '' : String(value);
            // Nilai lama yang tidak ada di daftar pilihan tetap ditampilkan.
            if (field.tagName === 'SELECT' && text && ![...field.options].some(o => o.value === text)) {
                field.add(new Option(text, text));
            }
            field.value = text;
            field.dispatchEvent(new Event('change', { bubbles: true }));
        });
    }

    document.querySelectorAll('[data-record]').forEach(button => {
        button.addEventListener('click', () => {
            const modal = document.querySelector(button.dataset.bsTarget);
            const form = modal.querySelector('form');
            form.reset();
            form.action = button.dataset.action;
            if (form.elements._action) form.elements._action.value = button.dataset.action;
            fill(form, JSON.parse(button.dataset.record));
        });
    });

    // Validasi gagal: buka kembali modal dengan isian terakhir.
    const oldInput = window.calistaOld || {};
    if (oldInput._modal) {
        const modal = document.getElementById(oldInput._modal);
        if (modal) {
            const form = modal.querySelector('form');
            // Hanya terima alamat di situs ini sendiri.
            if (oldInput._action) {
                const url = new URL(oldInput._action, location.href);
                if (url.origin === location.origin) {
                    form.action = url.href;
                    form.elements._action.value = url.href;
                }
            }
            fill(form, oldInput);
            bootstrap.Modal.getOrCreateInstance(modal).show();
        }
    }

    // Cegah kirim ganda.
    document.querySelectorAll('form[method="POST"], form[method="post"]').forEach(form => {
        form.addEventListener('submit', event => {
            if (event.defaultPrevented) return;
            if (form.dataset.sent) { event.preventDefault(); return; }
            form.dataset.sent = '1';
        });
    });
    window.addEventListener('pageshow', () => document.querySelectorAll('form').forEach(f => delete f.dataset.sent));
})();
