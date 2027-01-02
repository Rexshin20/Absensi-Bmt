<?php

namespace App\Services;

use App\Exceptions\CheckInFailed;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\OfficeLocation;
use App\Models\Setting;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class AttendanceService
{
    public const DEFAULT_WORK_START = '08:00';

    private const DAY_NAMES = [
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
        7 => 'Minggu',
    ];

    public function __construct(private readonly ReverseGeocoder $geocoder)
    {
    }

    public static function workStart(?OfficeLocation $location = null, ?Employee $employee = null): string
    {
        return self::workStarts($location, $employee)[0]
            ?: self::locationWorkStart($location);
    }

    private static function locationWorkStart(?OfficeLocation $location): string
    {
        return $location?->work_start_time ?: Setting::get('work_start_time', self::DEFAULT_WORK_START);
    }

    /**
     * Semua jam masuk yang berlaku. Jam masuk karyawan menggantikan jam lokasi
     * bila diisi; maksimal tiga shift per karyawan (dua terakhir opsional).
     *
     * @return array<int, string>
     */
    public static function workStarts(?OfficeLocation $location = null, ?Employee $employee = null): array
    {
        $employeeStarts = array_values(array_filter([
            $employee?->work_start_time,
            $employee?->work_start_time_2,
            $employee?->work_start_time_3,
        ]));

        if ($employeeStarts !== []) {
            $starts = $employeeStarts;
        } else {
            $starts = [self::locationWorkStart($location)];

            if ($location?->work_start_time_2) {
                $starts[] = $location->work_start_time_2;
            }
        }

        $starts = array_values(array_unique($starts));
        sort($starts, SORT_STRING);

        return $starts;
    }

    /** Pilih jam masuk shift yang paling dekat dengan waktu absen (seri → shift lebih awal). */
    public static function nearestWorkStart(?OfficeLocation $location, CarbonInterface $at, ?Employee $employee = null): string
    {
        $starts = self::workStarts($location, $employee);
        $minutes = ((int) $at->format('H') * 60) + (int) $at->format('i');

        $best = $starts[0];
        $bestDistance = abs(self::minutesOfDay($best) - $minutes);

        foreach (array_slice($starts, 1) as $start) {
            $distance = abs(self::minutesOfDay($start) - $minutes);

            if ($distance < $bestDistance) {
                $best = $start;
                $bestDistance = $distance;
            }
        }

        return $best;
    }

    /**
     * Shift yang berlaku pada waktu absen: shift terakhir yang sudah dimulai,
     * dengan toleransi datang lebih awal. Dipakai untuk menolak absen ganda
     * ketika waktu absen berada di antara dua shift.
     *
     * @param  array<int, string>  $starts
     */
    private static function shiftForTime(array $starts, CarbonInterface $at, int $earlyMinutes = 60): string
    {
        $minutes = ((int) $at->format('H') * 60) + (int) $at->format('i') + $earlyMinutes;
        $chosen = $starts[0];

        foreach ($starts as $start) {
            if (self::minutesOfDay($start) <= $minutes) {
                $chosen = $start;
            }
        }

        return $chosen;
    }

    private static function minutesOfDay(string $time): int
    {
        [$hour, $minute] = array_pad(explode(':', $time), 2, '0');

        return ((int) $hour * 60) + (int) $minute;
    }

    /** Batas absen masuk per hari: pilihan akun, atau ikut jumlah jam masuk. */
    public static function maxCheckInsPerDay(?OfficeLocation $location = null, ?Employee $employee = null): int
    {
        if ($employee?->max_check_ins_per_day !== null) {
            return max(1, min(3, (int) $employee->max_check_ins_per_day));
        }

        return max(1, count(self::workStarts($location, $employee)));
    }

    public static function workDays(?OfficeLocation $location = null): array
    {
        $days = $location?->work_days;

        if (! is_array($days) || $days === []) {
            $days = Setting::get('work_days', [1, 2, 3, 4, 5, 6]);
        }

        return collect($days)
            ->map(fn ($day) => (int) $day)
            ->sort()
            ->values()
            ->all();
    }

    public static function worksOn(?OfficeLocation $location, CarbonInterface $date): bool
    {
        return in_array((int) $date->isoWeekday(), self::workDays($location), true);
    }

    public static function employeeWorksOn(Employee $employee, CarbonInterface $date): bool
    {
        return $employee->allowedOfficeLocations()->contains(
            fn (OfficeLocation $location) => self::worksOn($location, $date)
        );
    }

    public static function employeeWorkDays(Employee $employee): array
    {
        $days = $employee->allowedOfficeLocations()
            ->flatMap(fn (OfficeLocation $location) => self::workDays($location))
            ->unique()
            ->sort()
            ->values()
            ->all();

        return $days === [] ? self::workDays() : $days;
    }

    public function checkIn(
        Employee $employee,
        float $latitude,
        float $longitude,
        ?CarbonInterface $at = null,
        string $source = 'web',
        string $type = Attendance::TYPE_OFFICE,
        ?string $fieldNote = null,
        bool $emergency = false,
        ?string $statusOverride = null
    ): Attendance {
        $at = Carbon::parse($at ?? now());
        $date = $at->toDateString();
        $type = $type === Attendance::TYPE_FIELD ? Attendance::TYPE_FIELD : Attendance::TYPE_OFFICE;
        $noteText = $fieldNote !== null && trim($fieldNote) !== '' ? trim($fieldNote) : null;
        $fieldNote = ($type === Attendance::TYPE_FIELD || $emergency) ? $noteText : null;

        if (! $employee->is_active) {
            throw new CheckInFailed('Karyawan ini sudah tidak aktif.');
        }

        $locations = $employee->allowedOfficeLocations()
            ->filter(fn (OfficeLocation $location) => $location->latitude !== null && $location->longitude !== null)
            ->values();

        if ($locations->isEmpty() && $type === Attendance::TYPE_OFFICE && ! $emergency) {
            throw new CheckInFailed('Lokasi kantor ' . $employee->name . ' belum diatur. Hubungi admin.');
        }

        $holiday = Holiday::where('start_date', '<=', $date)
            ->where(function ($query) use ($date) {
                $query->whereNull('end_date')->orWhere('end_date', '>=', $date);
            })
            ->first();

        if ($holiday) {
            throw new CheckInFailed($holiday->typeLabel() . ': ' . $holiday->name);
        }

        $today = (int) $at->isoWeekday();
        $workingLocations = $locations->filter(
            fn (OfficeLocation $location) => in_array($today, self::workDays($location), true)
        );

        if ($workingLocations->isEmpty()) {
            // Karyawan tanpa kantor tetap boleh dinas luar / absen darurat mengikuti hari kerja global.
            if ($type === Attendance::TYPE_OFFICE && ! $emergency || $locations->isNotEmpty()) {
                throw new CheckInFailed(self::DAY_NAMES[$today] . ' adalah hari libur kantor.');
            }

            if (! in_array($today, self::workDays(), true)) {
                throw new CheckInFailed(self::DAY_NAMES[$today] . ' adalah hari libur kantor.');
            }
        }

        $location = null;
        $distance = null;

        if ($emergency) {
            // Absen darurat dari web: tanpa cek GPS/radius.
            $location = $workingLocations->first() ?? $locations->first();
            $distance = 0;
            if ($latitude == 0.0 && $longitude == 0.0 && $location) {
                $latitude = (float) ($location->latitude ?? 0);
                $longitude = (float) ($location->longitude ?? 0);
            }
        } elseif ($type === Attendance::TYPE_OFFICE) {
            $nearest = null;
            $nearestDistance = INF;
            $matched = null;
            $matchedDistance = INF;

            foreach ($workingLocations as $candidate) {
                $candidateDistance = self::distanceInMeters(
                    $latitude,
                    $longitude,
                    (float) $candidate->latitude,
                    (float) $candidate->longitude
                );

                if ($candidateDistance < $nearestDistance) {
                    $nearest = $candidate;
                    $nearestDistance = $candidateDistance;
                }

                if ($candidateDistance <= (int) $candidate->radius_m && $candidateDistance < $matchedDistance) {
                    $matched = $candidate;
                    $matchedDistance = $candidateDistance;
                }
            }

            if (! $matched || ! $nearest) {
                throw new CheckInFailed(sprintf(
                    'Absen ditolak: %s m dari titik kantor terdekat, maksimal %s m.',
                    number_format($nearestDistance, 0, ',', '.'),
                    number_format((int) $nearest->radius_m, 0, ',', '.')
                ));
            }

            $location = $matched;
            $distance = $matchedDistance;
        } else {
            // Dinas luar: tanpa batas radius, cukup catat kantor terdekat untuk laporan.
            foreach ($workingLocations as $candidate) {
                $candidateDistance = self::distanceInMeters(
                    $latitude,
                    $longitude,
                    (float) $candidate->latitude,
                    (float) $candidate->longitude
                );

                if ($distance === null || $candidateDistance < $distance) {
                    $location = $candidate;
                    $distance = $candidateDistance;
                }
            }
        }

        return DB::transaction(function () use (
            $employee,
            $location,
            $latitude,
            $longitude,
            $at,
            $date,
            $type,
            $fieldNote,
            $emergency,
            $statusOverride,
            $source,
            $distance
        ) {
            // Kunci baris karyawan agar dua permintaan bersamaan tidak
            // sama-sama lolos pengecekan lalu tercatat dua kali.
            Employee::whereKey($employee->id)->lockForUpdate()->first();

            $workStarts = self::workStarts($location, $employee);
            $workStart = self::nearestWorkStart($location, $at, $employee);
            $maxCheckIns = self::maxCheckInsPerDay($location, $employee);

            $todayAttendances = Attendance::query()
                ->with('officeLocation')
                ->where('employee_id', $employee->id)
                ->where('date', $date)
                ->orderBy('check_in_time')
                ->get();

            if ($todayAttendances->count() >= $maxCheckIns) {
                throw new CheckInFailed(sprintf(
                    '%s sudah absen %d kali hari ini (maksimal %d shift).',
                    $employee->name,
                    $todayAttendances->count(),
                    $maxCheckIns
                ));
            }

            // Tentukan shift dari jam yang sudah lewat, bukan sekadar yang
            // paling dekat, supaya absen kedua di antara dua shift ditolak.
            $currentShift = self::shiftForTime($workStarts, $at);

            $sameShift = $todayAttendances->contains(function (Attendance $existing) use ($employee, $currentShift) {
                $existingStarts = self::workStarts($existing->officeLocation, $employee);

                return self::shiftForTime($existingStarts, $existing->check_in_time) === $currentShift;
            });

            if ($sameShift) {
                $shiftIndex = array_search($currentShift, $workStarts, true);
                $shiftLabel = $shiftIndex === false
                    ? $currentShift
                    : 'shift '.($shiftIndex + 1).' ('.$currentShift.')';

                throw new CheckInFailed(sprintf(
                    '%s sudah absen untuk %s. Silakan absen di shift berikutnya.',
                    $employee->name,
                    $shiftLabel
                ));
            }

            // Dinas luar selalu Hadir. Absen darurat memakai pilihan admin (default Hadir).
            if ($type === Attendance::TYPE_FIELD) {
                $status = 'present';
            } elseif ($emergency) {
                $status = in_array($statusOverride, ['present', 'late'], true)
                    ? $statusOverride
                    : 'present';
            } else {
                $status = $at->format('H:i') > $workStart ? 'late' : 'present';
            }

            $locationName = $type === Attendance::TYPE_FIELD
                ? $this->geocoder->placeName($latitude, $longitude)
                : null;

            return Attendance::create([
                'employee_id' => $employee->id,
                'office_location_id' => $location?->id,
                'date' => $date,
                'check_in_time' => $at->format('H:i:s'),
                'status' => $status,
                'attendance_type' => $type,
                'latitude' => $latitude,
                'longitude' => $longitude,
                'distance_m' => $distance === null ? 0 : (int) round($distance),
                'field_note' => $fieldNote,
                'location_name' => $locationName,
                'source' => $source,
            ]);
        });
    }

    public static function distanceInMeters(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return 2 * 6371000 * asin(min(1, sqrt($a)));
    }
}
