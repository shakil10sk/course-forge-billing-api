<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Coupon extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'stripe_coupon_id',
        'stripe_promotion_code_id',
        'percent_off',
        'amount_off_cents',
        'currency',
        'duration',
        'duration_in_months',
        'redeem_by',
        'is_active',
    ];

    protected $casts = [
        'redeem_by' => 'datetime',
        'is_active' => 'bool',
    ];

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('redeem_by')->orWhere('redeem_by', '>', now());
            });
    }

    public function describe(): string
    {
        if ($this->percent_off !== null) {
            return "{$this->percent_off}% off";
        }
        if ($this->amount_off_cents !== null) {
            return number_format($this->amount_off_cents / 100, 2).' '.strtoupper($this->currency).' off';
        }
        return 'Discount';
    }
}
