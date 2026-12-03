<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Bukti Absensi {{ $periodLabel }}</title>
    <style>
        @page { margin: 12mm 10mm; }

        body {
            font-family: "Times New Roman", times, serif;
            font-size: 10px;
            color: #1f2937;
            margin: 0;
        }

        h1 {
            font-size: 15px;
            text-align: center;
            margin: 0 0 2px;
            letter-spacing: 0.5px;
        }

        .subtitle {
            text-align: center;
            font-size: 11px;
            color: #4b5563;
            margin: 0 0 2px;
        }

        .meta {
            text-align: center;
            font-size: 9px;
            color: #6b7280;
            margin: 0 0 10px;
        }

        .summary {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }

        .summary td {
            border: 1px solid #7ac143;
            padding: 5px 6px;
            text-align: center;
            background: #f0fdf4;
        }

        .summary strong {
            display: block;
            font-size: 13px;
            color: #166534;
        }

        .office-block {
            margin: 0 0 14px;
        }

        .office-heading {
            padding: 6px 8px;
            margin: 0 0 8px;
            border: 1px solid #374151;
            background: transparent;
            font-size: 11px;
            font-weight: bold;
            text-align: center;
            text-transform: uppercase;
            page-break-after: avoid;
        }

        .office-summary {
            font-size: 8px;
            font-weight: normal;
            text-transform: none;
            color: #374151;
        }

        .employee {
            margin: 0 0 12px;
            page-break-inside: avoid;
        }

        .employee-head {
            padding: 6px 8px;
            border: 1px solid #374151;
            background: #7ac143;
            text-align: left;
            font-weight: normal;
        }

        .employee-name {
            font-size: 11px;
            font-weight: bold;
        }

        .employee-meta {
            font-size: 8.5px;
            color: #4b5563;
            margin-top: 2px;
        }

        table.gallery {
            width: 100%;
            max-width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        table.gallery > tbody > tr > td {
            width: 20%;
            padding: 6px;
            box-sizing: border-box;
            overflow-wrap: anywhere;
            word-wrap: break-word;
            vertical-align: top;
            border: 1px solid #9ca3af;
        }

        .photo-card {
            page-break-inside: avoid;
        }

        .photo {
            width: 100%;
            max-width: 100%;
            height: 140px;
            box-sizing: border-box;
            display: block;
            border: 1px solid #9ca3af;
        }

        .no-photo {
            display: block;
            width: 100%;
            max-width: 100%;
            height: 140px;
            box-sizing: border-box;
            line-height: 140px;
            border: 1px dashed #9ca3af;
            color: #9ca3af;
            text-align: center;
            font-size: 8px;
        }

        .photo-date {
            font-weight: bold;
            color: #111827;
            margin-top: 4px;
            font-size: 8px;
        }

        .photo-meta {
            color: #4b5563;
            font-size: 7px;
            margin-top: 1px;
            overflow-wrap: anywhere;
            word-wrap: break-word;
        }

        .photo-meta .late {
            color: #b91c1c;
            font-weight: bold;
        }

        .footer {
            margin-top: 10px;
            font-size: 8.5px;
            color: #6b7280;
            text-align: right;
        }
    </style>
</head>
<body>
    <h1>LAPORAN BUKTI ABSENSI BULANAN</h1>
    <p class="subtitle">{{ $periodLabel }}{{ $cutoffLabel ? ' ('.$cutoffLabel.')' : '' }}</p>
    <p class="meta">{{ $officeLabel }} · Foto diambil langsung saat absen masuk</p>

    @forelse ($officeGroups as $officeGroup)
        <div class="office-block">
            <div class="office-heading">
                {{ strtoupper($officeGroup['label']) }}
                <span class="office-summary">
                    — {{ $officeGroup['summary']['records'] }} absensi ·
                    {{ $officeGroup['summary']['present'] }} hadir,
                    {{ $officeGroup['summary']['late'] }} terlambat ·
                    {{ $officeGroup['summary']['with_photo'] }}/{{ $officeGroup['summary']['records'] }} foto
                </span>
            </div>

            @foreach ($officeGroup['members'] as $group)
                <table class="gallery employee">
                    <thead>
                        <tr>
                            <th colspan="5" class="employee-head">
                                <div class="employee-name">{{ $group['name'] }}</div>
                                <div class="employee-meta">
                                    @if ($group['division'])
                                        {{ $group['division'] }} ·
                                    @endif
                                    {{ $group['office'] }}
                                    · {{ $group['present'] }} hadir, {{ $group['late'] }} terlambat,
                                    {{ $group['with_photo'] }}/{{ count($group['records']) }} foto tersedia
                                </div>
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach (array_chunk($group['records'], 5) as $chunk)
                            <tr>
                                @foreach ($chunk as $record)
                                    <td>
                                        <div class="photo-card">
                                            @if ($record['photo_data'])
                                                <img src="{{ $record['photo_data'] }}" class="photo" alt="Foto absensi {{ $group['name'] }} {{ $record['date_label'] }}">
                                            @else
                                                <span class="no-photo">Foto tidak tersedia</span>
                                            @endif

                                            <div class="photo-date">{{ $record['date_label'] }}</div>
                                            <div class="photo-meta">
                                                {{ $record['time'] }} WIB ·
                                                <span class="{{ $record['status_key'] === 'late' ? 'late' : '' }}">{{ $record['status'] }}</span>
                                            </div>
                                            <div class="photo-meta">{{ $record['location'] }} · {{ $record['distance'] }} m · {{ $record['type'] }} · {{ $record['source'] }}</div>
                                        </div>
                                    </td>
                                @endforeach

                                @for ($i = count($chunk); $i < 5; $i++)
                                    <td>&nbsp;</td>
                                @endfor
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endforeach
        </div>
    @empty
        <p class="meta">Belum ada data absensi pada periode ini.</p>
    @endforelse

    <div class="footer">Dicetak {{ $generatedAt }} WIB · BMT Cinde Barokah</div>
</body>
</html>
