@extends('layouts.admin')

@section('title', 'Manajemen Kode Voucher VIP')

@section('content')
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="font-headline text-xl sm:text-2xl font-bold text-on-surface">Manajemen Kode Voucher VIP</h1>
            <p class="text-sm text-on-surface-variant mt-0.5">
                Buat dan bagikan kode voucher VIP kepada guru untuk mengaktifkan fitur <strong>Tiru Format Excel Sekolah Otomatis</strong>.
            </p>
        </div>
        <a href="{{ route('admin.users.index') }}"
           class="inline-flex items-center gap-1.5 rounded-lg border border-outline-variant bg-white px-3.5 py-2 text-xs font-semibold text-on-surface hover:bg-surface-container-low self-start sm:self-auto">
            <span>&larr; Kembali ke Akun Guru</span>
        </a>
    </div>

    @if (session('status'))
        <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800 flex items-center gap-2">
            <span class="material-symbols-outlined text-[20px] text-emerald-600">check_circle</span>
            <span>{{ session('status') }}</span>
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <div class="font-semibold mb-1">Periksa kembali isian kode voucher:</div>
            <ul class="list-disc pl-5 space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {{-- Form Buat Kode Voucher Baru --}}
        <section class="lg:col-span-4 rounded-xl border border-outline-variant/40 bg-surface-container-lowest p-5 shadow-sm">
            <div class="flex items-center gap-2 mb-3">
                <span class="material-symbols-outlined text-[22px] text-primary">confirmation_number</span>
                <h2 class="font-headline text-base font-bold text-on-surface">Buat Kode Voucher Baru</h2>
            </div>

            <form method="POST" action="{{ route('admin.vouchers.store') }}" class="space-y-3.5">
                @csrf

                <div>
                    <label for="v_code" class="block text-xs font-semibold text-on-surface mb-1">
                        Kode Voucher (Opsional)
                    </label>
                    <input type="text"
                           id="v_code"
                           name="code"
                           value="{{ old('code') }}"
                           maxlength="60"
                           placeholder="Misal: VIP-IBU-SPESIAL (Kosongkan = Otomatis)"
                           class="w-full rounded-lg border border-outline-variant bg-white px-3 py-2 text-sm uppercase focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none">
                    <p class="text-[11px] text-on-surface-variant mt-0.5">Gunakan huruf kapital, angka, dan tanda hubung.</p>
                </div>

                <div>
                    <label for="v_label" class="block text-xs font-semibold text-on-surface mb-1">
                        Nama / Keterangan Paket <span class="text-error">*</span>
                    </label>
                    <input type="text"
                           id="v_label"
                           name="label"
                           value="{{ old('label') }}"
                           required
                           maxlength="150"
                           placeholder="Contoh: Akses VIP Selamanya Khusus"
                           class="w-full rounded-lg border border-outline-variant bg-white px-3 py-2 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none">
                </div>

                <div>
                    <label for="v_package_type" class="block text-xs font-semibold text-on-surface mb-1">
                        Durasi Paket VIP <span class="text-error">*</span>
                    </label>
                    <select id="v_package_type"
                            name="package_type"
                            class="w-full rounded-lg border border-outline-variant bg-white px-3 py-2 text-sm focus:border-primary focus:outline-none">
                        <option value="lifetime" @selected(old('package_type') === 'lifetime')>VIP Selamanya (Tanpa Batas Waktu)</option>
                        <option value="30_days" @selected(old('package_type', '30_days') === '30_days')>Paket Pro 30 Hari</option>
                        <option value="180_days" @selected(old('package_type') === '180_days')>Paket Semester 180 Hari</option>
                    </select>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="v_max_uses" class="block text-xs font-semibold text-on-surface mb-1">
                            Kuota Pemakaian <span class="text-error">*</span>
                        </label>
                        <input type="number"
                               id="v_max_uses"
                               name="max_uses"
                               value="{{ old('max_uses', 1) }}"
                               required
                               min="1"
                               max="10000"
                               class="w-full rounded-lg border border-outline-variant bg-white px-3 py-2 text-sm focus:border-primary focus:outline-none">
                    </div>

                    <div>
                        <label for="v_expires_at" class="block text-xs font-semibold text-on-surface mb-1">
                            Batas Tukar (Opsional)
                        </label>
                        <input type="date"
                               id="v_expires_at"
                               name="expires_at"
                               value="{{ old('expires_at') }}"
                               class="w-full rounded-lg border border-outline-variant bg-white px-3 py-2 text-sm focus:border-primary focus:outline-none">
                    </div>
                </div>

                <button type="submit"
                        class="w-full inline-flex items-center justify-center gap-2 rounded-lg bg-primary-container px-4 py-2.5 text-sm font-semibold text-on-primary shadow-sm hover:bg-primary transition-colors cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">add_circle</span>
                    <span>Simpan Kode Voucher</span>
                </button>
            </form>
        </section>

        {{-- Tabel Daftar Kode Voucher --}}
        <section class="lg:col-span-8 rounded-xl border border-outline-variant/40 bg-surface-container-lowest p-5 shadow-sm">
            <div class="mb-4">
                <h2 class="font-headline text-base font-bold text-on-surface">Daftar Kode Voucher VIP</h2>
                <p class="text-xs text-on-surface-variant">Terdapat {{ $vouchers->count() }} kode voucher terdaftar.</p>
            </div>

            @if ($vouchers->isEmpty())
                <div class="rounded-xl border border-surface-container bg-surface-container-low p-6 text-center text-sm text-on-surface-variant">
                    Belum ada kode voucher VIP yang dibuat.
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-sm">
                        <thead>
                            <tr class="border-b border-outline-variant/50 bg-surface-container-low text-xs font-semibold text-on-surface-variant uppercase tracking-wider">
                                <th class="py-3 px-3">Kode Voucher</th>
                                <th class="py-3 px-3">Keterangan &amp; Durasi</th>
                                <th class="py-3 px-3">Kuota Terpakai</th>
                                <th class="py-3 px-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-outline-variant/30">
                            @foreach ($vouchers as $voucher)
                                <tr class="hover:bg-surface-container-low/50 align-middle">
                                    <td class="py-3.5 px-3">
                                        <div class="inline-flex items-center gap-2">
                                            <code class="rounded-md bg-secondary-container px-2.5 py-1 text-xs font-bold text-on-secondary-container tracking-wide">{{ $voucher->code }}</code>
                                            <button type="button"
                                                    data-copy-text="{{ $voucher->code }}"
                                                    class="rounded border border-outline-variant bg-white px-2 py-1 text-[11px] font-semibold text-primary hover:bg-surface-container-low cursor-pointer">
                                                Salin Kode
                                            </button>
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-3">
                                        <div class="font-semibold text-on-surface">{{ $voucher->label }}</div>
                                        <div class="text-xs text-on-surface-variant">
                                            @if ($voucher->is_lifetime)
                                                <span class="text-indigo-700 font-semibold">VIP Selamanya</span>
                                            @else
                                                <span>Durasi: {{ $voucher->duration_days }} Hari</span>
                                            @endif
                                            @if ($voucher->expires_at)
                                                &middot; Batas tukar: {{ $voucher->expires_at->format('d/m/Y') }}
                                            @endif
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-3">
                                        <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $voucher->isRedeemable() ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-700' }}">
                                            {{ $voucher->used_count }} / {{ $voucher->max_uses }}
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-3 text-right">
                                        <form method="POST"
                                              action="{{ route('admin.vouchers.destroy', $voucher->id) }}"
                                              data-confirm="Hapus kode voucher {{ $voucher->code }}?">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="rounded-lg border border-red-200 bg-red-50 px-2.5 py-1 text-xs font-semibold text-red-700 hover:bg-red-100 cursor-pointer">
                                                Hapus
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
@endsection
