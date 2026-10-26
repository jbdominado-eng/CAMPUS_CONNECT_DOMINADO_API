<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EventRsvp extends Model
{
    protected $table = 'event_rsvps';
    
    // Disable default timestamps if you used current_timestamp in migration
    public $timestamps = false; 

    protected $fillable = [
        'user_id', 'event_id', 'status', 'rsvp_at'
    ];
}