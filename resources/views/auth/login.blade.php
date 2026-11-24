@extends('layouts.guest')

@section('title', 'Masuk Guru')

@section('content')
    <h2 class="text-lg font-bold text-slate-900 mb-1">Selamat Datang, Bapak/Ibu Guru</h2>
    <p class="text-sm text-slate-600 mb-5">Masuk dengan email dan kata sandi akun Anda untuk mengelola nilai siswa.</p>

    @if (session('status'))
        <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-sm text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-3.5 py-2.5 text-sm text-red-800">
            <ul class="list-disc pl-5 space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('login.attempt') }}" class="space-y-4">
        @csrf

        <div>
            <label for="email" class="block text-sm font-semibold text-slate-700 mb-1.5">Alamat Email</label>
            <input id="email"
                   name="email"
                   type="email"
                   value="{{ old('email') }}"
                   required
                   autofocus
                   autocomplete="email"
                   placeholder="guru@sekolah.sch.id"
                   class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-[15px] text-slate-900 focus:border-sky-500 focus:ring-2 focus:ring-sky-200 focus:outline-none">
        </div>

        <div>
            <label for="password" class="block text-sm font-semibold text-slate-700 mb-1.5">Kata Sandi</label>
            <input id="password"
                   name="password"
                   type="password"
                   required
                   autocomplete="current-password"
                   placeholder="Masukkan kata sandi"
                   class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-[15px] text-slate-900 focus:border-sky-500 focus:ring-2 focus:ring-sky-200 focus:outline-none">
        </div>

        <div class="flex items-center justify-between pt-0.5">
            <label class="inline-flex items-center gap-2 text-sm text-slate-600 cursor-pointer">
                <input type="checkbox" name="remember" value="1" class="rounded border-slate-300 text-sky-600 focus:ring-sky-400">
                <span>Ingat sesi saya</span>
            </label>
        </div>

        <button type="submit"
                class="w-full rounded-xl bg-sky-500 px-4 py-2.5 text-[15px] font-semibold text-white shadow-xs hover:bg-sky-600 transition-colors duration-150 cursor-pointer">
            Masuk ke Dashboard
        </button>
    </form>
@endsection
