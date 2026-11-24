@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    {{-- Hero Banner Gradasi Biru Muda Modern --}}
    <div class="mb-6 rounded-2xl bg-gradient-to-r from-sky-600 via-sky-500 to-cyan-500 text-white p-6 shadow-xs">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-sky-100">Panel Kerja Guru</p>
                <h1 class="mt-1 text-xl sm:text-2xl font-bold text-white tracking-tight">
                    Selamat datang, {{ rtrim($user->name, '.') }}{{ str_ends_with($user->name, '.') ? '.' : '' }}
                </h1>
                <p class="mt-1.5 text-sm text-sky-50 max-w-xl">
                    Kelola data kelas, siswa, bobot penilaian, dan rekap nilai secara presisi, rapi, dan aman.
                </p>
            </div>

            <div class="inline-flex items-center gap-2.5 self-start md:self-center rounded-xl bg-white/15 border border-white/25 px-4 py-2.5 text-sm">
                <svg class="w-5 h-5 text-white shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
                </svg>
                <div>
                    <div class="text-[11px] text-sky-100 leading-none">Tahun Ajaran Aktif</div>
                    <div class="font-bold text-white mt-0.5">
                        @if ($activeAcademicYear)
                            {{ $activeAcademicYear->year_label }} ({{ $activeAcademicYear->semester }})
                        @else
                            Belum diatur
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Banner ramah menuju Panduan Penggunaan --}}
    <div class="mb-6 rounded-xl border border-sky-200 bg-sky-50/80 px-4 py-3.5 sm:px-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div class="flex items-start sm:items-center gap-3">
            <div class="w-10 h-10 rounded-full bg-sky-100 text-sky-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25" />
                </svg>
            </div>
            <div class="text-sm text-slate-800">
                <span class="font-bold text-sky-900">Baru pertama kali pakai atau bingung mulai dari mana?</span>
                <span class="text-slate-600 block sm:inline">Ikuti panduan singkat langkah demi langkah dari awal sampai cetak rapor.</span>
            </div>
        </div>
        <a href="{{ route('guide.index') }}"
           class="inline-flex items-center gap-1.5 self-start sm:self-center shrink-0 rounded-xl bg-sky-500 px-4 py-2 text-xs font-semibold text-white shadow-xs hover:bg-sky-600 transition-colors duration-150">
            <span>Lihat Panduan Langkah demi Langkah &rarr;</span>
        </a>
    </div>

    @if (! $profileComplete)
        <div class="mb-6 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div class="flex items-start gap-2.5">
                <svg class="w-5 h-5 text-amber-600 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" />
                </svg>
                <span>Data profil guru / sekolah / kepala sekolah belum lengkap. Lengkapi agar kop dan tanda tangan laporan cetak tampil rapi.</span>
            </div>
            <a href="{{ route('profile.edit') }}" class="font-semibold text-amber-900 underline whitespace-nowrap">
                Lengkapi Profil
            </a>
        </div>
    @endif

    {{-- 4 Kartu Statistik dengan ikon bulat gradasi biru muda --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-7">
        <div class="rounded-xl border border-sky-100 bg-white p-5 shadow-xs flex items-center justify-between gap-3">
            <div>
                <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total Kelas</div>
                <div class="mt-1 text-2xl font-bold text-slate-900">{{ $stats['classes_count'] }}</div>
                <div class="text-xs text-slate-500 mt-0.5">Rombel aktif</div>
            </div>
            <div class="w-12 h-12 rounded-full bg-gradient-to-br from-sky-100 to-cyan-100 text-sky-600 flex items-center justify-center shrink-0">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21" />
                </svg>
            </div>
        </div>

        <div class="rounded-xl border border-sky-100 bg-white p-5 shadow-xs flex items-center justify-between gap-3">
            <div>
                <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">Mata Pelajaran</div>
                <div class="mt-1 text-2xl font-bold text-slate-900">{{ $stats['subjects_count'] }}</div>
                <div class="text-xs text-slate-500 mt-0.5">Mapel diampu</div>
            </div>
            <div class="w-12 h-12 rounded-full bg-gradient-to-br from-sky-100 to-blue-100 text-sky-600 flex items-center justify-center shrink-0">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25" />
                </svg>
            </div>
        </div>

        <div class="rounded-xl border border-sky-100 bg-white p-5 shadow-xs flex items-center justify-between gap-3">
            <div>
                <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total Siswa</div>
                <div class="mt-1 text-2xl font-bold text-slate-900">{{ $stats['students_count'] }}</div>
                <div class="text-xs text-slate-500 mt-0.5">Peserta didik</div>
            </div>
            <div class="w-12 h-12 rounded-full bg-gradient-to-br from-emerald-100 to-teal-100 text-emerald-600 flex items-center justify-center shrink-0">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 0 0 3.741-.479 3 3 0 0 0-4.682-2.72m.94 3.198.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0 1 12 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 0 1 6 18.719m12 0a5.971 5.971 0 0 0-.941-3.197m0 0A5.995 5.995 0 0 0 12 12.75a5.995 5.995 0 0 0-5.058 2.772m0 0a3 3 0 0 0-4.681 2.72 8.986 8.986 0 0 0 3.74.477m.94-3.197a5.971 5.971 0 0 0-.94 3.197M15 6.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm6 3a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Zm-13.5 0a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Z" />
                </svg>
            </div>
        </div>

        <div class="rounded-xl border border-sky-100 bg-white p-5 shadow-xs flex items-center justify-between gap-3">
            <div>
                <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">Komponen Nilai</div>
                <div class="mt-1 text-2xl font-bold text-slate-900">{{ $stats['components_count'] }}</div>
                <div class="text-xs text-slate-500 mt-0.5">Bobot terkonfigurasi</div>
            </div>
            <div class="w-12 h-12 rounded-full bg-gradient-to-br from-amber-100 to-orange-100 text-amber-600 flex items-center justify-center shrink-0">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6a7.5 7.5 0 1 0 7.5 7.5h-7.5V6Z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 10.5H21A7.5 7.5 0 0 0 13.5 3v7.5Z" />
                </svg>
            </div>
        </div>
    </div>

    {{-- Bagian Akses Cepat (Quick Actions) --}}
    <section class="mb-7">
        <div class="flex items-center justify-between mb-3.5">
            <h2 class="text-base font-bold text-slate-900">Akses Cepat</h2>
            <span class="text-xs font-medium text-sky-700">Alur kerja utama guru</span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <a href="{{ route('grades.index') }}" class="group rounded-xl border border-sky-100 bg-white p-5 shadow-xs flex flex-col justify-between gap-3 hover:border-sky-400 hover:shadow-sm transition-all duration-150">
                <div class="flex items-start justify-between gap-2">
                    <div class="w-11 h-11 rounded-xl bg-sky-100 text-sky-600 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
                        </svg>
                    </div>
                    <span class="text-xs font-semibold text-sky-600">Buka &rarr;</span>
                </div>
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Input Nilai</h3>
                    <p class="text-xs text-slate-600 mt-1 leading-relaxed">Isi nilai siswa lewat matriks spreadsheet dengan draf otomatis.</p>
                </div>
            </a>

            <a href="{{ route('students.index') }}" class="group rounded-xl border border-sky-100 bg-white p-5 shadow-xs flex flex-col justify-between gap-3 hover:border-sky-400 hover:shadow-sm transition-all duration-150">
                <div class="flex items-start justify-between gap-2">
                    <div class="w-11 h-11 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M18 7.5v3m0 0v3m0-3h3m-3 0h-3m-2.25-4.125a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0ZM3 19.235v-.11a6.375 6.375 0 0 1 12.75 0v.109A12.318 12.318 0 0 1 9.374 21c-2.331 0-4.512-.645-6.374-1.766Z" />
                        </svg>
                    </div>
                    <span class="text-xs font-semibold text-sky-600">Buka &rarr;</span>
                </div>
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Kelola Siswa</h3>
                    <p class="text-xs text-slate-600 mt-1 leading-relaxed">Tambah data kelas &amp; siswa secara manual atau import Excel.</p>
                </div>
            </a>

            <a href="{{ route('components.index') }}" class="group rounded-xl border border-sky-100 bg-white p-5 shadow-xs flex flex-col justify-between gap-3 hover:border-sky-400 hover:shadow-sm transition-all duration-150">
                <div class="flex items-start justify-between gap-2">
                    <div class="w-11 h-11 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6h9.75M10.5 6a1.5 1.5 0 1 1-3 0m3 0a1.5 1.5 0 1 0-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m-9.75 0h9.75" />
                        </svg>
                    </div>
                    <span class="text-xs font-semibold text-sky-600">Buka &rarr;</span>
                </div>
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Atur Bobot</h3>
                    <p class="text-xs text-slate-600 mt-1 leading-relaxed">Konfigurasi komponen Tugas, UTS, UAS (total 100%) per kelas &amp; mapel.</p>
                </div>
            </a>

            <a href="{{ route('reports.index') }}" class="group rounded-xl border border-sky-100 bg-white p-5 shadow-xs flex flex-col justify-between gap-3 hover:border-sky-400 hover:shadow-sm transition-all duration-150">
                <div class="flex items-start justify-between gap-2">
                    <div class="w-11 h-11 rounded-xl bg-cyan-100 text-cyan-700 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                        </svg>
                    </div>
                    <span class="text-xs font-semibold text-sky-600">Buka &rarr;</span>
                </div>
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Export Rekap</h3>
                    <p class="text-xs text-slate-600 mt-1 leading-relaxed">Unduh Excel/CSV, buat deskripsi rapor, atau cetak A4/F4 siap tanda tangan.</p>
                </div>
            </a>
        </div>
    </section>

    {{-- Identitas Guru & Sekolah + Aktivitas Terbaru --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <section class="rounded-xl border border-sky-100 bg-white p-5 shadow-xs">
            <div class="flex items-center justify-between mb-4">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-sky-100 text-sky-600 flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 9h3.75M15 12h3.75M15 15h3.75M4.5 19.5h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Zm6-10.125a1.875 1.875 0 1 1-3.75 0 1.875 1.875 0 0 1 3.75 0Zm1.294 6.336a6.721 6.721 0 0 1-3.17.789 6.721 6.721 0 0 1-3.168-.789 3.376 3.376 0 0 1 6.338 0Z" />
                        </svg>
                    </div>
                    <h2 class="text-base font-bold text-slate-900">Identitas Guru &amp; Sekolah</h2>
                </div>
                <a href="{{ route('profile.edit') }}" class="text-xs font-semibold text-sky-600 hover:text-sky-800 hover:underline">
                    Ubah Pengaturan
                </a>
            </div>
            <dl class="divide-y divide-sky-50 text-sm">
                <div class="py-2.5 flex justify-between gap-4">
                    <dt class="text-slate-500">Nama Guru</dt>
                    <dd class="font-semibold text-slate-900 text-right">{{ $user->name }}</dd>
                </div>
                <div class="py-2.5 flex justify-between gap-4">
                    <dt class="text-slate-500">NIP / NUPTK</dt>
                    <dd class="font-medium text-slate-900 text-right">{{ $user->nip_nuptk ?: '-' }}</dd>
                </div>
                <div class="py-2.5 flex justify-between gap-4">
                    <dt class="text-slate-500">Nama Sekolah</dt>
                    <dd class="font-semibold text-slate-900 text-right">{{ $user->school_name ?: '-' }}</dd>
                </div>
                <div class="py-2.5 flex justify-between gap-4">
                    <dt class="text-slate-500">Kepala Sekolah</dt>
                    <dd class="font-medium text-slate-900 text-right">{{ $user->principal_name ?: '-' }}</dd>
                </div>
                <div class="py-2.5 flex justify-between gap-4">
                    <dt class="text-slate-500">NIP Kepala Sekolah</dt>
                    <dd class="font-medium text-slate-900 text-right">{{ $user->principal_nip ?: '-' }}</dd>
                </div>
            </dl>
        </section>

        <section class="rounded-xl border border-sky-100 bg-white p-5 shadow-xs">
            <div class="flex items-center justify-between mb-4">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-sky-100 text-sky-600 flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                        </svg>
                    </div>
                    <h2 class="text-base font-bold text-slate-900">Aktivitas Terbaru</h2>
                </div>
                <a href="{{ route('audit-logs.index') }}" class="text-xs font-semibold text-sky-600 hover:text-sky-800 hover:underline">
                    Lihat Semua
                </a>
            </div>
            @if ($recentLogs->isEmpty())
                <p class="text-sm text-slate-500">Belum ada catatan aktivitas.</p>
            @else
                <ul class="divide-y divide-sky-50 text-sm">
                    @foreach ($recentLogs as $log)
                        <li class="py-2.5 flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <span class="inline-block rounded-md bg-sky-50 border border-sky-100 px-2 py-0.5 text-[11px] font-semibold text-sky-700 mr-1.5">
                                    {{ $log->action }}
                                </span>
                                <span class="text-slate-700">{{ $log->summary_text }}</span>
                            </div>
                            <span class="text-xs text-slate-500 whitespace-nowrap shrink-0">
                                {{ $log->created_at?->format('d/m/Y H:i') }}
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
@endsection
