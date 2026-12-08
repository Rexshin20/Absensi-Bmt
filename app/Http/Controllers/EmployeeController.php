<?php

namespace App\Http\Controllers;

use App\Models\Division;
use App\Models\Employee;
use App\Models\OfficeLocation;
use App\Models\Position;
use App\Services\AttendanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function index(Request $request): View
    {
        $employees = Employee::with(['position', 'division', 'officeLocation', 'officeLocations'])->orderBy('name')->get();

        $employees->each(function (Employee $employee): void {
            $employee->setAttribute(
                'work_start_labels',
                implode(' / ', AttendanceService::workStarts($employee->officeLocation, $employee))
            );
            $employee->setAttribute(
                'max_check_ins_label',
                AttendanceService::maxCheckInsPerDay($employee->officeLocation, $employee)
            );
        });

        $editEmployee = $request->filled('edit')
            ? Employee::with('officeLocations')->findOrFail($request->integer('edit'))
            : null;

        $positions = Position::orderBy('name')->get();
        $divisions = Division::orderBy('name')->get();
        $locations = OfficeLocation::orderBy('name')->get();

        return view('employees.index', compact('employees', 'editEmployee', 'positions', 'divisions', 'locations'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $locationIds = $this->locationIds($data);

        unset($data['office_location_ids']);
        $data['office_location_id'] = $locationIds->first();

        $employee = Employee::create($data);
        $employee->officeLocations()->sync($locationIds->all());

        return redirect()
            ->route('employees.index')
            ->with('status', 'Karyawan berhasil ditambahkan.');
    }

    public function update(Request $request, Employee $employee): RedirectResponse
    {
        $data = $this->validated($request);
        $locationIds = $this->locationIds($data);

        unset($data['office_location_ids']);
        $data['office_location_id'] = $locationIds->contains($employee->office_location_id)
            ? $employee->office_location_id
            : $locationIds->first();

        $employee->update($data);
        $employee->officeLocations()->sync($locationIds->all());

        return redirect()
            ->route('employees.index')
            ->with('status', 'Data karyawan berhasil diperbarui.');
    }

    public function destroy(Employee $employee): RedirectResponse
    {
        $employee->delete();

        return redirect()
            ->route('employees.index')
            ->with('status', 'Karyawan berhasil dihapus.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'position_id' => ['nullable', 'integer', 'exists:positions,id'],
            'division_id' => ['nullable', 'integer', 'exists:divisions,id'],
            'office_location_id' => ['nullable', 'integer', 'exists:office_locations,id'],
            'office_location_ids' => ['nullable', 'array'],
            'office_location_ids.*' => ['integer', 'exists:office_locations,id'],
            'work_start_time' => ['nullable', 'date_format:H:i'],
            'work_start_time_2' => ['nullable', 'date_format:H:i'],
            'work_start_time_3' => ['nullable', 'date_format:H:i'],
            'max_check_ins_per_day' => ['nullable', 'integer', 'between:1,3'],
            'phone' => ['nullable', 'string', 'max:20'],
            'join_date' => ['nullable', 'date'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'name.required' => 'Nama karyawan wajib diisi.',
            'name.max' => 'Nama karyawan maksimal 100 karakter.',
            'position_id.exists' => 'Jabatan tidak ditemukan.',
            'division_id.exists' => 'Divisi tidak ditemukan.',
            'office_location_id.exists' => 'Lokasi kantor tidak ditemukan.',
            'office_location_ids.array' => 'Daftar lokasi kantor tidak valid.',
            'office_location_ids.*.exists' => 'Salah satu lokasi kantor tidak ditemukan.',
            'work_start_time.date_format' => 'Format jam masuk pertama tidak valid.',
            'work_start_time_2.date_format' => 'Format jam masuk ke-2 tidak valid.',
            'work_start_time_3.date_format' => 'Format jam masuk ke-3 tidak valid.',
            'max_check_ins_per_day.between' => 'Pilihan maksimal absen per hari tidak valid.',
            'phone.max' => 'No. HP maksimal 20 karakter.',
            'join_date.date' => 'Tanggal masuk tidak valid.',
            'is_active.boolean' => 'Status tidak valid.',
        ]);

        $data['is_active'] = $request->boolean('is_active');

        foreach (['work_start_time', 'work_start_time_2', 'work_start_time_3'] as $field) {
            $data[$field] = ($data[$field] ?? null) ?: null;
        }

        if (array_key_exists('max_check_ins_per_day', $data)) {
            $data['max_check_ins_per_day'] = $data['max_check_ins_per_day'] ?: null;
        }

        return $data;
    }

    private function locationIds(array $data): \Illuminate\Support\Collection
    {
        $ids = collect($data['office_location_ids'] ?? [])
            ->filter(fn ($id) => $id !== null && $id !== '')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        if ($ids->isEmpty() && ! empty($data['office_location_id'])) {
            $ids = collect([(int) $data['office_location_id']]);
        }

        return $ids;
    }
}
