<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cetak Rekap Nilai — {{ $classroom->name }} {{ $subject->name }}</title>
    @vite(['resources/js/app.js'])
    <style>
        @page {
            size: {{ $paper === 'F4' ? '215mm 330mm' : 'A4' }} portrait;
            margin: 12mm 14mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Arial, Helvetica, sans-serif;
            color: #0f172a;
            background-color: #f1f5f9;
            margin: 0;
            padding: 16px;
            font-size: 11px;
            line-height: 1.4;
        }

        .toolbar {
            max-width: {{ $paper === 'F4' ? '215mm' : '210mm' }};
            margin: 0 auto 14px auto;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: 10px 14px;
        }

        .btn {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #1e293b;
        }

        .btn-primary {
            background: #1d4ed8;
            border-color: #1d4ed8;
            color: #ffffff;
        }

        .sheet {
            max-width: {{ $paper === 'F4' ? '215mm' : '210mm' }};
            margin: 0 auto;
            background: #ffffff;
            padding: 14mm 14mm;
            border: 1px solid #cbd5e1;
        }

        .header-kop {
            text-align: center;
            border-bottom: 2px solid #0f172a;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }

        .header-kop h1 {
            margin: 0;
            font-size: 15px;
            letter-spacing: 0.4px;
            text-transform: uppercase;
        }

        .header-kop h2 {
            margin: 2px 0 0 0;
            font-size: 13px;
            font-weight: 700;
            text-transform: uppercase;
        }

        .meta-grid {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
            font-size: 11px;
        }

        .meta-grid td {
            padding: 2px 4px;
            vertical-align: top;
        }

        .meta-label {
            width: 18%;
            font-weight: 600;
        }

        .meta-val {
            width: 32%;
        }

        table.grade-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
            font-size: 10.5px;
        }

        table.grade-table th,
        table.grade-table td {
            border: 1px solid #334155;
            padding: 4px 6px;
        }

        table.grade-table thead {
            display: table-header-group;
        }

        table.grade-table th {
            background-color: #e2e8f0;
            font-weight: 700;
            text-align: center;
        }

        table.grade-table tr {
            page-break-inside: avoid;
            break-inside: avoid;
        }

        .text-center {
            text-align: center;
        }

        .font-mono {
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
        }

        .stats-box {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            border: 1px solid #334155;
            padding: 8px 10px;
            margin-bottom: 20px;
            font-size: 10.5px;
            page-break-inside: avoid;
            break-inside: avoid;
        }

        .signature-grid {
            width: 100%;
            border-collapse: collapse;
            margin-top: 16px;
            page-break-inside: avoid;
            break-inside: avoid;
            font-size: 11px;
        }

        .signature-grid td {
            width: 50%;
            vertical-align: top;
            padding: 0 12px;
        }

        .signature-space {
            height: 54px;
        }

        .signature-name {
            font-weight: 700;
            text-decoration: underline;
        }

        @media print {
            body {
                background: #ffffff;
                padding: 0;
            }

            .no-print {
                display: none !important;
            }

            .sheet {
                max-width: 100%;
                border: none;
                padding: 0;
                margin: 0;
            }
        }
    </style>
</head>
<body data-auth="true">
    @php
        $decimals = $subject->rounding_mode === 'nearest_int' ? 0 : ($subject->rounding_mode === 'decimal_1' ? 1 : 2);
    @endphp

    <div class="toolbar no-print">
        <div>
            <strong>Mode Cetak ({{ $paper }})</strong> &mdash; {{ $classroom->name }} / {{ $subject->name }}
        </div>
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <a href="{{ route('reports.print', ['class_id' => $classroom->id, 'subject_id' => $subject->id, 'paper' => 'A4']) }}"
               class="btn {{ $paper === 'A4' ? 'btn-primary' : '' }}">Kertas A4</a>
            <a href="{{ route('reports.print', ['class_id' => $classroom->id, 'subject_id' => $subject->id, 'paper' => 'F4']) }}"
               class="btn {{ $paper === 'F4' ? 'btn-primary' : '' }}">Kertas F4</a>
            <button type="button" data-print-page class="btn btn-primary">Cetak / Simpan PDF</button>
            <a href="{{ route('reports.index', ['class_id' => $classroom->id, 'subject_id' => $subject->id]) }}" class="btn">Kembali</a>
        </div>
    </div>

    <div class="sheet">
        <div class="header-kop">
            <h1>LAPORAN REKAP NILAI SISWA</h1>
            <h2>{{ $user->school_name ?: 'SEKOLAH BELUM DIATUR' }}</h2>
        </div>

        <table class="meta-grid">
            <tr>
                <td class="meta-label">Tahun Ajaran</td>
                <td class="meta-val">: {{ $academicYear ? $academicYear->year_label.' ('.$academicYear->semester.')' : '-' }}</td>
                <td class="meta-label">Mata Pelajaran</td>
                <td class="meta-val">: {{ $subject->name }}</td>
            </tr>
            <tr>
                <td class="meta-label">Kelas / Rombel</td>
                <td class="meta-val">: {{ $classroom->name }}</td>
                <td class="meta-label">KKM</td>
                <td class="meta-val">: {{ number_format((float) $subject->kkm, 2) }}</td>
            </tr>
            <tr>
                <td class="meta-label">Guru Pengampu</td>
                <td class="meta-val">: {{ $user->name }}</td>
                <td class="meta-label">Tanggal Cetak</td>
                <td class="meta-val">: {{ now()->format('d/m/Y') }}</td>
            </tr>
        </table>

        <table class="grade-table">
            <thead>
                <tr>
                    <th style="width:28px;">No</th>
                    <th style="width:76px;">NIS</th>
                    <th>Nama Siswa</th>
                    <th style="width:30px;">L/P</th>
                    @foreach ($components as $comp)
                        <th>{{ $comp->name }}<br>({{ rtrim(rtrim(number_format((float) $comp->weight_percentage, 2, '.', ''), '0'), '.') }}%)</th>
                    @endforeach
                    @if (! empty($hasRemedialData))
                        <th style="width:46px;">Murni</th>
                        <th style="width:48px;">Remedial</th>
                    @endif
                    <th style="width:58px;">Nilai Akhir</th>
                    <th style="width:82px;">Status</th>
                    @if (! empty($topicSummary))
                        <th style="width:180px;">Deskripsi Rapor</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse ($students as $index => $student)
                    @php
                        $summary = $summariesMap[$student->id] ?? ['original_score' => null, 'remedial_score' => null, 'final_score' => null, 'status' => 'BELUM_LENGKAP', 'is_remedial_passed' => false];
                        $descItem = $descriptionsMap[$student->id] ?? ['description' => ''];
                    @endphp
                    <tr>
                        <td class="text-center">{{ $index + 1 }}</td>
                        <td class="font-mono text-center">{{ $student->student_code }}</td>
                        <td>{{ $student->full_name }}</td>
                        <td class="text-center">{{ $student->gender ?: '-' }}</td>
                        @foreach ($components as $comp)
                            @php $val = $scoreMatrix[$student->id][$comp->id] ?? null; @endphp
                            <td class="text-center font-mono">
                                {{ $val !== null ? rtrim(rtrim(number_format($val, 2, '.', ''), '0'), '.') : '-' }}
                            </td>
                        @endforeach
                        @if (! empty($hasRemedialData))
                            <td class="text-center font-mono">
                                {{ $summary['original_score'] !== null ? number_format((float) $summary['original_score'], $decimals) : '-' }}
                            </td>
                            <td class="text-center font-mono">
                                {{ $summary['remedial_score'] !== null ? number_format((float) $summary['remedial_score'], $decimals) : '-' }}
                            </td>
                        @endif
                        <td class="text-center font-mono" style="font-weight:700;">
                            {{ $summary['final_score'] !== null ? number_format((float) $summary['final_score'], $decimals) : '-' }}
                        </td>
                        <td class="text-center" style="font-weight:600;">
                            {{ ! empty($summary['is_remedial_passed']) ? 'TUNTAS (REMEDIAL)' : str_replace('_', ' ', $summary['status']) }}
                        </td>
                        @if (! empty($topicSummary))
                            <td style="font-size:9.5px;">{{ $descItem['description'] !== '' ? $descItem['description'] : '-' }}</td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $components->count() + 6 + (! empty($hasRemedialData) ? 2 : 0) + (! empty($topicSummary) ? 1 : 0) }}" class="text-center">Tidak ada data siswa.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div class="stats-box">
            <div><strong>Rata-rata:</strong> {{ $stats['average'] !== null ? number_format($stats['average'], 2) : '-' }}</div>
            <div><strong>Tertinggi:</strong> {{ $stats['highest'] !== null ? number_format($stats['highest'], 2) : '-' }}</div>
            <div><strong>Terendah:</strong> {{ $stats['lowest'] !== null ? number_format($stats['lowest'], 2) : '-' }}</div>
            <div><strong>Tuntas:</strong> {{ $stats['tuntas_count'] }} siswa</div>
            <div><strong>Remedial:</strong> {{ $stats['remedial_count'] }} siswa</div>
            <div><strong>Ketuntasan:</strong> {{ number_format($stats['tuntas_percentage'], 1) }}%</div>
        </div>

        <table class="signature-grid">
            <tr>
                <td>
                    <div>Mengetahui,</div>
                    <div>Kepala Sekolah</div>
                    <div class="signature-space"></div>
                    <div class="signature-name">{{ $user->principal_name ?: '(Nama Kepala Sekolah)' }}</div>
                    <div>NIP. {{ $user->principal_nip ?: '-' }}</div>
                </td>
                <td>
                    <div>&nbsp;</div>
                    <div>Guru Mata Pelajaran</div>
                    <div class="signature-space"></div>
                    <div class="signature-name">{{ $user->name }}</div>
                    <div>NIP. {{ $user->nip_nuptk ?: '-' }}</div>
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
