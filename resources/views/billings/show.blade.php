<x-layouts.app :title="'Tagihan ' . ($billing->customer->name ?? 'Pelanggan') . ' - ' . $billing->billing_period->translatedFormat('F Y')">
    <div class="max-w-2xl mx-auto">
        <!-- Header -->
        <div class="mb-6 flex items-center justify-between">
            <div>
                <a href="{{ route('billings.index') }}" class="inline-flex items-center gap-1 text-xs font-semibold text-slate-500 hover:text-slate-800 mb-1 transition-colors">
                    &larr; Kembali ke Daftar Tagihan
                </a>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">
                    Rincian Tagihan
                </h1>
                <p class="text-xs text-slate-500 mt-0.5">Periode: <span class="font-semibold text-slate-800">{{ $billing->billing_period->translatedFormat('F Y') }}</span></p>
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ $whatsappUrl }}" 
                   target="_blank"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-xl shadow-xs transition-colors">
                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M12.031 6.172c-3.181 0-5.767 2.586-5.768 5.766-.001 1.298.38 2.27 1.019 3.287l-.582 2.128 2.182-.573c.978.58 1.911.928 3.145.929 3.178 0 5.767-2.587 5.768-5.766.001-3.187-2.575-5.771-5.764-5.771zm3.392 8.244c-.144.405-.837.774-1.17.824-.299.045-.677.063-1.092-.069-.252-.08-.575-.187-.988-.365-1.739-.751-2.874-2.502-2.961-2.617-.087-.116-.708-.94-.708-1.793s.448-1.273.607-1.446c.159-.173.346-.217.462-.217l.332.006c.106.005.249-.04.39.298.144.347.491 1.2.534 1.287.043.087.072.188.014.304-.058.116-.087.188-.173.289l-.26.304c-.087.086-.177.18-.076.354.101.174.449.741.964 1.201.662.591 1.221.774 1.394.86s.275.072.376-.043c.101-.116.433-.506.549-.68.116-.173.231-.145.39-.087s1.011.477 1.184.564.289.13.332.202c.043.072.043.419-.101.824z" />
                    </svg>
                    <span>Kirim WA</span>
                </a>
            </div>
        </div>

        <!-- Invoice Card -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-6 sm:p-8 space-y-6">
            <!-- Invoice Top Info -->
            <div class="flex items-start justify-between gap-4 pb-6 border-b border-slate-100">
                <div>
                    <div class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Pelanggan</div>
                    <div class="text-lg font-bold text-slate-900 mt-1">{{ $billing->customer->name ?? '-' }}</div>
                    <div class="font-mono text-xs font-semibold text-blue-600">{{ $billing->customer->customer_code ?? '-' }}</div>
                    <div class="text-xs text-slate-500 mt-1">{{ $billing->customer->phone ?? '-' }}</div>
                    <div class="text-xs text-slate-500">{{ $billing->customer->region->name ?? '-' }}</div>
                </div>

                <div class="text-right">
                    <div class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Status Tagihan</div>
                    <div class="mt-1">
                        <x-badge :status="$billing->isOverdue() ? 'OVERDUE' : $billing->status->value" size="lg" />
                    </div>
                    <div class="text-xs text-slate-500 mt-2">
                        Jatuh Tempo: <span class="font-bold text-slate-800">{{ $billing->due_date->format('d F Y') }}</span>
                    </div>
                </div>
            </div>

            <!-- Breakdown Table -->
            <div>
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-xs text-slate-400 font-semibold uppercase tracking-wider border-b border-slate-100">
                            <th class="py-2 text-left">Deskripsi Layanan</th>
                            <th class="py-2 text-right">Jumlah</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr>
                            <td class="py-3 text-slate-800">
                                <div class="font-semibold">{{ $billing->customer->package->name ?? 'Paket Internet' }}</div>
                                <div class="text-xs text-slate-400">Periode {{ $billing->billing_period->translatedFormat('F Y') }}</div>
                            </td>
                            <td class="py-3 text-right font-medium text-slate-900">
                                Rp {{ number_format($billing->package_price, 0, ',', '.') }}
                            </td>
                        </tr>
                        @if($billing->discount > 0)
                            <tr>
                                <td class="py-3 text-slate-600 text-xs">Potongan / Diskon</td>
                                <td class="py-3 text-right text-xs font-semibold text-rose-600">
                                    - Rp {{ number_format($billing->discount, 0, ',', '.') }}
                                </td>
                            </tr>
                        @endif
                        <tr class="font-bold text-slate-900 bg-slate-50">
                            <td class="py-3 px-3 rounded-l-xl">Total Tagihan</td>
                            <td class="py-3 px-3 text-right rounded-r-xl text-base">
                                Rp {{ number_format($billing->amount_due, 0, ',', '.') }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Payment Summary Section -->
            <div class="pt-4 border-t border-slate-100">
                <div class="flex items-center justify-between text-sm mb-2">
                    <span class="text-slate-500">Total Telah Dibayar:</span>
                    <span class="font-bold text-emerald-600">Rp {{ number_format($billing->total_paid, 0, ',', '.') }}</span>
                </div>
                <div class="flex items-center justify-between text-base font-bold">
                    <span class="text-slate-800">Sisa Tagihan:</span>
                    <span class="{{ $billing->remaining_amount > 0 ? 'text-rose-600' : 'text-slate-900' }}">
                        Rp {{ number_format($billing->remaining_amount, 0, ',', '.') }}
                    </span>
                </div>
            </div>

            <!-- Payments History List -->
            @if($billing->payments->isNotEmpty())
                <div class="pt-4 border-t border-slate-100">
                    <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wider mb-3">
                        Riwayat Pembayaran
                    </h3>
                    <div class="space-y-2">
                        @foreach($billing->payments as $pm)
                            <div class="p-3 rounded-xl bg-slate-50 border border-slate-100 flex items-center justify-between text-xs">
                                <div>
                                    <div class="font-bold text-slate-900">
                                        Rp {{ number_format($pm->amount, 0, ',', '.') }}
                                    </div>
                                    <div class="text-slate-400 mt-0.5">
                                        {{ $pm->paid_at->format('d M Y H:i') }} · Dicatat oleh {{ $pm->recorder->name ?? 'Admin' }}
                                    </div>
                                    @if($pm->notes)
                                        <div class="text-slate-500 italic mt-0.5">"{{ $pm->notes }}"</div>
                                    @endif
                                </div>
                                <div>
                                    <x-badge :status="$pm->method->value" size="sm" />
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-layouts.app>
