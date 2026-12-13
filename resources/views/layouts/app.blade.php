<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — RekapNilai Guru</title>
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
        $initials = collect(explode(' ', trim($currentUser->name ?? 'G')))
            ->filter()
            ->take(2)
            ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
            ->implode('');

        $rawAvatar = (string) ($currentUser->avatar ?? '');
        $hasSafeAvatar = $rawAvatar !== ''
            && str_starts_with($rawAvatar, 'https://')
            && filter_var($rawAvatar, FILTER_VALIDATE_URL) !== false;

        $navBase = 'sidebar-nav-item group flex items-center gap-2.5 px-2.5 py-2 text-[13.5px] rounded-xl transition-all duration-150';
        $navActive = $navBase.' sidebar-nav-item-active';
        $navIdle = $navBase.' text-on-surface-variant hover:bg-surface-container-low hover:text-on-surface font-medium';

        $topbarAcademicYear = $activeAcademicYear
            ?? ($currentUser ? \App\Models\AcademicYear::ownedBy($currentUser->id)->where('is_active', true)->first() : null);
    @endphp

    {{-- Backdrop gelap untuk slide-over drawer pada layar mobile (< lg) --}}
    <div id="sidebar-backdrop"
         class="no-print hidden fixed inset-0 z-30 bg-slate-950/55 backdrop-blur-[1px] lg:hidden transition-opacity duration-200"
         aria-hidden="true"></div>

    {{-- Floating Tooltip untuk Mode Terlipat (w-20 Icon Rail Desktop) --}}
    <div id="sidebar-rail-tooltip"
         role="tooltip"
         class="no-print hidden fixed z-50 -translate-y-1/2 pointer-events-none px-2.5 py-1.5 rounded-lg bg-slate-900 text-white dark:bg-slate-100 dark:text-slate-900 text-xs font-semibold shadow-lg whitespace-nowrap"></div>

    {{-- Modern Collapsible Sidebar (w-64 terbuka <-> w-20 icon rail terlipat) --}}
    <aside id="app-sidebar"
           aria-label="Navigasi Utama Guru"
           class="no-print fixed left-0 top-0 h-full w-64 -translate-x-full lg:translate-x-0 bg-surface-container-lowest z-40 flex flex-col border-r border-outline-variant/40 shadow-[0_1px_10px_rgba(0,0,0,0.04)] transition-all duration-200 ease-out">
        {{-- Header Sidebar: Logo + Tombol Lipat (« / ») --}}
        <div class="sidebar-header-inner h-16 px-4 flex items-center justify-between gap-2 border-b border-outline-variant/30 shrink-0">
            <a href="{{ route('dashboard') }}"
               data-sidebar-tooltip="RekapNilai Guru — Dashboard"
               class="flex items-center gap-2.5 min-w-0 focus:outline-none">
                <img src="{{ asset('images/logo.png') }}"
                     alt="Logo RekapNilai Guru"
                     class="sidebar-brand-logo w-9 h-9 rounded-xl object-cover shrink-0 shadow-xs ring-1 ring-outline-variant/30 transition-all duration-200">
                <div class="sidebar-brand-text flex flex-col min-w-0">
                    <span class="font-headline text-sm font-bold text-on-surface tracking-tight truncate">RekapNilai Guru</span>
                    <span class="text-[10px] font-semibold text-on-surface-variant uppercase tracking-wider truncate">Buku Nilai &amp; Rapor</span>
                </div>
            </a>

            {{-- Tombol Lipat / Perlebar Sidebar (Desktop >= lg) --}}
            <button id="sidebar-collapse-btn"
                    type="button"
                    aria-label="Lipat sidebar navigasi"
                    aria-expanded="true"
                    aria-controls="app-sidebar"
                    class="hidden lg:inline-flex items-center justify-center w-7 h-7 rounded-lg border border-outline-variant/50 bg-surface-container-low/70 text-on-surface-variant hover:text-primary hover:bg-surface-container hover:border-primary/30 text-sm font-bold leading-none transition-colors cursor-pointer shrink-0">
                <span class="sidebar-collapse-icon-collapse" aria-hidden="true">&laquo;</span>
                <span class="sidebar-collapse-icon-expand" aria-hidden="true">&raquo;</span>
            </button>

            {{-- Tombol Tutup Drawer (Mobile < lg) --}}
            <button id="sidebar-close-btn"
                    type="button"
                    aria-label="Tutup menu navigasi"
                    class="lg:hidden p-1.5 rounded-lg text-on-surface-variant hover:text-on-surface hover:bg-surface-container cursor-pointer shrink-0">
                <span class="material-symbols-outlined text-[20px]">close</span>
            </button>
        </div>

        {{-- Daftar Menu Navigasi (Lega, Bersih, Tanpa Banner/Promo VIP) --}}
        <div class="sidebar-nav-container flex-1 overflow-y-auto px-2.5 py-4 space-y-5">
            {{-- Kelompok 1: Menu Utama --}}
            <div class="space-y-1">
                <div class="sidebar-section-title px-3 pb-1 text-[11px] font-semibold text-on-surface-variant/80 uppercase tracking-wider">
                    Menu Utama
                </div>
                <nav class="space-y-1" aria-label="Menu Utama">
                    <a href="{{ route('dashboard') }}"
                       data-sidebar-tooltip="Dashboard"
                       class="{{ request()->routeIs('dashboard') ? $navActive : $navIdle }}">
                        <span class="material-symbols-outlined text-[20px] shrink-0">grid_view</span>
                        <span class="sidebar-label truncate">Dashboard</span>
                    </a>

                    <a href="{{ route('grades.index') }}"
                       data-sidebar-tooltip="Input & Rekap Nilai"
                       class="{{ request()->routeIs('grades.*') ? $navActive : $navIdle }}">
                        <span class="material-symbols-outlined text-[20px] shrink-0">edit_note</span>
                        <span class="sidebar-label truncate">Input &amp; Rekap Nilai</span>
                    </a>

                    <a href="{{ route('reports.index') }}"
                       data-sidebar-tooltip="Export & Laporan"
                       class="{{ request()->routeIs('reports.*') ? $navActive : $navIdle }}">
                        <span class="material-symbols-outlined text-[20px] shrink-0">description</span>
                        <span class="sidebar-label truncate">Export &amp; Laporan</span>
                    </a>

                    <a href="{{ route('school-templates.index') }}"
                       data-sidebar-tooltip="Template Sekolah"
                       class="{{ request()->routeIs('school-templates.*') ? $navActive : $navIdle }}">
                        <span class="material-symbols-outlined text-[20px] shrink-0">table_view</span>
                        <span class="sidebar-label truncate">Template Sekolah</span>
                    </a>

                    <a href="{{ route('students.index') }}"
                       data-sidebar-tooltip="Data Siswa"
                       class="{{ request()->routeIs('students.index') ? $navActive : $navIdle }}">
                        <span class="material-symbols-outlined text-[20px] shrink-0">group</span>
                        <span class="sidebar-label truncate">Data Siswa</span>
                    </a>

                    <a href="{{ route('students.import.index') }}"
                       data-sidebar-tooltip="Import Siswa"
                       class="{{ request()->routeIs('students.import.*') ? $navActive : $navIdle }}">
                        <span class="material-symbols-outlined text-[20px] shrink-0">upload_file</span>
                        <span class="sidebar-label truncate">Import Siswa</span>
                    </a>
                </nav>
            </div>

            {{-- Kelompok 2: Pengaturan Akademik --}}
            <div class="space-y-1">
                <div class="sidebar-section-divider hidden my-2 border-t border-outline-variant/30" aria-hidden="true"></div>
                <div class="sidebar-section-title px-3 pb-1 text-[11px] font-semibold text-on-surface-variant/80 uppercase tracking-wider">
                    Pengaturan Akademik
                </div>
                <nav class="space-y-1" aria-label="Pengaturan Akademik">
                    <a href="{{ route('classes.index') }}"
                       data-sidebar-tooltip="Kelas / Rombel"
                       class="{{ request()->routeIs('classes.*') ? $navActive : $navIdle }}">
                        <span class="material-symbols-outlined text-[20px] shrink-0">meeting_room</span>
                        <span class="sidebar-label truncate">Kelas / Rombel</span>
                    </a>

                    <a href="{{ route('subjects.index') }}"
                       data-sidebar-tooltip="Mata Pelajaran & KKM"
                       class="{{ request()->routeIs('subjects.*') ? $navActive : $navIdle }}">
                        <span class="material-symbols-outlined text-[20px] shrink-0">menu_book</span>
                        <span class="sidebar-label truncate">Mata Pelajaran &amp; KKM</span>
                    </a>

                    <a href="{{ route('components.index') }}"
                       data-sidebar-tooltip="Bobot Penilaian"
                       class="{{ request()->routeIs('components.*') ? $navActive : $navIdle }}">
                        <span class="material-symbols-outlined text-[20px] shrink-0">tune</span>
                        <span class="sidebar-label truncate">Bobot Penilaian</span>
                    </a>

                    <a href="{{ route('academic-years.index') }}"
                       data-sidebar-tooltip="Tahun Ajaran & Semester"
                       class="{{ request()->routeIs('academic-years.*') ? $navActive : $navIdle }}">
                        <span class="material-symbols-outlined text-[20px] shrink-0">calendar_today</span>
                        <span class="sidebar-label truncate">Tahun Ajaran</span>
                    </a>

                    <a href="{{ route('profile.edit') }}"
                       data-sidebar-tooltip="Profil Guru & Sekolah"
                       class="{{ request()->routeIs('profile.*') ? $navActive : $navIdle }}">
                        <span class="material-symbols-outlined text-[20px] shrink-0">badge</span>
                        <span class="sidebar-label truncate">Profil Guru &amp; Sekolah</span>
                    </a>
                </nav>
            </div>

            {{-- Kelompok 3: Sistem & Utilitas --}}
            <div class="space-y-1">
                <div class="sidebar-section-divider hidden my-2 border-t border-outline-variant/30" aria-hidden="true"></div>
                <div class="sidebar-section-title px-3 pb-1 text-[11px] font-semibold text-on-surface-variant/80 uppercase tracking-wider">
                    Sistem &amp; Utilitas
                </div>
                <nav class="space-y-1" aria-label="Sistem dan Utilitas">
                    <a href="{{ route('guide.index') }}"
                       data-sidebar-tooltip="Panduan Penggunaan"
                       class="{{ request()->routeIs('guide.*') ? $navActive : $navIdle }}">
                        <span class="material-symbols-outlined text-[20px] shrink-0">help_center</span>
                        <span class="sidebar-label truncate">Panduan Penggunaan</span>
                    </a>

                    <a href="{{ route('audit-logs.index') }}"
                       data-sidebar-tooltip="Riwayat Aktivitas"
                       class="{{ request()->routeIs('audit-logs.*') ? $navActive : $navIdle }}">
                        <span class="material-symbols-outlined text-[20px] shrink-0">history</span>
                        <span class="sidebar-label truncate">Riwayat Aktivitas</span>
                    </a>

                    <a href="{{ route('backups.index') }}"
                       data-sidebar-tooltip="Backup & Restore"
                       class="{{ request()->routeIs('backups.*') ? $navActive : $navIdle }}">
                        <span class="material-symbols-outlined text-[20px] shrink-0">cloud_sync</span>
                        <span class="sidebar-label truncate">Backup &amp; Restore</span>
                    </a>

                    <a href="{{ route('trash.index') }}"
                       data-sidebar-tooltip="Tong Sampah"
                       class="{{ request()->routeIs('trash.*') ? $navActive : $navIdle }}">
                        <span class="material-symbols-outlined text-[20px] shrink-0">delete</span>
                        <span class="sidebar-label truncate">Tong Sampah</span>
                    </a>
                </nav>
            </div>
        </div>

        {{-- Area Profil Guru Bawah yang Ringkas & Bersih (Tanpa Kartu Promo / Penawaran Berbayar) --}}
        <div class="p-3 border-t border-outline-variant/30 bg-surface-container-low/50 shrink-0">
            <div class="sidebar-profile-card flex items-center justify-between gap-2 p-2 rounded-xl bg-surface-container-lowest border border-outline-variant/30">
                <a href="{{ route('profile.edit') }}"
                   data-sidebar-tooltip="Profil & Pengaturan: {{ $currentUser->name }}"
                   class="flex items-center gap-2.5 min-w-0 flex-1 rounded-lg hover:opacity-90 transition-opacity">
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
                        <div class="text-[11px] text-on-surface-variant truncate">Profil &amp; Pengaturan</div>
                    </div>
                </a>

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
        {{-- Topbar Bersih dengan Indikator Tahun Ajaran Aktif, Hamburger Mobile & Sakelar Light/Dark Mode --}}
        <header class="no-print sticky top-0 z-20 h-16 bg-surface-container-lowest/95 backdrop-blur-xs border-b border-outline-variant/40 shadow-[0_1px_6px_rgba(0,0,0,0.03)] px-4 sm:px-6 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3 min-w-0">
                <button id="sidebar-open-btn"
                        type="button"
                        aria-label="Buka menu navigasi"
                        aria-expanded="false"
                        aria-controls="app-sidebar"
                        class="lg:hidden p-2 -ml-1 rounded-lg bg-surface-container-low text-primary hover:bg-surface-container cursor-pointer">
                    <span class="material-symbols-outlined text-[22px]">menu</span>
                </button>

                <a href="{{ route('academic-years.index') }}"
                   title="Kelola Tahun Ajaran & Semester"
                   class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-surface-container-low hover:bg-surface-container border border-outline-variant/40 text-xs font-semibold text-on-surface transition-colors min-w-0">
                    @if ($topbarAcademicYear)
                        <span class="w-2 h-2 rounded-full bg-emerald-500 shrink-0" aria-hidden="true"></span>
                        <span class="truncate">Tahun Ajaran {{ $topbarAcademicYear->year_label }} ({{ $topbarAcademicYear->semester }})</span>
                    @else
                        <span class="w-2 h-2 rounded-full bg-amber-500 shrink-0" aria-hidden="true"></span>
                        <span class="truncate">Tahun Ajaran Belum Diatur</span>
                    @endif
                </a>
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
                    {{-- Bulatan Thumb Putih yang Bergeser Mulus --}}
                    <span class="theme-switch-thumb relative z-10 w-5 h-5 rounded-full bg-white shadow-sm transform translate-x-0 dark:translate-x-7 transition-transform duration-300 ease-in-out"></span>

                    {{-- Dua Ikon Kecil Posisi Tetap (Matahari di Kiri, Bulan di Kanan) --}}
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

        <main class="flex-1 max-w-[1440px] w-full mx-auto px-4 sm:px-6 py-6">
            @yield('content')
        </main>

        <footer class="no-print w-full bg-surface-container-lowest border-t border-outline-variant/30 px-6 py-3 flex flex-col sm:flex-row items-center justify-between text-on-surface-variant text-xs gap-2">
            <div>&copy; {{ date('Y') }} RekapNilai Guru &middot; Buku Nilai &amp; Rapor Digital</div>
            <div class="flex items-center gap-3">
                <a href="{{ route('guide.index') }}" class="hover:text-primary font-medium">Panduan</a>
                <span class="text-outline-variant">&bull;</span>
                <a href="{{ route('profile.edit') }}" class="hover:text-primary font-medium">Pengaturan Sekolah</a>
            </div>
        </footer>
    </div>
</body>
</html>
