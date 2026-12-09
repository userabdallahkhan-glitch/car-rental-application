<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CouponResource\Pages;
use App\Models\Coupon;
use App\Support\Money;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class CouponResource extends Resource
{
    protected static ?string $model = Coupon::class;

    protected static ?string $navigationIcon = 'heroicon-o-ticket';

    protected static ?string $navigationGroup = 'Marketing & Support';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Coupon Rule')
                ->columns(3)
                ->schema([
                    Forms\Components\TextInput::make('code')->required()->unique(ignoreRecord: true)->maxLength(40),
                    Forms\Components\Select::make('discount_type')
                        ->options(['percent' => 'Percentage (%)', 'fixed' => 'Fixed (fils)'])
                        ->required(),
                    Forms\Components\TextInput::make('value')->numeric()->required(),
                    Forms\Components\TextInput::make('max_discount')->numeric()->suffix('fils'),
                    Forms\Components\TextInput::make('min_spend')->numeric()->default(0)->suffix('fils'),
                    Forms\Components\TextInput::make('per_user_limit')->numeric(),
                    Forms\Components\TextInput::make('total_limit')->numeric(),
                    Forms\Components\DateTimePicker::make('expires_at'),
                    Forms\Components\Select::make('applies_to')
                        ->options(['all' => 'All', 'service' => 'Service Type', 'car' => 'Specific Car', 'customer' => 'Customer'])
                        ->default('all')
                        ->required(),
                    Forms\Components\Toggle::make('is_active')->default(true),
                ]),

            Forms\Components\Section::make('Targets (when Applies To is not All)')
                ->schema([
                    Forms\Components\Repeater::make('targets')
                        ->relationship()
                        ->columns(2)
                        ->schema([
                            Forms\Components\Select::make('target_type')
                                ->options(['service_type' => 'Service Type', 'car' => 'Car ID', 'user' => 'User ID'])
                                ->required(),
                            Forms\Components\TextInput::make('target_value')->required(),
                        ]),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('code')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('discount_type')->badge(),
                Tables\Columns\TextColumn::make('value')
                    ->formatStateUsing(fn (Coupon $r): string => $r->discount_type === 'percent' ? "{$r->value}%" : Money::format($r->value)),
                Tables\Columns\TextColumn::make('applies_to')->badge(),
                Tables\Columns\TextColumn::make('expires_at')->dateTime('d M Y'),
                Tables\Columns\IconColumn::make('is_active')->boolean(),
            ])
            ->actions([Tables\Actions\EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCoupons::route('/'),
            'create' => Pages\CreateCoupon::route('/create'),
            'edit' => Pages\EditCoupon::route('/{record}/edit'),
        ];
    }
}
