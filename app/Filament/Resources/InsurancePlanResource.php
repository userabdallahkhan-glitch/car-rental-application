<?php

namespace App\Filament\Resources;

use App\Filament\Resources\InsurancePlanResource\Pages;
use App\Models\InsurancePlan;
use App\Support\Money;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class InsurancePlanResource extends Resource
{
    protected static ?string $model = InsurancePlan::class;

    protected static ?string $navigationIcon = 'heroicon-o-shield-check';

    protected static ?string $navigationGroup = 'Fleet Catalogue';

    protected static ?int $navigationSort = 5;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make()->columns(2)->schema([
                Forms\Components\TextInput::make('name.en')->label('Name (EN)')->required(),
                Forms\Components\TextInput::make('name.ar')->label('Name (AR)')->extraInputAttributes(['dir' => 'rtl']),
                Forms\Components\Textarea::make('description.en')->label('Description (EN)')->rows(2),
                Forms\Components\Textarea::make('description.ar')->label('Description (AR)')->extraInputAttributes(['dir' => 'rtl'])->rows(2),
                Forms\Components\TextInput::make('price_per_day')->numeric()->default(0)->required()->suffix('fils / day'),
                Forms\Components\Toggle::make('is_active')->default(true),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->formatStateUsing(fn (InsurancePlan $record): string => $record->getTranslation('name', 'en'))
                    ->searchable(),
                Tables\Columns\TextColumn::make('price_per_day')->formatStateUsing(fn (int $state): string => Money::format($state)),
                Tables\Columns\IconColumn::make('is_active')->boolean(),
            ])
            ->actions([Tables\Actions\EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListInsurancePlans::route('/'),
            'create' => Pages\CreateInsurancePlan::route('/create'),
            'edit' => Pages\EditInsurancePlan::route('/{record}/edit'),
        ];
    }
}
