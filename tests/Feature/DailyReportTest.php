<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\OfficeLocation;
use App\Models\User;
use App\Services\AttendanceRecapService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DailyReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_daily_report_builds_rows_with_status_allowance_and_notes(): void
    {
        $office = $this->office();
        $present = $this->employee($office, 'Andi');
        $late = $this->employee($office, 'Budi');
        $onLeave = $this->employee($office, 'Citra');
        $absent = $this->employee($office, 'Dedi');
        $field = $this->employee($office, 'Eka');

        $this->attendance($present, $office, '08:00:00', 'present');
        $this->attendance($late, $office, '08:15:00', 'late');
        $this->attendance($field, $office, '09:00:00', 'present', [
            'attendance_type' => 'field',
            'location_name' => 'Pasar',
            'field_note' => 'Kunjungan',
        ]);

        $leaveType = LeaveType::create([
            'name' => 'Sakit',
            'code' => 'SAKIT',
            'is_active' => true,
        ]);
        LeaveRequest::create([
            'employee_id' => $onLeave->id,
            'leave_type_id' => $leaveType->id,
            'start_date' => '2026-12-30',
            'end_date' => '2026-12-30',
            'status' => 'approved',
        ]);

        $report = app(AttendanceRecapService::class)->buildDaily('2026-12-30', $office->id);

        $this->assertSame('Rabu, 30 Desember 2026', $report['dateLabel']);
        $this->assertSame(2, $report['summary']['present']);
        $this->assertSame(1, $report['summary']['late']);
        $this->assertSame(2, $report['summary']['absent']);
        $this->assertSame(3, $report['summary']['records']);

        $rows = collect($report['groups'][0]['rows'])->keyBy('name');

        $this->assertSame('08:00', $rows['Andi']['times']);
        $this->assertSame('Hadir', $rows['Andi']['status']);
        $this->assertSame(5000, $rows['Andi']['allowance']);
        $this->assertSame('Kantor Pusat', $rows['Andi']['location']);
        $this->assertSame('', $rows['Andi']['note']);

        $this->assertSame('Terlambat', $rows['Budi']['status']);
        $this->assertSame(0, $rows['Budi']['allowance']);

        $this->assertSame('Belum absen', $rows['Citra']['status']);
        $this->assertSame('Sakit', $rows['Citra']['note']);

        $this->assertSame('Belum absen', $rows['Dedi']['status']);
        $this->assertSame('tanpa keterangan', $rows['Dedi']['note']);

        $this->assertSame('Hadir', $rows['Eka']['status']);
        $this->assertSame(5000, $rows['Eka']['allowance']);
        $this->assertSame('Pasar — Kunjungan', $rows['Eka']['location']);
    }

    public function test_daily_report_handles_multiple_check_ins_with_mixed_status(): void
    {
        $office = $this->office();
        $employee = $this->employee($office, 'Fajar');

        $this->attendance($employee, $office, '07:50:00', 'present');
        $this->attendance($employee, $office, '13:15:00', 'late');

        $report = app(AttendanceRecapService::class)->buildDaily('2026-12-30', $office->id);

        $this->assertSame(1, $report['summary']['present']);
        $this->assertSame(1, $report['summary']['late']);
        $this->assertSame(0, $report['summary']['absent']);
        $this->assertSame(2, $report['summary']['records']);
        $this->assertSame(5000, $report['summary']['allowance']);

        $row = $report['groups'][0]['rows'][0];

        $this->assertSame('07:50, 13:15', $row['times']);
        $this->assertSame('Hadir, Terlambat', $row['status']);
        $this->assertSame(5000, $row['allowance']);
        $this->assertSame('absen 2x (07:50, 13:15)', $row['note']);
    }

    public function test_daily_report_page_and_exports_can_be_opened(): void
    {
        $admin = User::create([
            'name' => 'Admin BMT',
            'email' => 'admin@example.test',
            'role' => 'admin',
            'password' => Hash::make('password'),
        ]);
        $office = $this->office();
        $employee = $this->employee($office, 'Karyawan Harian');
        $this->attendance($employee, $office, '08:00:00', 'present');

        $this->actingAs($admin)
            ->get(route('attendances.daily', ['date' => '2026-12-30', 'location_id' => $office->id]))
            ->assertOk()
            ->assertSeeText('Laporan Harian')
            ->assertSeeText('Karyawan Harian')
            ->assertSeeText('Rabu, 30 Desember 2026')
            ->assertSeeText('Uang Kehadiran');

        foreach (['pdf', 'xlsx', 'csv'] as $format) {
            ob_start();
            $response = $this->actingAs($admin)
                ->get(route('attendances.daily.export', [
                    'format' => $format,
                    'date' => '2026-12-30',
                    'location_id' => $office->id,
                ]));
            ob_end_clean();

            $response->assertOk();
        }
    }

    public function test_daily_report_hides_allowance_column_when_office_does_not_give_allowance(): void
    {
        $admin = User::create([
            'name' => 'Admin BMT',
            'email' => 'admin@example.test',
            'role' => 'admin',
            'password' => Hash::make('password'),
        ]);
        $office = $this->office(false);
        $employee = $this->employee($office, 'Karyawan Tanpa Uang');
        $this->attendance($employee, $office, '08:00:00', 'present');

        $this->actingAs($admin)
            ->get(route('attendances.daily', ['date' => '2026-12-30', 'location_id' => $office->id]))
            ->assertOk()
            ->assertSeeText('Karyawan Tanpa Uang')
            ->assertDontSeeText('Uang Kehadiran');
    }

    private function office(bool $givesAllowance = true): OfficeLocation
    {
        return OfficeLocation::create([
            'name' => 'Kantor Pusat',
            'address' => 'Alamat kantor pusat',
            'latitude' => -6.2,
            'longitude' => 106.8,
            'radius_m' => 200,
            'work_days' => [1, 2, 3, 4, 5, 6],
            'work_start_time' => '08:00',
            'is_active' => true,
            'gives_allowance' => $givesAllowance,
        ]);
    }

    private function employee(OfficeLocation $office, string $name): Employee
    {
        return Employee::create([
            'name' => $name,
            'office_location_id' => $office->id,
            'is_active' => true,
        ]);
    }

    private function attendance(
        Employee $employee,
        OfficeLocation $office,
        string $time,
        string $status,
        array $overrides = [],
    ): Attendance {
        return Attendance::create(array_merge([
            'employee_id' => $employee->id,
            'office_location_id' => $office->id,
            'date' => '2026-12-30',
            'check_in_time' => $time,
            'status' => $status,
            'latitude' => -6.2,
            'longitude' => 106.8,
            'distance_m' => 10,
            'source' => 'web',
        ], $overrides));
    }
}
