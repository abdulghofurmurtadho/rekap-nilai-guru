@extends('layouts.app')

@section('title', 'Template Format Sekolah (.xlsx)')

@section('content')
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="font-headline text-xl sm:text-2xl font-bold text-on-surface">Template Format Sekolah (.xlsx)</h1>
            <p class="text-sm text-on-surface-variant mt-0.5">
                Unggah file Excel resmi dari sekolah Anda dan atur letak kolomnya sekali saja. Saat ekspor nilai, sistem otomatis mengisi data siswa &amp; nilai ke dalam format sekolah Anda tanpa mengubah logo, warna, maupun rumus asli.
            </p>
        </div>
    </div>

    @if (session('status'))
        <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800 flex items-center gap-2">
            <span class="material-symbols-outlined text-[20px] text-emerald-600">check_circle</span>
            <span>{{ session('status') }}</span>
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <div class="font-semibold mb-1">Periksa kembali isian pemetaan template Anda:</div>
            <ul class="list-disc pl-5 space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Panduan Singkat 3 Langkah Ramah Guru --}}
    <section class="mb-6 rounded-xl border border-surface-container bg-surface-container-low p-4 sm:p-5">
        <div class="flex items-center gap-2 mb-2.5">
            <span class="material-symbols-outlined text-[20px] text-primary">lightbulb</span>
            <h2 class="text-sm font-bold text-on-surface">Cara Mudah Memasang Format Excel Sekolah (Cukup 3 Langkah)</h2>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs text-on-surface-variant">
            <div class="rounded-lg bg-surface-container-lowest p-3 border border-outline-variant/30">
                <div class="font-semibold text-on-surface mb-1">1. Buka File Excel Sekolah Anda</div>
                <p class="leading-relaxed">
                    Lihat di baris ke berapa nama siswa pertama dimulai (misalnya baris <strong>12</strong>) dan di huruf kolom apa saja data berada (misalnya Kolom <strong>B</strong> = NIS, Kolom <strong>C</strong> = Nama Siswa).
                </p>
            </div>
            <div class="rounded-lg bg-surface-container-lowest p-3 border border-outline-variant/30">
                <div class="font-semibold text-on-surface mb-1">2. Unggah &amp; Isi Huruf Kolomnya</div>
                <p class="leading-relaxed">
                    Unggah file <strong>.xlsx</strong> sekolah pada formulir di bawah, lalu ketik huruf kolomnya saja (misal <code>A</code>, <code>B</code>, <code>C</code>). Kolom yang sudah punya rumus otomatis di Excel sekolah boleh dikosongkan.
                </p>
            </div>
            <div class="rounded-lg bg-surface-container-lowest p-3 border border-outline-variant/30">
                <div class="font-semibold text-on-surface mb-1">3. Unduh Kapan Saja dari Menu Laporan</div>
                <p class="leading-relaxed">
                    Setelah tersimpan, buka halaman <a href="{{ route('grades.index') }}" class="font-semibold text-primary underline">Input Nilai</a> atau <a href="{{ route('reports.index') }}" class="font-semibold text-primary underline">Export &amp; Laporan</a>, pilih template sekolah Anda, lalu klik <strong>Unduh Excel Format Sekolah</strong>.
                </p>
            </div>
        </div>
    </section>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {{-- Form Tambah Template Sekolah Baru --}}
        <section class="lg:col-span-5 rounded-xl border border-outline-variant/40 bg-surface-container-lowest p-5 shadow-sm">
            <div class="flex items-center gap-2 mb-3">
                <span class="material-symbols-outlined text-[22px] text-primary">upload_file</span>
                <h2 class="font-headline text-base font-bold text-on-surface">Tambah Template Sekolah Baru</h2>
            </div>

            <form method="POST" action="{{ route('school-templates.store') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf

                <div>
                    <label for="tpl_name" class="block text-xs font-semibold text-on-surface mb-1">
                        Nama Template <span class="text-error">*</span>
                    </label>
                    <input type="text"
                           id="tpl_name"
                           name="name"
                           value="{{ old('name') }}"
                           required
                           maxlength="150"
                           placeholder="Contoh: Format Leger Nilai SMPN 1 Nusantara"
                           class="w-full rounded-lg border border-outline-variant bg-white px-3 py-2 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none">
                </div>

                <div>
                    <label for="tpl_file" class="block text-xs font-semibold text-on-surface mb-1">
                        File Excel Sekolah (.xlsx, Maks. 5 MB) <span class="text-error">*</span>
                    </label>
                    <input type="file"
                           id="tpl_file"
                           name="template_file"
                           accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
                           required
                           class="w-full rounded-lg border border-outline-variant bg-white px-3 py-2 text-xs text-on-surface file:mr-3 file:rounded-md file:border-0 file:bg-secondary-container file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-on-secondary-container hover:file:bg-primary-container hover:file:text-on-primary">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="tpl_start_row" class="block text-xs font-semibold text-on-surface mb-1">
                            Baris Awal Data Siswa <span class="text-error">*</span>
                        </label>
                        <input type="number"
                               id="tpl_start_row"
                               name="start_row"
                               value="{{ old('start_row', 12) }}"
                               required
                               min="1"
                               max="500"
                               placeholder="Misal: 12"
                               class="w-full rounded-lg border border-outline-variant bg-white px-3 py-2 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none">
                        <p class="text-[11px] text-on-surface-variant mt-0.5">Nomor baris siswa urutan ke-1 di Excel (1–500).</p>
                    </div>

                    <div>
                        <label for="tpl_sheet_name" class="block text-xs font-semibold text-on-surface mb-1">
                            Nama Sheet (Opsional)
                        </label>
                        <input type="text"
                               id="tpl_sheet_name"
                               name="sheet_name"
                               value="{{ old('sheet_name') }}"
                               maxlength="100"
                               placeholder="Kosongkan = Sheet pertama"
                               class="w-full rounded-lg border border-outline-variant bg-white px-3 py-2 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none">
                        <p class="text-[11px] text-on-surface-variant mt-0.5">Isi jika file memiliki banyak tab/sheet.</p>
                    </div>
                </div>

                {{-- Pemetaan Kolom Tabel Siswa --}}
                <div class="rounded-xl border border-surface-container bg-surface-container-low p-3.5 space-y-3">
                    <div>
                        <h3 class="text-xs font-bold text-on-surface uppercase tracking-wider">Pemetaan Huruf Kolom Tabel Siswa</h3>
                        <p class="text-[11px] text-on-surface-variant mt-0.5">
                            Cukup ketik huruf kolomnya saja (misal: <strong>A</strong>, <strong>B</strong>, <strong>C</strong>). Biarkan kosong jika kolom tidak ada atau sudah memakai rumus bawaan template.
                        </p>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5">
                        <div>
                            <label class="block text-[11px] font-semibold text-on-surface mb-0.5">Kolom No. Urut</label>
                            <input type="text" name="column_mapping[no]" value="{{ old('column_mapping.no', 'A') }}" maxlength="3" placeholder="Misal: A"
                                   class="w-full rounded-lg border border-outline-variant bg-white px-2.5 py-1.5 text-xs uppercase focus:border-primary focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-on-surface mb-0.5">Kolom NIS / NISN</label>
                            <input type="text" name="column_mapping[student_code]" value="{{ old('column_mapping.student_code', 'B') }}" maxlength="3" placeholder="Misal: B"
                                   class="w-full rounded-lg border border-outline-variant bg-white px-2.5 py-1.5 text-xs uppercase focus:border-primary focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-on-surface mb-0.5">Kolom Nama Siswa <span class="text-error">*</span></label>
                            <input type="text" name="column_mapping[student_name]" value="{{ old('column_mapping.student_name', 'C') }}" required maxlength="3" placeholder="Wajib, mis: C"
                                   class="w-full rounded-lg border border-outline-variant bg-white px-2.5 py-1.5 text-xs uppercase focus:border-primary focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-on-surface mb-0.5">Kolom L/P (Gender)</label>
                            <input type="text" name="column_mapping[gender]" value="{{ old('column_mapping.gender', 'D') }}" maxlength="3" placeholder="Misal: D"
                                   class="w-full rounded-lg border border-outline-variant bg-white px-2.5 py-1.5 text-xs uppercase focus:border-primary focus:outline-none">
                        </div>
                        <div class="col-span-2">
                            <label class="block text-[11px] font-semibold text-on-surface mb-0.5">Kolom Komponen Nilai (Pisahkan Koma)</label>
                            <input type="text"
                                   name="column_mapping[components]"
                                   value="{{ is_array(old('column_mapping.components')) ? implode(', ', old('column_mapping.components')) : old('column_mapping.components', 'E, F, G') }}"
                                   placeholder="Misal: E, F, G, H"
                                   class="w-full rounded-lg border border-outline-variant bg-white px-2.5 py-1.5 text-xs uppercase focus:border-primary focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-on-surface mb-0.5">Nilai Murni</label>
                            <input type="text" name="column_mapping[raw_score]" value="{{ old('column_mapping.raw_score') }}" maxlength="3" placeholder="Opsional"
                                   class="w-full rounded-lg border border-outline-variant bg-white px-2.5 py-1.5 text-xs uppercase focus:border-primary focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-on-surface mb-0.5">Nilai Remedial</label>
                            <input type="text" name="column_mapping[remedial_score]" value="{{ old('column_mapping.remedial_score') }}" maxlength="3" placeholder="Opsional"
                                   class="w-full rounded-lg border border-outline-variant bg-white px-2.5 py-1.5 text-xs uppercase focus:border-primary focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-on-surface mb-0.5">Nilai Akhir</label>
                            <input type="text" name="column_mapping[final_score]" value="{{ old('column_mapping.final_score', 'H') }}" maxlength="3" placeholder="Misal: H"
                                   class="w-full rounded-lg border border-outline-variant bg-white px-2.5 py-1.5 text-xs uppercase focus:border-primary focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-on-surface mb-0.5">Status KKM</label>
                            <input type="text" name="column_mapping[status]" value="{{ old('column_mapping.status', 'I') }}" maxlength="3" placeholder="Misal: I"
                                   class="w-full rounded-lg border border-outline-variant bg-white px-2.5 py-1.5 text-xs uppercase focus:border-primary focus:outline-none">
                        </div>
                        <div class="col-span-2">
                            <label class="block text-[11px] font-semibold text-on-surface mb-0.5">Kolom Deskripsi Rapor</label>
                            <input type="text" name="column_mapping[description]" value="{{ old('column_mapping.description') }}" maxlength="3" placeholder="Opsional, misal: J"
                                   class="w-full rounded-lg border border-outline-variant bg-white px-2.5 py-1.5 text-xs uppercase focus:border-primary focus:outline-none">
                        </div>
                    </div>
                </div>

                {{-- Pemetaan Koordinat Sel Identitas Header (Opsional / Collapsible) --}}
                <details class="rounded-xl border border-outline-variant/50 bg-white p-3.5">
                    <summary class="text-xs font-bold text-primary cursor-pointer list-none flex items-center justify-between">
                        <span>+ Atur Koordinat Sel Kop / Header Sekolah (Opsional)</span>
                        <span class="text-[11px] font-normal text-on-surface-variant">Klik untuk buka</span>
                    </summary>
                    <p class="text-[11px] text-on-surface-variant mt-2 mb-3 leading-relaxed">
                        Isi koordinat sel (huruf kolom + nomor baris, contoh: <strong>C5</strong>, <strong>C6</strong>) jika Anda ingin sistem otomatis menuliskan nama kelas, mapel, atau nama guru di bagian atas/bawah lembar Excel.
                    </p>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5">
                        <div>
                            <label class="block text-[11px] font-medium text-on-surface mb-0.5">Nama Sekolah</label>
                            <input type="text" name="header_mapping[school_name]" value="{{ old('header_mapping.school_name') }}" maxlength="7" placeholder="Misal: C3"
                                   class="w-full rounded border border-outline-variant px-2 py-1.5 text-xs uppercase">
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium text-on-surface mb-0.5">Tahun Ajaran</label>
                            <input type="text" name="header_mapping[academic_year]" value="{{ old('header_mapping.academic_year') }}" maxlength="7" placeholder="Misal: C4"
                                   class="w-full rounded border border-outline-variant px-2 py-1.5 text-xs uppercase">
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium text-on-surface mb-0.5">Nama Kelas</label>
                            <input type="text" name="header_mapping[classroom_name]" value="{{ old('header_mapping.classroom_name') }}" maxlength="7" placeholder="Misal: C5"
                                   class="w-full rounded border border-outline-variant px-2 py-1.5 text-xs uppercase">
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium text-on-surface mb-0.5">Mata Pelajaran</label>
                            <input type="text" name="header_mapping[subject_name]" value="{{ old('header_mapping.subject_name') }}" maxlength="7" placeholder="Misal: C6"
                                   class="w-full rounded border border-outline-variant px-2 py-1.5 text-xs uppercase">
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium text-on-surface mb-0.5">Angka KKM</label>
                            <input type="text" name="header_mapping[kkm]" value="{{ old('header_mapping.kkm') }}" maxlength="7" placeholder="Misal: C7"
                                   class="w-full rounded border border-outline-variant px-2 py-1.5 text-xs uppercase">
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium text-on-surface mb-0.5">Nama Guru</label>
                            <input type="text" name="header_mapping[teacher_name]" value="{{ old('header_mapping.teacher_name') }}" maxlength="7" placeholder="Misal: G45"
                                   class="w-full rounded border border-outline-variant px-2 py-1.5 text-xs uppercase">
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium text-on-surface mb-0.5">NIP Guru</label>
                            <input type="text" name="header_mapping[teacher_nip]" value="{{ old('header_mapping.teacher_nip') }}" maxlength="7" placeholder="Misal: G46"
                                   class="w-full rounded border border-outline-variant px-2 py-1.5 text-xs uppercase">
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium text-on-surface mb-0.5">Nama Kepsek</label>
                            <input type="text" name="header_mapping[principal_name]" value="{{ old('header_mapping.principal_name') }}" maxlength="7" placeholder="Misal: B45"
                                   class="w-full rounded border border-outline-variant px-2 py-1.5 text-xs uppercase">
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium text-on-surface mb-0.5">NIP Kepsek</label>
                            <input type="text" name="header_mapping[principal_nip]" value="{{ old('header_mapping.principal_nip') }}" maxlength="7" placeholder="Misal: B46"
                                   class="w-full rounded border border-outline-variant px-2 py-1.5 text-xs uppercase">
                        </div>
                    </div>
                </details>

                <button type="submit"
                        class="w-full inline-flex items-center justify-center gap-2 rounded-lg bg-primary-container px-4 py-2.5 text-sm font-semibold text-on-primary shadow-sm hover:bg-primary transition-colors cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">save</span>
                    <span>Simpan Template Sekolah</span>
                </button>
            </form>
        </section>

        {{-- Daftar Template Sekolah Tersimpan --}}
        <section class="lg:col-span-7 rounded-xl border border-outline-variant/40 bg-surface-container-lowest p-5 shadow-sm">
            <div class="flex items-center justify-between gap-2 mb-4">
                <div>
                    <h2 class="font-headline text-base font-bold text-on-surface">Daftar Template Sekolah Anda</h2>
                    <p class="text-xs text-on-surface-variant">Anda memiliki {{ $templates->count() }} template format sekolah tersimpan.</p>
                </div>
            </div>

            @if ($templates->isEmpty())
                <div class="rounded-xl border border-surface-container bg-surface-container-low p-8 text-center">
                    <span class="material-symbols-outlined text-[36px] text-on-surface-variant/60">table_view</span>
                    <h3 class="mt-2 text-sm font-semibold text-on-surface">Belum Ada Template Format Sekolah</h3>
                    <p class="mt-1 text-xs text-on-surface-variant max-w-md mx-auto leading-relaxed">
                        Unggah file Excel (.xlsx) format nilai dari sekolah Anda menggunakan formulir di sebelah kiri agar bisa langsung diisi nilai secara otomatis.
                    </p>
                </div>
            @else
                <div class="space-y-4">
                    @foreach ($templates as $tpl)
                        @php
                            $colMap = is_array($tpl->column_mapping) ? $tpl->column_mapping : [];
                            $hdrMap = is_array($tpl->header_mapping) ? $tpl->header_mapping : [];
                            $compCols = isset($colMap['components']) && is_array($colMap['components'])
                                ? implode(', ', $colMap['components'])
                                : '';
                        @endphp
                        <article class="rounded-xl border border-outline-variant/50 bg-surface-container-low/40 p-4 space-y-3">
                            <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3">
                                <div>
                                    <div class="flex items-center gap-2">
                                        <span class="material-symbols-outlined text-[20px] text-primary">description</span>
                                        <h3 class="font-headline text-sm font-bold text-on-surface">{{ $tpl->name }}</h3>
                                    </div>
                                    <div class="text-xs text-on-surface-variant mt-1">
                                        File asli: <strong>{{ $tpl->original_filename }}</strong> &middot;
                                        Sheet: <strong>{{ $tpl->sheet_name ?: 'Sheet Pertama (Default)' }}</strong> &middot;
                                        Baris awal siswa: <strong>Baris {{ $tpl->start_row }}</strong>
                                    </div>
                                </div>

                                <div class="flex flex-wrap items-center gap-2 shrink-0">
                                    <a href="{{ route('school-templates.download', $tpl->id) }}"
                                       class="inline-flex items-center gap-1 rounded-lg border border-outline-variant bg-white px-2.5 py-1.5 text-xs font-semibold text-on-surface hover:bg-surface-container-low">
                                        <span class="material-symbols-outlined text-[15px]">download</span>
                                        <span>Unduh File Asli</span>
                                    </a>

                                    <form method="POST"
                                          action="{{ route('school-templates.destroy', $tpl->id) }}"
                                          data-confirm="Hapus template sekolah &quot;{{ $tpl->name }}&quot;? File template yang tersimpan juga akan dihapus.">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="inline-flex items-center gap-1 rounded-lg border border-red-200 bg-red-50 px-2.5 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-100 cursor-pointer">
                                            <span class="material-symbols-outlined text-[15px]">delete</span>
                                            <span>Hapus</span>
                                        </button>
                                    </form>
                                </div>
                            </div>

                            {{-- Ringkasan Pemetaan Kolom --}}
                            <div class="flex flex-wrap gap-1.5 text-[11px]">
                                @if (! empty($colMap['no']))
                                    <span class="rounded-md bg-white border border-outline-variant/60 px-2 py-0.5">No: <strong>{{ $colMap['no'] }}</strong></span>
                                @endif
                                @if (! empty($colMap['student_code']))
                                    <span class="rounded-md bg-white border border-outline-variant/60 px-2 py-0.5">NIS: <strong>{{ $colMap['student_code'] }}</strong></span>
                                @endif
                                @if (! empty($colMap['student_name']))
                                    <span class="rounded-md bg-secondary-container text-on-secondary-container px-2 py-0.5">Nama: <strong>{{ $colMap['student_name'] }}</strong></span>
                                @endif
                                @if (! empty($colMap['gender']))
                                    <span class="rounded-md bg-white border border-outline-variant/60 px-2 py-0.5">L/P: <strong>{{ $colMap['gender'] }}</strong></span>
                                @endif
                                @if ($compCols !== '')
                                    <span class="rounded-md bg-white border border-outline-variant/60 px-2 py-0.5">Komponen: <strong>{{ $compCols }}</strong></span>
                                @endif
                                @if (! empty($colMap['final_score']))
                                    <span class="rounded-md bg-white border border-outline-variant/60 px-2 py-0.5">Nilai Akhir: <strong>{{ $colMap['final_score'] }}</strong></span>
                                @endif
                                @if (! empty($colMap['status']))
                                    <span class="rounded-md bg-white border border-outline-variant/60 px-2 py-0.5">Status: <strong>{{ $colMap['status'] }}</strong></span>
                                @endif
                                @if (! empty($colMap['description']))
                                    <span class="rounded-md bg-white border border-outline-variant/60 px-2 py-0.5">Deskripsi: <strong>{{ $colMap['description'] }}</strong></span>
                                @endif
                            </div>

                            {{-- Panel Collapsible Edit Pemetaan --}}
                            <details class="pt-1 border-t border-outline-variant/30">
                                <summary class="text-xs font-semibold text-primary hover:underline cursor-pointer list-none">
                                    Edit Pemetaan Kolom / Ganti File Template
                                </summary>

                                <form method="POST"
                                      action="{{ route('school-templates.update', $tpl->id) }}"
                                      enctype="multipart/form-data"
                                      class="mt-3 rounded-xl border border-surface-container bg-white p-4 space-y-3">
                                    @csrf
                                    @method('PUT')

                                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                        <div class="sm:col-span-2">
                                            <label class="block text-xs font-semibold text-on-surface mb-1">Nama Template <span class="text-error">*</span></label>
                                            <input type="text" name="name" value="{{ $tpl->name }}" required maxlength="150"
                                                   class="w-full rounded-lg border border-outline-variant px-3 py-1.5 text-xs">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-semibold text-on-surface mb-1">Baris Awal Siswa <span class="text-error">*</span></label>
                                            <input type="number" name="start_row" value="{{ $tpl->start_row }}" required min="1" max="500"
                                                   class="w-full rounded-lg border border-outline-variant px-3 py-1.5 text-xs">
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        <div>
                                            <label class="block text-xs font-semibold text-on-surface mb-1">Nama Sheet (Opsional)</label>
                                            <input type="text" name="sheet_name" value="{{ $tpl->sheet_name }}" maxlength="100" placeholder="Kosongkan = Sheet pertama"
                                                   class="w-full rounded-lg border border-outline-variant px-3 py-1.5 text-xs">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-semibold text-on-surface mb-1">Ganti File Excel (.xlsx, Opsional)</label>
                                            <input type="file" name="template_file" accept=".xlsx"
                                                   class="w-full rounded-lg border border-outline-variant px-2.5 py-1 text-xs">
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                                        <div>
                                            <label class="block text-[11px] font-medium text-on-surface mb-0.5">No. Urut</label>
                                            <input type="text" name="column_mapping[no]" value="{{ $colMap['no'] ?? '' }}" maxlength="3"
                                                   class="w-full rounded border border-outline-variant px-2 py-1 text-xs uppercase">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-medium text-on-surface mb-0.5">NIS / NISN</label>
                                            <input type="text" name="column_mapping[student_code]" value="{{ $colMap['student_code'] ?? '' }}" maxlength="3"
                                                   class="w-full rounded border border-outline-variant px-2 py-1 text-xs uppercase">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-medium text-on-surface mb-0.5">Nama Siswa *</label>
                                            <input type="text" name="column_mapping[student_name]" value="{{ $colMap['student_name'] ?? '' }}" required maxlength="3"
                                                   class="w-full rounded border border-outline-variant px-2 py-1 text-xs uppercase">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-medium text-on-surface mb-0.5">L/P</label>
                                            <input type="text" name="column_mapping[gender]" value="{{ $colMap['gender'] ?? '' }}" maxlength="3"
                                                   class="w-full rounded border border-outline-variant px-2 py-1 text-xs uppercase">
                                        </div>
                                        <div class="col-span-2">
                                            <label class="block text-[11px] font-medium text-on-surface mb-0.5">Komponen (Pisah Koma)</label>
                                            <input type="text" name="column_mapping[components]" value="{{ $compCols }}"
                                                   class="w-full rounded border border-outline-variant px-2 py-1 text-xs uppercase">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-medium text-on-surface mb-0.5">Nilai Murni</label>
                                            <input type="text" name="column_mapping[raw_score]" value="{{ $colMap['raw_score'] ?? '' }}" maxlength="3"
                                                   class="w-full rounded border border-outline-variant px-2 py-1 text-xs uppercase">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-medium text-on-surface mb-0.5">Remedial</label>
                                            <input type="text" name="column_mapping[remedial_score]" value="{{ $colMap['remedial_score'] ?? '' }}" maxlength="3"
                                                   class="w-full rounded border border-outline-variant px-2 py-1 text-xs uppercase">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-medium text-on-surface mb-0.5">Nilai Akhir</label>
                                            <input type="text" name="column_mapping[final_score]" value="{{ $colMap['final_score'] ?? '' }}" maxlength="3"
                                                   class="w-full rounded border border-outline-variant px-2 py-1 text-xs uppercase">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-medium text-on-surface mb-0.5">Status KKM</label>
                                            <input type="text" name="column_mapping[status]" value="{{ $colMap['status'] ?? '' }}" maxlength="3"
                                                   class="w-full rounded border border-outline-variant px-2 py-1 text-xs uppercase">
                                        </div>
                                        <div class="col-span-2">
                                            <label class="block text-[11px] font-medium text-on-surface mb-0.5">Deskripsi Rapor</label>
                                            <input type="text" name="column_mapping[description]" value="{{ $colMap['description'] ?? '' }}" maxlength="3"
                                                   class="w-full rounded border border-outline-variant px-2 py-1 text-xs uppercase">
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-3 sm:grid-cols-5 gap-2 pt-2 border-t border-outline-variant/30">
                                        <div>
                                            <label class="block text-[10px] text-on-surface-variant">Sel Sekolah</label>
                                            <input type="text" name="header_mapping[school_name]" value="{{ $hdrMap['school_name'] ?? '' }}" maxlength="7"
                                                   class="w-full rounded border border-outline-variant px-2 py-1 text-xs uppercase">
                                        </div>
                                        <div>
                                            <label class="block text-[10px] text-on-surface-variant">Sel Thn Ajar</label>
                                            <input type="text" name="header_mapping[academic_year]" value="{{ $hdrMap['academic_year'] ?? '' }}" maxlength="7"
                                                   class="w-full rounded border border-outline-variant px-2 py-1 text-xs uppercase">
                                        </div>
                                        <div>
                                            <label class="block text-[10px] text-on-surface-variant">Sel Kelas</label>
                                            <input type="text" name="header_mapping[classroom_name]" value="{{ $hdrMap['classroom_name'] ?? '' }}" maxlength="7"
                                                   class="w-full rounded border border-outline-variant px-2 py-1 text-xs uppercase">
                                        </div>
                                        <div>
                                            <label class="block text-[10px] text-on-surface-variant">Sel Mapel</label>
                                            <input type="text" name="header_mapping[subject_name]" value="{{ $hdrMap['subject_name'] ?? '' }}" maxlength="7"
                                                   class="w-full rounded border border-outline-variant px-2 py-1 text-xs uppercase">
                                        </div>
                                        <div>
                                            <label class="block text-[10px] text-on-surface-variant">Sel KKM</label>
                                            <input type="text" name="header_mapping[kkm]" value="{{ $hdrMap['kkm'] ?? '' }}" maxlength="7"
                                                   class="w-full rounded border border-outline-variant px-2 py-1 text-xs uppercase">
                                        </div>
                                        <div>
                                            <label class="block text-[10px] text-on-surface-variant">Sel Guru</label>
                                            <input type="text" name="header_mapping[teacher_name]" value="{{ $hdrMap['teacher_name'] ?? '' }}" maxlength="7"
                                                   class="w-full rounded border border-outline-variant px-2 py-1 text-xs uppercase">
                                        </div>
                                        <div>
                                            <label class="block text-[10px] text-on-surface-variant">Sel NIP Guru</label>
                                            <input type="text" name="header_mapping[teacher_nip]" value="{{ $hdrMap['teacher_nip'] ?? '' }}" maxlength="7"
                                                   class="w-full rounded border border-outline-variant px-2 py-1 text-xs uppercase">
                                        </div>
                                        <div>
                                            <label class="block text-[10px] text-on-surface-variant">Sel Kepsek</label>
                                            <input type="text" name="header_mapping[principal_name]" value="{{ $hdrMap['principal_name'] ?? '' }}" maxlength="7"
                                                   class="w-full rounded border border-outline-variant px-2 py-1 text-xs uppercase">
                                        </div>
                                        <div>
                                            <label class="block text-[10px] text-on-surface-variant">Sel NIP Kepsek</label>
                                            <input type="text" name="header_mapping[principal_nip]" value="{{ $hdrMap['principal_nip'] ?? '' }}" maxlength="7"
                                                   class="w-full rounded border border-outline-variant px-2 py-1 text-xs uppercase">
                                        </div>
                                    </div>

                                    <div class="flex justify-end">
                                        <button type="submit"
                                                class="rounded-lg bg-primary-container px-3.5 py-1.5 text-xs font-semibold text-on-primary hover:bg-primary cursor-pointer">
                                            Simpan Perubahan Pemetaan
                                        </button>
                                    </div>
                                </form>
                            </details>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
@endsection
