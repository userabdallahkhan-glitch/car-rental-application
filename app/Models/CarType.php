<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Translatable\HasTranslations;

class CarType extends Model
{
    use HasTranslations;

    protected $fillable = ['name', 'slug', 'image', 'is_active'];

    public array $translatable = ['name'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function cars(): HasMany
    {
        return $this->hasMany(Car::class);
    }
}
