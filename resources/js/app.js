// Pre-paint sinkronisasi status sidebar (w-64 / w-20) & tema (light / dark) dari localStorage tanpa inline JS
(() => {
    try {
        const root = document.documentElement;
        const savedSidebar = window.localStorage.getItem('rn_sidebar_collapsed');
        root.dataset.sidebar = savedSidebar === '1' ? 'collapsed' : 'expanded';

        const savedTheme = window.localStorage.getItem('rn_theme');
        const activeTheme = savedTheme === 'dark' ? 'dark' : 'light';
        root.dataset.theme = activeTheme;
        root.classList.toggle('dark', activeTheme === 'dark');
    } catch (_) {
        document.documentElement.dataset.sidebar = 'expanded';
        document.documentElement.dataset.theme = 'light';
    }
})();

// Interaksi Modern Collapsible Sidebar, Mobile Slide-Over Drawer, Floating Tooltip, & Light/Dark Mode
document.addEventListener('DOMContentLoaded', () => {
    const root = document.documentElement;
    const sidebar = document.getElementById('app-sidebar');
    const openBtn = document.getElementById('sidebar-open-btn');
    const closeBtn = document.getElementById('sidebar-close-btn');
    const backdrop = document.getElementById('sidebar-backdrop');
    const collapseBtn = document.getElementById('sidebar-collapse-btn');
    const tooltipEl = document.getElementById('sidebar-rail-tooltip');

    const syncThemeButtons = () => {
        const isDark = root.dataset.theme === 'dark';
        document.querySelectorAll('[data-theme-toggle]').forEach((btn) => {
            btn.setAttribute('aria-checked', isDark ? 'true' : 'false');
            btn.setAttribute(
                'aria-label',
                isDark ? 'Mode Gelap aktif — beralih ke Mode Terang' : 'Mode Terang aktif — beralih ke Mode Gelap'
            );
            const thumb = btn.querySelector('.theme-switch-thumb');
            if (thumb) {
                thumb.classList.toggle('translate-x-7', isDark);
                thumb.classList.toggle('translate-x-0', !isDark);
            }
        });
    };

    const syncCollapseButton = () => {
        if (!collapseBtn) {
            return;
        }
        const isCollapsed = root.dataset.sidebar === 'collapsed';
        collapseBtn.setAttribute('aria-expanded', isCollapsed ? 'false' : 'true');
        collapseBtn.setAttribute(
            'aria-label',
            isCollapsed ? 'Perlebar sidebar navigasi' : 'Lipat sidebar navigasi'
        );
        collapseBtn.setAttribute(
            'title',
            isCollapsed ? 'Perlebar sidebar (»)' : 'Lipat sidebar («)'
        );
    };

    syncThemeButtons();
    syncCollapseButton();

    // Toggle Tema Terang / Gelap
    document.addEventListener('click', (event) => {
        const btn = event.target instanceof Element ? event.target.closest('[data-theme-toggle]') : null;
        if (!(btn instanceof HTMLElement)) {
            return;
        }

        const nextTheme = root.dataset.theme === 'dark' ? 'light' : 'dark';
        root.dataset.theme = nextTheme;
        root.classList.toggle('dark', nextTheme === 'dark');

        try {
            window.localStorage.setItem('rn_theme', nextTheme);
        } catch (_) {
            // Ignore storage errors
        }

        syncThemeButtons();
    });

    if (!sidebar) {
        return;
    }

    const hideTooltip = () => {
        if (tooltipEl) {
            tooltipEl.classList.add('hidden');
            tooltipEl.textContent = '';
        }
    };

    // Toggle Lipat / Buka Sidebar Desktop (w-64 <-> w-20)
    if (collapseBtn) {
        collapseBtn.addEventListener('click', () => {
            const nextCollapsed = root.dataset.sidebar !== 'collapsed';
            root.dataset.sidebar = nextCollapsed ? 'collapsed' : 'expanded';
            try {
                window.localStorage.setItem('rn_sidebar_collapsed', nextCollapsed ? '1' : '0');
            } catch (_) {
                // Ignore storage errors
            }
            hideTooltip();
            syncCollapseButton();
        });
    }

    // Mobile Slide-Over Drawer (< lg)
    const openMobileSidebar = () => {
        sidebar.classList.remove('-translate-x-full');
        if (backdrop) {
            backdrop.classList.remove('hidden');
        }
        if (openBtn) {
            openBtn.setAttribute('aria-expanded', 'true');
        }
        document.body.classList.add('overflow-hidden', 'lg:overflow-auto');
    };

    const closeMobileSidebar = () => {
        sidebar.classList.add('-translate-x-full');
        if (backdrop) {
            backdrop.classList.add('hidden');
        }
        if (openBtn) {
            openBtn.setAttribute('aria-expanded', 'false');
        }
        document.body.classList.remove('overflow-hidden', 'lg:overflow-auto');
    };

    if (openBtn) {
        openBtn.addEventListener('click', openMobileSidebar);
    }

    if (closeBtn) {
        closeBtn.addEventListener('click', closeMobileSidebar);
    }

    if (backdrop) {
        backdrop.addEventListener('click', closeMobileSidebar);
    }

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeMobileSidebar();
            hideTooltip();
        }
    });

    // Tooltip mengambang ramah guru saat mode Icon Rail (w-20) di layar Desktop (>= 1024px)
    if (tooltipEl) {
        const showTooltipFor = (target) => {
            if (root.dataset.sidebar !== 'collapsed' || window.innerWidth < 1024) {
                hideTooltip();
                return;
            }

            const label = target.dataset.sidebarTooltip || '';
            if (!label) {
                return;
            }

            const rect = target.getBoundingClientRect();
            tooltipEl.textContent = label;
            tooltipEl.classList.remove('hidden');

            const top = Math.round(rect.top + rect.height / 2);
            const left = Math.round(rect.right + 12);
            tooltipEl.style.top = `${top}px`;
            tooltipEl.style.left = `${left}px`;
        };

        sidebar.querySelectorAll('[data-sidebar-tooltip]').forEach((item) => {
            if (!(item instanceof HTMLElement)) {
                return;
            }
            item.addEventListener('mouseenter', () => showTooltipFor(item));
            item.addEventListener('mouseleave', hideTooltip);
            item.addEventListener('focus', () => showTooltipFor(item));
            item.addEventListener('blur', hideTooltip);
        });

        const navScroll = sidebar.querySelector('.sidebar-nav-container');
        if (navScroll) {
            navScroll.addEventListener('scroll', hideTooltip, { passive: true });
        }
        window.addEventListener('resize', hideTooltip, { passive: true });
    }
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
        return;
    }

    // Custom File Picker berbahasa Indonesia (tanpa inline JS): tampilkan nama file terpilih dengan aman (.textContent)
    if (el instanceof HTMLInputElement && el.type === 'file' && el.hasAttribute('data-file-input')) {
        const wrapper = el.closest('[data-file-picker]');
        const nameEl = wrapper ? wrapper.querySelector('[data-file-name]') : null;
        if (!(nameEl instanceof HTMLElement)) {
            return;
        }

        const emptyText = nameEl.dataset.emptyText || 'Belum ada file dipilih';
        const selectedFile = el.files && el.files.length > 0 ? el.files[0] : null;

        if (selectedFile) {
            nameEl.textContent = selectedFile.name;
            nameEl.classList.remove('text-slate-500', 'dark:text-slate-400', 'italic');
            nameEl.classList.add('text-on-surface', 'font-medium');
        } else {
            nameEl.textContent = emptyText;
            nameEl.classList.remove('text-on-surface', 'font-medium');
            nameEl.classList.add('text-slate-500', 'dark:text-slate-400', 'italic');
        }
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

// Acak kata sandi otomatis (tanpa inline JS): tombol dengan atribut data-generate-password="inputId"
document.addEventListener('click', (event) => {
    const btn = event.target instanceof Element ? event.target.closest('[data-generate-password]') : null;
    if (!(btn instanceof HTMLElement)) {
        return;
    }

    const targetId = btn.dataset.generatePassword;
    const input = targetId ? document.getElementById(targetId) : null;
    if (!(input instanceof HTMLInputElement)) {
        return;
    }

    const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789';
    const length = 10;
    let password = '';

    if (window.crypto && window.crypto.getRandomValues) {
        const randomValues = new Uint32Array(length);
        window.crypto.getRandomValues(randomValues);
        for (let i = 0; i < length; i++) {
            password += chars[randomValues[i] % chars.length];
        }
    } else {
        for (let i = 0; i < length; i++) {
            password += chars[Math.floor(Math.random() * chars.length)];
        }
    }

    input.value = password;
    input.type = 'text';
    input.focus();

    const wrapper = input.closest('.relative');
    const toggleBtn = wrapper ? wrapper.querySelector('[data-toggle-password]') : null;
    if (toggleBtn instanceof HTMLElement) {
        toggleBtn.setAttribute('aria-label', 'Sembunyikan kata sandi');
        toggleBtn.setAttribute('aria-pressed', 'true');
        const eyeOpen = toggleBtn.querySelector('.icon-eye-open');
        const eyeOff = toggleBtn.querySelector('.icon-eye-off');
        if (eyeOpen && eyeOff) {
            eyeOpen.classList.add('hidden');
            eyeOff.classList.remove('hidden');
        }
    }
});

// Cetak halaman (tanpa inline onclick): tombol dengan atribut data-print-page
document.addEventListener('click', (event) => {
    const btn = event.target instanceof Element ? event.target.closest('[data-print-page]') : null;
    if (btn instanceof HTMLElement) {
        window.print();
    }
});

// Proteksi Anti-bfcache Pasca-Logout: paksa validasi ulang ke server bila halaman terautentikasi dimuat dari Back-Forward Cache
window.addEventListener('pageshow', (event) => {
    if (!document.body || document.body.dataset.auth !== 'true') {
        return;
    }

    let restoredFromBfcache = Boolean(event.persisted);
    if (!restoredFromBfcache && window.performance && typeof window.performance.getEntriesByType === 'function') {
        const navEntries = window.performance.getEntriesByType('navigation');
        if (navEntries && navEntries.length > 0 && navEntries[0].type === 'back_forward') {
            restoredFromBfcache = true;
        }
    }

    if (restoredFromBfcache) {
        document.body.style.visibility = 'hidden';
        window.location.reload();
    }
});
