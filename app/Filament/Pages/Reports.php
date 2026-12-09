<?php

namespace App\Filament\Pages;

use App\Enums\UserRole;
use App\Services\ReportService;
use Carbon\Carbon;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Pages\Page;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class Reports extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-chart-bar';

    protected static ?string $navigationGroup = 'Orders & Bookings';

    protected static ?int $navigationSort = 2;

    protected static string $view = 'filament.pages.reports';

    public string $from = '';

    public string $to = '';

    public static function canAccess(): bool
    {
        return auth()->user()?->hasAnyRole([UserRole::SuperAdmin->value, UserRole::Admin->value]) ?? false;
    }

    public function mount(): void
    {
        $this->from = now()->subDays(30)->startOfDay()->format('Y-m-d');
        $this->to = now()->endOfDay()->format('Y-m-d');
    }

    public function form(Form $form): Form
    {
        return $form->columns(2)->schema([
            Forms\Components\DatePicker::make('from')->required(),
            Forms\Components\DatePicker::make('to')->required(),
        ]);
    }

    public function applyPreset(string $preset): void
    {
        $this->to = now()->format('Y-m-d');
        $this->from = match ($preset) {
            'day' => now()->format('Y-m-d'),
            'week' => now()->subDays(7)->format('Y-m-d'),
            'year' => now()->subYear()->format('Y-m-d'),
            default => now()->subDays(30)->format('Y-m-d'),
        };
    }

    public function download(string $type, ReportService $reports): BinaryFileResponse
    {
        $from = Carbon::parse($this->from)->startOfDay();
        $to = Carbon::parse($this->to)->endOfDay();

        $path = $reports->exportXlsx($type, $from, $to);

        return response()->download($path, "prima-{$type}-{$this->from}-to-{$this->to}.xlsx")->deleteFileAfterSend(true);
    }
}
