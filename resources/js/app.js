import './bootstrap';
import Alpine from 'alpinejs';

/**
 * Salin teks ke clipboard. navigator.clipboard hanya jalan di https/localhost,
 * jadi ada cadangan cara lama supaya tetap bisa dari HP lewat IP lokal.
 */
window.salinTeks = async function (teks) {
    try {
        if (navigator.clipboard && window.isSecureContext) {
            await navigator.clipboard.writeText(teks);
            return true;
        }
    } catch (e) { /* lanjut ke cara cadangan */ }
    const ta = document.createElement('textarea');
    ta.value = teks;
    ta.style.position = 'fixed';
    ta.style.opacity = '0';
    document.body.appendChild(ta);
    ta.select();
    let ok = false;
    try { ok = document.execCommand('copy'); } catch (e) { ok = false; }
    document.body.removeChild(ta);
    return ok;
};

window.Alpine = Alpine;
Alpine.start();
