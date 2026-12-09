<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CarTypeResource\Pages;
use App\Models\CarType;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class CarTypeResource extends Resource
{
    protected static ?string $model = CarType::class;

    protected static ?string $navigationIcon = 'heroicon-o-tag';

    protected static ?string $navigationGroup = 'Fleet Catalogue';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make()->columns(2)->schema([
                Forms\Components\TextInput::make('name.en')->label('Name (EN)')->required()->maxLength(120),
                Forms\Components\TextInput::make('name.ar')->label('Name (AR)')->extraInputAttributes(['dir' => 'rtl'])->maxLength(120),
                Forms\Components\TextInput::make('slug')->required()->unique(ignoreRecord: true)->alphaDash(),
                Forms\Components\Toggle::make('is_active')->default(true)->inline(false),
                Forms\Components\FileUpload::make('image')->image()->directory('car-types')->disk('public')->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->formatStateUsing(fn (CarType $record): string => $record->getTranslation('name', 'en'))
                    ->searchable(),
                Tables\Columns\TextColumn::make('slug'),
                Tables\Columns\IconColumn::make('is_active')->boolean(),
            ])
            ->actions([Tables\Actions\EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCarTypes::route('/'),
            'create' => Pages\CreateCarType::route('/create'),
            'edit' => Pages\EditCarType::route('/{record}/edit'),
        ];
    }
}
