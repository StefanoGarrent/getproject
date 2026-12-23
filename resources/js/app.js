import Alpine from 'alpinejs';

window.Alpine = Alpine;

/** Isi formulir project dari berkas penawaran. Isian yang sudah diketik sendiri tidak ditimpa. */
Alpine.data('offerReader', (url) => ({
    message: '',
    failed: false,
    filled: {},
    turn: 0,

    async read(input) {
        const file = input.files[0];
        const turn = ++this.turn;
        this.failed = false;
        this.message = file ? 'Membaca berkas...' : '';
        if (!file) return;

        if (file.size > 10 * 1024 * 1024) {
            input.value = '';
            return this.fail('Berkas penawaran paling besar 10 MB.');
        }

        const form = input.closest('form');
        const body = new FormData();
        body.append('offer', file);
        body.append('_token', form.querySelector('[name=_token]').value);

        let data;
        try {
            const response = await fetch(url, { method: 'POST', body, headers: { Accept: 'application/json' } });
            data = await response.json();
            if (turn !== this.turn) return;
            if (!response.ok) {
                return this.fail(`${data.message} Isi formulir secara manual.`);
            }
        } catch {
            return turn === this.turn && this.fail('Berkas gagal dibaca. Isi formulir secara manual.');
        }

        let found = 0;
        for (const [name, value] of Object.entries(data)) {
            if (value === null || value === '') continue;
            found++;
            const field = form.elements[name];
            if (field.value === '' || field.value === '0' || field.value === this.filled[name]) {
                field.value = this.filled[name] = String(value);
                field.dispatchEvent(new Event('input', { bubbles: true }));
            }
        }
        if (!found) return this.fail('Isi berkas tidak terbaca, mungkin hasil scan. Isi formulir secara manual.');
        this.message = `${found} isian terbaca dari berkas. Periksa kembali sebelum menyimpan.`;
    },

    fail(message) {
        this.failed = true;
        this.message = message;
    },
}));

Alpine.start();

// Cegah catatan ganda karena tombol simpan ditekan dua kali.
document.addEventListener('submit', (event) => {
    if (event.defaultPrevented) return;
    const form = event.target;
    if (form.dataset.sent) {
        event.preventDefault();
        return;
    }
    form.dataset.sent = '1';
});

// Tombol kembali browser dapat menampilkan halaman lama; izinkan formulir dikirim lagi.
window.addEventListener('pageshow', () => {
    document.querySelectorAll('form[data-sent]').forEach((form) => delete form.dataset.sent);
});
