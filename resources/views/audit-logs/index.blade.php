@extends('layouts.app')

@section('title', 'Riwayat Aktivitas (Audit Log)')

@section('content')
    <div class="mb-6">
        <h1 class="text-xl font-bold text-slate-900">Riwayat Aktivitas (Audit Log)</h1>
        <p class="text-sm text-slate-600 mt-0.5">Catatan kronologis seluruh perubahan nilai, import/export, backup/restore, serta penghapusan dan pemulihan data akun Anda.</p>
    </div>

    {{-- Filter & Pencarian --}}
    <section class="mb-5 rounded-xl border border-sky-100 bg-white p-4 shadow-xs">
        <form method="GET" action="{{ route('audit-logs.index') }}" class="flex flex-wrap items-center gap-3">
            <select name="action" data-autosubmit
                    class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm focus:border-sky-500 focus:ring-2 focus:ring-sky-200 focus:outline-none">
                <option value="">Semua Jenis Aktivitas</option>
                @foreach ($availableActions as $act)
                    <option value="{{ $act }}" @selected($actionFilter === $act)>{{ $act }}</option>
                @endforeach
            </select>

            <input type="text" name="q" value="{{ $search }}" placeholder="Cari deskripsi aktivitas..."
                   class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm focus:border-sky-500 focus:ring-2 focus:ring-sky-200 focus:outline-none">

            <button type="submit" class="rounded-lg border border-slate-300 bg-slate-50 px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-100 cursor-pointer">
                Filter
            </button>

            @if ($actionFilter !== '' || $search !== '')
                <a href="{{ route('audit-logs.index') }}" class="text-xs font-medium text-sky-700 hover:underline">Reset</a>
            @endif
        </form>
    </section>

    <section class="rounded-xl border border-sky-100 bg-white overflow-hidden shadow-xs">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-sky-100/80 border-b border-sky-200 text-xs font-bold uppercase text-sky-900">
                    <tr>
                        <th class="px-4 py-3 w-40">Waktu</th>
                        <th class="px-4 py-3 w-44">Aksi</th>
                        <th class="px-4 py-3 w-28">Entitas</th>
                        <th class="px-4 py-3">Ringkasan Aktivitas</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($logs as $log)
                        @php
                            $badgeClass = 'bg-slate-100 text-slate-700';
                            if (str_contains($log->action, 'SCORE') || str_contains($log->action, 'COMPONENT')) {
                                $badgeClass = 'bg-sky-50 text-sky-700';
                            } elseif (str_contains($log->action, 'EXPORT') || str_contains($log->action, 'PRINT') || str_contains($log->action, 'IMPORT')) {
                                $badgeClass = 'bg-blue-50 text-blue-700';
                            } elseif (str_contains($log->action, 'DELETE')) {
                                $badgeClass = 'bg-red-50 text-red-700';
                            } elseif (str_contains($log->action, 'RESTORE') || str_contains($log->action, 'BACKUP')) {
                                $badgeClass = 'bg-emerald-50 text-emerald-700';
                            }
                        @endphp
                        <tr class="even:bg-sky-50/35 hover:bg-sky-50/80 transition-colors duration-100">
                            <td class="px-4 py-2.5 font-mono text-xs text-slate-500 whitespace-nowrap">
                                {{ $log->created_at?->format('d/m/Y H:i:s') }}
                            </td>
                            <td class="px-4 py-2.5">
                                <span class="inline-block rounded px-2 py-0.5 text-[11px] font-semibold {{ $badgeClass }}">
                                    {{ $log->action }}
                                </span>
                            </td>
                            <td class="px-4 py-2.5 text-xs text-slate-600">{{ $log->entity_type }}</td>
                            <td class="px-4 py-2.5 text-slate-800">{{ $log->summary_text }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-8 text-center text-slate-500">
                                Belum ada catatan aktivitas yang sesuai filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($logs->hasPages())
            <div class="px-4 py-3 border-t border-slate-200">
                {{ $logs->links() }}
            </div>
        @endif
    </section>
@endsection
