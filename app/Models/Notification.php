<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Notification extends Model
{
    protected $fillable = ['user_id', 'title', 'message', 'read_at'];
    
    protected $casts = [
        'read_at' => 'datetime',
    ];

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
        // Redirecting the search to the 'title' column since 'type' does not exist
        return $query->where('title', 'LIKE', '%' . $type . '%');
    }

    // Method to mark notification as read
    public function markAsRead()
    {
        $this->update([
            'read_at' => now()
        ]);
    }
}
