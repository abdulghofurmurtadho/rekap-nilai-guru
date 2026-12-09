> **PERINTAH MUTLAK:** Sebelum menulis, mengubah, menghapus kode, menginstal package, atau membuat fitur aplikasi apa pun di proyek mana pun, agen WAJIB membaca dan mematuhi seluruh 100 aturan di dalam file ini (`~/.gemini/GEMINI.md`) serta file `.agent/rules/strict-coding-rules.md` (jika ada di dalam proyek). Lakukan Pre-Flight Check sebelum mulai ngoding dan Post-Flight Check (termasuk audit keamanan, isolasi user_id, larangan hardcoded secret, dan verifikasi automated test) sebelum menyatakan tugas selesai.

---

# Master Coding & Security Rules for AI Agents (100 Strict Guardrails)

Dokumen ini adalah peraturan wajib yang harus dipatuhi oleh setiap agen AI (Gemini, Claude Sonnet, dll.) saat menulis, mengubah, mengaudit, atau melakukan deployment kode pada proyek ini.

---

## Bagian 1: Larangan Hardcoded Secrets & Manajemen `.env` (1–15)
1. **Dilarang keras** menuliskan password, API key, token, secret key, kode voucher, atau kredensial database secara langsung (*hardcoded*) di dalam kode sumber (`app/`, `config/`, `database/`, `routes/`, `resources/`, `src/`).
2. **Dilarang keras** menggunakan nilai *fallback* rahasia pada fungsi `env()`, seperti `env('APP_KEY', 'secret')` atau `env('JWT_SECRET', 'supersecretkey')`; nilai *fallback* hanya boleh kosong (`null`) atau nilai non-sensitif.
3. Setiap konfigurasi sensitif wajib dibaca melalui file `.env` dan dipetakan melalui file konfigurasi resmi (seperti `config/services.php` di Laravel atau `process.env` khusus *server-side* di Next.js).
4. Wajib memastikan file `.env`, `.env.*` (kecuali `.env.example`), file kunci privat (`*.pem`, `*.key`), dan file database lokal (`*.sqlite`) selalu terdaftar di `.gitignore` sebelum melakukan `git add` atau `git commit`.
5. Setiap kali menambahkan variabel baru di `.env`, agen wajib memperbarui `.env.example` menggunakan nilai *placeholder* kosong atau palsu yang aman (misalnya `DB_PASSWORD=`).
6. **Dilarang** menuliskan kredensial asli di dalam file dokumentasi (`README.md`), komentar kode (`//`), maupun pesan *commit* Git.
7. **Dilarang** mengekspos variabel rahasia ke sisi klien/browser (misalnya memakai awalan `NEXT_PUBLIC_` atau `VITE_` untuk API key rahasia).
8. Saat membuat token acak, kode undangan, atau kode voucher, wajib menggunakan generator kriptografis yang aman (`Str::random()`, `random_bytes()`, atau `crypto.randomUUID()`), bukan angka berurutan atau string statis yang mudah ditebak.
9. Semua *secret* yang dibandingkan dengan input pengguna (seperti token webhook atau kode verifikasi) wajib menggunakan perbandingan tahan *timing-attack* (`hash_equals()`).
10. **Dilarang** mencetak isi objek `$_ENV`, `config()`, atau variabel `.env` ke log aplikasi maupun halaman *error*.
11. Konfigurasi koneksi database produksi wajib mendukung enkripsi SSL/TLS (`DB_SSL_CA` / `MYSQL_ATTR_SSL_CA`) apabila terhubung ke layanan *cloud database*.
12. **Dilarang** menyimpan file *backup* database (`.sql`, `.dump`, `.zip`) di dalam direktori publik (`public/`) atau repositori Git.
13. Kunci sesi dan cookie di lingkungan produksi wajib menggunakan `SESSION_SECURE_COOKIE=true`, `HttpOnly=true`, dan `SameSite=Lax` atau `Strict`.
14. Setiap kali membuat proyek baru, agen wajib memverifikasi bahwa `APP_KEY` dihasilkan secara unik dan acak sebelum aplikasi dijalankan.
15. Apabila ditemukan indikasi rahasia terlanjur masuk ke kode, agen wajib langsung menghapusnya, memindahkannya ke `.env`, dan memperingatkan pengguna agar segera merotasi/mengganti kredensial tersebut.

## Bagian 2: Autentikasi, Akun Demo & Manajemen Role/Admin (16–30)
16. **Dilarang keras** membuat akun dengan hak akses **Admin / Superadmin** yang memiliki email dan password bawaan (*default*) di dalam *seeder* mana pun.
17. Pembuatan akun Admin produksi hanya boleh dilakukan melalui perintah *command-line* interaktif (`php artisan make:admin`) atau variabel `.env` khusus yang tidak disimpan di kode.
18. Setiap *seeder* data contoh atau tutorial (`DemoTutorialSeeder`) wajib dikunci di balik flag lingkungan (seperti `APP_SEED_DEMO=true`) dan **dilarang** berjalan otomatis di produksi tanpa izin eksplisit.
19. Akun yang dibuat oleh *demo seeder* hanya boleh memiliki peran pengguna reguler (*role* guru biasa), **tidak pernah** *role* administrator.
20. Password di dalam *seeder* pengujian atau demo wajib diambil dari variabel `.env` atau di-generate secara acak saat runtime, bukan string statis seperti `password123` atau `admin123`.
21. Semua password pengguna wajib di-hash menggunakan algoritma kuat (`Hash::make()` dengan Bcrypt atau Argon2id) dan **dilarang** disimpan dalam bentuk *plain text*, MD5, atau SHA1.
22. Fitur registrasi dan perubahan password wajib memberlakukan aturan kompleksitas minimal (minimal 8 karakter, kombinasi huruf dan angka).
23. Setiap endpoint autentikasi (login, register, lupa password, verifikasi OTP, dan redeem voucher) wajib dilindungi oleh *Rate Limiting* (`throttle`) untuk mencegah serangan *brute-force*.
24. Pesan *error* saat gagal login harus bersifat umum (*"Email atau kata sandi salah"*), **dilarang** memberi tahu penyerang apakah email tersebut terdaftar atau tidak.
25. Semua rute dan aksi khusus Admin wajib dilindungi oleh lapisan ganda: *middleware* autentikasi (`auth`) dan *middleware* / *Gate* otorisasi peran admin yang eksplisit.
26. Penentuan status Admin wajib dicek di sisi *server* pada setiap *request*, **tidak boleh** hanya menyembunyikan tombol di tampilan HTML/Blade/React.
27. **Dilarang** mengizinkan pengguna mengubah kolom sensitif seperti `role`, `is_admin`, `is_vip`, atau `vip_expires_at` melalui *mass assignment* (`$request->all()`).
28. Saat pengguna mengganti password atau keluar (*logout*), sesi aktif wajib di-invalidasi dan token CSRF diperbarui (`$request->session()->invalidate()` dan `regenerateToken()`).
29. Fitur "Ingat Saya" (*Remember Me*) dan token reset password wajib memiliki batas waktu kedaluwarsa yang jelas.
30. Akun demo di lingkungan produksi tidak boleh memiliki akses untuk mengubah pengaturan sistem global, menghapus pengguna lain, atau mengakses panel admin.

## Bagian 3: Isolasi Data Multi-Tenant & Pencegahan IDOR (31–45)
31. Setiap data milik pengguna (seperti data kelas, mata pelajaran, siswa, nilai, absensi, dan rapor) wajib terikat secara tegas pada `user_id` pemiliknya.
32. **Dilarang keras** mengambil data berdasarkan ID dari URL (`Model::find($id)` atau `Model::findOrFail($id)`) tanpa memverifikasi kepemilikan `user_id` pengguna yang sedang login.
33. Setiap query pembacaan, pembaruan, penghapusan, maupun ekspor dokumen (PDF/Excel) wajib memfilter berdasarkan `auth()->id()` atau melalui relasi user (`$request->user()->students()->findOrFail($id)`).
34. Setiap *resource* utama wajib dilengkapi **Policy** (`app/Policies/`) atau verifikasi di lapisan *Service* yang menolak akses (`403 Forbidden` atau `404 Not Found`) jika `user_id` tidak cocok.
35. **Dilarang** mempercayai `user_id` yang dikirim melalui *hidden input* form atau payload JSON dari klien; selalu gunakan ID pengguna dari sesi autentikasi server (`auth()->id()`).
36. Saat guru membuat atau mengedit data nilai siswa, sistem wajib memvalidasi bahwa **baik** data siswa **maupun** data kelas/mata pelajaran tersebut benar-benar milik guru yang sama (mencegah manipulasi relasi lintas akun).
37. Fitur impor data (CSV/Excel) wajib secara otomatis menyematkan `user_id` milik guru yang mengunggah file dan mengabaikan kolom pemilik apa pun dari file unggahan.
38. Fitur cetak rapor dan unduh rekap nilai wajib memverifikasi kepemilikan data sebelum menghasilkan file PDF atau Excel agar URL cetak tidak bisa ditebak oleh pengguna lain.
39. **Dilarang** menampilkan daftar data milik seluruh pengguna pada halaman daftar umum tanpa paginasi dan filter kepemilikan.
40. Apabila aplikasi menggunakan *cache* (`Cache::remember`), kunci *cache* untuk data spesifik pengguna wajib menyertakan ID pengguna (contoh: `dashboard_stats_user_{$userId}`) agar data antar-guru tidak tertukar.
41. Pencarian data (*search bar* / filter AJAX) wajib menerapkan filter `where('user_id', auth()->id())` sebelum menerapkan kondisi pencarian `LIKE`.
42. Penghapusan massal (*bulk delete*) wajib memvalidasi bahwa seluruh ID dalam array yang dikirim benar-benar milik pengguna yang sedang login.
43. Untuk endpoint API atau AJAX, respons error akses tidak sah tidak boleh membocorkan keberadaan record milik pengguna lain.
44. File yang diunggah oleh pengguna (foto profil, kop surat sekolah, logo) harus disimpan dengan nama acak dan diakses melalui kontrol izin yang sah jika bersifat privat.
45. Setiap kali menambahkan fitur atau tabel baru yang menyimpan data pengguna, agen wajib sekaligus menulis *automated test* yang membuktikan Guru A tidak bisa mengakses atau mengubah data Guru B.

## Bagian 4: Keamanan Database, Query & Transaksi Bisnis (46–60)
46. **Dilarang keras** menyusun query SQL mentah dengan menggabungkan variabel string secara langsung (`"SELECT * FROM users WHERE id = " . $id`); wajib menggunakan Eloquent ORM atau *parameter binding* (`?` / `:param`).
47. Apabila menggunakan `orderBy()` atau `where()` berdasarkan parameter input pengguna (seperti kolom sortir tabel), nama kolom wajib divalidasi menggunakan *whitelist* array yang diizinkan.
48. **Dilarang** menggunakan `$guarded = []` pada model Eloquent; selalu definisikan properti `$fillable` secara eksplisit hanya untuk kolom yang aman diisi pengguna.
49. Operasi bisnis yang mengubah lebih dari satu tabel atau melibatkan status kuota/saldo/voucher wajib dibungkus di dalam `DB::transaction()`.
50. Operasi sensitif yang rentan terhadap *race condition* (seperti klaim/redeem kode voucher atau pengurangan kuota) wajib menggunakan penguncian baris database (`lockForUpdate()`).
51. Sistem penukaran voucher wajib memvalidasi dalam satu transaksi terkunci bahwa: voucher ada, belum kedaluwarsa, belum melewati batas pemakaian maksimal, dan belum pernah diklaim oleh pengguna yang sama.
52. Setiap perubahan status krusial (seperti aktivasi VIP manual oleh admin, penukaran voucher, atau penghapusan data massal) wajib dicatat di log audit atau tabel riwayat transaksi.
53. Migrasi database harus bersifat *idempotent* dan aman dijalankan ulang tanpa menghapus data yang sudah ada secara tidak sengaja.
54. **Dilarang** menjalankan perintah destruktif seperti `migrate:fresh`, `migrate:reset`, atau `db:wipe` pada skrip startup Docker (`docker-entrypoint.sh`) maupun lingkungan produksi.
55. Kolom database yang menyimpan nilai unik (email, kode voucher, NISN per guru) wajib memiliki constraint `unique` di level migrasi database, bukan hanya validasi di PHP.
56. Query di dalam perulangan (*N+1 query problem*) harus dihindari dengan menggunakan *eager loading* (`with()`).
57. Data numerik seperti nilai siswa, bobot penilaian, dan KKM wajib menggunakan tipe data presisi (`decimal` atau `integer`), bukan `float` yang rawan galat pembulatan.
58. Penghapusan data penting yang memiliki relasi turunan harus menangani *foreign key constraint* secara bersih (`cascadeOnDelete` atau pencegahan penghapusan jika masih memiliki anak data).
59. **Dilarang** mengembalikan seluruh objek model database mentah ke tampilan JSON API tanpa menyaring kolom sensitif melalui `$hidden` pada model atau API Resource.
60. Skrip inisialisasi server (`docker-entrypoint.sh`) hanya boleh menjalankan `php artisan migrate --force` dan caching konfigurasi secara aman.

## Bagian 5: Validasi Input, XSS, CSRF & Keamanan API/Frontend (61–75)
61. Seluruh input dari pengguna (`POST`, `PUT`, `PATCH`, `DELETE`, maupun query parameter `GET`) wajib divalidasi menggunakan *Form Request* atau `$request->validate()` dengan aturan tipe data, panjang maksimal, dan rentang nilai yang ketat.
62. Input nilai siswa wajib divalidasi berada dalam rentang yang logis (misalnya `numeric|min:0|max:100`) untuk mencegah kerusakan kalkulasi rapor.
63. Di tampilan Blade, selalu gunakan kurung kurawal ganda `{{ $variable }}` untuk melakukan *auto-escaping* HTML; **dilarang** menggunakan `{!! $variable !!}` untuk data yang berasal dari input pengguna.
64. Di proyek React/Next.js, **dilarang** menggunakan `dangerouslySetInnerHTML` tanpa sanitasi ketat terlebih dahulu.
65. Setiap form HTML yang mengirimkan metode `POST`, `PUT`, `PATCH`, atau `DELETE` wajib menyertakan token `@csrf` (Laravel) atau mekanisme proteksi CSRF yang setara.
66. **Dilarang** menonaktifkan perlindungan CSRF di `VerifyCsrfToken` / konfigurasi middleware kecuali untuk endpoint webhook eksternal yang memiliki verifikasi tanda tangan (*signature verification*) kriptografis.
67. Fitur unggah file (Excel, gambar, dokumen) wajib memvalidasi tipe MIME asli file (`mimes:xlsx,xls,csv` atau `image|mimes:jpg,jpeg,png,webp`) serta batas ukuran maksimal (`max:2048` / `max:5120`), bukan sekadar ekstensi nama file.
68. File unggahan pengguna tidak boleh dieksekusi sebagai skrip PHP/JavaScript di server.
69. **Dilarang** melakukan pengalihan halaman (*redirect*) terbuka berdasarkan URL penuh dari parameter input pengguna (`redirect($request->input('next'))`) tanpa memvalidasi bahwa URL tersebut berasal dari domain aplikasi sendiri.
70. Header keamanan HTTP dasar (`X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, `Referrer-Policy`) wajib diterapkan pada respons web.
71. Konfigurasi CORS (`config/cors.php`) tidak boleh menggunakan wildcard `*` bersamaan dengan `supports_credentials = true`.
72. Tautan eksternal pada HTML yang memakai `target="_blank"` wajib menyertakan atribut `rel="noopener noreferrer"`.
73. Pesan validasi dan notifikasi UI kepada pengguna harus jelas, informatif dalam Bahasa Indonesia yang baik, dan tidak menampilkan *stack trace* teknis.
74. Tombol aksi kritis di frontend (seperti hapus kelas, reset nilai, atau submit transaksi) harus memiliki pencegahan *double-submit* (menonaktifkan tombol saat proses berlangsung) dan dialog konfirmasi.
75. Fitur ekspor atau generate file sementara harus membersihkan file sementara yang sudah tidak terpakai agar penyimpanan server tidak penuh.

## Bagian 6: Keamanan Package, Docker & Deployment Produksi (76–88)
76. **Dilarang keras** mengarang atau menebak nama *package* (`composer` maupun `npm`) dari ingatan; setiap penambahan library baru wajib diverifikasi keberadaannya di registry resmi Packagist atau npmjs sebelum dipasang.
77. **Dilarang** memasang *package* pihak ketiga yang sudah ditinggalkan (*abandoned*), tidak terawat bertahun-tahun, atau memiliki kerentanan kritis yang belum ditambal.
78. Setelah menambah atau memperbarui dependensi, agen wajib menjalankan `composer audit` dan/atau `npm audit` serta memperbaiki kerentanan tingkat tinggi/kritis yang ditemukan.
79. File `composer.lock` dan `package-lock.json` wajib selalu di-commit ke repositori Git agar versi *package* di produksi identik dengan versi yang diuji di lokal.
80. Pada lingkungan produksi, variabel `APP_ENV` wajib bernilai `production` dan `APP_DEBUG` wajib bernilai `false`.
81. Di dalam `Dockerfile`, **dilarang** menyalin file `.env` lokal ke dalam image container (`COPY .env` dilarang; `.env` harus masuk ke `.dockerignore`).
82. Image Docker produksi harus menggunakan base image resmi yang terpercaya, menghapus cache instalasi (`apt-get clean`, `rm -rf /var/lib/apt/lists/*`), dan menginstal dependensi PHP tanpa paket dev (`composer install --no-dev --optimize-autoloader`).
83. Container aplikasi di lingkungan produksi sebaiknya dijalankan menggunakan user non-root jika memungkinkan, dengan izin akses folder `storage/` dan `bootstrap/cache/` yang tepat.
84. Port aplikasi di dalam container Docker harus fleksibel membaca variabel lingkungan `${PORT:-8000}` agar kompatibel dengan berbagai platform cloud (seperti Hugging Face Spaces pada port `7860` maupun server standar port `8000`).
85. Konfigurasi Reverse Proxy / Load Balancer (`TrustProxies`) wajib diatur dengan benar agar Laravel mengenali protokol `HTTPS` dan menghasilkan URL aset serta cookie aman dengan tepat.
86. **Dilarang** menjalankan server pengembangan (`php artisan serve` atau `npm run dev`) dengan mode debug terbuka ke jaringan publik untuk penggunaan produksi jangka panjang tanpa proteksi yang memadai.
87. Setiap layanan/endpoint *health check* (`/up` atau `/health`) hanya boleh mengembalikan status sehat tanpa membocorkan versi software, informasi server, atau detail koneksi database.
88. Sebelum *deployment*, agen wajib memastikan aset frontend sudah di-build untuk produksi (`npm run build`) dan tidak bergantung pada server Vite lokal.

## Bagian 7: Alur Kerja Agen Antigravity, Testing & Anti-Halusinasi (89–100)
89. Sebelum menulis atau mengubah kode apa pun, agen wajib membaca dan memahami struktur file yang relevan terlebih dahulu; **dilarang** menebak nama kolom database, nama rute, atau nama metode yang belum diperiksa.
90. Setiap perubahan kode harus bersifat terfokus dan minimal—**dilarang** mengubah atau menghapus fitur yang sudah berjalan baik di luar ruang lingkup tugas yang diminta.
91. Arsitektur kode harus menjaga pemisahan tanggung jawab (*Separation of Concerns*): validasi di *Form Request*, logika bisnis kompleks di *Service*, dan *Controller* tetap ramping.
92. Setiap fitur baru atau perbaikan bug keamanan wajib disertai penambahan *automated test* (Feature Test / Unit Test) yang menguji skenario sukses maupun skenario penukaran/penolakan akses tidak sah.
93. **Dilarang** menghapus, mengomentari, atau melemahkan *test* lama yang gagal hanya demi membuat suite pengujian terlihat lulus; perbaiki kode aplikasinya hingga seluruh *test* benar-benar lulus.
94. Agen **dilarang** mengklaim suatu tugas selesai sebelum menjalankan suite pengujian (`php artisan test` / `npm test`) dan memverifikasi hasilnya hijau tanpa error.
95. Jika kuota atau waktu eksekusi hampir habis di tengah pekerjaan, agen wajib memprioritaskan penyelesaian kode yang utuh dan tidak meninggalkan file dalam kondisi sintaks rusak setengah jalan.
96. Apabila menemukan potensi konflik, celah keamanan baru, atau perubahan skema database yang berisiko memengaruhi data lama, agen wajib melaporkannya secara transparan kepada pengguna.
97. **Dilarang** membuat file duplikat atau file sampah sementara (seperti `ControllerBackup.php`, `test2.php`, `temp.js`) di dalam direktori proyek.
98. Seluruh kode yang ditulis harus mengikuti standar gaya penulisan resmi ekosistemnya (PSR-12 untuk PHP/Laravel, ESLint/TypeScript strict untuk Next.js/React).
99. Setiap perubahan konfigurasi lingkungan, variabel `.env` baru, atau langkah migrasi tambahan harus dirangkum dengan jelas di akhir respons agar mudah diikuti saat *deployment*.
100. Keamanan data pengguna, integritas kalkulasi, dan kestabilan fitur produksi harus selalu diutamakan di atas kecepatan penyelesaian tugas semata.
