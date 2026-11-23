# PRD COMPREHENSIVE & PRODUCTION-READY (FINAL AUDITED)
## SISTEM GENERATOR & REKAP NILAI SISWA ("RekapNilai Guru")
**Target Auditor / Executor:** AI Agent (Antigravity) & Lead Developer  
**Prinsip Utama:** *Zero Data Loss*, *High Accuracy*, *Low Resource Usage* (Ramah Laptop Spek Rendah), *High Security (Multi-Tenant)*.

---

## 1. RINGKASAN PRODUK & TUJUAN UTAMA
* **Nama Produk:** RekapNilai Guru (Sistem Manajemen Rekap Nilai & Generator Laporan).
* **Tujuan Utama:** Membantu guru mengelola data kelas & siswa, mengonfigurasi komponen/bobot nilai serta KKM, menginput dan menghitung nilai secara otomatis dan presisi, menjaga keamanan & keutuhan data agar **tidak pernah hilang atau rusak**, serta memfasilitasi *import/export* data dengan format Excel/CSV secara mulus.
* **Pengguna Utama:** Guru mata pelajaran / wali kelas di lingkungan sekolah maupun rumah.
* **Lingkungan Akses:** Aplikasi Web responsif yang diakses via browser modern (Chrome, Edge, Firefox, Safari) pada PC/Laptop (termasuk spesifikasi rendah) maupun HP/Tablet.

---

## 2. ARSITEKTUR KEAMANAN & ISOLASI DATA (100% MANDATORY)

### 2.1 Autentikasi & Keamanan Sesi
1. **Password Hashing:** Menggunakan algoritma `bcrypt` (cost factor min. 10) atau `Argon2id`.
2. **Proteksi Token & CSRF:** Semua *form submit* dan request AJAX/API wajib menyertakan token CSRF yang valid.
3. **Session Management:** Gunakan *HTTP-only, Secure, SameSite=Lax* cookie untuk menyimpan token sesi guna mencegah serangan XSS.

### 2.2 Isolasi Data Antar Pengguna (Multi-Tenant Isolation)
1. **Strict User Scoping:** Setiap entitas di database wajib memiliki relasi ke `user_id`.
2. **Query Level Restriction:** Seluruh operasi database (`SELECT`, `INSERT`, `UPDATE`, `DELETE`) **WAJIB** menambahkan kondisi filter `WHERE user_id = current_user_id AND deleted_at IS NULL`.
3. **Penyekapan Akses Direct ID:** Mencegah pengguna mengakses data milik guru lain dengan mengganti ID pada URL (pemeriksaan kepemilikan data di tingkat *middleware/controller*).

---

## 3. PRINSIP PERFORMA & KEUTUHAN DATA (ZERO-DATA-LOSS)

### 3.1 Proteksi Keutuhan Data (*Zero Data Loss*)
1. **Soft Delete Mandatory:** Tidak boleh ada operasi `HARD DELETE` pada tabel `students`, `classes`, `subjects`, dan `assessment_components`. Gunakan kolom `deleted_at` (Timestamp/Nullable). Data yang dihapus masuk ke tab "Tong Sampah / Arsip" dan bisa dipulihkan (*Restore*).
2. **Database Transactional Integrity:** Operasi penyimpan nilai massal per kelas wajib dibungkus dalam `BEGIN TRANSACTION` ... `COMMIT` / `ROLLBACK`. Jika ada 1 baris gagal, seluruh transaksi dibatalkan dan mengembalikan pesan *error* yang jelas.
3. **Local Storage Draft Buffer (Anti-Rungkad Koneksi):**
   * Key penamaan local storage wajib spesifik: `draft_scores_{user_id}_{class_id}_{subject_id}`.
   * Saat guru menginput nilai di tabel, setiap perubahan input secara otomatis disimpan ke `localStorage` browser sebagai draf buffer.
   * Jika koneksi internet terputus atau browser tertutup tidak sengaja, sistem akan memulihkan draf nilai tersebut saat halaman dibuka kembali.
4. **Unsaved Changes Warning:** Menampilkan konfirmasi dialog browser `beforeunload` jika ada sel nilai yang diubah tetapi belum ditekan tombol "Simpan".

### 3.2 Ramah Laptop Spek Rendah (*Low Resource Standard*)
1. **Lightweight Frontend:** Dilarang menggunakan *framework/library* visual yang berlebihan. Gunakan CSS yang efisien dan minim manipulasi DOM berat.
2. **Pagination & Lazy Render:** Rekap tabel besar dibatasi per kelas (maksimal 40-50 siswa per tampilan halaman) untuk menjaga penggunaan RAM browser tetap di bawah 100MB.
3. **Server-Side Processing:** Seluruh komputasi rumit (perhitungan bobot, statistik, pembulatan, dan pembentukan file Excel/PDF) dilakukan di server.

---

## 4. RANCANGAN SKEMA DATABASE (MySQL / MariaDB / PostgreSQL)

```sql
-- 1. TABEL USERS
CREATE TABLE users (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    nip_nuptk VARCHAR(50) NULL,
    school_name VARCHAR(150) NULL,
    principal_name VARCHAR(150) NULL, -- Untuk footer cetak rapor / rekap
    principal_nip VARCHAR(50) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- 2. TABEL TAHUN AJARAN
CREATE TABLE academic_years (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT NOT NULL,
    year_label VARCHAR(20) NOT NULL, -- Contoh: '2026/2027'
    semester ENUM('Ganjil', 'Genap') NOT NULL,
    is_active BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- 3. TABEL KELAS
CREATE TABLE classes (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT NOT NULL,
    academic_year_id BIGINT NOT NULL,
    name VARCHAR(50) NOT NULL, -- Contoh: '7A', 'VIII-B'
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (academic_year_id) REFERENCES academic_years(id)
);

-- 4. TABEL MATA PELAJARAN
CREATE TABLE subjects (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT NOT NULL,
    name VARCHAR(100) NOT NULL, -- Contoh: 'Matematika'
    code VARCHAR(20) NULL,
    kkm DECIMAL(5,2) DEFAULT 75.00,
    rounding_mode ENUM('nearest_int', 'decimal_1', 'decimal_2') DEFAULT 'decimal_2',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- 5. TABEL SISWA
CREATE TABLE students (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT NOT NULL,
    class_id BIGINT NOT NULL,
    student_code VARCHAR(50) NOT NULL, -- NIS / ID Unik (Disimpan sebagai STRING)
    full_name VARCHAR(150) NOT NULL,
    gender ENUM('L', 'P') NULL,
    status ENUM('active', 'moved', 'graduated') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (class_id) REFERENCES classes(id)
);

-- 6. TABEL KOMPONEN PENILAIAN & BOBOT
CREATE TABLE assessment_components (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT NOT NULL,
    class_id BIGINT NOT NULL,
    subject_id BIGINT NOT NULL,
    name VARCHAR(100) NOT NULL, -- Contoh: 'Tugas Harian', 'UTS', 'UAS'
    weight_percentage DECIMAL(5,2) NOT NULL, -- Contoh: 30.00
    sort_order INT DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (class_id) REFERENCES classes(id),
    FOREIGN KEY (subject_id) REFERENCES subjects(id)
);

-- 7. TABEL NILAI SISWA (PER KOMPONEN)
CREATE TABLE student_scores (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    student_id BIGINT NOT NULL,
    component_id BIGINT NOT NULL,
    score DECIMAL(5,2) NULL, -- Boleh NULL jika belum diisi
    notes VARCHAR(255) NULL,
    updated_by BIGINT NOT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_student_component (student_id, component_id),
    FOREIGN KEY (student_id) REFERENCES students(id),
    FOREIGN KEY (component_id) REFERENCES assessment_components(id),
    FOREIGN KEY (updated_by) REFERENCES users(id)
);

-- 8. TABEL SNAPSHOT REKAP NILAI AKHIR
CREATE TABLE grade_summaries (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    student_id BIGINT NOT NULL,
    subject_id BIGINT NOT NULL,
    academic_year_id BIGINT NOT NULL,
    final_score DECIMAL(5,2) NULL,
    status ENUM('TUNTAS', 'REMEDIAL', 'BELUM_LENGKAP') DEFAULT 'BELUM_LENGKAP',
    calculated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_student_subject_year (student_id, subject_id, academic_year_id),
    FOREIGN KEY (student_id) REFERENCES students(id),
    FOREIGN KEY (subject_id) REFERENCES subjects(id),
    FOREIGN KEY (academic_year_id) REFERENCES academic_years(id)
);

-- 9. TABEL AUDIT LOG (CATATAN RIWAYAT AKTIVITAS)
CREATE TABLE audit_logs (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT NOT NULL,
    action VARCHAR(50) NOT NULL, -- Contoh: 'UPDATE_SCORE', 'IMPORT_EXCEL', 'RESTORE_BACKUP'
    entity_type VARCHAR(50) NOT NULL,
    entity_id BIGINT NULL,
    summary_text TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);
```

---

## 5. RUMUS PERHITUNGAN NILAI & ATURAN PENGOLAHAN

### 5.1 Formulasi Nilai Akhir
Misalkan untuk kombinasi (Kelas, Mata Pelajaran), terdapat $n$ komponen penilaian aktif dengan bobot $w_1, w_2, \dots, w_n$ di mana $\sum_{i=1}^{n} w_i = 100.00$.

Jika nilai siswa pada komponen ke-$i$ adalah $s_i$:

$$\text{Nilai Akhir Mentah} = \sum_{i=1}^{n} \left( s_i \times \frac{w_i}{100} \right)$$

### 5.2 Aturan Pembulatan (`rounding_mode`)
* `decimal_2` (Default): Rounding ke 2 digit presisi desimal (contoh: $78.456 \rightarrow 78.46$).
* `decimal_1`: Rounding ke 1 digit desimal (contoh: $78.456 \rightarrow 78.5$).
* `nearest_int`: Rounding ke bilangan bulat terdekat (contoh: $78.50 \rightarrow 79$, $78.49 \rightarrow 78$).

### 5.3 Logika Status KKM
* Jika ada salah satu komponen yang berstatus `NULL` (belum diisi), maka:
  $$\text{Status} = \mathbf{BELUM\_LENGKAP}$$
* Jika seluruh komponen telah terisi angka ($0 \le s_i \le 100$):
  $$\text{Status} = \begin{cases} \mathbf{TUNTAS}, & \text{jika Nilai Akhir} \ge \text{KKM} \\ \mathbf{REMEDIAL}, & \text{jika Nilai Akhir} < \text{KKM} \end{cases}$$

---

## 6. FITUR DETAIL MODUL (MVP LENGKAP)

### Modul 1: Manajemen Data Master & Import Excel Siswa
1. **CRUD Kelas & Siswa:** Pengelolaan data siswa lengkap dengan validasi duplikasi kode siswa.
2. **Import Excel/CSV Siswa (Anti-Terganti Format ID):**
   * Menyediakan Template `.xlsx` resmi yang dapat diunduh.
   * **Aturan Impor:** Kolom Kode Siswa / NIS di-force secara ketat dibaca sebagai `STRING` (text) agar angka nol di depan (`00123`) tidak hilang menjadi integer (`123`).
   * **Preview & Error Validation:** Sebelum data masuk database, tampilkan tabel pratinjau. Baris data yang namanya kosong atau berduplikasi diberi warna merah dan deskripsi kesalahan.

### Modul 2: Manajemen Komponen Bobot & KKM
1. **Kalkulator Bobot Real-time:**
   * Saat guru mengubah nilai bobot (misal Tugas: 30%, UTS: 30%, UAS: 40%), sistem menampilkan total indikator secara langsung.
   * Tombol simpan **hanya aktif** jika total bobot tepat sama dengan `100.00%`.

### Modul 3: Matriks Input Nilai (Spreadsheet UI)
1. **Interface Tabel Spreadsheet:**
   * Baris = Daftar Siswa; Kolom = Komponen Nilai.
   * Navigasi intuitif menggunakan tombol Keyboard (`Tab`, `Enter`, Panah Atas/Bawah/Kiri/Kanan).
   * Validasi nilai angka $0$ s.d. $100$. Input karakter selain angka langsung ditolak di sel browser.
2. **Auto-Save Buffer & Tombol Simpan Final:**
   * Perubahan per sel nilai langsung tersimpan sementara di `localStorage` browser dengan key `draft_scores_{user_id}_{class_id}_{subject_id}`.
   * Tombol **"Simpan Semua Nilai"** mengeksekusi request atomic ke database server, lalu membersihkan `localStorage` draft terkait.

### Modul 4: Export & Import Nilai Excel serta Cetak Laporan
1. **Export File Excel (`.xlsx` / `.csv`):**
   * Mengintegrasikan pustaka export Excel server-side.
   * Hasil unduhan mencakup Kop Header Sekolah, Tabel Nilai Komponen, Nilai Akhir, Status KKM, serta Ringkasan Statistik (Rata-rata, Nilai Tertinggi, Nilai Terendah, Persentase Ketuntasan).
2. **Import Nilai dari Excel (`.xlsx` / `.csv`):**
   * Menyelaraskan baris berdasarkan `student_code` / Nama Siswa dan menyelaraskan kolom berdasarkan `name` komponen penilaian yang cocok.
   * Menampilkan pratinjau perubahan nilai sebelum mengonfirmasi penyimpanan final ke database.
3. **Print View Rapi (A4 / F4 PDF):**
   * Menggunakan CSS `@media print` khusus.
   * Menyembunyikan navigasi web, sidebar, dan tombol tindakan.
   * Menampilkan Kop Sekolah di atas dan Blok Tanda Tangan Guru Pengampu & Kepala Sekolah (dilengkapi NIP) di bagian bawah halaman.

### Modul 5: Sistem Backup, Restore, & Arsip (Soft Delete)
1. **Backup Data Mandiri:** Guru dapat mengunduh snapshot data lengkap akunnya dalam format terstruktur (`.json` / `.sql`).
2. **Restore Data:** Memungkinkan mengunggah file backup dengan otomatisasi pembuatan *pre-restore safety checkpoint*.
3. **Tab Tong Sampah (Arsip):** Menampilkan data siswa/kelas yang terhapus tidak sengaja dengan opsi tombol **"Pulihkan Data"**.

---

## 7. PENANGANAN EDGE CASES & INSTRUKSI AI AGENT (ANTIGRAVITY)

### 7.1 Penanganan Edge Cases Wajib
* **Input Kosong vs Nilai Nol:** Angka `0` adalah nilai sah. Kosong (`NULL`) diartikan belum dinilai. Sistem dilarang mengubah `NULL` menjadi `0` secara otomatis.
* **Koneksi Terputus:** Jika request simpan nilai gagal karena masalah jaringan, sistem wajib menampilkan toast pemberitahuan: *"Koneksi terputus. Data nilai Anda aman tersimpan di draf lokal. Silakan klik simpan kembali setelah koneksi terhubung."*
* **Import File Excel Rusak / Format Salah:** Sistem menghentikan impor, mengisolasi kesalahan, dan memberikan pesan kesalahan pada baris yang tidak sesuai standar tanpa merusak data existing.

### 7.2 Instruksi Eksekusi untuk Antigravity AI
1. **Gunakan Arsitektur Modular:** Buat kode dengan pemisahan Concern yang jelas (Controllers, Models/Services, Views/Templates).
2. **Database Seed Data:** Sediakan file seeder yang berisi:
   * 1 Akun Guru Demo (`guru@sekolah.sch.id` / `password123`) lengkap dengan data Kepala Sekolah & NIP.
   * 1 Kelas Demo (`Kelas 7-A`) dengan 5 data siswa sampel.
   * 1 Mata Pelajaran (`Matematika`, KKM 75) beserta 3 komponen bobot (Tugas 30%, UTS 30%, UAS 40%).
3. **Tanpa Pertanyaan Tambahan:** Jalankan seluruh proses pembuatan kode secara mandiri berdasarkan spesifikasi dokumen ini secara presisi dan konsisten.
