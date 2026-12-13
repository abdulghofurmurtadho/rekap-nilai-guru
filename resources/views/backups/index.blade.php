@extends('layouts.app')

@section('title', 'Cadangkan & Pulihkan Data')

@section('content')
    <div class="mb-6">
        <h1 class="font-headline text-2xl font-bold text-on-surface tracking-tight">Cadangkan &amp; Pulihkan Data</h1>
        <p class="text-sm text-on-surface-variant mt-1">
            Simpan salinan seluruh data nilai ke laptop Anda sebagai pengaman, agar data tetap aman dan bisa dikembalikan kapan saja.
        </p>
    </div>

    @if (session('status'))
        <div class="mb-4 rounded-lg border border-tertiary-fixed-dim bg-tertiary-fixed/25 px-4 py-3 text-sm text-tertiary font-medium">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-4 rounded-lg border border-error/30 bg-error-container px-4 py-3 text-sm text-on-error-container">
            <ul class="list-disc pl-5 space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
        {{-- Kartu 1: Simpan Cadangan Data ke Laptop --}}
        <section class="rounded-xl border border-outline-variant/40 bg-surface-container-lowest p-6 shadow-sm flex flex-col justify-between gap-5">
            <div class="space-y-2">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-lg bg-surface-container text-primary flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-[20px]">cloud_download</span>
                    </div>
                    <h2 class="font-headline text-base font-bold text-on-surface">1. Simpan Cadangan Data ke Laptop</h2>
                </div>
                <p class="text-sm text-on-surface-variant leading-relaxed">
                    Unduh seluruh data Anda (kelas, daftar siswa, mata pelajaran, dan semua nilai) menjadi satu file cadangan di laptop. <strong class="text-on-surface">Disarankan klik tombol ini setiap selesai menginput nilai ujian atau di akhir semester.</strong>
                </p>
            </div>
            <div>
                <a href="{{ route('backups.download') }}"
                   class="inline-flex items-center gap-2 rounded-lg bg-primary-container px-4 py-2.5 text-sm font-semibold text-on-primary shadow-sm hover:bg-primary transition-colors duration-150">
                    <span class="material-symbols-outlined text-[18px]">download</span>
                    <span>Unduh File Cadangan Data</span>
                </a>
            </div>
        </section>

        {{-- Kartu 2: Kembalikan Data dari File Cadangan --}}
        <section class="rounded-xl border border-amber-300/80 bg-surface-container-lowest p-6 shadow-sm">
            <div class="flex items-center gap-2.5 mb-2">
                <div class="w-9 h-9 rounded-lg bg-amber-100 text-amber-800 flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[20px]">restore</span>
                </div>
                <h2 class="font-headline text-base font-bold text-on-surface">2. Kembalikan Data dari File Cadangan</h2>
            </div>
            <p class="text-sm text-on-surface-variant leading-relaxed mb-4">
                Gunakan fitur ini jika Anda ingin mengembalikan data seperti semula (misalnya setelah salah menghapus atau mengubah banyak nilai sekaligus). Pilih file cadangan yang pernah Anda unduh dari laptop.
            </p>

            <form method="POST" action="{{ route('backups.restore') }}" enctype="multipart/form-data"
                  data-confirm="Yakin ingin mengembalikan data dari file cadangan ini? Data saat ini akan diganti (sistem otomatis menyimpan cadangan pengaman terlebih dahulu)."
                  class="space-y-4">
                @csrf
                <div>
                    <label for="backup_file" class="block text-xs font-semibold text-on-surface mb-1">
                        Pilih File Cadangan dari Laptop <span class="text-error">*</span>
                    </label>
                    <div data-file-picker class="relative">
                        <input id="backup_file"
                               name="backup_file"
                               type="file"
                               accept=".json,application/json"
                               required
                               data-file-input
                               class="peer sr-only">
                        <label for="backup_file"
                               class="flex items-center gap-3 w-full rounded-lg border border-outline-variant/70 bg-white px-2.5 py-2 text-sm cursor-pointer hover:border-primary/60 peer-focus-visible:border-primary peer-focus-visible:ring-2 peer-focus-visible:ring-primary/20 transition-colors">
                            <span class="inline-flex items-center gap-1.5 rounded-md bg-surface-container px-3 py-1.5 text-xs font-semibold text-primary shrink-0">
                                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">upload_file</span>
                                <span>Pilih File</span>
                            </span>
                            <span data-file-name
                                  data-empty-text="Belum ada file dipilih"
                                  class="text-xs text-slate-500 dark:text-slate-400 italic truncate min-w-0">Belum ada file dipilih</span>
                        </label>
                    </div>
                    <p class="mt-1 text-xs text-on-surface-variant">Format file <code>.json</code> yang pernah diunduh dari aplikasi ini.</p>
                </div>

                <label class="flex items-start gap-2.5 text-xs text-amber-950 bg-amber-50 border border-amber-200 rounded-lg p-3 cursor-pointer">
                    <input type="checkbox" name="confirm_restore" value="1" required class="mt-0.5 rounded border-amber-400">
                    <span>Saya mengerti bahwa data saat ini akan diganti dengan isi dari file cadangan yang dipilih.</span>
                </label>

                <button type="submit"
                        class="inline-flex items-center gap-2 rounded-lg bg-amber-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-amber-700 transition-colors duration-150 cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">settings_backup_restore</span>
                    <span>Mulai Kembalikan Data</span>
                </button>
            </form>
        </section>
    </div>

    {{-- Bagian Bawah: Riwayat Cadangan Otomatis (Pengaman) --}}
    <section class="rounded-xl border border-outline-variant/40 bg-surface-container-lowest overflow-hidden shadow-sm">
        <div class="px-5 py-4 bg-surface-container-low border-b border-surface-container">
            <h2 class="font-headline text-sm font-bold text-on-surface">Riwayat Cadangan Otomatis (Pengaman)</h2>
            <p class="text-xs text-on-surface-variant mt-1">
                Setiap kali Anda mengembalikan data, sistem otomatis menyimpan kondisi data terakhir di bawah ini. Jika ternyata Anda salah memilih file, data sebelumnya masih bisa diselamatkan.
            </p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-surface-container border-b border-outline-variant/40 text-[11px] font-semibold uppercase tracking-wider text-on-surface-variant">
                    <tr>
                        <th class="px-4 py-2.5">Nama File Cadangan</th>
                        <th class="px-4 py-2.5">Ukuran</th>
                        <th class="px-4 py-2.5">Waktu Disimpan</th>
                        <th class="px-4 py-2.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-surface-container">
                    @forelse ($safetyCheckpoints as $cp)
                        <tr class="even:bg-surface-container-low/40 hover:bg-surface-container-low transition-colors">
                            <td class="px-4 py-2.5 font-mono text-xs text-on-surface">{{ $cp['filename'] }}</td>
                            <td class="px-4 py-2.5 font-tabular-data text-xs text-on-surface-variant">{{ $cp['size_kb'] }} KB</td>
                            <td class="px-4 py-2.5 font-tabular-data text-xs text-on-surface-variant">{{ $cp['modified_at'] }}</td>
                            <td class="px-4 py-2.5 text-right">
                                <a href="{{ route('backups.safety.download', $cp['filename']) }}"
                                   class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg border border-outline-variant/60 bg-surface-container-lowest text-xs font-semibold text-primary hover:bg-surface-container">
                                    Unduh
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-6 text-center text-xs text-on-surface-variant">
                                Belum ada riwayat cadangan otomatis.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
