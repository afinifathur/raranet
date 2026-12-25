<?php

namespace App\Services;

use App\Models\Billing;
use Carbon\Carbon;

class WhatsAppService
{
    /**
     * Format Indonesian phone number to international 62 format.
     */
    public function formatPhoneNumber(string $phone): string
    {
        // Strip non-digits
        $digits = preg_replace('/[^0-9]/', '', $phone);

        if (str_starts_with($digits, '0')) {
            return '62'.substr($digits, 1);
        }

        if (str_starts_with($digits, '62')) {
            return $digits;
        }

        return '62'.$digits;
    }

    /**
     * Build the reminder message text for a billing.
     */
    public function buildReminderMessage(Billing $billing): string
    {
        $customer = $billing->customer;
        $periodName = Carbon::parse($billing->billing_period)->locale('id')->isoFormat('MMMM Y');
        $dueDateFormatted = Carbon::parse($billing->due_date)->locale('id')->isoFormat('D MMMM Y');
        $remaining = $billing->remaining_amount;

        if ($remaining <= 0.0) {
            return "Halo {$customer->name},\n\n"
                ."Terima kasih, tagihan internet Rara.Net untuk periode *{$periodName}* sudah *LUNAS*.";
        }

        $amountFormatted = 'Rp '.number_format($remaining, 0, ',', '.');

        return "Halo {$customer->name},\n\n"
            ."Kami menginfokan tagihan internet Rara.Net untuk periode *{$periodName}*:\n"
            ."- Jatuh Tempo: *{$dueDateFormatted}*\n"
            ."- Total Tagihan: *{$amountFormatted}*\n\n"
            .'Mohon lakukan pembayaran sebelum tanggal jatuh tempo. Terima kasih.';
    }

    /**
     * Generate WhatsApp wa.me URL.
     */
    public function generateReminderUrl(Billing $billing): string
    {
        $phone = $this->formatPhoneNumber($billing->customer->phone);
        $message = $this->buildReminderMessage($billing);

        return 'https://wa.me/'.$phone.'?text='.rawurlencode($message);
    }
}
