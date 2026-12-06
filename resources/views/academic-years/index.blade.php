@extends('layouts.app')

@section('title', 'Tahun Ajaran & Semester')

@section('content')
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div>
            <h1 class="text-xl font-bold text-slate-900">Tahun Ajaran &amp; Semester</h1>
            <p class="text-sm text-slate-600 mt-0.5">Kelola daftar tahun ajaran dan tentukan tahun ajaran aktif yang sedang berjalan.</p>
        </div>
    </div>

    @if (session('status'))
        <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <ul class="list-disc pl-5 space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Form Tambah Tahun Ajaran --}}
    <section class="mb-6 rounded-xl border border-outline-variant/40 bg-surface-container-lowest p-5 shadow-sm">
        <h2 class="text-sm font-semibold text-slate-900 mb-3">Tambah Tahun Ajaran Baru</h2>
        <form method="POST" action="{{ route('academic-years.store') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
            @csrf
            <div class="sm:col-span-4">
                <label for="year_label" class="block text-xs font-medium text-slate-700 mb-1">Tahun Ajaran <span class="text-red-600">*</span></label>
                <input id="year_label" name="year_label" type="text" required maxlength="20"
                       value="{{ old('year_label') }}" placeholder="Contoh: 2026/2027"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none">
            </div>

            <div class="sm:col-span-3">
                <label for="semester" class="block text-xs font-medium text-slate-700 mb-1">Semester <span class="text-red-600">*</span></label>
                <select id="semester" name="semester" required
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none">
                    <option value="Ganjil" @selected(old('semester') === 'Ganjil')>Ganjil</option>
                    <option value="Genap" @selected(old('semester') === 'Genap')>Genap</option>
                </select>
            </div>

            <div class="sm:col-span-3 flex items-center h-9">
                <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                    <input type="checkbox" name="is_active" value="1" class="rounded border-slate-300" @checked(old('is_active'))>
                    <span>Langsung jadikan aktif</span>
                </label>
            </div>

            <div class="sm:col-span-2">
                <button type="submit"
                        class="w-full rounded-lg bg-primary-container px-4 py-2 text-sm font-semibold text-on-primary rounded-lg shadow-sm hover:bg-primary transition-colors duration-150 cursor-pointer">
                    Simpan
                </button>
            </div>
        </form>
    </section>

    {{-- Tabel Daftar Tahun Ajaran --}}
    <section class="rounded-xl border border-outline-variant/40 bg-surface-container-lowest overflow-hidden shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-surface-container border-b border-outline-variant/40 text-[11px] font-semibold uppercase tracking-wider text-on-surface-variant">
                    <tr>
                        <th class="px-4 py-3">Tahun Ajaran</th>
                        <th class="px-4 py-3">Semester</th>
                        <th class="px-4 py-3">Jumlah Kelas</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($academicYears as $year)
                        <tr class="even:bg-surface-container-low/40 hover:bg-surface-container-low transition-colors">
                            <td class="px-4 py-3 font-medium text-slate-900">{{ $year->year_label }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ $year->semester }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ $year->classes_count }} kelas</td>
                            <td class="px-4 py-3">
                                @if ($year->is_active)
                                    <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 border border-emerald-200 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">
                                        Aktif
                                    </span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-600">
                                        Tidak Aktif
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="inline-flex flex-wrap items-center justify-end gap-2">
                                    @if (! $year->is_active)
                                        <form method="POST" action="{{ route('academic-years.activate', $year->id) }}">
                                            @csrf
                                            <button type="submit"
                                                    class="px-2.5 py-1 rounded border border-emerald-300 bg-emerald-50 text-xs font-semibold text-emerald-800 hover:bg-emerald-100 cursor-pointer">
                                                Set Aktif
                                            </button>
                                        </form>
                                    @endif

                                    <details class="relative inline-block text-left">
                                        <summary class="list-none px-2.5 py-1 rounded border border-slate-300 text-xs font-medium text-slate-700 hover:bg-slate-100 cursor-pointer">
                                            Edit
                                        </summary>
                                        <div class="mt-2 p-3 rounded-lg border border-slate-200 bg-white shadow-sm w-64 text-left">
                                            <form method="POST" action="{{ route('academic-years.update', $year->id) }}" class="space-y-2.5">
                                                @csrf
                                                @method('PUT')
                                                <div>
                                                    <label class="block text-xs font-medium text-slate-700 mb-1">Tahun Ajaran</label>
                                                    <input name="year_label" type="text" required maxlength="20" value="{{ $year->year_label }}"
                                                           class="w-full rounded border border-slate-300 px-2.5 py-1.5 text-xs">
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-medium text-slate-700 mb-1">Semester</label>
                                                    <select name="semester" required class="w-full rounded border border-slate-300 px-2.5 py-1.5 text-xs bg-white">
                                                        <option value="Ganjil" @selected($year->semester === 'Ganjil')>Ganjil</option>
                                                        <option value="Genap" @selected($year->semester === 'Genap')>Genap</option>
                                                    </select>
                                                </div>
                                                <button type="submit" class="w-full rounded bg-primary-container px-3 py-1.5 text-xs font-semibold text-on-primary rounded-lg shadow-sm hover:bg-primary transition-colors duration-150 cursor-pointer">
                                                    Simpan Perubahan
                                                </button>
                                            </form>
                                        </div>
                                    </details>

                                    <form method="POST" action="{{ route('academic-years.destroy', $year->id) }}"
                                          data-confirm="Pindahkan Tahun Ajaran ini ke Tong Sampah? Data tetap bisa dipulihkan.">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="px-2.5 py-1 rounded border border-red-200 bg-red-50 text-xs font-medium text-red-700 hover:bg-red-100 cursor-pointer">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-slate-500">
                                Belum ada data tahun ajaran. Tambahkan tahun ajaran pertama Anda di atas.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
