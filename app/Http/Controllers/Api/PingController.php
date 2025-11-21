<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Device;
use Illuminate\Http\Request;

class PingController extends Controller
{
    public function ping(Device $device)
    {
        if (!$device->ip_address) {
            return response()->json([
                'success' => false,
                'message' => 'Device has no IP address. Please wait for device to connect.',
            ], 400);
        }

        $ip = $device->ip_address;
        
        // Test HTTP connectivity instead of ICMP ping
        // ESP32 might not respond to ICMP, but it can respond to HTTP
        try {
            $response = \Illuminate\Support\Facades\Http::timeout(3)->get("http://{$ip}");
            $isReachable = true;
        } catch (\Exception $e) {
            // Even if HTTP fails, check if device recently connected
            $lastSeen = $device->last_seen_at;
            $isReachable = $lastSeen && $lastSeen->diffInMinutes(now()) < 30; // 30 minutes timeout
        }
        
        return response()->json([
            'success' => $isReachable,
            'message' => $isReachable 
                ? "Device is reachable (last seen: " . ($device->last_seen_at?->diffForHumans() ?? 'never') . ")" 
                : "Device is not reachable at {$ip}",
            'ip_address' => $ip,
            'status' => $device->status,
            'last_seen' => $device->last_seen_at?->diffForHumans(),
        ]);
    }
}
