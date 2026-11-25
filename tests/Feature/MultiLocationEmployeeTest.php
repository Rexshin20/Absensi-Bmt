<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\OfficeLocation;
use App\Models\User;
use App\Services\AttendanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MultiLocationEmployeeTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_can_be_saved_with_multiple_office_locations(): void
    {
        $admin = User::create([
            'name' => 'Admin BMT',
            'email' => 'admin@example.test',
            'role' => 'admin',
            'password' => Hash::make('password'),
        ]);

        $officeA = $this->office('Kantor Pusat', -6.2, 106.8);
        $officeB = $this->office('Kantor Cabang', -6.3, 106.9);
        $officeC = $this->office('Kantor Lapangan', -6.4, 107.0);

        $this->actingAs($admin)
            ->post(route('employees.store'), [
                'name' => 'Santri Lapangan',
                'office_location_ids' => [$officeA->id, $officeB->id],
                'is_active' => '1',
            ])
            ->assertRedirect(route('employees.index'));

        $employee = Employee::where('name', 'Santri Lapangan')->firstOrFail();

        $this->assertSame($officeA->id, $employee->office_location_id);
        $this->assertEqualsCanonicalizing(
            [$officeA->id, $officeB->id],
            $employee->officeLocations()->pluck('office_locations.id')->all()
        );

        $this->actingAs($admin)
            ->put(route('employees.update', $employee), [
                'name' => 'Santri Lapangan',
                'office_location_ids' => [$officeB->id, $officeC->id],
                'is_active' => '1',
            ])
            ->assertRedirect(route('employees.index'));

        $employee->refresh();

        $this->assertSame($officeB->id, $employee->office_location_id);
        $this->assertEqualsCanonicalizing(
            [$officeB->id, $officeC->id],
            $employee->officeLocations()->pluck('office_locations.id')->all()
        );
    }

    public function test_employee_can_check_in_at_any_allowed_office_location(): void
    {
        $officeA = $this->office('Kantor Pusat', -6.2, 106.8);
        $officeB = $this->office('Kantor Cabang', -6.3, 106.9);

        $employee = Employee::create([
            'name' => 'Santri Lapangan',
            'office_location_id' => $officeA->id,
            'is_active' => true,
        ]);
        $employee->officeLocations()->sync([$officeA->id, $officeB->id]);

        $attendance = app(AttendanceService::class)->checkIn(
            $employee,
            $officeB->latitude,
            $officeB->longitude,
            now()->setTime(7, 30)
        );

        $this->assertSame($officeB->id, $attendance->office_location_id);
        $this->assertLessThanOrEqual($officeB->radius_m, $attendance->distance_m);
    }

    public function test_proof_report_pdf_export_renders(): void
    {
        $admin = User::create([
            'name' => 'Admin BMT',
            'email' => 'admin@example.test',
            'role' => 'admin',
            'password' => Hash::make('password'),
        ]);

        $office = $this->office('Kantor Pusat', -6.2, 106.8);
        $employee = Employee::create([
            'name' => 'Santri Lapangan',
            'office_location_id' => $office->id,
            'is_active' => true,
        ]);
        $employee->officeLocations()->sync([$office->id]);

        $month = now()->subMonthNoOverflow();
        Attendance::create([
            'employee_id' => $employee->id,
            'office_location_id' => $office->id,
            'date' => $month->copy()->startOfMonth()->toDateString(),
            'check_in_time' => '08:00:00',
            'status' => 'present',
            'latitude' => $office->latitude,
            'longitude' => $office->longitude,
            'distance_m' => 10,
            'source' => 'web',
        ]);

        $this->actingAs($admin)
            ->get(route('attendances.proof.export', ['month' => $month->format('Y-m')]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_proof_report_shows_all_locations_used_by_an_employee(): void
    {
        $admin = User::create([
            'name' => 'Admin BMT',
            'email' => 'admin@example.test',
            'role' => 'admin',
            'password' => Hash::make('password'),
        ]);

        $officeA = $this->office('Kantor Pusat', -6.2, 106.8);
        $officeB = $this->office('Kantor Cabang', -6.3, 106.9);

        $employee = Employee::create([
            'name' => 'Santri Lapangan',
            'office_location_id' => $officeA->id,
            'is_active' => true,
        ]);
        $employee->officeLocations()->sync([$officeA->id, $officeB->id]);

        $month = now()->subMonthNoOverflow();
        $firstDay = $month->copy()->startOfMonth();

        foreach ([$officeA, $officeB] as $index => $office) {
            Attendance::create([
                'employee_id' => $employee->id,
                'office_location_id' => $office->id,
                'date' => $firstDay->copy()->addDays($index)->toDateString(),
                'check_in_time' => '08:00:00',
                'status' => 'present',
                'latitude' => $office->latitude,
                'longitude' => $office->longitude,
                'distance_m' => 10,
                'source' => 'web',
            ]);
        }

        $this->actingAs($admin)
            ->get(route('attendances.proof', ['month' => $month->format('Y-m')]))
            ->assertOk()
            ->assertSeeText('Kantor Pusat, Kantor Cabang');
    }

    private function office(string $name, float $latitude, float $longitude): OfficeLocation
    {
        return OfficeLocation::create([
            'name' => $name,
            'address' => 'Alamat '.$name,
            'latitude' => $latitude,
            'longitude' => $longitude,
            'radius_m' => 200,
            'work_days' => [1, 2, 3, 4, 5, 6, 7],
            'work_start_time' => '08:00',
            'is_active' => true,
        ]);
    }
}
