<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Grade extends Model
{
    protected $fillable = [
        'user_id',
        'subject_code',
        'subject_name',
        'midterm_grade',
        'final_grade',
        'remarks',
        'semester',
        'school_year',
    ];

    protected function casts(): array
    {
        return [
            'midterm_grade' => 'float',
            'final_grade' => 'float',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeForTerm($query, ?string $schoolYear = null, ?string $semester = null)
    {
        if ($schoolYear !== null && $schoolYear !== '') {
            $query->where('school_year', $schoolYear);
        }
        if ($semester !== null && $semester !== '') {
            $query->where('semester', $semester);
        }

        return $query;
    }
}
