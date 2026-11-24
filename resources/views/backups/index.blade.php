@extends('layouts.app')

@section('title', 'Backup & Restore Data')

@section('content')
    <div class="mb-6">
        <h1 class="text-xl font-bold text-slate-900">Backup &amp; Restore Data Mandiri</h1>
        <p class="text-sm text-slate-600 mt-0.5">Lindungi seluruh data kelas, siswa, komponen bobot, dan nilai Anda dengan backup JSON terstruktur. Sebelum restore dijalankan, sistem otomatis membuat <em>safety checkpoint</em>.</p>
    </div>

    @if (session('status'))
        <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <ul class="list-disc pl-5 space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
        {{-- Kartu Unduh Backup --}}
        <section class="rounded-xl border border-outline-variant/40 bg-surface-container-lowest p-5 shadow-sm flex flex-col justify-between gap-4">
            <div>
                <h2 class="text-base font-semibold text-slate-900">1. Unduh Backup Data Lengkap</h2>
                <p class="text-sm text-slate-600 mt-1">
                    Mengekspor seluruh data milik akun Anda (Tahun Ajaran, Kelas, Mapel, Siswa, Komponen Bobot, Nilai, Rekap Akhir, serta arsip Tong Sampah) ke dalam 1 file <code>.json</code> terstruktur beserta versi skema dan timestamp.
                </p>
            </div>
            <div>
                <a href="{{ route('backups.download') }}"
                   class="inline-flex items-center gap-2 rounded-lg bg-primary-container px-4 py-2.5 text-sm font-semibold text-on-primary rounded-lg shadow-sm hover:bg-primary transition-colors duration-150">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                    </svg>
                    <span>Unduh Backup Data (.json)</span>
                </a>
            </div>
        </section>

        {{-- Kartu Restore Backup --}}
        <section class="rounded-xl border border-amber-200 bg-white p-5">
            <h2 class="text-base font-semibold text-slate-900">2. Restore Data dari File Backup</h2>
            <p class="text-sm text-slate-600 mt-1 mb-4">
                Unggah file backup <code>.json</code> resmi. Sistem akan memvalidasi struktur file terlebih dahulu dan membuat <strong>auto-safety backup</strong> sebelum mengganti data akun Anda.
            </p>

            <form method="POST" action="{{ route('backups.restore') }}" enctype="multipart/form-data"
                  data-confirm="Yakin ingin me-restore data dari file backup ini? Data akun Anda saat ini akan diganti (auto-safety backup akan disimpan otomatis sebelum menimpa)."
                  class="space-y-4">
                @csrf
                <div>
                    <label for="backup_file" class="block text-xs font-medium text-slate-700 mb-1">File Backup (.json) <span class="text-red-600">*</span></label>
                    <input id="backup_file" name="backup_file" type="file" accept=".json,application/json" required
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm">
                </div>

                <label class="flex items-start gap-2.5 text-xs text-slate-700 bg-amber-50 border border-amber-200 rounded-lg p-3 cursor-pointer">
                    <input type="checkbox" name="confirm_restore" value="1" required class="mt-0.5 rounded border-slate-400">
                    <span>Saya memahami bahwa proses restore akan mengganti data pada akun saya dengan isi file backup, dan menyetujui pembuatan auto-safety checkpoint sebelumnya.</span>
                </label>

                <button type="submit"
                        class="rounded-lg bg-amber-700 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-800 cursor-pointer">
                    Jalankan Restore Backup
                </button>
            </form>
        </section>
    </div>

    {{-- Daftar Auto-Safety Checkpoint --}}
    <section class="rounded-xl border border-outline-variant/40 bg-surface-container-lowest overflow-hidden shadow-sm">
        <div class="px-5 py-3.5 bg-surface-container-low border-b border-surface-container">
            <h2 class="text-sm font-semibold text-slate-900">Auto-Safety Checkpoint (Pra-Restore)</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="border-b border-slate-200 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-2.5">Nama File Checkpoint</th>
                        <th class="px-4 py-2.5">Ukuran</th>
                        <th class="px-4 py-2.5">Dibuat Pada</th>
                        <th class="px-4 py-2.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($safetyCheckpoints as $cp)
                        <tr>
                            <td class="px-4 py-2.5 font-mono text-xs text-slate-800">{{ $cp['filename'] }}</td>
                            <td class="px-4 py-2.5 text-xs text-slate-600">{{ $cp['size_kb'] }} KB</td>
                            <td class="px-4 py-2.5 text-xs text-slate-500">{{ $cp['modified_at'] }}</td>
                            <td class="px-4 py-2.5 text-right">
                                <a href="{{ route('backups.safety.download', $cp['filename']) }}"
                                   class="px-2.5 py-1 rounded border border-slate-300 text-xs font-medium text-slate-700 hover:bg-slate-100">
                                    Unduh
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-6 text-center text-xs text-slate-500">
                                Belum ada safety checkpoint. Checkpoint otomatis dibuat setiap kali Anda menjalankan Restore Backup.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
