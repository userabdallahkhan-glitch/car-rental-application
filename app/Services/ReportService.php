<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Support\Money;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;

class ReportService
{
    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function bestRentingCars(CarbonInterface $from, CarbonInterface $to): Collection
    {
        return Booking::query()
            ->join('cars', 'bookings.car_id', '=', 'cars.id')
            ->whereBetween('bookings.created_at', [$from, $to])
            ->whereIn('bookings.status', [BookingStatus::Booked->value, BookingStatus::Completed->value])
            ->groupBy('cars.id', 'cars.plate_no', 'cars.name')
            ->select([
                'cars.plate_no',
                'cars.name',
                DB::raw('COUNT(bookings.id) as bookings_count'),
                DB::raw('SUM(bookings.total) as revenue_fils'),
            ])
            ->orderByDesc('bookings_count')
            ->get()
            ->map(function ($row) {
                $decoded = is_string($row->name) ? json_decode($row->name, true) : $row->name;

                return [
                    'plate_no' => $row->plate_no,
                    'car_name' => $decoded['en'] ?? $row->plate_no,
                    'bookings_count' => (int) $row->bookings_count,
                    'revenue_bhd' => Money::format((int) $row->revenue_fils),
                ];
            });
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function bestRentingTypes(CarbonInterface $from, CarbonInterface $to): Collection
    {
        return Booking::query()
            ->join('cars', 'bookings.car_id', '=', 'cars.id')
            ->join('car_types', 'cars.car_type_id', '=', 'car_types.id')
            ->whereBetween('bookings.created_at', [$from, $to])
            ->whereIn('bookings.status', [BookingStatus::Booked->value, BookingStatus::Completed->value])
            ->groupBy('car_types.id', 'car_types.slug', 'car_types.name')
            ->select([
                'car_types.slug',
                'car_types.name',
                DB::raw('COUNT(bookings.id) as bookings_count'),
                DB::raw('SUM(bookings.total) as revenue_fils'),
            ])
            ->orderByDesc('bookings_count')
            ->get()
            ->map(function ($row) {
                $decoded = is_string($row->name) ? json_decode($row->name, true) : $row->name;

                return [
                    'type' => $decoded['en'] ?? $row->slug,
                    'bookings_count' => (int) $row->bookings_count,
                    'revenue_bhd' => Money::format((int) $row->revenue_fils),
                ];
            });
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function latestOrders(CarbonInterface $from, CarbonInterface $to): Collection
    {
        return Booking::query()
            ->with(['car'])
            ->whereBetween('created_at', [$from, $to])
            ->latest()
            ->get()
            ->map(fn (Booking $b) => [
                'reference' => $b->reference,
                'customer' => $b->guest_name,
                'email' => $b->guest_email,
                'car' => $b->car?->getTranslation('name', 'en') ?? '-',
                'service' => $b->service_type->label(),
                'status' => $b->status->label(),
                'payment_status' => $b->payment_status->label(),
                'total_bhd' => Money::format($b->total),
                'created_at' => $b->created_at->format('Y-m-d H:i'),
            ]);
    }

    public function exportXlsx(string $reportType, CarbonInterface $from, CarbonInterface $to): string
    {
        [$headers, $rows] = match ($reportType) {
            'best_cars' => [
                ['Plate No', 'Vehicle', 'Bookings', 'Revenue (BHD)'],
                $this->bestRentingCars($from, $to)->map(fn ($r) => array_values($r))->all(),
            ],
            'best_types' => [
                ['Car Type', 'Bookings', 'Revenue (BHD)'],
                $this->bestRentingTypes($from, $to)->map(fn ($r) => array_values($r))->all(),
            ],
            default => [
                ['Reference', 'Customer', 'Email', 'Vehicle', 'Service', 'Status', 'Payment', 'Total (BHD)', 'Created At'],
                $this->latestOrders($from, $to)->map(fn ($r) => array_values($r))->all(),
            ],
        };

        $path = storage_path("app/private/report-{$reportType}-".now()->format('YmdHis').'.xlsx');
        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }

        $writer = new Writer();
        $writer->openToFile($path);
        $writer->addRow(Row::fromValues($headers));

        foreach ($rows as $row) {
            $writer->addRow(Row::fromValues($row));
        }

        $writer->close();

        return $path;
    }
}
