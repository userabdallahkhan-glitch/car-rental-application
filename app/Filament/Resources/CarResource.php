<?php

namespace App\Filament\Resources;

use App\Enums\CarStatus;
use App\Enums\ServiceType;
use App\Filament\Resources\CarResource\Pages;
use App\Filament\Resources\CarResource\RelationManagers\AvailabilityBlocksRelationManager;
use App\Models\Car;
use App\Support\Money;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class CarResource extends Resource
{
    protected static ?string $model = Car::class;

    protected static ?string $navigationIcon = 'heroicon-o-truck';

    protected static ?string $navigationGroup = 'Fleet Catalogue';

    protected static ?int $navigationSort = 3;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Vehicle Identity')
                ->columns(3)
                ->schema([
                    Forms\Components\Select::make('car_type_id')
                        ->relationship('carType', 'slug')
                        ->getOptionLabelFromRecordUsing(fn ($record) => $record->getTranslation('name', 'en'))
                        ->required(),
                    Forms\Components\Select::make('brand_id')
                        ->relationship('brand', 'name')
                        ->required(),
                    Forms\Components\TextInput::make('plate_no')
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->maxLength(30),
                    Forms\Components\TextInput::make('slug')
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->alphaDash(),
                    Forms\Components\TextInput::make('model_year')
                        ->numeric()
                        ->minValue(2000)
                        ->maxValue(2035)
                        ->required(),
                    Forms\Components\Select::make('status')
                        ->options(collect(CarStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()]))
                        ->default(CarStatus::Available->value)
                        ->required(),
                    Forms\Components\TextInput::make('seats')->numeric()->default(5)->required(),
                    Forms\Components\Select::make('transmission')
                        ->options(['Automatic' => 'Automatic', 'Manual' => 'Manual'])
                        ->default('Automatic')
                        ->required(),
                    Forms\Components\Select::make('fuel')
                        ->options(['Petrol' => 'Petrol', 'Hybrid' => 'Hybrid', 'Electric' => 'Electric', 'Diesel' => 'Diesel'])
                        ->default('Petrol')
                        ->required(),
                    Forms\Components\Toggle::make('is_featured')->default(false),
                ]),

            Forms\Components\Tabs::make('Translations')
                ->columnSpanFull()
                ->tabs([
                    Forms\Components\Tabs\Tab::make('English')->schema([
                        Forms\Components\TextInput::make('name.en')->label('Name (EN)')->required(),
                        Forms\Components\RichEditor::make('description.en')->label('Description (EN)'),
                        Forms\Components\TextInput::make('meta_title.en')->label('Meta Title (EN)'),
                        Forms\Components\Textarea::make('meta_description.en')->label('Meta Description (EN)')->rows(2),
                    ]),
                    Forms\Components\Tabs\Tab::make('العربية (Arabic)')->schema([
                        Forms\Components\TextInput::make('name.ar')->label('Name (AR)')->extraInputAttributes(['dir' => 'rtl']),
                        Forms\Components\RichEditor::make('description.ar')->label('Description (AR)'),
                        Forms\Components\TextInput::make('meta_title.ar')->label('Meta Title (AR)')->extraInputAttributes(['dir' => 'rtl']),
                        Forms\Components\Textarea::make('meta_description.ar')->label('Meta Description (AR)')->extraInputAttributes(['dir' => 'rtl'])->rows(2),
                    ]),
                ]),

            Forms\Components\Section::make('Pricing Tiers (in BHD fils: 1000 = BHD 1.000)')
                ->schema([
                    Forms\Components\Repeater::make('prices')
                        ->relationship()
                        ->columns(5)
                        ->maxItems(2)
                        ->schema([
                            Forms\Components\Select::make('service_type')
                                ->options(collect(ServiceType::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()]))
                                ->required(),
                            Forms\Components\TextInput::make('hourly')->numeric()->default(0)->required()->suffix('fils'),
                            Forms\Components\TextInput::make('daily')->numeric()->default(0)->required()->suffix('fils'),
                            Forms\Components\TextInput::make('weekly')->numeric()->default(0)->required()->suffix('fils'),
                            Forms\Components\TextInput::make('deposit')->numeric()->default(0)->required()->suffix('fils'),
                        ]),
                ]),

            Forms\Components\Section::make('Gallery')
                ->schema([
                    Forms\Components\Repeater::make('images')
                        ->relationship()
                        ->columns(2)
                        ->schema([
                            Forms\Components\FileUpload::make('path')->image()->directory('cars')->disk('public')->required(),
                            Forms\Components\TextInput::make('sort')->numeric()->default(0)->required(),
                        ]),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('plate_no')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('name')
                    ->formatStateUsing(fn (Car $record): string => $record->getTranslation('name', 'en'))
                    ->searchable(),
                Tables\Columns\TextColumn::make('brand.name')->sortable(),
                Tables\Columns\TextColumn::make('carType.slug')->label('Type'),
                Tables\Columns\TextColumn::make('daily_price')
                    ->label('Self-Drive / Day')
                    ->state(function (Car $record): string {
                        $price = $record->priceFor(ServiceType::SelfDrive);

                        return $price ? Money::format($price->daily) : '—';
                    }),
                Tables\Columns\TextColumn::make('status')->badge(),
                Tables\Columns\IconColumn::make('is_featured')->boolean(),
            ])
            ->actions([Tables\Actions\EditAction::make()]);
    }

    public static function getRelations(): array
    {
        return [
            AvailabilityBlocksRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCars::route('/'),
            'create' => Pages\CreateCar::route('/create'),
            'edit' => Pages\EditCar::route('/{record}/edit'),
        ];
    }
}
