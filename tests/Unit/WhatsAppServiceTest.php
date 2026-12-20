<?php

namespace Tests\Unit;

use App\Models\Billing;
use App\Models\Customer;
use App\Models\Package;
use App\Models\Region;
use App\Services\WhatsAppService;
use Tests\TestCase;

class WhatsAppServiceTest extends TestCase
{
    private WhatsAppService $whatsAppService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->whatsAppService = new WhatsAppService();
    }

    public function test_phone_number_formatting(): void
    {
        $this->assertEquals('6281234567890', $this->whatsAppService->formatPhoneNumber('081234567890'));
        $this->assertEquals('6281234567890', $this->whatsAppService->formatPhoneNumber('+6281234567890'));
        $this->assertEquals('6281234567890', $this->whatsAppService->formatPhoneNumber('6281234567890'));
        $this->assertEquals('6281234567890', $this->whatsAppService->formatPhoneNumber('0812-3456-7890'));
    }

    public function test_whatsapp_reminder_url_generation(): void
    {
        $region = new Region(['name' => 'Waru']);
        $package = new Package(['name' => 'Paket A', 'price' => 100000]);

        $customer = new Customer([
            'name' => 'Budi Santoso',
            'phone' => '081234567890',
            'billing_day' => 4,
        ]);
        $customer->setRelation('region', $region);
        $customer->setRelation('package', $package);

        $billing = new Billing([
            'billing_period' => '2026-10-01',
            'due_date' => '2026-10-04',
            'package_price' => 100000,
            'discount' => 0,
            'amount_due' => 100000,
        ]);
        $billing->setRelation('customer', $customer);
        $billing->setRelation('payments', collect());

        $url = $this->whatsAppService->generateReminderUrl($billing);

        $this->assertStringStartsWith('https://wa.me/6281234567890?text=', $url);
        $this->assertStringContainsString(rawurlencode('Budi Santoso'), $url);
        $this->assertStringContainsString(rawurlencode('Rp 100.000'), $url);
    }
}
