<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\OfficeLocation;
use App\Services\AttendanceRecapService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class AttendanceProofReportController extends Controller
{
    private const MONTHS = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];

    private const DAY_NAMES = [
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
        7 => 'Minggu',
    ];

    // Rasio kotak foto di PDF (lihat .photo di proof-pdf.blade.php).
    private const PHOTO_BOX_WIDTH = 320;
    private const PHOTO_BOX_HEIGHT = 229;

    public function index(Request $request): View
    {
        return view('attendances.proof', $this->build($request) + [
            'officeLocations' => OfficeLocation::orderBy('name')->get(),
        ] + AttendanceRecapService::periodOptions());
    }

    public function export(Request $request)
    {
        $report = $this->build($request, true);

        $pdf = Pdf::loadView('attendances.proof-pdf', $report)
            ->setPaper('a4', 'landscape');

        return $pdf->download('laporan-bukti-absensi-'.$report['month'].'.pdf');
    }

    private function build(Request $request, bool $embedPhotos = false): array
    {
        $validated = $request->validate([
            'month' => ['nullable', 'regex:/^\d{4}-\d{2}$/'],
            'location_id' => ['nullable', 'integer', 'exists:office_locations,id'],
        ], [
            'month.regex' => 'Format bulan tidak valid.',
            'location_id.exists' => 'Lokasi kantor tidak ditemukan.',
        ]);

        $month = $validated['month'] ?? now()->format('Y-m');
        $start = Carbon::createFromFormat('Y-m-d', $month.'-01')->startOfMonth();
        $end = $start->copy()->endOfMonth();

        $today = Carbon::today();
        $cutoffLabel = null;

        if ($start->gt($today)) {
            $end = $start->copy()->subDay();
            $cutoffLabel = 'belum berjalan';
        } elseif ($end->gt($today)) {
            $end = $today->copy();
            $cutoffLabel = 's.d. '.$today->format('d/m/Y');
        }

        $locationId = isset($validated['location_id']) ? (int) $validated['location_id'] : null;
        $office = $locationId ? OfficeLocation::find($locationId) : null;

        $attendances = Attendance::with(['employee.position', 'employee.division', 'employee.officeLocation', 'employee.officeLocations', 'officeLocation'])
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->when($locationId, fn ($query) => $query->where('office_location_id', $locationId))
            ->orderBy('date')
            ->orderBy('check_in_time')
            ->get();

        $rows = [];
        $summary = [
            'records' => 0,
            'with_photo' => 0,
            'without_photo' => 0,
            'present' => 0,
            'late' => 0,
        ];

        foreach ($attendances as $attendance) {
            $employee = $attendance->employee;

            if (! $employee) {
                continue;
            }

            $hasPhoto = (bool) $attendance->photo_path;

            $primaryOffice = $employee->officeLocation?->name
                ?? $employee->officeLocations->first()?->name
                ?? $attendance->officeLocation?->name
                ?? 'Tanpa lokasi kantor';

            $rows[] = [
                'employee_id' => $employee->id,
                'name' => $employee->name,
                'position' => $employee->position?->name ?? 'Tanpa jabatan',
                'division' => $employee->division?->name,
                'office' => $employee->officeLocation?->name ?? $attendance->officeLocation?->name ?? '—',
                'office_key' => AttendanceRecapService::canonicalOffice($primaryOffice),
                'date' => $attendance->date->format('Y-m-d'),
                'date_label' => self::DAY_NAMES[$attendance->date->isoWeekday()].', '.$attendance->date->format('d/m/Y'),
                'time' => $attendance->check_in_time->format('H:i'),
                'status' => $attendance->statusLabel(),
                'status_key' => $attendance->status,
                'type' => $attendance->typeLabel(),
                'source' => $attendance->sourceLabel(),
                'is_field' => $attendance->isFieldDuty(),
                'location' => $attendance->isFieldDuty()
                    ? trim(($attendance->location_name ?: 'Dinas Luar').($attendance->field_note ? ' · '.$attendance->field_note : ''))
                    : ($attendance->officeLocation?->name ?? '—'),
                'distance' => number_format($attendance->distance_m, 0, ',', '.'),
                'coordinates' => number_format($attendance->latitude, 7, '.', ',')
                    .', '.number_format($attendance->longitude, 7, '.', ','),
                'photo_url' => $attendance->photoUrl(),
                'photo_data' => $embedPhotos ? $this->photoDataUri($attendance) : null,
            ];

            $summary['records']++;
            $summary['with_photo'] += $hasPhoto ? 1 : 0;
            $summary['present'] += $attendance->status === 'present' ? 1 : 0;
            $summary['late'] += $attendance->status === 'late' ? 1 : 0;
        }

        $summary['without_photo'] = $summary['records'] - $summary['with_photo'];

        usort($rows, function ($a, $b) {
            return strcasecmp($a['name'], $b['name']) ?: strcmp($a['date'], $b['date']);
        });

        $groups = [];

        foreach ($rows as $row) {
            $id = $row['employee_id'];

            if (! isset($groups[$id])) {
                $groups[$id] = [
                    'name' => $row['name'],
                    'position' => $row['position'],
                    'division' => $row['division'],
                    'office' => $row['office'],
                    'office_key' => $row['office_key'],
                    'locations' => [],
                    'records' => [],
                    'present' => 0,
                    'late' => 0,
                    'with_photo' => 0,
                    'without_photo' => 0,
                ];
            }

            $groups[$id]['records'][] = $row;

            if (! $row['is_field'] && $row['location'] !== '—') {
                $groups[$id]['locations'][$row['location']] = true;
            }

            $groups[$id][$row['status_key'] === 'late' ? 'late' : 'present']++;
            $groups[$id][$row['photo_url'] ? 'with_photo' : 'without_photo']++;
        }

        foreach ($groups as &$group) {
            if ($group['locations'] !== []) {
                $group['office'] = implode(', ', array_keys($group['locations']));
            }

            unset($group['locations']);
        }
        unset($group);

        $officeGroups = [];

        foreach ($groups as $group) {
            $label = $group['office_key'];

            if (! isset($officeGroups[$label])) {
                $officeGroups[$label] = [
                    'label' => $label,
                    'members' => [],
                    'summary' => [
                        'records' => 0,
                        'with_photo' => 0,
                        'without_photo' => 0,
                        'present' => 0,
                        'late' => 0,
                    ],
                ];
            }

            $officeGroups[$label]['members'][] = $group;
            $officeGroups[$label]['summary']['records'] += count($group['records']);
            $officeGroups[$label]['summary']['with_photo'] += $group['with_photo'];
            $officeGroups[$label]['summary']['without_photo'] += $group['without_photo'];
            $officeGroups[$label]['summary']['present'] += $group['present'];
            $officeGroups[$label]['summary']['late'] += $group['late'];
        }

        foreach ($officeGroups as &$officeGroup) {
            usort($officeGroup['members'], function (array $a, array $b) use ($officeGroup): int {
                $rankA = AttendanceRecapService::nameRank($a['name'], $officeGroup['label']);
                $rankB = AttendanceRecapService::nameRank($b['name'], $officeGroup['label']);

                return ($rankA <=> $rankB) ?: strcasecmp($a['name'], $b['name']);
            });
        }
        unset($officeGroup);

        usort($officeGroups, function (array $a, array $b): int {
            $rankA = AttendanceRecapService::officeRank($a['label']);
            $rankB = AttendanceRecapService::officeRank($b['label']);

            return ($rankA <=> $rankB) ?: strcasecmp($a['label'], $b['label']);
        });

        return [
            'month' => $month,
            'periodLabel' => self::MONTHS[(int) $start->month].' '.$start->year,
            'officeLabel' => $office?->name ?? 'Semua lokasi kantor',
            'locationId' => $locationId,
            'cutoffLabel' => $cutoffLabel,
            'groups' => array_values($groups),
            'officeGroups' => array_values($officeGroups),
            'summary' => $summary,
            'generatedAt' => now()->format('d/m/Y H:i'),
        ];
    }

    private function photoDataUri(Attendance $attendance): ?string
    {
        if (! $attendance->photo_path) {
            return null;
        }

        $disk = Storage::disk('local');

        if (! $disk->exists($attendance->photo_path)) {
            return null;
        }

        $bytes = $disk->get($attendance->photo_path);

        if (extension_loaded('gd')) {
            $image = @imagecreatefromstring($bytes);

            if ($image) {
                $bytes = $this->fitPhotoToBox($image);
                imagedestroy($image);
            }
        }

        return 'data:image/jpeg;base64,'.base64_encode($bytes);
    }

    /**
     * DomPDF tidak mendukung object-fit, jadi foto disesuaikan dengan rasio
     * kotak di PDF lebih dulu agar tidak gepeng. Foto diperkecil proporsional
     * lalu diletakkan di tengah kanvas dengan latar abu-abu.
     */
    private function fitPhotoToBox(\GdImage $image): string
    {
        $canvas = imagecreatetruecolor(self::PHOTO_BOX_WIDTH, self::PHOTO_BOX_HEIGHT);
        $background = imagecolorallocate($canvas, 243, 244, 246);

        imagefill($canvas, 0, 0, $background);

        $width = imagesx($image);
        $height = imagesy($image);
        $scale = min(self::PHOTO_BOX_WIDTH / $width, self::PHOTO_BOX_HEIGHT / $height);
        $targetWidth = max(1, (int) round($width * $scale));
        $targetHeight = max(1, (int) round($height * $scale));
        $x = (int) round((self::PHOTO_BOX_WIDTH - $targetWidth) / 2);
        $y = (int) round((self::PHOTO_BOX_HEIGHT - $targetHeight) / 2);

        imagecopyresampled(
            $canvas, $image,
            $x, $y, 0, 0,
            $targetWidth, $targetHeight, $width, $height
        );

        ob_start();
        imagejpeg($canvas, null, 70);
        $bytes = ob_get_clean();
        imagedestroy($canvas);

        return $bytes;
    }
}
