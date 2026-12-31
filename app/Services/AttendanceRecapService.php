<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\LeaveRequest;
use App\Models\OfficeLocation;
use App\Support\WorkingDayCalculator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class AttendanceRecapService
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

    private const DAILY_ALLOWANCE = 5000;

    private const OFFICE_ORDER = [
        'KANTOR PUSAT',
        'KANTOR SENORI',
        'KANTOR RENGEL',
        'KANTOR PRAMBON TERGAYANG',
    ];

    /** Nama kantor di database yang dipetakan ke urutan baku laporan. */
    private const OFFICE_ALIASES = [
        'PUSAT' => 'KANTOR PUSAT',
        'SENORI' => 'KANTOR SENORI',
        'RENGEL' => 'KANTOR RENGEL',
        'KANTOR TOMERTO' => 'KANTOR RENGEL',
        'TOMERTO' => 'KANTOR RENGEL',
        'PRAMBON' => 'KANTOR PRAMBON TERGAYANG',
        'PRAMBON TERGAYANG' => 'KANTOR PRAMBON TERGAYANG',
        'KANTOR PRAMBON' => 'KANTOR PRAMBON TERGAYANG',
    ];

    /** Urutan baku nama santri per kantor (bukan urutan abjad). */
    private const NAME_ORDER = [
        'KANTOR PUSAT' => [
            'Sudiono', 'Sutikno', 'Nurul Chasanah', 'Puji Astutik', 'Sumiyati',
            "Umi Masmu'ah", 'Genduk Suryawati', 'Abdur Rohman', 'Nisa Fitrianingwarih',
            'Arum Puspa Maharani', 'Nuraeni', 'Novita Nuraini', 'Bibik Narsih',
            'Nur Apianti', 'Dewi Suwatiningsih', 'Ina Sholihah', 'Anista Dewi Fitriana',
            'Deni Saputra', 'Moh. Khoirun Nafis', 'Isna Ainun Safitri',
        ],
        'KANTOR SENORI' => [
            'Afiyatin', 'Indah Ayu Lestari', 'Pina Febriana', 'Siti Qomariyah', 'Rusmiyatin',
        ],
        'KANTOR RENGEL' => [
            'Lusi Dwi Rahmawati', 'Fitriana', 'Muhammad Ahyar Rosyidi', 'Cinta Devi Nur Ramadhani',
        ],
        'KANTOR PRAMBON TERGAYANG' => [
            'Ririn Luriana', 'Rofi Andari Dwi Astutik', 'Sikka Ayu Prasetya', 'Ratna Della Romadhoni',
        ],
    ];

    /** Variasi ejaan di database yang disamakan dengan daftar baku. */
    private const NAME_ALIASES = [
        'NURAINI' => 'NURAENI',
        'NURAPIANTI' => 'NUR APIANTI',
        'ANISTA DWI FITRIANA' => 'ANISTA DEWI FITRIANA',
        'PINA FEBRIYANA' => 'PINA FEBRIANA',
        'SITI QHOMARIYAH' => 'SITI QOMARIYAH',
        'RUSMIATIN' => 'RUSMIYATIN',
        'ROVI ANDARI DWI ASTUTIK' => 'ROFI ANDARI DWI ASTUTIK',
        'SIKKA AYU ROMADHONI' => 'SIKKA AYU PRASETYA',
    ];

    public static function periodOptions(): array
    {
        $dates = array_filter([
            Attendance::min('date'),
            LeaveRequest::min('start_date'),
        ]);

        $first = $dates === [] ? null : Carbon::parse(min($dates));
        $firstYear = $first?->year ?? now()->year;
        $firstMonth = $first?->month ?? 1;
        $today = now();

        $years = range($firstYear, max($firstYear, $today->year));
        $months = [];

        foreach ($years as $year) {
            $from = $year === $firstYear ? $firstMonth : 1;
            $to = $year === $today->year ? max($from, $today->month) : 12;

            $months[$year] = range($from, $to);
        }

        return [
            'recapYears' => $years,
            'recapMonths' => $months,
            'recapMonthNames' => array_values(self::MONTHS),
        ];
    }

    public function build(?string $month, ?int $locationId): array
    {
        $month = $month ?: now()->format('Y-m');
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

        $office = $locationId ? OfficeLocation::find($locationId) : null;

        $employees = Employee::query()
            ->where('is_active', true)
            ->with('officeLocations')
            ->when($locationId, function ($query) use ($locationId) {
                $query->where(function ($query) use ($locationId) {
                    $query->where('office_location_id', $locationId)
                        ->orWhereHas('officeLocations', fn ($query) => $query->where('office_locations.id', $locationId));
                });
            })
            ->orderBy('name')
            ->get();

        $employeeIds = $employees->pluck('id');

        $attendances = Attendance::query()
            ->with('officeLocation')
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->whereIn('employee_id', $employeeIds)
            ->get()
            ->groupBy('employee_id');

        $leaves = LeaveRequest::with('leaveType')
            ->where('status', 'approved')
            ->whereIn('employee_id', $employeeIds)
            ->where('start_date', '<=', $end->toDateString())
            ->where('end_date', '>=', $start->toDateString())
            ->get()
            ->groupBy('employee_id');

        $groups = $this->sortGroups($office
            ? [['label' => $office->name, 'office' => $office, 'members' => $employees]]
            : $this->groupByOffice($employees));

        $groupedRows = [];

        foreach ($groups as $group) {
            $groupWorkDays = AttendanceService::workDays($group['office']);
            $periodWorkDays = WorkingDayCalculator::count($start, $end, $groupWorkDays);
            $rows = [];

            foreach ($group['members']->values() as $index => $employee) {
                $from = $start->copy();
                if ($employee->join_date && $employee->join_date->gt($from)) {
                    $from = $employee->join_date->copy();
                }

                $workDays = $from->gt($end) ? 0 : WorkingDayCalculator::count($from, $end, $groupWorkDays);

                $records = $attendances->get($employee->id, collect());
                $recordsByDate = $records
                    ->sortBy(fn (Attendance $record) => $record->check_in_time->format('H:i:s')
                        .'-'.str_pad((string) $record->id, 10, '0', STR_PAD_LEFT))
                    ->groupBy(fn (Attendance $record) => $record->date->toDateString())
                    ->sortKeys();

                // Tepat waktu, terlambat, dan uang kehadiran dihitung per kali absen (shift).
                // Tidak masuk tetap dihitung per hari kerja.
                $present = $records->where('status', 'present')->count();
                $late = $records->where('status', 'late')->count();
                $attendedDays = $recordsByDate->count();
                $absent = max(0, $workDays - $attendedDays);

                $leaveDays = 0;
                $leaveDetails = [];

                foreach ($leaves->get($employee->id, collect()) as $leave) {
                    $days = WorkingDayCalculator::count(
                        $leave->start_date->max($from),
                        $leave->end_date->min($end),
                        $groupWorkDays
                    );

                    if ($days > 0) {
                        $name = $leave->leaveType?->name ?? 'Izin';
                        $leaveDetails[$name] = ($leaveDetails[$name] ?? 0) + $days;
                        $leaveDays += $days;
                    }
                }

                $notes = [];
                foreach ($leaveDetails as $name => $days) {
                    $notes[] = $name.' '.$days.' hari';
                }

                $unexplained = max(0, $absent - $leaveDays);
                if ($unexplained > 0) {
                    $notes[] = 'tanpa keterangan '.$unexplained.' hari';
                }

                if ($absent > 0 && $notes === []) {
                    $notes[] = 'tanpa keterangan '.$absent.' hari';
                }

                // Tandai hari dengan absen lebih dari sekali (mis. 2 shift / lembur) beserta jamnya.
                $multipleCheckInDates = $recordsByDate->filter(fn (Collection $dayRecords) => $dayRecords->count() > 1);

                foreach ($multipleCheckInDates->groupBy->count()->sortKeys() as $count => $dates) {
                    $timeDetails = $dates
                        ->map(fn (Collection $dayRecords) => $dayRecords->first()->date->format('d/m')
                            .': '.$dayRecords->map(fn (Attendance $record) => $record->check_in_time->format('H:i'))->implode(', '))
                        ->implode('; ');

                    $notes[] = $dates->count().' hari absen '.$count.'x ('.$timeDetails.')';
                }

                $note = implode(', ', $notes);

                // Uang kehadiran dihitung per absen tepat waktu, baik kantor
                // maupun dinas luar. Absen kantor hanya dihitung kalau
                // lokasinya diberi tanda "dapat uang kehadiran".
                $allowanceCount = $records
                    ->filter(fn (Attendance $record) => $record->status === 'present'
                        && ($record->isFieldDuty() || $record->officeLocation?->gives_allowance !== false))
                    ->count();
                $allowance = $allowanceCount * self::DAILY_ALLOWANCE;

                $rows[] = [
                    'no' => $index + 1,
                    'name' => $employee->name,
                    'present' => $present,
                    'late' => $late,
                    'absent' => $absent,
                    'check_ins' => $records->count(),
                    'uang_perhari' => $allowance,
                    'uangPerHari' => $allowance,
                    'allowance' => $allowance,
                    'daily_allowance' => $allowance,
                    'money' => $allowance,
                    'total_allowance' => $allowance,
                    'note' => $note,
                ];
            }

            $groupedRows[] = [
                'label' => $group['label'],
                'workDays' => $periodWorkDays,
                // Lokasi tanpa uang kehadiran tidak menampilkan kolom uang.
                'givesAllowance' => $group['office']?->gives_allowance ?? true,
                'rows' => $rows,
            ];
        }

        return [
            'month' => $month,
            'periodLabel' => self::MONTHS[(int) $start->month].' '.$start->year,
            'endDateLabel' => strtoupper($end->day.' '.self::MONTHS[(int) $end->month].' '.$end->year),
            'officeLabel' => $office?->name ?? 'Semua lokasi kantor',
            'locationId' => $locationId,
            'cutoffLabel' => $cutoffLabel,
            'groups' => $groupedRows,
            'generatedAt' => now()->format('d/m/Y H:i'),
        ];
    }

    /**
     * Laporan harian: kehadiran seluruh karyawan aktif pada satu tanggal,
     * dikelompokkan per kantor seperti rekap bulanan.
     */
    public function buildDaily(?string $date, ?int $locationId): array
    {
        $day = Carbon::createFromFormat('Y-m-d', $date ?: now()->toDateString())->startOfDay();
        $dateString = $day->toDateString();
        $office = $locationId ? OfficeLocation::find($locationId) : null;

        $holiday = Holiday::query()
            ->where('start_date', '<=', $dateString)
            ->where(function ($query) use ($dateString) {
                $query->whereNull('end_date')
                    ->orWhere('end_date', '>=', $dateString);
            })
            ->first();

        $employees = Employee::query()
            ->where('is_active', true)
            ->with(['officeLocation', 'officeLocations'])
            ->when($locationId, function ($query) use ($locationId) {
                $query->where(function ($query) use ($locationId) {
                    $query->where('office_location_id', $locationId)
                        ->orWhereHas('officeLocations', fn ($query) => $query->where('office_locations.id', $locationId));
                });
            })
            ->orderBy('name')
            ->get();

        $employeeIds = $employees->pluck('id');

        $attendances = Attendance::query()
            ->with('officeLocation')
            ->where('date', $dateString)
            ->whereIn('employee_id', $employeeIds)
            ->orderBy('check_in_time')
            ->orderBy('id')
            ->get()
            ->groupBy('employee_id');

        $leaves = LeaveRequest::with('leaveType')
            ->where('status', 'approved')
            ->whereIn('employee_id', $employeeIds)
            ->where('start_date', '<=', $dateString)
            ->where('end_date', '>=', $dateString)
            ->get()
            ->groupBy('employee_id');

        $groups = $this->sortGroups($office
            ? [['label' => $office->name, 'office' => $office, 'members' => $employees]]
            : $this->groupByOffice($employees));

        $groupedRows = [];
        $summary = [
            'present' => 0,
            'late' => 0,
            'absent' => 0,
            'records' => 0,
            'allowance' => 0,
        ];

        foreach ($groups as $group) {
            $groupWorkDays = AttendanceService::workDays($group['office']);
            $isWorkDay = $holiday === null && in_array($day->isoWeekday(), $groupWorkDays, true);
            $rows = [];

            foreach ($group['members']->values() as $index => $employee) {
                $records = $attendances->get($employee->id, collect());
                $joined = ! $employee->join_date || $employee->join_date->lte($day);
                $expected = $isWorkDay && $joined;

                $locations = [];
                foreach ($records as $record) {
                    if ($record->isFieldDuty()) {
                        $label = trim(($record->location_name ?: 'Dinas Luar')
                            .($record->field_note ? ' — '.$record->field_note : ''));
                    } else {
                        $label = $record->officeLocation?->name ?? '';
                    }

                    if ($label !== '') {
                        $locations[$label] = true;
                    }
                }

                $presentCount = $records->where('status', 'present')->count();
                $lateCount = $records->where('status', 'late')->count();

                if ($records->isNotEmpty()) {
                    if ($presentCount > 0 && $lateCount > 0) {
                        $statusKey = 'late';
                        $statusLabel = 'Hadir, Terlambat';
                    } elseif ($lateCount > 0) {
                        $statusKey = 'late';
                        $statusLabel = 'Terlambat';
                    } else {
                        $statusKey = 'present';
                        $statusLabel = 'Hadir';
                    }
                } elseif ($expected) {
                    $statusKey = 'absent';
                    $statusLabel = 'Belum absen';
                } else {
                    $statusKey = 'off';
                    $statusLabel = 'Libur';
                }

                $notes = [];

                if ($statusKey === 'absent') {
                    $leaveNames = $leaves->get($employee->id, collect())
                        ->map(fn (LeaveRequest $leave) => $leave->leaveType?->name ?? 'Izin')
                        ->unique()
                        ->values();

                    $notes[] = $leaveNames->isNotEmpty()
                        ? $leaveNames->implode(', ')
                        : 'tanpa keterangan';
                } elseif ($statusKey === 'off' && $holiday) {
                    $notes[] = $holiday->typeLabel().': '.$holiday->name;
                }

                if ($records->count() > 1) {
                    $times = $records->map(fn (Attendance $record) => $record->check_in_time->format('H:i'))->implode(', ');
                    $notes[] = 'absen '.$records->count().'x ('.$times.')';
                }

                // Uang kehadiran dihitung per absen tepat waktu, sama seperti rekap bulanan.
                $allowanceCount = $records
                    ->filter(fn (Attendance $record) => $record->status === 'present'
                        && ($record->isFieldDuty() || $record->officeLocation?->gives_allowance !== false))
                    ->count();
                $allowance = $allowanceCount * self::DAILY_ALLOWANCE;

                $rows[] = [
                    'no' => $index + 1,
                    'name' => $employee->name,
                    'times' => $records->map(fn (Attendance $record) => $record->check_in_time->format('H:i'))->implode(', '),
                    'check_in_count' => $records->count(),
                    'status' => $statusLabel,
                    'status_key' => $statusKey,
                    'location' => implode(', ', array_keys($locations)),
                    'allowance' => $allowance,
                    'note' => implode(', ', $notes),
                ];

                $summary['present'] += $presentCount;
                $summary['late'] += $lateCount;
                if ($statusKey === 'absent') {
                    $summary['absent']++;
                }

                $summary['records'] += $records->count();
                $summary['allowance'] += $allowance;
            }

            $groupedRows[] = [
                'label' => $group['label'],
                // Lokasi tanpa uang kehadiran tidak menampilkan kolom uang.
                'givesAllowance' => $group['office']?->gives_allowance ?? true,
                'isWorkDay' => $isWorkDay,
                'rows' => $rows,
            ];
        }

        $dateLabel = self::DAY_NAMES[$day->isoWeekday()].', '.$day->day.' '.self::MONTHS[$day->month].' '.$day->year;

        return [
            'date' => $dateString,
            'dateLabel' => $dateLabel,
            'dateLabelUpper' => mb_strtoupper($dateLabel),
            'officeLabel' => $office?->name ?? 'Semua lokasi kantor',
            'locationId' => $locationId,
            'holidayLabel' => $holiday ? $holiday->typeLabel().': '.$holiday->name : null,
            'groups' => $groupedRows,
            'summary' => $summary,
            'generatedAt' => now()->format('d/m/Y H:i'),
        ];
    }

    private function sortGroups(array $groups): array
    {
        foreach ($groups as &$group) {
            $label = self::canonicalOffice($group['label']);

            $group['label'] = $label;
            $group['members'] = $this->sortMembers($group['members'], self::NAME_ORDER[$label] ?? []);
        }
        unset($group);

        usort($groups, function (array $a, array $b): int {
            $rankA = self::officeRank($a['label']);
            $rankB = self::officeRank($b['label']);

            return ($rankA <=> $rankB) ?: strcasecmp($a['label'], $b['label']);
        });

        return $groups;
    }

    public static function canonicalOffice(string $label): string
    {
        $key = preg_replace('/\s+/', ' ', strtoupper(trim($label))) ?? '';

        return self::OFFICE_ALIASES[$key] ?? $key;
    }

    public static function officeRank(string $label): int
    {
        $index = array_search($label, self::OFFICE_ORDER, true);

        return $index === false ? count(self::OFFICE_ORDER) : $index;
    }

    private function sortMembers(Collection $members, array $order): Collection
    {
        $ranks = [];

        foreach ($order as $index => $name) {
            $ranks[self::normalizeName($name)] = $index;
        }

        return $members->sort(function ($a, $b) use ($ranks): int {
            $rankA = $ranks[self::normalizeName($a->name)] ?? PHP_INT_MAX;
            $rankB = $ranks[self::normalizeName($b->name)] ?? PHP_INT_MAX;

            return ($rankA <=> $rankB) ?: strcasecmp($a->name, $b->name);
        })->values();
    }

    public static function normalizeName(string $name): string
    {
        $upper = preg_replace('/\s+/', ' ', strtoupper(trim($name))) ?? '';
        $upper = self::NAME_ALIASES[$upper] ?? $upper;

        return preg_replace('/[^A-Z0-9]/', '', $upper) ?? '';
    }

    /** Peringkat nama santri dalam satu kantor, mengikuti urutan baku rekap. */
    public static function nameRank(string $name, string $officeLabel): int
    {
        $ranks = [];

        foreach (self::NAME_ORDER[self::canonicalOffice($officeLabel)] ?? [] as $index => $canonical) {
            $ranks[self::normalizeName($canonical)] = $index;
        }

        return $ranks[self::normalizeName($name)] ?? PHP_INT_MAX;
    }

    private function groupByOffice(Collection $employees): array
    {
        $groups = [];

        foreach (OfficeLocation::orderBy('id')->get() as $office) {
            $members = $employees->filter(function ($employee) use ($office) {
                $primaryId = $employee->office_location_id ?? $employee->officeLocations->first()?->id;

                return (string) $primaryId === (string) $office->id;
            });

            if ($members->isNotEmpty()) {
                $groups[] = ['label' => $office->name, 'office' => $office, 'members' => $members];
            }
        }

        $withoutOffice = $employees->filter(
            fn ($employee) => $employee->office_location_id === null && $employee->officeLocations->isEmpty()
        );

        if ($withoutOffice->isNotEmpty()) {
            $groups[] = ['label' => 'Tanpa lokasi kantor', 'office' => null, 'members' => $withoutOffice];
        }

        return $groups;
    }
}
