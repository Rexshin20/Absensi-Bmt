@extends('layouts.app')

@section('title', 'Absensi')

@include('partials.datatables')


@push('styles')
    <style>
        .attendance-name { display: block; color: var(--text-primary); font-weight: 500; }
        .attendance-detail-photo { display: block; width: 100%; max-height: 420px; border-radius: var(--radius); object-fit: contain; background: var(--bg-default); }
        .attendance-detail-placeholder { padding: 3rem 1rem; border: 1px dashed var(--divider); border-radius: var(--radius); color: var(--text-secondary); text-align: center; }
        .attendance-detail-photo[hidden], .attendance-detail-placeholder[hidden] { display: none; }
        .attendance-detail-layout { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1.2fr); gap: 1.5rem; align-items: start; }
        .attendance-detail-list { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1rem; margin: 0; }
        .attendance-detail-list dt { margin-bottom: 0.25rem; color: var(--text-secondary); font-size: 0.75rem; }
        .attendance-detail-list dd { margin: 0; color: var(--text-primary); font-size: 0.875rem; overflow-wrap: anywhere; }
        .attendance-detail-list .attendance-detail-wide { grid-column: 1 / -1; }
        .attendance-time { font-variant-numeric: tabular-nums; font-weight: 500; color: var(--text-primary); }
        .date-row { display: flex; flex-wrap: nowrap; justify-content: space-between; align-items: flex-end; gap: 8px; margin-top: 1rem; }
        .date-actions { display: flex; align-items: flex-end; flex-wrap: nowrap; justify-content: flex-end; gap: 6px; margin-left: auto; flex-shrink: 0; }
        .date-actions .btn { height: 38px; min-height: 38px; padding: 0 10px; font-size: 11.5px; line-height: 1; white-space: nowrap; flex: 0 0 auto; }
        .date-picker { display: flex; flex-wrap: nowrap; align-items: flex-end; gap: 6px; flex-shrink: 0; }
        .date-picker-field { display: flex; flex-direction: column; gap: 0.375rem; }
        .date-picker-label { color: var(--text-secondary); font-size: 0.75rem; font-weight: 500; letter-spacing: 0.3px; }
        .date-input-wrap { position: relative; display: flex; align-items: center; width: 170px; }
        .date-input-icon { position: absolute; left: 0.625rem; z-index: 1; color: var(--primary-main); pointer-events: none; }
        .date-picker .date-input { width: auto; min-width: 165px; max-width: 170px; height: 38px; min-height: 38px; padding-left: 34px; padding-right: 10px; border-color: var(--divider); border-radius: 8px; background-color: var(--bg-paper); font-size: 0.8125rem; cursor: pointer; }
        .date-picker .date-input:hover { border-color: var(--primary-main); }
        .date-picker .date-input:focus { border-color: var(--primary-main); box-shadow: 0 0 0 3px rgba(8, 127, 75, 0.12); }
        .date-picker .date-input::-webkit-calendar-picker-indicator { cursor: pointer; opacity: 0.72; width: 14px; margin-right: 2px; }
        .location-filter { width: 160px; min-width: 160px; max-width: 160px; height: 38px; min-height: 38px; padding-inline: 0.5rem; border-color: var(--divider); border-radius: 8px; background-color: var(--bg-paper); font-size: 0.8125rem; }
        .location-filter:focus { border-color: var(--primary-main); box-shadow: 0 0 0 3px rgba(8, 127, 75, 0.12); }
        .date-nav-button { width: 38px; height: 38px; border: 1px solid var(--divider); border-radius: 8px; color: var(--text-secondary); background-color: var(--bg-paper); transition: color 150ms ease, border-color 150ms ease, background-color 150ms ease; }
        .date-nav-button:hover { color: var(--primary-main); border-color: var(--primary-main); background-color: var(--action-hover); }
        .date-nav-button:focus-visible { outline: 2px solid var(--primary-main); outline-offset: 2px; }
        .summary-chips { display: flex; align-items: center; flex-wrap: wrap; gap: 0.5rem; }
        .summary-chips .chip { font-variant-numeric: tabular-nums; }
        .attendance-head { display: flex; flex-direction: column; gap: 0.25rem; min-width: 0; }
        .attendance-head-row { display: flex; align-items: center; flex-wrap: wrap; gap: 0.5rem 0.75rem; }
        .attendance-head-row .card-header-title { flex: 0 0 auto; line-height: 1.4; }
        .attendance-detail-trigger { color: var(--primary-main); }
        .attendance-detail-trigger:hover { color: var(--primary-dark); background-color: rgba(8, 127, 75, 0.08); }
        .attendance-detail-trigger:focus-visible { outline: 2px solid var(--primary-main); outline-offset: 2px; }
        .geo-status { margin: 0.5rem 0 0; font-size: 0.8125rem; color: var(--text-secondary); }
        .geo-status.is-error { color: var(--error-main); }
        #checkin-modal .modal-paper, #checkin-modal .modal-content { overflow: visible; }
        .employee-picker { position: relative; }
        .employee-picker .form-label-float { position: absolute; top: 0; left: 0.625rem; z-index: 2; padding: 0 0.25rem; transform: translateY(-50%); background: var(--bg-paper); color: var(--text-secondary); font-size: 0.75rem; line-height: 1; pointer-events: none; }
        .employee-picker.is-open .form-label-float { color: var(--primary-main); }
        .employee-picker-trigger { display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; width: 100%; min-height: 44px; padding: 0.5rem 2.5rem 0.5rem 0.75rem; border: 1px solid var(--divider); border-radius: var(--radius); background: var(--bg-paper); color: var(--text-primary); font-size: 0.875rem; text-align: left; cursor: pointer; transition: border-color 150ms ease, box-shadow 150ms ease; }
        .employee-picker-trigger:hover { border-color: var(--primary-main); }
        .employee-picker-trigger:focus, .employee-picker-trigger[aria-expanded="true"] { outline: none; border-color: var(--primary-main); box-shadow: 0 0 0 3px rgba(8, 127, 75, 0.12); }
        .employee-picker-trigger.input-error { border-color: var(--error-main); }
        .employee-picker-text { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .employee-picker-text.is-placeholder { color: var(--text-secondary); }
        .employee-picker-arrow { position: absolute; top: 50%; right: 0.625rem; transform: translateY(-50%); color: var(--text-secondary); pointer-events: none; transition: transform 150ms ease; display: inline-flex; align-items: center; }
        .employee-picker.is-open .employee-picker-arrow { transform: translateY(-50%) rotate(180deg); color: var(--primary-main); }
        .employee-picker-clear { position: absolute; top: 50%; right: 2rem; transform: translateY(-50%); width: 24px; height: 24px; border: 0; border-radius: 50%; background: transparent; color: var(--text-secondary); cursor: pointer; display: inline-flex; align-items: center; justify-content: center; font-size: 1rem; line-height: 1; }
        .employee-picker-clear:hover { background: var(--action-hover); color: var(--text-primary); }
        .employee-picker-clear[hidden] { display: none; }
        .employee-picker-panel { position: absolute; top: calc(100% + 4px); left: 0; right: 0; z-index: 60; border: 1px solid var(--divider); border-radius: 8px; background: var(--bg-paper); box-shadow: 0 10px 28px rgba(15, 23, 42, 0.16); overflow: hidden; }
        .employee-picker-panel[hidden] { display: none; }
        .employee-picker-search-wrap { padding: 0.5rem; border-bottom: 1px solid var(--divider); background: var(--bg-default); }
        .employee-picker-search { width: 100%; height: 36px; min-height: 36px; padding: 0 0.625rem; border: 1px solid var(--divider); border-radius: 6px; background: var(--bg-paper); color: var(--text-primary); font-size: 0.8125rem; }
        .employee-picker-search:focus { outline: none; border-color: var(--primary-main); box-shadow: 0 0 0 2px rgba(8, 127, 75, 0.12); }
        .employee-picker-list { max-height: 220px; overflow-y: auto; margin: 0; padding: 0.25rem; list-style: none; }
        .employee-picker-option { display: flex; flex-direction: column; gap: 0.125rem; width: 100%; padding: 0.5rem 0.625rem; border: 0; border-radius: 6px; background: transparent; text-align: left; cursor: pointer; color: var(--text-primary); }
        .employee-picker-option:hover, .employee-picker-option.is-active { background: var(--action-hover); }
        .employee-picker-option-name { font-size: 0.875rem; font-weight: 500; line-height: 1.3; }
        .employee-picker-option-meta { font-size: 0.75rem; color: var(--text-secondary); line-height: 1.3; }
        .employee-picker-empty { padding: 0.625rem; font-size: 0.8125rem; color: var(--text-secondary); text-align: center; }

        .attendance-table { min-width: 760px; }
        .recap-fields { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1rem; }

        @media (max-width: 991px) {
            .date-row { flex-wrap: wrap; }
            .date-picker { flex-wrap: wrap; }
            .date-actions { margin-left: 0; width: 100%; justify-content: flex-start; overflow-x: auto; padding-bottom: 0.25rem; }
        }

        @media (max-width: 700px) {
            .attendance-detail-layout { grid-template-columns: 1fr; }
            .attendance-detail-photo { max-height: 320px; }
            .date-picker { width: 100%; }
            .date-picker label[for="location_id"] { flex: 1 1 100%; }
            .location-filter { width: 100%; min-width: 0; max-width: 100%; }
            .date-actions { width: 100%; margin-left: 0; justify-content: flex-start; overflow-x: auto; padding-bottom: 0.25rem; }
            .date-actions .btn { flex: 0 0 auto; }
            .attendance-head-row .card-header-title { font-size: 1.0625rem; }
            .attendance-table { min-width: 660px; }
            .dt-container div.dt-layout-row { padding-left: 1rem; padding-right: 1rem; }
            .dt-container div.dt-layout-row:not(.dt-layout-table) div.dt-layout-cell { width: 100%; justify-content: flex-start; }
            .dt-container div.dt-length,
            .dt-container div.dt-search { width: 100%; }
            .dt-container div.dt-search input { width: 100%; min-width: 0; }
            .dt-container div.dt-length select { flex: 0 0 auto; }
            .dt-container div.dt-buttons { width: 100%; flex-wrap: wrap; }
            .dt-container div.dt-buttons .dt-button { flex: 1 1 30%; }
            .dt-container div.dt-info { width: 100%; }
            .dt-container div.dt-paging { width: 100%; justify-content: center; }
            .recap-fields { grid-template-columns: 1fr; }
        }
    </style>
@endpush

@section('content')
    <div class="grid">
        <div class="grid-item col-12">
            <div class="d-flex align-center justify-between flex-wrap gap-3">
                <div>
                    <h5 class="mb-1">Absensi</h5>
                    <p class="text-body2 mb-0">Rekap absen masuk karyawan. Absen kantor dicek radius, dinas luar tetap merekam lokasi.</p>
                </div>
            </div>
            <div class="date-row">
                <form method="GET" action="{{ route('attendances.index') }}" class="date-picker">
                    <a href="{{ route('attendances.index', ['date' => $previousDate, 'location_id' => $locationId]) }}"
                       class="icon-btn date-nav-button" aria-label="hari sebelumnya">
                        <x-icon name="ChevronLeft" />
                    </a>
                    <label class="date-picker-field" for="date">
                        <span class="date-picker-label">Tanggal absensi</span>
                        <span class="date-input-wrap">
                            <x-icon name="CalendarMonth" size="20" class="date-input-icon" />
                            <input type="date" name="date" id="date" value="{{ $date }}" class="input date-input">
                        </span>
                    </label>
                    <a href="{{ route('attendances.index', ['date' => $nextDate, 'location_id' => $locationId]) }}"
                       class="icon-btn date-nav-button" aria-label="hari berikutnya">
                        <x-icon name="ChevronRight" />
                    </a>
                    <label class="date-picker-field" for="location_id">
                        <span class="date-picker-label">Lokasi kantor</span>
                        <select name="location_id" id="location_id" class="input location-filter">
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
                <div class="date-actions">
                    <button type="button" class="btn btn-outlined" data-modal-open="daily-modal">
                        <x-icon name="FileDocumentOutline" size="18" class="mr-1" /> Buat Laporan Harian
                    </button>
                    <button type="button" class="btn btn-outlined" data-modal-open="proof-modal">
                        <x-icon name="ImageMultipleOutline" size="18" class="mr-1" /> Buat Bukti Absensi
                    </button>
                    <button type="button" class="btn btn-outlined" data-modal-open="recap-modal">
                        <x-icon name="FileChartOutline" size="18" class="mr-1" /> Buat Rekap Bulanan
                    </button>
                    <button type="button" class="btn btn-contained" data-modal-open="checkin-modal">
                        <x-icon name="AlertCircleOutline" size="18" class="mr-1" /> Absen Darurat
                    </button>
                </div>
            </div>
        </div>

        @if (session('status'))
            <div class="grid-item col-12">
                <div class="alert alert-success">
                    <span class="alert-icon"><x-icon name="CheckCircleOutline" /></span>
                    <div class="alert-message">{{ session('status') }}</div>
                </div>
            </div>
        @endif

        @if (session('error'))
            <div class="grid-item col-12">
                <div class="alert alert-error">
                    <span class="alert-icon"><x-icon name="AlertCircleOutline" /></span>
                    <div class="alert-message">{{ session('error') }}</div>
                </div>
            </div>
        @endif

        {{-- Table --}}
        <div class="grid-item col-12">
            <div class="card">
                <div class="card-header">
                    <div class="attendance-head">
                        <div class="attendance-head-row">
                            <span class="card-header-title">Daftar Absen — {{ $dateLabel }}</span>
                            <div class="summary-chips">
                                <span class="chip chip-sm chip-success">{{ $presentCount }} Hadir</span>
                                <span class="chip chip-sm chip-error">{{ $lateCount }} Terlambat</span>
                                <span class="chip chip-sm">{{ $missingCount }} Belum absen</span>
                            </div>
                        </div>
                        <p class="card-header-subheader">Batas jam masuk {{ $workStart }} WIB.</p>
                    </div>
                </div>
                <table class="table attendance-table" data-table
                       data-default-order="1,desc"
                       data-export
                       data-export-title="Rekap Absensi Harian"
                       data-export-message="Tanggal {{ $dateLabel }} — {{ $selectedLocation?->name ?? 'Semua lokasi kantor' }} — batas jam masuk {{ $workStart }} WIB"
                       data-export-filename="absensi-{{ $date }}"
                       data-empty="Belum ada absen pada tanggal ini. Klik tombol Absen Darurat untuk mencatat absen."
                       aria-label="daftar absen">
                    <thead>
                        <tr>
                            <th>Karyawan</th>
                            <th>Jam Absen</th>
                            <th class="align-center">Status</th>
                            <th>Lokasi</th>
                            <th class="align-right" data-no-search>Sumber</th>
                            <th class="align-right" data-no-search data-no-export data-no-sort>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($attendances as $attendance)
                            <tr>
                                <td>
                                    <span class="attendance-name">{{ $attendance->employee->name }}</span>
                                </td>
                                <td data-order="{{ $attendance->check_in_time->format('His') }}"><span class="attendance-time">{{ $attendance->check_in_time->format('H:i') }} WIB</span></td>
                                <td class="align-center">
                                    <span class="chip chip-sm {{ $attendance->isFieldDuty() ? 'chip-warning' : ($attendance->status === 'late' ? 'chip-error' : 'chip-success') }}">
                                        {{ $attendance->statusLabel() }}
                                    </span>
                                </td>
                                <td>
                                    @if ($attendance->isFieldDuty())
                                        <span class="text-body2">{{ $attendance->location_name ?: 'Lokasi GPS terekam' }}</span>
                                        <span class="text-caption d-block">
                                            {{ $attendance->field_note ?: 'Tanpa keterangan lokasi' }}
                                        </span>
                                    @else
                                        <span class="text-body2">{{ $attendance->officeLocation?->name ?? '—' }}</span>
                                        <span class="text-caption d-block">
                                            @if ($attendance->source === 'web')
                                                {{ $attendance->field_note ?: 'Absen darurat (tanpa GPS)' }}
                                            @else
                                                {{ number_format($attendance->distance_m, 0, ',', '.') }} m dari titik kantor
                                            @endif
                                        </span>
                                    @endif
                                </td>
                                <td class="align-right">
                                    <span class="chip chip-sm chip-secondary">{{ $attendance->sourceLabel() }}</span>
                                </td>
                                <td class="align-right">
                                    <button type="button" class="icon-btn icon-btn-sm attendance-detail-trigger"
                                            data-modal-open="attendance-detail-modal"
                                            data-attendance-detail
                                            title="Lihat detail absensi {{ $attendance->employee->name }}"
                                            aria-label="Lihat detail absensi {{ $attendance->employee->name }}"
                                            data-employee="{{ $attendance->employee->name }}"
                                            data-date="{{ $attendance->date->format('d/m/Y') }}"
                                            data-time="{{ $attendance->check_in_time->format('H:i:s') }} WIB"
                                            data-status="{{ $attendance->statusLabel() }}"
                                            data-status-class="{{ $attendance->status === 'late' ? 'chip-error' : 'chip-success' }}"
                                            data-type="{{ $attendance->typeLabel() }}"
                                            data-note="{{ $attendance->field_note ?: '—' }}"
                                            data-location="{{ $attendance->locationLabel() }}"
                                            data-distance="{{ $attendance->source === 'web' ? 'Tanpa GPS (absen darurat)' : number_format($attendance->distance_m, 0, ',', '.') . ' m dari titik kantor' }}"
                                            data-source="{{ $attendance->sourceLabel() }}"
                                            data-coordinates="{{ number_format($attendance->latitude, 7, '.', ',') }}, {{ number_format($attendance->longitude, 7, '.', ',') }}"
                                            data-photo="{{ $attendance->photoUrl() ?? '' }}">
                                        <x-icon name="EyeOutline" size="20" />
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Modal absen darurat --}}
    <x-crud-modal id="checkin-modal"
                  title="Absen Darurat"
                  subheader="Untuk kendala aplikasi/HP. Tanpa GPS — pilih status Hadir atau Terlambat."
                  :open="$errors->any()">
        <form method="POST" action="{{ route('attendances.check-in') }}" id="checkin-form">
            @csrf

            <div class="modal-content">
                @php
                    $employeeOptions = $employees->map(function ($employee) {
                        $employeeLocations = $employee->officeLocations->isNotEmpty()
                            ? $employee->officeLocations
                            : collect([$employee->officeLocation])->filter();

                        return [
                            'id' => (string) $employee->id,
                            'name' => $employee->name,
                            'meta' => $employeeLocations->isNotEmpty()
                                ? $employeeLocations->pluck('name')->join(', ')
                                : 'tanpa lokasi kantor',
                        ];
                    })->values();
                    $selectedEmployee = $employeeOptions->firstWhere('id', (string) old('employee_id'));
                @endphp
                <div class="form-control employee-picker" id="employee-picker">
                    <input type="hidden" id="employee_id" name="employee_id" value="{{ old('employee_id') }}">
                    <button type="button"
                            id="employee-picker-trigger"
                            class="employee-picker-trigger @error('employee_id') input-error @enderror"
                            aria-haspopup="listbox"
                            aria-expanded="false"
                            aria-controls="employee-picker-list">
                        <span class="employee-picker-text {{ $selectedEmployee ? '' : 'is-placeholder' }}" id="employee-picker-text">
                            {{ $selectedEmployee ? $selectedEmployee['name'] . ' — ' . $selectedEmployee['meta'] : 'Pilih karyawan' }}
                        </span>
                    </button>
                    <label class="form-label-float" for="employee-picker-trigger">Karyawan</label>
                    <button type="button"
                            class="employee-picker-clear"
                            id="employee-picker-clear"
                            aria-label="Hapus pilihan karyawan"
                            title="Hapus pilihan"
                            @if (! $selectedEmployee) hidden @endif>&times;</button>
                    <span class="employee-picker-arrow" aria-hidden="true">
                        <x-icon name="ChevronDown" size="18" />
                    </span>
                    <div class="employee-picker-panel" id="employee-picker-panel" hidden>
                        <div class="employee-picker-search-wrap">
                            <input type="text"
                                   id="employee_search"
                                   class="employee-picker-search"
                                   placeholder="Cari nama karyawan atau lokasi..."
                                   autocomplete="off">
                        </div>
                        <ul class="employee-picker-list" id="employee-picker-list" role="listbox"></ul>
                    </div>
                </div>

                <div class="form-control" style="margin-top: 1rem;">
                    <input type="date"
                           id="emergency_date"
                           name="date"
                           value="{{ old('date', $date) }}"
                           class="input @error('date') input-error @enderror"
                           required>
                    <label class="form-label-float" for="emergency_date">Tanggal absen</label>
                </div>

                <div class="form-control" style="margin-top: 1rem;">
                    <select id="status" name="status" class="input @error('status') input-error @enderror">
                        <option value="present" @selected(old('status', 'present') === 'present')>Hadir (Tepat Waktu)</option>
                        <option value="late" @selected(old('status') === 'late')>Terlambat</option>
                    </select>
                    <label class="form-label-float" for="status">Status kehadiran</label>
                </div>

                <div class="form-control" style="margin-top: 1rem;">
                    <input type="text"
                           id="note"
                           name="note"
                           maxlength="255"
                           value="{{ old('note') }}"
                           placeholder="Contoh: Aplikasi error / HP kendala"
                           class="input @error('note') input-error @enderror">
                    <label class="form-label-float" for="note">Keterangan (opsional)</label>
                </div>

                <p class="geo-status" id="geo-status">
                    Absen darurat tidak membutuhkan GPS. Hasil export mengikuti status yang dipilih.
                </p>
            </div>

            <div class="modal-actions">
                <button type="button" class="btn btn-text" data-modal-close>Batal</button>
                <button type="submit" class="btn btn-contained" id="checkin-submit">Catat Absen Darurat</button>
            </div>
        </form>
    </x-crud-modal>

    {{-- Modal laporan harian --}}
    <x-crud-modal id="daily-modal"
                  title="Buat Laporan Harian"
                  subheader="Pilih tanggal dan format file, lalu unduh laporan kehadiran satu hari.">
        <div class="modal-content">
            <div class="form-control">
                <input type="date" id="daily-date" class="input" value="{{ $date }}">
                <label class="form-label-float" for="daily-date">Tanggal</label>
            </div>
            <div class="form-control" style="margin-top: 1rem;">
                <select id="daily-format" class="input">
                    <option value="pdf">PDF (.pdf)</option>
                    <option value="xlsx">Excel (.xlsx)</option>
                    <option value="csv">CSV (.csv)</option>
                </select>
                <label class="form-label-float" for="daily-format">Format file</label>
            </div>
            <p class="geo-status">Lokasi: {{ $selectedLocation?->name ?? 'Semua lokasi kantor' }}</p>
        </div>
        <div class="modal-actions">
            <button type="button" class="btn btn-text" data-modal-close>Batal</button>
            <button type="button" class="btn btn-contained" id="daily-download">Unduh Laporan</button>
        </div>
    </x-crud-modal>

    {{-- Modal rekap bulanan --}}
    <x-crud-modal id="recap-modal"
                  title="Buat Rekap Bulanan"
                  subheader="Pilih bulan dan format file, lalu unduh rekapnya.">
        <div class="modal-content">
            <div class="recap-fields">
                <div class="form-control">
                    <select id="recap-month" class="input">
                        @foreach ($recapMonths[now()->year] ?? [] as $monthNumber)
                            <option value="{{ $monthNumber }}" @selected($monthNumber === (int) now()->month)>{{ $recapMonthNames[$monthNumber - 1] }}</option>
                        @endforeach
                    </select>
                    <label class="form-label-float" for="recap-month">Bulan</label>
                </div>
                <div class="form-control">
                    <select id="recap-year" class="input">
                        @foreach ($recapYears as $year)
                            <option value="{{ $year }}" @selected($year === (int) now()->year)>{{ $year }}</option>
                        @endforeach
                    </select>
                    <label class="form-label-float" for="recap-year">Tahun</label>
                </div>
            </div>
            <div class="form-control" style="margin-top: 1rem;">
                <select id="recap-format" class="input">
                    <option value="pdf">PDF (.pdf)</option>
                    <option value="xlsx">Excel (.xlsx)</option>
                </select>
                <label class="form-label-float" for="recap-format">Format file</label>
            </div>
            <p class="geo-status">Lokasi: {{ $selectedLocation?->name ?? 'Semua lokasi kantor' }}</p>
        </div>
        <div class="modal-actions">
            <button type="button" class="btn btn-text" data-modal-close>Batal</button>
            <button type="button" class="btn btn-contained" id="recap-download">Unduh Rekap</button>
        </div>
    </x-crud-modal>

    {{-- Modal bukti absensi bulanan --}}
    <x-crud-modal id="proof-modal"
                  title="Buat Bukti Absensi"
                  subheader="Pilih bulan dan tahun, lalu unduh bukti absensi satu bulan penuh beserta fotonya.">
        <div class="modal-content">
            <div class="recap-fields">
                <div class="form-control">
                    <select id="proof-month" class="input">
                        @foreach ($recapMonths[now()->year] ?? [] as $monthNumber)
                            <option value="{{ $monthNumber }}" @selected($monthNumber === (int) now()->month)>{{ $recapMonthNames[$monthNumber - 1] }}</option>
                        @endforeach
                    </select>
                    <label class="form-label-float" for="proof-month">Bulan</label>
                </div>
                <div class="form-control">
                    <select id="proof-year" class="input">
                        @foreach ($recapYears as $year)
                            <option value="{{ $year }}" @selected($year === (int) now()->year)>{{ $year }}</option>
                        @endforeach
                    </select>
                    <label class="form-label-float" for="proof-year">Tahun</label>
                </div>
            </div>
            <div class="form-control" style="margin-top: 1rem;">
                <select id="proof-format" class="input">
                    <option value="pdf">PDF (.pdf)</option>
                </select>
                <label class="form-label-float" for="proof-format">Format file</label>
            </div>
            <p class="geo-status">Lokasi: {{ $selectedLocation?->name ?? 'Semua lokasi kantor' }}</p>
            <p class="geo-status">File berisi rekap bukti absensi satu bulan penuh dengan foto asli setiap hari absen.</p>
        </div>
        <div class="modal-actions">
            <button type="button" class="btn btn-text" data-modal-close>Batal</button>
            <button type="button" class="btn btn-contained" id="proof-download">Unduh Bukti Absensi</button>
        </div>
    </x-crud-modal>

    <x-crud-modal id="attendance-detail-modal"
                  title="Detail Absensi"
                  subheader="Informasi kehadiran dan foto bukti absensi."
                  :wide="true">
        <div class="modal-content">
            <div class="attendance-detail-layout">
                <div>
                    <img id="attendance-detail-photo" class="attendance-detail-photo" alt="" hidden>
                    <div id="attendance-detail-no-photo" class="attendance-detail-placeholder" hidden>
                        Foto tidak tersedia untuk absensi ini.
                    </div>
                </div>
                <dl class="attendance-detail-list">
                    <div class="attendance-detail-wide">
                        <dt>Karyawan</dt>
                        <dd id="attendance-detail-employee">—</dd>
                    </div>
                    <div>
                        <dt>Status</dt>
                        <dd><span id="attendance-detail-status" class="chip chip-sm">—</span></dd>
                    </div>
                    <div>
                        <dt>Tanggal</dt>
                        <dd id="attendance-detail-date">—</dd>
                    </div>
                    <div>
                        <dt>Jam Absen</dt>
                        <dd id="attendance-detail-time">—</dd>
                    </div>
                    <div>
                        <dt>Jenis Absen</dt>
                        <dd id="attendance-detail-type">—</dd>
                    </div>
                    <div>
                        <dt>Lokasi</dt>
                        <dd id="attendance-detail-location">—</dd>
                    </div>
                    <div>
                        <dt>Jarak dari kantor</dt>
                        <dd id="attendance-detail-distance">—</dd>
                    </div>
                    <div>
                        <dt>Sumber Absensi</dt>
                        <dd id="attendance-detail-source">—</dd>
                    </div>
                    <div class="attendance-detail-wide">
                        <dt>Keterangan Dinas Luar</dt>
                        <dd id="attendance-detail-note">—</dd>
                    </div>
                    <div class="attendance-detail-wide">
                        <dt>Koordinat GPS</dt>
                        <dd id="attendance-detail-coordinates">—</dd>
                    </div>
                </dl>
            </div>
        </div>
        <div class="modal-actions">
            <button type="button" class="btn btn-text" data-modal-close>Tutup</button>
        </div>
    </x-crud-modal>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.addEventListener('click', function (event) {
                var trigger = event.target.closest('[data-attendance-detail]');
                if (!trigger) return;

                [
                    'employee',
                    'date',
                    'time',
                    'type',
                    'note',
                    'location',
                    'distance',
                    'source',
                    'coordinates'
                ].forEach(function (key) {
                    document.getElementById('attendance-detail-' + key).textContent = trigger.dataset[key];
                });

                var status = document.getElementById('attendance-detail-status');
                status.textContent = trigger.dataset.status;
                status.className = 'chip chip-sm ' + trigger.dataset.statusClass;

                var photo = document.getElementById('attendance-detail-photo');
                var noPhoto = document.getElementById('attendance-detail-no-photo');
                photo.hidden = true;
                noPhoto.hidden = Boolean(trigger.dataset.photo);

                if (trigger.dataset.photo) {
                    photo.alt = 'Foto absensi ' + trigger.dataset.employee;
                    photo.onload = function () {
                        photo.hidden = false;
                        noPhoto.hidden = true;
                    };
                    photo.onerror = function () {
                        photo.hidden = true;
                        noPhoto.hidden = false;
                    };
                    photo.src = trigger.dataset.photo;
                } else {
                    photo.removeAttribute('src');
                    photo.alt = '';
                }
            }, true);

            var dateInput = document.getElementById('date');
            dateInput.addEventListener('change', function () {
                if (dateInput.value) dateInput.closest('form').submit();
            });

            document.getElementById('location_id').addEventListener('change', function () {
                this.form.submit();
            });

            var dailyDownload = document.getElementById('daily-download');
            dailyDownload.addEventListener('click', function () {
                var url = new URL(@json(route('attendances.daily.export', ['format' => '__format__'])), window.location.origin);
                url.pathname = url.pathname.replace('__format__', document.getElementById('daily-format').value);
                url.searchParams.set('date', document.getElementById('daily-date').value || @json($date));
                @if ($locationId)
                    url.searchParams.set('location_id', @json((string) $locationId));
                @endif
                window.location.href = url.toString();
            });

            var recapMonth = document.getElementById('recap-month');
            var recapYear = document.getElementById('recap-year');
            var recapMonths = @json($recapMonths);
            var recapMonthNames = @json($recapMonthNames);

            recapYear.addEventListener('change', function () {
                var options = recapMonths[recapYear.value] || [];

                recapMonth.innerHTML = '';

                options.forEach(function (monthNumber) {
                    var option = document.createElement('option');
                    option.value = monthNumber;
                    option.textContent = recapMonthNames[monthNumber - 1];
                    recapMonth.appendChild(option);
                });
            });

            var recapDownload = document.getElementById('recap-download');
            recapDownload.addEventListener('click', function () {
                var url = new URL(@json(route('attendances.recap.export', ['format' => '__format__'])), window.location.origin);
                url.pathname = url.pathname.replace('__format__', document.getElementById('recap-format').value);
                url.searchParams.set('month', recapYear.value + '-' + String(recapMonth.value).padStart(2, '0'));
                @if ($locationId)
                    url.searchParams.set('location_id', @json((string) $locationId));
                @endif
                window.location.href = url.toString();
            });

            var proofMonth = document.getElementById('proof-month');
            var proofYear = document.getElementById('proof-year');

            proofYear.addEventListener('change', function () {
                var options = recapMonths[proofYear.value] || [];

                proofMonth.innerHTML = '';

                options.forEach(function (monthNumber) {
                    var option = document.createElement('option');
                    option.value = monthNumber;
                    option.textContent = recapMonthNames[monthNumber - 1];
                    proofMonth.appendChild(option);
                });
            });

            var proofDownload = document.getElementById('proof-download');
            proofDownload.addEventListener('click', function () {
                var url = new URL(@json(route('attendances.proof.export')), window.location.origin);
                url.searchParams.set('month', proofYear.value + '-' + String(proofMonth.value).padStart(2, '0'));
                @if ($locationId)
                    url.searchParams.set('location_id', @json((string) $locationId));
                @endif
                window.location.href = url.toString();
            });

            var employeeOptions = @json($employeeOptions);
            var picker = document.getElementById('employee-picker');
            var employeeTrigger = document.getElementById('employee-picker-trigger');
            var employeeText = document.getElementById('employee-picker-text');
            var employeePanel = document.getElementById('employee-picker-panel');
            var employeeIdInput = document.getElementById('employee_id');
            var employeeSearch = document.getElementById('employee_search');
            var employeeList = document.getElementById('employee-picker-list');
            var employeeClear = document.getElementById('employee-picker-clear');

            function closeEmployeePicker() {
                employeePanel.hidden = true;
                picker.classList.remove('is-open');
                employeeTrigger.setAttribute('aria-expanded', 'false');
            }

            function openEmployeePicker() {
                renderEmployeeList(employeeSearch.value);
                employeePanel.hidden = false;
                picker.classList.add('is-open');
                employeeTrigger.setAttribute('aria-expanded', 'true');
                setTimeout(function () { employeeSearch.focus(); }, 0);
            }

            function renderEmployeeList(query) {
                var term = (query || '').trim().toLowerCase();
                var matches = term
                    ? employeeOptions.filter(function (item) {
                        return item.name.toLowerCase().indexOf(term) !== -1
                            || item.meta.toLowerCase().indexOf(term) !== -1;
                    })
                    : employeeOptions;

                employeeList.innerHTML = '';

                if (matches.length === 0) {
                    var empty = document.createElement('li');
                    empty.className = 'employee-picker-empty';
                    empty.textContent = 'Karyawan tidak ditemukan.';
                    employeeList.appendChild(empty);
                    return;
                }

                matches.forEach(function (item) {
                    var li = document.createElement('li');
                    var btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'employee-picker-option' + (employeeIdInput.value === item.id ? ' is-active' : '');
                    btn.setAttribute('role', 'option');

                    var name = document.createElement('span');
                    name.className = 'employee-picker-option-name';
                    name.textContent = item.name;

                    var meta = document.createElement('span');
                    meta.className = 'employee-picker-option-meta';
                    meta.textContent = item.meta;

                    btn.appendChild(name);
                    btn.appendChild(meta);
                    btn.addEventListener('click', function () {
                        employeeIdInput.value = item.id;
                        employeeText.textContent = item.name + ' — ' + item.meta;
                        employeeText.classList.remove('is-placeholder');
                        employeeClear.hidden = false;
                        employeeTrigger.classList.remove('input-error');
                        employeeSearch.value = '';
                        closeEmployeePicker();
                    });

                    li.appendChild(btn);
                    employeeList.appendChild(li);
                });
            }

            employeeTrigger.addEventListener('click', function () {
                if (employeePanel.hidden) {
                    openEmployeePicker();
                } else {
                    closeEmployeePicker();
                }
            });

            employeeSearch.addEventListener('input', function () {
                renderEmployeeList(employeeSearch.value);
            });

            employeeSearch.addEventListener('keydown', function (event) {
                if (event.key === 'Escape') {
                    closeEmployeePicker();
                    employeeTrigger.focus();
                } else if (event.key === 'Enter') {
                    var firstOption = employeeList.querySelector('.employee-picker-option');
                    if (firstOption) {
                        event.preventDefault();
                        firstOption.click();
                    }
                }
            });

            employeeClear.addEventListener('click', function (event) {
                event.stopPropagation();
                employeeIdInput.value = '';
                employeeText.textContent = 'Pilih karyawan';
                employeeText.classList.add('is-placeholder');
                employeeClear.hidden = true;
                employeeSearch.value = '';
                openEmployeePicker();
            });

            document.addEventListener('click', function (event) {
                if (picker && !picker.contains(event.target)) {
                    closeEmployeePicker();
                }
            });

            var form = document.getElementById('checkin-form');
            var status = document.getElementById('geo-status');
            var submitButton = document.getElementById('checkin-submit');

            form.addEventListener('submit', function (event) {
                if (!employeeIdInput.value) {
                    event.preventDefault();
                    status.classList.add('is-error');
                    status.textContent = 'Pilih salah satu karyawan dari dropdown terlebih dahulu.';
                    employeeTrigger.classList.add('input-error');
                    openEmployeePicker();
                    return;
                }

                submitButton.disabled = true;
                status.classList.remove('is-error');
                status.textContent = 'Menyimpan absen darurat...';
            });
        });
    </script>
@endpush
