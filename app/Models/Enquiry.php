<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Enquiry extends Model
{
    protected $fillable = ['name', 'email', 'phone', 'car_id', 'message', 'status'];

    public function car(): BelongsTo
    {
        return $this->belongsTo(Car::class);
    }
}
