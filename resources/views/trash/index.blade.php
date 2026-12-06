@extends('layouts.app')

@section('title', 'Tong Sampah (Arsip)')

@section('content')
    <div class="mb-6">
        <h1 class="text-xl font-bold text-slate-900">Tong Sampah / Arsip Data</h1>
        <p class="text-sm text-slate-600 mt-0.5">Data yang terhapus tidak hilang permanen (Zero Data Loss). Klik <strong>Pulihkan Data</strong> untuk mengembalikannya ke daftar aktif.</p>
    </div>

    @if ($errors->any())
        <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <ul class="list-disc pl-5 space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if (session('status'))
        <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    <div class="space-y-6">
        {{-- Siswa Terhapus --}}
        <section class="rounded-xl border border-outline-variant/40 bg-surface-container-lowest overflow-hidden shadow-sm">
            <div class="px-5 py-3.5 bg-surface-container-low border-b border-surface-container flex items-center justify-between">
                <h2 class="text-sm font-semibold text-slate-900">Siswa Terhapus ({{ $trashedStudents->count() }})</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="border-b border-slate-200 text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-4 py-2.5">Kode / NIS</th>
                            <th class="px-4 py-2.5">Nama Siswa</th>
                            <th class="px-4 py-2.5">Kelas</th>
                            <th class="px-4 py-2.5">Dihapus Pada</th>
                            <th class="px-4 py-2.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($trashedStudents as $student)
                            <tr>
                                <td class="px-4 py-2.5 font-mono text-xs text-slate-700">{{ $student->student_code }}</td>
                                <td class="px-4 py-2.5 font-medium text-slate-900">{{ $student->full_name }}</td>
                                <td class="px-4 py-2.5 text-slate-600">{{ $student->classroom?->name ?? '-' }}</td>
                                <td class="px-4 py-2.5 text-xs text-slate-500">{{ $student->deleted_at?->format('d/m/Y H:i') }}</td>
                                <td class="px-4 py-2.5 text-right">
                                    <form method="POST" action="{{ route('trash.restore', ['type' => 'student', 'id' => $student->id]) }}">
                                        @csrf
                                        <button type="submit" class="px-3 py-1 rounded border border-emerald-300 bg-emerald-50 text-xs font-semibold text-emerald-800 hover:bg-emerald-100 cursor-pointer">
                                            Pulihkan Data
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-5 text-center text-xs text-slate-500">Tidak ada siswa di Tong Sampah.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Kelas Terhapus --}}
        <section class="rounded-xl border border-outline-variant/40 bg-surface-container-lowest overflow-hidden shadow-sm">
            <div class="px-5 py-3.5 bg-surface-container-low border-b border-surface-container">
                <h2 class="text-sm font-semibold text-slate-900">Kelas Terhapus ({{ $trashedClasses->count() }})</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="border-b border-slate-200 text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-4 py-2.5">Nama Kelas</th>
                            <th class="px-4 py-2.5">Tahun Ajaran</th>
                            <th class="px-4 py-2.5">Dihapus Pada</th>
                            <th class="px-4 py-2.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($trashedClasses as $class)
                            <tr>
                                <td class="px-4 py-2.5 font-medium text-slate-900">{{ $class->name }}</td>
                                <td class="px-4 py-2.5 text-slate-600">
                                    {{ $class->academicYear ? $class->academicYear->year_label.' ('.$class->academicYear->semester.')' : '-' }}
                                </td>
                                <td class="px-4 py-2.5 text-xs text-slate-500">{{ $class->deleted_at?->format('d/m/Y H:i') }}</td>
                                <td class="px-4 py-2.5 text-right">
                                    <form method="POST" action="{{ route('trash.restore', ['type' => 'class', 'id' => $class->id]) }}">
                                        @csrf
                                        <button type="submit" class="px-3 py-1 rounded border border-emerald-300 bg-emerald-50 text-xs font-semibold text-emerald-800 hover:bg-emerald-100 cursor-pointer">
                                            Pulihkan Data
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-5 text-center text-xs text-slate-500">Tidak ada kelas di Tong Sampah.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Mata Pelajaran Terhapus --}}
        <section class="rounded-xl border border-outline-variant/40 bg-surface-container-lowest overflow-hidden shadow-sm">
            <div class="px-5 py-3.5 bg-surface-container-low border-b border-surface-container">
                <h2 class="text-sm font-semibold text-slate-900">Mata Pelajaran Terhapus ({{ $trashedSubjects->count() }})</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="border-b border-slate-200 text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-4 py-2.5">Mata Pelajaran</th>
                            <th class="px-4 py-2.5">KKM</th>
                            <th class="px-4 py-2.5">Dihapus Pada</th>
                            <th class="px-4 py-2.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($trashedSubjects as $subject)
                            <tr>
                                <td class="px-4 py-2.5 font-medium text-slate-900">{{ $subject->name }}</td>
                                <td class="px-4 py-2.5 text-slate-600">{{ number_format((float) $subject->kkm, 2) }}</td>
                                <td class="px-4 py-2.5 text-xs text-slate-500">{{ $subject->deleted_at?->format('d/m/Y H:i') }}</td>
                                <td class="px-4 py-2.5 text-right">
                                    <form method="POST" action="{{ route('trash.restore', ['type' => 'subject', 'id' => $subject->id]) }}">
                                        @csrf
                                        <button type="submit" class="px-3 py-1 rounded border border-emerald-300 bg-emerald-50 text-xs font-semibold text-emerald-800 hover:bg-emerald-100 cursor-pointer">
                                            Pulihkan Data
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-5 text-center text-xs text-slate-500">Tidak ada mata pelajaran di Tong Sampah.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Tahun Ajaran Terhapus --}}
        @if ($trashedAcademicYears->isNotEmpty())
            <section class="rounded-xl border border-outline-variant/40 bg-surface-container-lowest overflow-hidden shadow-sm">
                <div class="px-5 py-3.5 bg-surface-container-low border-b border-surface-container">
                    <h2 class="text-sm font-semibold text-slate-900">Tahun Ajaran Terhapus ({{ $trashedAcademicYears->count() }})</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="border-b border-slate-200 text-xs uppercase text-slate-500">
                            <tr>
                                <th class="px-4 py-2.5">Tahun Ajaran</th>
                                <th class="px-4 py-2.5">Semester</th>
                                <th class="px-4 py-2.5">Dihapus Pada</th>
                                <th class="px-4 py-2.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($trashedAcademicYears as $year)
                                <tr>
                                    <td class="px-4 py-2.5 font-medium text-slate-900">{{ $year->year_label }}</td>
                                    <td class="px-4 py-2.5 text-slate-600">{{ $year->semester }}</td>
                                    <td class="px-4 py-2.5 text-xs text-slate-500">{{ $year->deleted_at?->format('d/m/Y H:i') }}</td>
                                    <td class="px-4 py-2.5 text-right">
                                        <form method="POST" action="{{ route('trash.restore', ['type' => 'academic-year', 'id' => $year->id]) }}">
                                            @csrf
                                            <button type="submit" class="px-3 py-1 rounded border border-emerald-300 bg-emerald-50 text-xs font-semibold text-emerald-800 hover:bg-emerald-100 cursor-pointer">
                                                Pulihkan Data
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif
    </div>
@endsection
