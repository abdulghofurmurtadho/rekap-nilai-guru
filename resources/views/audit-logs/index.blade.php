@extends('layouts.app')

@section('title', 'Riwayat Aktivitas')

@section('content')
    <div class="mb-6">
        <h1 class="text-xl font-bold text-slate-900">Riwayat Aktivitas</h1>
        <p class="text-sm text-slate-600 mt-0.5">Catatan kronologis seluruh perubahan nilai, impor/ekspor, cadangan/pemulihan, serta penghapusan dan pemulihan data akun Anda.</p>
    </div>

    {{-- Filter & Pencarian --}}
    <section class="mb-5 rounded-xl border border-outline-variant/40 bg-surface-container-lowest p-4 shadow-sm">
        <form method="GET" action="{{ route('audit-logs.index') }}" class="flex flex-wrap items-center gap-3">
            <select name="action" data-autosubmit
                    class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none">
                <option value="">Semua Jenis Aktivitas</option>
                @foreach ($availableActions as $act)
                    <option value="{{ $act }}" @selected($actionFilter === $act)>{{ \App\Models\AuditLog::actionLabelFor($act) }}</option>
                @endforeach
            </select>

            <input type="text" name="q" value="{{ $search }}" placeholder="Cari deskripsi aktivitas..."
                   class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none">

            <button type="submit" class="rounded-lg border border-slate-300 bg-slate-50 px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-100 cursor-pointer">
                Filter
            </button>

            @if ($actionFilter !== '' || $search !== '')
                <a href="{{ route('audit-logs.index') }}" class="text-xs font-medium text-primary hover:underline">Reset</a>
            @endif
        </form>
    </section>

    <section class="rounded-xl border border-outline-variant/40 bg-surface-container-lowest overflow-hidden shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-surface-container border-b border-outline-variant/40 text-[11px] font-semibold uppercase tracking-wider text-on-surface-variant">
                    <tr>
                        <th class="px-4 py-3 w-40">Waktu</th>
                        <th class="px-4 py-3 w-48">Aktivitas</th>
                        <th class="px-4 py-3 w-36">Bagian</th>
                        <th class="px-4 py-3">Ringkasan Aktivitas</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($logs as $log)
                        @php
                            $badgeClass = 'bg-slate-100 text-slate-700';
                            if (str_contains($log->action, 'SCORE') || str_contains($log->action, 'COMPONENT') || str_contains($log->action, 'REMEDIAL')) {
                                $badgeClass = 'bg-surface-container text-primary';
                            } elseif (str_contains($log->action, 'EXPORT') || str_contains($log->action, 'PRINT') || str_contains($log->action, 'IMPORT')) {
                                $badgeClass = 'bg-blue-50 text-blue-700';
                            } elseif (str_contains($log->action, 'DELETE')) {
                                $badgeClass = 'bg-red-50 text-red-700';
                            } elseif (str_contains($log->action, 'RESTORE') || str_contains($log->action, 'BACKUP') || str_contains($log->action, 'LOGIN')) {
                                $badgeClass = 'bg-emerald-50 text-emerald-700';
                            }
                        @endphp
                        <tr class="even:bg-surface-container-low/40 hover:bg-surface-container-low transition-colors">
                            <td class="px-4 py-2.5 font-mono text-xs text-slate-500 whitespace-nowrap">
                                {{ $log->created_at?->format('d/m/Y H:i:s') }}
                            </td>
                            <td class="px-4 py-2.5">
                                <span class="inline-block rounded-full px-2.5 py-0.5 text-[11px] font-semibold whitespace-nowrap {{ $badgeClass }}">
                                    {{ $log->actionLabel() }}
                                </span>
                            </td>
                            <td class="px-4 py-2.5 text-xs text-slate-600 whitespace-nowrap">{{ $log->entityLabel() }}</td>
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
