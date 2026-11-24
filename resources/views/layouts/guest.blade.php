<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Masuk') — RekapNilai Guru</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-gradient-to-br from-sky-50 via-[#F3F8FC] to-cyan-50 text-slate-900 flex flex-col justify-center py-10 px-4">
    <div class="w-full max-w-md mx-auto">
        <div class="bg-white border border-sky-100 rounded-2xl shadow-sm overflow-hidden">
            {{-- Header gradasi biru muda yang ramah --}}
            <div class="bg-gradient-to-r from-sky-600 via-sky-500 to-cyan-500 px-6 py-7 text-center text-white">
                <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-white/20 border border-white/30 text-white mb-3">
                    <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.26 10.147a60.438 60.438 0 0 0-.491 6.347A48.62 48.62 0 0 1 12 20.904a48.62 48.62 0 0 1 8.232-4.41 60.46 60.46 0 0 0-.491-6.347m-15.482 0a50.636 50.636 0 0 0-2.658-.813A59.906 59.906 0 0 1 12 3.493a59.903 59.903 0 0 1 10.399 5.84c-.896.248-1.783.52-2.658.814m-15.482 0A50.717 50.717 0 0 1 12 13.489a50.702 50.702 0 0 1 7.74-3.342M6.75 15a.75.75 0 1 0 0-1.5.75.75 0 0 0 0 1.5Zm0 0v-3.675A55.378 55.378 0 0 1 12 8.443m-7.007 11.55A5.981 5.981 0 0 0 6.75 15.75v-1.5" />
                    </svg>
                </div>
                <h1 class="text-2xl font-bold tracking-tight">RekapNilai Guru</h1>
                <p class="text-sm text-sky-100 mt-1">Sistem Rekap Nilai &amp; Laporan Sekolah</p>
            </div>

            <div class="p-6 sm:p-7">
                @yield('content')
            </div>
        </div>

        <p class="text-center text-xs text-slate-500 mt-6">
            &copy; {{ date('Y') }} RekapNilai Guru &middot; Ringan, Presisi, Ramah Mata
        </p>
    </div>
</body>
</html>
