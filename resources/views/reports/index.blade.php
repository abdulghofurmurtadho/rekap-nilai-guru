@extends('layouts.app')

@section('title', 'Export & Laporan Rekap Nilai')

@section('content')
    <div class="mb-6">
        <h1 class="text-xl font-bold text-slate-900">Export &amp; Laporan Rekap Nilai</h1>
        <p class="text-sm text-slate-600 mt-0.5">Unduh rekap nilai ke Excel/CSV atau cetak laporan rapi (A4 / F4) lengkap dengan kop sekolah dan blok tanda tangan.</p>
    </div>

    {{-- Filter Tahun Ajaran, Kelas, Mata Pelajaran --}}
    <section class="mb-6 rounded-xl border border-sky-100 bg-white p-4 shadow-xs">
        <form method="GET" action="{{ route('reports.index') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
            <div class="sm:col-span-3">
                <label for="academic_year_id" class="block text-xs font-medium text-slate-700 mb-1">Tahun Ajaran</label>
                <select id="academic_year_id" name="academic_year_id" data-autosubmit
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-sky-500 focus:ring-2 focus:ring-sky-200 focus:outline-none">
                    @foreach ($academicYears as $year)
                        <option value="{{ $year->id }}" @selected((string) $selectedYearId === (string) $year->id)>
                            {{ $year->year_label }} ({{ $year->semester }}) {{ $year->is_active ? '— Aktif' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="sm:col-span-3">
                <label for="class_id" class="block text-xs font-medium text-slate-700 mb-1">Kelas</label>
                <select id="class_id" name="class_id" data-autosubmit
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-sky-500 focus:ring-2 focus:ring-sky-200 focus:outline-none">
                    @forelse ($classes as $class)
                        <option value="{{ $class->id }}" @selected($selectedClass?->id === $class->id)>{{ $class->name }}</option>
                    @empty
                        <option value="">Belum ada kelas</option>
                    @endforelse
                </select>
            </div>

            <div class="sm:col-span-4">
                <label for="subject_id" class="block text-xs font-medium text-slate-700 mb-1">Mata Pelajaran</label>
                <select id="subject_id" name="subject_id" data-autosubmit
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-sky-500 focus:ring-2 focus:ring-sky-200 focus:outline-none">
                    @forelse ($subjects as $subject)
                        <option value="{{ $subject->id }}" @selected($selectedSubject?->id === $subject->id)>
                            {{ $subject->name }} (KKM {{ number_format((float) $subject->kkm, 2) }})
                        </option>
                    @empty
                        <option value="">Belum ada mapel</option>
                    @endforelse
                </select>
            </div>

            <div class="sm:col-span-2">
                <button type="submit" class="w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100 cursor-pointer">
                    Tampilkan
                </button>
            </div>
        </form>
    </section>

    @if (! $report)
        <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-4 text-sm text-amber-900">
            Pilih Tahun Ajaran, Kelas, dan Mata Pelajaran terlebih dahulu untuk melihat pratinjau laporan.
        </div>
    @else
        @php
            $exportParams = [
                'class_id' => $selectedClass->id,
                'subject_id' => $selectedSubject->id,
            ];
            if ($topicSummary !== '') {
                $exportParams['topic'] = $topicSummary;
            }
        @endphp

        {{-- Tombol Aksi Export & Print --}}
        <section class="mb-6 rounded-xl border border-sky-100 bg-white p-5 shadow-xs flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div>
                <h2 class="text-base font-semibold text-slate-900">
                    Rekap: {{ $selectedClass->name }} &mdash; {{ $selectedSubject->name }}
                </h2>
                <p class="text-xs text-slate-600 mt-0.5">
                    Rata-rata: <strong>{{ $report['stats']['average'] !== null ? number_format($report['stats']['average'], 2) : '-' }}</strong> &middot;
                    Tuntas: <strong class="text-emerald-700">{{ $report['stats']['tuntas_count'] }}</strong> &middot;
                    Remedial: <strong class="text-red-700">{{ $report['stats']['remedial_count'] }}</strong> &middot;
                    Ketuntasan: <strong>{{ number_format($report['stats']['tuntas_percentage'], 1) }}%</strong>
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('reports.export.excel', $exportParams) }}"
                   class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-700 px-3.5 py-2 text-xs font-semibold text-white hover:bg-emerald-800">
                    <span>Unduh Excel (.xlsx)</span>
                </a>
                <a href="{{ route('reports.export.csv', $exportParams) }}"
                   class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100">
                    <span>Unduh CSV (.csv)</span>
                </a>
                <a href="{{ route('reports.print', array_merge($exportParams, ['paper' => 'A4'])) }}"
                   target="_blank"
                   class="inline-flex items-center gap-1.5 rounded-lg bg-sky-500 px-3.5 py-2 text-xs font-semibold text-white rounded-xl shadow-xs hover:bg-sky-600 transition-colors duration-150">
                    <span>Print View (A4)</span>
                </a>
                <a href="{{ route('reports.print', array_merge($exportParams, ['paper' => 'F4'])) }}"
                   target="_blank"
                   class="inline-flex items-center gap-1.5 rounded-lg border border-sky-200 bg-sky-50 px-3.5 py-2 text-xs font-semibold text-sky-800 hover:bg-sky-100">
                    <span>Print View (F4)</span>
                </a>
            </div>
        </section>

        {{-- Panel Generator Deskripsi Rapor Otomatis (Rule-Based & Ringan) --}}
        <section class="mb-6 rounded-xl border border-sky-200 bg-sky-50/60 p-5">
            <h2 class="text-sm font-semibold text-slate-900">Generator Deskripsi Rapor Otomatis</h2>
            <p class="text-xs text-slate-600 mt-0.5 mb-3">
                Masukkan ringkasan materi pokok/kompetensi yang dipelajari. Sistem otomatis merangkai deskripsi rapor baku untuk tiap siswa (Sangat Baik &ge; 90, Baik &ge; KKM+5, Cukup &ge; KKM, Perlu Bimbingan &lt; KKM) yang siap disalin ke e-Rapor atau ikut tercetak/terekspor.
            </p>
            <form method="GET" action="{{ route('reports.index') }}" class="flex flex-col sm:flex-row gap-2.5">
                <input type="hidden" name="academic_year_id" value="{{ $selectedYearId }}">
                <input type="hidden" name="class_id" value="{{ $selectedClass->id }}">
                <input type="hidden" name="subject_id" value="{{ $selectedSubject->id }}">
                <input type="text"
                       name="topic"
                       value="{{ $topicSummary }}"
                       maxlength="300"
                       placeholder="Contoh: operasi hitung bilangan bulat dan pecahan"
                       class="flex-1 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-sky-500 focus:ring-2 focus:ring-sky-200 focus:outline-none">
                <button type="submit"
                        class="rounded-lg bg-sky-500 px-4 py-2 text-sm font-semibold text-white rounded-xl shadow-xs hover:bg-sky-600 transition-colors duration-150 cursor-pointer">
                    Buat Deskripsi
                </button>
                @if ($topicSummary !== '')
                    <a href="{{ route('reports.index', ['academic_year_id' => $selectedYearId, 'class_id' => $selectedClass->id, 'subject_id' => $selectedSubject->id]) }}"
                       class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100 text-center">
                        Reset
                    </a>
                @endif
            </form>
        </section>

        {{-- Pratinjau Tabel Rekap --}}
        <section class="rounded-xl border border-sky-100 bg-white overflow-hidden shadow-xs">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-sky-100/80 border-b border-sky-200 text-xs font-bold uppercase text-sky-900">
                        <tr>
                            <th class="px-3 py-3 text-center w-10">No</th>
                            <th class="px-3 py-3">NIS</th>
                            <th class="px-3 py-3">Nama Siswa</th>
                            @foreach ($report['components'] as $comp)
                                <th class="px-3 py-3 text-center">
                                    {{ $comp->name }} ({{ number_format((float) $comp->weight_percentage, 0) }}%)
                                </th>
                            @endforeach
                            @if ($report['hasRemedialData'])
                                <th class="px-3 py-3 text-center">Murni</th>
                                <th class="px-3 py-3 text-center">Remedial</th>
                            @endif
                            <th class="px-3 py-3 text-center">Nilai Akhir</th>
                            <th class="px-3 py-3 text-center">Status</th>
                            @if ($topicSummary !== '')
                                <th class="px-3 py-3 min-w-72">Deskripsi Rapor (e-Rapor)</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($report['students'] as $idx => $student)
                            @php
                                $summary = $report['summariesMap'][$student->id] ?? ['original_score' => null, 'remedial_score' => null, 'final_score' => null, 'status' => 'BELUM_LENGKAP', 'is_remedial_passed' => false];
                                $decimals = $selectedSubject->rounding_mode === 'nearest_int' ? 0 : ($selectedSubject->rounding_mode === 'decimal_1' ? 1 : 2);
                                $descItem = $report['descriptionsMap'][$student->id] ?? ['predicate' => '-', 'description' => ''];
                            @endphp
                            <tr class="even:bg-sky-50/35 hover:bg-sky-50/80 transition-colors duration-100">
                                <td class="px-3 py-2.5 text-center text-xs text-slate-500">{{ $idx + 1 }}</td>
                                <td class="px-3 py-2.5 font-mono text-xs text-slate-700">{{ $student->student_code }}</td>
                                <td class="px-3 py-2.5 font-medium text-slate-900">{{ $student->full_name }}</td>
                                @foreach ($report['components'] as $comp)
                                    @php $val = $report['scoreMatrix'][$student->id][$comp->id] ?? null; @endphp
                                    <td class="px-3 py-2.5 text-center font-mono text-xs text-slate-700">
                                        {{ $val !== null ? rtrim(rtrim(number_format($val, 2, '.', ''), '0'), '.') : '-' }}
                                    </td>
                                @endforeach
                                @if ($report['hasRemedialData'])
                                    <td class="px-3 py-2.5 text-center font-mono text-xs text-slate-600">
                                        {{ $summary['original_score'] !== null ? number_format((float) $summary['original_score'], $decimals) : '-' }}
                                    </td>
                                    <td class="px-3 py-2.5 text-center font-mono text-xs text-sky-700">
                                        {{ $summary['remedial_score'] !== null ? number_format((float) $summary['remedial_score'], $decimals) : '-' }}
                                    </td>
                                @endif
                                <td class="px-3 py-2.5 text-center font-mono font-bold text-slate-900">
                                    {{ $summary['final_score'] !== null ? number_format((float) $summary['final_score'], $decimals) : '-' }}
                                </td>
                                <td class="px-3 py-2.5 text-center">
                                    @if (! empty($summary['is_remedial_passed']))
                                        <span class="inline-flex rounded-full bg-teal-100 px-2 py-0.5 text-xs font-semibold text-teal-800">TUNTAS (REMEDIAL)</span>
                                    @elseif ($summary['status'] === 'TUNTAS')
                                        <span class="inline-flex rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-semibold text-emerald-800">TUNTAS</span>
                                    @elseif ($summary['status'] === 'REMEDIAL')
                                        <span class="inline-flex rounded-full bg-red-100 px-2 py-0.5 text-xs font-semibold text-red-800">REMEDIAL</span>
                                    @else
                                        <span class="inline-flex rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-800">BELUM LENGKAP</span>
                                    @endif
                                </td>
                                @if ($topicSummary !== '')
                                    <td class="px-3 py-2.5 text-xs text-slate-700">
                                        @if ($descItem['description'] !== '')
                                            <div class="flex items-start justify-between gap-2">
                                                <p class="leading-relaxed">{{ $descItem['description'] }}</p>
                                                <button type="button"
                                                        data-copy-text="{{ $descItem['description'] }}"
                                                        class="shrink-0 rounded border border-sky-200 bg-sky-50 px-2 py-1 text-[11px] font-semibold text-sky-800 hover:bg-sky-100 cursor-pointer">
                                                    Salin Teks
                                                </button>
                                            </div>
                                        @else
                                            <span class="text-slate-400 italic">Nilai belum lengkap</span>
                                        @endif
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $report['components']->count() + 5 + ($report['hasRemedialData'] ? 2 : 0) + ($topicSummary !== '' ? 1 : 0) }}" class="px-4 py-8 text-center text-slate-500">
                                    Belum ada data siswa di kelas ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @endif
@endsection
