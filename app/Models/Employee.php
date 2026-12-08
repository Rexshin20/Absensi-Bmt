<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Employee extends Model
{
    protected $fillable = [
        'name',
        'position_id',
        'division_id',
        'office_location_id',
        'work_start_time',
        'work_start_time_2',
        'work_start_time_3',
        'max_check_ins_per_day',
        'phone',
        'join_date',
        'is_active',
    ];

    protected $casts = [
        'join_date' => 'date',
        'is_active' => 'boolean',
        'max_check_ins_per_day' => 'integer',
    ];

    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class);
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    public function officeLocation(): BelongsTo
    {
        return $this->belongsTo(OfficeLocation::class);
    }

    public function officeLocations(): BelongsToMany
    {
        return $this->belongsToMany(OfficeLocation::class, 'employee_office_location')->withTimestamps();
    }

    public function allowedOfficeLocations(): Collection
    {
        $locations = $this->relationLoaded('officeLocations')
            ? $this->officeLocations
            : $this->officeLocations()->get();

        if ($locations->isNotEmpty()) {
            return $locations;
        }

        return $this->officeLocation ? collect([$this->officeLocation]) : collect();
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function leaveRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class);
    }
}
