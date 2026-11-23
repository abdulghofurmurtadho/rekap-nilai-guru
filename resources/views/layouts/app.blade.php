<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — RekapNilai Guru</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900">
    @php
        $currentUser = Auth::user();
        $initials = collect(explode(' ', trim($currentUser->name ?? 'G')))
            ->filter()
            ->take(2)
            ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
            ->implode('');
    @endphp

    {{-- Backdrop mobile drawer --}}
    <div id="sidebar-backdrop" class="no-print hidden fixed inset-0 z-30 bg-slate-900/50 lg:hidden" aria-hidden="true"></div>

    {{-- Sidebar kiri (fixed di desktop, drawer di mobile) --}}
    <aside id="app-sidebar"
           class="no-print fixed inset-y-0 left-0 z-40 w-64 -translate-x-full lg:translate-x-0 bg-indigo-950 text-indigo-100 flex flex-col border-r border-indigo-900">
        {{-- Brand header --}}
        <div class="flex items-center justify-between h-16 px-5 border-b border-indigo-900/80">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-3">
                <span class="inline-flex items-center justify-center w-9 h-9 rounded-lg bg-indigo-600 text-white font-bold text-sm shadow-xs">
                    RN
                </span>
                <div class="leading-tight">
                    <div class="text-sm font-bold text-white tracking-tight">RekapNilai Guru</div>
                    <div class="text-[11px] text-indigo-300">Manajemen Nilai Sekolah</div>
                </div>
            </a>

            <button id="sidebar-close-btn"
                    type="button"
                    aria-label="Tutup menu"
                    class="lg:hidden p-1.5 rounded text-indigo-300 hover:text-white hover:bg-indigo-900 cursor-pointer">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        {{-- Navigasi utama --}}
        <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-6" aria-label="Navigasi sidebar">
            <div>
                <div class="px-3 mb-2 text-[11px] font-semibold uppercase tracking-wider text-indigo-400">
                    Menu Utama
                </div>
                <ul class="space-y-1">
                    <li>
                        <a href="{{ route('dashboard') }}"
                           class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium {{ request()->routeIs('dashboard') ? 'bg-indigo-600 text-white' : 'text-indigo-200 hover:bg-indigo-900/70 hover:text-white' }}">
                            <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z" />
                            </svg>
                            <span>Dashboard</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('profile.edit') }}"
                           class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium {{ request()->routeIs('profile.*') ? 'bg-indigo-600 text-white' : 'text-indigo-200 hover:bg-indigo-900/70 hover:text-white' }}">
                            <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17.982 18.725A7.488 7.488 0 0 0 12 15.75a7.488 7.488 0 0 0-5.982 2.975m11.963 0a9 9 0 1 0-11.963 0m11.963 0A8.966 8.966 0 0 1 12 21a8.966 8.966 0 0 1-5.982-2.275M15 9.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                            </svg>
                            <span>Profil &amp; Sekolah</span>
                        </a>
                    </li>
                </ul>
            </div>

            <div>
                <div class="px-3 mb-2 text-[11px] font-semibold uppercase tracking-wider text-indigo-400">
                    Modul Penilaian
                </div>
                <ul class="space-y-1">
                    <li>
                        <div class="flex items-center justify-between gap-2 px-3 py-2 rounded-lg text-sm text-indigo-300/70 cursor-not-allowed" title="Tersedia pada Fase 2">
                            <span class="flex items-center gap-3">
                                <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />
                                </svg>
                                <span>Kelas &amp; Siswa</span>
                            </span>
                            <span class="text-[10px] px-1.5 py-0.5 rounded bg-indigo-900/90 text-indigo-300">Fase 2</span>
                        </div>
                    </li>
                    <li>
                        <div class="flex items-center justify-between gap-2 px-3 py-2 rounded-lg text-sm text-indigo-300/70 cursor-not-allowed" title="Tersedia pada Fase 2">
                            <span class="flex items-center gap-3">
                                <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6h9.75M10.5 6a1.5 1.5 0 1 1-3 0m3 0a1.5 1.5 0 1 0-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m-9.75 0h9.75" />
                                </svg>
                                <span>Bobot &amp; KKM</span>
                            </span>
                            <span class="text-[10px] px-1.5 py-0.5 rounded bg-indigo-900/90 text-indigo-300">Fase 2</span>
                        </div>
                    </li>
                    <li>
                        <div class="flex items-center justify-between gap-2 px-3 py-2 rounded-lg text-sm text-indigo-300/70 cursor-not-allowed" title="Tersedia pada Fase 3">
                            <span class="flex items-center gap-3">
                                <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.375 19.5h17.25m-17.25 0a1.125 1.125 0 0 1-1.125-1.125M3.375 19.5h7.5c.621 0 1.125-.504 1.125-1.125m-9.75 0V5.625m0 12.75v-1.5c0-.621.504-1.125 1.125-1.125m18.375 2.625V5.625m0 12.75c0 .621-.504 1.125-1.125 1.125m1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125m0 3.75h-7.5A1.125 1.125 0 0 1 12 18.375m9.75-12.75c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125m19.5 0v1.5c0 .621-.504 1.125-1.125 1.125M2.25 5.625v1.5c0 .621.504 1.125 1.125 1.125m0 0h17.25m-17.25 0h7.5c.621 0 1.125.504 1.125 1.125M3.375 8.25c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125m17.25-3.75h-7.5c-.621 0-1.125.504-1.125 1.125m8.625-1.125c.621 0 1.125.504 1.125 1.125v1.5c0 .621-.504 1.125-1.125 1.125m-17.25 0h7.5m-7.5 0c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125M12 10.875v-1.5m0 1.5c0 .621-.504 1.125-1.125 1.125M12 10.875c0 .621.504 1.125 1.125 1.125m-2.25 0c.621 0 1.125.504 1.125 1.125M13.125 12h7.5m-7.5 0c-.621 0-1.125.504-1.125 1.125M20.625 12c.621 0 1.125.504 1.125 1.125v1.5c0 .621-.504 1.125-1.125 1.125m-17.25 0h7.5M12 14.625v-1.5m0 1.5c0 .621-.504 1.125-1.125 1.125M12 14.625c0 .621.504 1.125 1.125 1.125m-2.25 0c.621 0 1.125.504 1.125 1.125m0 1.5v-1.5m0 0c0-.621.504-1.125 1.125-1.125m0 0h7.5" />
                                </svg>
                                <span>Input Nilai</span>
                            </span>
                            <span class="text-[10px] px-1.5 py-0.5 rounded bg-indigo-900/90 text-indigo-300">Fase 3</span>
                        </div>
                    </li>
                    <li>
                        <div class="flex items-center justify-between gap-2 px-3 py-2 rounded-lg text-sm text-indigo-300/70 cursor-not-allowed" title="Tersedia pada Fase 4">
                            <span class="flex items-center gap-3">
                                <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m.75 12 3 3m0 0 3-3m-3 3v-6m-1.5-9H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                                </svg>
                                <span>Export &amp; Laporan</span>
                            </span>
                            <span class="text-[10px] px-1.5 py-0.5 rounded bg-indigo-900/90 text-indigo-300">Fase 4</span>
                        </div>
                    </li>
                </ul>
            </div>
        </nav>

        {{-- Footer akun guru & tombol keluar --}}
        <div class="p-3 border-t border-indigo-900/80 bg-indigo-950">
            <div class="flex items-center gap-3 px-2 py-2 mb-2">
                <div class="w-9 h-9 rounded-full bg-indigo-600 text-white font-semibold text-xs flex items-center justify-center shrink-0">
                    {{ $initials }}
                </div>
                <div class="min-w-0">
                    <div class="text-sm font-medium text-white truncate">{{ $currentUser->name }}</div>
                    <div class="text-xs text-indigo-300 truncate">{{ $currentUser->school_name ?: 'Sekolah belum diatur' }}</div>
                </div>
            </div>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"
                        class="w-full flex items-center justify-center gap-2 px-3 py-2 rounded-lg border border-indigo-800 bg-indigo-900/60 text-xs font-medium text-indigo-100 hover:bg-indigo-800 hover:text-white cursor-pointer">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9" />
                    </svg>
                    <span>Keluar dari Sistem</span>
                </button>
            </form>
        </div>
    </aside>

    {{-- Wrapper konten utama --}}
    <div class="lg:pl-64 min-h-screen flex flex-col">
        {{-- Topbar responsif ringan --}}
        <header class="no-print sticky top-0 z-20 h-16 bg-white border-b border-slate-200 px-4 sm:px-6 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3 min-w-0">
                <button id="sidebar-open-btn"
                        type="button"
                        aria-label="Buka menu navigasi"
                        aria-expanded="false"
                        aria-controls="app-sidebar"
                        class="lg:hidden p-2 -ml-1 rounded-lg border border-slate-200 text-slate-700 hover:bg-slate-100 cursor-pointer">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                    </svg>
                </button>

                <div class="min-w-0">
                    <div class="text-sm font-semibold text-slate-900 truncate">@yield('title', 'Dashboard')</div>
                    <div class="text-xs text-slate-500 truncate hidden sm:block">{{ $currentUser->school_name ?: 'RekapNilai Guru' }}</div>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <a href="{{ route('profile.edit') }}"
                   class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg border border-slate-200 bg-slate-50 text-xs font-medium text-slate-700 hover:bg-slate-100">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                    <span class="hidden sm:inline">{{ $currentUser->name }}</span>
                    <span class="sm:hidden">Profil</span>
                </a>
            </div>
        </header>

        <main class="flex-1 max-w-6xl w-full mx-auto px-4 sm:px-6 py-6">
            @yield('content')
        </main>
    </div>
</body>
</html>
