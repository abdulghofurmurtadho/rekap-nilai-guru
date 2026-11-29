// Vanilla JS ringan untuk drawer sidebar mobile (tanpa library eksternal & tanpa animasi berat)
document.addEventListener('DOMContentLoaded', () => {
    const openBtn = document.getElementById('sidebar-open-btn');
    const closeBtn = document.getElementById('sidebar-close-btn');
    const sidebar = document.getElementById('app-sidebar');
    const backdrop = document.getElementById('sidebar-backdrop');

    if (!sidebar) {
        return;
    }

    const openSidebar = () => {
        sidebar.classList.remove('-translate-x-full');
        if (backdrop) {
            backdrop.classList.remove('hidden');
        }
        if (openBtn) {
            openBtn.setAttribute('aria-expanded', 'true');
        }
    };

    const closeSidebar = () => {
        sidebar.classList.add('-translate-x-full');
        if (backdrop) {
            backdrop.classList.add('hidden');
        }
        if (openBtn) {
            openBtn.setAttribute('aria-expanded', 'false');
        }
    };

    if (openBtn) {
        openBtn.addEventListener('click', openSidebar);
    }

    if (closeBtn) {
        closeBtn.addEventListener('click', closeSidebar);
    }

    if (backdrop) {
        backdrop.addEventListener('click', closeSidebar);
    }

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeSidebar();
        }
    });
});

// Konfirmasi aman (tanpa inline JS): form dengan atribut data-confirm="pesan"
document.addEventListener('submit', (event) => {
    const form = event.target;
    if (form instanceof HTMLFormElement && form.dataset.confirm) {
        if (!window.confirm(form.dataset.confirm)) {
            event.preventDefault();
        }
    }
});

// Salin teks 1-klik (tanpa inline JS): tombol dengan atribut data-copy-text="..."
document.addEventListener('click', async (event) => {
    const btn = event.target instanceof Element ? event.target.closest('[data-copy-text]') : null;
    if (!(btn instanceof HTMLElement)) {
        return;
    }

    const text = btn.dataset.copyText || '';
    if (!text) {
        return;
    }

    let copied = false;
    if (navigator.clipboard && window.isSecureContext) {
        try {
            await navigator.clipboard.writeText(text);
            copied = true;
        } catch (_) {
            copied = false;
        }
    }

    if (!copied) {
        const ta = document.createElement('textarea');
        ta.value = text;
        ta.style.position = 'fixed';
        ta.style.opacity = '0';
        document.body.appendChild(ta);
        ta.select();
        try {
            copied = document.execCommand('copy');
        } catch (_) {
            copied = false;
        }
        document.body.removeChild(ta);
    }

    if (copied) {
        const original = btn.dataset.originalLabel || btn.textContent;
        btn.dataset.originalLabel = original;
        btn.textContent = 'Tersalin!';
        setTimeout(() => {
            btn.textContent = original;
        }, 1500);
    }
});

// Auto-submit filter (tanpa inline JS): elemen <select data-autosubmit> mengirim form induknya saat berubah
document.addEventListener('change', (event) => {
    const el = event.target;
    if (el instanceof HTMLSelectElement && el.hasAttribute('data-autosubmit') && el.form) {
        el.form.submit();
    }
});

// Toggle tampilkan / sembunyikan kata sandi (tanpa inline JS): tombol dengan atribut data-toggle-password
document.addEventListener('click', (event) => {
    const btn = event.target instanceof Element ? event.target.closest('[data-toggle-password]') : null;
    if (!(btn instanceof HTMLElement)) {
        return;
    }

    const targetId = btn.dataset.togglePassword;
    const wrapper = btn.closest('.relative');
    const input = targetId
        ? document.getElementById(targetId)
        : (wrapper ? wrapper.querySelector('input') : null);

    if (!(input instanceof HTMLInputElement)) {
        return;
    }

    const isHidden = input.type === 'password';
    input.type = isHidden ? 'text' : 'password';

    btn.setAttribute('aria-label', isHidden ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
    btn.setAttribute('aria-pressed', isHidden ? 'true' : 'false');

    const eyeOpen = btn.querySelector('.icon-eye-open');
    const eyeOff = btn.querySelector('.icon-eye-off');
    if (eyeOpen && eyeOff) {
        eyeOpen.classList.toggle('hidden', isHidden);
        eyeOff.classList.toggle('hidden', !isHidden);
    }
});
