<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Masuk') — RekapNilai Guru</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-900 flex flex-col justify-center py-8 px-4">
    <div class="w-full max-w-md mx-auto">
        <div class="text-center mb-6">
            <div class="inline-flex items-center justify-center w-12 h-12 rounded-lg bg-blue-700 text-white font-bold text-lg mb-3">
                RN
            </div>
            <h1 class="text-2xl font-bold text-slate-900">RekapNilai Guru</h1>
            <p class="text-sm text-slate-600 mt-1">Sistem Manajemen Rekap Nilai &amp; Generator Laporan</p>
        </div>

        <div class="bg-white border border-slate-200 rounded-lg shadow-xs p-6">
            @yield('content')
        </div>

        <p class="text-center text-xs text-slate-500 mt-6">
            &copy; {{ date('Y') }} RekapNilai Guru &middot; Ringan, Presisi, Aman
        </p>
    </div>
</body>
</html>
