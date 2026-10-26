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

    // Computed attributes for Module 12 Controller
    public function getRsvpCountAttribute()
    {
        return $this->attendees()->count();
    }

    public function getSeatsAvailableAttribute()
    {
        return max(0, $this->capacity - $this->rsvp_count);
    }

    public function getIsFullAttribute()
    {
        return $this->seats_available <= 0;
    }
}