<?php

namespace App\Models;

use App\Enums\PlanInterval;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Plan extends Model
{
    use HasFactory;

    protected $fillable = [
        'slug',
        'name',
        'stripe_product_id',
        'stripe_price_id',
        'price_cents',
        'currency',
        'interval',
        'trial_days',
        'api_call_limit',
        'ai_token_limit',
        'seat_limit',
        'features',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'interval' => PlanInterval::class,
        'features' => 'array',
        'is_active' => 'bool',
    ];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function priceFormatted(): string
    {
        return number_format($this->price_cents / 100, 2).' '.strtoupper($this->currency);
    }

    public function isFreeTrial(): bool
    {
        return $this->price_cents === 0 && $this->trial_days > 0;
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('price_cents');
    }
}
