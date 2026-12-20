<?php

namespace App\Http\Controllers;

use App\Enums\BillingStatus;
use App\Models\Billing;
use App\Models\Region;
use App\Services\BillingService;
use App\Services\WhatsAppService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

        // Compute summary counts for this target period
        $allPeriodBillings = Billing::whereDate('billing_period', $periodString)->get();
        $totalCount = $allPeriodBillings->count();
        $paidCount = $allPeriodBillings->where('status', BillingStatus::PAID)->count();
        $unpaidCount = $allPeriodBillings->where('status', BillingStatus::UNPAID)->count();
        $partialCount = $allPeriodBillings->where('status', BillingStatus::PARTIAL)->count();
        $overdueCount = $allPeriodBillings->filter(fn (Billing $b) => $b->isOverdue())->count();

        $totalAmountDue = $allPeriodBillings->sum('amount_due');
        $totalPaidAmount = $allPeriodBillings->sum(fn (Billing $b) => $b->total_paid);
        $totalOutstanding = max(0, $totalAmountDue - $totalPaidAmount);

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

    public function generateBatch(Request $request): RedirectResponse
    {
        $periodInput = $request->input('period', now()->format('Y-m'));
        $targetPeriod = Carbon::parse($periodInput)->startOfMonth();

        $generated = $this->billingService->generateMonthlyBillings($targetPeriod);
        $count = $generated->count();
        $monthName = $targetPeriod->translatedFormat('F Y');

        return redirect()->route('billings.index', ['period' => $periodInput])
            ->with('success', "Berhasil memproses {$count} tagihan untuk periode {$monthName}.");
    }

    public function show(Billing $billing): View
    {
        $billing->load(['customer.region', 'customer.package', 'payments.recorder']);
        $whatsappUrl = $this->whatsAppService->generateReminderUrl($billing);

        return view('billings.show', compact('billing', 'whatsappUrl'));
    }
}
