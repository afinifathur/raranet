<?php

namespace App\Http\Controllers;

use App\Enums\BillingStatus;
use App\Http\Requests\GenerateBillingBatchRequest;
use App\Models\Billing;
use App\Models\Payment;
use App\Models\Region;
use App\Services\BillingCollectionExportService;
use App\Services\BillingService;
use App\Services\WhatsAppService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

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
        $waStatus = $request->query('wa_status');

        $query = Billing::with(['customer.region', 'customer.package', 'payments', 'waContactedBy'])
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
                    ->whereDate('due_date', '<', now('Asia/Jakarta')->toDateString());
            } else {
                $query->where('status', $status);
            }
        }

        // WA reminder summary follows active period, region, billing status, and search filters,
        // and excludes PAID / zero-remaining billings so admin focuses on open balances.
        $openBalanceSql = '(billings.amount_due - COALESCE((SELECT SUM(p.amount) FROM payments p WHERE p.billing_id = billings.id), 0)) > 0';

        $waSummary = (clone $query)
            ->where('billings.status', '!=', BillingStatus::PAID->value)
            ->whereRaw($openBalanceSql)
            ->selectRaw('
                COUNT(*) as target_count,
                COALESCE(SUM(CASE WHEN wa_contacted_at IS NOT NULL THEN 1 ELSE 0 END), 0) as contacted_count,
                COALESCE(SUM(CASE WHEN wa_contacted_at IS NULL THEN 1 ELSE 0 END), 0) as uncontacted_count
            ')
            ->first();

        $waTargetCount = (int) ($waSummary->target_count ?? 0);
        $waContactedCount = (int) ($waSummary->contacted_count ?? 0);
        $waUncontactedCount = (int) ($waSummary->uncontacted_count ?? 0);

        if ($waStatus === 'contacted') {
            $query->whereNotNull('wa_contacted_at');
        } elseif ($waStatus === 'uncontacted') {
            $query->whereNull('wa_contacted_at')
                ->where('billings.status', '!=', BillingStatus::PAID->value)
                ->whereRaw($openBalanceSql);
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

        $regions = Region::ordered()->get();

        return view('billings.index', compact(
            'billings',
            'regions',
            'periodInput',
            'targetPeriod',
            'regionId',
            'status',
            'search',
            'waStatus',
            'waTargetCount',
            'waContactedCount',
            'waUncontactedCount',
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
        $billing->load(['customer.region', 'customer.package', 'payments.recorder', 'waContactedBy']);
        $whatsappUrl = $this->whatsAppService->generateReminderUrl($billing);

        return view('billings.show', compact('billing', 'whatsappUrl'));
    }

    public function openWhatsapp(Request $request, Billing $billing): RedirectResponse
    {
        Gate::authorize('billings.wa_track');

        $billing->loadMissing(['customer', 'payments']);

        if ($billing->status === BillingStatus::PAID || $billing->remaining_amount <= 0) {
            return redirect()->route('billings.index', ['period' => $billing->billing_period->format('Y-m')])
                ->with('error', 'Tagihan yang sudah lunas tidak memerlukan pengingat WhatsApp.');
        }

        if ($billing->wa_contacted_at === null) {
            $contactedAt = now('Asia/Jakarta');
            $updated = Billing::whereKey($billing->id)
                ->whereNull('wa_contacted_at')
                ->update([
                    'wa_contacted_at' => $contactedAt,
                    'wa_contacted_by' => $request->user()?->id,
                ]);

            if ($updated > 0) {
                Log::info('Admin memulai kontak WhatsApp', [
                    'billing_id' => $billing->id,
                    'contacted_at' => $contactedAt->toIso8601String(),
                    'contacted_by' => $request->user()?->id,
                ]);
            }
        }

        $whatsappUrl = $this->whatsAppService->generateReminderUrl($billing);
        $parsed = parse_url($whatsappUrl);

        if (($parsed['scheme'] ?? null) !== 'https' || ($parsed['host'] ?? null) !== 'wa.me') {
            abort(500, 'URL tujuan WhatsApp tidak valid.');
        }

        return redirect()->away($whatsappUrl);
    }

    public function toggleWaContact(Request $request, Billing $billing): RedirectResponse
    {
        Gate::authorize('billings.wa_track');

        $validated = $request->validate([
            'action' => ['nullable', 'in:mark,unmark'],
        ]);

        $action = $validated['action'] ?? 'mark';

        if ($action === 'unmark') {
            if ($billing->wa_contacted_at !== null) {
                Log::info('WA contact confirmation unmarked', [
                    'billing_id' => $billing->id,
                    'previous_contacted_at' => $billing->wa_contacted_at?->toIso8601String(),
                    'previous_contacted_by' => $billing->wa_contacted_by,
                    'unmarked_by' => $request->user()?->id,
                ]);

                $billing->update([
                    'wa_contacted_at' => null,
                    'wa_contacted_by' => null,
                ]);
            }

            return back()->with('success', 'Status WhatsApp dikembalikan menjadi Belum dihubungi.');
        }

        if ($billing->wa_contacted_at === null) {
            $contactedAt = now('Asia/Jakarta');
            $billing->update([
                'wa_contacted_at' => $contactedAt,
                'wa_contacted_by' => $request->user()?->id,
            ]);

            Log::info('WA contact confirmation marked', [
                'billing_id' => $billing->id,
                'contacted_at' => $contactedAt->toIso8601String(),
                'contacted_by' => $request->user()?->id,
            ]);
        }

        return back()->with('success', 'Pelanggan ditandai sudah dihubungi via WA.');
    }

    public function exportCollection(Request $request, BillingCollectionExportService $exportService): StreamedResponse
    {
        Gate::authorize('billings.view');

        $validated = $request->validate([
            'period' => ['nullable', 'date_format:Y-m'],
            'region_id' => ['nullable', 'integer', 'exists:regions,id'],
            'status' => ['nullable', 'in:UNPAID,PARTIAL,OVERDUE,PAID'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $periodInput = $validated['period'] ?? now('Asia/Jakarta')->format('Y-m');
        $targetPeriod = Carbon::createFromFormat('Y-m', $periodInput, 'Asia/Jakarta')->startOfMonth();

        $regionId = isset($validated['region_id']) ? (int) $validated['region_id'] : null;
        $status = $validated['status'] ?? null;
        $search = $validated['search'] ?? null;

        return $exportService->streamXlsx($targetPeriod, $regionId, $status, $search);
    }
}
