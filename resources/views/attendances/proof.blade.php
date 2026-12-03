@extends('layouts.app')

@section('title', 'Laporan Bukti Absensi')

@push('styles')
    <style>
        .proof-filter { display: flex; align-items: flex-end; flex-wrap: wrap; gap: 0.625rem; margin-top: 1rem; }
        .proof-filter-field { display: flex; flex-direction: column; gap: 0.375rem; }
        .proof-filter-label { color: var(--text-secondary); font-size: 0.75rem; font-weight: 500; letter-spacing: 0.3px; }
        .proof-filter .input { min-height: 2.75rem; padding: 0.5rem 0.75rem; border-color: var(--divider); border-radius: 8px; background-color: var(--bg-paper); font-size: 0.875rem; }
        .proof-filter .input:hover { border-color: var(--primary-main); }
        .proof-filter .input:focus { border-color: var(--primary-main); box-shadow: 0 0 0 3px rgba(8, 127, 75, 0.12); }
        .proof-filter-month { width: 12rem; }
        .proof-filter-location { min-width: 13rem; }
        .proof-actions { display: flex; flex-wrap: wrap; gap: 0.5rem; }
        .proof-summary { display: grid; grid-template-columns: repeat(auto-fit, minmax(10rem, 1fr)); gap: 0.75rem; margin-bottom: 1rem; }
        .proof-summary-card { padding: 0.875rem 1rem; border: 1px solid var(--divider); border-radius: var(--radius); background: var(--bg-paper); }
        .proof-summary-value { display: block; color: var(--text-primary); font-size: 1.5rem; font-weight: 600; line-height: 1.2; font-variant-numeric: tabular-nums; }
        .proof-summary-label { color: var(--text-secondary); font-size: 0.75rem; }
        .proof-office { margin-bottom: 1.5rem; }
        .proof-office-head { padding: 0.625rem 0.875rem; margin-bottom: 0.75rem; border: 1px solid var(--divider); border-radius: var(--radius); background: var(--bg-paper); font-weight: 600; text-align: center; }
        .proof-office-summary { margin-left: 0.5rem; color: var(--text-secondary); font-size: 0.8125rem; font-weight: 400; }
        .proof-employee { margin-bottom: 1rem; }
        .proof-employee:last-child { margin-bottom: 0; }
        .proof-employee-head { display: flex; align-items: flex-start; justify-content: space-between; flex-wrap: wrap; gap: 0.75rem; padding: 1rem 1.25rem; border-bottom: 1px solid var(--divider); }
        .proof-employee-name { color: var(--text-primary); font-size: 1.0625rem; font-weight: 600; }
        .proof-employee-meta { color: var(--text-secondary); font-size: 0.8125rem; margin-top: 0.25rem; }
        .proof-chips { display: flex; align-items: center; flex-wrap: wrap; gap: 0.375rem; }
        .proof-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(15rem, 1fr)); gap: 0.875rem; padding: 1rem 1.25rem 1.25rem; }
        .proof-card { display: flex; flex-direction: column; overflow: hidden; border: 1px solid var(--divider); border-radius: var(--radius); background: var(--bg-paper); }
        .proof-photo-link, .proof-photo-empty { position: relative; display: block; aspect-ratio: 4 / 3; background: var(--bg-default); }
        .proof-photo-link img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .proof-photo-link::after { content: 'Lihat foto asli'; position: absolute; right: 0.5rem; bottom: 0.5rem; padding: 0.25rem 0.5rem; border-radius: 999px; background: rgba(17, 24, 39, 0.78); color: #fff; font-size: 0.6875rem; font-weight: 500; opacity: 0; transition: opacity 150ms ease; }
        .proof-photo-link:hover::after, .proof-photo-link:focus-visible::after { opacity: 1; }
        .proof-photo-empty { display: flex; align-items: center; justify-content: center; flex-direction: column; gap: 0.375rem; color: var(--text-secondary); font-size: 0.75rem; }
        .proof-photo-empty .icon { opacity: 0.5; }
        .proof-card-body { display: flex; flex-direction: column; gap: 0.375rem; padding: 0.75rem 0.875rem 0.875rem; }
        .proof-date { color: var(--text-primary); font-size: 0.8125rem; font-weight: 600; }
        .proof-time { color: var(--text-secondary); font-size: 0.75rem; font-variant-numeric: tabular-nums; }
        .proof-meta-line { display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; color: var(--text-secondary); font-size: 0.75rem; }
        .proof-meta-line strong { color: var(--text-primary); font-weight: 500; }
        .proof-coordinates { color: var(--text-secondary); font-size: 0.6875rem; overflow-wrap: anywhere; }
        .proof-note { color: var(--text-secondary); font-size: 0.8125rem; }

        @media (max-width: 600px) {
            .proof-summary { grid-template-columns: 1fr; }
            .proof-grid { grid-template-columns: 1fr; padding: 0.875rem; }
        }
    </style>
@endpush

@section('content')
    <div class="grid">
        <div class="grid-item col-12">
            <div class="d-flex align-center justify-between flex-wrap gap-3">
                <div>
                    <h5 class="mb-1">Laporan Bukti Absensi</h5>
                    <p class="text-body2 mb-0">Rekap satu bulan per santri beserta foto asli setiap hari absen.</p>
                </div>
                <div class="proof-actions">
                    <a href="{{ route('attendances.proof.export', ['month' => $month, 'location_id' => $locationId]) }}"
                       class="btn btn-outlined btn-sm" title="Unduh laporan PDF">
                        <x-icon name="FilePdfBox" size="18" class="mr-1" /> PDF
                    </a>
                </div>
            </div>

            <form method="GET" action="{{ route('attendances.proof') }}" class="proof-filter">
                <label class="proof-filter-field" for="month">
                    <span class="proof-filter-label">Bulan</span>
                    <input type="month" name="month" id="month" value="{{ $month }}" class="input proof-filter-month">
                </label>
                <label class="proof-filter-field" for="location_id">
                    <span class="proof-filter-label">Lokasi kantor</span>
                    <select name="location_id" id="location_id" class="input proof-filter-location">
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
            <div class="proof-summary">
                <div class="proof-summary-card">
                    <span class="proof-summary-value">{{ number_format($summary['without_photo'], 0, ',', '.') }}</span>
                    <span class="proof-summary-label">Tanpa foto</span>
                </div>
                <div class="proof-summary-card">
                    <span class="proof-summary-value">{{ number_format($summary['present'], 0, ',', '.') }}</span>
                    <span class="proof-summary-label">Hadir</span>
                </div>
                <div class="proof-summary-card">
                    <span class="proof-summary-value">{{ number_format($summary['late'], 0, ',', '.') }}</span>
                    <span class="proof-summary-label">Terlambat</span>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <div>
                        <div class="card-header-title" style="font-size: 1.25rem;">
                            Bukti Absensi — {{ $periodLabel }}
                        </div>
                        <p class="card-header-subheader">
                            {{ $officeLabel }}{{ $cutoffLabel ? ' · '.$cutoffLabel : '' }}
                        </p>
                    </div>
                </div>
                <div class="card-body">
                    @forelse ($officeGroups as $officeGroup)
                        <div class="proof-office">
                            <div class="proof-office-head">
                                {{ strtoupper($officeGroup['label']) }}
                                <span class="proof-office-summary">
                                    {{ $officeGroup['summary']['records'] }} absensi ·
                                    {{ $officeGroup['summary']['present'] }} hadir,
                                    {{ $officeGroup['summary']['late'] }} terlambat ·
                                    {{ $officeGroup['summary']['with_photo'] }}/{{ $officeGroup['summary']['records'] }} foto
                                </span>
                            </div>

                            @foreach ($officeGroup['members'] as $group)
                                <div class="card proof-employee">
                                    <div class="proof-employee-head">
                                        <div>
                                            <div class="proof-employee-name">{{ $group['name'] }}</div>
                                            <div class="proof-employee-meta">
                                                @if ($group['division'])
                                                    {{ $group['division'] }} ·
                                                @endif
                                                {{ $group['office'] }}
                                            </div>
                                        </div>
                                        <div class="proof-chips">
                                            <span class="chip chip-sm chip-success">{{ $group['present'] }} Hadir</span>
                                            <span class="chip chip-sm chip-error">{{ $group['late'] }} Terlambat</span>
                                            <span class="chip chip-sm">{{ $group['with_photo'] }}/{{ count($group['records']) }} Foto</span>
                                        </div>
                                    </div>

                                    <div class="proof-grid">
                                        @foreach ($group['records'] as $record)
                                            <article class="proof-card">
                                                @if ($record['photo_url'])
                                                    <a href="{{ $record['photo_url'] }}" target="_blank" rel="noopener"
                                                       class="proof-photo-link"
                                                       title="Buka foto asli absensi {{ $group['name'] }} {{ $record['date_label'] }}">
                                                        <img src="{{ $record['photo_url'] }}"
                                                             alt="Foto absensi {{ $group['name'] }} {{ $record['date_label'] }}"
                                                             loading="lazy">
                                                    </a>
                                                @else
                                                    <div class="proof-photo-empty">
                                                        <x-icon name="ImageOffOutline" size="28" class="icon" />
                                                        <span>Foto tidak tersedia</span>
                                                    </div>
                                                @endif

                                                <div class="proof-card-body">
                                                    <div class="proof-date">{{ $record['date_label'] }}</div>
                                                    <div class="proof-time">{{ $record['time'] }} WIB</div>
                                                    <div class="proof-meta-line">
                                                        <span class="chip chip-sm {{ $record['status_key'] === 'late' ? 'chip-error' : 'chip-success' }}">
                                                            {{ $record['status'] }}
                                                        </span>
                                                        <span>{{ $record['type'] }} · {{ $record['source'] }}</span>
                                                    </div>
                                                    <div class="proof-meta-line">
                                                        <span>{{ $record['location'] }}</span>
                                                        <strong>{{ $record['distance'] }} m</strong>
                                                    </div>
                                                    <div class="proof-coordinates">GPS {{ $record['coordinates'] }}</div>
                                                </div>
                                            </article>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @empty
                        <p class="proof-note mb-0">
                            Belum ada data absensi pada periode ini{{ $locationId ? ' di lokasi ini' : '' }}.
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
            var monthInput = document.getElementById('month');
            var locationSelect = document.getElementById('location_id');

            monthInput.addEventListener('change', function () {
                if (monthInput.value) monthInput.closest('form').submit();
            });

            locationSelect.addEventListener('change', function () {
                this.form.submit();
            });
        })();
    </script>
@endpush
