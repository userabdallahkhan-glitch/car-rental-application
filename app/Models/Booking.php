<?php

namespace App\Models;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Enums\ServiceType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Booking extends Model
{
    use LogsActivity;

    protected $fillable = [
        'reference',
        'user_id',
        'guest_name',
        'guest_email',
        'guest_phone',
        'service_type',
        'car_id',
        'pickup_at',
        'return_at',
        'pickup_location_id',
        'drop_location_id',
        'chauffeur_address',
        'insurance_id',
        'base_amount',
        'insurance_amount',
        'addons_amount',
        'delivery_fee',
        'subtotal',
        'discount',
        'vat_amount',
        'total',
        'coupon_id',
        'status',
        'payment_status',
        'payment_method',
        'refund_amount',
        'modified_count',
        'expires_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'service_type' => ServiceType::class,
            'status' => BookingStatus::class,
            'payment_status' => PaymentStatus::class,
            'pickup_at' => 'datetime',
            'return_at' => 'datetime',
            'expires_at' => 'datetime',
            'base_amount' => 'integer',
            'insurance_amount' => 'integer',
            'addons_amount' => 'integer',
            'delivery_fee' => 'integer',
            'subtotal' => 'integer',
            'discount' => 'integer',
            'vat_amount' => 'integer',
            'total' => 'integer',
            'refund_amount' => 'integer',
            'modified_count' => 'integer',
        ];
    }

    public static function generateReference(): string
    {
        return 'PCR-'.now()->format('Ymd').'-'.Str::upper(Str::random(5));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function car(): BelongsTo
    {
        return $this->belongsTo(Car::class);
    }

    public function pickupLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'pickup_location_id');
    }

    public function dropLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'drop_location_id');
    }

    public function insurance(): BelongsTo
    {
        return $this->belongsTo(InsurancePlan::class, 'insurance_id');
    }

    public function addons(): HasMany
    {
        return $this->hasMany(BookingAddon::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(BookingLog::class)->latest();
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(PaymentTransaction::class)->latest();
    }

    public function scopeBlockingAvailability(Builder $query): Builder
    {
        return $query->where(function (Builder $q) {
            $q->where('status', BookingStatus::Booked->value)
                ->orWhere(function (Builder $pending) {
                    $pending->where('status', BookingStatus::PendingPayment->value)
                        ->where(function (Builder $exp) {
                            $exp->whereNull('expires_at')
                                ->orWhere('expires_at', '>', now());
                        });
                });
        });
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['status', 'payment_status', 'pickup_at', 'return_at', 'total', 'refund_amount'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
