import Alpine from 'alpinejs';

window.Alpine = Alpine;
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
