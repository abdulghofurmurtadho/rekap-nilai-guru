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
    <header class="no-print bg-white border-b border-slate-200">
        <div class="max-w-6xl mx-auto px-4 sm:px-6">
            <div class="flex items-center justify-between h-14">
                <div class="flex items-center gap-6">
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-2 font-bold text-slate-900">
                        <span class="inline-flex items-center justify-center w-8 h-8 rounded bg-blue-700 text-white text-xs font-bold">RN</span>
                        <span>RekapNilai Guru</span>
                    </a>

                    <nav class="hidden md:flex items-center gap-1" aria-label="Navigasi utama">
                        <a href="{{ route('dashboard') }}"
                           class="px-3 py-1.5 rounded text-sm font-medium {{ request()->routeIs('dashboard') ? 'bg-blue-50 text-blue-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                            Dashboard
                        </a>
                        <a href="{{ route('profile.edit') }}"
                           class="px-3 py-1.5 rounded text-sm font-medium {{ request()->routeIs('profile.*') ? 'bg-blue-50 text-blue-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                            Profil &amp; Sekolah
                        </a>
                    </nav>
                </div>

                <div class="hidden md:flex items-center gap-4">
                    <div class="text-right leading-tight">
                        <div class="text-sm font-medium text-slate-800">{{ Auth::user()->name }}</div>
                        <div class="text-xs text-slate-500">{{ Auth::user()->school_name ?: 'Sekolah belum diatur' }}</div>
                    </div>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit"
                                class="px-3 py-1.5 rounded border border-slate-300 text-sm font-medium text-slate-700 hover:bg-slate-100 cursor-pointer">
                            Keluar
                        </button>
                    </form>
                </div>

                <button id="mobile-menu-toggle"
                        type="button"
                        aria-expanded="false"
                        aria-controls="mobile-menu"
                        class="md:hidden px-2.5 py-1.5 rounded border border-slate-300 text-sm text-slate-700">
                    Menu
                </button>
            </div>
        </div>

        <div id="mobile-menu" class="hidden md:hidden border-t border-slate-200 bg-white px-4 py-3 space-y-2">
            <div class="pb-2 border-b border-slate-100">
                <div class="text-sm font-medium text-slate-800">{{ Auth::user()->name }}</div>
                <div class="text-xs text-slate-500">{{ Auth::user()->school_name ?: 'Sekolah belum diatur' }}</div>
            </div>
            <a href="{{ route('dashboard') }}"
               class="block px-3 py-2 rounded text-sm font-medium {{ request()->routeIs('dashboard') ? 'bg-blue-50 text-blue-700' : 'text-slate-700' }}">
                Dashboard
            </a>
            <a href="{{ route('profile.edit') }}"
               class="block px-3 py-2 rounded text-sm font-medium {{ request()->routeIs('profile.*') ? 'bg-blue-50 text-blue-700' : 'text-slate-700' }}">
                Profil &amp; Sekolah
            </a>
            <form method="POST" action="{{ route('logout') }}" class="pt-1">
                @csrf
                <button type="submit"
                        class="w-full text-left px-3 py-2 rounded text-sm font-medium text-red-700 hover:bg-red-50">
                    Keluar
                </button>
            </form>
        </div>
    </header>

    <main class="max-w-6xl mx-auto px-4 sm:px-6 py-6">
        @yield('content')
    </main>
</body>
</html>
