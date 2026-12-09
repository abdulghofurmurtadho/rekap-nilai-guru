@extends('layouts.app')

@section('title', 'Pengaturan Profil Guru & Sekolah')

@section('content')
    <div class="mb-6">
        <h1 class="text-xl font-bold text-slate-900">Pengaturan Profil Guru &amp; Sekolah</h1>
        <p class="text-sm text-slate-600 mt-1">
            Informasi ini digunakan sebagai identitas akun serta kop header &amp; tanda tangan pada laporan rekap nilai.
        </p>
    </div>

    {{-- Kartu Status Keanggotaan & Aktivasi Kode Voucher VIP (Hanya Tampil Jika Mode VIP Diaktifkan Admin) --}}
    @if (\App\Models\SystemSetting::isVipModeEnabled())
        <section class="mb-6 rounded-xl border border-outline-variant/40 bg-surface-container-lowest p-5 shadow-sm flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="space-y-1">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Status Keanggotaan:</span>
                    <span class="inline-flex items-center gap-1 rounded-full px-3 py-0.5 text-xs font-bold {{ $user->isVip() ? 'bg-indigo-100 text-indigo-800' : 'bg-slate-100 text-slate-700' }}">
                        <span class="material-symbols-outlined text-[15px]">workspace_premium</span>
                        <span>{{ $user->vipStatusLabel() }}</span>
                    </span>
                </div>
                <p class="text-xs text-on-surface-variant leading-relaxed">
                    Punya <strong>Kode Voucher VIP</strong>? Masukkan di sebelah kanan untuk membuka fitur <strong>Tiru Format Excel Sekolah Otomatis</strong>.
                </p>
                @error('code')
                    <p class="text-xs font-semibold text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <form method="POST" action="{{ route('subscription.redeem') }}" class="flex flex-wrap sm:flex-nowrap items-center gap-2 shrink-0">
                @csrf
                <input type="text"
                       name="code"
                       required
                       maxlength="60"
                       placeholder="Masukkan Kode Voucher VIP..."
                       class="w-full sm:w-56 rounded-lg border border-outline-variant bg-white px-3 py-2 text-xs uppercase font-semibold focus:border-primary focus:outline-none">
                <button type="submit"
                        class="rounded-lg bg-primary-container px-4 py-2 text-xs font-semibold text-on-primary shadow-sm hover:bg-primary transition-colors cursor-pointer whitespace-nowrap">
                    Aktifkan Voucher VIP
                </button>
            </form>
        </section>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <section class="lg:col-span-2 rounded-xl border border-outline-variant/40 bg-surface-container-lowest p-5 shadow-sm">
            <h2 class="text-base font-semibold text-slate-900 mb-4">Data Guru &amp; Sekolah</h2>

            @if (session('status'))
                <div class="mb-4 rounded border border-emerald-200 bg-emerald-50 px-3 py-2.5 text-sm text-emerald-800">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->hasAny(['name', 'email', 'nip_nuptk', 'school_name', 'principal_name', 'principal_nip']))
                <div class="mb-4 rounded border border-red-200 bg-red-50 px-3 py-2.5 text-sm text-red-800">
                    <ul class="list-disc pl-5 space-y-1">
                        @foreach (['name', 'email', 'nip_nuptk', 'school_name', 'principal_name', 'principal_nip'] as $field)
                            @foreach ($errors->get($field) as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('profile.update') }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="name" class="block text-sm font-medium text-slate-700 mb-1">
                            Nama Lengkap Guru <span class="text-red-600">*</span>
                        </label>
                        <input id="name"
                               name="name"
                               type="text"
                               value="{{ old('name', $user->name) }}"
                               required
                               maxlength="150"
                               class="w-full rounded border border-slate-300 px-3 py-2 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none">
                    </div>

                    <div>
                        <label for="email" class="block text-sm font-medium text-slate-700 mb-1">
                            Email <span class="text-red-600">*</span>
                        </label>
                        <input id="email"
                               name="email"
                               type="email"
                               value="{{ old('email', $user->email) }}"
                               required
                               maxlength="150"
                               class="w-full rounded border border-slate-300 px-3 py-2 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="nip_nuptk" class="block text-sm font-medium text-slate-700 mb-1">
                            NIP / NUPTK Guru
                        </label>
                        <input id="nip_nuptk"
                               name="nip_nuptk"
                               type="text"
                               value="{{ old('nip_nuptk', $user->nip_nuptk) }}"
                               maxlength="50"
                               placeholder="Contoh: 198504122010011005"
                               class="w-full rounded border border-slate-300 px-3 py-2 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none">
                    </div>

                    <div>
                        <label for="school_name" class="block text-sm font-medium text-slate-700 mb-1">
                            Nama Sekolah
                        </label>
                        <input id="school_name"
                               name="school_name"
                               type="text"
                               value="{{ old('school_name', $user->school_name) }}"
                               maxlength="150"
                               placeholder="Contoh: SMP Negeri 1 Nusantara"
                               class="w-full rounded border border-slate-300 px-3 py-2 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none">
                    </div>
                </div>

                <hr class="border-slate-200 my-2">

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="principal_name" class="block text-sm font-medium text-slate-700 mb-1">
                            Nama Kepala Sekolah
                        </label>
                        <input id="principal_name"
                               name="principal_name"
                               type="text"
                               value="{{ old('principal_name', $user->principal_name) }}"
                               maxlength="150"
                               placeholder="Contoh: Drs. Hendra Wijaya, M.Pd."
                               class="w-full rounded border border-slate-300 px-3 py-2 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none">
                    </div>

                    <div>
                        <label for="principal_nip" class="block text-sm font-medium text-slate-700 mb-1">
                            NIP Kepala Sekolah
                        </label>
                        <input id="principal_nip"
                               name="principal_nip"
                               type="text"
                               value="{{ old('principal_nip', $user->principal_nip) }}"
                               maxlength="50"
                               placeholder="Contoh: 197208171998021002"
                               class="w-full rounded border border-slate-300 px-3 py-2 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none">
                    </div>
                </div>

                <div class="pt-2">
                    <button type="submit"
                            class="rounded bg-primary-container px-4 py-2 text-sm font-semibold text-on-primary rounded-lg shadow-sm hover:bg-primary transition-colors duration-150 cursor-pointer">
                        Simpan Perubahan Profil
                    </button>
                </div>
            </form>
        </section>

        <section class="rounded-xl border border-outline-variant/40 bg-surface-container-lowest p-5 shadow-sm">
            <h2 class="text-base font-semibold text-slate-900 mb-4">Ganti Kata Sandi</h2>

            @if (session('password_status'))
                <div class="mb-4 rounded border border-emerald-200 bg-emerald-50 px-3 py-2.5 text-sm text-emerald-800">
                    {{ session('password_status') }}
                </div>
            @endif

            @if ($errors->hasAny(['current_password', 'password']))
                <div class="mb-4 rounded border border-red-200 bg-red-50 px-3 py-2.5 text-sm text-red-800">
                    <ul class="list-disc pl-5 space-y-1">
                        @foreach (['current_password', 'password'] as $field)
                            @foreach ($errors->get($field) as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('profile.password.update') }}" class="space-y-4">
                @csrf
                @method('PUT')

                @if ($user->hasLocalPassword())
                    <div>
                        <label for="current_password" class="block text-sm font-medium text-slate-700 mb-1">
                            Kata Sandi Saat Ini
                        </label>
                        <input id="current_password"
                               name="current_password"
                               type="password"
                               required
                               autocomplete="current-password"
                               class="w-full rounded border border-slate-300 px-3 py-2 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none">
                    </div>
                @else
                    <p class="rounded-lg border border-blue-200 bg-blue-50 px-3 py-2 text-xs text-blue-800 leading-relaxed">
                        Akun Anda saat ini masuk melalui Google. Anda dapat mengatur kata sandi lokal di bawah ini jika ingin dapat masuk menggunakan email dan kata sandi.
                    </p>
                @endif

                <div>
                    <label for="password" class="block text-sm font-medium text-slate-700 mb-1">
                        Kata Sandi Baru
                    </label>
                    <input id="password"
                           name="password"
                           type="password"
                           required
                           minlength="8"
                           autocomplete="new-password"
                           class="w-full rounded border border-slate-300 px-3 py-2 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none">
                </div>

                <div>
                    <label for="password_confirmation" class="block text-sm font-medium text-slate-700 mb-1">
                        Konfirmasi Kata Sandi Baru
                    </label>
                    <input id="password_confirmation"
                           name="password_confirmation"
                           type="password"
                           required
                           minlength="8"
                           autocomplete="new-password"
                           class="w-full rounded border border-slate-300 px-3 py-2 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none">
                </div>

                <div class="pt-1">
                    <button type="submit"
                            class="w-full rounded bg-slate-800 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-900 cursor-pointer">
                        Perbarui Kata Sandi
                    </button>
                </div>
            </form>
        </section>
    </div>
@endsection
