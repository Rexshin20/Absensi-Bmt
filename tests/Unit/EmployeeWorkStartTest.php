<?php

namespace Tests\Unit;

use App\Models\Employee;
use App\Services\AttendanceService;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\TestCase;

class EmployeeWorkStartTest extends TestCase
{
    public function test_employee_work_starts_use_only_the_filled_shifts(): void
    {
        $employee = new Employee([
            'work_start_time' => '06:00',
            'work_start_time_2' => '11:00',
            'work_start_time_3' => null,
        ]);

        $this->assertSame(['06:00', '11:00'], AttendanceService::workStarts(null, $employee));
    }

    public function test_nearest_work_start_follows_the_employee_shift(): void
    {
        $employee = new Employee(['work_start_time' => '06:00']);

        $this->assertSame(
            '06:00',
            AttendanceService::nearestWorkStart(null, Carbon::parse('07:00'), $employee)
        );
    }
}
