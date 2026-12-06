@extends('layouts.app')

@section('title', 'Kelas / Rombel')

@section('content')
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-slate-900">Kelas / Rombel</h1>
            <p class="text-sm text-slate-600 mt-0.5">Kelola daftar kelas yang terhubung ke tahun ajaran Anda.</p>
        </div>

        <form method="GET" action="{{ route('classes.index') }}" class="flex items-center gap-2">
            <label for="filter_year" class="text-xs font-medium text-slate-600 whitespace-nowrap">Filter Tahun:</label>
            <select id="filter_year" name="academic_year_id" data-autosubmit
                    class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none">
                <option value="all" @selected($selectedYearId === 'all')>Semua Tahun Ajaran</option>
                @foreach ($academicYears as $year)
                    <option value="{{ $year->id }}" @selected((string) $selectedYearId === (string) $year->id)>
                        {{ $year->year_label }} ({{ $year->semester }}) {{ $year->is_active ? '— Aktif' : '' }}
                    </option>
                @endforeach
            </select>
        </form>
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

    {{-- Form Tambah Kelas --}}
    <section class="mb-6 rounded-xl border border-outline-variant/40 bg-surface-container-lowest p-5 shadow-sm">
        <h2 class="text-sm font-semibold text-slate-900 mb-3">Tambah Kelas Baru</h2>
        @if ($academicYears->isEmpty())
            <div class="rounded-lg border border-amber-200 bg-amber-50 px-3 py-2.5 text-sm text-amber-900">
                Belum ada Tahun Ajaran. <a href="{{ route('academic-years.index') }}" class="font-semibold underline">Buat Tahun Ajaran terlebih dahulu</a>.
            </div>
        @else
            <form method="POST" action="{{ route('classes.store') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                @csrf
                <div class="sm:col-span-5">
                    <label for="name" class="block text-xs font-medium text-slate-700 mb-1">Nama Kelas <span class="text-red-600">*</span></label>
                    <input id="name" name="name" type="text" required maxlength="50"
                           value="{{ old('name') }}" placeholder="Contoh: Kelas 7-B, VIII-A"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none">
                </div>

                <div class="sm:col-span-5">
                    <label for="academic_year_id" class="block text-xs font-medium text-slate-700 mb-1">Tahun Ajaran</label>
                    <select id="academic_year_id" name="academic_year_id"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none">
                        @foreach ($academicYears as $year)
                            <option value="{{ $year->id }}" @selected(old('academic_year_id', $activeAcademicYear?->id) == $year->id)>
                                {{ $year->year_label }} ({{ $year->semester }}) {{ $year->is_active ? '— Aktif' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:col-span-2">
                    <button type="submit"
                            class="w-full rounded-lg bg-primary-container px-4 py-2 text-sm font-semibold text-on-primary rounded-lg shadow-sm hover:bg-primary transition-colors duration-150 cursor-pointer">
                        Simpan
                    </button>
                </div>
            </form>
        @endif
    </section>

    {{-- Daftar Kelas --}}
    <section class="rounded-xl border border-outline-variant/40 bg-surface-container-lowest overflow-hidden shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-surface-container border-b border-outline-variant/40 text-[11px] font-semibold uppercase tracking-wider text-on-surface-variant">
                    <tr>
                        <th class="px-4 py-3">Nama Kelas</th>
                        <th class="px-4 py-3">Tahun Ajaran</th>
                        <th class="px-4 py-3">Jumlah Siswa</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($classes as $class)
                        <tr class="even:bg-surface-container-low/40 hover:bg-surface-container-low transition-colors">
                            <td class="px-4 py-3 font-medium text-slate-900">{{ $class->name }}</td>
                            <td class="px-4 py-3 text-slate-700">
                                @if ($class->academicYear)
                                    {{ $class->academicYear->year_label }} ({{ $class->academicYear->semester }})
                                @else
                                    <span class="text-slate-400">Tahun ajaran diarsipkan</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <a href="{{ route('students.index', ['class_id' => $class->id]) }}"
                                   class="text-primary font-medium hover:underline">
                                    {{ $class->students_count }} siswa
                                </a>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="inline-flex flex-wrap items-center justify-end gap-2">
                                    <details class="relative inline-block text-left">
                                        <summary class="list-none px-2.5 py-1 rounded border border-slate-300 text-xs font-medium text-slate-700 hover:bg-slate-100 cursor-pointer">
                                            Edit
                                        </summary>
                                        <div class="mt-2 p-3 rounded-lg border border-slate-200 bg-white shadow-sm w-64 text-left">
                                            <form method="POST" action="{{ route('classes.update', $class->id) }}" class="space-y-2.5">
                                                @csrf
                                                @method('PUT')
                                                <div>
                                                    <label class="block text-xs font-medium text-slate-700 mb-1">Nama Kelas</label>
                                                    <input name="name" type="text" required maxlength="50" value="{{ $class->name }}"
                                                           class="w-full rounded border border-slate-300 px-2.5 py-1.5 text-xs">
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-medium text-slate-700 mb-1">Tahun Ajaran</label>
                                                    <select name="academic_year_id" required class="w-full rounded border border-slate-300 px-2.5 py-1.5 text-xs bg-white">
                                                        @foreach ($academicYears as $year)
                                                            <option value="{{ $year->id }}" @selected($class->academic_year_id === $year->id)>
                                                                {{ $year->year_label }} ({{ $year->semester }})
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <button type="submit" class="w-full rounded bg-primary-container px-3 py-1.5 text-xs font-semibold text-on-primary rounded-lg shadow-sm hover:bg-primary transition-colors duration-150 cursor-pointer">
                                                    Simpan Perubahan
                                                </button>
                                            </form>
                                        </div>
                                    </details>

                                    <form method="POST" action="{{ route('classes.destroy', $class->id) }}"
                                          data-confirm="Pindahkan kelas {{ $class->name }} ke Tong Sampah? Data tetap bisa dipulihkan.">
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
                            <td colspan="4" class="px-4 py-8 text-center text-slate-500">
                                Belum ada kelas pada filter ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($classes->hasPages())
            <div class="px-4 py-3 border-t border-slate-200">
                {{ $classes->links() }}
            </div>
        @endif
    </section>
@endsection
