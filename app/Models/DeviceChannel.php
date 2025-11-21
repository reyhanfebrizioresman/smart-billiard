<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeviceChannel extends Model
{
    protected $fillable = [
        'device_id',
        'channel_number',
        'gpio_pin',
        'type',
        'table_id',
        'logic_mode',
        'is_active',
        'description',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function device()
    {
        return $this->belongsTo(Device::class);
    }

    public function table()
    {
        return $this->belongsTo(Table::class);
    }
}
