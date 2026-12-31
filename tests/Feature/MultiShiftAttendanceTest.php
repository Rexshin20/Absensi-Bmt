<?php

namespace Tests\Feature;

use App\Exceptions\CheckInFailed;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\OfficeLocation;
use App\Models\User;
use App\Services\AttendanceRecapService;
use App\Services\AttendanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MultiShiftAttendanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_with_three_shifts_can_check_in_three_times(): void
    {
        [$employee, $office] = $this->employeeWithShifts(['08:00', '13:00', '16:00']);
        $service = app(AttendanceService::class);
        $day = now()->setTime(0, 0);

        $first = $service->checkIn($employee, $office->latitude, $office->longitude, $day->copy()->setTime(8, 0));
        $second = $service->checkIn($employee, $office->latitude, $office->longitude, $day->copy()->setTime(13, 0));
        $third = $service->checkIn($employee, $office->latitude, $office->longitude, $day->copy()->setTime(16, 0));

        $this->assertSame('08:00', $first->check_in_time->format('H:i'));
        $this->assertSame('13:00', $second->check_in_time->format('H:i'));
        $this->assertSame('16:00', $third->check_in_time->format('H:i'));
        $this->assertSame(3, Attendance::where('employee_id', $employee->id)->count());
        $this->assertSame(3, AttendanceService::maxCheckInsPerDay($office, $employee));
    }

    public function test_same_shift_cannot_be_checked_in_twice(): void
    {
        [$employee, $office] = $this->employeeWithShifts(['08:00', '13:00']);
        $service = app(AttendanceService::class);
        $day = now()->setTime(8, 0);

        $service->checkIn($employee, $office->latitude, $office->longitude, $day);

        $this->expectException(CheckInFailed::class);
        $this->expectExceptionMessage('shift 1');

        $service->checkIn($employee, $office->latitude, $office->longitude, $day->copy()->setTime(8, 10));
    }

    public function test_check_in_between_two_shifts_is_still_the_same_shift(): void
    {
        [$employee, $office] = $this->employeeWithShifts(['08:00', '13:00']);
        $service = app(AttendanceService::class);
        $day = now()->setTime(0, 0);

        $service->checkIn($employee, $office->latitude, $office->longitude, $day->copy()->setTime(10, 29));

        $this->expectException(CheckInFailed::class);
        $this->expectExceptionMessage('shift 1');

        $service->checkIn($employee, $office->latitude, $office->longitude, $day->copy()->setTime(10, 31));
    }

    public function test_employee_with_one_shift_cannot_check_in_twice(): void
    {
        [$employee, $office] = $this->employeeWithShifts(['08:00']);
        $service = app(AttendanceService::class);
        $day = now()->setTime(8, 0);

        $service->checkIn($employee, $office->latitude, $office->longitude, $day);

        $this->expectException(CheckInFailed::class);
        $this->expectExceptionMessage('maksimal 1 shift');

        $service->checkIn($employee, $office->latitude, $office->longitude, $day->copy()->setTime(13, 0));
    }

    public function test_api_keeps_old_apk_unlocked_until_all_shifts_are_done(): void
    {
        [$employee, $office] = $this->employeeWithShifts(['08:00', '13:00', '16:00']);
        $user = User::create([
            'name' => $employee->name,
            'email' => 'pertanian@example.test',
            'role' => 'employee',
            'employee_id' => $employee->id,
            'password' => Hash::make('password'),
        ]);

        $service = app(AttendanceService::class);
        $day = now()->setTime(8, 0);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('today', null)
            ->assertJsonPath('work_start', '08:00')
            ->assertJsonPath('max_check_ins', 3)
            ->assertJsonPath('remaining_check_ins', 3)
            ->assertJsonPath('can_check_in', true);

        $service->checkIn($employee, $office->latitude, $office->longitude, $day);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('today', null)
            ->assertJsonPath('work_start', '13:00')
            ->assertJsonPath('next_work_start', '13:00')
            ->assertJsonPath('checked_in_count', 1)
            ->assertJsonPath('remaining_check_ins', 2)
            ->assertJsonCount(1, 'today_attendances');

        $service->checkIn($employee, $office->latitude, $office->longitude, $day->copy()->setTime(13, 0));
        $service->checkIn($employee, $office->latitude, $office->longitude, $day->copy()->setTime(16, 0));

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('today.check_in_time', '16:00')
            ->assertJsonPath('work_start', '16:00')
            ->assertJsonPath('next_work_start', '16:00')
            ->assertJsonPath('checked_in_count', 3)
            ->assertJsonPath('remaining_check_ins', 0)
            ->assertJsonPath('can_check_in', false)
            ->assertJsonCount(3, 'today_attendances');
    }

    public function test_api_returns_all_allowed_office_locations(): void
    {
        [$employee, $primary] = $this->employeeWithShifts(['08:00']);
        $secondary = OfficeLocation::create([
            'name' => 'Toko Rempah',
            'address' => 'Alamat Toko Rempah',
            'latitude' => -6.3,
            'longitude' => 106.9,
            'radius_m' => 200,
            'work_days' => [1, 2, 3, 4, 5, 6, 7],
            'work_start_time' => '08:00',
            'is_active' => true,
        ]);
        $employee->officeLocations()->sync([$primary->id, $secondary->id]);

        $user = User::create([
            'name' => $employee->name,
            'email' => 'multilokasi@example.test',
            'role' => 'employee',
            'employee_id' => $employee->id,
            'password' => Hash::make('password'),
        ]);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/me')
            ->assertOk()
            ->assertJsonCount(2, 'user.employee.offices')
            ->assertJsonPath('user.employee.office.id', null)
            ->assertJsonPath('user.employee.office.name', '2 lokasi kantor')
            ->assertJsonFragment(['name' => 'Toko Rempah']);
    }

    public function test_max_check_ins_can_be_limited_per_account(): void
    {
        [$employee, $office] = $this->employeeWithShifts(['08:00', '13:00', '16:00']);
        $employee->update(['max_check_ins_per_day' => 2]);
        $service = app(AttendanceService::class);
        $day = now()->setTime(8, 0);

        $service->checkIn($employee, $office->latitude, $office->longitude, $day);
        $service->checkIn($employee, $office->latitude, $office->longitude, $day->copy()->setTime(13, 0));

        $this->assertSame(2, AttendanceService::maxCheckInsPerDay($office, $employee));

        $this->expectException(CheckInFailed::class);
        $this->expectExceptionMessage('maksimal 2 shift');

        $service->checkIn($employee, $office->latitude, $office->longitude, $day->copy()->setTime(16, 0));
    }

    public function test_max_check_ins_choice_is_saved_from_employee_form(): void
    {
        $admin = User::create([
            'name' => 'Admin BMT',
            'email' => 'admin@example.test',
            'role' => 'admin',
            'password' => Hash::make('password'),
        ]);
        [$employee, $office] = $this->employeeWithShifts(['08:00', '13:00', '16:00']);

        $this->actingAs($admin)
            ->put(route('employees.update', $employee), [
                'name' => $employee->name,
                'office_location_ids' => [$office->id],
                'work_start_time' => '08:00',
                'work_start_time_2' => '13:00',
                'work_start_time_3' => '16:00',
                'max_check_ins_per_day' => 2,
                'is_active' => '1',
            ])
            ->assertRedirect(route('employees.index'));

        $this->assertDatabaseHas('employees', [
            'id' => $employee->id,
            'max_check_ins_per_day' => 2,
        ]);
    }

    public function test_recap_counts_multiple_check_ins_per_shift_and_includes_times(): void
    {
        [$employee, $office] = $this->employeeWithShifts(['08:00', '13:00']);
        $month = now()->subMonthNoOverflow();
        $day = $month->copy()->startOfMonth();
        $date = $day->toDateString();

        foreach (['08:00', '13:00'] as $time) {
            Attendance::create([
                'employee_id' => $employee->id,
                'office_location_id' => $office->id,
                'date' => $date,
                'check_in_time' => $time.':00',
                'status' => 'present',
                'latitude' => $office->latitude,
                'longitude' => $office->longitude,
                'distance_m' => 10,
                'source' => 'web',
            ]);
        }

        $recap = app(AttendanceRecapService::class)->build($month->format('Y-m'), null);

        $row = collect($recap['groups'])
            ->flatMap(fn (array $group) => $group['rows'])
            ->firstWhere('name', $employee->name);

        $this->assertNotNull($row);
        $this->assertSame(2, $row['present']);
        $this->assertSame(0, $row['late']);
        $this->assertSame($month->daysInMonth - 1, $row['absent']);
        $this->assertSame(2, $row['check_ins']);
        $this->assertSame(10000, $row['allowance']);
        $this->assertStringContainsString('1 hari absen 2x ('.$day->format('d/m').': 08:00, 13:00)', $row['note']);
    }

    public function test_recap_allowance_counts_office_and_field_attendance(): void
    {
        [$employee, $office] = $this->employeeWithShifts(['08:00']);
        $noAllowance = OfficeLocation::create([
            'name' => 'Kantor tanpa uang kehadiran',
            'address' => 'Alamat kantor kedua',
            'latitude' => -6.3,
            'longitude' => 106.9,
            'radius_m' => 150,
            'work_days' => [1, 2, 3, 4, 5, 6, 7],
            'work_start_time' => '08:00',
            'is_active' => true,
            'gives_allowance' => false,
        ]);
        $employee->officeLocations()->sync([$office->id, $noAllowance->id]);

        $month = now()->subMonthNoOverflow();
        $start = $month->copy()->startOfMonth();
        $records = [
            [$start->toDateString(), 'office', $office],
            [$start->copy()->addDay()->toDateString(), 'field', $office],
            [$start->copy()->addDays(2)->toDateString(), 'office', $noAllowance],
        ];

        foreach ($records as [$date, $type, $location]) {
            Attendance::create([
                'employee_id' => $employee->id,
                'office_location_id' => $location->id,
                'date' => $date,
                'check_in_time' => '08:00:00',
                'status' => 'present',
                'attendance_type' => $type,
                'latitude' => $location->latitude,
                'longitude' => $location->longitude,
                'distance_m' => 10,
                'source' => 'web',
            ]);
        }

        $recap = app(AttendanceRecapService::class)->build($month->format('Y-m'), null);

        $row = collect($recap['groups'])
            ->flatMap(fn (array $group) => $group['rows'])
            ->firstWhere('name', $employee->name);

        $this->assertNotNull($row);
        $this->assertSame(3, $row['present']);
        // Kantor utama + dinas luar = 2 hari; kantor tanpa uang kehadiran tidak dihitung.
        $this->assertSame(10000, $row['uang_perhari']);
    }

    public function test_recap_note_is_empty_when_there_is_no_absence(): void
    {
        [$employee, $office] = $this->employeeWithShifts(['08:00']);
        $month = now()->subMonthNoOverflow();
        $lastDay = $month->copy()->endOfMonth();
        $employee->update(['join_date' => $lastDay->toDateString()]);

        Attendance::create([
            'employee_id' => $employee->id,
            'office_location_id' => $office->id,
            'date' => $lastDay->toDateString(),
            'check_in_time' => '08:00:00',
            'status' => 'present',
            'latitude' => $office->latitude,
            'longitude' => $office->longitude,
            'distance_m' => 10,
            'source' => 'web',
        ]);

        $recap = app(AttendanceRecapService::class)->build($month->format('Y-m'), null);

        $row = collect($recap['groups'])
            ->flatMap(fn (array $group) => $group['rows'])
            ->firstWhere('name', $employee->name);

        $this->assertNotNull($row);
        $this->assertSame(0, $row['absent']);
        $this->assertSame('', $row['note']);
    }

    public function test_recap_marks_office_without_allowance(): void
    {
        [$employee, $office] = $this->employeeWithShifts(['08:00']);
        $noAllowance = OfficeLocation::create([
            'name' => 'Kantor tanpa uang kehadiran',
            'address' => 'Alamat kantor kedua',
            'latitude' => -6.3,
            'longitude' => 106.9,
            'radius_m' => 150,
            'work_days' => [1, 2, 3, 4, 5, 6, 7],
            'work_start_time' => '08:00',
            'is_active' => true,
            'gives_allowance' => false,
        ]);
        $other = Employee::create([
            'name' => 'Karyawan Tanpa Uang',
            'office_location_id' => $noAllowance->id,
            'is_active' => true,
        ]);
        $other->officeLocations()->sync([$noAllowance->id]);

        $month = now()->subMonthNoOverflow()->format('Y-m');
        $group = fn (array $recap) => collect($recap['groups'])
            ->first(fn (array $group) => str_contains(strtoupper($group['label']), 'TANPA UANG KEHADIRAN'));

        $combined = $group(app(AttendanceRecapService::class)->build($month, null));
        $this->assertNotNull($combined);
        $this->assertFalse($combined['givesAllowance']);

        $filtered = $group(app(AttendanceRecapService::class)->build($month, $noAllowance->id));
        $this->assertNotNull($filtered);
        $this->assertFalse($filtered['givesAllowance']);

        $admin = User::create([
            'name' => 'Admin BMT',
            'email' => 'admin@example.test',
            'role' => 'admin',
            'password' => Hash::make('password'),
        ]);

        $this->actingAs($admin)
            ->get(route('attendances.recap', ['month' => $month, 'location_id' => $noAllowance->id]))
            ->assertOk()
            ->assertDontSee('Uang Perhari');

        $this->actingAs($admin)
            ->get(route('attendances.recap', ['month' => $month, 'location_id' => $office->id]))
            ->assertOk()
            ->assertSee('Uang Perhari');

        $this->actingAs($admin)
            ->get(route('attendances.recap.export', ['format' => 'csv', 'month' => $month, 'location_id' => $noAllowance->id]))
            ->assertOk()
            ->assertDontSee('Uang Perhari');

        $this->actingAs($admin)
            ->get(route('attendances.recap.export', ['format' => 'pdf', 'month' => $month, 'location_id' => $noAllowance->id]))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('attendances.recap.export', ['format' => 'xlsx', 'month' => $month, 'location_id' => $noAllowance->id]))
            ->assertOk();
    }

    /**
     * @param  array<int, string>  $shifts
     * @return array{0: Employee, 1: OfficeLocation}
     */
    private function employeeWithShifts(array $shifts): array
    {
        $office = OfficeLocation::create([
            'name' => 'Toko Pertanian',
            'address' => 'Alamat Toko Pertanian',
            'latitude' => -6.2,
            'longitude' => 106.8,
            'radius_m' => 200,
            'work_days' => [1, 2, 3, 4, 5, 6, 7],
            'work_start_time' => $shifts[0],
            'is_active' => true,
        ]);

        $employee = Employee::create([
            'name' => 'Petani Demo',
            'office_location_id' => $office->id,
            'work_start_time' => $shifts[0],
            'work_start_time_2' => $shifts[1] ?? null,
            'work_start_time_3' => $shifts[2] ?? null,
            'is_active' => true,
        ]);
        $employee->officeLocations()->sync([$office->id]);

        return [$employee, $office];
    }
}
