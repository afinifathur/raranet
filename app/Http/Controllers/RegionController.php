<?php

namespace App\Http\Controllers;

use App\Enums\CustomerStatus;
use App\Http\Requests\StoreRegionRequest;
use App\Http\Requests\UpdateRegionRequest;
use App\Models\Region;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class RegionController extends Controller
{
    public function index(): View
    {
        $regions = Region::withCount([
            'customers as active_customers_count' => fn ($q) => $q->where('status', CustomerStatus::ACTIVE),
            'customers as total_customers_count',
        ])->orderBy('name')->get();

        return view('regions.index', compact('regions'));
    }

    public function store(StoreRegionRequest $request): RedirectResponse
    {
        $region = Region::create($request->validated());

        return redirect()->route('regions.index')
            ->with('success', "Wilayah {$region->name} berhasil ditambahkan.");
    }

    public function update(UpdateRegionRequest $request, Region $region): RedirectResponse
    {
        $region->update($request->validated());

        return redirect()->route('regions.index')
            ->with('success', "Wilayah {$region->name} berhasil diperbarui.");
    }
}
