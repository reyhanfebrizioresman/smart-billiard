<?php

namespace App\Filament\Resources\DeviceChannelResource\Pages;

use App\Filament\Resources\DeviceChannelResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListDeviceChannels extends ListRecords
{
    protected static string $resource = DeviceChannelResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
