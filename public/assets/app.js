/* Deftera ortak JS */
(function () {
    'use strict';

    // Tema (açık/koyu)
    const toggle = document.getElementById('themeToggle');
    if (toggle) {
        const setIcon = () => toggle.innerHTML = document.documentElement.dataset.bsTheme === 'dark' ? '<i class="bi bi-sun"></i>' : '<i class="bi bi-moon-stars"></i>';
        setIcon();
        toggle.addEventListener('click', () => {
            const next = document.documentElement.dataset.bsTheme === 'dark' ? 'light' : 'dark';
            document.documentElement.dataset.bsTheme = next;
            localStorage.setItem('mp-theme', next);
            setIcon();
        });
    }

    // Onay isteyen formlar: <form data-confirm="Emin misiniz?">
    document.addEventListener('submit', (e) => {
        const form = e.target;
        const msg = form.dataset.confirm || (e.submitter && e.submitter.dataset.confirm);
        if (msg && !window.confirm(msg)) {
            e.preventDefault();
            return;
        }
        // Çift gönderimi engelle
        if (form.dataset.noLock === undefined) {
            setTimeout(() => form.querySelectorAll('button[type=submit], button:not([type])').forEach(b => b.disabled = true), 0);
        }
    });

    // Satıra tıklayınca detay: <tr data-href="...">
    document.addEventListener('click', (e) => {
        const tr = e.target.closest('tr[data-href]');
        if (tr && !e.target.closest('a,button,input,form,label,select')) {
            window.location = tr.dataset.href;
        }
    });

    // Bootstrap tooltip
    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(el => new bootstrap.Tooltip(el));
})();

/** Türkçe sayı biçimlendirme */
window.fmt = function (n, d = 2) {
    return Number(n || 0).toLocaleString('tr-TR', { minimumFractionDigits: d, maximumFractionDigits: d });
};
/** "1.234,56" -> 1234.56 */
window.parseNum = function (v) {
    if (typeof v === 'number') return v;
    v = String(v || '').trim().replace(/\s|₺/g, '');
    if (v.includes(',') && v.includes('.')) v = v.replace(/\./g, '');
    else if (/^-?\d{1,3}(\.\d{3})+$/.test(v)) v = v.replace(/\./g, '');
    v = v.replace(',', '.');
    const n = parseFloat(v);
    return isNaN(n) ? 0 : n;
};
window.round2 = n => Math.round((n + Number.EPSILON) * 100) / 100;

// Geri tuşuyla dönülen sayfada kilitli butonları aç
window.addEventListener('pageshow', () => document.querySelectorAll('button[disabled]:not([data-keep-disabled])').forEach(b => b.disabled = false));
