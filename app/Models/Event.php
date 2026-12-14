<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Event extends Model
{
    protected $fillable = [
        'user_id', 'title', 'description', 'location', 'date', 
        'time_start', 'time_end', 'category', 'capacity', 
        'status', 'is_free', 'contact_email', 'registration_deadline'
    ];

    protected $casts = [
        'is_free' => 'boolean',
        'date' => 'date',
        'registration_deadline' => 'date',
    ];

    public function organizer() 
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function attendees() 
    {
        return $this->belongsToMany(User::class, 'event_rsvps')
                    ->withPivot('status', 'rsvp_at');
    }

    public function scopeByCategory($query, string $category)
    {
        return $query->where('category', $category);
    }

    public function scopeFree($query)
    {
        return $query->where('is_free', true);
    }

    // Computed attributes for Module 12 Controller
    public function getRsvpCountAttribute(): int
    {
        if (array_key_exists('rsvp_count', $this->attributes)) {
            return (int) $this->attributes['rsvp_count'];
        }

        if ($this->relationLoaded('attendees')) {
            return $this->attendees->where('pivot.status', 'confirmed')->count();
        }

        return $this->attendees()->wherePivot('status', 'confirmed')->count();
    }

    public function getSeatsAvailableAttribute(): int
    {
        return max(0, $this->capacity - $this->rsvp_count);
    }

    public function getIsFullAttribute()
    {
        return $this->seats_available <= 0;
    }
}