<?php

namespace App\Models;

use App\Support\Format;
use Illuminate\Database\Eloquent\Model;

class Package extends Model
{
    protected $fillable = ['name', 'description', 'duration_minutes', 'price', 'is_active', 'sort_order'];

    protected $casts = [
        'is_active'        => 'boolean',
        'duration_minutes' => 'integer',
        'price'            => 'integer',
    ];

    public function scopeActive($q)
    {
        return $q->where('is_active', true);
    }

    public function scopeOrdered($q)
    {
        return $q->orderBy('sort_order')->orderBy('price');
    }

    public function durationLabel(): string
    {
        return Format::duration($this->duration_minutes);
    }

    public function priceLabel(): string
    {
        return Format::rupiah($this->price);
    }
}
