<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Device;
use App\Models\GlobalSetting;

class ConfigController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'mac' => 'required|string',
        ]);

        $device = Device::where('mac_address', $request->mac)->first();

        if (!$device) {
            return response()->json(['error' => 'Device not found'], 404);
        }

        $ipAddress = $request->input('ip', $request->header('X-Forwarded-For', $request->ip()));
        
        // Only update IP if it's a valid local IP (not Docker internal)
        $updateData = [
            'last_seen_at' => now(),
            'status' => 'online',
        ];
        
        // Only update IP if it's provided and not a Docker internal IP
        if ($request->has('ip') && !empty($request->input('ip'))) {
            $updateData['ip_address'] = $request->input('ip');
        } elseif (!str_starts_with($ipAddress, '192.168.65.')) {
            $updateData['ip_address'] = $ipAddress;
        }
        
        $device->update($updateData);

        // Log connection
        \App\Models\DeviceLog::create([
            'device_id' => $device->id,
            'event_type' => 'config_fetch',
            'ip_address' => $ipAddress,
            'description' => 'Device fetched configuration',
        ]);

        $channels = $device->channels()->where('is_active', true)->get()->map(function ($channel) {
            return [
                'channel' => $channel->channel_number,
                'gpio' => $channel->gpio_pin,
                'type' => $channel->type,
                'table_id' => $channel->table_id,
                'logic' => $channel->logic_mode,
                'active' => $channel->is_active,
            ];
        });

        $globalSettings = GlobalSetting::first();

        return response()->json([
            'device_id' => $device->id,
            'poll_interval' => 3, // Default poll interval
            'channels' => $channels,
            'global_settings' => [
                'warning_before_minutes' => $globalSettings->warning_before_minutes ?? 10,
                'blink_pattern' => $globalSettings->blink_pattern ?? [500, 500, 500],
                'beep_pattern' => $globalSettings->beep_pattern ?? [300, 300, 1000],
            ],
        ]);
    }
}
