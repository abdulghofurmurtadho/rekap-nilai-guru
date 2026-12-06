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

        $navActive = 'bg-primary-container text-on-primary font-semibold rounded-lg shadow-sm';
        $navIdle = 'text-on-surface-variant hover:bg-surface-container-low hover:text-on-surface rounded-lg';
    @endphp

    {{-- Backdrop mobile drawer --}}
    <div id="sidebar-backdrop" class="no-print hidden fixed inset-0 z-30 bg-on-surface/35 lg:hidden" aria-hidden="true"></div>

    {{-- Sidebar kiri Academic Precision (Stitch AI) --}}
    <aside id="app-sidebar"
           class="no-print fixed left-0 top-0 h-full w-64 -translate-x-full lg:translate-x-0 bg-surface-container-lowest z-40 flex flex-col border-r border-outline-variant/40 shadow-[0_1px_8px_rgba(0,0,0,0.04)]">
        {{-- Brand header --}}
        <div class="h-16 px-4 flex items-center justify-between gap-2 bg-surface-container-low border-b border-surface-container">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 min-w-0">
                <img src="{{ asset('images/logo.png') }}" alt="Logo RekapNilai Guru" class="w-9 h-9 rounded-lg object-cover shrink-0">
                <div class="flex flex-col min-w-0">
                    <span class="font-headline text-sm font-bold text-primary tracking-tight truncate">RekapNilai Guru</span>
                    <span class="text-[10px] font-semibold text-on-surface-variant uppercase tracking-wider truncate">Sistem Rapor &amp; Rekap</span>
                </div>
            </a>

            <button id="sidebar-close-btn"
                    type="button"
                    aria-label="Tutup menu"
                    class="lg:hidden p-1.5 rounded-lg text-on-surface-variant hover:text-on-surface hover:bg-surface-container cursor-pointer">
                <span class="material-symbols-outlined text-[20px]">close</span>
            </button>
        </div>

        {{-- Navigasi 3 Kelompok persis Stitch AI --}}
        <div class="flex-1 overflow-y-auto px-3 py-4 space-y-5">
            <div class="space-y-1">
                <div class="px-2.5 pb-1 text-[11px] font-semibold text-on-surface-variant uppercase tracking-wider">
                    Menu Utama
                </div>
                <nav class="space-y-1" aria-label="Menu Utama">
                    <a href="{{ route('dashboard') }}"
                       class="flex items-center gap-3 px-3 py-2 text-sm transition-colors duration-150 {{ request()->routeIs('dashboard') ? $navActive : $navIdle }}">
                        <span class="material-symbols-outlined text-[20px]">grid_view</span>
                        <span>Dashboard</span>
                    </a>
                    <a href="{{ route('grades.index') }}"
                       class="flex items-center justify-between gap-2 px-3 py-2 text-sm transition-colors duration-150 {{ request()->routeIs('grades.*') ? $navActive : $navIdle }}">
                        <span class="flex items-center gap-3">
                            <span class="material-symbols-outlined text-[20px]">edit_note</span>
                            <span>Input &amp; Rekap Nilai</span>
                        </span>
                        @if (! request()->routeIs('grades.*'))
                            <span class="px-1.5 py-0.5 rounded-full bg-secondary-container text-on-secondary-container text-[10px] font-semibold">Utama</span>
                        @endif
                    </a>
                    <a href="{{ route('reports.index') }}"
                       class="flex items-center gap-3 px-3 py-2 text-sm transition-colors duration-150 {{ request()->routeIs('reports.*') ? $navActive : $navIdle }}">
                        <span class="material-symbols-outlined text-[20px]">description</span>
                        <span>Export &amp; Laporan</span>
                    </a>
                    <a href="{{ route('school-templates.index') }}"
                       class="flex items-center justify-between gap-2 px-3 py-2 text-sm transition-colors duration-150 {{ request()->routeIs('school-templates.*') ? $navActive : $navIdle }}">
                        <span class="flex items-center gap-3">
                            <span class="material-symbols-outlined text-[20px]">table_view</span>
                            <span>Template Sekolah</span>
                        </span>
                        @if (\App\Models\SystemSetting::isVipModeEnabled())
                            <span class="px-1.5 py-0.5 rounded-full text-[10px] font-semibold {{ $currentUser->isVip() ? 'bg-indigo-100 text-indigo-800' : 'bg-amber-100 text-amber-800' }}">VIP</span>
                        @endif
                    </a>
                    <a href="{{ route('students.index') }}"
                       class="flex items-center gap-3 px-3 py-2 text-sm transition-colors duration-150 {{ request()->routeIs('students.index') ? $navActive : $navIdle }}">
                        <span class="material-symbols-outlined text-[20px]">group</span>
                        <span>Data Siswa</span>
                    </a>
                    <a href="{{ route('students.import.index') }}"
                       class="flex items-center gap-3 px-3 py-2 text-sm transition-colors duration-150 {{ request()->routeIs('students.import.*') ? $navActive : $navIdle }}">
                        <span class="material-symbols-outlined text-[20px]">upload_file</span>
                        <span>Import Siswa</span>
                    </a>
                </nav>
            </div>

            <div class="space-y-1">
                <div class="px-2.5 pb-1 text-[11px] font-semibold text-on-surface-variant uppercase tracking-wider">
                    Pengaturan Akademik
                </div>
                <nav class="space-y-1" aria-label="Pengaturan Akademik">
                    <a href="{{ route('subjects.index') }}"
                       class="flex items-center gap-3 px-3 py-2 text-sm transition-colors duration-150 {{ request()->routeIs('subjects.*') ? $navActive : $navIdle }}">
                        <span class="material-symbols-outlined text-[20px]">menu_book</span>
                        <span>Mata Pelajaran &amp; KKM</span>
                    </a>
                    <a href="{{ route('components.index') }}"
                       class="flex items-center gap-3 px-3 py-2 text-sm transition-colors duration-150 {{ request()->routeIs('components.*') ? $navActive : $navIdle }}">
                        <span class="material-symbols-outlined text-[20px]">tune</span>
                        <span>Bobot Penilaian</span>
                    </a>
                    <a href="{{ route('classes.index') }}"
                       class="flex items-center gap-3 px-3 py-2 text-sm transition-colors duration-150 {{ request()->routeIs('classes.*') ? $navActive : $navIdle }}">
                        <span class="material-symbols-outlined text-[20px]">meeting_room</span>
                        <span>Kelas / Rombel</span>
                    </a>
                    <a href="{{ route('academic-years.index') }}"
                       class="flex items-center gap-3 px-3 py-2 text-sm transition-colors duration-150 {{ request()->routeIs('academic-years.*') ? $navActive : $navIdle }}">
                        <span class="material-symbols-outlined text-[20px]">calendar_today</span>
                        <span>Tahun Ajaran &amp; Semester</span>
                    </a>
                    <a href="{{ route('profile.edit') }}"
                       class="flex items-center gap-3 px-3 py-2 text-sm transition-colors duration-150 {{ request()->routeIs('profile.*') ? $navActive : $navIdle }}">
                        <span class="material-symbols-outlined text-[20px]">badge</span>
                        <span>Profil Guru &amp; Sekolah</span>
                    </a>
                </nav>
            </div>

            <div class="space-y-1">
                <div class="px-2.5 pb-1 text-[11px] font-semibold text-on-surface-variant uppercase tracking-wider">
                    Sistem &amp; Utilitas
                </div>
                <nav class="space-y-1" aria-label="Sistem dan Utilitas">
                    <a href="{{ route('guide.index') }}"
                       class="flex items-center gap-3 px-3 py-2 text-sm transition-colors duration-150 {{ request()->routeIs('guide.*') ? $navActive : $navIdle }}">
                        <span class="material-symbols-outlined text-[20px]">help_center</span>
                        <span>Panduan Penggunaan</span>
                    </a>
                    <a href="{{ route('audit-logs.index') }}"
                       class="flex items-center gap-3 px-3 py-2 text-sm transition-colors duration-150 {{ request()->routeIs('audit-logs.*') ? $navActive : $navIdle }}">
                        <span class="material-symbols-outlined text-[20px]">history</span>
                        <span>Riwayat Aktivitas</span>
                    </a>
                    <a href="{{ route('backups.index') }}"
                       class="flex items-center gap-3 px-3 py-2 text-sm transition-colors duration-150 {{ request()->routeIs('backups.*') ? $navActive : $navIdle }}">
                        <span class="material-symbols-outlined text-[20px]">cloud_sync</span>
                        <span>Backup &amp; Restore</span>
                    </a>
                    <a href="{{ route('trash.index') }}"
                       class="flex items-center gap-3 px-3 py-2 text-sm transition-colors duration-150 {{ request()->routeIs('trash.*') ? $navActive : $navIdle }}">
                        <span class="material-symbols-outlined text-[20px]">delete</span>
                        <span>Tong Sampah</span>
                    </a>
                </nav>
            </div>
        </div>

        {{-- Footer Sidebar & Tombol Keluar --}}
        <div class="p-3 bg-surface-container-low border-t border-surface-container space-y-2">
            <div class="flex items-center gap-2.5 p-2 bg-surface-container-lowest rounded-lg">
                <div class="w-8 h-8 rounded-full bg-primary-container text-on-primary font-semibold text-xs flex items-center justify-center shrink-0">
                    {{ $initials }}
                </div>
                <div class="min-w-0">
                    <div class="text-xs font-semibold text-on-surface truncate">{{ $currentUser->name }}</div>
                    <div class="text-[11px] text-on-surface-variant truncate">{{ $currentUser->school_name ?: 'Sekolah belum diatur' }}</div>
                    @if (\App\Models\SystemSetting::isVipModeEnabled())
                        <div class="mt-0.5">
                            <span class="inline-flex items-center rounded px-1.5 py-0.5 text-[10px] font-semibold {{ $currentUser->isVip() ? 'bg-indigo-100 text-indigo-800' : 'bg-slate-200 text-slate-700' }}">
                                {{ $currentUser->vipStatusLabel() }}
                            </span>
                        </div>
                    @endif
                </div>
            </div>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"
                        class="w-full flex items-center justify-center gap-1.5 px-3 py-1.5 rounded-lg border border-outline-variant/60 bg-surface-container-lowest text-xs font-semibold text-on-surface-variant hover:bg-error-container hover:text-on-error-container hover:border-error/30 transition-colors cursor-pointer">
                    <span class="material-symbols-outlined text-[16px]">logout</span>
                    <span>Keluar dari Sistem</span>
                </button>
            </form>
        </div>
    </aside>

    {{-- Wrapper konten utama --}}
    <div class="lg:pl-64 min-h-screen flex flex-col">
        {{-- Topbar bersih Academic Precision --}}
        <header class="no-print sticky top-0 z-20 h-16 bg-surface-container-lowest border-b border-outline-variant/40 shadow-[0_1px_8px_rgba(0,0,0,0.03)] px-4 sm:px-6 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3 min-w-0">
                <button id="sidebar-open-btn"
                        type="button"
                        aria-label="Buka menu navigasi"
                        aria-expanded="false"
                        aria-controls="app-sidebar"
                        class="lg:hidden p-2 -ml-1 rounded-lg bg-surface-container-low text-primary hover:bg-surface-container cursor-pointer">
                    <span class="material-symbols-outlined text-[22px]">menu</span>
                </button>

                <div class="flex items-center gap-2 px-3 py-1.5 rounded-full bg-surface-container text-primary text-xs font-semibold min-w-0">
                    <span class="material-symbols-outlined text-[16px] shrink-0">school</span>
                    <span class="truncate">@yield('title', 'Dashboard')</span>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <a href="{{ route('profile.edit') }}" class="flex items-center gap-2.5 rounded-lg px-2 py-1 hover:bg-surface-container-low transition-colors">
                    <div class="text-right hidden sm:block leading-tight">
                        <div class="text-xs font-semibold text-on-surface">{{ $currentUser->name }}</div>
                        <div class="text-[11px] text-on-surface-variant">{{ $currentUser->school_name ?: 'RekapNilai Guru' }}</div>
                    </div>
                    <div class="w-8 h-8 rounded-full bg-primary text-on-primary font-semibold text-xs flex items-center justify-center shrink-0">
                        {{ $initials }}
                    </div>
                </a>
            </div>
        </header>

        <main class="flex-1 max-w-[1440px] w-full mx-auto px-4 sm:px-6 py-6">
            @yield('content')
        </main>

        <footer class="no-print w-full bg-surface-container-lowest border-t border-outline-variant/30 px-6 py-3 flex flex-col sm:flex-row items-center justify-between text-on-surface-variant text-xs gap-2">
            <div>&copy; {{ date('Y') }} RekapNilai Guru &middot; Academic Precision</div>
            <div class="flex items-center gap-3">
                <a href="{{ route('guide.index') }}" class="hover:text-primary font-medium">Panduan</a>
                <span class="text-outline-variant">&bull;</span>
                <a href="{{ route('profile.edit') }}" class="hover:text-primary font-medium">Pengaturan Sekolah</a>
            </div>
        </footer>
    </div>
</body>
</html>
