<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Table;

class Booking extends Model
{
    protected $fillable = [
        'table_id',
        'customer_name',
        'start_time',
        'duration_minutes',
        'end_time',
        'warning_at',
        'status',
        'actual_end_time',
    ];

    protected $casts = [
        'start_time' => 'datetime',
        'end_time' => 'datetime',
        'warning_at' => 'datetime',
        'actual_end_time' => 'datetime',
    ];

    public function table()
    {
        return $this->belongsTo(Table::class);
    }

    protected static function boot()
    {
        parent::boot();

        static::created(function ($booking) {
            if ($booking->table && $booking->table->deviceChannel) {
                $channel = $booking->table->deviceChannel;
                
                // Generate ON command
                \App\Models\Command::create([
                    'device_id' => $channel->device_id,
                    'channel_number' => $channel->channel_number,
                    'action' => 'ON',
                    'payload' => [
                        'until' => $booking->end_time->toIso8601String(),
                        'warn_at' => $booking->warning_at ? $booking->warning_at->toIso8601String() : null,
                        'duration' => $booking->duration_minutes * 60,
                    ],
                ]);
            }
        });
    }
}
