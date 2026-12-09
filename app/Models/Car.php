<?php

namespace App\Models;

use App\Enums\CarStatus;
use App\Enums\ServiceType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Translatable\HasTranslations;

class Car extends Model
{
    use HasTranslations;
    use LogsActivity;

    protected $fillable = [
        'car_type_id',
        'brand_id',
        'name',
        'slug',
        'model_year',
        'seats',
        'transmission',
        'fuel',
        'plate_no',
        'description',
        'meta_title',
        'meta_description',
        'status',
        'is_featured',
    ];

    public array $translatable = [
        'name',
        'description',
        'meta_title',
        'meta_description',
    ];

    protected function casts(): array
    {
        return [
            'status' => CarStatus::class,
            'is_featured' => 'boolean',
            'model_year' => 'integer',
            'seats' => 'integer',
        ];
    }

    public function carType(): BelongsTo
    {
        return $this->belongsTo(CarType::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function prices(): HasMany
    {
        return $this->hasMany(CarPrice::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(CarImage::class)->orderBy('sort');
    }

    public function availabilityBlocks(): HasMany
    {
        return $this->hasMany(AvailabilityBlock::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function priceFor(ServiceType $serviceType): ?CarPrice
    {
        return $this->prices->firstWhere('service_type', $serviceType);
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('status', CarStatus::Available->value);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'plate_no', 'status', 'is_featured'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
