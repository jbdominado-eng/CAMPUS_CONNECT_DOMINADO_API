<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Notification extends Model
{
    protected $fillable = ['user_id', 'title', 'message', 'type', 'read_at', 'action_url'];

    protected $appends = ['is_read'];
    
    protected $casts = [
        'read_at' => 'datetime',
    ];

    public function getIsReadAttribute(): bool
    {
        return $this->read_at !== null;
    }

    public function user() {
        return $this->belongsTo(User::class);
    }

    // Reusable filter for unread notifications
    public function scopeUnread($query)
    {
        return $query->whereNull('read_at');
    }

    // Reusable filter for notification types
    public function scopeByType($query, $type)
    {
        return $query->where('type', $type);
    }

    // Method to mark notification as read
    public function markAsRead()
    {
        $this->update([
            'read_at' => now()
        ]);
    }
}
