<?php

namespace App\Services;

use App\Enums\BillingStatus;
use App\Enums\PaymentMethod;
use App\Models\Billing;
use App\Models\Payment;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PaymentService
{
    /**
     * Record a payment for a billing within a database transaction.
     */
    public function recordPayment(
        Billing $billing,
        float $amount,
        PaymentMethod|string $method,
        User|int $recordedBy,
        ?string $notes = null,
        CarbonInterface|string|null $paidAt = null
    ): Payment {
        if ($amount <= 0) {
            throw new InvalidArgumentException('Payment amount must be greater than zero.');
        }

        $paymentMethod = $method instanceof PaymentMethod ? $method : PaymentMethod::from($method);
        $userId = $recordedBy instanceof User ? $recordedBy->id : $recordedBy;
        $paymentDate = $paidAt ? Carbon::parse($paidAt) : Carbon::now();

        return DB::transaction(function () use ($billing, $amount, $paymentMethod, $userId, $notes, $paymentDate) {
            /** @var Billing $lockedBilling */
            $lockedBilling = Billing::where('id', $billing->id)->lockForUpdate()->firstOrFail();

            $alreadyPaid = (float) $lockedBilling->payments()->sum('amount');
            $remaining = max(0.0, (float) $lockedBilling->amount_due - $alreadyPaid);

            if ($amount > $remaining) {
                throw new InvalidArgumentException(
                    "Payment amount ({$amount}) exceeds remaining amount due ({$remaining})."
                );
            }

            $payment = Payment::create([
                'billing_id' => $lockedBilling->id,
                'paid_at' => $paymentDate,
                'amount' => $amount,
                'method' => $paymentMethod,
                'recorded_by' => $userId,
                'notes' => $notes,
            ]);

            $newTotalPaid = $alreadyPaid + $amount;

            if ($newTotalPaid >= (float) $lockedBilling->amount_due) {
                $lockedBilling->update(['status' => BillingStatus::PAID]);
            } else {
                $lockedBilling->update(['status' => BillingStatus::PARTIAL]);
            }

            return $payment;
        });
    }
}
