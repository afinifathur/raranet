<?php

namespace App\Models;

use App\Enums\BillingStatus;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Billing extends Model
{
    use HasFactory;

    protected $fillable = [
        'customer_id',
        'billing_period',
        'due_date',
        'package_price',
        'discount',
        'amount_due',
        'status',
        'wa_contacted_at',
        'wa_contacted_by',
    ];

    protected function casts(): array
    {
        return [
            'billing_period' => 'date',
            'due_date' => 'date',
            'package_price' => 'decimal:2',
            'discount' => 'decimal:2',
            'amount_due' => 'decimal:2',
            'status' => BillingStatus::class,
            'wa_contacted_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function waContactedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'wa_contacted_by');
    }

    public function isWaContacted(): bool
    {
        return $this->wa_contacted_at !== null;
    }

    /**
     * Calculate total payments received for this billing.
     */
    public function getTotalPaidAttribute(): float
    {
        if ($this->relationLoaded('payments')) {
            return (float) $this->payments->sum('amount');
        }

        return (float) ($this->payments_sum_amount ?? $this->payments()->sum('amount'));
    }

    /**
     * Calculate remaining outstanding amount.
     */
    public function getRemainingAmountAttribute(): float
    {
        if ($this->relationLoaded('payments')) {
            $paid = $this->payments->sum('amount');
        } else {
            $paid = $this->payments_sum_amount ?? $this->payments()->sum('amount');
        }

        return max(0.0, (float) $this->amount_due - (float) $paid);
    }

    /**
     * Check if the billing is overdue.
     * Overdue condition: status is not PAID and current date > due_date.
     */
    public function isOverdue(): bool
    {
        if ($this->status === BillingStatus::PAID) {
            return false;
        }

        return Carbon::today()->gt($this->due_date);
    }

    public function scopeUnpaid(Builder $query): Builder
    {
        return $query->where('status', BillingStatus::UNPAID);
    }

    public function scopePaid(Builder $query): Builder
    {
        return $query->where('status', BillingStatus::PAID);
    }

    public function scopePartial(Builder $query): Builder
    {
        return $query->where('status', BillingStatus::PARTIAL);
    }

    public function scopeOverdue(Builder $query): Builder
    {
        return $query->where('status', '!=', BillingStatus::PAID->value)
            ->whereDate('due_date', '<', Carbon::today()->toDateString());
    }
}
