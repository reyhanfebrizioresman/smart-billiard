<?php

namespace App\Filament\Resources\DeviceLogResource\Pages;

use App\Filament\Resources\DeviceLogResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewDeviceLog extends ViewRecord
{
    protected static string $resource = DeviceLogResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
        ];
    }
}
