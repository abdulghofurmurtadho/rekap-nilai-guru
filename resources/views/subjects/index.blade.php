@extends('layouts.app')

@section('title', 'Mata Pelajaran & KKM')

@section('content')
    @php
        $roundingLabels = [
            'decimal_2' => '2 Desimal (78.46)',
            'decimal_1' => '1 Desimal (78.5)',
            'nearest_int' => 'Bilangan Bulat (79)',
        ];
    @endphp

    <div class="mb-6">
        <h1 class="text-xl font-bold text-slate-900">Mata Pelajaran &amp; Pengaturan KKM</h1>
        <p class="text-sm text-slate-600 mt-0.5">Atur daftar mata pelajaran, nilai KKM, serta aturan pembulatan nilai akhir.</p>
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

    {{-- Form Tambah Mapel --}}
    <section class="mb-6 rounded-xl border border-outline-variant/40 bg-surface-container-lowest p-5 shadow-sm">
        <h2 class="text-sm font-semibold text-slate-900 mb-3">Tambah Mata Pelajaran</h2>
        <form method="POST" action="{{ route('subjects.store') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
            @csrf
            <div class="sm:col-span-4">
                <label for="name" class="block text-xs font-medium text-slate-700 mb-1">Nama Mapel <span class="text-red-600">*</span></label>
                <input id="name" name="name" type="text" required maxlength="100"
                       value="{{ old('name') }}" placeholder="Contoh: Bahasa Indonesia"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none">
            </div>

            <div class="sm:col-span-2">
                <label for="code" class="block text-xs font-medium text-slate-700 mb-1">Kode</label>
                <input id="code" name="code" type="text" maxlength="20"
                       value="{{ old('code') }}" placeholder="BIN"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none">
            </div>

            <div class="sm:col-span-2">
                <label for="kkm" class="block text-xs font-medium text-slate-700 mb-1">KKM (0–100) <span class="text-red-600">*</span></label>
                <input id="kkm" name="kkm" type="number" step="0.01" min="0" max="100" required
                       value="{{ old('kkm', '75.00') }}"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none">
            </div>

            <div class="sm:col-span-2">
                <label for="rounding_mode" class="block text-xs font-medium text-slate-700 mb-1">Pembulatan <span class="text-red-600">*</span></label>
                <select id="rounding_mode" name="rounding_mode" required
                        class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none">
                    @foreach ($roundingLabels as $value => $label)
                        <option value="{{ $value }}" @selected(old('rounding_mode', 'decimal_2') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="sm:col-span-2">
                <button type="submit"
                        class="w-full rounded-lg bg-primary-container px-4 py-2 text-sm font-semibold text-on-primary rounded-lg shadow-sm hover:bg-primary transition-colors duration-150 cursor-pointer">
                    Simpan
                </button>
            </div>
        </form>
    </section>

    {{-- Tabel Daftar Mapel --}}
    <section class="rounded-xl border border-outline-variant/40 bg-surface-container-lowest overflow-hidden shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-surface-container border-b border-outline-variant/40 text-[11px] font-semibold uppercase tracking-wider text-on-surface-variant">
                    <tr>
                        <th class="px-4 py-3">Mata Pelajaran</th>
                        <th class="px-4 py-3">Kode</th>
                        <th class="px-4 py-3">KKM</th>
                        <th class="px-4 py-3">Mode Pembulatan</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($subjects as $subject)
                        <tr class="even:bg-surface-container-low/40 hover:bg-surface-container-low transition-colors">
                            <td class="px-4 py-3 font-medium text-slate-900">{{ $subject->name }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $subject->code ?: '-' }}</td>
                            <td class="px-4 py-3 font-semibold text-primary">{{ number_format((float) $subject->kkm, 2) }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ $roundingLabels[$subject->rounding_mode] ?? $subject->rounding_mode }}</td>
                            <td class="px-4 py-3 text-right">
                                <div class="inline-flex flex-wrap items-center justify-end gap-2">
                                    <details class="relative inline-block text-left">
                                        <summary class="list-none px-2.5 py-1 rounded border border-slate-300 text-xs font-medium text-slate-700 hover:bg-slate-100 cursor-pointer">
                                            Edit
                                        </summary>
                                        <div class="mt-2 p-3 rounded-lg border border-slate-200 bg-white shadow-sm w-72 text-left">
                                            <form method="POST" action="{{ route('subjects.update', $subject->id) }}" class="space-y-2.5">
                                                @csrf
                                                @method('PUT')
                                                <div>
                                                    <label class="block text-xs font-medium text-slate-700 mb-1">Nama Mapel</label>
                                                    <input name="name" type="text" required maxlength="100" value="{{ $subject->name }}"
                                                           class="w-full rounded border border-slate-300 px-2.5 py-1.5 text-xs">
                                                </div>
                                                <div class="grid grid-cols-2 gap-2">
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-700 mb-1">Kode</label>
                                                        <input name="code" type="text" maxlength="20" value="{{ $subject->code }}"
                                                               class="w-full rounded border border-slate-300 px-2.5 py-1.5 text-xs">
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-700 mb-1">KKM</label>
                                                        <input name="kkm" type="number" step="0.01" min="0" max="100" required value="{{ $subject->kkm }}"
                                                               class="w-full rounded border border-slate-300 px-2.5 py-1.5 text-xs">
                                                    </div>
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-medium text-slate-700 mb-1">Mode Pembulatan</label>
                                                    <select name="rounding_mode" required class="w-full rounded border border-slate-300 px-2.5 py-1.5 text-xs bg-white">
                                                        @foreach ($roundingLabels as $value => $label)
                                                            <option value="{{ $value }}" @selected($subject->rounding_mode === $value)>{{ $label }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <button type="submit" class="w-full rounded bg-primary-container px-3 py-1.5 text-xs font-semibold text-on-primary rounded-lg shadow-sm hover:bg-primary transition-colors duration-150 cursor-pointer">
                                                    Simpan Perubahan
                                                </button>
                                            </form>
                                        </div>
                                    </details>

                                    <form method="POST" action="{{ route('subjects.destroy', $subject->id) }}"
                                          data-confirm="Pindahkan mata pelajaran {{ $subject->name }} ke Tong Sampah?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="px-2.5 py-1 rounded border border-red-200 bg-red-50 text-xs font-medium text-red-700 hover:bg-red-100 cursor-pointer">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-slate-500">
                                Belum ada mata pelajaran. Tambahkan mata pelajaran pertama Anda di atas.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($subjects->hasPages())
            <div class="px-4 py-3 border-t border-slate-200">
                {{ $subjects->links() }}
            </div>
        @endif
    </section>
@endsection
