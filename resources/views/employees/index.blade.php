@extends('layouts.app')

@section('title', 'Karyawan')

@include('partials.datatables')

@push('styles')
    <style>
        .employee-name { display: block; color: var(--text-primary); font-weight: 500; }
        .employee-actions { display: flex; align-items: center; justify-content: flex-end; gap: 0.25rem; }
        .employee-actions form { display: inline-flex; }
        .location-checklist { display: grid; gap: 0.5rem; max-height: 12rem; overflow-y: auto; border: 1px solid var(--divider); border-radius: 8px; padding: 0.75rem; margin-top: 0.5rem; background: var(--bg-paper); }
        .location-check { display: flex; align-items: center; gap: 0.5rem; color: var(--text-primary); font-size: 0.875rem; }
        .location-check input { accent-color: var(--primary-main); width: 1rem; height: 1rem; flex-shrink: 0; }
        .location-checklist-error { border-color: #d32f2f; }
    </style>
@endpush

@section('content')
    <div class="grid">
        <div class="grid-item col-12">
            <div class="d-flex align-center justify-between flex-wrap gap-3">
                <div>
                    <h5 class="mb-1">Karyawan</h5>
                    <p class="text-body2 mb-0">Data induk karyawan yang akan terhubung ke aplikasi absensi.</p>
                </div>
                <div class="page-toolbar">
                    <span class="chip chip-sm">{{ $employees->count() }} karyawan</span>
                    <button type="button" class="btn btn-contained" data-modal-open="employee-modal">
                        <x-icon name="Plus" size="18" class="mr-1" /> Tambah Karyawan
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

        {{-- Table --}}
        <div class="grid-item col-12">
            <div class="card">
                <div class="card-header">
                    <div class="card-header-title" style="font-size: 1.25rem;">Daftar Karyawan</div>
                </div>
                <table class="table" data-table
                       data-empty="Belum ada karyawan. Klik tombol Tambah Karyawan untuk membuat yang pertama."
                       style="min-width: 780px;" aria-label="daftar karyawan">
                    <thead>
                        <tr>
                            <th>Karyawan</th>
                            <th>Divisi</th>
                            <th>Lokasi Kantor</th>
                            <th>Jam Masuk</th>
                            <th class="align-center">Status</th>
                            <th class="align-right" data-no-sort data-no-search>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($employees as $employee)
                            <tr>
                                <td>
                                    <span class="employee-name">{{ $employee->name }}</span>
                                </td>
                                <td><span class="text-body2">{{ $employee->division?->name ?? '—' }}</span></td>
                                <td>
                                    <span class="text-body2">
                                        {{ $employee->officeLocations->pluck('name')->join(', ') ?: ($employee->officeLocation?->name ?? '—') }}
                                    </span>
                                </td>
                                <td>
                                    <span class="text-body2">{{ $employee->work_start_labels }}</span>
                                    <div class="text-caption">Maks {{ $employee->max_check_ins_label }}x absen/hari</div>
                                </td>
                                <td class="align-center">
                                    @if ($employee->is_active)
                                        <span class="chip chip-sm chip-success">Aktif</span>
                                    @else
                                        <span class="chip chip-sm">Nonaktif</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="employee-actions">
                                        <a href="{{ route('employees.index', ['edit' => $employee->id]) }}"
                                           class="icon-btn icon-btn-sm" aria-label="edit {{ $employee->name }}">
                                            <x-icon name="PencilOutline" size="20" />
                                        </a>
                                        <form method="POST" action="{{ route('employees.destroy', $employee) }}"
                                              onsubmit="return confirm('Hapus karyawan {{ $employee->name }}?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="icon-btn icon-btn-sm" aria-label="hapus {{ $employee->name }}">
                                                <x-icon name="DeleteOutline" size="20" />
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Modal form --}}
    <x-crud-modal id="employee-modal" wide
                  :title="$editEmployee ? 'Edit Karyawan' : 'Tambah Karyawan'"
                  :subheader="$editEmployee ? 'Perbarui data karyawan.' : 'Isi data karyawan baru.'"
                  :open="$editEmployee || $errors->any()">
        <form method="POST"
              action="{{ $editEmployee ? route('employees.update', $editEmployee) : route('employees.store') }}">
            @csrf
            @if ($editEmployee)
                @method('PUT')
            @endif

            <div class="modal-content">
                <div class="grid">
                    <div class="grid-item col-12 col-md-6">
                        <div class="form-control">
                            <input id="name" name="name" type="text" placeholder=" "
                                   value="{{ old('name', $editEmployee->name ?? '') }}"
                                   class="input @error('name') input-error @enderror" autocomplete="off">
                            <label class="form-label-float" for="name">Nama Lengkap</label>
                        </div>
                    </div>

                    <div class="grid-item col-12 col-md-6">
                        <div class="form-control">
                            <select id="division_id" name="division_id" class="input @error('division_id') input-error @enderror">
                                <option value="">Tanpa divisi</option>
                                @foreach ($divisions as $division)
                                    <option value="{{ $division->id }}"
                                        @selected((string) old('division_id', $editEmployee->division_id ?? '') === (string) $division->id)>
                                        {{ $division->name }}
                                    </option>
                                @endforeach
                            </select>
                            <label class="form-label-float" for="division_id">Divisi</label>
                        </div>
                    </div>

                    <div class="grid-item col-12 col-md-6">
                        @php
                            $selectedLocationIds = collect((array) old('office_location_ids', $editEmployee?->officeLocations?->pluck('id')->all() ?? []))
                                ->map(fn ($id) => (string) $id);

                            if ($selectedLocationIds->isEmpty() && $editEmployee?->office_location_id) {
                                $selectedLocationIds = collect([(string) $editEmployee->office_location_id]);
                            }
                        @endphp
                        <div class="form-control">
                            <label class="form-label-float" style="position: static; transform: none; margin-bottom: 0.25rem;">Lokasi Kantor</label>
                            <div class="location-checklist @error('office_location_ids') location-checklist-error @enderror @error('office_location_ids.*') location-checklist-error @enderror">
                                @foreach ($locations as $location)
                                    <label class="location-check">
                                        <input type="checkbox" name="office_location_ids[]" value="{{ $location->id }}"
                                            @checked($selectedLocationIds->contains((string) $location->id))>
                                        <span>{{ $location->name }}</span>
                                    </label>
                                @endforeach
                            </div>
                            @error('office_location_ids')
                                <span class="text-caption" style="color: #d32f2f;">{{ $message }}</span>
                            @enderror
                            @error('office_location_ids.*')
                                <span class="text-caption" style="color: #d32f2f;">{{ $message }}</span>
                            @enderror
                            <span class="text-caption">Bisa pilih lebih dari satu lokasi tempat santri dapat absen.</span>
                        </div>
                    </div>

                    <div class="grid-item col-12">
                        <label class="form-label-float" style="position: static; transform: none; margin-bottom: 0.25rem;">Jam Masuk Karyawan</label>
                        <span class="text-caption">Kosongkan untuk mengikuti jam kantor (08.00). Isi khusus untuk Toko pertanian/rempah; jam ke-2 dan ke-3 opsional.</span>
                    </div>

                    <div class="grid-item col-12 col-md-4">
                        <div class="form-control">
                            <label class="form-label-float" style="position: static; transform: none; margin-bottom: 0.25rem;">Jam Masuk 1</label>
                            <input id="work_start_time" name="work_start_time" type="time"
                                   value="{{ old('work_start_time', $editEmployee?->work_start_time) }}"
                                   class="input @error('work_start_time') input-error @enderror">
                            @error('work_start_time')
                                <span class="text-caption" style="color: #d32f2f;">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>

                    <div class="grid-item col-12 col-md-4">
                        <div class="form-control">
                            <label class="form-label-float" style="position: static; transform: none; margin-bottom: 0.25rem;">Jam Masuk 2 (opsional)</label>
                            <input id="work_start_time_2" name="work_start_time_2" type="time"
                                   value="{{ old('work_start_time_2', $editEmployee?->work_start_time_2) }}"
                                   class="input @error('work_start_time_2') input-error @enderror">
                            @error('work_start_time_2')
                                <span class="text-caption" style="color: #d32f2f;">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>

                    <div class="grid-item col-12 col-md-4">
                        <div class="form-control">
                            <label class="form-label-float" style="position: static; transform: none; margin-bottom: 0.25rem;">Jam Masuk 3 (opsional)</label>
                            <input id="work_start_time_3" name="work_start_time_3" type="time"
                                   value="{{ old('work_start_time_3', $editEmployee?->work_start_time_3) }}"
                                   class="input @error('work_start_time_3') input-error @enderror">
                            @error('work_start_time_3')
                                <span class="text-caption" style="color: #d32f2f;">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>

                    <div class="grid-item col-12 col-md-4">
                        <div class="form-control">
                            <label class="form-label-float" style="position: static; transform: none; margin-bottom: 0.25rem;" for="max_check_ins_per_day">Maksimal Absen per Hari</label>
                            <select id="max_check_ins_per_day" name="max_check_ins_per_day"
                                    class="input @error('max_check_ins_per_day') input-error @enderror">
                                <option value="" @selected((string) old('max_check_ins_per_day', $editEmployee?->max_check_ins_per_day ?? '') === '')>
                                    Otomatis (ikut jumlah jam masuk)
                                </option>
                                @foreach ([1, 2, 3] as $count)
                                    <option value="{{ $count }}"
                                        @selected((string) old('max_check_ins_per_day', $editEmployee?->max_check_ins_per_day ?? '') === (string) $count)>
                                        {{ $count }} kali sehari
                                    </option>
                                @endforeach
                            </select>
                            @error('max_check_ins_per_day')
                                <span class="text-caption" style="color: #d32f2f;">{{ $message }}</span>
                            @enderror
                            <span class="text-caption">Pilih 2–3 kali, lalu isi Jam Masuk 2/3 agar status shift dihitung benar.</span>
                        </div>
                    </div>

                    <div class="grid-item col-12 col-md-6">
                        <div class="form-control">
                            <input id="phone" name="phone" type="text" placeholder=" "
                                   value="{{ old('phone', $editEmployee->phone ?? '') }}"
                                   class="input @error('phone') input-error @enderror" autocomplete="off">
                            <label class="form-label-float" for="phone">No. HP</label>
                        </div>
                    </div>

                    <div class="grid-item col-12 col-md-6">
                        <div class="form-control">
                            <input id="join_date" name="join_date" type="date"
                                   value="{{ old('join_date', $editEmployee?->join_date?->format('Y-m-d')) }}"
                                   class="input @error('join_date') input-error @enderror">
                            <label class="form-label-float" for="join_date">Tanggal Masuk</label>
                        </div>
                    </div>

                    <div class="grid-item col-12">
                        <label class="checkbox-label">
                            <input type="checkbox" name="is_active" value="1"
                                   @checked(old('is_active', $editEmployee->is_active ?? true))>
                            Karyawan aktif
                        </label>
                    </div>
                </div>
            </div>

            <div class="modal-actions">
                <button type="button" class="btn btn-text" data-modal-close>Batal</button>
                <button type="submit" class="btn btn-contained">
                    {{ $editEmployee ? 'Simpan Perubahan' : 'Tambah Karyawan' }}
                </button>
            </div>
        </form>
    </x-crud-modal>
@endsection
