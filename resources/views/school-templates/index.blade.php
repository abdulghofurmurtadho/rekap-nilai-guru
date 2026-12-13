@extends('layouts.app')

@section('title', 'Tiru Format Excel Sekolah Otomatis')

@section('content')
    @php
        $currentUser = Auth::user();
        $vipModeEnabled = \App\Models\SystemSetting::isVipModeEnabled();
        $isVip = $currentUser && $currentUser->isVip();
        $canAccessPro = $currentUser && $currentUser->canAccessProFeatures();
    @endphp

    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="font-headline text-xl sm:text-2xl font-bold text-on-surface">Tiru Format Excel Sekolah Otomatis (.xlsx)</h1>
                @if ($vipModeEnabled)
                    <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-bold {{ $isVip ? 'bg-indigo-100 text-indigo-800' : 'bg-amber-100 text-amber-900' }}">
                        <span class="material-symbols-outlined text-[15px]">workspace_premium</span>
                        <span>{{ $currentUser->vipStatusLabel() }}</span>
                    </span>
                @endif
            </div>
            <p class="text-sm text-on-surface-variant mt-1">
                Cukup unggah <strong>1 file contoh rekap nilai lama sekolah Anda yang sudah terisi</strong>. Sistem otomatis mempelajari letak tabel, menghapus nama siswa lama, menyesuaikan jumlah baris kelas baru, menjaga rumus asli, dan menggeser tanda tangan Kepala Sekolah dengan rapi!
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
            <div class="font-semibold mb-1">Periksa kembali isian Anda:</div>
            <ul class="list-disc pl-5 space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($vipModeEnabled)
        {{-- Banner / Kartu Penukaran Kode Voucher VIP (Hanya tampil saat Mode VIP Aktif) --}}
        <section class="mb-6 rounded-xl border border-surface-container bg-surface-container-low p-4 sm:p-5 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="space-y-1">
                <div class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-[20px] text-primary">confirmation_number</span>
                    <h2 class="text-sm font-bold text-on-surface">
                        {{ $isVip ? 'Status VIP Anda Aktif — Punya Kode Voucher Tambahan?' : 'Aktifkan Fitur VIP dengan Kode Voucher' }}
                    </h2>
                </div>
                <p class="text-xs text-on-surface-variant leading-relaxed">
                    @if ($isVip)
                        Akun Anda saat ini berstatus <strong>{{ $currentUser->vipStatusLabel() }}</strong>. Seluruh fitur Tiru Format Excel Sekolah Otomatis sudah terbuka penuh.
                    @else
                        Semua fitur inti (Input Nilai, Remedial, Deskripsi Rapor, Cetak Rapor &amp; Download Excel Standar) <strong>100% Gratis</strong>. Masukkan Kode Voucher VIP di samping untuk membuka fitur <strong>Tiru Format Excel Sekolah Otomatis</strong>.
                    @endif
                </p>
            </div>

            <form method="POST" action="{{ route('subscription.redeem') }}" class="flex flex-wrap sm:flex-nowrap items-center gap-2 shrink-0">
                @csrf
                <input type="text"
                       name="code"
                       required
                       maxlength="60"
                       placeholder="Ketik Kode Voucher VIP..."
                       class="w-full sm:w-56 rounded-lg border border-outline-variant bg-white px-3 py-2 text-xs uppercase font-semibold focus:border-primary focus:outline-none">
                <button type="submit"
                        class="rounded-lg bg-primary-container px-4 py-2 text-xs font-semibold text-on-primary shadow-sm hover:bg-primary transition-colors cursor-pointer whitespace-nowrap">
                    Tukar Kode Voucher
                </button>
            </form>
        </section>
    @endif

    @if (! $canAccessPro)
        {{-- Tampilan Pratinjau Ramah untuk Guru Akun Reguler (Gratis) --}}
        <section class="rounded-xl border border-outline-variant/40 bg-surface-container-lowest p-6 sm:p-8 shadow-sm text-center max-w-3xl mx-auto my-4 space-y-4">
            <div class="w-14 h-14 rounded-2xl bg-indigo-100 text-indigo-800 flex items-center justify-center mx-auto">
                <span class="material-symbols-outlined text-[32px]">auto_awesome</span>
            </div>
            <h2 class="font-headline text-lg sm:text-xl font-bold text-on-surface">
                Tidak Perlu Lagi Menyalin Nilai Satu per Satu ke File Excel Sekolah!
            </h2>
            <p class="text-sm text-on-surface-variant leading-relaxed">
                Dengan akun <strong>VIP</strong>, Anda cukup mengunggah file Excel rekap nilai lama dari sekolah Anda (walaupun sudah ada nama siswa tahun lalu di dalamnya). Sistem otomatis mengenali posisi tabel, mengganti daftar siswa sesuai kelas Anda sekarang, mempertahankan rumus Excel asli, dan menjaga tanda tangan Kepala Sekolah di bawah tabel tetap rapi.
            </p>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-left text-xs pt-2">
                <div class="rounded-xl border border-surface-container bg-surface-container-low p-3.5">
                    <div class="font-bold text-on-surface mb-1">1. Tanpa Atur Koordinat</div>
                    <p class="text-on-surface-variant">Cukup pilih file <code>.xlsx</code> lama Anda. Tidak perlu pusing menghitung nomor baris atau huruf kolom.</p>
                </div>
                <div class="rounded-xl border border-surface-container bg-surface-container-low p-3.5">
                    <div class="font-bold text-on-surface mb-1">2. Baris &amp; Tanda Tangan Rapi</div>
                    <p class="text-on-surface-variant">Jumlah siswa lebih banyak atau lebih sedikit? Baris tabel menyesuaikan otomatis tanpa menimpa tanda tangan Kepala Sekolah.</p>
                </div>
                <div class="rounded-xl border border-surface-container bg-surface-container-low p-3.5">
                    <div class="font-bold text-on-surface mb-1">3. Rumus Asli Tetap Hidup</div>
                    <p class="text-on-surface-variant">Jika file sekolah memakai rumus Excel seperti <code>=AVERAGE(...)</code>, rumus tersebut otomatis diteruskan ke seluruh siswa.</p>
                </div>
            </div>
            <div class="pt-2 text-xs text-on-surface-variant">
                Masukkan kode voucher Anda pada kotak <strong>"Tukar Kode Voucher"</strong> di atas untuk langsung menggunakan fitur ini.
            </div>
        </section>
    @else
        {{-- Tampilan Penuh Zero-Config untuk Guru VIP --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            {{-- Form Unggah Contoh File Rekap Lama (Zero-Config) --}}
            <section class="lg:col-span-5 rounded-xl border border-outline-variant/40 bg-surface-container-lowest p-5 shadow-sm">
                <div class="flex items-center gap-2 mb-2">
                    <span class="material-symbols-outlined text-[22px] text-primary">magic_button</span>
                    <h2 class="font-headline text-base font-bold text-on-surface">Unggah Contoh File Rekap Sekolah</h2>
                </div>
                <p class="text-xs text-on-surface-variant mb-4 leading-relaxed">
                    Pilih file Excel (<code>.xlsx</code>) rekap nilai lama dari sekolah Anda. Boleh file kosong maupun file tahun lalu yang sudah terisi nama siswa dan tanda tangan.
                </p>

                <form method="POST" action="{{ route('school-templates.store') }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf

                    <div>
                        <label for="tpl_file" class="block text-xs font-semibold text-on-surface mb-1">
                            1. Pilih Contoh File Rekap Nilai Sekolah (.xlsx) <span class="text-error">*</span>
                        </label>
                        <div data-file-picker class="relative">
                            <input type="file"
                                   id="tpl_file"
                                   name="template_file"
                                   accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
                                   required
                                   data-file-input
                                   class="peer sr-only">
                            <label for="tpl_file"
                                   class="flex items-center gap-3 w-full rounded-lg border border-outline-variant bg-white px-2.5 py-2 text-xs cursor-pointer hover:border-primary/60 peer-focus-visible:border-primary peer-focus-visible:ring-2 peer-focus-visible:ring-primary/20 transition-colors">
                                <span class="inline-flex items-center gap-1.5 rounded-md bg-surface-container px-3 py-1.5 text-xs font-semibold text-primary shrink-0">
                                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">upload_file</span>
                                    <span>Pilih File</span>
                                </span>
                                <span data-file-name
                                      data-empty-text="Belum ada file dipilih"
                                      class="text-xs text-slate-500 dark:text-slate-400 italic truncate min-w-0">Belum ada file dipilih</span>
                            </label>
                        </div>
                    </div>

                    <div>
                        <label for="tpl_name" class="block text-xs font-semibold text-on-surface mb-1">
                            2. Nama Format (Opsional)
                        </label>
                        <input type="text"
                               id="tpl_name"
                               name="name"
                               value="{{ old('name') }}"
                               maxlength="150"
                               placeholder="Kosongkan untuk memakai nama file otomatis"
                               class="w-full rounded-lg border border-outline-variant bg-white px-3 py-2 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none">
                    </div>

                    {{-- Opsi Buat Komponen Bobot Otomatis --}}
                    <div class="rounded-xl border border-surface-container bg-surface-container-low p-3.5 space-y-2">
                        <label class="flex items-start gap-2.5 cursor-pointer">
                            <input type="checkbox"
                                   name="auto_create_components"
                                   value="1"
                                   @checked(old('auto_create_components'))
                                   class="mt-0.5 rounded border-outline-variant text-primary focus:ring-primary">
                            <span class="text-xs text-on-surface leading-relaxed">
                                <strong>Sekalian buatkan komponen bobot penilaian</strong> mengikuti kolom nilai yang ada di file contoh ini (jika kelas/mapel belum memiliki komponen).
                            </span>
                        </label>
                    </div>

                    {{-- Panel Lipat Pengaturan Lanjutan (Sembunyikan Kerumitan Teknis) --}}
                    <details class="rounded-xl border border-outline-variant/50 bg-white p-3.5">
                        <summary class="text-xs font-semibold text-on-surface-variant hover:text-primary cursor-pointer list-none flex items-center justify-between">
                            <span>Pengaturan Lanjutan (Tidak Perlu Diisi Kecuali Hasil Kurang Sesuai)</span>
                            <span class="material-symbols-outlined text-[16px]">expand_more</span>
                        </summary>

                        <div class="mt-3 pt-3 border-t border-outline-variant/30 space-y-3">
                            <p class="text-[11px] text-on-surface-variant leading-relaxed">
                                Biarkan kolom di bawah ini kosong agar sistem mendeteksi semuanya secara otomatis. Isi hanya jika Anda ingin menentukan nomor baris atau huruf kolom secara manual.
                            </p>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                <div>
                                    <label class="block text-[11px] font-semibold text-on-surface mb-0.5">Baris Awal Siswa</label>
                                    <input type="number"
                                           name="start_row"
                                           value="{{ old('start_row') }}"
                                           min="1"
                                           max="500"
                                           placeholder="Otomatis"
                                           class="w-full rounded-lg border border-outline-variant bg-white px-2.5 py-1.5 text-xs">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-semibold text-on-surface mb-0.5">Nama Sheet</label>
                                    <input type="text"
                                           name="sheet_name"
                                           value="{{ old('sheet_name') }}"
                                           maxlength="100"
                                           placeholder="Sheet pertama"
                                           class="w-full rounded-lg border border-outline-variant bg-white px-2.5 py-1.5 text-xs">
                                </div>
                            </div>

                            <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                                <div>
                                    <label class="block text-[11px] font-medium text-on-surface mb-0.5">Kolom No</label>
                                    <input type="text" name="column_mapping[no]" value="{{ old('column_mapping.no') }}" maxlength="3" placeholder="Otomatis"
                                           class="w-full rounded border border-outline-variant px-2 py-1 text-xs uppercase">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-medium text-on-surface mb-0.5">Kolom NIS</label>
                                    <input type="text" name="column_mapping[student_code]" value="{{ old('column_mapping.student_code') }}" maxlength="3" placeholder="Otomatis"
                                           class="w-full rounded border border-outline-variant px-2 py-1 text-xs uppercase">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-medium text-on-surface mb-0.5">Kolom Nama</label>
                                    <input type="text" name="column_mapping[student_name]" value="{{ old('column_mapping.student_name') }}" maxlength="3" placeholder="Otomatis"
                                           class="w-full rounded border border-outline-variant px-2 py-1 text-xs uppercase">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-medium text-on-surface mb-0.5">Kolom L/P</label>
                                    <input type="text" name="column_mapping[gender]" value="{{ old('column_mapping.gender') }}" maxlength="3" placeholder="Otomatis"
                                           class="w-full rounded border border-outline-variant px-2 py-1 text-xs uppercase">
                                </div>
                                <div class="col-span-2">
                                    <label class="block text-[11px] font-medium text-on-surface mb-0.5">Kolom Nilai (Pisah Koma)</label>
                                    <input type="text"
                                           name="column_mapping[components]"
                                           value="{{ is_array(old('column_mapping.components')) ? implode(', ', old('column_mapping.components')) : old('column_mapping.components') }}"
                                           placeholder="Otomatis (mis: E, F, G)"
                                           class="w-full rounded border border-outline-variant px-2 py-1 text-xs uppercase">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-medium text-on-surface mb-0.5">Nilai Akhir</label>
                                    <input type="text" name="column_mapping[final_score]" value="{{ old('column_mapping.final_score') }}" maxlength="3" placeholder="Otomatis"
                                           class="w-full rounded border border-outline-variant px-2 py-1 text-xs uppercase">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-medium text-on-surface mb-0.5">Status KKM</label>
                                    <input type="text" name="column_mapping[status]" value="{{ old('column_mapping.status') }}" maxlength="3" placeholder="Otomatis"
                                           class="w-full rounded border border-outline-variant px-2 py-1 text-xs uppercase">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-medium text-on-surface mb-0.5">Deskripsi</label>
                                    <input type="text" name="column_mapping[description]" value="{{ old('column_mapping.description') }}" maxlength="3" placeholder="Otomatis"
                                           class="w-full rounded border border-outline-variant px-2 py-1 text-xs uppercase">
                                </div>
                            </div>

                            <div class="grid grid-cols-3 gap-2 pt-2 border-t border-outline-variant/30">
                                <div>
                                    <label class="block text-[10px] text-on-surface-variant">Sel Sekolah</label>
                                    <input type="text" name="header_mapping[school_name]" value="{{ old('header_mapping.school_name') }}" maxlength="7" placeholder="Otomatis"
                                           class="w-full rounded border border-outline-variant px-2 py-1 text-xs uppercase">
                                </div>
                                <div>
                                    <label class="block text-[10px] text-on-surface-variant">Sel Kelas</label>
                                    <input type="text" name="header_mapping[classroom_name]" value="{{ old('header_mapping.classroom_name') }}" maxlength="7" placeholder="Otomatis"
                                           class="w-full rounded border border-outline-variant px-2 py-1 text-xs uppercase">
                                </div>
                                <div>
                                    <label class="block text-[10px] text-on-surface-variant">Sel Mapel</label>
                                    <input type="text" name="header_mapping[subject_name]" value="{{ old('header_mapping.subject_name') }}" maxlength="7" placeholder="Otomatis"
                                           class="w-full rounded border border-outline-variant px-2 py-1 text-xs uppercase">
                                </div>
                                <div>
                                    <label class="block text-[10px] text-on-surface-variant">Sel KKM</label>
                                    <input type="text" name="header_mapping[kkm]" value="{{ old('header_mapping.kkm') }}" maxlength="7" placeholder="Otomatis"
                                           class="w-full rounded border border-outline-variant px-2 py-1 text-xs uppercase">
                                </div>
                                <div>
                                    <label class="block text-[10px] text-on-surface-variant">Sel Guru</label>
                                    <input type="text" name="header_mapping[teacher_name]" value="{{ old('header_mapping.teacher_name') }}" maxlength="7" placeholder="Otomatis"
                                           class="w-full rounded border border-outline-variant px-2 py-1 text-xs uppercase">
                                </div>
                                <div>
                                    <label class="block text-[10px] text-on-surface-variant">Sel Thn Ajar</label>
                                    <input type="text" name="header_mapping[academic_year]" value="{{ old('header_mapping.academic_year') }}" maxlength="7" placeholder="Otomatis"
                                           class="w-full rounded border border-outline-variant px-2 py-1 text-xs uppercase">
                                </div>
                            </div>
                        </div>
                    </details>

                    <button type="submit"
                            class="w-full inline-flex items-center justify-center gap-2 rounded-lg bg-primary-container px-4 py-3 text-sm font-bold text-on-primary shadow-sm hover:bg-primary transition-colors cursor-pointer">
                        <span class="material-symbols-outlined text-[20px]">auto_fix_high</span>
                        <span>Simpan &amp; Pelajari Format Otomatis</span>
                    </button>
                </form>
            </section>

            {{-- Daftar Template Sekolah Tersimpan --}}
            <section class="lg:col-span-7 rounded-xl border border-outline-variant/40 bg-surface-container-lowest p-5 shadow-sm">
                <div class="flex items-center justify-between gap-2 mb-4">
                    <div>
                        <h2 class="font-headline text-base font-bold text-on-surface">Format Sekolah yang Sudah Siap Dipakai</h2>
                        <p class="text-xs text-on-surface-variant">Anda memiliki {{ $templates->count() }} format Excel sekolah tersimpan.</p>
                    </div>
                </div>

                @if ($templates->isEmpty())
                    <div class="rounded-xl border border-surface-container bg-surface-container-low p-8 text-center">
                        <span class="material-symbols-outlined text-[36px] text-on-surface-variant/60">table_view</span>
                        <h3 class="mt-2 text-sm font-semibold text-on-surface">Belum Ada Format Sekolah Tersimpan</h3>
                        <p class="mt-1 text-xs text-on-surface-variant max-w-md mx-auto leading-relaxed">
                            Unggah 1 file contoh rekap nilai lama dari sekolah Anda di sebelah kiri, lalu klik <strong>"Simpan &amp; Pelajari Format Otomatis"</strong>.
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
                                            <span class="material-symbols-outlined text-[20px] text-emerald-600">check_circle</span>
                                            <h3 class="font-headline text-sm font-bold text-on-surface">{{ $tpl->name }}</h3>
                                        </div>
                                        <p class="text-xs text-emerald-800 font-medium mt-1">
                                            Format siap digunakan! Sistem otomatis meniru kop, tabel, rumus, dan kolom tanda tangan dari file contoh ini.
                                        </p>
                                        @if ($tpl->detected_summary)
                                            <p class="text-[11px] text-on-surface-variant mt-0.5">
                                                {{ $tpl->detected_summary }}
                                            </p>
                                        @endif
                                    </div>

                                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                                        <a href="{{ route('school-templates.download', $tpl->id) }}"
                                           class="inline-flex items-center gap-1 rounded-lg border border-outline-variant bg-white px-2.5 py-1.5 text-xs font-semibold text-on-surface hover:bg-surface-container-low">
                                            <span class="material-symbols-outlined text-[15px]">download</span>
                                            <span>File Contoh Asli</span>
                                        </a>

                                        <form method="POST"
                                              action="{{ route('school-templates.destroy', $tpl->id) }}"
                                              data-confirm="Hapus format sekolah &quot;{{ $tpl->name }}&quot;?">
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

                                {{-- Panel Lipat Pengaturan Lanjutan per Template --}}
                                <details class="pt-1 border-t border-outline-variant/30">
                                    <summary class="text-xs font-semibold text-on-surface-variant hover:text-primary cursor-pointer list-none">
                                        Pengaturan Lanjutan (Sesuaikan Baris / Kolom Manual)
                                    </summary>

                                    <form method="POST"
                                          action="{{ route('school-templates.update', $tpl->id) }}"
                                          enctype="multipart/form-data"
                                          class="mt-3 rounded-xl border border-surface-container bg-white p-4 space-y-3">
                                        @csrf
                                        @method('PUT')

                                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                            <div>
                                                <label class="block text-xs font-semibold text-on-surface mb-1">Nama Format *</label>
                                                <input type="text" name="name" value="{{ $tpl->name }}" required maxlength="150"
                                                       class="w-full rounded-lg border border-outline-variant px-3 py-1.5 text-xs">
                                            </div>
                                            <div>
                                                <label class="block text-xs font-semibold text-on-surface mb-1">Baris Awal Siswa *</label>
                                                <input type="number" name="start_row" value="{{ $tpl->start_row }}" required min="1" max="500"
                                                       class="w-full rounded-lg border border-outline-variant px-3 py-1.5 text-xs">
                                            </div>
                                            <div>
                                                <label class="block text-xs font-semibold text-on-surface mb-1">Jml Baris Contoh Lama</label>
                                                <input type="number" name="sample_row_count" value="{{ $tpl->sample_row_count ?? 1 }}" min="1" max="500"
                                                       class="w-full rounded-lg border border-outline-variant px-3 py-1.5 text-xs">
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
                                                <label class="block text-[11px] font-medium text-on-surface mb-0.5">Nilai Akhir</label>
                                                <input type="text" name="column_mapping[final_score]" value="{{ $colMap['final_score'] ?? '' }}" maxlength="3"
                                                       class="w-full rounded border border-outline-variant px-2 py-1 text-xs uppercase">
                                            </div>
                                            <div>
                                                <label class="block text-[11px] font-medium text-on-surface mb-0.5">Status KKM</label>
                                                <input type="text" name="column_mapping[status]" value="{{ $colMap['status'] ?? '' }}" maxlength="3"
                                                       class="w-full rounded border border-outline-variant px-2 py-1 text-xs uppercase">
                                            </div>
                                        </div>

                                        <div class="flex justify-end">
                                            <button type="submit"
                                                    class="rounded-lg bg-primary-container px-3.5 py-1.5 text-xs font-semibold text-on-primary hover:bg-primary cursor-pointer">
                                                Simpan Perubahan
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
    @endif
@endsection
