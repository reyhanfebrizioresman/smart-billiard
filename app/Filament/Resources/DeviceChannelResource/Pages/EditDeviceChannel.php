<?php

namespace App\Filament\Resources\DeviceChannelResource\Pages;

use App\Filament\Resources\DeviceChannelResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditDeviceChannel extends EditRecord
{
    protected static string $resource = DeviceChannelResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
