<?php

namespace App\Filament\Resources;

use App\Filament\Resources\LocationResource\Pages;
use App\Models\Location;
use App\Support\Money;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class LocationResource extends Resource
{
    protected static ?string $model = Location::class;

    protected static ?string $navigationIcon = 'heroicon-o-map-pin';

    protected static ?string $navigationGroup = 'Fleet Catalogue';

    protected static ?int $navigationSort = 4;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make()->columns(2)->schema([
                Forms\Components\TextInput::make('name.en')->label('Name (EN)')->required(),
                Forms\Components\TextInput::make('name.ar')->label('Name (AR)')->extraInputAttributes(['dir' => 'rtl']),
                Forms\Components\Select::make('type')
                    ->options(['both' => 'Pickup & Drop-off', 'pickup' => 'Pickup Only', 'drop' => 'Drop-off Only'])
                    ->default('both')
                    ->required(),
                Forms\Components\TextInput::make('fee')->numeric()->default(0)->required()->suffix('fils'),
                Forms\Components\Toggle::make('is_active')->default(true),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->formatStateUsing(fn (Location $record): string => $record->getTranslation('name', 'en'))
                    ->searchable(),
                Tables\Columns\TextColumn::make('type')->badge(),
                Tables\Columns\TextColumn::make('fee')->formatStateUsing(fn (int $state): string => Money::format($state)),
                Tables\Columns\IconColumn::make('is_active')->boolean(),
            ])
            ->actions([Tables\Actions\EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListLocations::route('/'),
            'create' => Pages\CreateLocation::route('/create'),
            'edit' => Pages\EditLocation::route('/{record}/edit'),
        ];
    }
}
