@extends('layouts.app')

@section('title', 'Data Siswa')

@section('content')
    @php
        $statusLabels = [
            'active' => ['label' => 'Aktif', 'class' => 'bg-emerald-50 text-emerald-700 border-emerald-200'],
            'moved' => ['label' => 'Pindah', 'class' => 'bg-amber-50 text-amber-800 border-amber-200'],
            'graduated' => ['label' => 'Lulus', 'class' => 'bg-blue-50 text-blue-700 border-blue-200'],
        ];
    @endphp

    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-slate-900">Data Siswa</h1>
            <p class="text-sm text-slate-600 mt-0.5">Kelola daftar siswa per kelas. Kosongkan kolom NIS jika ingin kode dibuat otomatis (contoh: <code class="text-xs bg-slate-100 px-1 py-0.5 rounded">SW-0001</code>).</p>
        </div>

        <a href="{{ route('students.import.index') }}"
           class="inline-flex items-center gap-2 self-start sm:self-auto rounded-lg bg-tertiary-container px-3.5 py-2 text-sm font-semibold text-white hover:bg-tertiary">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5m-13.5-9L12 3m0 0 4.5 4.5M12 3v13.5" />
            </svg>
            <span>Import Excel / CSV</span>
        </a>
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

    {{-- Form Tambah Siswa --}}
    <section class="mb-6 rounded-xl border border-outline-variant/40 bg-surface-container-lowest p-5 shadow-sm">
        <h2 class="text-sm font-semibold text-slate-900 mb-3">Tambah Siswa Baru</h2>
        @if ($classes->isEmpty())
            <div class="rounded-lg border border-amber-200 bg-amber-50 px-3 py-2.5 text-sm text-amber-900">
                Belum ada kelas. <a href="{{ route('classes.index') }}" class="font-semibold underline">Buat kelas terlebih dahulu</a>.
            </div>
        @else
            <form method="POST" action="{{ route('students.store') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                @csrf
                <div class="sm:col-span-3">
                    <label for="class_id" class="block text-xs font-medium text-slate-700 mb-1">Kelas <span class="text-red-600">*</span></label>
                    <select id="class_id" name="class_id" required
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none">
                        @foreach ($classes as $class)
                            <option value="{{ $class->id }}" @selected(old('class_id', $selectedClassId) == $class->id)>
                                {{ $class->name }} @if ($class->academicYear) ({{ $class->academicYear->year_label }}) @endif
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:col-span-2">
                    <label for="student_code" class="block text-xs font-medium text-slate-700 mb-1">NIS / Kode (Opsional)</label>
                    <input id="student_code" name="student_code" type="text" maxlength="50"
                           value="{{ old('student_code') }}" placeholder="Otomatis SW-0001"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none">
                </div>

                <div class="sm:col-span-3">
                    <label for="full_name" class="block text-xs font-medium text-slate-700 mb-1">Nama Lengkap <span class="text-red-600">*</span></label>
                    <input id="full_name" name="full_name" type="text" required maxlength="150"
                           value="{{ old('full_name') }}" placeholder="Nama lengkap siswa"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none">
                </div>

                <div class="sm:col-span-1">
                    <label for="gender" class="block text-xs font-medium text-slate-700 mb-1">L/P</label>
                    <select id="gender" name="gender"
                            class="w-full rounded-lg border border-slate-300 bg-white px-2 py-2 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none">
                        <option value="">-</option>
                        <option value="L" @selected(old('gender') === 'L')>L</option>
                        <option value="P" @selected(old('gender') === 'P')>P</option>
                    </select>
                </div>

                <div class="sm:col-span-1">
                    <label for="status" class="block text-xs font-medium text-slate-700 mb-1">Status</label>
                    <select id="status" name="status" required
                            class="w-full rounded-lg border border-slate-300 bg-white px-2 py-2 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none">
                        <option value="active" @selected(old('status', 'active') === 'active')>Aktif</option>
                        <option value="moved" @selected(old('status') === 'moved')>Pindah</option>
                        <option value="graduated" @selected(old('status') === 'graduated')>Lulus</option>
                    </select>
                </div>

                <div class="sm:col-span-2">
                    <button type="submit"
                            class="w-full rounded-lg bg-primary-container px-4 py-2 text-sm font-semibold text-on-primary rounded-lg shadow-sm hover:bg-primary transition-colors duration-150 cursor-pointer">
                        Tambah Siswa
                    </button>
                </div>
            </form>
        @endif
    </section>

    {{-- Filter & Pencarian --}}
    @if ($classes->count() >= 2)
        <section class="mb-6 rounded-xl border border-surface-container bg-surface-container-low p-4">
            <form method="POST"
                  action="{{ route('students.copy') }}"
                  data-confirm="Salin seluruh siswa aktif dari kelas sumber ke kelas tujuan? Siswa dengan NIS/kode yang sudah ada di kelas tujuan akan dilewati otomatis."
                  class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                @csrf
                <div class="sm:col-span-5">
                    <label for="copy_source_class_id" class="block text-xs font-semibold text-on-surface mb-1">
                        Salin Siswa dari Kelas Sebelumnya (Sumber)
                    </label>
                    <select id="copy_source_class_id" name="source_class_id" required
                            class="w-full rounded-lg border border-outline-variant/60 bg-white px-3 py-2 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none">
                        <option value="">-- Pilih Kelas Sumber --</option>
                        @foreach ($classes as $class)
                            <option value="{{ $class->id }}">
                                {{ $class->name }} @if ($class->academicYear) ({{ $class->academicYear->year_label }} {{ $class->academicYear->semester }}) @endif
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:col-span-5">
                    <label for="copy_target_class_id" class="block text-xs font-semibold text-on-surface mb-1">
                        Ke Kelas Tujuan (Baru / Semester Baru)
                    </label>
                    <select id="copy_target_class_id" name="target_class_id" required
                            class="w-full rounded-lg border border-outline-variant/60 bg-white px-3 py-2 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none">
                        @foreach ($classes as $class)
                            <option value="{{ $class->id }}" @selected((string) $selectedClassId === (string) $class->id)>
                                {{ $class->name }} @if ($class->academicYear) ({{ $class->academicYear->year_label }} {{ $class->academicYear->semester }}) @endif
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:col-span-2">
                    <button type="submit"
                            class="w-full rounded-lg bg-primary-container px-3.5 py-2 text-sm font-semibold text-on-primary rounded-lg shadow-sm hover:bg-primary transition-colors duration-150 cursor-pointer">
                        Salin Siswa
                    </button>
                </div>
            </form>
        </section>
    @endif

    <div class="mb-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <form method="GET" action="{{ route('students.index') }}" class="flex flex-wrap items-center gap-2">
            <select name="class_id" data-autosubmit
                    class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none">
                <option value="all" @selected($selectedClassId === 'all')>Semua Kelas</option>
                @foreach ($classes as $class)
                    <option value="{{ $class->id }}" @selected((string) $selectedClassId === (string) $class->id)>
                        {{ $class->name }}
                    </option>
                @endforeach
            </select>

            <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama atau NIS..."
                   class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none">

            <button type="submit" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-100 cursor-pointer">
                Cari
            </button>
        </form>

        <div class="text-xs text-slate-500">
            Menampilkan {{ $students->count() }} dari {{ $students->total() }} siswa (maks. 40/halaman)
        </div>
    </div>

    {{-- Tabel Siswa --}}
    <section class="rounded-xl border border-outline-variant/40 bg-surface-container-lowest overflow-hidden shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-surface-container border-b border-outline-variant/40 text-[11px] font-semibold uppercase tracking-wider text-on-surface-variant">
                    <tr>
                        <th class="px-4 py-3">Kode / NIS</th>
                        <th class="px-4 py-3">Nama Lengkap</th>
                        <th class="px-4 py-3">Kelas</th>
                        <th class="px-4 py-3">L/P</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($students as $student)
                        @php $badge = $statusLabels[$student->status] ?? $statusLabels['active']; @endphp
                        <tr class="even:bg-surface-container-low/40 hover:bg-surface-container-low transition-colors">
                            <td class="px-4 py-3 font-mono text-xs font-semibold text-slate-800">{{ $student->student_code }}</td>
                            <td class="px-4 py-3 font-medium text-slate-900">{{ $student->full_name }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ $student->classroom?->name ?? '-' }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $student->gender ?: '-' }}</td>
                            <td class="px-4 py-3">
                                <span class="inline-flex rounded-full border px-2 py-0.5 text-xs font-medium {{ $badge['class'] }}">
                                    {{ $badge['label'] }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="inline-flex flex-wrap items-center justify-end gap-2">
                                    <details class="relative inline-block text-left">
                                        <summary class="list-none px-2.5 py-1 rounded border border-slate-300 text-xs font-medium text-slate-700 hover:bg-slate-100 cursor-pointer">
                                            Edit
                                        </summary>
                                        <div class="mt-2 p-3 rounded-lg border border-slate-200 bg-white shadow-sm w-72 text-left">
                                            <form method="POST" action="{{ route('students.update', $student->id) }}" class="space-y-2.5">
                                                @csrf
                                                @method('PUT')
                                                <div>
                                                    <label class="block text-xs font-medium text-slate-700 mb-1">Kelas</label>
                                                    <select name="class_id" required class="w-full rounded border border-slate-300 px-2.5 py-1.5 text-xs bg-white">
                                                        @foreach ($classes as $class)
                                                            <option value="{{ $class->id }}" @selected($student->class_id === $class->id)>{{ $class->name }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-medium text-slate-700 mb-1">Kode / NIS</label>
                                                    <input name="student_code" type="text" required maxlength="50" value="{{ $student->student_code }}"
                                                           class="w-full rounded border border-slate-300 px-2.5 py-1.5 text-xs font-mono">
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-medium text-slate-700 mb-1">Nama Lengkap</label>
                                                    <input name="full_name" type="text" required maxlength="150" value="{{ $student->full_name }}"
                                                           class="w-full rounded border border-slate-300 px-2.5 py-1.5 text-xs">
                                                </div>
                                                <div class="grid grid-cols-2 gap-2">
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-700 mb-1">L/P</label>
                                                        <select name="gender" class="w-full rounded border border-slate-300 px-2.5 py-1.5 text-xs bg-white">
                                                            <option value="" @selected($student->gender === null)>-</option>
                                                            <option value="L" @selected($student->gender === 'L')>L</option>
                                                            <option value="P" @selected($student->gender === 'P')>P</option>
                                                        </select>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-700 mb-1">Status</label>
                                                        <select name="status" required class="w-full rounded border border-slate-300 px-2.5 py-1.5 text-xs bg-white">
                                                            <option value="active" @selected($student->status === 'active')>Aktif</option>
                                                            <option value="moved" @selected($student->status === 'moved')>Pindah</option>
                                                            <option value="graduated" @selected($student->status === 'graduated')>Lulus</option>
                                                        </select>
                                                    </div>
                                                </div>
                                                <button type="submit" class="w-full rounded bg-primary-container px-3 py-1.5 text-xs font-semibold text-on-primary rounded-lg shadow-sm hover:bg-primary transition-colors duration-150 cursor-pointer">
                                                    Simpan Perubahan
                                                </button>
                                            </form>
                                        </div>
                                    </details>

                                    <form method="POST" action="{{ route('students.destroy', $student->id) }}"
                                          data-confirm="Pindahkan siswa {{ $student->full_name }} ke Tong Sampah?">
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
                            <td colspan="6" class="px-4 py-8 text-center text-slate-500">
                                Belum ada data siswa untuk filter ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($students->hasPages())
            <div class="px-4 py-3 border-t border-slate-200">
                {{ $students->links() }}
            </div>
        @endif
    </section>
@endsection
