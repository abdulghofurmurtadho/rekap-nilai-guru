@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div>
            <h1 class="text-xl font-bold text-slate-900">Dashboard Guru</h1>
            <p class="text-sm text-slate-600">
                Selamat datang, <span class="font-medium text-slate-800">{{ $user->name }}</span>.
            </p>
        </div>
        <div class="inline-flex items-center gap-2 rounded border border-slate-200 bg-white px-3 py-1.5 text-sm">
            <span class="text-slate-500">Tahun Ajaran Aktif:</span>
            <span class="font-semibold text-blue-700">
                @if ($activeAcademicYear)
                    {{ $activeAcademicYear->year_label }} ({{ $activeAcademicYear->semester }})
                @else
                    Belum diatur
                @endif
            </span>
        </div>
    </div>

    @if (! $profileComplete)
        <div class="mb-6 rounded border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <span>Data profil guru / sekolah / kepala sekolah belum lengkap. Lengkapi terlebih dahulu agar kop dan tanda tangan laporan cetak tampil rapi.</span>
            <a href="{{ route('profile.edit') }}" class="font-semibold text-amber-900 underline whitespace-nowrap">
                Lengkapi Profil
            </a>
        </div>
    @endif

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="rounded-lg border border-slate-200 bg-white p-4">
            <div class="text-xs font-medium uppercase tracking-wide text-slate-500">Total Kelas</div>
            <div class="mt-1 text-2xl font-bold text-slate-900">{{ $stats['classes_count'] }}</div>
        </div>
        <div class="rounded-lg border border-slate-200 bg-white p-4">
            <div class="text-xs font-medium uppercase tracking-wide text-slate-500">Mata Pelajaran</div>
            <div class="mt-1 text-2xl font-bold text-slate-900">{{ $stats['subjects_count'] }}</div>
        </div>
        <div class="rounded-lg border border-slate-200 bg-white p-4">
            <div class="text-xs font-medium uppercase tracking-wide text-slate-500">Total Siswa</div>
            <div class="mt-1 text-2xl font-bold text-slate-900">{{ $stats['students_count'] }}</div>
        </div>
        <div class="rounded-lg border border-slate-200 bg-white p-4">
            <div class="text-xs font-medium uppercase tracking-wide text-slate-500">Komponen Nilai</div>
            <div class="mt-1 text-2xl font-bold text-slate-900">{{ $stats['components_count'] }}</div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <section class="rounded-lg border border-slate-200 bg-white p-5">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-base font-semibold text-slate-900">Identitas Guru &amp; Sekolah</h2>
                <a href="{{ route('profile.edit') }}" class="text-sm font-medium text-blue-700 hover:underline">
                    Ubah Pengaturan
                </a>
            </div>
            <dl class="divide-y divide-slate-100 text-sm">
                <div class="py-2 flex justify-between gap-4">
                    <dt class="text-slate-500">Nama Guru</dt>
                    <dd class="font-medium text-slate-900 text-right">{{ $user->name }}</dd>
                </div>
                <div class="py-2 flex justify-between gap-4">
                    <dt class="text-slate-500">NIP / NUPTK</dt>
                    <dd class="font-medium text-slate-900 text-right">{{ $user->nip_nuptk ?: '-' }}</dd>
                </div>
                <div class="py-2 flex justify-between gap-4">
                    <dt class="text-slate-500">Nama Sekolah</dt>
                    <dd class="font-medium text-slate-900 text-right">{{ $user->school_name ?: '-' }}</dd>
                </div>
                <div class="py-2 flex justify-between gap-4">
                    <dt class="text-slate-500">Kepala Sekolah</dt>
                    <dd class="font-medium text-slate-900 text-right">{{ $user->principal_name ?: '-' }}</dd>
                </div>
                <div class="py-2 flex justify-between gap-4">
                    <dt class="text-slate-500">NIP Kepala Sekolah</dt>
                    <dd class="font-medium text-slate-900 text-right">{{ $user->principal_nip ?: '-' }}</dd>
                </div>
            </dl>
        </section>

        <section class="rounded-lg border border-slate-200 bg-white p-5">
            <h2 class="text-base font-semibold text-slate-900 mb-4">Aktivitas Terbaru</h2>
            @if ($recentLogs->isEmpty())
                <p class="text-sm text-slate-500">Belum ada catatan aktivitas.</p>
            @else
                <ul class="divide-y divide-slate-100 text-sm">
                    @foreach ($recentLogs as $log)
                        <li class="py-2.5 flex items-start justify-between gap-3">
                            <div>
                                <span class="inline-block rounded bg-slate-100 px-1.5 py-0.5 text-xs font-medium text-slate-700 mr-1">
                                    {{ $log->action }}
                                </span>
                                <span class="text-slate-700">{{ $log->summary_text }}</span>
                            </div>
                            <span class="text-xs text-slate-500 whitespace-nowrap">
                                {{ $log->created_at?->format('d/m/Y H:i') }}
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
@endsection
