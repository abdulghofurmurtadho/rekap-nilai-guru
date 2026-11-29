@extends('layouts.admin')

@section('title', 'Permintaan Reset Kata Sandi')

@section('content')
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="font-headline text-xl sm:text-2xl font-bold text-on-surface">Kotak Masuk Permintaan Reset Sandi</h1>
                @if ($pendingCount > 0)
                    <span class="inline-flex items-center rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-bold text-red-800">
                        {{ $pendingCount }} Menunggu Diproses
                    </span>
                @endif
            </div>
            <p class="text-sm text-on-surface-variant mt-0.5">
                Periksa hasil verifikasi kepemilikan akun guru, atur kata sandi baru secara aman, dan kirimkan langsung melalui WhatsApp dalam 1 klik.
            </p>
        </div>
        <a href="{{ route('admin.users.index') }}"
           class="inline-flex items-center gap-1.5 rounded-lg border border-outline-variant bg-white px-3.5 py-2 text-xs font-semibold text-on-surface hover:bg-surface-container-low self-start sm:self-auto">
            <span>&larr; Kembali ke Akun Guru</span>
        </a>
    </div>

    {{-- Banner WhatsApp Siap Kirim Setelah Admin Menyelesaikan Tiket --}}
    @if (session('wa_reset_link'))
        <section class="mb-6 rounded-xl border-2 border-emerald-400 bg-emerald-50 p-5 shadow-sm space-y-3">
            <div class="flex items-start gap-3">
                <span class="material-symbols-outlined text-[28px] text-emerald-700 shrink-0">mark_chat_read</span>
                <div class="space-y-1 flex-1">
                    <h2 class="font-headline text-base font-bold text-emerald-950">
                        Kata Sandi Baru Berhasil Disimpan untuk {{ session('wa_reset_name') }}!
                    </h2>
                    <p class="text-xs text-emerald-900 leading-relaxed">
                        Email Akun: <strong>{{ session('wa_reset_email') }}</strong> &middot;
                        WhatsApp: <strong>{{ session('wa_reset_phone') }}</strong> &middot;
                        Kata Sandi Baru: <code class="rounded bg-white px-2 py-0.5 font-bold text-emerald-950 border border-emerald-200">{{ session('wa_reset_password') }}</code>
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 pt-1">
                <a href="{{ session('wa_reset_link') }}"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="inline-flex items-center gap-2 rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-bold text-white shadow-sm hover:bg-emerald-700 transition-colors">
                    <span class="material-symbols-outlined text-[20px]">chat</span>
                    <span>Kirim Sandi Baru ke WhatsApp Guru</span>
                </a>

                <button type="button"
                        data-copy-text="{{ session('wa_reset_password') }}"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-300 bg-white px-3.5 py-2.5 text-xs font-semibold text-emerald-900 hover:bg-emerald-100 cursor-pointer">
                    <span class="material-symbols-outlined text-[16px]">content_copy</span>
                    <span>Salin Kata Sandi Baru</span>
                </button>
            </div>
        </section>
    @elseif (session('status'))
        <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800 flex items-center gap-2">
            <span class="material-symbols-outlined text-[20px] text-emerald-600">check_circle</span>
            <span>{{ session('status') }}</span>
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <ul class="list-disc pl-5 space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="rounded-xl border border-outline-variant/40 bg-surface-container-lowest p-5 shadow-sm">
        @if ($tickets->isEmpty())
            <div class="rounded-xl border border-surface-container bg-surface-container-low p-8 text-center">
                <span class="material-symbols-outlined text-[36px] text-on-surface-variant/60">inbox</span>
                <h2 class="mt-2 text-sm font-semibold text-on-surface">Belum Ada Permintaan Reset Kata Sandi</h2>
                <p class="mt-1 text-xs text-on-surface-variant">
                    Jika ada guru yang mengajukan reset kata sandi melalui halaman Lupa Kata Sandi, tiketnya akan muncul otomatis di sini.
                </p>
            </div>
        @else
            <div class="space-y-4">
                @foreach ($tickets as $ticket)
                    <article class="rounded-xl border {{ $ticket->status === 'pending' ? 'border-primary/40 bg-surface-container-low/40' : 'border-outline-variant/40 bg-white' }} p-4 sm:p-5 space-y-4">
                        <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-3">
                            <div class="space-y-1.5">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-headline text-sm font-bold text-on-surface">{{ $ticket->full_name }}</span>
                                    <span class="text-xs text-on-surface-variant">({{ $ticket->email }})</span>

                                    {{-- Badge Kecocokan Otomatis --}}
                                    @if ($ticket->is_verified_match)
                                        <span class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-bold text-emerald-800">
                                            <span class="material-symbols-outlined text-[14px]">verified</span>
                                            <span>Data Cocok</span>
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-bold text-amber-900">
                                            <span class="material-symbols-outlined text-[14px]">warning</span>
                                            <span>Perlu Cek Manual</span>
                                        </span>
                                    @endif

                                    {{-- Status Tiket --}}
                                    @if ($ticket->status === 'pending')
                                        <span class="inline-flex items-center rounded-full bg-sky-100 px-2.5 py-0.5 text-xs font-semibold text-sky-800">
                                            Menunggu Diproses
                                        </span>
                                    @elseif ($ticket->status === 'completed')
                                        <span class="inline-flex items-center rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-800">
                                            Selesai
                                        </span>
                                    @else
                                        <span class="inline-flex items-center rounded-full bg-slate-200 px-2.5 py-0.5 text-xs font-semibold text-slate-700">
                                            Ditolak
                                        </span>
                                    @endif
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 text-xs text-on-surface-variant pt-1">
                                    <div>
                                        <span class="font-semibold text-on-surface">WhatsApp:</span>
                                        <span>{{ $ticket->whatsapp_number }}</span>
                                    </div>
                                    <div>
                                        <span class="font-semibold text-on-surface">Jawaban Sekolah/Kelas:</span>
                                        <span>{{ $ticket->verification_answer }}</span>
                                    </div>
                                    <div>
                                        <span class="font-semibold text-on-surface">Diajukan:</span>
                                        <span>{{ $ticket->created_at?->format('d/m/Y H:i') }}</span>
                                    </div>
                                </div>

                                @if ($ticket->user)
                                    <div class="text-[11px] text-on-surface-variant">
                                        Akun terdaftar: <strong>{{ $ticket->user->name }}</strong>
                                        &middot; Sekolah di profil: <strong>{{ $ticket->user->school_name ?: 'Belum diisi' }}</strong>
                                    </div>
                                @else
                                    <div class="text-[11px] font-semibold text-red-700">
                                        Email ini tidak ditemukan sebagai akun guru terdaftar di database.
                                    </div>
                                @endif
                            </div>

                            @if ($ticket->status === 'pending')
                                <div class="flex flex-col sm:flex-row sm:items-end gap-2.5 shrink-0">
                                    @if ($ticket->user && $ticket->user->isTeacher())
                                        <form method="POST"
                                              action="{{ route('admin.password-requests.resolve', $ticket->id) }}"
                                              class="flex flex-wrap sm:flex-nowrap items-center gap-2">
                                            @csrf
                                            <div class="relative flex items-center">
                                                <input type="password"
                                                       id="new_password_{{ $ticket->id }}"
                                                       name="new_password"
                                                       required
                                                       minlength="8"
                                                       placeholder="Kata sandi baru (min. 8)"
                                                       class="w-48 rounded-lg border border-outline-variant bg-white pl-3 pr-9 py-2 text-xs focus:border-primary focus:outline-none">
                                                <button type="button"
                                                        data-toggle-password="new_password_{{ $ticket->id }}"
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

                                            <button type="button"
                                                    data-generate-password="new_password_{{ $ticket->id }}"
                                                    class="rounded-lg border border-outline-variant bg-white px-2.5 py-2 text-xs font-semibold text-primary hover:bg-surface-container-low cursor-pointer whitespace-nowrap">
                                                Acak Sandi
                                            </button>

                                            <button type="submit"
                                                    class="rounded-lg bg-primary-container px-3.5 py-2 text-xs font-semibold text-on-primary shadow-sm hover:bg-primary cursor-pointer whitespace-nowrap">
                                                Simpan &amp; Selesaikan Reset
                                            </button>
                                        </form>
                                    @endif

                                    <form method="POST"
                                          action="{{ route('admin.password-requests.reject', $ticket->id) }}"
                                          data-confirm="Tolak tiket permintaan reset sandi dari {{ $ticket->email }}?">
                                        @csrf
                                        <button type="submit"
                                                class="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs font-semibold text-red-700 hover:bg-red-100 cursor-pointer">
                                            Tolak
                                        </button>
                                    </form>
                                </div>
                            @else
                                <div class="text-xs text-on-surface-variant shrink-0">
                                    Diproses {{ $ticket->resolved_at?->format('d/m/Y H:i') ?? '-' }}
                                    @if ($ticket->resolver)
                                        oleh <strong>{{ $ticket->resolver->name }}</strong>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </section>
@endsection
