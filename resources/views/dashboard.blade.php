@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    @php
        $initials = collect(explode(' ', trim($user->name ?? 'G')))
            ->filter()
            ->take(2)
            ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
            ->implode('');
    @endphp

    <div class="space-y-6">
        {{-- Hero / Welcome Academic Banner (Stitch AI Academic Precision) --}}
        <div class="relative overflow-hidden rounded-xl bg-surface-container-lowest border border-outline-variant/40 shadow-sm p-6">
            <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                <div class="space-y-2 max-w-3xl">
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-surface-container-low text-primary text-xs font-semibold">
                        <span class="w-2 h-2 rounded-full bg-tertiary"></span>
                        <span>
                            @if ($activeAcademicYear)
                                Tahun Ajaran {{ $activeAcademicYear->year_label }} ({{ $activeAcademicYear->semester }}) &bull; Aktif
                            @else
                                Tahun Ajaran Aktif Belum Diatur
                            @endif
                        </span>
                    </div>
                    <p class="text-[11px] uppercase tracking-widest text-secondary font-semibold">Panel Kerja Guru</p>
                    <h1 class="font-headline text-2xl sm:text-3xl font-bold text-on-surface tracking-tight">
                        Selamat Bertugas, <span class="text-primary">{{ rtrim($user->name, '.') }}{{ str_ends_with($user->name, '.') ? '.' : '' }}</span>
                    </h1>
                    <p class="text-sm text-secondary max-w-2xl leading-relaxed">
                        Unit Kerja: <span class="font-semibold text-on-surface">{{ $user->school_name ?: 'Sekolah belum diatur' }}</span>. Kelola data rombel, bobot penilaian, input nilai spreadsheet, hingga cetak laporan rapor dalam satu panel terpadu.
                    </p>
                </div>

                {{-- Banner Pintasan Panduan di sisi kanan Hero --}}
                <div class="flex flex-col items-start lg:items-end gap-2.5 bg-surface-container-low p-4 rounded-xl border border-surface-container lg:min-w-[240px] shrink-0">
                    <div class="flex items-center gap-2.5">
                        <div class="w-10 h-10 rounded-lg bg-primary flex items-center justify-center text-on-primary shadow-sm shrink-0">
                            <span class="material-symbols-outlined text-[22px]">help_center</span>
                        </div>
                        <div>
                            <div class="text-[11px] uppercase text-secondary font-semibold">Baru Pertama Kali Pakai?</div>
                            <div class="text-sm font-semibold text-on-surface">Panduan 6 Langkah</div>
                        </div>
                    </div>
                    <a href="{{ route('guide.index') }}"
                       class="w-full inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-lg bg-primary-container hover:bg-primary text-on-primary text-xs font-semibold shadow-sm transition-colors whitespace-nowrap">
                        <span>Buka Panduan Lengkap &rarr;</span>
                    </a>
                </div>
            </div>
        </div>

        @if (! $profileComplete)
            <div class="rounded-xl border border-error/25 bg-error-container/50 px-4 py-3 text-sm text-on-error-container flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-[20px] text-error shrink-0">warning</span>
                    <span>Data profil guru, nama sekolah, atau Kepala Sekolah belum lengkap. Lengkapi agar kop &amp; tanda tangan cetak rapor tampil otomatis.</span>
                </div>
                <a href="{{ route('profile.edit') }}" class="font-semibold underline whitespace-nowrap">Lengkapi Profil</a>
            </div>
        @endif

        {{-- 4 Kartu Statistik Cepat --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-surface-container-lowest p-5 rounded-xl border border-outline-variant/40 shadow-sm flex items-start justify-between gap-3">
                <div>
                    <div class="text-[11px] font-semibold uppercase tracking-wider text-secondary">Total Kelas</div>
                    <div class="mt-1 text-2xl font-bold text-slate-900 tabular-nums">{{ $stats['classes_count'] }}</div>
                    <div class="text-xs text-on-surface-variant mt-1">Rombel aktif terdaftar</div>
                </div>
                <div class="p-2.5 rounded-lg bg-surface-container text-primary shrink-0">
                    <span class="material-symbols-outlined text-[24px]">meeting_room</span>
                </div>
            </div>

            <div class="bg-surface-container-lowest p-5 rounded-xl border border-outline-variant/40 shadow-sm flex items-start justify-between gap-3">
                <div>
                    <div class="text-[11px] font-semibold uppercase tracking-wider text-secondary">Mata Pelajaran</div>
                    <div class="mt-1 text-2xl font-bold text-slate-900 tabular-nums">{{ $stats['subjects_count'] }}</div>
                    <div class="text-xs text-on-surface-variant mt-1">Mapel &amp; KKM aktif</div>
                </div>
                <div class="p-2.5 rounded-lg bg-surface-container text-primary shrink-0">
                    <span class="material-symbols-outlined text-[24px]">menu_book</span>
                </div>
            </div>

            <div class="bg-surface-container-lowest p-5 rounded-xl border border-outline-variant/40 shadow-sm flex items-start justify-between gap-3">
                <div>
                    <div class="text-[11px] font-semibold uppercase tracking-wider text-secondary">Total Siswa</div>
                    <div class="mt-1 text-2xl font-bold text-slate-900">{{ $stats['students_count'] }}</div>
                    <div class="text-xs text-tertiary font-medium mt-1">Peserta didik aktif</div>
                </div>
                <div class="p-2.5 rounded-lg bg-tertiary-fixed/40 text-tertiary shrink-0">
                    <span class="material-symbols-outlined text-[24px]">groups</span>
                </div>
            </div>

            <div class="bg-surface-container-lowest p-5 rounded-xl border border-outline-variant/40 shadow-sm flex items-start justify-between gap-3">
                <div>
                    <div class="text-[11px] font-semibold uppercase tracking-wider text-secondary">Komponen Nilai</div>
                    <div class="mt-1 text-2xl font-bold text-slate-900 tabular-nums">{{ $stats['components_count'] }}</div>
                    <div class="text-xs text-primary font-medium mt-1">Bobot terkonfigurasi</div>
                </div>
                <div class="p-2.5 rounded-lg bg-secondary-container text-primary shrink-0">
                    <span class="material-symbols-outlined text-[24px]">assignment_turned_in</span>
                </div>
            </div>
        </div>

        {{-- Bento Grid 12 Kolom persis Stitch AI: Kiri 7 Kolom (Akses Cepat + 6 Langkah), Kanan 5 Kolom (Profil + Audit Trail) --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            {{-- Kolom Kiri (7 Kolom) --}}
            <div class="lg:col-span-7 space-y-6">
                {{-- Akses Cepat Pengelolaan --}}
                <div class="bg-surface-container-lowest p-6 rounded-xl border border-outline-variant/40 shadow-sm space-y-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <span class="text-[11px] text-secondary uppercase tracking-widest font-semibold">Menu Operasional</span>
                            <h2 class="font-headline text-lg font-bold text-on-surface">Akses Cepat Pengelolaan</h2>
                        </div>
                        <span class="px-2.5 py-1 rounded-full bg-surface-container text-[11px] font-semibold text-secondary">Pintasan Utama</span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        {{-- Primary Big Action --}}
                        <a href="{{ route('grades.index') }}"
                           class="sm:col-span-2 group bg-primary hover:bg-primary-container text-on-primary p-4 rounded-xl shadow-sm transition-colors flex items-center justify-between gap-4">
                            <div class="flex items-center gap-3.5">
                                <div class="w-11 h-11 rounded-lg bg-white/15 flex items-center justify-center shrink-0">
                                    <span class="material-symbols-outlined text-[26px]">edit_note</span>
                                </div>
                                <div>
                                    <div class="text-sm font-bold flex items-center gap-1.5">
                                        <span>Input &amp; Rekap Nilai Siswa</span>
                                        <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
                                    </div>
                                    <div class="text-xs text-primary-fixed-dim mt-0.5">
                                        Buka matriks spreadsheet nilai dengan draf otomatis &amp; fitur remedial
                                    </div>
                                </div>
                            </div>
                            <span class="hidden sm:inline-block text-[11px] px-3 py-1 rounded-full bg-white/20 font-semibold shrink-0">
                                Buka Nilai
                            </span>
                        </a>

                        <a href="{{ route('students.index') }}"
                           class="group p-4 rounded-xl bg-surface-container-low hover:bg-surface-container transition-colors flex items-start gap-3">
                            <div class="p-2 rounded-lg bg-surface-container-lowest text-primary shadow-sm group-hover:bg-primary group-hover:text-on-primary transition-colors">
                                <span class="material-symbols-outlined text-[22px]">person_add</span>
                            </div>
                            <div>
                                <div class="text-sm font-semibold text-on-surface group-hover:text-primary">Kelola / Import Siswa</div>
                                <div class="text-xs text-secondary mt-0.5">Input manual, salin kelas, atau import Excel (.xlsx)</div>
                            </div>
                        </a>

                        <a href="{{ route('components.index') }}"
                           class="group p-4 rounded-xl bg-surface-container-low hover:bg-surface-container transition-colors flex items-start gap-3">
                            <div class="p-2 rounded-lg bg-surface-container-lowest text-primary shadow-sm group-hover:bg-primary group-hover:text-on-primary transition-colors">
                                <span class="material-symbols-outlined text-[22px]">percent</span>
                            </div>
                            <div>
                                <div class="text-sm font-semibold text-on-surface group-hover:text-primary">Atur Bobot Penilaian</div>
                                <div class="text-xs text-secondary mt-0.5">Konfigurasi bobot 100% &amp; salin dari kelas lain</div>
                            </div>
                        </a>

                        <a href="{{ route('reports.index') }}"
                           class="group p-4 rounded-xl bg-surface-container-low hover:bg-surface-container transition-colors flex items-start gap-3">
                            <div class="p-2 rounded-lg bg-surface-container-lowest text-primary shadow-sm group-hover:bg-primary group-hover:text-on-primary transition-colors">
                                <span class="material-symbols-outlined text-[22px]">print</span>
                            </div>
                            <div>
                                <div class="text-sm font-semibold text-on-surface group-hover:text-primary">Export &amp; Cetak Rekap</div>
                                <div class="text-xs text-secondary mt-0.5">Unduh Excel/CSV, deskripsi rapor, &amp; cetak A4/F4</div>
                            </div>
                        </a>

                        <a href="{{ route('backups.index') }}"
                           class="group p-4 rounded-xl bg-surface-container-low hover:bg-surface-container transition-colors flex items-start gap-3">
                            <div class="p-2 rounded-lg bg-surface-container-lowest text-tertiary shadow-sm group-hover:bg-tertiary group-hover:text-on-tertiary transition-colors">
                                <span class="material-symbols-outlined text-[22px]">cloud_download</span>
                            </div>
                            <div>
                                <div class="text-sm font-semibold text-on-surface group-hover:text-tertiary">Backup Data Sekarang</div>
                                <div class="text-xs text-secondary mt-0.5">Simpan cadangan JSON aman ke komputer Anda</div>
                            </div>
                        </a>
                    </div>
                </div>

                {{-- Panduan 6 Langkah Visual Chain (Stitch AI) --}}
                <div class="bg-surface-container-lowest p-6 rounded-xl border border-outline-variant/40 shadow-sm space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div>
                            <span class="text-[11px] uppercase tracking-widest text-secondary font-semibold">Alur Kerja Rapor</span>
                            <h3 class="font-headline text-lg font-bold text-on-surface">Panduan 6 Langkah Penggunaan</h3>
                        </div>
                        <a href="{{ route('guide.index') }}" class="inline-flex items-center gap-1 text-xs text-primary font-semibold hover:underline">
                            <span>Buka Panduan Lengkap</span>
                            <span class="material-symbols-outlined text-[15px]">open_in_new</span>
                        </a>
                    </div>

                    <div class="grid grid-cols-2 md:grid-cols-3 gap-3">
                        <a href="{{ route('profile.edit') }}" class="p-3 rounded-xl bg-surface-container-low hover:bg-surface-container transition-colors space-y-1">
                            <div class="flex items-center justify-between">
                                <span class="font-tabular-data font-bold text-[11px] text-primary bg-surface-container-lowest px-2 py-0.5 rounded-full">01</span>
                                <span class="material-symbols-outlined text-[18px] text-secondary">domain</span>
                            </div>
                            <div class="text-xs font-semibold text-on-surface">Profil &amp; Sekolah</div>
                            <div class="text-[11px] text-secondary">Isi NIP guru &amp; Kepsek</div>
                        </a>
                        <a href="{{ route('students.index') }}" class="p-3 rounded-xl bg-surface-container-low hover:bg-surface-container transition-colors space-y-1">
                            <div class="flex items-center justify-between">
                                <span class="font-tabular-data font-bold text-[11px] text-primary bg-surface-container-lowest px-2 py-0.5 rounded-full">02</span>
                                <span class="material-symbols-outlined text-[18px] text-secondary">groups</span>
                            </div>
                            <div class="text-xs font-semibold text-on-surface">Atur Rombel</div>
                            <div class="text-[11px] text-secondary">Kelola &amp; import siswa</div>
                        </a>
                        <a href="{{ route('components.index') }}" class="p-3 rounded-xl bg-surface-container-low hover:bg-surface-container transition-colors space-y-1">
                            <div class="flex items-center justify-between">
                                <span class="font-tabular-data font-bold text-[11px] text-primary bg-surface-container-lowest px-2 py-0.5 rounded-full">03</span>
                                <span class="material-symbols-outlined text-[18px] text-secondary">balance</span>
                            </div>
                            <div class="text-xs font-semibold text-on-surface">Tentukan Bobot</div>
                            <div class="text-[11px] text-secondary">Pastikan total pas 100%</div>
                        </a>
                        <a href="{{ route('grades.index') }}" class="p-3 rounded-xl bg-surface-container-low hover:bg-surface-container transition-colors space-y-1">
                            <div class="flex items-center justify-between">
                                <span class="font-tabular-data font-bold text-[11px] text-primary bg-surface-container-lowest px-2 py-0.5 rounded-full">04</span>
                                <span class="material-symbols-outlined text-[18px] text-secondary">keyboard</span>
                            </div>
                            <div class="text-xs font-semibold text-on-surface">Input Nilai</div>
                            <div class="text-[11px] text-secondary">Navigasi cepat Tab/Enter</div>
                        </a>
                        <a href="{{ route('reports.index') }}" class="p-3 rounded-xl bg-surface-container-low hover:bg-surface-container transition-colors space-y-1">
                            <div class="flex items-center justify-between">
                                <span class="font-tabular-data font-bold text-[11px] text-primary bg-surface-container-lowest px-2 py-0.5 rounded-full">05</span>
                                <span class="material-symbols-outlined text-[18px] text-secondary">description</span>
                            </div>
                            <div class="text-xs font-semibold text-on-surface">Export &amp; Cetak</div>
                            <div class="text-[11px] text-secondary">Excel, deskripsi &amp; PDF</div>
                        </a>
                        <a href="{{ route('backups.index') }}" class="p-3 rounded-xl bg-surface-container-low hover:bg-surface-container transition-colors space-y-1">
                            <div class="flex items-center justify-between">
                                <span class="font-tabular-data font-bold text-[11px] text-primary bg-surface-container-lowest px-2 py-0.5 rounded-full">06</span>
                                <span class="material-symbols-outlined text-[18px] text-secondary">verified_user</span>
                            </div>
                            <div class="text-xs font-semibold text-on-surface">Backup Aman</div>
                            <div class="text-[11px] text-secondary">Arsip &amp; Tong Sampah</div>
                        </a>
                    </div>
                </div>
            </div>

            {{-- Kolom Kanan (5 Kolom): Identitas Guru & Audit Trail --}}
            <div class="lg:col-span-5 space-y-6">
                <section class="bg-surface-container-lowest p-6 rounded-xl border border-outline-variant/40 shadow-sm space-y-4">
                    <div class="flex items-start justify-between">
                        <div>
                            <span class="text-[11px] uppercase tracking-widest text-secondary font-semibold">Identitas Akademik</span>
                            <h2 class="font-headline text-lg font-bold text-on-surface">Profil &amp; Lembaga</h2>
                        </div>
                        <div class="w-10 h-10 rounded-full bg-surface-container flex items-center justify-center text-primary">
                            <span class="material-symbols-outlined text-[20px]">school</span>
                        </div>
                    </div>

                    <div class="flex items-center gap-3.5 p-3.5 rounded-xl bg-surface-container-low">
                        <div class="w-12 h-12 rounded-xl bg-primary text-on-primary font-headline font-bold text-base flex items-center justify-center shrink-0">
                            {{ $initials }}
                        </div>
                        <div class="min-w-0">
                            <div class="text-sm font-bold text-on-surface truncate">{{ $user->name }}</div>
                            <div class="font-tabular-data text-xs text-secondary truncate">NIP: {{ $user->nip_nuptk ?: '-' }}</div>
                        </div>
                    </div>

                    <dl class="divide-y divide-surface-container text-sm">
                        <div class="py-2 flex justify-between gap-4">
                            <dt class="text-secondary text-xs">Nama Sekolah</dt>
                            <dd class="font-semibold text-on-surface text-right">{{ $user->school_name ?: '-' }}</dd>
                        </div>
                        <div class="py-2 flex justify-between gap-4">
                            <dt class="text-secondary text-xs">Kepala Sekolah</dt>
                            <dd class="font-medium text-on-surface text-right">{{ $user->principal_name ?: '-' }}</dd>
                        </div>
                        <div class="py-2 flex justify-between gap-4">
                            <dt class="text-secondary text-xs">NIP Kepala Sekolah</dt>
                            <dd class="font-tabular-data text-on-surface-variant font-medium text-right">{{ $user->principal_nip ?: '-' }}</dd>
                        </div>
                    </dl>

                    <a href="{{ route('profile.edit') }}"
                       class="w-full flex items-center justify-center gap-2 px-4 py-2 rounded-lg bg-surface-container-low hover:bg-surface-container text-primary text-xs font-semibold transition-colors">
                        <span class="material-symbols-outlined text-[18px]">manage_accounts</span>
                        <span>Ubah Pengaturan Profil &amp; Sekolah</span>
                    </a>
                </section>

                <section class="bg-surface-container-lowest p-6 rounded-xl border border-outline-variant/40 shadow-sm space-y-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <span class="text-[11px] uppercase tracking-widest text-secondary font-semibold">Catatan Aktivitas</span>
                            <h3 class="font-headline text-lg font-bold text-on-surface">Aktivitas Terbaru</h3>
                        </div>
                        <a href="{{ route('audit-logs.index') }}" class="p-1.5 rounded-lg text-secondary hover:text-primary hover:bg-surface-container-low transition-colors" title="Lihat semua riwayat">
                            <span class="material-symbols-outlined text-[20px]">history</span>
                        </a>
                    </div>

                    @if ($recentLogs->isEmpty())
                        <p class="text-sm text-secondary">Belum ada catatan aktivitas.</p>
                    @else
                        <ul class="divide-y divide-surface-container text-sm">
                            @foreach ($recentLogs as $log)
                                <li class="py-2.5 flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <span class="inline-block rounded-full bg-surface-container px-2 py-0.5 text-[10px] font-semibold text-primary mr-1">
                                            {{ $log->actionLabel() }}
                                        </span>
                                        <span class="text-xs text-on-surface-variant">{{ $log->summary_text }}</span>
                                    </div>
                                    <span class="font-tabular-data text-[11px] text-secondary whitespace-nowrap shrink-0">
                                        {{ $log->created_at?->format('d/m/Y H:i') }}
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                    @endif

                    <a href="{{ route('audit-logs.index') }}" class="block text-center text-xs font-semibold text-secondary hover:text-primary pt-1 transition-colors">
                        Lihat Semua Riwayat Aktivitas &rarr;
                    </a>
                </section>
            </div>
        </div>
    </div>
@endsection
