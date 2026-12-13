@extends('layouts.app')

@section('title', 'Input & Rekap Nilai')

@section('content')
    <div class="mb-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-slate-900">Input &amp; Rekap Nilai (Spreadsheet)</h1>
            <p class="text-sm text-slate-600 mt-0.5">Gunakan tombol <kbd class="px-1 py-0.5 text-xs bg-slate-100 border border-slate-300 rounded">Enter</kbd>, <kbd class="px-1 py-0.5 text-xs bg-slate-100 border border-slate-300 rounded">Tab</kbd>, atau panah keyboard untuk berpindah sel. Perubahan otomatis disimpan sebagai draf lokal.</p>
        </div>

        @if ($selectedClass && $selectedSubject)
            <div class="flex flex-wrap items-center gap-2 self-start sm:self-auto">
                <a href="{{ route('reports.export.excel', ['class_id' => $selectedClass->id, 'subject_id' => $selectedSubject->id]) }}"
                   class="inline-flex items-center gap-1.5 rounded-lg border border-outline-variant bg-white px-3 py-2 text-xs font-semibold text-on-surface hover:bg-surface-container-low">
                    <span>Download Excel (Format Standar)</span>
                </a>
                @if (Auth::user()?->canAccessProFeatures() && isset($schoolTemplates) && $schoolTemplates->isNotEmpty())
                    <form method="GET" action="{{ route('school-templates.export') }}" class="inline-flex items-center gap-1.5">
                        <input type="hidden" name="class_id" value="{{ $selectedClass->id }}">
                        <input type="hidden" name="subject_id" value="{{ $selectedSubject->id }}">
                        @if ($schoolTemplates->count() > 1)
                            <select name="template_id"
                                    aria-label="Pilih Template Format Sekolah"
                                    class="rounded-lg border border-outline-variant bg-white px-2.5 py-1.5 text-xs font-medium text-on-surface focus:border-primary focus:outline-none">
                                @foreach ($schoolTemplates as $tpl)
                                    <option value="{{ $tpl->id }}">{{ $tpl->name }}</option>
                                @endforeach
                            </select>
                        @else
                            <input type="hidden" name="template_id" value="{{ $schoolTemplates->first()->id }}">
                        @endif
                        <button type="submit"
                                class="inline-flex items-center gap-1 rounded-lg bg-tertiary-container px-3 py-2 text-xs font-semibold text-white hover:bg-tertiary cursor-pointer shadow-sm">
                            <span>Download Excel (Format Sekolah Sendiri)</span>
                        </button>
                    </form>
                @else
                    <a href="{{ route('school-templates.index') }}"
                       class="inline-flex items-center gap-1.5 rounded-lg border border-indigo-200 bg-indigo-50 px-3 py-2 text-xs font-semibold text-indigo-800 hover:bg-indigo-100">
                        <span>Download Excel (Format Sekolah Sendiri)</span>
                    </a>
                @endif
                <a href="{{ route('reports.index', ['academic_year_id' => $selectedClass->academic_year_id, 'class_id' => $selectedClass->id, 'subject_id' => $selectedSubject->id]) }}"
                   class="inline-flex items-center gap-1.5 rounded-lg border border-surface-container bg-surface-container-low px-3 py-2 text-xs font-semibold text-primary hover:bg-surface-container">
                    <span>Deskripsi Rapor &amp; Export</span>
                </a>
                <a href="{{ route('components.index', ['class_id' => $selectedClass->id, 'subject_id' => $selectedSubject->id]) }}"
                   class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100">
                    <span>Atur Bobot Komponen</span>
                </a>
            </div>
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

    {{-- Toast pemberitahuan simpan / error jaringan --}}
    <div id="grade-toast" class="hidden mb-4 rounded-lg border px-4 py-3 text-sm font-medium" role="status" aria-live="polite"></div>

    {{-- Banner pemulihan draf lokal --}}
    <div id="draft-banner" class="hidden mb-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <span id="draft-banner-text">Draf nilai lokal yang belum tersimpan ke server telah dipulihkan.</span>
        <button type="button" id="discard-draft-btn" class="text-xs font-semibold text-amber-900 underline self-start sm:self-auto cursor-pointer">
            Buang Draf Lokal
        </button>
    </div>

    {{-- Filter Tahun Ajaran, Kelas, Mata Pelajaran --}}
    <section class="mb-5 rounded-xl border border-outline-variant/40 bg-surface-container-lowest p-4 shadow-sm">
        <form method="GET" action="{{ route('grades.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-[minmax(205px,1.35fr)_minmax(120px,0.85fr)_minmax(280px,2.2fr)_auto] gap-3 items-end">
            <div>
                <label for="academic_year_id" class="block text-xs font-medium text-slate-700 mb-1">Tahun Ajaran</label>
                <select id="academic_year_id" name="academic_year_id" data-autosubmit
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none">
                    @foreach ($academicYears as $year)
                        <option value="{{ $year->id }}" @selected((string) $selectedYearId === (string) $year->id)>
                            {{ $year->year_label }} ({{ $year->semester }}) {{ $year->is_active ? '— Aktif' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="class_id" class="block text-xs font-medium text-slate-700 mb-1">Kelas</label>
                <select id="class_id" name="class_id" data-autosubmit
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none">
                    @forelse ($classes as $class)
                        <option value="{{ $class->id }}" @selected($selectedClass?->id === $class->id)>{{ $class->name }}</option>
                    @empty
                        <option value="">Belum ada kelas</option>
                    @endforelse
                </select>
            </div>

            <div>
                <label for="subject_id" class="block text-xs font-medium text-slate-700 mb-1">Mata Pelajaran</label>
                <select id="subject_id" name="subject_id" data-autosubmit
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none">
                    @forelse ($subjects as $subject)
                        <option value="{{ $subject->id }}" @selected($selectedSubject?->id === $subject->id)>
                            {{ $subject->name }} (KKM {{ number_format((float) $subject->kkm, 2) }})
                        </option>
                    @empty
                        <option value="">Belum ada mapel</option>
                    @endforelse
                </select>
            </div>

            <div>
                <button type="submit" class="w-full rounded-lg border border-slate-300 bg-slate-50 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100 cursor-pointer whitespace-nowrap">
                    Muat Tabel
                </button>
            </div>
        </form>
    </section>

    @if (! $selectedClass || ! $selectedSubject)
        <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-4 text-sm text-amber-900">
            Silakan pastikan minimal ada 1 Tahun Ajaran, 1 Kelas, dan 1 Mata Pelajaran terlebih dahulu.
        </div>
    @else
        {{-- Peringatan jika total bobot != 100% --}}
        @if (! $weightValid)
            <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-4 text-sm text-red-900 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <strong>Finalisasi nilai terkunci:</strong> Total bobot komponen untuk <strong>{{ $selectedClass->name }} — {{ $selectedSubject->name }}</strong> saat ini <strong>{{ number_format($totalWeight, 2) }}%</strong> (wajib tepat 100%).
                </div>
                <a href="{{ route('components.index', ['class_id' => $selectedClass->id, 'subject_id' => $selectedSubject->id]) }}"
                   class="inline-flex shrink-0 rounded-lg bg-red-700 px-3.5 py-2 text-xs font-semibold text-white hover:bg-red-800">
                    Atur Bobot Sekarang
                </a>
            </div>
        @endif

        {{-- Ringkasan Statistik Kelas --}}
        <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 mb-5">
            <div class="rounded-xl border border-outline-variant/40 bg-surface-container-lowest p-3.5 shadow-sm">
                <div class="text-[11px] font-medium uppercase text-slate-500">Rata-rata Kelas</div>
                <div id="stat-average" class="mt-1 text-xl font-bold text-slate-900">
                    {{ $stats['average'] !== null ? number_format($stats['average'], 2) : '-' }}
                </div>
            </div>
            <div class="rounded-xl border border-outline-variant/40 bg-surface-container-lowest p-3.5 shadow-sm">
                <div class="text-[11px] font-medium uppercase text-slate-500">Nilai Tertinggi</div>
                <div id="stat-highest" class="mt-1 text-xl font-bold text-primary">
                    {{ $stats['highest'] !== null ? number_format($stats['highest'], 2) : '-' }}
                </div>
            </div>
            <div class="rounded-xl border border-outline-variant/40 bg-surface-container-lowest p-3.5 shadow-sm">
                <div class="text-[11px] font-medium uppercase text-slate-500">Nilai Terendah</div>
                <div id="stat-lowest" class="mt-1 text-xl font-bold text-slate-700">
                    {{ $stats['lowest'] !== null ? number_format($stats['lowest'], 2) : '-' }}
                </div>
            </div>
            <div class="rounded-xl border border-emerald-200 bg-emerald-50/50 p-3.5">
                <div class="text-[11px] font-medium uppercase text-emerald-700">Tuntas (&ge; {{ number_format((float) $selectedSubject->kkm, 0) }})</div>
                <div id="stat-tuntas" class="mt-1 text-xl font-bold text-emerald-800">{{ $stats['tuntas_count'] }}</div>
            </div>
            <div class="rounded-xl border border-red-200 bg-red-50/50 p-3.5">
                <div class="text-[11px] font-medium uppercase text-red-700">Remedial (&lt; {{ number_format((float) $selectedSubject->kkm, 0) }})</div>
                <div id="stat-remedial" class="mt-1 text-xl font-bold text-red-800">{{ $stats['remedial_count'] }}</div>
            </div>
        </div>

        {{-- Toolbar Filter Cepat & Tombol Simpan Semua Nilai --}}
        <div class="mb-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div class="flex flex-wrap items-center gap-1.5">
                @php
                    $baseQuery = [
                        'academic_year_id' => $selectedYearId,
                        'class_id' => $selectedClass->id,
                        'subject_id' => $selectedSubject->id,
                    ];
                @endphp
                <a href="{{ route('grades.index', array_merge($baseQuery, ['status' => 'all'])) }}"
                   class="px-3 py-1.5 rounded-lg text-xs font-semibold border {{ $statusFilter === 'all' ? 'bg-primary-container text-on-primary border-primary-container' : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-50' }}">
                    Semua Siswa ({{ $stats['total_students'] }})
                </a>
                <a href="{{ route('grades.index', array_merge($baseQuery, ['status' => 'remedial'])) }}"
                   class="px-3 py-1.5 rounded-lg text-xs font-semibold border {{ $statusFilter === 'remedial' ? 'bg-red-700 text-white border-red-700' : 'bg-white text-red-700 border-red-200 hover:bg-red-50' }}">
                    Remedial Saja ({{ $stats['remedial_count'] }})
                </a>
                <a href="{{ route('grades.index', array_merge($baseQuery, ['status' => 'incomplete'])) }}"
                   class="px-3 py-1.5 rounded-lg text-xs font-semibold border {{ $statusFilter === 'incomplete' ? 'bg-amber-600 text-white border-amber-600' : 'bg-white text-amber-800 border-amber-200 hover:bg-amber-50' }}">
                    Belum Lengkap ({{ $stats['incomplete_count'] }})
                </a>
            </div>

            <div class="flex items-center gap-3">
                <span id="unsaved-indicator" class="hidden text-xs font-semibold text-amber-700">
                    &bull; Ada perubahan belum disimpan
                </span>

                <button type="button"
                        id="save-scores-btn"
                        @disabled(! $weightValid || $students->isEmpty())
                        class="rounded-lg bg-primary-container px-4 py-2 text-sm font-semibold text-on-primary rounded-lg shadow-sm hover:bg-primary transition-colors duration-150 disabled:bg-slate-300 disabled:text-slate-500 disabled:cursor-not-allowed cursor-pointer">
                    Simpan Semua Nilai
                </button>
            </div>
        </div>

        {{-- Bar Isi Nilai Massal (tersembunyi sampai tombol "Isi Kosong" diklik) --}}
        <div id="bulk-fill-bar" class="hidden mb-3 rounded-xl border border-surface-container bg-surface-container-low px-4 py-3 flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2 text-sm text-on-surface">
                <span class="font-semibold">Isi Nilai Massal:</span>
                <span id="bulk-fill-label" class="text-primary"></span>
                <input type="number"
                       id="bulk-fill-input"
                       min="0"
                       max="100"
                       step="0.01"
                       placeholder="0 - 100"
                       class="w-24 rounded-lg border border-outline-variant bg-white px-2.5 py-1 text-sm font-mono focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none">
                <button type="button"
                        id="bulk-fill-apply-btn"
                        class="rounded-lg bg-primary-container px-3 py-1 text-xs font-semibold text-on-primary rounded-lg shadow-sm hover:bg-primary transition-colors duration-150 cursor-pointer">
                    Terapkan ke Sel Kosong
                </button>
            </div>
            <button type="button"
                    id="bulk-fill-close-btn"
                    class="text-xs font-semibold text-slate-600 hover:text-slate-900 cursor-pointer">
                Tutup
            </button>
        </div>

        {{-- Matriks Tabel Spreadsheet --}}
        <section class="rounded-xl border border-outline-variant/40 bg-surface-container-lowest overflow-hidden shadow-sm">
            <div class="overflow-x-auto">
                <table id="spreadsheet-table" class="w-full text-sm text-left border-collapse">
                    <thead class="bg-surface-container border-b border-outline-variant/40 text-[11px] font-semibold uppercase tracking-wider text-on-surface-variant">
                        <tr>
                            <th class="px-3 py-3 border-r border-slate-200 w-10 text-center">No</th>
                            <th class="px-3 py-3 border-r border-slate-200 w-28">NIS</th>
                            <th class="px-3 py-3 border-r border-slate-200 min-w-48">Nama Siswa</th>
                            @foreach ($components as $comp)
                                <th class="px-2 py-2.5 border-r border-slate-200 text-center min-w-28">
                                    <div>{{ $comp->name }}</div>
                                    <div class="text-[11px] font-normal text-primary">({{ number_format((float) $comp->weight_percentage, 0) }}%)</div>
                                    @if ($weightValid && $students->isNotEmpty())
                                        <button type="button"
                                                data-bulk-fill-btn="{{ $comp->id }}"
                                                data-component-name="{{ $comp->name }}"
                                                class="mt-1 inline-block rounded border border-outline-variant/60 bg-white px-1.5 py-0.5 text-[10px] font-semibold normal-case text-primary hover:bg-surface-container-low cursor-pointer">
                                            Isi Kosong
                                        </button>
                                    @endif
                                </th>
                            @endforeach
                            <th class="px-3 py-3 border-r border-slate-200 text-center w-28 bg-surface-container-highest/60">Nilai Akhir</th>
                            <th class="px-3 py-3 text-center w-44 bg-surface-container-highest/60">Status KKM &amp; Remedial</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse ($students as $rowIdx => $student)
                            @php
                                $summary = $summariesMap[$student->id] ?? [
                                    'original_score' => null,
                                    'remedial_score' => null,
                                    'remedial_rule' => $selectedSubject->remedial_rule ?? 'cap_kkm',
                                    'final_score' => null,
                                    'status' => 'BELUM_LENGKAP',
                                    'is_remedial_passed' => false,
                                ];
                                $decimals = $selectedSubject->rounding_mode === 'nearest_int' ? 0 : ($selectedSubject->rounding_mode === 'decimal_1' ? 1 : 2);
                                $needsRemedialOption = $summary['original_score'] !== null && (float) $summary['original_score'] < (float) $selectedSubject->kkm;
                            @endphp
                            <tr data-student-id="{{ $student->id }}" class="even:bg-surface-container-low/40 hover:bg-surface-container-low transition-colors">
                                <td class="px-3 py-2 border-r border-slate-200 text-center text-xs text-slate-500">{{ $rowIdx + 1 }}</td>
                                <td class="px-3 py-2 border-r border-slate-200 font-mono text-xs text-slate-700">{{ $student->student_code }}</td>
                                <td class="px-3 py-2 border-r border-slate-200 font-medium text-slate-900">{{ $student->full_name }}</td>

                                @foreach ($components as $colIdx => $comp)
                                    @php
                                        $cellVal = $scoreMatrix[$student->id][$comp->id] ?? null;
                                    @endphp
                                    <td class="p-0 border-r border-slate-200">
                                        <input type="text"
                                               inputmode="decimal"
                                               data-row="{{ $rowIdx }}"
                                               data-col="{{ $colIdx }}"
                                               data-student-id="{{ $student->id }}"
                                               data-component-id="{{ $comp->id }}"
                                               value="{{ $cellVal !== null ? rtrim(rtrim(number_format($cellVal, 2, '.', ''), '0'), '.') : '' }}"
                                               placeholder="-"
                                               @disabled(! $weightValid)
                                               aria-label="Nilai {{ $comp->name }} untuk {{ $student->full_name }}"
                                               class="score-cell w-full h-11 px-2 text-center font-mono text-[15px] bg-transparent focus:bg-surface-container-lowest focus:ring-2 focus:ring-inset focus:ring-primary focus:outline-none disabled:bg-slate-100 disabled:text-slate-400">
                                    </td>
                                @endforeach

                                <td class="px-3 py-2 border-r border-slate-200 text-center font-mono bg-slate-50/60">
                                    <div class="font-bold text-slate-900 final-score-cell">
                                        {{ $summary['final_score'] !== null ? number_format((float) $summary['final_score'], $decimals) : '-' }}
                                    </div>
                                    @if ($summary['remedial_score'] !== null)
                                        <div class="text-[10px] text-slate-500">
                                            Asli: {{ number_format((float) $summary['original_score'], $decimals) }} &middot; Rem: {{ number_format((float) $summary['remedial_score'], $decimals) }}
                                        </div>
                                    @endif
                                </td>
                                <td class="px-3 py-2 text-center bg-slate-50/60">
                                    <div class="status-cell">
                                        @if (! empty($summary['is_remedial_passed']))
                                            <span class="inline-flex rounded-full bg-teal-100 px-2 py-0.5 text-[11px] font-semibold text-teal-800">TUNTAS (REMEDIAL)</span>
                                        @elseif ($summary['status'] === 'TUNTAS')
                                            <span class="inline-flex rounded-full bg-tertiary-fixed px-2.5 py-0.5 text-xs font-semibold text-on-tertiary-fixed">TUNTAS</span>
                                        @elseif ($summary['status'] === 'REMEDIAL')
                                            <span class="inline-flex rounded-full bg-error-container px-2.5 py-0.5 text-xs font-semibold text-on-error-container">REMEDIAL</span>
                                        @else
                                            <span class="inline-flex rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-800">BELUM LENGKAP</span>
                                        @endif
                                    </div>

                                    @if ($needsRemedialOption)
                                        <details class="mt-1.5 text-left inline-block">
                                            <summary class="list-none text-[11px] font-semibold text-primary hover:underline cursor-pointer text-center">
                                                {{ $summary['remedial_score'] !== null ? 'Ubah Remedial' : '+ Input Remedial' }}
                                            </summary>
                                            <form method="POST" action="{{ route('grades.remedial.save') }}" class="mt-2 p-2.5 rounded-lg border border-slate-200 bg-white shadow-xs w-52 space-y-2">
                                                @csrf
                                                <input type="hidden" name="class_id" value="{{ $selectedClass->id }}">
                                                <input type="hidden" name="subject_id" value="{{ $selectedSubject->id }}">
                                                <input type="hidden" name="student_id" value="{{ $student->id }}">
                                                <div class="text-[11px] text-slate-500">
                                                    Nilai Murni: <strong class="text-slate-800">{{ number_format((float) $summary['original_score'], $decimals) }}</strong> (KKM {{ number_format((float) $selectedSubject->kkm, 0) }})
                                                </div>
                                                <div>
                                                    <label class="block text-[11px] font-medium text-slate-700 mb-0.5">Nilai Remedial (0–100)</label>
                                                    <input type="number" name="remedial_score" step="0.01" min="0" max="100"
                                                           value="{{ $summary['remedial_score'] !== null ? $summary['remedial_score'] : '' }}"
                                                           placeholder="Kosongkan untuk reset"
                                                           class="w-full rounded border border-slate-300 px-2 py-1 text-xs font-mono">
                                                </div>
                                                <div>
                                                    <label class="block text-[11px] font-medium text-slate-700 mb-0.5">Aturan Perhitungan</label>
                                                    <select name="remedial_rule" class="w-full rounded border border-slate-300 bg-white px-2 py-1 text-xs">
                                                        <option value="cap_kkm" @selected(($summary['remedial_rule'] ?? 'cap_kkm') === 'cap_kkm')>Mentok KKM ({{ number_format((float) $selectedSubject->kkm, 0) }})</option>
                                                        <option value="highest" @selected(($summary['remedial_rule'] ?? '') === 'highest')>Ambil Nilai Tertinggi</option>
                                                    </select>
                                                </div>
                                                <button type="submit" class="w-full rounded bg-primary-container px-2.5 py-1 text-xs font-semibold text-on-primary rounded-lg shadow-sm hover:bg-primary transition-colors duration-150 cursor-pointer">
                                                    Simpan Remedial
                                                </button>
                                            </form>
                                        </details>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $components->count() + 5 }}" class="px-4 py-8 text-center text-slate-500">
                                    @if ($statusFilter === 'remedial')
                                        Tidak ada siswa berstatus Remedial pada kelas ini.
                                    @elseif ($statusFilter === 'incomplete')
                                        Seluruh siswa sudah memiliki nilai lengkap.
                                    @else
                                        Belum ada siswa di kelas {{ $selectedClass->name }}.
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        @if ($weightValid && $students->isNotEmpty())
            <script>
                document.addEventListener('DOMContentLoaded', () => {
                    const userId = {{ Auth::id() }};
                    const classId = {{ $selectedClass->id }};
                    const subjectId = {{ $selectedSubject->id }};
                    const roundingMode = @json($selectedSubject->rounding_mode);
                    const saveUrl = @json(route('grades.save'));
                    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

                    // Key localStorage wajib sesuai spesifikasi PRD 3.1
                    const draftKey = `draft_scores_${userId}_${classId}_${subjectId}`;

                    const table = document.getElementById('spreadsheet-table');
                    const cells = Array.from(table.querySelectorAll('.score-cell'));
                    const saveBtn = document.getElementById('save-scores-btn');
                    const toast = document.getElementById('grade-toast');
                    const draftBanner = document.getElementById('draft-banner');
                    const discardDraftBtn = document.getElementById('discard-draft-btn');
                    const unsavedIndicator = document.getElementById('unsaved-indicator');

                    let hasUnsavedChanges = false;

                    const showToast = (message, type) => {
                        toast.textContent = message;
                        toast.className = 'mb-4 rounded-lg border px-4 py-3 text-sm font-medium ';
                        if (type === 'success') {
                            toast.className += 'border-emerald-200 bg-emerald-50 text-emerald-800';
                        } else if (type === 'warning') {
                            toast.className += 'border-amber-200 bg-amber-50 text-amber-900';
                        } else {
                            toast.className += 'border-red-200 bg-red-50 text-red-800';
                        }
                    };

                    const setUnsavedState = (dirty) => {
                        hasUnsavedChanges = dirty;
                        unsavedIndicator.classList.toggle('hidden', !dirty);
                    };

                    // Validasi sel: hanya angka 0..100 atau kosong (NULL)
                    const validateCell = (input) => {
                        const raw = input.value.trim().replace(',', '.');
                        if (raw === '') {
                            input.classList.remove('bg-red-50', 'text-red-700');
                            return { valid: true, value: '' };
                        }
                        if (!/^\d+(\.\d{0,2})?$/.test(raw)) {
                            input.classList.add('bg-red-50', 'text-red-700');
                            return { valid: false, value: raw };
                        }
                        const num = parseFloat(raw);
                        if (Number.isNaN(num) || num < 0 || num > 100) {
                            input.classList.add('bg-red-50', 'text-red-700');
                            return { valid: false, value: raw };
                        }
                        input.classList.remove('bg-red-50', 'text-red-700');
                        return { valid: true, value: raw };
                    };

                    const collectDraftPayload = () => {
                        const data = {};
                        cells.forEach((cell) => {
                            const sId = cell.dataset.studentId;
                            const cId = cell.dataset.componentId;
                            if (!data[sId]) data[sId] = {};
                            data[sId][cId] = cell.value.trim().replace(',', '.');
                        });
                        return data;
                    };

                    const readDraft = () => {
                        try {
                            const parsed = JSON.parse(localStorage.getItem(draftKey) || '{}');
                            return parsed && typeof parsed === 'object' && !Array.isArray(parsed) ? parsed : {};
                        } catch (_) {
                            return {};
                        }
                    };

                    // Gabungkan (merge) dengan draf lama agar draf siswa yang sedang tersaring (filter) tidak hilang
                    const persistDraft = () => {
                        try {
                            const merged = readDraft();
                            cells.forEach((cell) => {
                                const sId = cell.dataset.studentId;
                                const cId = cell.dataset.componentId;
                                if (!merged[sId] || typeof merged[sId] !== 'object') merged[sId] = {};
                                merged[sId][cId] = cell.value.trim().replace(',', '.');
                            });
                            localStorage.setItem(draftKey, JSON.stringify(merged));
                        } catch (_) {
                            // Abaikan jika storage browser penuh
                        }
                    };

                    // Setelah simpan sukses, hanya hapus draf siswa yang benar-benar tersimpan ke server
                    const clearSavedDraft = (savedScores) => {
                        try {
                            const draft = readDraft();
                            Object.keys(savedScores).forEach((sId) => {
                                delete draft[sId];
                            });
                            if (Object.keys(draft).length === 0) {
                                localStorage.removeItem(draftKey);
                            } else {
                                localStorage.setItem(draftKey, JSON.stringify(draft));
                            }
                        } catch (_) {
                            localStorage.removeItem(draftKey);
                        }
                    };

                    // Pulihkan draf lokal bila tersedia
                    const restoreDraftIfExists = () => {
                        try {
                            const saved = localStorage.getItem(draftKey);
                            if (!saved) return;
                            const parsed = JSON.parse(saved);
                            let restoredCount = 0;

                            cells.forEach((cell) => {
                                const sId = cell.dataset.studentId;
                                const cId = cell.dataset.componentId;
                                if (parsed[sId] && Object.prototype.hasOwnProperty.call(parsed[sId], cId)) {
                                    const draftVal = String(parsed[sId][cId]);
                                    if (draftVal !== cell.value) {
                                        cell.value = draftVal;
                                        validateCell(cell);
                                        restoredCount++;
                                    }
                                }
                            });

                            if (restoredCount > 0) {
                                draftBanner.classList.remove('hidden');
                                setUnsavedState(true);
                            }
                        } catch (_) {
                            localStorage.removeItem(draftKey);
                        }
                    };

                    // Tolak karakter selain angka/titik/koma secara langsung
                    cells.forEach((cell) => {
                        cell.addEventListener('input', () => {
                            const cleaned = cell.value.replace(/[^0-9.,]/g, '');
                            if (cleaned !== cell.value) {
                                cell.value = cleaned;
                            }
                            validateCell(cell);
                            setUnsavedState(true);
                            persistDraft();
                        });

                        // Navigasi ala spreadsheet dengan Enter & tombol panah
                        cell.addEventListener('keydown', (e) => {
                            const row = parseInt(cell.dataset.row, 10);
                            const col = parseInt(cell.dataset.col, 10);
                            let targetRow = row;
                            let targetCol = col;

                            if (e.key === 'Enter' || e.key === 'ArrowDown') {
                                e.preventDefault();
                                targetRow = row + 1;
                            } else if (e.key === 'ArrowUp') {
                                e.preventDefault();
                                targetRow = row - 1;
                            } else if (e.key === 'ArrowRight' && cell.selectionStart === cell.value.length) {
                                e.preventDefault();
                                targetCol = col + 1;
                            } else if (e.key === 'ArrowLeft' && cell.selectionStart === 0) {
                                e.preventDefault();
                                targetCol = col - 1;
                            } else {
                                return;
                            }

                            const nextCell = table.querySelector(`.score-cell[data-row="${targetRow}"][data-col="${targetCol}"]`);
                            if (nextCell) {
                                nextCell.focus();
                                nextCell.select();
                            }
                        });
                    });

                    discardDraftBtn.addEventListener('click', () => {
                        localStorage.removeItem(draftKey);
                        setUnsavedState(false);
                        window.location.reload();
                    });

                    // Peringatan beforeunload jika ada perubahan belum disimpan
                    window.addEventListener('beforeunload', (e) => {
                        if (hasUnsavedChanges) {
                            e.preventDefault();
                            e.returnValue = '';
                        }
                    });

                    const formatFinalScore = (val) => {
                        if (val === null || val === undefined) return '-';
                        const num = Number(val);
                        if (roundingMode === 'nearest_int') return num.toFixed(0);
                        if (roundingMode === 'decimal_1') return num.toFixed(1);
                        return num.toFixed(2);
                    };

                    const renderStatusBadge = (status) => {
                        if (status === 'TUNTAS') {
                            return '<span class="inline-flex rounded-full bg-tertiary-fixed px-2.5 py-0.5 text-xs font-semibold text-on-tertiary-fixed">TUNTAS</span>';
                        }
                        if (status === 'REMEDIAL') {
                            return '<span class="inline-flex rounded-full bg-error-container px-2.5 py-0.5 text-xs font-semibold text-on-error-container">REMEDIAL</span>';
                        }
                        return '<span class="inline-flex rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-800">BELUM LENGKAP</span>';
                    };

                    saveBtn.addEventListener('click', async () => {
                        const scores = {};
                        let invalidCount = 0;

                        cells.forEach((cell) => {
                            const check = validateCell(cell);
                            if (!check.valid) {
                                invalidCount++;
                            }
                            const sId = cell.dataset.studentId;
                            const cId = cell.dataset.componentId;
                            if (!scores[sId]) scores[sId] = {};
                            scores[sId][cId] = check.value === '' ? null : check.value;
                        });

                        if (invalidCount > 0) {
                            showToast(`Terdapat ${invalidCount} sel nilai yang tidak valid (harus angka 0 sampai 100). Perbaiki sel berwarna merah sebelum menyimpan.`, 'error');
                            return;
                        }

                        saveBtn.disabled = true;
                        const originalText = saveBtn.textContent;
                        saveBtn.textContent = 'Menyimpan...';

                        try {
                            const response = await fetch(saveUrl, {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': csrfToken,
                                },
                                body: JSON.stringify({
                                    class_id: classId,
                                    subject_id: subjectId,
                                    scores: scores,
                                }),
                            });

                            const payload = await response.json();

                            if (!response.ok || !payload.success) {
                                showToast(payload.message || 'Gagal menyimpan nilai ke server.', 'error');
                                return;
                            }

                            // Perbarui Nilai Akhir & Status KKM tiap baris
                            if (payload.summaries) {
                                Object.entries(payload.summaries).forEach(([studentId, summary]) => {
                                    const row = table.querySelector(`tr[data-student-id="${studentId}"]`);
                                    if (!row) return;
                                    const finalCell = row.querySelector('.final-score-cell');
                                    const statusCell = row.querySelector('.status-cell');
                                    if (finalCell) finalCell.textContent = formatFinalScore(summary.final_score);
                                    if (statusCell) statusCell.innerHTML = renderStatusBadge(summary.status);
                                });
                            }

                            // Perbarui kartu statistik kelas
                            if (payload.stats) {
                                document.getElementById('stat-average').textContent = payload.stats.average !== null ? Number(payload.stats.average).toFixed(2) : '-';
                                document.getElementById('stat-highest').textContent = payload.stats.highest !== null ? Number(payload.stats.highest).toFixed(2) : '-';
                                document.getElementById('stat-lowest').textContent = payload.stats.lowest !== null ? Number(payload.stats.lowest).toFixed(2) : '-';
                                document.getElementById('stat-tuntas').textContent = String(payload.stats.tuntas_count);
                                document.getElementById('stat-remedial').textContent = String(payload.stats.remedial_count);
                            }

                            // Hapus draft localStorage (hanya siswa yang tersimpan) setelah simpan sukses
                            clearSavedDraft(scores);
                            draftBanner.classList.add('hidden');
                            setUnsavedState(false);
                            showToast(payload.message || 'Semua nilai berhasil disimpan.', 'success');
                        } catch (err) {
                            // Pesan wajib sesuai PRD 7.1 saat koneksi terputus
                            persistDraft();
                            showToast('Koneksi terputus. Data nilai Anda aman tersimpan di draf lokal. Silakan klik simpan kembali setelah koneksi terhubung.', 'warning');
                        } finally {
                            saveBtn.disabled = false;
                            saveBtn.textContent = originalText;
                        }
                    });

                    // Fitur 4: Isi Nilai Massal pada sel kosong per kolom komponen
                    const bulkBar = document.getElementById('bulk-fill-bar');
                    const bulkLabel = document.getElementById('bulk-fill-label');
                    const bulkInput = document.getElementById('bulk-fill-input');
                    const bulkApplyBtn = document.getElementById('bulk-fill-apply-btn');
                    const bulkCloseBtn = document.getElementById('bulk-fill-close-btn');
                    let activeBulkComponentId = null;

                    table.querySelectorAll('[data-bulk-fill-btn]').forEach((btn) => {
                        btn.addEventListener('click', () => {
                            activeBulkComponentId = btn.dataset.bulkFillBtn;
                            if (bulkLabel) {
                                bulkLabel.textContent = `Kolom "${btn.dataset.componentName || ''}" — isi semua sel kosong dengan angka:`;
                            }
                            if (bulkBar) {
                                bulkBar.classList.remove('hidden');
                            }
                            if (bulkInput) {
                                bulkInput.value = '';
                                bulkInput.focus();
                            }
                        });
                    });

                    if (bulkCloseBtn && bulkBar) {
                        bulkCloseBtn.addEventListener('click', () => {
                            bulkBar.classList.add('hidden');
                            activeBulkComponentId = null;
                        });
                    }

                    if (bulkApplyBtn && bulkInput) {
                        bulkApplyBtn.addEventListener('click', () => {
                            if (!activeBulkComponentId) return;
                            const raw = bulkInput.value.trim().replace(',', '.');
                            const num = parseFloat(raw);
                            if (!/^\d+(\.\d{1,2})?$/.test(raw) || Number.isNaN(num) || num < 0 || num > 100) {
                                showToast('Masukkan angka valid antara 0 sampai 100 (maksimal 2 desimal) untuk isi massal.', 'error');
                                return;
                            }

                            let filledCount = 0;
                            cells.forEach((cell) => {
                                if (cell.dataset.componentId === activeBulkComponentId && cell.value.trim() === '') {
                                    cell.value = raw;
                                    validateCell(cell);
                                    filledCount++;
                                }
                            });

                            if (filledCount > 0) {
                                setUnsavedState(true);
                                persistDraft();
                                showToast(`Berhasil mengisi ${filledCount} sel kosong dengan nilai ${raw} (tersimpan di draf lokal — klik "Simpan Semua Nilai" untuk menyimpan ke server).`, 'warning');
                            } else {
                                showToast('Tidak ada sel kosong pada kolom ini.', 'warning');
                            }

                            if (bulkBar) {
                                bulkBar.classList.add('hidden');
                            }
                        });
                    }

                    restoreDraftIfExists();
                });
            </script>
        @endif
    @endif
@endsection
