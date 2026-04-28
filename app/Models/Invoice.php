<?php

namespace App\Models;

use App\Enums\InvoiceStatus;
use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    use BelongsToUser, HasFactory;

    protected $fillable = [
        'user_id',
        'stripe_invoice_id',
        'number',
        'status',
        'amount_cents',
        'amount_paid_cents',
        'currency',
        'hosted_invoice_url',
        'pdf_url',
        'issued_at',
        'paid_at',
    ];

    protected $casts = [
        'status' => InvoiceStatus::class,
        'issued_at' => 'datetime',
        'paid_at' => 'datetime',
    ];

    public function amountFormatted(): string
    {
        return number_format($this->amount_cents / 100, 2).' '.strtoupper($this->currency);
    }

    public function isPaid(): bool
    {
        return $this->status === InvoiceStatus::Paid;
    }

    public function scopePaid(Builder $query): Builder
    {
        return $query->where('status', InvoiceStatus::Paid);
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('status', InvoiceStatus::Open);
    }
}
