<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SliderResource\Pages;
use App\Models\Slider;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class SliderResource extends Resource
{
    protected static ?string $model = Slider::class;

    protected static ?string $navigationIcon = 'heroicon-o-photo';

    protected static ?string $navigationGroup = 'Content Management';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Media & Ordering')
                ->columns(2)
                ->schema([
                    Forms\Components\FileUpload::make('image')
                        ->image()
                        ->directory('sliders')
                        ->disk('public')
                        ->required()
                        ->columnSpanFull(),
                    Forms\Components\TextInput::make('link')
                        ->url()
                        ->maxLength(255)
                        ->placeholder('https://...'),
                    Forms\Components\TextInput::make('sort')
                        ->numeric()
                        ->default(0)
                        ->required(),
                    Forms\Components\Toggle::make('is_active')
                        ->default(true)
                        ->inline(false),
                ]),

            Forms\Components\Tabs::make('Translations')
                ->columnSpanFull()
                ->tabs([
                    Forms\Components\Tabs\Tab::make('English')
                        ->schema([
                            Forms\Components\TextInput::make('title.en')
                                ->label('Title (EN)')
                                ->required()
                                ->maxLength(255),
                            Forms\Components\TextInput::make('subtitle.en')
                                ->label('Subtitle (EN)')
                                ->maxLength(255),
                        ]),
                    Forms\Components\Tabs\Tab::make('العربية (Arabic)')
                        ->schema([
                            Forms\Components\TextInput::make('title.ar')
                                ->label('Title (AR)')
                                ->extraInputAttributes(['dir' => 'rtl'])
                                ->maxLength(255),
                            Forms\Components\TextInput::make('subtitle.ar')
                                ->label('Subtitle (AR)')
                                ->extraInputAttributes(['dir' => 'rtl'])
                                ->maxLength(255),
                        ]),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort')
            ->reorderable('sort')
            ->columns([
                Tables\Columns\ImageColumn::make('image')
                    ->disk('public'),
                Tables\Columns\TextColumn::make('title')
                    ->label('Title (EN)')
                    ->formatStateUsing(fn (Slider $record): string => $record->getTranslation('title', 'en'))
                    ->searchable(),
                Tables\Columns\TextColumn::make('sort')
                    ->sortable(),
                Tables\Columns\IconColumn::make('is_active')
                    ->boolean(),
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

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSliders::route('/'),
            'create' => Pages\CreateSlider::route('/create'),
            'edit' => Pages\EditSlider::route('/{record}/edit'),
        ];
    }
}
