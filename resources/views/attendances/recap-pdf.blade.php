<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rekap Absensi {{ $periodLabel }}</title>
    <style>
        @page { margin: 12mm 10mm; }

        body {
            font-family: "Times New Roman", times, serif;
            font-size: 9.5pt;
            color: #000000;
            margin: 0;
        }

        .office-block {
            margin: 0 0 14px;
            page-break-inside: avoid;
        }

        .office-block:first-child {
            margin-top: 0;
        }

        .heading {
            text-align: center;
            font-weight: bold;
            text-transform: uppercase;
            margin: 0 0 2px;
        }

        .heading.branch {
            font-size: 11pt;
        }

        .heading.company,
        .heading.period {
            font-size: 10pt;
        }

        .heading.period {
            text-transform: none;
            margin-bottom: 6px;
        }

        table.recap {
            width: 100%;
            max-width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            background: #ffffff;
        }

        table.recap th,
        table.recap td {
            border: 1px solid #000000;
            padding: 3px 4px;
            vertical-align: middle;
            box-sizing: border-box;
        }

        table.recap tbody td {
            overflow-wrap: anywhere;
            word-wrap: break-word;
        }

        thead {
            display: table-header-group;
        }

        table.recap thead th {
            background: #92d050;
            color: #000000;
            font-weight: bold;
            text-align: center;
            vertical-align: middle;
        }

        table.recap tbody tr {
            page-break-inside: avoid;
        }

        td.center {
            text-align: center;
        }

        td.name {
            font-weight: bold;
        }

        td.note {
            font-size: 8.5pt;
        }

        td.money {
            text-align: left;
            white-space: nowrap;
        }

        td.money .amount {
            float: right;
        }

        .footer {
            margin-top: 10px;
            font-size: 8.5pt;
            color: #444444;
            text-align: right;
        }
    </style>
</head>
<body>
    @forelse ($groups as $group)
        <div class="office-block">
            <p class="heading branch">DAFTAR HADIR SANTRI {{ strtoupper($group['label']) }}</p>
            <p class="heading company">KSPPS BMT SUMUR CINDE BAROKAH</p>
            <p class="heading period">{{ $endDateLabel }} ({{ $group['workDays'] }} Hari)</p>

            <table class="recap">
                <thead>
                    <tr>
                        <th rowspan="2" style="width: 5%;">No.</th>
                        <th rowspan="2" style="width: 22%;">NAMA SANTRI</th>
                        <th colspan="2">MASUK</th>
                        <th rowspan="2" style="width: 12%;">TIDAK MASUK</th>
                        @if ($group['givesAllowance'])
                            <th rowspan="2" style="width: 15%;">UANG KEHADIRAN</th>
                        @endif
                        <th rowspan="2" style="width: {{ $group['givesAllowance'] ? 22 : 37 }}%;">KETERANGAN</th>
                    </tr>
                    <tr>
                        <th style="width: 12%;">TEPAT WAKTU</th>
                        <th style="width: 12%;">TERLAMBAT</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($group['rows'] as $row)
                        <tr>
                            <td class="center">{{ $row['no'] }}</td>
                            <td class="name">{{ $row['name'] }}</td>
                            <td class="center">{{ $row['present'] }}</td>
                            <td class="center">{{ $row['late'] }}</td>
                            <td class="center">{{ $row['absent'] }}</td>
                            @if ($group['givesAllowance'])
                                <td class="money">Rp <span class="amount">{{ number_format($row['uang_perhari'], 2, ',', '.') }}</span></td>
                            @endif
                            <td class="note">{{ $row['note'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @empty
        <p class="heading">Belum ada karyawan aktif.</p>
    @endforelse

    <div class="footer">Dicetak {{ $generatedAt }} WIB · BMT Cinde Barokah</div>
</body>
</html>
