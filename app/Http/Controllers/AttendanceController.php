<?php

namespace App\Http\Controllers;

use App\Exceptions\CheckInFailed;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\OfficeLocation;
use App\Services\AttendanceRecapService;
use App\Services\AttendanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    private const DAY_NAMES = [
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
        7 => 'Minggu',
    ];

    public function __construct(private readonly AttendanceService $attendanceService)
    {
    }

    public function index(Request $request): View
    {
        $validated = $request->validate([
            'date' => ['nullable', 'date'],
            'location_id' => ['nullable', 'integer', 'exists:office_locations,id'],
        ], [
            'date.date' => 'Format tanggal tidak valid.',
            'location_id.exists' => 'Lokasi kantor yang dipilih tidak ditemukan.',
        ]);

        $date = Carbon::parse($validated['date'] ?? now()->toDateString())->toDateString();
        $locationId = $validated['location_id'] ?? null;
        $selectedLocation = $locationId ? OfficeLocation::findOrFail($locationId) : null;

        $attendances = Attendance::with(['employee.position', 'officeLocation'])
            ->where('date', $date)
            ->when($locationId, fn ($query) => $query->where('office_location_id', $locationId))
            ->orderByDesc('check_in_time')
            ->orderByDesc('id')
            ->get();

        $employeesQuery = Employee::with(['officeLocation', 'officeLocations'])
            ->where('is_active', true)
            ->when($locationId, function ($query) use ($locationId) {
                $query->where(function ($query) use ($locationId) {
                    $query->where('office_location_id', $locationId)
                        ->orWhereHas('officeLocations', fn ($query) => $query->where('office_locations.id', $locationId));
                });
            });
        $employees = (clone $employeesQuery)->orderBy('name')->get();

        $activeCount = $employeesQuery->count();
        $presentCount = $attendances->where('status', 'present')->pluck('employee_id')->unique()->count();
        $lateCount = $attendances->where('status', 'late')->pluck('employee_id')->unique()->count();
        $missingCount = max(0, $activeCount - $attendances->pluck('employee_id')->unique()->count());
        $officeLocations = OfficeLocation::orderBy('name')->get();

        $day = Carbon::parse($date);

        return view('attendances.index', [
            'date' => $date,
            'locationId' => $locationId,
            'selectedLocation' => $selectedLocation,
            'officeLocations' => $officeLocations,
            'dateLabel' => self::DAY_NAMES[$day->isoWeekday()] . ', ' . $day->format('d/m/Y'),
            'previousDate' => $day->copy()->subDay()->toDateString(),
            'nextDate' => $day->copy()->addDay()->toDateString(),
            'workStart' => AttendanceService::workStart(),
            'attendances' => $attendances,
            'employees' => $employees,
            'activeCount' => $activeCount,
            'presentCount' => $presentCount,
            'lateCount' => $lateCount,
            'missingCount' => $missingCount,
        ] + AttendanceRecapService::periodOptions());
    }

    public function checkIn(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'employee_id' => ['required', 'integer', 'exists:employees,id'],
            'date' => ['nullable', 'date'],
            'status' => ['nullable', 'in:present,late'],
            'note' => ['nullable', 'string', 'max:255'],
        ], [
            'employee_id.required' => 'Pilih karyawan yang akan absen.',
            'employee_id.exists' => 'Karyawan tidak ditemukan.',
            'date.date' => 'Format tanggal absen tidak valid.',
            'status.in' => 'Status kehadiran tidak valid.',
            'note.max' => 'Keterangan maksimal 255 karakter.',
        ]);

        $employee = Employee::with(['officeLocation', 'officeLocations'])->findOrFail($validated['employee_id']);
        $targetDate = ! empty($validated['date'])
            ? Carbon::parse($validated['date'])->toDateString()
            : now()->toDateString();
        $at = Carbon::parse($targetDate . ' ' . now()->format('H:i:s'));
        $statusOverride = $validated['status'] ?? 'present';
        $note = trim((string) ($validated['note'] ?? ''));
        $fieldNote = $note !== '' ? $note : 'Absen darurat via web (tanpa GPS)';

        try {
            $attendance = $this->attendanceService->checkIn(
                $employee,
                0.0,
                0.0,
                $at,
                'web',
                Attendance::TYPE_OFFICE,
                $fieldNote,
                true,
                $statusOverride
            );
        } catch (CheckInFailed $exception) {
            return redirect()
                ->route('attendances.index', ['date' => $targetDate])
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('attendances.index', ['date' => $attendance->date->format('Y-m-d')])
            ->with('status', sprintf(
                '%s berhasil absen darurat tanggal %s jam %s — %s (tanpa GPS).',
                $attendance->employee->name,
                $attendance->date->format('d/m/Y'),
                $attendance->check_in_time->format('H:i'),
                $attendance->statusLabel()
            ));
    }
}
