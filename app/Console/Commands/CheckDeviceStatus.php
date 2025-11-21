<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class CheckDeviceStatus extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'devices:check-status';

    protected $description = 'Check and update device online/offline status';

    public function handle()
    {
        $timeout = 2; // minutes
        $threshold = now()->subMinutes($timeout);

        $offlineDevices = \App\Models\Device::where('status', 'online')
            ->where('last_seen_at', '<', $threshold)
            ->update(['status' => 'offline']);

        $this->info("Updated {$offlineDevices} devices to offline status.");
    }
}
