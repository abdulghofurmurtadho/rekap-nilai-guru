@extends('layouts.admin')

@section('title', 'Manajemen Akun Guru')

@section('content')
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="font-headline text-xl sm:text-2xl font-bold text-on-surface">Manajemen Akun Guru</h1>
            <p class="text-sm text-on-surface-variant mt-0.5">
                Kelola akun guru pengampu, atur status keanggotaan VIP langsung (misal untuk akun spesial), reset kata sandi, atau atur status aktif/nonaktif akun.
            </p>
        </div>
        <a href="{{ route('admin.vouchers.index') }}"
           class="inline-flex items-center gap-1.5 rounded-lg bg-surface-container-low border border-surface-container px-3.5 py-2 text-xs font-semibold text-primary hover:bg-surface-container self-start sm:self-auto">
            <span class="material-symbols-outlined text-[18px]">confirmation_number</span>
            <span>Kelola Kode Voucher VIP &rarr;</span>
        </a>
    </div>

    @if (session('status'))
        <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800 flex items-center gap-2">
            <span class="material-symbols-outlined text-[20px] text-emerald-600">check_circle</span>
            <span>{{ session('status') }}</span>
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <div class="font-semibold mb-1">Periksa kembali data yang Anda masukkan:</div>
            <ul class="list-disc pl-5 space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Kartu Kontrol Sakelar Global: Mode Berbayar (VIP) & Pendaftaran Guru Mandiri --}}
    @php
        $isVipModeActive = $vipModeEnabled ?? \App\Models\SystemSetting::isVipModeEnabled();
        $isRegOpen = $allowPublicRegistration ?? \App\Models\SystemSetting::isPublicRegistrationAllowed();
    @endphp
    <div class="mb-6 grid grid-cols-1 xl:grid-cols-2 gap-4">
        {{-- Sakelar 1: Mode Berbayar (VIP) --}}
        <section class="rounded-xl border {{ $isVipModeActive ? 'border-indigo-200 bg-indigo-50/60' : 'border-emerald-200 bg-emerald-50/60' }} p-4 sm:p-5 shadow-sm flex flex-col justify-between gap-4">
            <div class="space-y-1.5">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="material-symbols-outlined text-[20px] {{ $isVipModeActive ? 'text-indigo-700' : 'text-emerald-700' }}">
                        {{ $isVipModeActive ? 'lock' : 'lock_open' }}
                    </span>
                    <h2 class="font-headline text-sm sm:text-base font-bold text-on-surface">Status Mode Berbayar (VIP)</h2>
                    @if ($isVipModeActive)
                        <span class="inline-flex items-center rounded-full bg-indigo-100 px-2.5 py-0.5 text-xs font-bold text-indigo-800">
                            AKTIF — Mode Monetisasi &amp; Voucher VIP
                        </span>
                    @else
                        <span class="inline-flex items-center rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-bold text-emerald-800">
                            NONAKTIF — Mode Perkenalan (Semua Fitur Gratis)
                        </span>
                    @endif
                </div>
                <p class="text-xs text-on-surface-variant leading-relaxed">
                    @if ($isVipModeActive)
                        Saat ini <strong>Mode Berbayar (VIP) sedang Aktif</strong>. Guru Reguler melihat opsi penukaran Kode Voucher VIP untuk membuka fitur <em>Tiru Format Excel Sekolah Otomatis</em>.
                    @else
                        Saat ini aplikasi berjalan dalam <strong>Mode Perkenalan (Semua Fitur Gratis untuk Semua Guru)</strong>. Seluruh label VIP dan form kode voucher disembunyikan dari halaman guru.
                    @endif
                </p>
            </div>

            <form method="POST"
                  action="{{ route('admin.settings.toggle-vip-mode') }}"
                  data-confirm="{{ $isVipModeActive ? 'Matikan Mode Berbayar (VIP) dan buka semua fitur gratis untuk seluruh guru?' : 'Aktifkan Mode Berbayar (VIP)? Fitur Template Format Sekolah akan dikunci khusus untuk guru berstatus VIP / pemegang Kode Voucher.' }}">
                @csrf
                @if ($isVipModeActive)
                    <button type="submit"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-300 bg-emerald-600 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-emerald-700 transition-colors cursor-pointer">
                        <span class="material-symbols-outlined text-[16px]">lock_open</span>
                        <span>Matikan Mode VIP (Gratis Semua)</span>
                    </button>
                @else
                    <button type="submit"
                            class="inline-flex items-center gap-1.5 rounded-lg bg-primary-container px-4 py-2 text-xs font-semibold text-on-primary shadow-sm hover:bg-primary transition-colors cursor-pointer">
                        <span class="material-symbols-outlined text-[16px]">workspace_premium</span>
                        <span>Aktifkan Mode Berbayar (VIP)</span>
                    </button>
                @endif
            </form>
        </section>

        {{-- Sakelar 2: Pendaftaran Akun Guru Mandiri (/register) --}}
        <section class="rounded-xl border {{ $isRegOpen ? 'border-sky-200 bg-sky-50/60' : 'border-amber-200 bg-amber-50/60' }} p-4 sm:p-5 shadow-sm flex flex-col justify-between gap-4">
            <div class="space-y-1.5">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="material-symbols-outlined text-[20px] {{ $isRegOpen ? 'text-sky-700' : 'text-amber-700' }}">
                        {{ $isRegOpen ? 'how_to_reg' : 'person_off' }}
                    </span>
                    <h2 class="font-headline text-sm sm:text-base font-bold text-on-surface">Pendaftaran Guru Mandiri (/register)</h2>
                    @if ($isRegOpen)
                        <span class="inline-flex items-center rounded-full bg-sky-100 px-2.5 py-0.5 text-xs font-bold text-sky-800">
                            TERBUKA
                        </span>
                    @else
                        <span class="inline-flex items-center rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-bold text-amber-800">
                            DITUTUP SEMENTARA
                        </span>
                    @endif
                </div>
                <p class="text-xs text-on-surface-variant leading-relaxed">
                    @if ($isRegOpen)
                        Guru baru dapat mendaftar akun secara mandiri lewat tautan <strong>Daftar Gratis Sekarang</strong> di halaman login.
                    @else
                        Pendaftaran publik ditutup sementara. Tautan daftar disembunyikan di halaman login dan hanya Admin yang dapat membuat akun guru baru.
                    @endif
                </p>
            </div>

            <form method="POST"
                  action="{{ route('admin.settings.toggle-public-registration') }}"
                  data-confirm="{{ $isRegOpen ? 'Tutup sementara pendaftaran akun guru mandiri (/register)?' : 'Buka kembali pendaftaran akun guru mandiri (/register)?' }}">
                @csrf
                @if ($isRegOpen)
                    <button type="submit"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-amber-300 bg-amber-100 px-4 py-2 text-xs font-semibold text-amber-900 hover:bg-amber-200 transition-colors cursor-pointer">
                        <span class="material-symbols-outlined text-[16px]">block</span>
                        <span>Tutup Pendaftaran Mandiri</span>
                    </button>
                @else
                    <button type="submit"
                            class="inline-flex items-center gap-1.5 rounded-lg bg-primary-container px-4 py-2 text-xs font-semibold text-on-primary shadow-sm hover:bg-primary transition-colors cursor-pointer">
                        <span class="material-symbols-outlined text-[16px]">how_to_reg</span>
                        <span>Buka Pendaftaran Mandiri</span>
                    </button>
                @endif
            </form>
        </section>
    </div>

    {{-- Kartu Ringkasan Statistik Akun Guru --}}
    <section class="mb-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="rounded-xl border border-outline-variant/40 bg-surface-container-lowest p-4 shadow-sm flex items-center gap-3.5">
            <div class="w-11 h-11 rounded-xl bg-secondary-container text-on-secondary-container flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-[24px]">groups</span>
            </div>
            <div>
                <div class="text-xs font-medium text-on-surface-variant">Total Akun Guru</div>
                <div class="text-2xl font-bold text-on-surface">{{ $totalTeachers }}</div>
            </div>
        </div>

        <div class="rounded-xl border border-outline-variant/40 bg-surface-container-lowest p-4 shadow-sm flex items-center gap-3.5">
            <div class="w-11 h-11 rounded-xl bg-emerald-100 text-emerald-800 flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-[24px]">verified</span>
            </div>
            <div>
                <div class="text-xs font-medium text-on-surface-variant">Akun Guru Aktif</div>
                <div class="text-2xl font-bold text-emerald-700">{{ $activeTeachers }}</div>
            </div>
        </div>

        <div class="rounded-xl border border-outline-variant/40 bg-surface-container-lowest p-4 shadow-sm flex items-center gap-3.5">
            <div class="w-11 h-11 rounded-xl bg-indigo-100 text-indigo-800 flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-[24px]">workspace_premium</span>
            </div>
            <div>
                <div class="text-xs font-medium text-on-surface-variant">Akun Guru VIP</div>
                <div class="text-2xl font-bold text-indigo-700">{{ $vipTeachers ?? 0 }}</div>
            </div>
        </div>

        <div class="rounded-xl border border-outline-variant/40 bg-surface-container-lowest p-4 shadow-sm flex items-center gap-3.5">
            <div class="w-11 h-11 rounded-xl bg-amber-100 text-amber-800 flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-[24px]">person_off</span>
            </div>
            <div>
                <div class="text-xs font-medium text-on-surface-variant">Akun Dinonaktifkan</div>
                <div class="text-2xl font-bold text-amber-700">{{ $inactiveTeachers }}</div>
            </div>
        </div>
    </section>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {{-- Form Tambah Akun Guru Baru --}}
        <section class="lg:col-span-4 rounded-xl border border-outline-variant/40 bg-surface-container-lowest p-5 shadow-sm">
            <div class="flex items-center gap-2 mb-3">
                <span class="material-symbols-outlined text-[22px] text-primary">person_add</span>
                <h2 class="font-headline text-base font-bold text-on-surface">Tambah Akun Guru Baru</h2>
            </div>
            <p class="text-xs text-on-surface-variant mb-4 leading-relaxed">
                Buat akun baru untuk guru pengampu. Anda juga dapat langsung memberikan akses VIP dari awal.
            </p>

            <form method="POST" action="{{ route('admin.users.store') }}" class="space-y-3.5">
                @csrf

                <div>
                    <label for="teacher_name" class="block text-xs font-semibold text-on-surface mb-1">
                        Nama Lengkap &amp; Gelar <span class="text-error">*</span>
                    </label>
                    <input type="text"
                           id="teacher_name"
                           name="name"
                           value="{{ old('name') }}"
                           required
                           maxlength="150"
                           placeholder="Contoh: Siti Aminah, S.Pd."
                           class="w-full rounded-lg border border-outline-variant bg-white px-3 py-2 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none">
                </div>

                <div>
                    <label for="teacher_email" class="block text-xs font-semibold text-on-surface mb-1">
                        Alamat Email Login <span class="text-error">*</span>
                    </label>
                    <input type="email"
                           id="teacher_email"
                           name="email"
                           value="{{ old('email') }}"
                           required
                           maxlength="150"
                           placeholder="Contoh: siti.aminah@sekolah.sch.id"
                           class="w-full rounded-lg border border-outline-variant bg-white px-3 py-2 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none">
                </div>

                <div>
                    <label for="teacher_school" class="block text-xs font-semibold text-on-surface mb-1">
                        Nama Sekolah (Opsional)
                    </label>
                    <input type="text"
                           id="teacher_school"
                           name="school_name"
                           value="{{ old('school_name') }}"
                           maxlength="150"
                           placeholder="Contoh: SMP Negeri 1 Nusantara"
                           class="w-full rounded-lg border border-outline-variant bg-white px-3 py-2 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none">
                </div>

                <div>
                    <label for="teacher_nip" class="block text-xs font-semibold text-on-surface mb-1">
                        NIP / NUPTK (Opsional)
                    </label>
                    <input type="text"
                           id="teacher_nip"
                           name="nip_nuptk"
                           value="{{ old('nip_nuptk') }}"
                           maxlength="50"
                           placeholder="Contoh: 198605112011012004"
                           class="w-full rounded-lg border border-outline-variant bg-white px-3 py-2 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none">
                </div>

                <div>
                    <label for="teacher_vip_mode" class="block text-xs font-semibold text-on-surface mb-1">
                        Paket Keanggotaan Awal
                    </label>
                    <select id="teacher_vip_mode"
                            name="vip_mode"
                            class="w-full rounded-lg border border-outline-variant bg-white px-3 py-2 text-sm focus:border-primary focus:outline-none">
                        <option value="none">Akun Reguler (Gratis)</option>
                        <option value="lifetime">VIP Selamanya (Khusus / Spesial)</option>
                        <option value="days_30">VIP 30 Hari</option>
                        <option value="days_180">VIP 180 Hari (1 Semester)</option>
                    </select>
                </div>

                <div>
                    <label for="teacher_password" class="block text-xs font-semibold text-on-surface mb-1">
                        Password Awal (Minimal 8 Karakter) <span class="text-error">*</span>
                    </label>
                    <div class="relative flex items-center">
                        <input type="password"
                               id="teacher_password"
                               name="password"
                               required
                               minlength="8"
                               placeholder="Minimal 8 karakter"
                               class="w-full rounded-lg border border-outline-variant bg-white pl-3 pr-11 py-2 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none">
                        <button type="button"
                                data-toggle-password="teacher_password"
                                aria-label="Tampilkan kata sandi"
                                class="absolute right-2.5 p-1 text-slate-400 hover:text-slate-600 focus:outline-none cursor-pointer">
                            <svg class="icon-eye-open w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                            </svg>
                            <svg class="icon-eye-off hidden w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                            </svg>
                        </button>
                    </div>
                </div>

                <button type="submit"
                        class="w-full inline-flex items-center justify-center gap-2 rounded-lg bg-primary-container px-4 py-2.5 text-sm font-semibold text-on-primary shadow-sm hover:bg-primary transition-colors cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">person_add</span>
                    <span>Buat Akun Guru</span>
                </button>
            </form>
        </section>

        {{-- Daftar Akun Guru & Pencarian --}}
        <section class="lg:col-span-8 rounded-xl border border-outline-variant/40 bg-surface-container-lowest p-5 shadow-sm">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
                <div>
                    <h2 class="font-headline text-base font-bold text-on-surface">Daftar Akun Guru Terdaftar</h2>
                    <p class="text-xs text-on-surface-variant">Menampilkan {{ $teachers->count() }} akun guru.</p>
                </div>

                <form method="GET" action="{{ route('admin.users.index') }}" class="flex items-center gap-2">
                    <input type="text"
                           name="q"
                           value="{{ $search }}"
                           placeholder="Cari nama, email, atau sekolah..."
                           class="w-full sm:w-64 rounded-lg border border-outline-variant bg-white px-3 py-1.5 text-xs focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none">
                    <button type="submit"
                            class="rounded-lg bg-surface-container-low border border-surface-container px-3 py-1.5 text-xs font-semibold text-primary hover:bg-surface-container cursor-pointer">
                        Cari
                    </button>
                    @if ($search !== '')
                        <a href="{{ route('admin.users.index') }}"
                           class="rounded-lg border border-outline-variant px-2.5 py-1.5 text-xs font-medium text-on-surface-variant hover:bg-surface-container-low">
                            Reset
                        </a>
                    @endif
                </form>
            </div>

            @if ($teachers->isEmpty())
                <div class="rounded-xl border border-surface-container bg-surface-container-low p-6 text-center text-sm text-on-surface-variant">
                    Belum ada akun guru yang sesuai dengan pencarian.
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-sm">
                        <thead>
                            <tr class="border-b border-outline-variant/50 bg-surface-container-low text-xs font-semibold text-on-surface-variant uppercase tracking-wider">
                                <th class="py-3 px-3">Guru &amp; Email</th>
                                <th class="py-3 px-3">Status &amp; Paket VIP</th>
                                <th class="py-3 px-3">Kontrol Cepat VIP</th>
                                <th class="py-3 px-3 text-right">Aksi Akun</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-outline-variant/30">
                            @foreach ($teachers as $teacher)
                                <tr class="hover:bg-surface-container-low/50 align-top">
                                    <td class="py-3.5 px-3">
                                        <div class="font-semibold text-on-surface">{{ $teacher->name }}</div>
                                        <div class="text-xs text-on-surface-variant">{{ $teacher->email }}</div>
                                        <div class="text-[11px] text-on-surface-variant mt-0.5">
                                            {{ $teacher->school_name ?: 'Sekolah belum diatur' }}
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-3 space-y-1.5">
                                        <div>
                                            @if ($teacher->is_active)
                                                <span class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-800">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
                                                    Aktif
                                                </span>
                                            @else
                                                <span class="inline-flex items-center gap-1 rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-semibold text-red-800">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-red-600"></span>
                                                    Nonaktif
                                                </span>
                                            @endif
                                        </div>

                                        <div>
                                            @if ($teacher->is_vip_lifetime)
                                                <span class="inline-flex items-center gap-1 rounded-full bg-indigo-100 px-2.5 py-0.5 text-xs font-semibold text-indigo-800">
                                                    <span class="material-symbols-outlined text-[14px]">workspace_premium</span>
                                                    VIP Selamanya
                                                </span>
                                            @elseif ($teacher->isVip())
                                                <span class="inline-flex items-center gap-1 rounded-full bg-sky-100 px-2.5 py-0.5 text-xs font-semibold text-sky-800">
                                                    <span class="material-symbols-outlined text-[14px]">verified</span>
                                                    {{ $teacher->vipStatusLabel() }}
                                                </span>
                                            @else
                                                <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-600">
                                                    Gratis
                                                </span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-3">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            @if (! $teacher->is_vip_lifetime)
                                                <form method="POST" action="{{ route('admin.users.update-vip', $teacher->id) }}">
                                                    @csrf
                                                    <input type="hidden" name="vip_action" value="lifetime">
                                                    <button type="submit"
                                                            class="rounded-lg bg-indigo-50 border border-indigo-200 px-2.5 py-1 text-xs font-semibold text-indigo-800 hover:bg-indigo-100 cursor-pointer">
                                                        Set VIP Selamanya
                                                    </button>
                                                </form>
                                            @endif

                                            <form method="POST" action="{{ route('admin.users.update-vip', $teacher->id) }}">
                                                @csrf
                                                <input type="hidden" name="vip_action" value="add_30_days">
                                                <button type="submit"
                                                        class="rounded-lg bg-sky-50 border border-sky-200 px-2.5 py-1 text-xs font-semibold text-sky-800 hover:bg-sky-100 cursor-pointer">
                                                    +30 Hari VIP
                                                </button>
                                            </form>

                                            @if ($teacher->isVip())
                                                <form method="POST"
                                                      action="{{ route('admin.users.update-vip', $teacher->id) }}"
                                                      data-confirm="Cabut status VIP dari akun guru {{ $teacher->name }}?">
                                                    @csrf
                                                    <input type="hidden" name="vip_action" value="revoke">
                                                    <button type="submit"
                                                            class="rounded-lg bg-slate-100 border border-slate-300 px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-200 cursor-pointer">
                                                        Cabut VIP
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-3 text-right">
                                        <div class="flex flex-col items-end gap-2">
                                            <div class="flex flex-wrap items-center justify-end gap-1.5">
                                                {{-- Toggle Status Aktif / Nonaktif --}}
                                                <form method="POST"
                                                      action="{{ route('admin.users.toggle-active', $teacher->id) }}"
                                                      data-confirm="{{ $teacher->is_active ? 'Nonaktifkan akun guru '.$teacher->name.'? Guru ini tidak akan bisa login sampai diaktifkan kembali.' : 'Aktifkan kembali akun guru '.$teacher->name.'?' }}">
                                                    @csrf
                                                    @if ($teacher->is_active)
                                                        <button type="submit"
                                                                class="inline-flex items-center gap-1 rounded-lg border border-amber-300 bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-900 hover:bg-amber-100 cursor-pointer">
                                                            <span>Nonaktifkan</span>
                                                        </button>
                                                    @else
                                                        <button type="submit"
                                                                class="inline-flex items-center gap-1 rounded-lg border border-emerald-300 bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-900 hover:bg-emerald-100 cursor-pointer">
                                                            <span>Aktifkan</span>
                                                        </button>
                                                    @endif
                                                </form>
                                            </div>

                                            {{-- Panel Collapsible Reset Password Guru --}}
                                            <details class="text-left w-full max-w-xs">
                                                <summary class="text-xs font-semibold text-primary hover:underline cursor-pointer text-right list-none">
                                                    Reset Password
                                                </summary>
                                                <form method="POST"
                                                      action="{{ route('admin.users.reset-password', $teacher->id) }}"
                                                      class="mt-2 rounded-lg border border-surface-container bg-surface-container-low p-3 space-y-2">
                                                    @csrf
                                                    @method('PUT')
                                                    <div class="text-[11px] font-semibold text-on-surface">
                                                        Password Baru untuk {{ $teacher->name }}
                                                    </div>
                                                    <div class="relative flex items-center">
                                                        <input type="password"
                                                               name="password"
                                                               required
                                                               minlength="8"
                                                               placeholder="Password baru (min. 8 karakter)"
                                                               class="w-full rounded border border-outline-variant bg-white pl-2.5 pr-9 py-1.5 text-xs focus:border-primary focus:outline-none">
                                                        <button type="button"
                                                                data-toggle-password
                                                                aria-label="Tampilkan kata sandi"
                                                                class="absolute right-2 p-0.5 text-slate-400 hover:text-slate-600 focus:outline-none cursor-pointer">
                                                            <svg class="icon-eye-open w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                                            </svg>
                                                            <svg class="icon-eye-off hidden w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                                                            </svg>
                                                        </button>
                                                    </div>
                                                    <div class="relative flex items-center">
                                                        <input type="password"
                                                               name="password_confirmation"
                                                               required
                                                               minlength="8"
                                                               placeholder="Ketik ulang password baru"
                                                               class="w-full rounded border border-outline-variant bg-white pl-2.5 pr-9 py-1.5 text-xs focus:border-primary focus:outline-none">
                                                        <button type="button"
                                                                data-toggle-password
                                                                aria-label="Tampilkan kata sandi"
                                                                class="absolute right-2 p-0.5 text-slate-400 hover:text-slate-600 focus:outline-none cursor-pointer">
                                                            <svg class="icon-eye-open w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                                            </svg>
                                                            <svg class="icon-eye-off hidden w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                                                            </svg>
                                                        </button>
                                                    </div>
                                                    <button type="submit"
                                                            class="w-full rounded bg-primary-container px-2.5 py-1.5 text-xs font-semibold text-on-primary hover:bg-primary cursor-pointer">
                                                        Simpan Password Baru
                                                    </button>
                                                </form>
                                            </details>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
@endsection
