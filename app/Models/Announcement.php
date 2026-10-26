<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Announcement extends Model
{
    // Only these fields can be mass-assigned via create() or update()
    protected $fillable = [
        'user_id', 'title', 'body', 'category', 'priority', 'is_pinned', 'expires_at'
    ];

    // Automatically converts DB values to PHP types[cite: 2]
    protected $casts = [
        'is_pinned' => 'boolean',
        'expires_at' => 'datetime',
    ];

    // Relationship: This announcement belongs to one user[cite: 2]
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
    
    // Query Scope: Reusable filter for active announcements[cite: 2]
    public function scopeActive($query)
    {
        return $query->where(function ($q) {
            $q->whereNull('expires_at')
              ->orWhere('expires_at', '>', now());
        });
    }

    // Reusable filter for the category column
    public function scopeByCategory($query, $category)
    {
        return $query->where('category', $category);
    }

    // Reusable filter for the is_pinned column
    public function scopePinned($query)
    {
        return $query->where('is_pinned', true);
    }
}