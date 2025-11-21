<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Booking;
use App\Models\DeviceChannel;

class Table extends Model
{
    protected $fillable = [
        'name',
        'hourly_price',
    ];

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    public function deviceChannel()
    {
        return $this->hasOne(DeviceChannel::class);
    }
}
