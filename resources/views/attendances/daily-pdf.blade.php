<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Harian Absensi {{ $dateLabel }}</title>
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
            white-space: nowrap;
        }

        table.money-inner {
            width: 100%;
            border-collapse: collapse;
            margin: 0;
        }

        table.money-inner td {
            border: none;
            padding: 0;
            vertical-align: middle;
            white-space: nowrap;
        }

        table.money-inner td.currency {
            text-align: left;
            width: 22%;
        }

        table.money-inner td.amount {
            text-align: right;
            width: 78%;
        }
    </style>
</head>
<body>
    @forelse ($groups as $group)
        <div class="office-block">
            <p class="heading branch">DAFTAR HADIR SANTRI {{ strtoupper($group['label']) }}</p>
            <p class="heading company">KSPPS BMT SUMUR CINDE BAROKAH</p>
            <p class="heading period">{{ $dateLabelUpper }}@if ($holidayLabel) ({{ $holidayLabel }})@endif</p>

            <table class="recap">
                <thead>
                    <tr>
                        <th style="width: 5%;">No.</th>
                        <th style="width: 22%;">NAMA SANTRI</th>
                        <th style="width: 12%;">JAM ABSEN</th>
                        <th style="width: 11%;">STATUS</th>
                        <th style="width: 20%;">LOKASI</th>
                        @if ($group['givesAllowance'])
                            <th style="width: 14%;">UANG KEHADIRAN</th>
                            <th style="width: 16%;">KETERANGAN</th>
                        @else
                            <th style="width: 30%;">KETERANGAN</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @foreach ($group['rows'] as $row)
                        <tr>
                            <td class="center">{{ $row['no'] }}</td>
                            <td class="name">{{ $row['name'] }}</td>
                            <td class="center">{{ $row['times'] }}</td>
                            <td class="center">{{ $row['status'] }}</td>
                            <td class="note">{{ $row['location'] }}</td>
                            @if ($group['givesAllowance'])
                                <td class="money">
                                    <table class="money-inner">
                                        <tr>
                                            <td class="currency">Rp</td>
                                            <td class="amount">{{ number_format($row['allowance'], 2, ',', '.') }}</td>
                                        </tr>
                                    </table>
                                </td>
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
</body>
</html>
