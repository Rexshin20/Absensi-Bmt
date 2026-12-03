<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\URL;

class Attendance extends Model
{
    public const TYPE_OFFICE = 'office';

    public const TYPE_FIELD = 'field';

    public const STATUSES = [
        'present' => 'Hadir',
        'late' => 'Terlambat',
    ];

    public const SOURCES = [
        'web' => 'Web',
        'android' => 'Android',
    ];

    public const TYPES = [
        self::TYPE_OFFICE => 'Kantor',
        self::TYPE_FIELD => 'Dinas Luar',
    ];

    protected $fillable = [
        'employee_id',
        'office_location_id',
        'date',
        'check_in_time',
        'status',
        'attendance_type',
        'latitude',
        'longitude',
        'distance_m',
        'field_note',
        'location_name',
        'photo_path',
        'source',
    ];

    protected $casts = [
        'date' => 'date',
        'check_in_time' => 'datetime:H:i',
        'latitude' => 'float',
        'longitude' => 'float',
        'distance_m' => 'integer',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function officeLocation(): BelongsTo
    {
        return $this->belongsTo(OfficeLocation::class);
    }

    public function statusLabel(): string
    {
        if ($this->isFieldDuty()) {
            return 'Dinas Luar';
        }

        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function locationLabel(): string
    {
        if ($this->isFieldDuty()) {
            return $this->location_name ?: 'Lokasi GPS';
        }

        return $this->officeLocation?->name ?? '—';
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->attendance_type] ?? self::TYPES[self::TYPE_OFFICE];
    }

    public function isFieldDuty(): bool
    {
        return $this->attendance_type === self::TYPE_FIELD;
    }

    public function sourceLabel(): string
    {
        return self::SOURCES[$this->source] ?? $this->source;
    }

    public function photoUrl(): ?string
    {
        if (! $this->photo_path) {
            return null;
        }

        return URL::temporarySignedRoute(
            'attendance.photo',
            now()->addHours(6),
            ['attendance' => $this->id]
        );
    }
}
