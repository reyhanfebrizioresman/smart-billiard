<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\DeviceChannel;

class Device extends Model
{
    protected $fillable = [
        'name',
        'mac_address',
        'ip_address',
        'location',
        'max_channels',
        'status',
        'last_seen_at',
    ];

    protected $casts = [
        'last_seen_at' => 'datetime',
    ];

    public function channels()
    {
        return $this->hasMany(DeviceChannel::class);
    }
}
