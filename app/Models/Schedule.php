<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Schedule extends Model
{
    protected $fillable = [
        'user_id',
        'course_code',
        'subject_name',
        'room',
        'day',
        'start_time',
        'end_time',
        'units',
        'school_year',
        'semester',
        'instructor',
    ];

    protected $appends = ['subject_code', 'time_start', 'time_end'];

    public function getSubjectCodeAttribute(): string
    {
        return $this->course_code;
    }

    public function getTimeStartAttribute(): string
    {
        return $this->start_time;
    }

    public function getTimeEndAttribute(): string
    {
        return $this->end_time;
    }

    public function user() {
        return $this->belongsTo(User::class);
    }

    // Reusable filter for the current semester
    public function scopeCurrentSemester($query, ?string $schoolYear = null, ?string $semester = null)
    {
        $schoolYear ??= config('app.current_school_year', '2025-2026');
        $semester ??= config('app.current_semester', '1st');

        return $query->where('school_year', $schoolYear)
                     ->where('semester', $semester);
    }

    // Reusable filter for a specific day
    public function scopeForDay($query, $day)
    {
        // Adjust 'day' if your database column is named 'days'
        return $query->where('day', $day);
    }
}
