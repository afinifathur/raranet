<?php

namespace App\Http\Controllers;

use App\Enums\BillingStatus;
use App\Http\Requests\GenerateBillingBatchRequest;
use App\Models\Billing;
use App\Models\Payment;
use App\Models\Region;
use App\Services\BillingService;
use App\Services\WhatsAppService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class BillingController extends Controller
{
    public function __construct(
        protected BillingService $billingService,
        protected WhatsAppService $whatsAppService
    ) {}

    public function index(Request $request): View
    {
        $periodInput = $request->query('period', now()->format('Y-m'));
        $targetPeriod = Carbon::parse($periodInput)->startOfMonth();
        $periodString = $targetPeriod->toDateString();

        $regionId = $request->query('region_id');
        $status = $request->query('status');
        $search = $request->query('search');

        $query = Billing::with(['customer.region', 'customer.package', 'payments'])
            ->whereDate('billing_period', $periodString);

        if (! empty($regionId)) {
            $query->whereHas('customer', fn ($q) => $q->where('region_id', $regionId));
        }

        if (! empty($search)) {
            $query->whereHas('customer', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('customer_code', 'like', "%{$search}%");
            });
        }

        if (! empty($status)) {
            if ($status === 'OVERDUE') {
                $query->where('status', '!=', BillingStatus::PAID->value)
                    ->whereDate('due_date', '<', now());
            } else {
                $query->where('status', $status);
            }
        }

        $billings = $query->orderBy('due_date')->paginate(15)->withQueryString();

        // Attach WhatsApp URLs
        $billings->getCollection()->transform(function (Billing $b) {
            $b->whatsapp_url = $this->whatsAppService->generateReminderUrl($b);

            return $b;
        });

        // Compute summary counts for this target period using SQL aggregation
        $todayString = Carbon::today()->toDateString();
        $summary = Billing::whereDate('billing_period', $periodString)
            ->selectRaw('
                COUNT(*) as total_count,
                COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as paid_count,
                COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as unpaid_count,
                COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as partial_count,
                COALESCE(SUM(CASE WHEN status != ? AND DATE(due_date) < ? THEN 1 ELSE 0 END), 0) as overdue_count,
                COALESCE(SUM(amount_due), 0) as total_amount_due
            ', [
                BillingStatus::PAID->value,
                BillingStatus::UNPAID->value,
                BillingStatus::PARTIAL->value,
                BillingStatus::PAID->value,
                $todayString,
            ])
            ->first();

        $totalCount = (int) ($summary->total_count ?? 0);
        $paidCount = (int) ($summary->paid_count ?? 0);
        $unpaidCount = (int) ($summary->unpaid_count ?? 0);
        $partialCount = (int) ($summary->partial_count ?? 0);
        $overdueCount = (int) ($summary->overdue_count ?? 0);
        $totalAmountDue = (float) ($summary->total_amount_due ?? 0);

        $totalPaidAmount = (float) Payment::whereHas(
            'billing',
            fn ($q) => $q->whereDate('billing_period', $periodString)
        )->sum('amount');
        $totalOutstanding = max(0.0, $totalAmountDue - $totalPaidAmount);

        $regions = Region::orderBy('name')->get();

        return view('billings.index', compact(
            'billings',
            'regions',
            'periodInput',
            'targetPeriod',
            'regionId',
            'status',
            'search',
            'totalCount',
            'paidCount',
            'unpaidCount',
            'partialCount',
            'overdueCount',
            'totalAmountDue',
            'totalPaidAmount',
            'totalOutstanding'
        ));
    }

    public function generateBatch(GenerateBillingBatchRequest $request): RedirectResponse
    {
        $periodInput = $request->validated('period');
        $targetPeriod = Carbon::createFromFormat('Y-m', $periodInput)->startOfMonth();
        $monthName = $targetPeriod->translatedFormat('F Y');

        try {
            $summary = $this->billingService->generateMonthlyBillingsWithSummary($targetPeriod);
        } catch (\Throwable $e) {
            Log::error('Batch billing generation failed', [
                'period' => $periodInput,
                'error' => $e->getMessage(),
            ]);

            return redirect()->route('billings.index', ['period' => $periodInput])
                ->with('error', "Gagal memproses tagihan periode {$monthName}. Seluruh proses dibatalkan.");
        }

        return redirect()->route('billings.index', ['period' => $periodInput])
            ->with(
                'success',
                "Proses tagihan {$monthName}: {$summary['created']} dibuat, {$summary['existing']} sudah tersedia, {$summary['failed']} gagal."
            );
    }

    public function show(Billing $billing): View
    {
        $billing->load(['customer.region', 'customer.package', 'payments.recorder']);
        $whatsappUrl = $this->whatsAppService->generateReminderUrl($billing);

        return view('billings.show', compact('billing', 'whatsappUrl'));
    }
}
