<?php

namespace App\Http\Controllers;

use App\Http\Requests\BillingCalendarRequest;
use App\Models\Region;
use App\Services\BillingCalendarService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class BillingCalendarController extends Controller
{
    public function __construct(
        protected BillingCalendarService $calendarService
    ) {}

    public function index(BillingCalendarRequest $request): View
    {
        Gate::authorize('billings.view');

        $validated = $request->validated();
        $periodInput = $validated['period'];
        $regionId = isset($validated['region_id']) ? (int) $validated['region_id'] : null;
        $status = $validated['status'] ?? null;
        $selectedDate = $validated['date'] ?? null;

        $calendar = $this->calendarService->getCalendarData($periodInput, $regionId, $status);
        $targetPeriod = $calendar['target_period'];
        $prevPeriod = $targetPeriod->copy()->subMonth()->format('Y-m');
        $nextPeriod = $targetPeriod->copy()->addMonth()->format('Y-m');
        $currentPeriod = now('Asia/Jakarta')->format('Y-m');

        $selectedDayBillings = $selectedDate !== null
            ? $this->calendarService->getDayBillings($periodInput, $selectedDate, $regionId, $status)
            : collect();

        $regions = Region::ordered()->get();

        return view('billing-calendar.index', [
            'periodInput' => $periodInput,
            'targetPeriod' => $targetPeriod,
            'prevPeriod' => $prevPeriod,
            'nextPeriod' => $nextPeriod,
            'currentPeriod' => $currentPeriod,
            'regionId' => $regionId,
            'status' => $status,
            'regions' => $regions,
            'summary' => $calendar['summary'],
            'weeks' => $calendar['weeks'],
            'selectedDate' => $selectedDate,
            'selectedDayBillings' => $selectedDayBillings,
        ]);
    }

    public function day(BillingCalendarRequest $request): JsonResponse
    {
        Gate::authorize('billings.view');

        $validated = $request->validated();
        $periodInput = $validated['period'];
        $date = $validated['date'] ?? now('Asia/Jakarta')->toDateString();
        $regionId = isset($validated['region_id']) ? (int) $validated['region_id'] : null;
        $status = $validated['status'] ?? null;

        $billings = $this->calendarService->getDayBillings($periodInput, $date, $regionId, $status);
        $formattedDate = Carbon::createFromFormat('Y-m-d', $date, 'Asia/Jakarta')->translatedFormat('l, d F Y');

        $openBillings = $billings->where('raw_status', '!=', 'PAID');

        return response()->json([
            'date' => $date,
            'formatted_date' => $formattedDate,
            'total_count' => $billings->count(),
            'wa_summary' => [
                'contacted' => $openBillings->where('wa_contacted', true)->count(),
                'uncontacted' => $openBillings->where('wa_contacted', false)->count(),
            ],
            'billings' => $billings->values(),
        ]);
    }
}
