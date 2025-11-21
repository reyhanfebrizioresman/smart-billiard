<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Command;

class CommandController extends Controller
{
    public function index(Request $request, $deviceId)
    {
        $since = $request->query('since', 0);

        $commands = Command::where('device_id', $deviceId)
            ->where('id', '>', $since)
            ->where('is_executed', false)
            ->orderBy('id', 'asc')
            ->get()
            ->map(function ($command) {
                return [
                    'id' => $command->id,
                    'channel' => $command->channel_number,
                    'action' => $command->action,
                    'payload' => $command->payload,
                ];
            });

        return response()->json($commands);
    }
}
