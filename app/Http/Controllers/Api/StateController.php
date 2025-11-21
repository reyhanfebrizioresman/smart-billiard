<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Device;

class StateController extends Controller
{
    public function store(Request $request, $deviceId)
    {
        $request->validate([
            'channel' => 'required|integer',
            'state' => 'required|string', // ON, OFF
            'remaining_seconds' => 'nullable|integer',
        ]);

        // Log the state update or update session
        // For now, we just return success as the ESP manages the timer logic
        // We could update the 'last_seen_at' of the device here too

        $device = Device::find($deviceId);
        if ($device) {
            $device->update(['last_seen_at' => now()]);
        }

        return response()->json(['status' => 'ok']);
    }
}
