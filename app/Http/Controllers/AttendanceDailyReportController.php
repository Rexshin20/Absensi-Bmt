<?php

namespace App\Http\Controllers;

use App\Models\OfficeLocation;
use App\Services\AttendanceRecapService;
use App\Support\DailyReportExporter;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class AttendanceDailyReportController extends Controller
{
    public function __construct(
        private readonly AttendanceRecapService $recap,
    ) {
    }

    public function index(Request $request): View
    {
        [$date, $locationId] = $this->filters($request);

        return view('attendances.daily', $this->recap->buildDaily($date, $locationId) + [
            'officeLocations' => OfficeLocation::orderBy('name')->get(),
        ]);
    }

    public function export(Request $request, string $format, DailyReportExporter $exporter)
    {
        abort_unless(in_array($format, ['csv', 'xlsx', 'pdf'], true), 404);

        [$date, $locationId] = $this->filters($request);
        $report = $this->recap->buildDaily($date, $locationId);

        return match ($format) {
            'csv' => $exporter->csv($report),
            'xlsx' => $exporter->xlsx($report),
            'pdf' => $exporter->pdf($report),
        };
    }

    private function filters(Request $request): array
    {
        $validated = $request->validate([
            'date' => ['nullable', 'date'],
            'location_id' => ['nullable', 'integer', 'exists:office_locations,id'],
        ], [
            'date.date' => 'Format tanggal tidak valid.',
            'location_id.exists' => 'Lokasi kantor tidak ditemukan.',
        ]);

        $date = isset($validated['date'])
            ? Carbon::parse($validated['date'])->toDateString()
            : now()->toDateString();

        return [
            $date,
            isset($validated['location_id']) ? (int) $validated['location_id'] : null,
        ];
    }
}
