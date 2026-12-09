<?php

namespace App\Filament\Pages;

use App\Enums\UserRole;
use App\Models\Setting;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class ManageSettings extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?string $navigationGroup = 'Access & Settings';

    protected static ?string $navigationLabel = 'Site Settings';

    protected static ?int $navigationSort = 2;

    protected static string $view = 'filament.pages.manage-settings';

    public ?array $data = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole(UserRole::SuperAdmin->value) ?? false;
    }

    public function mount(): void
    {
        $this->form->fill([
            'site_name' => Setting::getValue('site_name', 'Prima Car Rental'),
            'support_email' => Setting::getValue('support_email', 'info@primacars.bh'),
            'support_phone' => Setting::getValue('support_phone', '+973 1700 0000'),
            'vat_rate_percent' => Setting::getValue('vat_rate_percent', '10'),
            'refund_admin_fee_percent' => Setting::getValue('refund_admin_fee_percent', '5'),
            'pending_hold_minutes' => Setting::getValue('pending_hold_minutes', '15'),
            'social_facebook' => Setting::getValue('social_facebook', ''),
            'social_instagram' => Setting::getValue('social_instagram', ''),
            'social_linkedin' => Setting::getValue('social_linkedin', ''),
            'social_twitter' => Setting::getValue('social_twitter', ''),
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->statePath('data')
            ->schema([
                Forms\Components\Section::make('General')
                    ->columns(3)
                    ->schema([
                        Forms\Components\TextInput::make('site_name')->required(),
                        Forms\Components\TextInput::make('support_email')->email()->required(),
                        Forms\Components\TextInput::make('support_phone')->required(),
                    ]),

                Forms\Components\Section::make('Finance, VAT & Booking Rules')
                    ->columns(3)
                    ->schema([
                        Forms\Components\TextInput::make('vat_rate_percent')
                            ->label('Bahrain VAT (%)')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(100)
                            ->required(),
                        Forms\Components\TextInput::make('refund_admin_fee_percent')
                            ->label('Refund Admin Fee >48h (%)')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(50)
                            ->required(),
                        Forms\Components\TextInput::make('pending_hold_minutes')
                            ->label('Pending Payment Hold (mins)')
                            ->numeric()
                            ->minValue(5)
                            ->maxValue(120)
                            ->required(),
                    ]),

                Forms\Components\Section::make('Social Media Links')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('social_facebook')->url()->label('Facebook URL'),
                        Forms\Components\TextInput::make('social_instagram')->url()->label('Instagram URL'),
                        Forms\Components\TextInput::make('social_linkedin')->url()->label('LinkedIn URL'),
                        Forms\Components\TextInput::make('social_twitter')->url()->label('X / Twitter URL'),
                    ]),
            ]);
    }

    public function save(): void
    {
        $state = $this->form->getState();

        $groups = [
            'site_name' => 'general',
            'support_email' => 'general',
            'support_phone' => 'general',
            'vat_rate_percent' => 'finance',
            'refund_admin_fee_percent' => 'finance',
            'pending_hold_minutes' => 'booking',
            'social_facebook' => 'social',
            'social_instagram' => 'social',
            'social_linkedin' => 'social',
            'social_twitter' => 'social',
        ];

        foreach ($state as $key => $value) {
            Setting::setValue($key, $value, $groups[$key] ?? 'general');
        }

        Notification::make()
            ->title('Settings saved successfully')
            ->success()
            ->send();
    }
}
