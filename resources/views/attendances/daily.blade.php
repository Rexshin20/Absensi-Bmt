@extends('layouts.app')

@section('title', 'Laporan Harian')

@push('styles')
    <style>
        .daily-filter { display: flex; align-items: flex-end; flex-wrap: wrap; gap: 0.625rem; margin-top: 1rem; }
        .daily-filter-field { display: flex; flex-direction: column; gap: 0.375rem; }
        .daily-filter-label { color: var(--text-secondary); font-size: 0.75rem; font-weight: 500; letter-spacing: 0.3px; }
        .daily-filter .input { min-height: 2.75rem; padding: 0.5rem 0.75rem; border-color: var(--divider); border-radius: 8px; background-color: var(--bg-paper); font-size: 0.875rem; }
        .daily-filter .input:hover { border-color: var(--primary-main); }
        .daily-filter .input:focus { border-color: var(--primary-main); box-shadow: 0 0 0 3px rgba(8, 127, 75, 0.12); }
        .daily-filter-date { width: 12rem; }
        .daily-filter-location { min-width: 13rem; }
        .daily-actions { display: flex; flex-wrap: wrap; gap: 0.5rem; }
        .daily-summary { display: grid; grid-template-columns: repeat(auto-fit, minmax(10rem, 1fr)); gap: 0.75rem; margin-bottom: 1rem; }
        .daily-summary-card { padding: 0.875rem 1rem; border: 1px solid var(--divider); border-radius: var(--radius); background: var(--bg-paper); }
        .daily-summary-value { display: block; color: var(--text-primary); font-size: 1.5rem; font-weight: 600; line-height: 1.2; font-variant-numeric: tabular-nums; }
        .daily-summary-label { color: var(--text-secondary); font-size: 0.75rem; }
        .daily-office { color: var(--text-primary); font-size: 0.9375rem; font-weight: 600; text-align: center; margin: 1.25rem 0 0.5rem; }
        .daily-office:first-child { margin-top: 0; }
        .daily-table { min-width: 900px; }
        .daily-table thead th { text-align: center; vertical-align: middle; }
        .daily-table thead th.daily-name { text-align: left; }
        .daily-table td { vertical-align: middle; }
        .daily-table td.daily-number, .daily-table td.daily-center { text-align: center; font-variant-numeric: tabular-nums; }
        .daily-table td.daily-name { font-weight: 500; }
        .daily-table td.daily-location, .daily-table td.daily-note { color: var(--text-secondary); font-size: 0.8125rem; }
    </style>
@endpush

@section('content')
    <div class="grid">
        <div class="grid-item col-12">
            <div class="d-flex align-center justify-between flex-wrap gap-3">
                <div>
                    <h5 class="mb-1">Laporan Harian</h5>
                    <p class="text-body2 mb-0">Kehadiran karyawan pada satu tanggal beserta keterangan tidak masuk.</p>
                </div>
                <div class="daily-actions">
                    <a href="{{ route('attendances.daily.export', ['format' => 'pdf', 'date' => $date, 'location_id' => $locationId]) }}"
                       class="btn btn-outlined btn-sm" title="Unduh PDF">
                        <x-icon name="FilePdfBox" size="18" class="mr-1" /> PDF
                    </a>
                    <a href="{{ route('attendances.daily.export', ['format' => 'xlsx', 'date' => $date, 'location_id' => $locationId]) }}"
                       class="btn btn-outlined btn-sm" title="Unduh Excel">
                        <x-icon name="FileExcelOutline" size="18" class="mr-1" /> Excel
                    </a>
                    <a href="{{ route('attendances.daily.export', ['format' => 'csv', 'date' => $date, 'location_id' => $locationId]) }}"
                       class="btn btn-outlined btn-sm" title="Unduh CSV">
                        <x-icon name="FileDelimitedOutline" size="18" class="mr-1" /> CSV
                    </a>
                </div>
            </div>

            <form method="GET" action="{{ route('attendances.daily') }}" class="daily-filter">
                <label class="daily-filter-field" for="date">
                    <span class="daily-filter-label">Tanggal</span>
                    <input type="date" name="date" id="date" value="{{ $date }}"
                           class="input daily-filter-date">
                </label>
                <label class="daily-filter-field" for="location_id">
                    <span class="daily-filter-label">Lokasi kantor</span>
                    <select name="location_id" id="location_id" class="input daily-filter-location">
                        <option value="">Semua lokasi kantor</option>
                        @foreach ($officeLocations as $officeLocation)
                            <option value="{{ $officeLocation->id }}" @selected((string) $locationId === (string) $officeLocation->id)>
                                {{ $officeLocation->name }}
                            </option>
                        @endforeach
                    </select>
                </label>
                <noscript><button type="submit" class="btn btn-outlined btn-sm">Lihat</button></noscript>
            </form>
        </div>

        <div class="grid-item col-12">
            <div class="daily-summary">
                <div class="daily-summary-card">
                    <span class="daily-summary-value">{{ number_format($summary['present'], 0, ',', '.') }}</span>
                    <span class="daily-summary-label">Hadir</span>
                </div>
                <div class="daily-summary-card">
                    <span class="daily-summary-value">{{ number_format($summary['late'], 0, ',', '.') }}</span>
                    <span class="daily-summary-label">Terlambat</span>
                </div>
                <div class="daily-summary-card">
                    <span class="daily-summary-value">{{ number_format($summary['absent'], 0, ',', '.') }}</span>
                    <span class="daily-summary-label">Belum absen</span>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <div>
                        <div class="card-header-title" style="font-size: 1.25rem;">
                            Laporan Harian — {{ $dateLabel }}
                        </div>
                        <p class="card-header-subheader">
                            {{ $officeLabel }}{{ $holidayLabel ? ' · '.$holidayLabel : '' }}
                        </p>
                    </div>
                </div>
                <div class="card-body">
                    @forelse ($groups as $group)
                        <div class="daily-office">{{ $group['label'] }}</div>
                        <div style="overflow-x: auto;">
                            <table class="table daily-table" aria-label="laporan harian {{ $group['label'] }}">
                                <thead>
                                    <tr>
                                        <th style="width: 3.5rem;">No.</th>
                                        <th class="daily-name">Nama Santri</th>
                                        <th>Jam Absen</th>
                                        <th>Status</th>
                                        <th class="daily-name">Lokasi</th>
                                        @if ($group['givesAllowance'])
                                            <th>Uang Kehadiran</th>
                                        @endif
                                        <th class="daily-name">Keterangan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($group['rows'] as $row)
                                        @php
                                            $statusClass = match ($row['status_key']) {
                                                'present' => 'chip-success',
                                                'late' => 'chip-error',
                                                'off' => 'chip-secondary',
                                                default => '',
                                            };
                                        @endphp
                                        <tr>
                                            <td class="daily-number">{{ $row['no'] }}</td>
                                            <td class="daily-name">{{ $row['name'] }}</td>
                                            <td class="daily-center">{{ $row['times'] }}</td>
                                            <td class="daily-center">
                                                <span class="chip chip-sm {{ $statusClass }}">{{ $row['status'] }}</span>
                                            </td>
                                            <td class="daily-location">{{ $row['location'] }}</td>
                                            @if ($group['givesAllowance'])
                                                <td class="daily-center">{{ number_format($row['allowance'], 0, ',', '.') }}</td>
                                            @endif
                                            <td class="daily-note">{{ $row['note'] }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @empty
                        <p class="text-body2 mb-0">
                            Belum ada karyawan aktif{{ $locationId ? ' di lokasi ini' : '' }}.
                        </p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            var dateInput = document.getElementById('date');
            var locationSelect = document.getElementById('location_id');

            dateInput.addEventListener('change', function () {
                if (dateInput.value) dateInput.closest('form').submit();
            });

            locationSelect.addEventListener('change', function () {
                this.form.submit();
            });
        })();
    </script>
@endpush
