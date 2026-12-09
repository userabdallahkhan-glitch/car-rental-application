<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PageResource\Pages;
use App\Models\Page;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class PageResource extends Resource
{
    protected static ?string $model = Page::class;

    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    protected static ?string $navigationGroup = 'Content Management';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Page Details')
                ->columns(2)
                ->schema([
                    Forms\Components\TextInput::make('slug')
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->maxLength(120)
                        ->alphaDash(),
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
                            Forms\Components\RichEditor::make('body.en')
                                ->label('Body (EN)')
                                ->required()
                                ->columnSpanFull(),
                            Forms\Components\TextInput::make('meta_title.en')
                                ->label('Meta Title (EN)')
                                ->maxLength(255),
                            Forms\Components\Textarea::make('meta_description.en')
                                ->label('Meta Description (EN)')
                                ->rows(2),
                        ]),
                    Forms\Components\Tabs\Tab::make('العربية (Arabic)')
                        ->schema([
                            Forms\Components\TextInput::make('title.ar')
                                ->label('Title (AR)')
                                ->extraInputAttributes(['dir' => 'rtl'])
                                ->maxLength(255),
                            Forms\Components\RichEditor::make('body.ar')
                                ->label('Body (AR)')
                                ->columnSpanFull(),
                            Forms\Components\TextInput::make('meta_title.ar')
                                ->label('Meta Title (AR)')
                                ->extraInputAttributes(['dir' => 'rtl'])
                                ->maxLength(255),
                            Forms\Components\Textarea::make('meta_description.ar')
                                ->label('Meta Description (AR)')
                                ->extraInputAttributes(['dir' => 'rtl'])
                                ->rows(2),
                        ]),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('slug')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('title')
                    ->label('Title (EN)')
                    ->formatStateUsing(fn (Page $record): string => $record->getTranslation('title', 'en'))
                    ->searchable(),
                Tables\Columns\IconColumn::make('is_active')
                    ->boolean(),
                Tables\Columns\TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable(),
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
            'index' => Pages\ListPages::route('/'),
            'create' => Pages\CreatePage::route('/create'),
            'edit' => Pages\EditPage::route('/{record}/edit'),
        ];
    }
}
