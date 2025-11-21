<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Create Admin User
        \App\Models\User::factory()->create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => bcrypt('password'),
        ]);

        // Create Global Settings
        \App\Models\GlobalSetting::create([
            'warning_before_minutes' => 10,
            'blink_pattern' => [500, 500, 500],
            'beep_pattern' => [300, 300, 1000],
        ]);

        // Create Tables
        $table1 = \App\Models\Table::create(['name' => 'Table 1', 'hourly_price' => 50000]);
        $table2 = \App\Models\Table::create(['name' => 'Table 2', 'hourly_price' => 50000]);
        $table3 = \App\Models\Table::create(['name' => 'Table 3', 'hourly_price' => 60000]);

        // Create Device
        $device = \App\Models\Device::create([
            'name' => 'Main Controller',
            'mac_address' => 'AA:BB:CC:DD:EE:FF',
            'ip_address' => '192.168.1.105',
            'location' => 'Main Hall',
            'max_channels' => 8,
            'status' => 'online',
            'last_seen_at' => now(),
        ]);

        // Create Channels
        \App\Models\DeviceChannel::create([
            'device_id' => $device->id,
            'channel_number' => 1,
            'gpio_pin' => 25,
            'type' => 'LIGHT',
            'table_id' => $table1->id,
            'logic_mode' => 'HIGH_ON',
            'is_active' => true,
            'description' => 'Light for Table 1',
        ]);

        \App\Models\DeviceChannel::create([
            'device_id' => $device->id,
            'channel_number' => 2,
            'gpio_pin' => 26,
            'type' => 'LIGHT',
            'table_id' => $table2->id,
            'logic_mode' => 'HIGH_ON',
            'is_active' => true,
            'description' => 'Light for Table 2',
        ]);

        \App\Models\DeviceChannel::create([
            'device_id' => $device->id,
            'channel_number' => 3,
            'gpio_pin' => 27,
            'type' => 'LIGHT',
            'table_id' => $table3->id,
            'logic_mode' => 'HIGH_ON',
            'is_active' => true,
            'description' => 'Light for Table 3',
        ]);
    }
}
