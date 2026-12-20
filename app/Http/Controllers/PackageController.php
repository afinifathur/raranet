<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePackageRequest;
use App\Http\Requests\UpdatePackageRequest;
use App\Models\Package;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PackageController extends Controller
{
    public function index(): View
    {
        $packages = Package::withCount('customers')->orderByDesc('is_active')->orderBy('price')->get();

        return view('packages.index', compact('packages'));
    }

    public function store(StorePackageRequest $request): RedirectResponse
    {
        $package = Package::create($request->validated());

        return redirect()->route('packages.index')
            ->with('success', "Paket {$package->name} berhasil ditambahkan.");
    }

    public function update(UpdatePackageRequest $request, Package $package): RedirectResponse
    {
        $package->update($request->validated());

        return redirect()->route('packages.index')
            ->with('success', "Paket {$package->name} berhasil diperbarui.");
    }

    public function toggleStatus(Package $package): RedirectResponse
    {
        Gate::authorize('packages.manage');

        $package->update(['is_active' => ! $package->is_active]);

        $status = $package->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()->route('packages.index')
            ->with('success', "Paket {$package->name} berhasil {$status}.");
    }
}
