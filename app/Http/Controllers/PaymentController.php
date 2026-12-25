<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Http\Requests\StorePaymentRequest;
use App\Models\Billing;
use App\Models\Payment;
use App\Models\Region;
use App\Services\PaymentService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function __construct(
        protected PaymentService $paymentService
    ) {}

    public function index(Request $request): View
    {
        $dateFrom = $request->query('date_from', now()->startOfMonth()->toDateString());
        $dateTo = $request->query('date_to', now()->endOfMonth()->toDateString());
        $method = $request->query('method');
        $regionId = $request->query('region_id');
        $search = $request->query('search');

        $query = Payment::with(['billing.customer.region', 'recorder'])
            ->whereBetween('paid_at', [
                Carbon::parse($dateFrom)->startOfDay(),
                Carbon::parse($dateTo)->endOfDay(),
            ]);

        if (! empty($method)) {
            $query->where('method', $method);
        }

        if (! empty($regionId)) {
            $query->whereHas('billing.customer', fn ($q) => $q->where('region_id', $regionId));
        }

        if (! empty($search)) {
            $query->whereHas('billing.customer', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('customer_code', 'like', "%{$search}%");
            });
        }

        $payments = $query->latest('paid_at')->paginate(15)->withQueryString();

        // Totals for the filtered query using SQL aggregation
        $summary = (clone $query)
            ->reorder()
            ->selectRaw('
                COUNT(*) as total_count,
                COALESCE(SUM(amount), 0) as total_collected,
                COALESCE(SUM(CASE WHEN method = ? THEN amount ELSE 0 END), 0) as total_cash,
                COALESCE(SUM(CASE WHEN method = ? THEN amount ELSE 0 END), 0) as total_transfer
            ', [PaymentMethod::CASH->value, PaymentMethod::TRANSFER->value])
            ->first();

        $totalCount = (int) ($summary->total_count ?? 0);
        $totalCollected = (float) ($summary->total_collected ?? 0);
        $totalCash = (float) ($summary->total_cash ?? 0);
        $totalTransfer = (float) ($summary->total_transfer ?? 0);

        $regions = Region::orderBy('name')->get();
        $methods = PaymentMethod::cases();

        return view('payments.index', compact(
            'payments',
            'regions',
            'methods',
            'dateFrom',
            'dateTo',
            'method',
            'regionId',
            'search',
            'totalCollected',
            'totalCash',
            'totalTransfer',
            'totalCount'
        ));
    }

    public function store(StorePaymentRequest $request): RedirectResponse
    {
        $admin = $request->user();
        abort_if($admin === null, 401, 'Authenticated user is required to record payments.');

        $billing = Billing::with('customer')->findOrFail($request->validated('billing_id'));

        $payment = $this->paymentService->recordPayment(
            billing: $billing,
            amount: (float) $request->validated('amount'),
            method: $request->validated('method'),
            recordedBy: $admin,
            notes: $request->validated('notes'),
            paidAt: $request->validated('paid_at')
        );

        $formattedAmount = 'Rp '.number_format($payment->amount, 0, ',', '.');
        $customerName = $billing->customer->name ?? 'Pelanggan';

        return back()->with('success', "Pembayaran {$formattedAmount} untuk {$customerName} berhasil disimpan.");
    }
}
