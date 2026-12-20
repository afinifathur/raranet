<?php

namespace App\Http\Controllers;

use App\Enums\CustomerStatus;
use App\Http\Requests\StoreCustomerRequest;
use App\Http\Requests\UpdateCustomerRequest;
use App\Models\Customer;
use App\Models\Package;
use App\Models\Region;
use App\Services\CustomerCodeGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->query('search');
        $regionId = $request->query('region_id');
        $packageId = $request->query('package_id');
        $status = $request->query('status');

        $query = Customer::with(['region', 'package']);

        if (! empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('customer_code', 'like', "%{$search}%");
            });
        }

        if (! empty($regionId)) {
            $query->where('region_id', $regionId);
        }

        if (! empty($packageId)) {
            $query->where('package_id', $packageId);
        }

        if (! empty($status)) {
            $query->where('status', $status);
        }

        $customers = $query->latest('id')->paginate(12)->withQueryString();

        $regions = Region::orderBy('name')->get();
        $packages = Package::orderBy('name')->get();
        $statuses = CustomerStatus::cases();

        $totalActive = Customer::where('status', CustomerStatus::ACTIVE)->count();
        $totalInactive = Customer::where('status', CustomerStatus::INACTIVE)->count();

        return view('customers.index', compact(
            'customers',
            'regions',
            'packages',
            'statuses',
            'search',
            'regionId',
            'packageId',
            'status',
            'totalActive',
            'totalInactive'
        ));
    }

    public function create(): View
    {
        $regions = Region::orderBy('name')->get();
        $packages = Package::where('is_active', true)->orderBy('price')->get();

        return view('customers.create', compact('regions', 'packages'));
    }

    public function store(StoreCustomerRequest $request): RedirectResponse
    {
        $customer = app(CustomerCodeGenerator::class)->createCustomer($request->validated());

        return redirect()->route('customers.show', $customer)
            ->with('success', "Pelanggan {$customer->name} ({$customer->customer_code}) berhasil ditambahkan.");
    }

    public function show(Customer $customer): View
    {
        $customer->load([
            'region',
            'package',
            'billings' => fn ($q) => $q->with('payments.recorder')->orderByDesc('billing_period'),
        ]);

        return view('customers.show', compact('customer'));
    }

    public function edit(Customer $customer): View
    {
        $regions = Region::orderBy('name')->get();
        $packages = Package::orderBy('price')->get();

        return view('customers.edit', compact('customer', 'regions', 'packages'));
    }

    public function update(UpdateCustomerRequest $request, Customer $customer): RedirectResponse
    {
        $customer->update($request->validated());

        return redirect()->route('customers.show', $customer)
            ->with('success', "Data pelanggan {$customer->name} berhasil diperbarui.");
    }

    public function toggleStatus(Customer $customer): RedirectResponse
    {
        $newStatus = $customer->status === CustomerStatus::ACTIVE
            ? CustomerStatus::INACTIVE
            : CustomerStatus::ACTIVE;

        $customer->update([
            'status' => $newStatus,
            'ended_at' => $newStatus === CustomerStatus::INACTIVE ? now()->toDateString() : null,
        ]);

        $statusLabel = $newStatus === CustomerStatus::ACTIVE ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Pelanggan {$customer->name} berhasil {$statusLabel}.");
    }

    public function destroy(Customer $customer): RedirectResponse
    {
        Gate::authorize('customers.delete');

        $customerName = $customer->name;
        $customer->delete();

        return redirect()->route('customers.index')
            ->with('success', "Pelanggan {$customerName} berhasil dihapus.");
    }
}
