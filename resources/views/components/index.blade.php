@extends('layouts.app')

@section('title', 'Komponen & Bobot Penilaian')

@section('content')
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-slate-900">Komponen &amp; Bobot Penilaian</h1>
            <p class="text-sm text-slate-600 mt-0.5">Atur komponen nilai (mis. Tugas, UTS, UAS) per kombinasi Kelas &amp; Mata Pelajaran. Total bobot wajib tepat <strong>100%</strong>.</p>
        </div>

        @if ($selectedClass && $selectedSubject)
            <a href="{{ route('grades.index', ['academic_year_id' => $selectedClass->academic_year_id, 'class_id' => $selectedClass->id, 'subject_id' => $selectedSubject->id]) }}"
               class="inline-flex items-center gap-2 self-start sm:self-auto rounded-lg bg-primary-container px-3.5 py-2 text-sm font-semibold text-on-primary rounded-lg shadow-sm hover:bg-primary transition-colors duration-150">
                <span>Buka Input Nilai</span>
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                </svg>
            </a>
        @endif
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

    {{-- Filter Kelas + Mata Pelajaran --}}
    <section class="mb-6 rounded-xl border border-outline-variant/40 bg-surface-container-lowest p-5 shadow-sm">
        @if ($classes->isEmpty() || $subjects->isEmpty())
            <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                Pastikan Anda sudah memiliki minimal 1 <a href="{{ route('classes.index') }}" class="font-semibold underline">Kelas</a> dan 1 <a href="{{ route('subjects.index') }}" class="font-semibold underline">Mata Pelajaran</a> terlebih dahulu.
            </div>
        @else
            <form method="GET" action="{{ route('components.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-[minmax(200px,1.4fr)_minmax(260px,2fr)_auto] gap-4 items-end">
                <div>
                    <label for="class_id" class="block text-xs font-medium text-slate-700 mb-1">Pilih Kelas</label>
                    <select id="class_id" name="class_id" data-autosubmit
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none">
                        @foreach ($classes as $class)
                            <option value="{{ $class->id }}" @selected($selectedClass?->id === $class->id)>
                                {{ $class->name }} @if ($class->academicYear) ({{ $class->academicYear->year_label }} {{ $class->academicYear->semester }}) @endif
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="subject_id" class="block text-xs font-medium text-slate-700 mb-1">Pilih Mata Pelajaran</label>
                    <select id="subject_id" name="subject_id" data-autosubmit
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none">
                        @foreach ($subjects as $subject)
                            <option value="{{ $subject->id }}" @selected($selectedSubject?->id === $subject->id)>
                                {{ $subject->name }} (KKM: {{ number_format((float) $subject->kkm, 2) }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:col-span-2 lg:col-span-1">
                    <button type="submit" class="w-full rounded-lg border border-slate-300 bg-slate-50 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100 cursor-pointer whitespace-nowrap">
                        Tampilkan
                    </button>
                </div>
            </form>
        @endif
    </section>

    @if ($selectedClass && $selectedSubject)
        {{-- Fitur 3: Salin Pengaturan Bobot dari Kelas Lain --}}
        @if ($copySources->isNotEmpty())
            <section class="mb-5 rounded-xl border border-surface-container bg-surface-container-low p-4">
                <form method="POST"
                      action="{{ route('components.copy') }}"
                      data-confirm="Salin komponen dan bobot dari kelas sumber? Komponen saat ini pada {{ $selectedClass->name }} — {{ $selectedSubject->name }} akan diganti (komponen lama tetap aman di arsip)."
                      class="flex flex-col sm:flex-row sm:items-end gap-3">
                    @csrf
                    <input type="hidden" name="target_class_id" value="{{ $selectedClass->id }}">
                    <input type="hidden" name="target_subject_id" value="{{ $selectedSubject->id }}">
                    <div class="flex-1">
                        <label for="source_pair" class="block text-xs font-semibold text-on-surface mb-1">
                            Salin Komponen &amp; Bobot dari Kelas Lain
                        </label>
                        <select id="source_pair" name="source_pair" required
                                class="w-full rounded-lg border border-outline-variant/60 bg-white px-3 py-2 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none">
                            <option value="">-- Pilih Kelas &amp; Mapel Sumber --</option>
                            @foreach ($copySources as $src)
                                <option value="{{ $src['class_id'] }}:{{ $src['subject_id'] }}">{{ $src['label'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit"
                            class="rounded-lg bg-primary-container px-4 py-2 text-sm font-semibold text-on-primary rounded-lg shadow-sm hover:bg-primary transition-colors duration-150 cursor-pointer shrink-0">
                        Salin Bobot
                    </button>
                </form>
            </section>
        @endif

        <section class="rounded-xl border border-outline-variant/40 bg-surface-container-lowest p-5 shadow-sm">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4 pb-4 border-b border-slate-200">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">
                        Bobot Nilai: {{ $selectedClass->name }} &mdash; {{ $selectedSubject->name }}
                    </h2>
                    <p class="text-xs text-slate-500 mt-0.5">
                        KKM: <strong>{{ number_format((float) $selectedSubject->kkm, 2) }}</strong> &middot;
                        Pembulatan: <strong>{{ $selectedSubject->roundingLabel() }}</strong>
                    </p>
                </div>

                {{-- Indikator Real-Time Total Bobot --}}
                <div id="weight-indicator"
                     class="inline-flex items-center gap-2 rounded-lg border px-3.5 py-2 text-sm font-semibold">
                    <span>Total Bobot:</span>
                    <span id="weight-total-text">{{ number_format($totalWeight, 2) }}%</span>
                    <span id="weight-status-label" class="text-xs font-medium"></span>
                </div>
            </div>

            <form method="POST" action="{{ route('components.save-batch') }}" id="components-form">
                @csrf
                <input type="hidden" name="class_id" value="{{ $selectedClass->id }}">
                <input type="hidden" name="subject_id" value="{{ $selectedSubject->id }}">

                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-surface-container border-b border-outline-variant/40 text-[11px] font-semibold uppercase tracking-wider text-on-surface-variant">
                            <tr>
                                <th class="px-3 py-2.5 w-12">No</th>
                                <th class="px-3 py-2.5">Nama Komponen Penilaian</th>
                                <th class="px-3 py-2.5 w-44">Bobot (%)</th>
                                <th class="px-3 py-2.5 w-24 text-right">Hapus</th>
                            </tr>
                        </thead>
                        <tbody id="components-tbody" class="divide-y divide-slate-100">
                            @php
                                $initialRows = old('components');
                                if (! is_array($initialRows)) {
                                    $initialRows = $components->map(fn ($c) => [
                                        'id' => $c->id,
                                        'name' => $c->name,
                                        'weight_percentage' => (float) $c->weight_percentage,
                                    ])->all();
                                }
                                if (empty($initialRows)) {
                                    $initialRows = [
                                        ['id' => '', 'name' => 'Tugas Harian', 'weight_percentage' => 30],
                                        ['id' => '', 'name' => 'UTS', 'weight_percentage' => 30],
                                        ['id' => '', 'name' => 'UAS', 'weight_percentage' => 40],
                                    ];
                                }
                            @endphp

                            @foreach ($initialRows as $idx => $row)
                                <tr class="component-row">
                                    <td class="px-3 py-2.5 text-slate-500 row-number">{{ $loop->iteration }}</td>
                                    <td class="px-3 py-2.5">
                                        <input type="hidden" name="components[{{ $idx }}][id]" value="{{ $row['id'] ?? '' }}">
                                        <input type="text"
                                               name="components[{{ $idx }}][name]"
                                               value="{{ $row['name'] ?? '' }}"
                                               required
                                               maxlength="100"
                                               placeholder="Contoh: Tugas Harian, Ulangan, UTS, UAS"
                                               class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none">
                                    </td>
                                    <td class="px-3 py-2.5">
                                        <div class="relative">
                                            <input type="number"
                                                   name="components[{{ $idx }}][weight_percentage]"
                                                   value="{{ $row['weight_percentage'] ?? '' }}"
                                                   step="0.01"
                                                   min="0.01"
                                                   max="100"
                                                   required
                                                   class="weight-input w-full rounded-lg border border-slate-300 px-3 py-1.5 pr-8 text-sm font-mono focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none">
                                            <span class="absolute right-3 top-1.5 text-slate-400 text-sm">%</span>
                                        </div>
                                    </td>
                                    <td class="px-3 py-2.5 text-right">
                                        <button type="button"
                                                class="remove-row-btn px-2.5 py-1 rounded border border-red-200 bg-red-50 text-xs font-medium text-red-700 hover:bg-red-100 cursor-pointer">
                                            Hapus
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-4 pt-4 border-t border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <button type="button"
                            id="add-component-btn"
                            class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-surface-container bg-surface-container-low px-3.5 py-2 text-sm font-semibold text-primary hover:bg-surface-container cursor-pointer">
                        <span>+ Tambah Komponen</span>
                    </button>

                    <button type="submit"
                            id="save-components-btn"
                            class="rounded-lg bg-primary-container px-5 py-2 text-sm font-semibold text-on-primary rounded-lg shadow-sm hover:bg-primary transition-colors duration-150 disabled:bg-slate-300 disabled:text-slate-500 disabled:cursor-not-allowed cursor-pointer">
                        Simpan Komponen &amp; Bobot (100%)
                    </button>
                </div>
            </form>
        </section>

        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const tbody = document.getElementById('components-tbody');
                const addBtn = document.getElementById('add-component-btn');
                const saveBtn = document.getElementById('save-components-btn');
                const indicator = document.getElementById('weight-indicator');
                const totalText = document.getElementById('weight-total-text');
                const statusLabel = document.getElementById('weight-status-label');
                let nextIndex = tbody.querySelectorAll('.component-row').length + 1;

                const updateTotalWeight = () => {
                    const inputs = tbody.querySelectorAll('.weight-input');
                    let sum = 0;
                    inputs.forEach((input) => {
                        const val = parseFloat(input.value);
                        if (!Number.isNaN(val)) {
                            sum += val;
                        }
                    });
                    sum = Math.round(sum * 100) / 100;

                    totalText.textContent = sum.toFixed(2) + '%';

                    indicator.className = 'inline-flex items-center gap-2 rounded-lg border px-3.5 py-2 text-sm font-semibold ';
                    if (Math.abs(sum - 100) <= 0.001 && inputs.length > 0) {
                        indicator.className += 'border-emerald-200 bg-emerald-50 text-emerald-800';
                        statusLabel.textContent = '(Valid — Siap Disimpan)';
                        saveBtn.disabled = false;
                    } else if (sum < 100) {
                        const diff = (100 - sum).toFixed(2);
                        indicator.className += 'border-amber-200 bg-amber-50 text-amber-900';
                        statusLabel.textContent = `(Kurang ${diff}%)`;
                        saveBtn.disabled = true;
                    } else {
                        const diff = (sum - 100).toFixed(2);
                        indicator.className += 'border-red-200 bg-red-50 text-red-800';
                        statusLabel.textContent = `(Kelebihan ${diff}%)`;
                        saveBtn.disabled = true;
                    }

                    // Perbarui nomor urut
                    tbody.querySelectorAll('.component-row').forEach((row, idx) => {
                        const numCell = row.querySelector('.row-number');
                        if (numCell) numCell.textContent = String(idx + 1);
                    });
                };

                tbody.addEventListener('input', (e) => {
                    if (e.target.classList.contains('weight-input')) {
                        updateTotalWeight();
                    }
                });

                tbody.addEventListener('click', (e) => {
                    if (e.target.classList.contains('remove-row-btn')) {
                        const rows = tbody.querySelectorAll('.component-row');
                        if (rows.length <= 1) {
                            alert('Minimal harus ada 1 komponen penilaian.');
                            return;
                        }
                        e.target.closest('.component-row').remove();
                        updateTotalWeight();
                    }
                });

                addBtn.addEventListener('click', () => {
                    const idx = nextIndex++;
                    const tr = document.createElement('tr');
                    tr.className = 'component-row';
                    tr.innerHTML = `
                        <td class="px-3 py-2.5 text-slate-500 row-number"></td>
                        <td class="px-3 py-2.5">
                            <input type="hidden" name="components[${idx}][id]" value="">
                            <input type="text" name="components[${idx}][name]" required maxlength="100"
                                   placeholder="Nama komponen baru"
                                   class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none">
                        </td>
                        <td class="px-3 py-2.5">
                            <div class="relative">
                                <input type="number" name="components[${idx}][weight_percentage]" step="0.01" min="0.01" max="100" required
                                       placeholder="0"
                                       class="weight-input w-full rounded-lg border border-slate-300 px-3 py-1.5 pr-8 text-sm font-mono focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none">
                                <span class="absolute right-3 top-1.5 text-slate-400 text-sm">%</span>
                            </div>
                        </td>
                        <td class="px-3 py-2.5 text-right">
                            <button type="button" class="remove-row-btn px-2.5 py-1 rounded border border-red-200 bg-red-50 text-xs font-medium text-red-700 hover:bg-red-100 cursor-pointer">
                                Hapus
                            </button>
                        </td>
                    `;
                    tbody.appendChild(tr);
                    updateTotalWeight();
                    tr.querySelector('input[type="text"]').focus();
                });

                updateTotalWeight();
            });
        </script>
    @endif
@endsection
