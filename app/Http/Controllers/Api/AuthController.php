<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\User;
use App\Services\AttendanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $user = User::where('email', $credentials['email'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            return response()->json([
                'message' => 'Email atau password salah.',
            ], 422);
        }

        $user->load('employee.officeLocation', 'employee.officeLocations', 'employee.position', 'employee.division');

        if (! $user->employee) {
            return response()->json([
                'message' => 'Akun ini belum terhubung ke data karyawan. Hubungi admin.',
            ], 422);
        }

        if (! $user->employee->is_active) {
            return response()->json([
                'message' => 'Data karyawan ' . $user->employee->name . ' sudah tidak aktif.',
            ], 422);
        }

        $token = $user->createToken('android')->plainTextToken;

        return response()->json([
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => $this->userPayload($user),
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->load('employee.officeLocation', 'employee.officeLocations', 'employee.position', 'employee.division');
        $employee = $user->employee;

        $todayAttendances = Attendance::with('officeLocation')
            ->where('employee_id', $employee?->id)
            ->where('date', now()->toDateString())
            ->orderBy('check_in_time')
            ->get();

        $maxCheckIns = $employee
            ? AttendanceService::maxCheckInsPerDay($employee->officeLocation, $employee)
            : 1;
        $checkedInCount = $todayAttendances->count();
        $remainingCheckIns = max(0, $maxCheckIns - $checkedInCount);
        $workStarts = AttendanceService::workStarts($employee?->officeLocation, $employee);
        $nextWorkStart = $workStarts[min($checkedInCount, max(0, count($workStarts) - 1))] ?? null;

        // APK lama mengunci tombol absen saat "today" tidak null. Kirim null
        // selama masih ada shift tersisa agar APK lama tetap bisa absen lagi.
        $compatToday = $remainingCheckIns === 0 ? $todayAttendances->last() : null;

        return response()->json([
            'user' => $this->userPayload($user),
            'work_start' => $nextWorkStart ?? AttendanceService::workStart($employee?->officeLocation, $employee),
            'work_starts' => $workStarts,
            'next_work_start' => $nextWorkStart,
            'work_days' => $employee
                ? AttendanceService::employeeWorkDays($employee)
                : AttendanceService::workDays(),
            'today' => $compatToday ? $this->todayPayload($compatToday) : null,
            'today_attendances' => $todayAttendances
                ->map(fn (Attendance $attendance) => $this->todayPayload($attendance))
                ->values()
                ->all(),
            'max_check_ins' => $maxCheckIns,
            'checked_in_count' => $checkedInCount,
            'remaining_check_ins' => $remainingCheckIns,
            'can_check_in' => $remainingCheckIns > 0,
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->deviceTokens()->delete();
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logout berhasil.']);
    }

    private function todayPayload(Attendance $attendance): array
    {
        return [
            'date' => $attendance->date->format('Y-m-d'),
            'check_in_time' => $attendance->check_in_time->format('H:i'),
            'status' => $attendance->statusLabel(),
            'attendance_type' => $attendance->attendance_type ?? Attendance::TYPE_OFFICE,
            'type_label' => $attendance->typeLabel(),
            'note' => $attendance->field_note,
            'location_name' => $attendance->location_name,
            'office' => $attendance->officeLocation?->name,
            'latitude' => $attendance->latitude,
            'longitude' => $attendance->longitude,
            'distance_m' => $attendance->distance_m,
            'source' => $attendance->sourceLabel(),
            'photo_url' => $attendance->photoUrl(),
        ];
    }

    /**
     * APK lama hanya membaca satu "office". Untuk karyawan multi-lokasi,
     * kembalikan area gabungan agar tombol absen tidak terkunci di lokasi
     * kedua/ketiga. Validasi radius tetap dilakukan server terhadap lokasi asli.
     */
    private function apiOfficePayload($employee): ?array
    {
        if (! $employee) {
            return null;
        }

        $locations = $employee->allowedOfficeLocations()
            ->filter(fn ($location) => $location->latitude !== null && $location->longitude !== null)
            ->values();

        if ($locations->isEmpty()) {
            return null;
        }

        if ($locations->count() === 1) {
            $location = $locations->first();

            return [
                'id' => $location->id,
                'name' => $location->name,
                'latitude' => (float) $location->latitude,
                'longitude' => (float) $location->longitude,
                'radius_m' => (int) $location->radius_m,
            ];
        }

        $centerLat = (float) $locations->avg(fn ($location) => (float) $location->latitude);
        $centerLng = (float) $locations->avg(fn ($location) => (float) $location->longitude);
        $radius = 0.0;

        foreach ($locations as $location) {
            $radius = max($radius, AttendanceService::distanceInMeters(
                $centerLat,
                $centerLng,
                (float) $location->latitude,
                (float) $location->longitude
            ) + (int) $location->radius_m);
        }

        return [
            'id' => null,
            'name' => $locations->count().' lokasi kantor',
            'latitude' => $centerLat,
            'longitude' => $centerLng,
            'radius_m' => (int) ceil($radius),
        ];
    }

    private function userPayload($user): array
    {
        $employee = $user->employee;

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'employee' => $employee ? [
                'id' => $employee->id,
                'name' => $employee->name,
                'position' => $employee->position?->name,
                'division' => $employee->division?->name,
                'office' => $this->apiOfficePayload($employee),
                'offices' => $employee->allowedOfficeLocations()
                    ->map(fn ($location) => [
                        'id' => $location->id,
                        'name' => $location->name,
                        'latitude' => (float) $location->latitude,
                        'longitude' => (float) $location->longitude,
                        'radius_m' => (int) $location->radius_m,
                    ])
                    ->values()
                    ->all(),
            ] : null,
        ];
    }
}
