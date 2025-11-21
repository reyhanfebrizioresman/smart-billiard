<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\DeviceChannel; // Added this line

class LampSession extends Model
{
    protected $fillable = [
        'device_channel_id',
        'start_time',
        'end_time',
        'duration_seconds',
    ];

    protected $casts = [
        'start_time' => 'datetime',
        'end_time' => 'datetime',
    ];

    public function channel()
    {
        return $this->belongsTo(DeviceChannel::class, 'device_channel_id');
    }
}
