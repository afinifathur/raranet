<x-layouts.app title="Riwayat Pembayaran">
    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-slate-900">
                Riwayat Pembayaran
            </h1>
            <p class="text-sm text-slate-500 mt-1">
                Catatan pemasukan kas & transfer dari tagihan pelanggan
            </p>
        </div>

        <a href="{{ route('billings.index', ['status' => 'UNPAID']) }}" 
           class="inline-flex items-center gap-2 px-4 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-xl shadow-xs transition-colors self-start sm:self-auto">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
            </svg>
            <span>Catat Pembayaran Tagihan</span>
        </a>
    </div>

    <!-- Summary Stat Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 mb-6">
        <x-stat-card 
            title="Total Terkumpul"
            :value="'Rp ' . number_format($totalCollected, 0, ',', '.')"
            :subtitle="$totalCount . ' transaksi pembayaran'"
            color="emerald" />

        <x-stat-card 
            title="Total Tunai (Cash)"
            :value="'Rp ' . number_format($totalCash, 0, ',', '.')"
            subtitle="Penerimaan langsung di kasir"
            color="blue" />

        <x-stat-card 
            title="Total Transfer"
            :value="'Rp ' . number_format($totalTransfer, 0, ',', '.')"
            subtitle="Penerimaan rekening bank"
            color="purple" />

        <x-stat-card 
            title="Rata-rata / Transaksi"
            :value="'Rp ' . number_format($totalCount > 0 ? $totalCollected / $totalCount : 0, 0, ',', '.')"
            subtitle="Nominal rata-rata pembayaran"
            color="slate" />
    </div>

    <!-- Filter Bar -->
    <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/80 shadow-xs mb-6">
        <form method="GET" action="{{ route('payments.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            <!-- Search -->
            <div class="relative">
                <input type="text" 
                       name="search" 
                       value="{{ $search }}" 
                       placeholder="Cari nama atau kode..." 
                       class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-800 placeholder-slate-400 focus:bg-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all">
            </div>

            <!-- Dari Tanggal -->
            <div>
                <input type="date" 
                       name="date_from" 
                       value="{{ $dateFrom }}" 
                       onchange="this.form.submit()" 
                       class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-700 focus:bg-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all">
            </div>

            <!-- Sampai Tanggal -->
            <div>
                <input type="date" 
                       name="date_to" 
                       value="{{ $dateTo }}" 
                       onchange="this.form.submit()" 
                       class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-700 focus:bg-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all">
            </div>

            <!-- Metode -->
            <div>
                <select name="method" onchange="this.form.submit()" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-700 focus:bg-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all">
                    <option value="">Semua Metode</option>
                    @foreach($methods as $m)
                        <option value="{{ $m->value }}" {{ $method === $m->value ? 'selected' : '' }}>
                            {{ $m->value === 'CASH' ? 'Tunai (Cash)' : 'Transfer Bank' }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Wilayah -->
            <div class="flex items-center gap-2">
                <select name="region_id" onchange="this.form.submit()" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-700 focus:bg-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all">
                    <option value="">Semua Wilayah</option>
                    @foreach($regions as $r)
                        <option value="{{ $r->id }}" {{ $regionId == $r->id ? 'selected' : '' }}>{{ $r->name }}</option>
                    @endforeach
                </select>

                @if($search || $method || $regionId)
                    <a href="{{ route('payments.index') }}" title="Reset" class="p-2 text-slate-400 hover:text-slate-600 hover:bg-slate-100 rounded-xl transition-colors shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Desktop Table -->
    <div class="hidden md:block bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden mb-6">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-600">
                <thead class="bg-slate-50/75 text-[11px] font-semibold text-slate-400 uppercase tracking-wider border-b border-slate-100">
                    <tr>
                        <th class="px-5 py-3">Waktu Bayar</th>
                        <th class="px-5 py-3">Pelanggan</th>
                        <th class="px-5 py-3">Wilayah</th>
                        <th class="px-5 py-3">Periode Tagihan</th>
                        <th class="px-5 py-3">Metode</th>
                        <th class="px-5 py-3">Dicatat Oleh</th>
                        <th class="px-5 py-3 text-right">Nominal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($payments as $pm)
                        <tr class="hover:bg-slate-50/50 transition-colors">
                            <td class="px-5 py-4 whitespace-nowrap text-xs text-slate-600">
                                <span class="font-semibold text-slate-900 block">{{ $pm->paid_at->format('d/m/Y') }}</span>
                                <span class="text-slate-400 text-[11px]">{{ $pm->paid_at->format('H:i') }} WIB</span>
                            </td>
                            <td class="px-5 py-4">
                                <a href="{{ route('customers.show', $pm->billing->customer_id) }}" class="font-semibold text-slate-900 hover:text-blue-600 transition-colors block">
                                    {{ $pm->billing->customer->name ?? '-' }}
                                </a>
                                <div class="font-mono text-xs text-slate-400 mt-0.5">
                                    {{ $pm->billing->customer->customer_code ?? '-' }}
                                </div>
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-xs text-slate-600">
                                {{ $pm->billing->customer->region->name ?? '-' }}
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-xs text-slate-700 font-medium">
                                {{ $pm->billing->billing_period->translatedFormat('F Y') }}
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap">
                                <x-badge :status="$pm->method->value" size="sm" />
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-xs text-slate-500">
                                {{ $pm->recorder->name ?? 'Admin' }}
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-right font-extrabold text-slate-900">
                                Rp {{ number_format($pm->amount, 0, ',', '.') }}
                                @if($pm->notes)
                                    <span class="block text-[10px] text-slate-400 font-normal italic truncate max-w-xs ml-auto">
                                        "{{ $pm->notes }}"
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-12 text-center text-slate-400">
                                <x-empty-state 
                                    title="Tidak ada riwayat pembayaran" 
                                    description="Coba sesuaikan rentang tanggal atau metode filter di atas." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Mobile Cards List -->
    <div class="md:hidden space-y-3 mb-6">
        @forelse($payments as $pm)
            <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="font-mono text-[11px] font-semibold text-blue-600 bg-blue-50 px-1.5 py-0.5 rounded">
                                {{ $pm->billing->customer->customer_code ?? '-' }}
                            </span>
                            <x-badge :status="$pm->method->value" size="sm" />
                        </div>
                        <h3 class="font-bold text-slate-900 text-base mt-1.5">
                            {{ $pm->billing->customer->name ?? 'Pelanggan' }}
                        </h3>
                        <p class="text-xs text-slate-400 mt-0.5">Tagihan {{ $pm->billing->billing_period->translatedFormat('M Y') }}</p>
                    </div>

                    <div class="text-right">
                        <div class="text-base font-extrabold text-emerald-600">
                            Rp {{ number_format($pm->amount, 0, ',', '.') }}
                        </div>
                        <div class="text-[11px] text-slate-400 mt-0.5">
                            {{ $pm->paid_at->format('d/m/Y H:i') }}
                        </div>
                    </div>
                </div>

                <div class="mt-3 pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-400">
                    <span>Admin: <strong class="text-slate-700 font-medium">{{ $pm->recorder->name ?? 'Admin' }}</strong></span>
                    <span>{{ $pm->billing->customer->region->name ?? '-' }}</span>
                </div>
            </div>
        @empty
            <x-empty-state 
                title="Tidak ada riwayat pembayaran" 
                description="Sesuaikan filter tanggal untuk melihat transaksi lainnya." />
        @endforelse
    </div>

    <!-- Pagination -->
    @if($payments->hasPages())
        <div class="mt-6">
            {{ $payments->links() }}
        </div>
    @endif
</x-layouts.app>
