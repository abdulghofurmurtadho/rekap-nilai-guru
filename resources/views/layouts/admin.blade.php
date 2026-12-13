<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Manajemen Akun Guru') — Panel Admin RekapNilai</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png?v=2') }}">
    <link rel="shortcut icon" type="image/png" href="{{ asset('images/logo.png?v=2') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@600;700&family=Inter:wght@400;500;600&family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,400,0..1,0&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body data-auth="true" class="min-h-screen bg-surface text-on-surface antialiased">
    @php
        $currentUser = Auth::user();
        $initials = collect(explode(' ', trim($currentUser->name ?? 'A')))
            ->filter()
            ->take(2)
            ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
            ->implode('');

        $rawAvatar = (string) ($currentUser->avatar ?? '');
        $hasSafeAvatar = $rawAvatar !== ''
            && str_starts_with($rawAvatar, 'https://')
            && filter_var($rawAvatar, FILTER_VALIDATE_URL) !== false;

        $navBase = 'sidebar-nav-item group flex items-center gap-3 px-3 py-2.5 text-sm rounded-xl transition-all duration-150';
        $navActive = $navBase.' sidebar-nav-item-active';
        $navIdle = $navBase.' text-on-surface-variant hover:bg-surface-container-low hover:text-on-surface font-medium';
    @endphp

    {{-- Backdrop gelap untuk slide-over drawer pada layar mobile (< lg) --}}
    <div id="sidebar-backdrop"
         class="no-print hidden fixed inset-0 z-30 bg-slate-950/55 backdrop-blur-[1px] lg:hidden transition-opacity duration-200"
         aria-hidden="true"></div>

    {{-- Floating Tooltip untuk Mode Terlipat (w-20 Icon Rail Desktop) --}}
    <div id="sidebar-rail-tooltip"
         role="tooltip"
         class="no-print hidden fixed z-50 -translate-y-1/2 pointer-events-none px-2.5 py-1.5 rounded-lg bg-slate-900 text-white dark:bg-slate-100 dark:text-slate-900 text-xs font-semibold shadow-lg whitespace-nowrap"></div>

    {{-- Modern Collapsible Sidebar Panel Admin (w-64 terbuka <-> w-20 icon rail terlipat) --}}
    <aside id="app-sidebar"
           aria-label="Navigasi Panel Administrator"
           class="no-print fixed left-0 top-0 h-full w-64 -translate-x-full lg:translate-x-0 bg-surface-container-lowest z-40 flex flex-col border-r border-outline-variant/40 shadow-[0_1px_10px_rgba(0,0,0,0.04)] transition-all duration-200 ease-out">
        <div class="sidebar-header-inner h-16 px-4 flex items-center justify-between gap-2 border-b border-outline-variant/30 shrink-0">
            <a href="{{ route('admin.users.index') }}"
               data-sidebar-tooltip="RekapNilai Admin"
               class="flex items-center gap-2.5 min-w-0 focus:outline-none">
                <img src="{{ asset('images/logo.png') }}"
                     alt="Logo RekapNilai Guru"
                     class="sidebar-brand-logo w-9 h-9 rounded-xl object-cover shrink-0 shadow-xs ring-1 ring-outline-variant/30 transition-all duration-200">
                <div class="sidebar-brand-text flex flex-col min-w-0">
                    <span class="font-headline text-sm font-bold text-on-surface tracking-tight truncate">RekapNilai Admin</span>
                    <span class="text-[10px] font-semibold text-on-surface-variant uppercase tracking-wider truncate">Panel Administrator</span>
                </div>
            </a>

            <button id="sidebar-collapse-btn"
                    type="button"
                    aria-label="Lipat sidebar navigasi"
                    aria-expanded="true"
                    aria-controls="app-sidebar"
                    class="hidden lg:inline-flex items-center justify-center w-7 h-7 rounded-lg border border-outline-variant/50 bg-surface-container-low/70 text-on-surface-variant hover:text-primary hover:bg-surface-container hover:border-primary/30 text-sm font-bold leading-none transition-colors cursor-pointer shrink-0">
                <span class="sidebar-collapse-icon-collapse" aria-hidden="true">&laquo;</span>
                <span class="sidebar-collapse-icon-expand" aria-hidden="true">&raquo;</span>
            </button>

            <button id="sidebar-close-btn"
                    type="button"
                    aria-label="Tutup menu navigasi"
                    class="lg:hidden p-1.5 rounded-lg text-on-surface-variant hover:text-on-surface hover:bg-surface-container cursor-pointer shrink-0">
                <span class="material-symbols-outlined text-[20px]">close</span>
            </button>
        </div>

        <div class="sidebar-nav-container flex-1 overflow-y-auto px-3 py-4 space-y-5">
            <div class="space-y-1">
                <div class="sidebar-section-title px-3 pb-1 text-[11px] font-semibold text-on-surface-variant/80 uppercase tracking-wider">
                    Administrasi Sistem
                </div>
                @php
                    $pendingResetTicketsCount = \App\Models\PasswordResetRequest::pending()->count();
                @endphp
                <nav class="space-y-1" aria-label="Menu Administrator">
                    <a href="{{ route('admin.users.index') }}"
                       data-sidebar-tooltip="Manajemen Akun Guru"
                       class="{{ request()->routeIs('admin.users.*') ? $navActive : $navIdle }}">
                        <span class="material-symbols-outlined text-[20px] shrink-0">manage_accounts</span>
                        <span class="sidebar-label truncate">Manajemen Akun Guru</span>
                    </a>

                    <a href="{{ route('admin.password-requests.index') }}"
                       data-sidebar-tooltip="Permintaan Reset{{ $pendingResetTicketsCount > 0 ? ' ('.$pendingResetTicketsCount.')' : '' }}"
                       class="justify-between {{ request()->routeIs('admin.password-requests.*') ? $navActive : $navIdle }}">
                        <span class="flex items-center gap-3 min-w-0">
                            <span class="material-symbols-outlined text-[20px] shrink-0">lock_reset</span>
                            <span class="sidebar-label truncate">Permintaan Reset</span>
                        </span>
                        @if ($pendingResetTicketsCount > 0)
                            <span class="sidebar-badge-counter inline-flex items-center justify-center min-w-[20px] h-5 px-1.5 rounded-full bg-red-600 text-white text-[11px] font-bold shrink-0">
                                {{ $pendingResetTicketsCount }}
                            </span>
                        @endif
                    </a>

                    <a href="{{ route('admin.vouchers.index') }}"
                       data-sidebar-tooltip="Kode Voucher VIP"
                       class="{{ request()->routeIs('admin.vouchers.*') ? $navActive : $navIdle }}">
                        <span class="material-symbols-outlined text-[20px] shrink-0">confirmation_number</span>
                        <span class="sidebar-label truncate">Kode Voucher VIP</span>
                    </a>
                </nav>
            </div>

            <div class="sidebar-admin-note rounded-xl border border-outline-variant/30 bg-surface-container-low/60 p-3.5 text-xs text-on-surface-variant space-y-1.5">
                <div class="font-semibold text-on-surface flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-[16px] text-primary">verified_user</span>
                    <span>Isolasi Privasi Data Guru</span>
                </div>
                <p class="leading-relaxed">
                    Panel Admin khusus mengelola akun dan akses login guru. Data nilai siswa tetap terisolasi penuh pada akun masing-masing guru.
                </p>
            </div>
        </div>

        {{-- Area Profil Admin Bawah yang Ringkas & Bersih --}}
        <div class="p-3 border-t border-outline-variant/30 bg-surface-container-low/50 shrink-0">
            <div class="sidebar-profile-card flex items-center justify-between gap-2 p-2 rounded-xl bg-surface-container-lowest border border-outline-variant/30">
                <div data-sidebar-tooltip="Admin: {{ $currentUser->name }}"
                     class="flex items-center gap-2.5 min-w-0 flex-1">
                    @if ($hasSafeAvatar)
                        <img src="{{ $currentUser->avatar }}"
                             alt="Avatar {{ $currentUser->name }}"
                             referrerpolicy="no-referrer"
                             class="w-9 h-9 rounded-full object-cover ring-2 ring-primary/20 shrink-0">
                    @else
                        <div class="w-9 h-9 rounded-full bg-primary-container text-on-primary font-semibold text-xs flex items-center justify-center shrink-0">
                            {{ $initials }}
                        </div>
                    @endif
                    <div class="sidebar-label min-w-0">
                        <div class="text-xs font-semibold text-on-surface truncate">{{ $currentUser->name }}</div>
                        <div class="text-[11px] text-on-surface-variant truncate">{{ $currentUser->email }}</div>
                    </div>
                </div>

                <div class="sidebar-profile-actions flex items-center gap-1 shrink-0">
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit"
                                data-sidebar-tooltip="Keluar dari Sistem"
                                aria-label="Keluar dari Sistem"
                                title="Keluar dari Sistem"
                                class="p-2 rounded-lg text-on-surface-variant hover:bg-error-container hover:text-on-error-container transition-colors cursor-pointer">
                            <span class="material-symbols-outlined text-[18px]">logout</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </aside>

    {{-- Wrapper Konten Utama --}}
    <div id="app-main-shell" class="lg:pl-64 min-h-screen flex flex-col transition-all duration-200 ease-out">
        <header class="no-print sticky top-0 z-20 h-16 bg-surface-container-lowest/95 backdrop-blur-xs border-b border-outline-variant/40 shadow-[0_1px_6px_rgba(0,0,0,0.03)] px-4 sm:px-6 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3 min-w-0">
                <button id="sidebar-open-btn"
                        type="button"
                        aria-label="Buka menu navigasi"
                        aria-expanded="false"
                        aria-controls="app-sidebar"
                        class="lg:hidden p-2 rounded-lg text-on-surface-variant hover:text-on-surface hover:bg-surface-container-low cursor-pointer">
                    <span class="material-symbols-outlined text-[22px]">menu</span>
                </button>
                <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-surface-container-low border border-outline-variant/40 text-xs font-semibold text-on-surface min-w-0">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 shrink-0" aria-hidden="true"></span>
                    <span class="truncate">Panel Administrator Aktif</span>
                </div>
            </div>

            <div class="flex items-center">
                {{-- Saklar Geser (Sliding Pill Switch) Mode Terang / Mode Gelap --}}
                <button type="button"
                        role="switch"
                        data-theme-toggle
                        aria-checked="false"
                        aria-label="Mode Terang aktif — beralih ke Mode Gelap"
                        title="Ganti Mode Terang / Gelap"
                        class="relative inline-flex items-center w-14 h-7 rounded-full p-1 bg-slate-200 hover:bg-slate-300/80 dark:bg-slate-700 dark:hover:bg-slate-600 border-0 transition-colors duration-300 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/30 cursor-pointer shrink-0">
                    <span class="theme-switch-thumb relative z-10 w-5 h-5 rounded-full bg-white shadow-sm transform translate-x-0 dark:translate-x-7 transition-transform duration-300 ease-in-out"></span>

                    <span class="pointer-events-none absolute inset-1 z-20 flex items-center justify-between" aria-hidden="true">
                        <span class="flex w-5 h-5 items-center justify-center">
                            <svg class="theme-icon-sun w-3.5 h-3.5 text-amber-500 dark:text-amber-300 transition-colors duration-300" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="4"/>
                                <path d="M12 2v2"/>
                                <path d="M12 20v2"/>
                                <path d="m4.93 4.93 1.41 1.41"/>
                                <path d="m17.66 17.66 1.41 1.41"/>
                                <path d="M2 12h2"/>
                                <path d="M20 12h2"/>
                                <path d="m6.34 17.66-1.41 1.41"/>
                                <path d="m19.07 4.93-1.41 1.41"/>
                            </svg>
                        </span>
                        <span class="flex w-5 h-5 items-center justify-center">
                            <svg class="theme-icon-moon w-3.5 h-3.5 text-slate-500 dark:text-slate-800 transition-colors duration-300" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/>
                            </svg>
                        </span>
                    </span>
                </button>
            </div>
        </header>

        <main class="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto">
            @yield('content')
        </main>
    </div>
</body>
</html>
