<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class CustomerDocument extends Model
{
    use LogsActivity;

    protected $fillable = [
        'user_id',
        'type',
        'file_path',
        'expiry_date',
        'verified',
    ];

    protected function casts(): array
    {
        return [
            'expiry_date' => 'date',
            'verified' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['type', 'expiry_date', 'verified'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
