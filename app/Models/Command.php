<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Device;

class Command extends Model
{
    protected $fillable = [
        'device_id',
        'channel_number',
        'action',
        'payload',
        'is_executed',
        'executed_at',
    ];

    protected $casts = [
        'payload' => 'array',
        'is_executed' => 'boolean',
        'executed_at' => 'datetime',
    ];

    public function device()
    {
        return $this->belongsTo(Device::class);
    }
}
