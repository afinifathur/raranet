<x-layouts.app title="Data Pelanggan">
    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-slate-900">
                Daftar Pelanggan
            </h1>
            <p class="text-sm text-slate-500 mt-1">
                Total <span class="font-semibold text-slate-800">{{ $totalActive }}</span> pelanggan aktif, <span class="font-semibold text-slate-800">{{ $totalInactive }}</span> nonaktif
            </p>
        </div>

        <a href="{{ route('customers.create') }}" 
           class="inline-flex items-center gap-2 px-4 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-xl shadow-xs transition-colors self-start sm:self-auto">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
            </svg>
            <span>Tambah Pelanggan</span>
        </a>
    </div>

    <!-- Filters & Search Bar -->
    <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/80 shadow-xs mb-6">
        <form method="GET" action="{{ route('customers.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            <!-- Search Input -->
            <div class="lg:col-span-2 relative">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </div>
                <input type="text" 
                       name="search" 
                       value="{{ $search }}" 
                       placeholder="Cari nama, HP, atau kode..." 
                       class="w-full pl-10 pr-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-800 placeholder-slate-400 focus:bg-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all">
            </div>

            <!-- Region Filter -->
            <div>
                <select name="region_id" onchange="this.form.submit()" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-700 focus:bg-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all">
                    <option value="">Semua Wilayah</option>
                    @foreach($regions as $r)
                        <option value="{{ $r->id }}" {{ $regionId == $r->id ? 'selected' : '' }}>{{ $r->name }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Package Filter -->
            <div>
                <select name="package_id" onchange="this.form.submit()" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-700 focus:bg-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all">
                    <option value="">Semua Paket</option>
                    @foreach($packages as $p)
                        <option value="{{ $p->id }}" {{ $packageId == $p->id ? 'selected' : '' }}>{{ $p->name }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Status Filter -->
            <div class="flex items-center gap-2">
                <select name="status" onchange="this.form.submit()" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-700 focus:bg-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all">
                    <option value="">Semua Status</option>
                    @foreach($statuses as $st)
                        <option value="{{ $st->value }}" {{ $status === $st->value ? 'selected' : '' }}>{{ $st->value === 'ACTIVE' ? 'Aktif' : 'Nonaktif' }}</option>
                    @endforeach
                </select>

                @if($search || $regionId || $packageId || $status)
                    <a href="{{ route('customers.index') }}" title="Reset filter" class="p-2 text-slate-400 hover:text-slate-600 hover:bg-slate-100 rounded-xl transition-colors shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Desktop Table (Hidden on mobile) -->
    <div class="hidden md:block bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden mb-6">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-600">
                <thead class="bg-slate-50/75 text-[11px] font-semibold text-slate-400 uppercase tracking-wider border-b border-slate-100">
                    <tr>
                        <th class="px-5 py-3">Kode</th>
                        <th class="px-5 py-3">Nama & Kontak</th>
                        <th class="px-5 py-3">Wilayah</th>
                        <th class="px-5 py-3">Paket</th>
                        <th class="px-5 py-3 text-center">JT</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($customers as $customer)
                        <tr class="hover:bg-slate-50/50 transition-colors">
                            <td class="px-5 py-4 whitespace-nowrap font-mono text-xs font-semibold text-blue-600">
                                {{ $customer->customer_code }}
                            </td>
                            <td class="px-5 py-4">
                                <a href="{{ route('customers.show', $customer) }}" class="font-semibold text-slate-900 hover:text-blue-600 transition-colors block">
                                    {{ $customer->name }}
                                </a>
                                <div class="text-xs text-slate-400 mt-0.5">{{ $customer->phone }}</div>
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-xs text-slate-600">
                                {{ $customer->region->name ?? '-' }}
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap">
                                <div class="font-medium text-slate-800 text-xs">{{ $customer->package->name ?? '-' }}</div>
                                <div class="text-[11px] text-slate-400">Rp {{ number_format($customer->package->price ?? 0, 0, ',', '.') }}</div>
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-center font-semibold text-slate-700 text-xs">
                                Tgl {{ $customer->billing_day }}
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap">
                                <x-badge :status="$customer->status->value" size="sm" />
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-right space-x-2">
                                <a href="{{ route('customers.show', $customer) }}" class="inline-flex items-center px-2.5 py-1.5 text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-lg transition-colors">
                                    Detail
                                </a>
                                <a href="{{ route('customers.edit', $customer) }}" class="inline-flex items-center px-2.5 py-1.5 text-xs font-semibold text-blue-700 bg-blue-50 hover:bg-blue-100 rounded-lg transition-colors">
                                    Edit
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-12 text-center text-slate-400">
                                <x-empty-state 
                                    title="Tidak ada data pelanggan" 
                                    description="Coba ubah kata kunci pencarian atau tambahkan pelanggan baru."
                                    actionText="Tambah Pelanggan"
                                    :actionUrl="route('customers.create')" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Mobile Cards List (Visible only on mobile/tablet) -->
    <div class="md:hidden space-y-3 mb-6">
        @forelse($customers as $customer)
            <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs flex flex-col justify-between">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="font-mono text-[11px] font-semibold text-blue-600 bg-blue-50 px-1.5 py-0.5 rounded">
                                {{ $customer->customer_code }}
                            </span>
                            <x-badge :status="$customer->status->value" size="sm" />
                        </div>
                        <h3 class="font-bold text-slate-900 text-base mt-1.5">
                            {{ $customer->name }}
                        </h3>
                        <p class="text-xs text-slate-500 mt-0.5">{{ $customer->phone }}</p>
                    </div>

                    <div class="text-right">
                        <div class="text-xs font-semibold text-slate-700">
                            {{ $customer->package->name ?? '-' }}
                        </div>
                        <div class="text-[11px] text-slate-400 mt-0.5">
                            Rp {{ number_format($customer->package->price ?? 0, 0, ',', '.') }}
                        </div>
                    </div>
                </div>

                <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                    <div class="flex items-center gap-2">
                        <span class="truncate max-w-[120px]">{{ $customer->region->name ?? '-' }}</span>
                        <span>·</span>
                        <span class="font-medium text-slate-700">JT: Tgl {{ $customer->billing_day }}</span>
                    </div>

                    <div class="flex items-center gap-2">
                        <a href="{{ route('customers.edit', $customer) }}" class="px-2.5 py-1 text-xs font-semibold text-slate-600 bg-slate-100 rounded-lg">
                            Edit
                        </a>
                        <a href="{{ route('customers.show', $customer) }}" class="px-3 py-1 text-xs font-semibold text-blue-700 bg-blue-50 rounded-lg">
                            Detail
                        </a>
                    </div>
                </div>
            </div>
        @empty
            <x-empty-state 
                title="Tidak ada pelanggan ditemukan" 
                description="Ubah filter pencarian atau tambahkan pelanggan baru."
                actionText="Tambah Pelanggan"
                :actionUrl="route('customers.create')" />
        @endforelse
    </div>

    <!-- Pagination -->
    @if($customers->hasPages())
        <div class="mt-6">
            {{ $customers->links() }}
        </div>
    @endif
</x-layouts.app>
