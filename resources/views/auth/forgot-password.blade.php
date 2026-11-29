@extends('layouts.guest')

@section('title', 'Ajukan Reset Kata Sandi')

@section('content')
    <div class="w-full max-w-5xl rounded-xl bg-surface-container-lowest shadow-lg border border-outline-variant/40 overflow-hidden grid grid-cols-1 lg:grid-cols-12 relative">
        {{-- Sisi Kiri: Branding & Keamanan Akun (Stitch AI Academic Precision) --}}
        <div class="lg:col-span-5 bg-gradient-to-br from-primary via-primary-container to-surface-tint p-6 sm:p-8 text-on-primary flex flex-col justify-between relative overflow-hidden">
            <div class="relative z-10 space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <div class="inline-flex items-center gap-2 bg-white/15 px-3 py-1 rounded-full">
                        <span class="inline-block w-2 h-2 rounded-full bg-tertiary-fixed"></span>
                        <span class="text-[11px] font-semibold tracking-wide text-on-primary">RekapNilai Guru</span>
                    </div>
                    <span class="text-[11px] font-semibold text-on-primary-container bg-white/10 px-2.5 py-0.5 rounded">Pemulihan Akun</span>
                </div>

                <div class="flex items-center gap-3 pt-1">
                    <div class="w-12 h-12 rounded-xl bg-white text-primary flex items-center justify-center font-headline font-bold text-lg shadow-sm shrink-0">
                        <span class="material-symbols-outlined text-[28px]">lock_reset</span>
                    </div>
                    <div>
                        <h1 class="font-headline text-xl font-bold tracking-tight text-white">Bantuan Kata Sandi</h1>
                        <p class="text-xs text-on-primary-container">Verifikasi Aman &amp; Kirim via WhatsApp</p>
                    </div>
                </div>
            </div>

            <div class="my-7 relative z-10 space-y-3">
                <div class="bg-white/10 rounded-xl p-4 space-y-2.5 text-white border border-white/15">
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-[20px] text-tertiary-fixed">verified_user</span>
                        <span class="text-xs font-semibold">3 Langkah Pemulihan Akun Guru</span>
                    </div>
                    <ol class="text-xs text-on-primary-container space-y-1.5 list-decimal pl-4 leading-relaxed">
                        <li>Isi email, nama lengkap, dan nama sekolah/kelas Anda untuk verifikasi kepemilikan akun.</li>
                        <li>Cantumkan nomor WhatsApp aktif Anda.</li>
                        <li>Admin memverifikasi data dan mengirimkan kata sandi baru langsung ke WhatsApp Anda.</li>
                    </ol>
                </div>
            </div>

            <div class="relative z-10 pt-2">
                <p class="text-xs text-on-primary-container leading-relaxed">
                    “Keamanan data nilai siswa adalah prioritas kami. Verifikasi kepemilikan akun mencegah penyalahgunaan oleh pihak yang tidak berhak.”
                </p>
            </div>
        </div>

        {{-- Sisi Kanan: Formulir Tiket Reset Kata Sandi --}}
        <div class="lg:col-span-7 p-6 sm:p-10 bg-surface-container-lowest flex flex-col justify-between">
            <div class="w-full max-w-md mx-auto">
                <div class="mb-6">
                    <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-surface-container text-primary text-[11px] font-semibold mb-3">
                        <span class="material-symbols-outlined text-[15px]">support_agent</span>
                        <span>Tiket Reset Kata Sandi</span>
                    </div>
                    <h2 class="font-headline text-2xl font-bold text-on-surface tracking-tight">Ajukan Reset Kata Sandi</h2>
                    <p class="text-sm text-on-surface-variant mt-1">
                        Lengkapi formulir singkat di bawah ini agar Admin dapat memverifikasi akun Anda dan mengirimkan kata sandi baru melalui WhatsApp.
                    </p>
                </div>

                @if (session('status'))
                    <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-3.5 py-3 text-sm text-emerald-800 font-medium flex items-start gap-2">
                        <span class="material-symbols-outlined text-[20px] text-emerald-600 shrink-0 mt-0.5">check_circle</span>
                        <span>{{ session('status') }}</span>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="mb-4 rounded-lg border border-error/30 bg-error-container px-3.5 py-2.5 text-sm text-on-error-container">
                        <ul class="list-disc pl-5 space-y-1">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('password.request.store') }}" class="space-y-4">
                    @csrf

                    <div class="space-y-1">
                        <label class="block text-xs font-semibold text-on-surface" for="email">
                            Alamat Email Akun <span class="text-error">*</span>
                        </label>
                        <div class="relative flex items-center">
                            <span class="material-symbols-outlined absolute left-3 text-outline text-[20px] pointer-events-none">mail</span>
                            <input id="email"
                                   name="email"
                                   type="email"
                                   value="{{ old('email') }}"
                                   required
                                   autofocus
                                   maxlength="150"
                                   placeholder="guru@sekolah.sch.id"
                                   class="w-full pl-10 pr-3.5 py-2.5 rounded-lg bg-surface border border-outline-variant/60 text-on-surface text-sm focus:bg-white focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                        </div>
                    </div>

                    <div class="space-y-1">
                        <label class="block text-xs font-semibold text-on-surface" for="full_name">
                            Nama Lengkap Terdaftar <span class="text-error">*</span>
                        </label>
                        <div class="relative flex items-center">
                            <span class="material-symbols-outlined absolute left-3 text-outline text-[20px] pointer-events-none">badge</span>
                            <input id="full_name"
                                   name="full_name"
                                   type="text"
                                   value="{{ old('full_name') }}"
                                   required
                                   maxlength="150"
                                   placeholder="Contoh: Siti Aminah, S.Pd."
                                   class="w-full pl-10 pr-3.5 py-2.5 rounded-lg bg-surface border border-outline-variant/60 text-on-surface text-sm focus:bg-white focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                        </div>
                    </div>

                    <div class="space-y-1">
                        <label class="block text-xs font-semibold text-on-surface" for="verification_answer">
                            Verifikasi Kepemilikan Akun <span class="text-error">*</span>
                        </label>
                        <div class="relative flex items-center">
                            <span class="material-symbols-outlined absolute left-3 text-outline text-[20px] pointer-events-none">school</span>
                            <input id="verification_answer"
                                   name="verification_answer"
                                   type="text"
                                   value="{{ old('verification_answer') }}"
                                   required
                                   maxlength="200"
                                   placeholder="Contoh: SMP Negeri 1 Nusantara atau VII-A"
                                   class="w-full pl-10 pr-3.5 py-2.5 rounded-lg bg-surface border border-outline-variant/60 text-on-surface text-sm focus:bg-white focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                        </div>
                        <p class="text-[11px] text-on-surface-variant">
                            Ketikkan Nama Sekolah pada profil Anda atau salah satu Nama Kelas yang pernah Anda buat, misal: VII-A.
                        </p>
                    </div>

                    <div class="space-y-1">
                        <label class="block text-xs font-semibold text-on-surface" for="whatsapp_number">
                            Nomor WhatsApp Aktif <span class="text-error">*</span>
                        </label>
                        <div class="relative flex items-center">
                            <span class="material-symbols-outlined absolute left-3 text-outline text-[20px] pointer-events-none">chat</span>
                            <input id="whatsapp_number"
                                   name="whatsapp_number"
                                   type="tel"
                                   value="{{ old('whatsapp_number') }}"
                                   required
                                   maxlength="30"
                                   placeholder="Contoh: 081234567890"
                                   class="w-full pl-10 pr-3.5 py-2.5 rounded-lg bg-surface border border-outline-variant/60 text-on-surface text-sm focus:bg-white focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                        </div>
                        <p class="text-[11px] text-on-surface-variant">
                            Kata sandi baru akan dikirimkan Admin ke nomor WhatsApp ini.
                        </p>
                    </div>

                    <div class="pt-2">
                        <button type="submit"
                                class="w-full py-3 px-4 bg-primary hover:bg-primary-container text-on-primary rounded-lg text-sm font-semibold flex items-center justify-center gap-2 shadow-sm transition-colors duration-150 cursor-pointer">
                            <span>Kirim Permintaan Reset Sandi</span>
                            <span class="material-symbols-outlined text-[18px]">send</span>
                        </button>
                    </div>
                </form>

                <div class="mt-5 text-center text-xs text-on-surface-variant">
                    Sudah ingat kata sandi Anda?
                    <a href="{{ route('login') }}" class="font-semibold text-primary hover:underline">
                        Kembali ke Halaman Masuk
                    </a>
                </div>
            </div>
        </div>
    </div>
@endsection
