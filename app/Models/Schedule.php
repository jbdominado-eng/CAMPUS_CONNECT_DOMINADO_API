<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Schedule extends Model
{
    protected $fillable = ['user_id', 'course_code', 'subject_name', 'room', 'day', 'start_time', 'end_time'];

    public function user() {
        return $this->belongsTo(User::class);
    }

    // Reusable filter for the current semester
    public function scopeCurrentSemester($query)
    {
        // If your database has 'semester' and 'school_year' columns, you would filter them here.
        // For now, we will just return the query so the controller doesn't crash.
        return $query;
    }

    // Reusable filter for a specific day
    public function scopeForDay($query, $day)
    {
        // Adjust 'day' if your database column is named 'days'
        return $query->where('day', $day);
    }
}
