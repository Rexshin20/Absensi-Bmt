<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\OfficeLocation;
use App\Services\AttendanceService;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class PageController extends Controller
{
    public function dashboard(): View
    {
        $today = now()->toDateString();
        $activeEmployees = Employee::where('is_active', true)->count();
        $todayAttendances = Attendance::query()
            ->whereDate('date', $today)
            ->whereHas('employee', fn ($query) => $query->where('is_active', true));

        $presentEmployeeIds = (clone $todayAttendances)->where('status', 'present')->pluck('employee_id')->unique();
        $lateEmployeeIds = (clone $todayAttendances)->where('status', 'late')->pluck('employee_id')->unique();
        $presentCount = $presentEmployeeIds->count();
        $lateCount = $lateEmployeeIds->count();
        $checkedInCount = $presentEmployeeIds->merge($lateEmployeeIds)->unique()->count();
        $expectedToday = Employee::query()
            ->with(['officeLocation:id,work_days', 'officeLocations:id,work_days'])
            ->where('is_active', true)
            ->get()
            ->filter(fn (Employee $employee) => AttendanceService::employeeWorksOn($employee, now()))
            ->count();
        $missingCount = max(0, $expectedToday - $checkedInCount);
        $latestAttendances = (clone $todayAttendances)
            ->with(['employee.position', 'officeLocation'])
            ->orderByDesc('check_in_time')
            ->limit(6)
            ->get();

        $weekStart = Carbon::parse($today)->subDays(6);
        $weeklyAttendanceByDate = Attendance::query()
            ->whereBetween('date', [$weekStart->toDateString(), $today])
            ->whereHas('employee', fn ($query) => $query->where('is_active', true))
            ->selectRaw('date, COUNT(DISTINCT employee_id) as total')
            ->groupBy('date')
            ->pluck('total', 'date');

        $weekdayLabels = [1 => 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
        $weeklyLabels = [];
        $weeklyCounts = [];
        $weeklyCurrentIndex = -1;
        $workDays = AttendanceService::workDays();
        $officeWorkDays = OfficeLocation::query()
            ->where('is_active', true)
            ->pluck('work_days')
            ->filter()
            ->flatten()
            ->map(fn ($day) => (int) $day)
            ->all();
        $workDays = array_values(array_unique(array_merge($workDays, $officeWorkDays)));

        for ($day = $weekStart->copy(); $day->lte(Carbon::parse($today)); $day->addDay()) {
            if (! in_array($day->isoWeekday(), $workDays, true)) {
                continue;
            }

            $weeklyLabels[] = $weekdayLabels[$day->isoWeekday()];
            $weeklyCounts[] = (int) ($weeklyAttendanceByDate[$day->toDateString()] ?? 0);

            if ($day->toDateString() === $today) {
                $weeklyCurrentIndex = count($weeklyLabels) - 1;
            }
        }

        return view('dashboard.index', [
            'today' => Carbon::parse($today),
            'activeEmployees' => $activeEmployees,
            'presentCount' => $presentCount,
            'lateCount' => $lateCount,
            'checkedInCount' => $checkedInCount,
            'missingCount' => $missingCount,
            'latestAttendances' => $latestAttendances,
            'weeklyLabels' => $weeklyLabels,
            'weeklyCounts' => $weeklyCounts,
            'weeklyCurrentIndex' => $weeklyCurrentIndex,
            'weeklyTotal' => array_sum($weeklyCounts),
            'attendanceRate' => $expectedToday > 0
                ? (int) round($checkedInCount / $expectedToday * 100)
                : 0,
        ]);
    }

    public function accountSettings(): View
    {
        return view('pages.account-settings');
    }

    public function errorPage(): View
    {
        return view('pages.errors.404')->with('layout', 'blank');
    }
}
