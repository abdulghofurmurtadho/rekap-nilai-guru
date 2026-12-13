@extends('layouts.app')

@section('title', 'Import Siswa Excel / CSV')

@section('content')
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-slate-900">Import Siswa Massal (Excel / CSV)</h1>
            <p class="text-sm text-slate-600 mt-0.5">Kolom NIS / Kode Siswa dibaca sebagai <strong>STRING</strong> agar angka nol di depan (mis. <code class="text-xs bg-slate-100 px-1 py-0.5 rounded">00123</code>) tidak pernah hilang.</p>
        </div>

        <a href="{{ route('students.import.template') }}"
           class="inline-flex items-center gap-2 self-start sm:self-auto rounded-lg border border-surface-container bg-surface-container-low px-3.5 py-2 text-sm font-semibold text-primary hover:bg-surface-container">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
            </svg>
            <span>Unduh Template Resmi (.xlsx)</span>
        </a>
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

    {{-- Langkah 1: Upload File --}}
    <section class="mb-6 rounded-xl border border-outline-variant/40 bg-surface-container-lowest p-5 shadow-sm">
        <h2 class="text-sm font-semibold text-slate-900 mb-3">1. Unggah File Excel / CSV untuk Pratinjau</h2>
        @if ($classes->isEmpty())
            <div class="rounded-lg border border-amber-200 bg-amber-50 px-3 py-2.5 text-sm text-amber-900">
                Belum ada kelas. <a href="{{ route('classes.index') }}" class="font-semibold underline">Buat kelas terlebih dahulu</a> sebelum mengimpor siswa.
            </div>
        @else
            <form method="POST" action="{{ route('students.import.preview') }}" enctype="multipart/form-data" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-[minmax(190px,1.2fr)_minmax(260px,1.8fr)_auto] gap-4 items-end">
                @csrf
                <div>
                    <label for="class_id" class="block text-xs font-medium text-slate-700 mb-1">Kelas Tujuan <span class="text-red-600">*</span></label>
                    <select id="class_id" name="class_id" required
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none">
                        @foreach ($classes as $class)
                            <option value="{{ $class->id }}" @selected(old('class_id', $preview['class_id'] ?? null) == $class->id)>
                                {{ $class->name }} @if ($class->academicYear) ({{ $class->academicYear->year_label }}) @endif
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="file" class="block text-xs font-medium text-slate-700 mb-1">File (.xlsx, .xls, atau .csv) <span class="text-red-600">*</span></label>
                    <div data-file-picker class="relative">
                        <input id="file"
                               name="file"
                               type="file"
                               accept=".xlsx,.xls,.csv"
                               required
                               data-file-input
                               class="peer sr-only">
                        <label for="file"
                               class="flex items-center gap-3 w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm cursor-pointer hover:border-primary/60 peer-focus-visible:border-primary peer-focus-visible:ring-2 peer-focus-visible:ring-primary/20 transition-colors">
                            <span class="inline-flex items-center gap-1.5 rounded-md bg-surface-container px-3 py-1 text-xs font-semibold text-primary shrink-0">
                                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">upload_file</span>
                                <span>Pilih File</span>
                            </span>
                            <span data-file-name
                                  data-empty-text="Belum ada file dipilih"
                                  class="text-xs text-slate-500 dark:text-slate-400 italic truncate min-w-0">Belum ada file dipilih</span>
                        </label>
                    </div>
                </div>

                <div class="sm:col-span-2 lg:col-span-1">
                    <button type="submit"
                            class="w-full rounded-lg bg-primary-container px-4 py-2 text-sm font-semibold text-on-primary shadow-sm hover:bg-primary transition-colors duration-150 cursor-pointer whitespace-nowrap">
                        Proses Pratinjau
                    </button>
                </div>
            </form>
            <p class="mt-3 text-xs text-slate-500">
                Header kolom yang dikenali: <code>student_code</code> (opsional — otomatis dibuat <code>SW-0001</code> jika kosong), <code>full_name</code> (wajib), <code>gender</code> (L/P), <code>status</code> (active/moved/graduated).
            </p>
        @endif
    </section>

    {{-- Langkah 2: Tabel Pratinjau & Validasi Baris --}}
    @if ($preview)
        <section class="rounded-xl border border-outline-variant/40 bg-surface-container-lowest overflow-hidden shadow-sm">
            <div class="p-5 border-b border-slate-200 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">2. Pratinjau &amp; Validasi Data ({{ $preview['file_name'] }})</h2>
                    <p class="text-xs text-slate-600 mt-1">
                        Kelas tujuan: <strong class="text-slate-900">{{ $preview['class_name'] }}</strong> &middot;
                        <span class="text-emerald-700 font-semibold">{{ $preview['valid_count'] }} baris valid</span> &middot;
                        <span class="text-red-700 font-semibold">{{ $preview['error_count'] }} baris bermasalah</span>
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <form method="POST" action="{{ route('students.import.cancel') }}">
                        @csrf
                        <button type="submit"
                                class="rounded-lg border border-slate-300 px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100 cursor-pointer">
                            Batalkan
                        </button>
                    </form>

                    @if ($preview['valid_count'] > 0)
                        <form method="POST" action="{{ route('students.import.confirm') }}">
                            @csrf
                            <button type="submit"
                                    class="rounded-lg bg-tertiary-container px-4 py-2 text-sm font-semibold text-white hover:bg-tertiary cursor-pointer">
                                Konfirmasi &amp; Simpan {{ $preview['valid_count'] }} Siswa Valid
                            </button>
                        </form>
                    @endif
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-surface-container border-b border-outline-variant/40 text-[11px] font-semibold uppercase tracking-wider text-on-surface-variant">
                        <tr>
                            <th class="px-4 py-3">Baris</th>
                            <th class="px-4 py-3">Kode / NIS</th>
                            <th class="px-4 py-3">Nama Lengkap</th>
                            <th class="px-4 py-3">L/P</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Validasi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($preview['rows'] as $row)
                            <tr class="{{ $row['is_valid'] ? 'bg-white' : 'bg-red-50/80' }}">
                                <td class="px-4 py-2.5 text-xs text-slate-500">#{{ $row['row_number'] }}</td>
                                <td class="px-4 py-2.5 font-mono text-xs {{ $row['student_code'] === '' ? 'text-slate-400 italic' : 'text-slate-900 font-semibold' }}">
                                    {{ $row['student_code'] !== '' ? $row['student_code'] : '(Otomatis SW-...)' }}
                                </td>
                                <td class="px-4 py-2.5 font-medium text-slate-900">{{ $row['full_name'] ?: '-' }}</td>
                                <td class="px-4 py-2.5 text-slate-700">{{ $row['gender'] ?: '-' }}</td>
                                <td class="px-4 py-2.5 text-slate-700">{{ $row['status'] }}</td>
                                <td class="px-4 py-2.5">
                                    @if ($row['is_valid'])
                                        <span class="inline-flex rounded-full bg-emerald-50 border border-emerald-200 px-2 py-0.5 text-xs font-semibold text-emerald-700">
                                            Valid
                                        </span>
                                    @else
                                        <div class="text-xs font-medium text-red-700 space-y-0.5">
                                            @foreach ($row['errors'] as $err)
                                                <div>&bull; {{ $err }}</div>
                                            @endforeach
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif
@endsection
