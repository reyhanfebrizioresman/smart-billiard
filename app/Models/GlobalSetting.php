<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GlobalSetting extends Model
{
    protected $fillable = [
        'warning_before_minutes',
        'blink_pattern',
        'beep_pattern',
    ];

    protected $casts = [
        'blink_pattern' => 'array',
        'beep_pattern' => 'array',
    ];
}
