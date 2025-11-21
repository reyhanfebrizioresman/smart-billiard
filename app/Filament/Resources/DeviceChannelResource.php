<?php

namespace App\Filament\Resources;

use App\Filament\Resources\DeviceChannelResource\Pages;
use App\Filament\Resources\DeviceChannelResource\RelationManagers;
use App\Models\DeviceChannel;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class DeviceChannelResource extends Resource
{
    protected static ?string $model = DeviceChannel::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('device_id')
                    ->relationship('device', 'name')
                    ->required(),
                Forms\Components\TextInput::make('channel_number')
                    ->required()
                    ->numeric(),
                Forms\Components\TextInput::make('gpio_pin')
                    ->required()
                    ->numeric(),
                Forms\Components\Select::make('type')
                    ->options([
                        'LIGHT' => 'Light',
                        'BUZZER' => 'Buzzer',
                        'WARNING_LIGHT' => 'Warning Light',
                    ])
                    ->required(),
                Forms\Components\Select::make('table_id')
                    ->relationship('table', 'name'),
                Forms\Components\Select::make('logic_mode')
                    ->options([
                        'HIGH_ON' => 'High On',
                        'LOW_ON' => 'Low On',
                    ])
                    ->required()
                    ->default('HIGH_ON'),
                Forms\Components\Toggle::make('is_active')
                    ->required(),
                Forms\Components\Textarea::make('description')
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('device.name')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('channel_number')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('gpio_pin')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('type')
                    ->searchable(),
                Tables\Columns\TextColumn::make('table.name')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\IconColumn::make('is_active')
                    ->boolean(),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListDeviceChannels::route('/'),
            'create' => Pages\CreateDeviceChannel::route('/create'),
            'edit' => Pages\EditDeviceChannel::route('/{record}/edit'),
        ];
    }
}
