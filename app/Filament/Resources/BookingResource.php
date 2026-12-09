<?php

namespace App\Filament\Resources;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Filament\Resources\BookingResource\Pages;
use App\Filament\Resources\BookingResource\RelationManagers\LogsRelationManager;
use App\Models\Booking;
use App\Services\OrderManagementService;
use App\Support\Money;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class BookingResource extends Resource
{
    protected static ?string $model = Booking::class;

    protected static ?string $navigationIcon = 'heroicon-o-calendar-days';

    protected static ?string $navigationGroup = 'Orders & Bookings';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Reservation Overview')
                ->columns(3)
                ->schema([
                    Forms\Components\TextInput::make('reference')->disabled(),
                    Forms\Components\Select::make('status')
                        ->options(collect(BookingStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()]))
                        ->required(),
                    Forms\Components\Select::make('payment_status')
                        ->options(collect(PaymentStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()]))
                        ->required(),
                    Forms\Components\DateTimePicker::make('pickup_at')->required(),
                    Forms\Components\DateTimePicker::make('return_at')->required(),
                    Forms\Components\TextInput::make('modified_count')->numeric()->disabled(),
                ]),

            Forms\Components\Section::make('Customer & Totals')
                ->columns(3)
                ->schema([
                    Forms\Components\TextInput::make('guest_name')->required(),
                    Forms\Components\TextInput::make('guest_email')->email()->required(),
                    Forms\Components\TextInput::make('guest_phone')->required(),
                    Forms\Components\Placeholder::make('total_display')
                        ->label('Total (BHD)')
                        ->content(fn (Booking $record): string => Money::format($record->total)),
                    Forms\Components\Placeholder::make('refund_display')
                        ->label('Refund Amount (BHD)')
                        ->content(fn (Booking $record): string => Money::format($record->refund_amount)),
                    Forms\Components\Textarea::make('notes')->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('reference')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('guest_name')->searchable(),
                Tables\Columns\TextColumn::make('car.plate_no')->label('Plate'),
                Tables\Columns\TextColumn::make('pickup_at')->dateTime('d M Y H:i')->sortable(),
                Tables\Columns\TextColumn::make('total')
                    ->formatStateUsing(fn (int $state): string => Money::format($state))
                    ->sortable(),
                Tables\Columns\TextColumn::make('status')->badge(),
                Tables\Columns\TextColumn::make('payment_status')->badge(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options(collect(BookingStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('complete')
                    ->label('Complete')
                    ->color('success')
                    ->visible(fn (Booking $record): bool => $record->status === BookingStatus::Booked)
                    ->requiresConfirmation()
                    ->action(function (Booking $record, OrderManagementService $orders): void {
                        $orders->markCompleted($record, auth()->user());
                        Notification::make()->title('Booking marked completed')->success()->send();
                    }),
                Tables\Actions\Action::make('no_show')
                    ->label('No Show')
                    ->color('warning')
                    ->visible(fn (Booking $record): bool => $record->status === BookingStatus::Booked)
                    ->requiresConfirmation()
                    ->action(function (Booking $record, OrderManagementService $orders): void {
                        $orders->markNoShow($record, auth()->user());
                        Notification::make()->title('Booking marked as No Show')->warning()->send();
                    }),
                Tables\Actions\Action::make('cancel_refund')
                    ->label('Cancel / Refund')
                    ->color('danger')
                    ->visible(fn (Booking $record): bool => in_array($record->status, [BookingStatus::PendingPayment, BookingStatus::Booked], true))
                    ->requiresConfirmation()
                    ->action(function (Booking $record, OrderManagementService $orders): void {
                        $orders->cancel($record, auth()->user());
                        Notification::make()->title('Booking cancelled/refunded per policy')->success()->send();
                    }),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            LogsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBookings::route('/'),
            'edit' => Pages\EditBooking::route('/{record}/edit'),
        ];
    }
}
