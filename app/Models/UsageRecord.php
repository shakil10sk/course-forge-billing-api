<?php

namespace App\Models;

use App\Enums\UsageMetric;
use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UsageRecord extends Model
{
    use BelongsToUser, HasFactory;

    protected $fillable = [
        'user_id',
        'metric',
        'quantity',
        'endpoint',
        'method',
        'status_code',
        'meta',
        'metered_at',
    ];

    protected $casts = [
        'metric' => UsageMetric::class,
        'meta' => 'array',
        'metered_at' => 'datetime',
    ];

    public function scopeForMetric(Builder $query, UsageMetric $metric): Builder
    {
        return $query->where('metric', $metric);
    }

    public function scopeBetween(Builder $query, \DateTimeInterface $from, \DateTimeInterface $to): Builder
    {
        return $query->whereBetween('metered_at', [$from, $to]);
    }
}
