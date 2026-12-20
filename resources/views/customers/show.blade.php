<x-layouts.app :title="$customer->name">
    <!-- Header & Breadcrumb -->
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <a href="{{ route('customers.index') }}" class="inline-flex items-center gap-1 text-xs font-semibold text-slate-500 hover:text-slate-800 mb-1 transition-colors">
                &larr; Kembali ke Daftar Pelanggan
            </a>
            <div class="flex items-center gap-3">
                <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-slate-900">
                    {{ $customer->name }}
                </h1>
                <span class="font-mono text-xs font-bold text-blue-700 bg-blue-50 border border-blue-200/80 px-2 py-0.5 rounded-lg">
                    {{ $customer->customer_code }}
                </span>
                <x-badge :status="$customer->status->value" />
            </div>
        </div>

        <div class="flex items-center gap-2">
            <a href="https://wa.me/{{ preg_replace('/^0/', '62', preg_replace('/[^0-9]/', '', $customer->phone)) }}" 
               target="_blank"
               class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-xl shadow-xs transition-colors">
                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M12.031 6.172c-3.181 0-5.767 2.586-5.768 5.766-.001 1.298.38 2.27 1.019 3.287l-.582 2.128 2.182-.573c.978.58 1.911.928 3.145.929 3.178 0 5.767-2.587 5.768-5.766.001-3.187-2.575-5.771-5.764-5.771zm3.392 8.244c-.144.405-.837.774-1.17.824-.299.045-.677.063-1.092-.069-.252-.08-.575-.187-.988-.365-1.739-.751-2.874-2.502-2.961-2.617-.087-.116-.708-.94-.708-1.793s.448-1.273.607-1.446c.159-.173.346-.217.462-.217l.332.006c.106.005.249-.04.39.298.144.347.491 1.2.534 1.287.043.087.072.188.014.304-.058.116-.087.188-.173.289l-.26.304c-.087.086-.177.18-.076.354.101.174.449.741.964 1.201.662.591 1.221.774 1.394.86s.275.072.376-.043c.101-.116.433-.506.549-.68.116-.173.231-.145.39-.087s1.011.477 1.184.564.289.13.332.202c.043.072.043.419-.101.824z" />
                </svg>
                <span>Chat WA</span>
            </a>

            <a href="{{ route('customers.edit', $customer) }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-xl transition-colors">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                </svg>
                <span>Edit</span>
            </a>

            <!-- Toggle Status Form -->
            <form method="POST" action="{{ route('customers.toggle-status', $customer) }}" onsubmit="return confirm('Apakah Anda yakin ingin mengubah status pelanggan ini?');">
                @csrf
                @method('PATCH')
                <button type="submit" class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold rounded-xl transition-colors {{ $customer->status->value === 'ACTIVE' ? 'bg-amber-50 hover:bg-amber-100 text-amber-700' : 'bg-emerald-50 hover:bg-emerald-100 text-emerald-700' }}">
                    <span>{{ $customer->status->value === 'ACTIVE' ? 'Nonaktifkan' : 'Aktifkan' }}</span>
                </button>
            </form>
        </div>
    </div>

    <!-- Customer Overview Card -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
        
        <!-- Profile Details (2 Cols on Desktop) -->
        <div class="md:col-span-2 bg-white rounded-2xl p-5 sm:p-6 border border-slate-200/80 shadow-xs">
            <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider mb-4 pb-2 border-b border-slate-100">
                Informasi Pelanggan
            </h2>

            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-4 text-sm">
                <div>
                    <dt class="text-xs text-slate-400 font-medium">Nomor WhatsApp / HP</dt>
                    <dd class="mt-0.5 font-semibold text-slate-800">{{ $customer->phone }}</dd>
                </div>

                <div>
                    <dt class="text-xs text-slate-400 font-medium">Wilayah / Area</dt>
                    <dd class="mt-0.5 font-semibold text-slate-800">{{ $customer->region->name ?? '-' }}</dd>
                </div>

                <div>
                    <dt class="text-xs text-slate-400 font-medium">Paket Berlangganan</dt>
                    <dd class="mt-0.5 font-semibold text-slate-800">
                        {{ $customer->package->name ?? '-' }} 
                        <span class="text-xs text-blue-600 font-normal">
                            (Rp {{ number_format($customer->package->price ?? 0, 0, ',', '.') }})
                        </span>
                    </dd>
                </div>

                <div>
                    <dt class="text-xs text-slate-400 font-medium">Jatuh Tempo Bulanan</dt>
                    <dd class="mt-0.5 font-semibold text-slate-800">Setiap Tanggal {{ $customer->billing_day }}</dd>
                </div>

                <div>
                    <dt class="text-xs text-slate-400 font-medium">Tanggal Mulai Pemasangan</dt>
                    <dd class="mt-0.5 font-semibold text-slate-800">{{ $customer->started_at?->format('d F Y') }}</dd>
                </div>

                <div>
                    <dt class="text-xs text-slate-400 font-medium">NIK KTP</dt>
                    <dd class="mt-0.5 font-mono text-slate-800">{{ $customer->nik ?: '-' }}</dd>
                </div>

                <div class="sm:col-span-2">
                    <dt class="text-xs text-slate-400 font-medium">PPPoE User / IP Router</dt>
                    <dd class="mt-0.5 font-mono text-xs bg-slate-50 p-2 rounded-lg border border-slate-100 text-slate-700">
                        {{ $customer->network_identifier ?: 'Tidak diset' }}
                    </dd>
                </div>

                <div class="sm:col-span-2">
                    <dt class="text-xs text-slate-400 font-medium">Alamat Lengkap</dt>
                    <dd class="mt-0.5 text-slate-700 leading-relaxed">{{ $customer->address ?: 'Tidak ada catatan alamat.' }}</dd>
                </div>
            </dl>
        </div>

        <!-- Quick Summary & Actions -->
        <div class="bg-white rounded-2xl p-5 sm:p-6 border border-slate-200/80 shadow-xs flex flex-col justify-between">
            <div>
                <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider mb-4 pb-2 border-b border-slate-100">
                    Status Tagihan
                </h2>

                @php
                    $latestBilling = $customer->billings->first();
                    $unpaidBillingsCount = $customer->billings->where('status', '!=', \App\Enums\BillingStatus::PAID)->count();
                    $totalUnpaidAmount = $customer->billings->where('status', '!=', \App\Enums\BillingStatus::PAID)->sum('remaining_amount');
                @endphp

                <div class="space-y-4">
                    <div class="p-4 rounded-xl {{ $unpaidBillingsCount > 0 ? 'bg-rose-50/70 border border-rose-100' : 'bg-emerald-50/70 border border-emerald-100' }}">
                        <div class="text-xs font-semibold uppercase tracking-wider {{ $unpaidBillingsCount > 0 ? 'text-rose-600' : 'text-emerald-600' }}">
                            {{ $unpaidBillingsCount > 0 ? 'Ada Tagihan Tertunggak' : 'Semua Tagihan Lunas' }}
                        </div>
                        <div class="mt-1 text-2xl font-bold {{ $unpaidBillingsCount > 0 ? 'text-rose-700' : 'text-emerald-700' }}">
                            Rp {{ number_format($totalUnpaidAmount, 0, ',', '.') }}
                        </div>
                        <div class="mt-1 text-xs {{ $unpaidBillingsCount > 0 ? 'text-rose-600' : 'text-emerald-600' }}">
                            {{ $unpaidBillingsCount }} tagihan belum diselesaikan
                        </div>
                    </div>

                    @if($latestBilling && $latestBilling->status->value !== 'PAID')
                        <div>
                            <a href="{{ route('billings.index', ['search' => $customer->customer_code]) }}" 
                               class="w-full inline-flex items-center justify-center gap-2 py-2.5 px-4 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-xl shadow-xs transition-colors">
                                <span>Bayar Tagihan Terakhir</span> &rarr;
                            </a>
                        </div>
                    @endif
                </div>
            </div>

            @can('customers.delete')
            <!-- Danger Zone: Delete -->
            <div class="pt-4 mt-6 border-t border-slate-100">
                <form method="POST" action="{{ route('customers.destroy', $customer) }}" onsubmit="return confirm('PERINGATAN: Apakah Anda yakin ingin menghapus pelanggan ini? Seluruh riwayat tagihan & pembayaran tetap tersimpan aman di database.');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="text-xs font-semibold text-rose-600 hover:text-rose-800 hover:underline">
                        Hapus Pelanggan
                    </button>
                </form>
            </div>
            @endcan
        </div>
    </div>

    <!-- History Tagihan Bulanan -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
            <div>
                <h2 class="text-base font-semibold text-slate-900 tracking-tight">Riwayat Tagihan Bulanan</h2>
                <p class="text-xs text-slate-400 mt-0.5">Daftar invoice dan pencatatan pembayaran pelanggan ini</p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-600">
                <thead class="bg-slate-50/75 text-[11px] font-semibold text-slate-400 uppercase tracking-wider border-b border-slate-100">
                    <tr>
                        <th class="px-5 py-3">Periode</th>
                        <th class="px-5 py-3">Jatuh Tempo</th>
                        <th class="px-5 py-3">Harga Paket</th>
                        <th class="px-5 py-3">Diskon</th>
                        <th class="px-5 py-3">Total Tagihan</th>
                        <th class="px-5 py-3">Dibayar</th>
                        <th class="px-5 py-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($customer->billings as $b)
                        <tr class="hover:bg-slate-50/50 transition-colors">
                            <td class="px-5 py-4 whitespace-nowrap font-semibold text-slate-900">
                                {{ $b->billing_period->translatedFormat('F Y') }}
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-xs {{ $b->isOverdue() ? 'text-rose-600 font-bold' : 'text-slate-600' }}">
                                {{ $b->due_date->format('d/m/Y') }}
                                @if($b->isOverdue())
                                    <span class="block text-[10px] text-rose-500 font-medium">(Terlambat)</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-xs">
                                Rp {{ number_format($b->package_price, 0, ',', '.') }}
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-xs text-slate-400">
                                {{ $b->discount > 0 ? 'Rp ' . number_format($b->discount, 0, ',', '.') : '-' }}
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap font-bold text-slate-900">
                                Rp {{ number_format($b->amount_due, 0, ',', '.') }}
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-xs">
                                <span class="font-semibold text-emerald-600">Rp {{ number_format($b->total_paid, 0, ',', '.') }}</span>
                                @if($b->remaining_amount > 0 && $b->total_paid > 0)
                                    <span class="block text-[10px] text-rose-500">Sisa: Rp {{ number_format($b->remaining_amount, 0, ',', '.') }}</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap">
                                <x-badge :status="$b->isOverdue() ? 'OVERDUE' : $b->status->value" size="sm" />
                            </td>
                        </tr>

                        <!-- Sub-row: Riwayat Pembayaran (jika ada) -->
                        @if($b->payments->isNotEmpty())
                            <tr class="bg-slate-50/40">
                                <td colspan="7" class="px-5 py-2.5 text-xs">
                                    <div class="flex flex-wrap items-center gap-4 text-slate-500 pl-4 border-l-2 border-emerald-400">
                                        <span class="font-semibold text-slate-700">Rincian Pembayaran:</span>
                                        @foreach($b->payments as $pm)
                                            <span class="inline-flex items-center gap-1.5">
                                                <span>{{ $pm->paid_at->format('d/m/Y') }}</span>
                                                <span class="font-bold text-slate-800">Rp {{ number_format($pm->amount, 0, ',', '.') }}</span>
                                                <x-badge :status="$pm->method->value" size="sm" :dot="false" />
                                                <span class="text-slate-400">({{ $pm->recorder->name ?? 'Admin' }})</span>
                                            </span>
                                        @endforeach
                                    </div>
                                </td>
                            </tr>
                        @endif
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-8 text-center text-slate-400 text-sm">
                                Belum ada tagihan yang dibuat untuk pelanggan ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-layouts.app>
