<?php

namespace App\Http\Controllers;

use App\Enums\CustomerStatus;
use App\Http\Requests\StoreRegionRequest;
use App\Http\Requests\UpdateRegionRequest;
use App\Models\Region;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class RegionController extends Controller
{
    public function index(): View
    {
        $regions = Region::withCount([
            'customers as active_customers_count' => fn ($q) => $q->where('status', CustomerStatus::ACTIVE),
            'customers as total_customers_count',
        ])->ordered()->get();

        return view('regions.index', compact('regions'));
    }

    public function store(StoreRegionRequest $request): RedirectResponse
    {
        $region = DB::transaction(function () use ($request): Region {
            $nextOrder = ((int) Region::lockForUpdate()->max('sort_order')) + 1;

            return Region::create([
                'name' => $request->validated('name'),
                'sort_order' => $nextOrder,
            ]);
        });

        return redirect()->route('regions.index')
            ->with('success', "Wilayah {$region->name} berhasil ditambahkan.");
    }

    public function update(UpdateRegionRequest $request, Region $region): RedirectResponse
    {
        $region->update($request->validated());

        return redirect()->route('regions.index')
            ->with('success', "Wilayah {$region->name} berhasil diperbarui.");
    }

    public function move(Request $request, Region $region): RedirectResponse
    {
        Gate::authorize('regions.manage');

        $validated = $request->validate([
            'direction' => ['required', 'in:up,down'],
        ]);

        DB::transaction(function () use ($region, $validated): void {
            $ordered = Region::ordered()->lockForUpdate()->get()->values();
            $currentIndex = $ordered->search(fn (Region $item): bool => $item->id === $region->id);

            if ($currentIndex === false) {
                return;
            }

            $targetIndex = $validated['direction'] === 'up'
                ? $currentIndex - 1
                : $currentIndex + 1;

            if ($targetIndex >= 0 && $targetIndex < $ordered->count()) {
                $swap = $ordered[$targetIndex];
                $ordered[$targetIndex] = $ordered[$currentIndex];
                $ordered[$currentIndex] = $swap;
            }

            // Normalize all sort_order values 1..N sequentially (no duplicates, no gaps)
            foreach ($ordered->values() as $idx => $item) {
                $newOrder = $idx + 1;
                if ((int) $item->sort_order !== $newOrder) {
                    $item->update(['sort_order' => $newOrder]);
                }
            }
        });

        return redirect()->route('regions.index')
            ->with('success', "Urutan wilayah {$region->name} berhasil diperbarui.");
    }
}
