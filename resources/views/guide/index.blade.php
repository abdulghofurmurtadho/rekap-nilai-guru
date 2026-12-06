@extends('layouts.app')

@section('title', 'Panduan Penggunaan')

@section('content')
    {{-- Header Ramah --}}
    <div class="mb-6 rounded-xl bg-gradient-to-r from-primary via-primary-container to-surface-tint text-on-primary p-6 shadow-md">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-on-primary-container">Bantuan &amp; Petunjuk Ringkas</p>
                <h1 class="mt-1 text-xl sm:text-2xl font-bold text-white">Panduan Penggunaan RekapNilai Guru</h1>
                <p class="mt-1.5 text-sm text-primary-fixed max-w-2xl leading-relaxed">
                    Ikuti 6 langkah sederhana di bawah ini secara berurutan. Anda tidak perlu khawatir salah klik — data yang terhapus bisa dipulihkan kembali dan nilai yang sedang diketik otomatis tersimpan sementara di browser.
                </p>
            </div>
            <a href="{{ route('dashboard') }}"
               class="inline-flex items-center gap-1.5 self-start sm:self-center shrink-0 rounded-lg bg-white/15 border border-white/25 px-3.5 py-2 text-xs font-semibold text-white hover:bg-white/25">
                <span>&larr; Kembali ke Dashboard</span>
            </a>
        </div>
    </div>

    {{-- 6 Langkah Berurutan --}}
    <section class="mb-8 space-y-4">
        <h2 class="text-base font-bold text-slate-900">Alur Kerja Guru (Langkah demi Langkah)</h2>

        {{-- Langkah 1 --}}
        <article class="rounded-xl border border-outline-variant/40 bg-surface-container-lowest p-5 shadow-sm">
            <div class="flex flex-col sm:flex-row sm:items-start gap-4">
                <div class="w-10 h-10 rounded-full bg-primary text-on-primary font-bold text-base flex items-center justify-center shrink-0">
                    1
                </div>
                <div class="flex-1">
                    <h3 class="text-base font-semibold text-slate-900">Atur Profil Sekolah, Nama &amp; NIP Kepala Sekolah</h3>
                    <p class="mt-1 text-sm text-slate-600 leading-relaxed">
                        Lengkapi nama lengkap Anda, NIP/NUPTK, nama sekolah, serta nama dan NIP Kepala Sekolah. Data ini akan muncul <strong>otomatis pada kop atas dan kolom tanda tangan</strong> saat Anda mengunduh Excel atau mencetak laporan nilai, sehingga tidak perlu mengetik ulang setiap kali cetak.
                    </p>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <a href="{{ route('profile.edit') }}"
                           class="inline-flex items-center gap-1.5 rounded-lg bg-surface-container-low border border-surface-container px-3 py-1.5 text-xs font-semibold text-primary hover:bg-surface-container">
                            Buka Profil &amp; Sekolah &rarr;
                        </a>
                    </div>
                </div>
            </div>
        </article>

        {{-- Langkah 2 --}}
        <article class="rounded-xl border border-outline-variant/40 bg-surface-container-lowest p-5 shadow-sm">
            <div class="flex flex-col sm:flex-row sm:items-start gap-4">
                <div class="w-10 h-10 rounded-full bg-primary text-on-primary font-bold text-base flex items-center justify-center shrink-0">
                    2
                </div>
                <div class="flex-1">
                    <h3 class="text-base font-semibold text-slate-900">Cek Tahun Ajaran Aktif, Kelas, dan Daftar Siswa</h3>
                    <p class="mt-1 text-sm text-slate-600 leading-relaxed">
                        Pastikan <strong>Tahun Ajaran &amp; Semester</strong> yang sedang berjalan sudah berstatus <em>Aktif</em>. Setelah itu buat daftar <strong>Kelas / Rombel</strong> (misalnya 7-A, 7-B), lalu masukkan nama siswa. Anda bisa menambah siswa satu per satu (jika NIS dikosongkan, kode otomatis seperti <code>SW-0001</code> akan dibuatkan) atau langsung <strong>Import dari Excel/CSV</strong> menggunakan template resmi.
                    </p>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <a href="{{ route('academic-years.index') }}"
                           class="inline-flex items-center gap-1.5 rounded-lg bg-slate-50 border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100">
                            Tahun Ajaran &rarr;
                        </a>
                        <a href="{{ route('classes.index') }}"
                           class="inline-flex items-center gap-1.5 rounded-lg bg-slate-50 border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100">
                            Kelas / Rombel &rarr;
                        </a>
                        <a href="{{ route('students.index') }}"
                           class="inline-flex items-center gap-1.5 rounded-lg bg-surface-container-low border border-surface-container px-3 py-1.5 text-xs font-semibold text-primary hover:bg-surface-container">
                            Data Siswa &rarr;
                        </a>
                        <a href="{{ route('students.import.index') }}"
                           class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-50 border border-emerald-200 px-3 py-1.5 text-xs font-semibold text-emerald-800 hover:bg-emerald-100">
                            Import Siswa Excel &rarr;
                        </a>
                    </div>
                </div>
            </div>
        </article>

        {{-- Langkah 3 --}}
        <article class="rounded-xl border border-outline-variant/40 bg-surface-container-lowest p-5 shadow-sm">
            <div class="flex flex-col sm:flex-row sm:items-start gap-4">
                <div class="w-10 h-10 rounded-full bg-primary text-on-primary font-bold text-base flex items-center justify-center shrink-0">
                    3
                </div>
                <div class="flex-1">
                    <h3 class="text-base font-semibold text-slate-900">Buat Mata Pelajaran, Batas KKM, dan Atur Bobot Penilaian</h3>
                    <p class="mt-1 text-sm text-slate-600 leading-relaxed">
                        Tambahkan mata pelajaran yang Anda ampu beserta <strong>batas KKM</strong> (misalnya 75) dan cara pembulatan nilai. Selanjutnya buka menu <strong>Bobot Penilaian</strong> untuk mengatur komponen seperti Tugas Harian, UTS, dan UAS.
                    </p>
                    <p class="mt-2 rounded-lg bg-amber-50 border border-amber-200 px-3 py-2 text-xs text-amber-900">
                        <strong>Penting:</strong> Total seluruh bobot komponen wajib pas <strong>100%</strong> (indikator berwarna hijau). Jika kurang atau lebih dari 100%, tombol simpan bobot dan perhitungan nilai akhir belum bisa digunakan.
                    </p>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <a href="{{ route('subjects.index') }}"
                           class="inline-flex items-center gap-1.5 rounded-lg bg-slate-50 border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100">
                            Mata Pelajaran &amp; KKM &rarr;
                        </a>
                        <a href="{{ route('components.index') }}"
                           class="inline-flex items-center gap-1.5 rounded-lg bg-surface-container-low border border-surface-container px-3 py-1.5 text-xs font-semibold text-primary hover:bg-surface-container">
                            Atur Bobot Penilaian &rarr;
                        </a>
                    </div>
                </div>
            </div>
        </article>

        {{-- Langkah 4 --}}
        <article class="rounded-xl border border-outline-variant/40 bg-surface-container-lowest p-5 shadow-sm">
            <div class="flex flex-col sm:flex-row sm:items-start gap-4">
                <div class="w-10 h-10 rounded-full bg-primary text-on-primary font-bold text-base flex items-center justify-center shrink-0">
                    4
                </div>
                <div class="flex-1">
                    <h3 class="text-base font-semibold text-slate-900">Mengisi Nilai Siswa di Tabel Spreadsheet</h3>
                    <p class="mt-1 text-sm text-slate-600 leading-relaxed">
                        Pilih Tahun Ajaran, Kelas, dan Mata Pelajaran, lalu ketik angka nilai (<code>0</code> sampai <code>100</code>) langsung di kotak tabel seperti di Excel.
                    </p>
                    <ul class="mt-2 list-disc pl-5 text-sm text-slate-600 space-y-1">
                        <li>Tekan <strong>Enter</strong> untuk turun ke siswa berikutnya, <strong>Tab</strong> untuk geser ke kolom sebelah, atau gunakan <strong>tombol panah</strong> di keyboard.</li>
                        <li>Setiap angka yang diketik <strong>otomatis tersimpan sementara di browser</strong>. Jadi bila Wi-Fi atau listrik tiba-tiba mati, ketikan Anda tetap aman.</li>
                        <li>Setelah selesai mengetik, <strong>wajib klik tombol "Simpan Semua Nilai"</strong> agar nilai resmi tersimpan ke server dan Nilai Akhir + status Tuntas/Remedial terhitung otomatis.</li>
                    </ul>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <a href="{{ route('grades.index') }}"
                           class="inline-flex items-center gap-1.5 rounded-lg bg-primary-container px-3.5 py-1.5 text-xs font-semibold text-on-primary rounded-lg shadow-sm hover:bg-primary transition-colors duration-150">
                            Buka Input &amp; Rekap Nilai &rarr;
                        </a>
                    </div>
                </div>
            </div>
        </article>

        {{-- Langkah 5 --}}
        <article class="rounded-xl border border-outline-variant/40 bg-surface-container-lowest p-5 shadow-sm">
            <div class="flex flex-col sm:flex-row sm:items-start gap-4">
                <div class="w-10 h-10 rounded-full bg-primary text-on-primary font-bold text-base flex items-center justify-center shrink-0">
                    5
                </div>
                <div class="flex-1">
                    <h3 class="text-base font-semibold text-slate-900">Unduh File Excel (.xlsx) atau Cetak Laporan Siap Tanda Tangan</h3>
                    <p class="mt-1 text-sm text-slate-600 leading-relaxed">
                        Jika nilai sudah lengkap, buka menu <strong>Export &amp; Laporan</strong>. Anda dapat mengunduh file <strong>Excel (.xlsx)</strong> atau <strong>CSV</strong> yang sudah rapi dengan kop sekolah dan statistik kelas, menggunakan <strong>Template Sekolah (.xlsx)</strong> jika sekolah Anda memiliki format file Excel resmi sendiri, atau memilih <strong>Print View (A4 / F4)</strong> untuk mencetak langsung maupun menyimpan sebagai PDF lengkap dengan blok tanda tangan Kepala Sekolah dan Guru.
                    </p>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <a href="{{ route('reports.index') }}"
                           class="inline-flex items-center gap-1.5 rounded-lg bg-surface-container-low border border-surface-container px-3 py-1.5 text-xs font-semibold text-primary hover:bg-surface-container">
                            Buka Export &amp; Laporan &rarr;
                        </a>
                        <a href="{{ route('school-templates.index') }}"
                           class="inline-flex items-center gap-1.5 rounded-lg bg-white border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100">
                            Atur Template Format Sekolah &rarr;
                        </a>
                    </div>
                </div>
            </div>
        </article>

        {{-- Langkah 6 --}}
        <article class="rounded-xl border border-outline-variant/40 bg-surface-container-lowest p-5 shadow-sm">
            <div class="flex flex-col sm:flex-row sm:items-start gap-4">
                <div class="w-10 h-10 rounded-full bg-tertiary-container text-white font-bold text-base flex items-center justify-center shrink-0">
                    6
                </div>
                <div class="flex-1">
                    <h3 class="text-base font-semibold text-slate-900">Menjaga Keamanan Data (Tong Sampah &amp; Simpan Cadangan Data)</h3>
                    <p class="mt-1 text-sm text-slate-600 leading-relaxed">
                        Bila Anda tidak sengaja menghapus nama siswa, kelas, atau mata pelajaran, data tersebut tidak langsung hilang melainkan masuk ke <strong>Tong Sampah</strong> dan bisa dipulihkan dengan 1 klik. Selain itu, biasakan menggunakan fitur <strong>Simpan Cadangan Data</strong> setiap selesai menginput nilai ujian atau di akhir semester — dan jika sewaktu-waktu perlu, Anda dapat memakai fitur <strong>Kembalikan Data</strong> dari file cadangan di laptop Anda.
                    </p>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <a href="{{ route('trash.index') }}"
                           class="inline-flex items-center gap-1.5 rounded-lg bg-slate-50 border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100">
                            Buka Tong Sampah &rarr;
                        </a>
                        <a href="{{ route('backups.index') }}"
                           class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-50 border border-emerald-200 px-3 py-1.5 text-xs font-semibold text-emerald-800 hover:bg-emerald-100">
                            Buka Cadangkan &amp; Pulihkan Data &rarr;
                        </a>
                    </div>
                </div>
            </div>
        </article>
    </section>

    {{-- Bagian 5 Tips Fitur Praktis --}}
    <section class="mb-8 rounded-xl border border-surface-container bg-surface-container-low p-5 sm:p-6">
        <div class="mb-4">
            <h2 class="text-base font-bold text-slate-900">5 Fitur Praktis untuk Menghemat Waktu Guru</h2>
            <p class="text-xs text-slate-600 mt-0.5">Manfaatkan fitur pintasan berikut agar pekerjaan administrasi nilai jauh lebih cepat.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5 text-sm">
            <div class="rounded-lg border border-slate-200 bg-white p-4">
                <h3 class="font-semibold text-slate-900">1. Generator Deskripsi Rapor Otomatis</h3>
                <p class="mt-1 text-xs text-slate-600 leading-relaxed">
                    Di menu <a href="{{ route('reports.index') }}" class="font-semibold text-primary underline">Export &amp; Laporan</a>, ketik ringkasan materi pokok (mis. <em>"operasi hitung bilangan bulat"</em>) lalu klik <strong>Buat Deskripsi</strong>. Tinggal klik <strong>Salin Teks</strong> di sebelah nama siswa untuk ditempel ke e-Rapor.
                </p>
            </div>
            <div class="rounded-lg border border-slate-200 bg-white p-4">
                <h3 class="font-semibold text-slate-900">2. Pencatatan Nilai Remedial Tanpa Hapus Nilai Asli</h3>
                <p class="mt-1 text-xs text-slate-600 leading-relaxed">
                    Untuk siswa berstatus <strong>REMEDIAL</strong> di tabel <a href="{{ route('grades.index') }}" class="font-semibold text-primary underline">Input Nilai</a>, klik <strong>+ Input Remedial</strong> lalu pilih aturan <em>Mentok KKM</em> atau <em>Ambil Nilai Tertinggi</em>. Nilai murni tetap tersimpan sebagai bukti histori.
                </p>
            </div>
            <div class="rounded-lg border border-slate-200 bg-white p-4">
                <h3 class="font-semibold text-slate-900">3. Salin Pengaturan Bobot dari Kelas Lain</h3>
                <p class="mt-1 text-xs text-slate-600 leading-relaxed">
                    Mengajar beberapa kelas paralel (7-A, 7-B, 7-C)? Buka menu <a href="{{ route('components.index') }}" class="font-semibold text-primary underline">Bobot Penilaian</a> lalu gunakan panel <strong>Salin Komponen &amp; Bobot dari Kelas Lain</strong> agar tidak mengetik ulang.
                </p>
            </div>
            <div class="rounded-lg border border-slate-200 bg-white p-4">
                <h3 class="font-semibold text-slate-900">4. Isi Nilai Massal untuk Sel Kosong</h3>
                <p class="mt-1 text-xs text-slate-600 leading-relaxed">
                    Di header kolom komponen pada halaman <a href="{{ route('grades.index') }}" class="font-semibold text-primary underline">Input Nilai</a>, klik tombol kecil <strong>Isi Kosong</strong> untuk mengisi satu angka (0–100) ke semua kotak yang masih kosong sekaligus tanpa menimpa nilai yang sudah ada.
                </p>
            </div>
            <div class="rounded-lg border border-slate-200 bg-white p-4 md:col-span-2">
                <h3 class="font-semibold text-slate-900">5. Salin Daftar Siswa ke Kelas / Semester Baru</h3>
                <p class="mt-1 text-xs text-slate-600 leading-relaxed">
                    Saat berganti semester (misalnya Ganjil ke Genap), buat kelas barunya lalu buka <a href="{{ route('students.index') }}" class="font-semibold text-primary underline">Data Siswa</a> dan pakai panel <strong>Salin Siswa dari Kelas Sebelumnya</strong>. Seluruh siswa aktif langsung tersalin rapi tanpa duplikasi.
                </p>
            </div>
        </div>
    </section>

    {{-- Bagian Tanya Jawab & Solusi Cepat --}}
    <section class="rounded-xl border border-outline-variant/40 bg-surface-container-lowest p-5 shadow-sm sm:p-6">
        <div class="mb-4">
            <h2 class="text-base font-bold text-slate-900">Tanya Jawab &amp; Solusi Cepat (Jika Terjadi Kendala)</h2>
            <p class="text-xs text-slate-500 mt-0.5">Klik pertanyaan di bawah ini untuk melihat penjelasan singkatnya.</p>
        </div>

        <div class="divide-y divide-slate-200">
            <details class="py-3.5 group" open>
                <summary class="flex items-center justify-between gap-3 cursor-pointer list-none font-semibold text-sm text-slate-900">
                    <span>Internet atau Wi-Fi tiba-tiba putus saat sedang mengetik nilai, apakah nilai saya hilang?</span>
                    <span class="text-primary text-xs font-medium shrink-0">Lihat jawaban</span>
                </summary>
                <p class="mt-2 text-sm text-slate-600 leading-relaxed">
                    <strong>Tenang, nilai Anda tidak hilang.</strong> Setiap kali Anda mengetik angka di tabel nilai, sistem otomatis menyimpannya sebagai draf sementara di browser laptop/HP Anda. Jika koneksi putus saat menekan tombol simpan, akan muncul pemberitahuan bahwa draf lokal aman. Tunggu internet menyambung kembali (atau buka ulang halaman tersebut), draf nilai akan muncul kembali dan Anda tinggal klik <strong>"Simpan Semua Nilai"</strong>.
                </p>
            </details>

            <details class="py-3.5 group">
                <summary class="flex items-center justify-between gap-3 cursor-pointer list-none font-semibold text-sm text-slate-900">
                    <span>Saya tidak sengaja menghapus nama siswa atau kelas, bagaimana cara mengembalikannya?</span>
                    <span class="text-primary text-xs font-medium shrink-0">Lihat jawaban</span>
                </summary>
                <p class="mt-2 text-sm text-slate-600 leading-relaxed">
                    Jangan panik. Aplikasi ini menggunakan sistem <strong>Tong Sampah</strong> sehingga data yang dihapus tidak benar-benar hilang. Buka menu <a href="{{ route('trash.index') }}" class="font-semibold text-primary underline">Tong Sampah</a> di sebelah kiri, cari nama siswa/kelas/mapel yang terhapus, lalu klik tombol hijau <strong>"Pulihkan Data"</strong>. Data akan langsung kembali seperti semula.
                </p>
            </details>

            <details class="py-3.5 group">
                <summary class="flex items-center justify-between gap-3 cursor-pointer list-none font-semibold text-sm text-slate-900">
                    <span>Kenapa nilai akhir siswa belum muncul atau statusnya masih "Belum Lengkap"?</span>
                    <span class="text-primary text-xs font-medium shrink-0">Lihat jawaban</span>
                </summary>
                <p class="mt-2 text-sm text-slate-600 leading-relaxed">
                    Ada dua penyebab yang paling sering terjadi: (1) Masih ada minimal satu kotak nilai komponen (misalnya UAS atau Tugas) untuk siswa tersebut yang masih kosong — karena sistem <em>tidak pernah</em> mengubah kotak kosong menjadi angka 0 secara otomatis; atau (2) Total bobot di menu <a href="{{ route('components.index') }}" class="font-semibold text-primary underline">Bobot Penilaian</a> belum tepat <strong>100%</strong>. Lengkapi kotak yang kosong dan pastikan total bobot pas 100%, lalu klik <strong>"Simpan Semua Nilai"</strong>.
                </p>
            </details>

            <details class="py-3.5 group">
                <summary class="flex items-center justify-between gap-3 cursor-pointer list-none font-semibold text-sm text-slate-900">
                    <span>Bagaimana cara membuka aplikasi ini lewat HP?</span>
                    <span class="text-primary text-xs font-medium shrink-0">Lihat jawaban</span>
                </summary>
                <p class="mt-2 text-sm text-slate-600 leading-relaxed">
                    Anda tidak perlu menginstal aplikasi tambahan. Cukup buka browser di HP Anda (Chrome atau Safari), ketikkan alamat link aplikasi yang sama seperti di laptop, lalu masuk menggunakan email dan kata sandi akun guru Anda. Tampilan menu otomatis menyesuaikan layar HP (klik tombol garis tiga di kiri atas untuk membuka daftar menu).
                </p>
            </details>
        </div>
    </section>
@endsection
