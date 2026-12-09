<?php

namespace App\Models;

use App\Enums\ServiceType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class CarPrice extends Model
{
    use LogsActivity;

    protected $fillable = [
        'car_id',
        'service_type',
        'hourly',
        'daily',
        'weekly',
        'deposit',
    ];

    protected function casts(): array
    {
        return [
            'service_type' => ServiceType::class,
            'hourly' => 'integer',
            'daily' => 'integer',
            'weekly' => 'integer',
            'deposit' => 'integer',
        ];
    }

    public function car(): BelongsTo
    {
        return $this->belongsTo(Car::class);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['service_type', 'hourly', 'daily', 'weekly', 'deposit'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
