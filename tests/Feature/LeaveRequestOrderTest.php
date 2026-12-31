<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class LeaveRequestOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_latest_leave_date_is_listed_first_on_web_and_mobile_api(): void
    {
        $admin = User::create([
            'name' => 'Admin BMT',
            'email' => 'admin@example.test',
            'role' => 'admin',
            'password' => Hash::make('password'),
        ]);
        $employee = Employee::create([
            'name' => 'Karyawan Izin',
            'is_active' => true,
        ]);
        $employeeUser = User::create([
            'name' => 'Karyawan Izin',
            'email' => 'karyawan@example.test',
            'role' => 'employee',
            'employee_id' => $employee->id,
            'password' => Hash::make('password'),
        ]);
        $leaveType = LeaveType::create([
            'name' => 'Sakit',
            'code' => 'SAKIT',
            'is_active' => true,
        ]);

        Carbon::setTestNow('2026-12-31 09:00:00');
        $earlierLeave = LeaveRequest::create([
            'employee_id' => $employee->id,
            'leave_type_id' => $leaveType->id,
            'start_date' => '2026-12-22',
            'end_date' => '2026-12-22',
            'status' => 'approved',
        ]);

        Carbon::setTestNow('2026-12-27 09:00:00');
        $laterLeave = LeaveRequest::create([
            'employee_id' => $employee->id,
            'leave_type_id' => $leaveType->id,
            'start_date' => '2027-01-10',
            'end_date' => '2027-01-11',
            'status' => 'pending',
        ]);
        Carbon::setTestNow();

        $response = $this->actingAs($admin)
            ->get(route('leave-requests.index'))
            ->assertOk()
            ->assertSee('data-default-order="2,desc"', false)
            ->assertDontSee('Diajukan');

        $this->assertSame(
            [$laterLeave->id, $earlierLeave->id],
            $response->viewData('leaveRequests')->pluck('id')->all()
        );

        Sanctum::actingAs($employeeUser);

        $this->getJson('/api/leaves')
            ->assertOk()
            ->assertJsonPath('leaves.0.id', $laterLeave->id)
            ->assertJsonPath('leaves.1.id', $earlierLeave->id);
    }
}
