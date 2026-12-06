@extends('layouts.guest')

@section('title', 'Buat Akun Guru Baru')

@section('content')
    <div class="w-full max-w-5xl rounded-xl bg-surface-container-lowest shadow-lg border border-outline-variant/40 overflow-hidden grid grid-cols-1 lg:grid-cols-12 relative">
        {{-- Sisi Kiri: Branding & Edu Showcase (Stitch AI Academic Precision) --}}
        <div class="lg:col-span-5 bg-gradient-to-br from-primary via-primary-container to-surface-tint p-6 sm:p-8 text-on-primary flex flex-col justify-between relative overflow-hidden">
            <div class="relative z-10 space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <div class="inline-flex items-center gap-2 bg-white/15 px-3 py-1 rounded-full">
                        <span class="inline-block w-2 h-2 rounded-full bg-tertiary-fixed"></span>
                        <span class="text-[11px] font-semibold tracking-wide text-on-primary">RekapNilai Guru</span>
                    </div>
                    <span class="text-[11px] font-semibold text-on-primary-container bg-white/10 px-2.5 py-0.5 rounded">Gratis &amp; Aman</span>
                </div>

                <div class="flex items-center gap-3 pt-1">
                    <div class="w-12 h-12 rounded-xl bg-white text-primary flex items-center justify-center font-headline font-bold text-lg shadow-sm shrink-0">
                        <span class="material-symbols-outlined text-[28px]">school</span>
                    </div>
                    <div>
                        <h1 class="font-headline text-xl font-bold tracking-tight text-white">RekapNilai Guru</h1>
                        <p class="text-xs text-on-primary-container">Kemudahan Penilaian Asesmen &amp; Rapor</p>
                    </div>
                </div>
            </div>

            {{-- Visual Showcase Ringan --}}
            <div class="my-7 relative z-10 space-y-3">
                <div class="bg-white/10 rounded-xl p-4 space-y-3 text-white border border-white/15">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-[18px] text-tertiary-fixed">insights</span>
                            <span class="text-xs font-semibold">Rekapitulasi Nilai Presisi</span>
                        </div>
                        <span class="text-[11px] bg-tertiary-container text-on-tertiary px-2.5 py-0.5 rounded-full font-semibold">Otomatis</span>
                    </div>
                    <div class="w-full h-12 flex items-end justify-between gap-1.5 pt-2">
                        <div class="h-6 flex-1 bg-white/30 rounded-t"></div>
                        <div class="h-8 flex-1 bg-white/40 rounded-t"></div>
                        <div class="h-10 flex-1 bg-white/50 rounded-t"></div>
                        <div class="h-7 flex-1 bg-white/30 rounded-t"></div>
                        <div class="h-11 flex-1 bg-white/75 rounded-t"></div>
                        <div class="h-12 flex-1 bg-tertiary-fixed rounded-t"></div>
                        <div class="h-10 flex-1 bg-white/65 rounded-t"></div>
                    </div>
                    <div class="flex items-center justify-between text-[11px] text-on-primary-container pt-1">
                        <span>Tugas &amp; UH</span>
                        <span>UTS / PTS</span>
                        <span>UAS &amp; Remedial</span>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2.5">
                    <div class="bg-white/10 rounded-xl p-3 flex items-center gap-2.5 border border-white/15">
                        <span class="material-symbols-outlined text-tertiary-fixed-dim text-[20px]">verified</span>
                        <div>
                            <p class="text-[11px] text-on-primary-container leading-none">Draf Offline</p>
                            <p class="text-xs font-bold text-white mt-1">Anti Hilang</p>
                        </div>
                    </div>
                    <div class="bg-white/10 rounded-xl p-3 flex items-center gap-2.5 border border-white/15">
                        <span class="material-symbols-outlined text-secondary-fixed text-[20px]">print</span>
                        <div>
                            <p class="text-[11px] text-on-primary-container leading-none">Excel &amp; Cetak</p>
                            <p class="text-xs font-bold text-white mt-1">A4 / F4 Rapi</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="relative z-10 pt-2">
                <p class="text-xs text-on-primary-container leading-relaxed">
                    “Setiap akun guru memiliki ruang data pribadi yang terisolasi penuh. Daftar sekali, langsung siap pakai untuk semua kelas.”
                </p>
            </div>
        </div>

        {{-- Sisi Kanan: Form Pendaftaran Akun Guru --}}
        <div class="lg:col-span-7 p-6 sm:p-10 bg-surface-container-lowest flex flex-col justify-between">
            <div class="w-full max-w-md mx-auto">
                <div class="mb-6">
                    <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-surface-container text-primary text-[11px] font-semibold mb-3">
                        <span class="material-symbols-outlined text-[15px]">person_add</span>
                        <span>Pendaftaran Pendidik Mandiri</span>
                    </div>
                    <h2 class="font-headline text-2xl font-bold text-on-surface tracking-tight">Buat Akun Guru Baru</h2>
                    <p class="text-sm text-on-surface-variant mt-1">
                        Isi identitas singkat berikut untuk langsung mulai mengelola daftar siswa dan rekap nilai.
                    </p>
                </div>

                @if (! $registrationOpen)
                    <div class="rounded-xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-900 space-y-3">
                        <div class="flex items-center gap-2 font-bold">
                            <span class="material-symbols-outlined text-[20px] text-amber-700">info</span>
                            <span>Pendaftaran Mandiri Sedang Ditutup Sementara</span>
                        </div>
                        <p class="text-xs leading-relaxed text-amber-800">
                            Mohon maaf, pendaftaran akun guru mandiri saat ini sedang ditutup sementara oleh Administrator. Silakan hubungi Admin atau pengelola sistem sekolah Anda untuk pembuatan akun baru.
                        </p>
                        <div class="pt-1">
                            <a href="{{ route('login') }}"
                               class="inline-flex items-center gap-1.5 rounded-lg bg-primary px-4 py-2 text-xs font-semibold text-on-primary hover:bg-primary-container transition-colors">
                                <span class="material-symbols-outlined text-[16px]">arrow_back</span>
                                <span>Kembali ke Halaman Masuk</span>
                            </a>
                        </div>
                    </div>
                @else
                    @if ($errors->any())
                        <div class="mb-4 rounded-lg border border-error/30 bg-error-container px-3.5 py-2.5 text-sm text-on-error-container">
                            <ul class="list-disc pl-5 space-y-1">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('register.store') }}" class="space-y-4">
                        @csrf

                        <div class="space-y-1">
                            <label class="block text-xs font-semibold text-on-surface" for="name">
                                Nama Lengkap &amp; Gelar
                            </label>
                            <div class="relative flex items-center">
                                <span class="material-symbols-outlined absolute left-3 text-outline text-[20px] pointer-events-none">badge</span>
                                <input id="name"
                                       name="name"
                                       type="text"
                                       value="{{ old('name') }}"
                                       required
                                       autofocus
                                       maxlength="150"
                                       autocomplete="name"
                                       placeholder="Contoh: Siti Aminah, S.Pd."
                                       class="w-full pl-10 pr-3.5 py-2.5 rounded-lg bg-surface border border-outline-variant/60 text-on-surface text-sm focus:bg-white focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                            </div>
                        </div>

                        <div class="space-y-1">
                            <label class="block text-xs font-semibold text-on-surface" for="email">
                                Alamat Email
                            </label>
                            <div class="relative flex items-center">
                                <span class="material-symbols-outlined absolute left-3 text-outline text-[20px] pointer-events-none">mail</span>
                                <input id="email"
                                       name="email"
                                       type="email"
                                       value="{{ old('email') }}"
                                       required
                                       maxlength="150"
                                       autocomplete="email"
                                       placeholder="siti.aminah@sekolah.sch.id"
                                       class="w-full pl-10 pr-3.5 py-2.5 rounded-lg bg-surface border border-outline-variant/60 text-on-surface text-sm focus:bg-white focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                            </div>
                        </div>

                        <div class="space-y-1">
                            <label class="block text-xs font-semibold text-on-surface" for="password">
                                Kata Sandi (Minimal 8 Karakter)
                            </label>
                            <div class="relative flex items-center">
                                <span class="material-symbols-outlined absolute left-3 text-outline text-[20px] pointer-events-none">lock</span>
                                <input id="password"
                                       name="password"
                                       type="password"
                                       required
                                       minlength="8"
                                       autocomplete="new-password"
                                       placeholder="Minimal 8 karakter"
                                       class="w-full pl-10 pr-11 py-2.5 rounded-lg bg-surface border border-outline-variant/60 text-on-surface text-sm focus:bg-white focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                                <button type="button"
                                        data-toggle-password="password"
                                        aria-label="Tampilkan kata sandi"
                                        class="absolute right-3 p-1 text-slate-400 hover:text-slate-600 focus:outline-none cursor-pointer">
                                    <svg class="icon-eye-open w-5 h-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                    </svg>
                                    <svg class="icon-eye-off hidden w-5 h-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <div class="space-y-1">
                            <label class="block text-xs font-semibold text-on-surface" for="password_confirmation">
                                Ulangi Kata Sandi
                            </label>
                            <div class="relative flex items-center">
                                <span class="material-symbols-outlined absolute left-3 text-outline text-[20px] pointer-events-none">lock_reset</span>
                                <input id="password_confirmation"
                                       name="password_confirmation"
                                       type="password"
                                       required
                                       minlength="8"
                                       autocomplete="new-password"
                                       placeholder="Ketik ulang kata sandi"
                                       class="w-full pl-10 pr-11 py-2.5 rounded-lg bg-surface border border-outline-variant/60 text-on-surface text-sm focus:bg-white focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                                <button type="button"
                                        data-toggle-password="password_confirmation"
                                        aria-label="Tampilkan kata sandi"
                                        class="absolute right-3 p-1 text-slate-400 hover:text-slate-600 focus:outline-none cursor-pointer">
                                    <svg class="icon-eye-open w-5 h-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                    </svg>
                                    <svg class="icon-eye-off hidden w-5 h-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <div class="pt-2">
                            <button type="submit"
                                    class="w-full py-3 px-4 bg-primary hover:bg-primary-container text-on-primary rounded-lg text-sm font-semibold flex items-center justify-center gap-2 shadow-sm transition-colors duration-150 cursor-pointer">
                                <span>Daftar &amp; Masuk ke Aplikasi</span>
                                <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
                            </button>
                        </div>
                    </form>

                    <div class="mt-5 text-center text-xs text-on-surface-variant">
                        Sudah punya akun guru?
                        <a href="{{ route('login') }}" class="font-semibold text-primary hover:underline">
                            Masuk ke Aplikasi
                        </a>
                    </div>
                @endif
            </div>

            <div class="w-full max-w-md mx-auto pt-6 mt-6">
                <div class="p-3.5 rounded-lg bg-surface-container-low flex items-start gap-2.5">
                    <span class="material-symbols-outlined text-tertiary text-[20px] shrink-0 mt-0.5">verified_user</span>
                    <p class="text-xs text-on-surface-variant leading-snug">
                        Akun Anda langsung aktif dan data nilai siswa sepenuhnya bersifat pribadi hanya untuk Anda.
                    </p>
                </div>
            </div>
        </div>
    </div>
@endsection
