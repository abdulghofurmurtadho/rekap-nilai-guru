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

        $navActive = 'bg-primary-container text-on-primary font-semibold rounded-lg shadow-sm';
        $navIdle = 'text-on-surface-variant hover:bg-surface-container-low hover:text-on-surface rounded-lg';
    @endphp

    {{-- Backdrop mobile drawer --}}
    <div id="sidebar-backdrop" class="no-print hidden fixed inset-0 z-30 bg-on-surface/35 lg:hidden" aria-hidden="true"></div>

    {{-- Sidebar kiri Panel Admin Academic Precision (Stitch AI) --}}
    <aside id="app-sidebar"
           class="no-print fixed left-0 top-0 h-full w-64 -translate-x-full lg:translate-x-0 bg-surface-container-lowest z-40 flex flex-col border-r border-outline-variant/40 shadow-[0_1px_8px_rgba(0,0,0,0.04)]">
        <div class="h-16 px-4 flex items-center justify-between gap-2 bg-surface-container-low border-b border-surface-container">
            <a href="{{ route('admin.users.index') }}" class="flex items-center gap-2.5 min-w-0">
                <img src="{{ asset('images/logo.png') }}" alt="Logo RekapNilai Guru" class="w-9 h-9 rounded-lg object-cover shrink-0">
                <div class="flex flex-col min-w-0">
                    <span class="font-headline text-sm font-bold text-primary tracking-tight truncate">RekapNilai Admin</span>
                    <span class="text-[10px] font-semibold text-on-surface-variant uppercase tracking-wider truncate">Panel Administrator</span>
                </div>
            </a>

            <button id="sidebar-close-btn"
                    type="button"
                    aria-label="Tutup menu"
                    class="lg:hidden p-1.5 rounded-lg text-on-surface-variant hover:text-on-surface hover:bg-surface-container cursor-pointer">
                <span class="material-symbols-outlined text-[20px]">close</span>
            </button>
        </div>

        <div class="flex-1 overflow-y-auto px-3 py-4 space-y-5">
            <div class="space-y-1">
                <div class="px-2.5 pb-1 text-[11px] font-semibold text-on-surface-variant uppercase tracking-wider">
                    Administrasi Sistem
                </div>
                @php
                    $pendingResetTicketsCount = \App\Models\PasswordResetRequest::pending()->count();
                @endphp
                <nav class="space-y-1" aria-label="Menu Administrator">
                    <a href="{{ route('admin.users.index') }}"
                       class="flex items-center gap-3 px-3 py-2 text-sm transition-colors duration-150 {{ request()->routeIs('admin.users.*') ? $navActive : $navIdle }}">
                        <span class="material-symbols-outlined text-[20px]">manage_accounts</span>
                        <span>Manajemen Akun Guru</span>
                    </a>
                    <a href="{{ route('admin.password-requests.index') }}"
                       class="flex items-center justify-between gap-2 px-3 py-2 text-sm transition-colors duration-150 {{ request()->routeIs('admin.password-requests.*') ? $navActive : $navIdle }}">
                        <span class="flex items-center gap-3">
                            <span class="material-symbols-outlined text-[20px]">lock_reset</span>
                            <span>Permintaan Reset</span>
                        </span>
                        @if ($pendingResetTicketsCount > 0)
                            <span class="inline-flex items-center justify-center min-w-[20px] h-5 px-1.5 rounded-full bg-red-600 text-white text-[11px] font-bold">
                                {{ $pendingResetTicketsCount }}
                            </span>
                        @endif
                    </a>
                    <a href="{{ route('admin.vouchers.index') }}"
                       class="flex items-center gap-3 px-3 py-2 text-sm transition-colors duration-150 {{ request()->routeIs('admin.vouchers.*') ? $navActive : $navIdle }}">
                        <span class="material-symbols-outlined text-[20px]">confirmation_number</span>
                        <span>Kode Voucher VIP</span>
                    </a>
                </nav>
            </div>

            <div class="rounded-xl border border-surface-container bg-surface-container-low p-3.5 text-xs text-on-surface-variant space-y-1.5">
                <div class="font-semibold text-on-surface flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-[16px] text-primary">verified_user</span>
                    <span>Isolasi Privasi Data Guru</span>
                </div>
                <p class="leading-relaxed">
                    Panel Admin khusus untuk mengelola akun dan akses login guru. Data nilai siswa tetap terisolasi penuh pada akun masing-masing guru.
                </p>
            </div>
        </div>

        <div class="p-3 bg-surface-container-low border-t border-surface-container space-y-2">
            <div class="flex items-center gap-2.5 p-2 bg-surface-container-lowest rounded-lg">
                <div class="w-8 h-8 rounded-full bg-primary-container text-on-primary font-semibold text-xs flex items-center justify-center shrink-0">
                    {{ $initials }}
                </div>
                <div class="min-w-0">
                    <div class="text-xs font-semibold text-on-surface truncate">{{ $currentUser->name }}</div>
                    <div class="text-[11px] text-on-surface-variant truncate">{{ $currentUser->email }}</div>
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
        <header class="no-print sticky top-0 z-20 h-16 bg-surface-container-lowest border-b border-outline-variant/40 shadow-[0_1px_8px_rgba(0,0,0,0.03)] px-4 sm:px-6 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3 min-w-0">
                <button id="sidebar-open-btn"
                        type="button"
                        aria-label="Buka menu navigasi"
                        class="lg:hidden p-2 rounded-lg text-on-surface-variant hover:text-on-surface hover:bg-surface-container-low cursor-pointer">
                    <span class="material-symbols-outlined text-[22px]">menu</span>
                </button>
                <div class="min-w-0">
                    <span class="text-xs font-semibold uppercase tracking-wider text-primary">Panel Administrator</span>
                    <div class="text-sm font-bold text-on-surface truncate">@yield('title', 'Manajemen Akun Guru')</div>
                </div>
            </div>

            <div class="flex items-center gap-2.5">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-secondary-container px-3 py-1 text-xs font-semibold text-on-secondary-container">
                    <span class="material-symbols-outlined text-[16px]">shield_person</span>
                    <span>Role: Admin</span>
                </span>
            </div>
        </header>

        <main class="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto">
            @yield('content')
        </main>
    </div>
</body>
</html>
