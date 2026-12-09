<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

class InsurancePlan extends Model
{
    use HasTranslations;

    protected $fillable = ['name', 'price_per_day', 'description', 'is_active'];

    public array $translatable = ['name', 'description'];

    protected function casts(): array
    {
        return [
            'price_per_day' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
