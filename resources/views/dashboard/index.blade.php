<x-layouts.app title="Dashboard">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-slate-900">
                @php
                    $roleGreeting = auth()->user()?->isOwner()
                        ? 'Owner'
                        : (auth()->user()?->isAdmin() ? 'Admin' : (auth()->user()?->role?->label() ?? 'Pengguna'));
                @endphp
                Selamat Datang, {{ $roleGreeting }}
            </h1>
            <p class="text-sm text-slate-500 mt-1">
                Ringkasan operasional dan keuangan WiFi Rara.Net periode <span class="font-semibold text-slate-800">{{ $targetPeriod->translatedFormat('F Y') }}</span>
            </p>
        </div>

        <!-- Period Selector Filter Form -->
        <form method="GET" action="{{ route('dashboard') }}" class="flex items-center gap-2 self-start sm:self-auto">
            <label for="period" class="sr-only">Pilih Periode</label>
            <input type="month" 
                   id="period"
                   name="period" 
                   value="{{ $periodInput }}" 
                   onchange="this.form.submit()"
                   class="px-3.5 py-2 bg-white border border-slate-200 rounded-xl text-sm font-medium text-slate-700 shadow-2xs focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all">
        </form>
    </div>

    <!-- Summary Stat Cards Grid -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-5 mb-6">
        <x-stat-card 
            title="Pelanggan Aktif"
            :value="$metrics['customers']['active']"
            :subtitle="$metrics['customers']['inactive'] . ' nonaktif'"
            color="emerald">
            <x-slot:icon>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                </svg>
            </x-slot:icon>
        </x-stat-card>

        <x-stat-card 
            title="Tagihan Terlambat"
            :value="$metrics['billings']['overdue']"
            subtitle="Semua periode · jatuh tempo terlewat"
            color="rose">
            <x-slot:icon>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </x-slot:icon>
        </x-stat-card>

        <x-stat-card 
            title="Tagihan Lunas"
            :value="$metrics['billings']['paid']"
            :subtitle="'Periode ini · ' . $metrics['billings']['unpaid'] . ' belum bayar'"
            color="blue">
            <x-slot:icon>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </x-slot:icon>
        </x-stat-card>

        <x-stat-card 
            :title="'Pendapatan ' . $targetPeriod->translatedFormat('F Y')"
            :value="'Rp ' . number_format($metrics['revenue']['total'], 0, ',', '.')"
            :subtitle="'Total piutang aktif: Rp ' . number_format($metrics['revenue']['outstanding'], 0, ',', '.')"
            color="emerald">
            <x-slot:icon>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </x-slot:icon>
        </x-stat-card>
    </div>

    <!-- Chart & Attention Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
        
        <!-- Main Revenue Chart (2 Columns on desktop) -->
        <div class="lg:col-span-2 bg-white rounded-2xl p-5 sm:p-6 border border-slate-200/80 shadow-xs flex flex-col">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                <div>
                    <h2 class="text-base font-semibold text-slate-900 tracking-tight">Tren Pendapatan</h2>
                    <p class="text-xs text-slate-400 mt-0.5">Pendapatan kas vs transfer 6 bulan terakhir</p>
                </div>
                <div class="flex items-center gap-4 text-xs font-medium">
                    <span class="inline-flex items-center gap-1.5 text-slate-600">
                        <span class="w-2.5 h-2.5 rounded-full bg-blue-600"></span> Tunai
                    </span>
                    <span class="inline-flex items-center gap-1.5 text-slate-600">
                        <span class="w-2.5 h-2.5 rounded-full bg-indigo-400"></span> Transfer
                    </span>
                </div>
            </div>

            <!-- Canvas Container with Alpine chart init -->
            <div class="relative w-full h-[240px] sm:h-[300px] lg:flex-1 lg:min-h-[290px]" 
                 x-data="{
                    chartData: {{ json_encode($chartData) }},
                    init() {
                        const ctx = this.$refs.canvas.getContext('2d');
                        new Chart(ctx, {
                            type: 'bar',
                            data: {
                                labels: this.chartData.map(d => d.label),
                                datasets: [
                                    {
                                        label: 'Tunai (CASH)',
                                        data: this.chartData.map(d => d.cash),
                                        backgroundColor: '#2563eb',
                                        borderRadius: 6,
                                        maxBarThickness: 44,
                                        categoryPercentage: 0.65,
                                        barPercentage: 0.85,
                                        stack: 'combined'
                                    },
                                    {
                                        label: 'Transfer',
                                        data: this.chartData.map(d => d.transfer),
                                        backgroundColor: '#818cf8',
                                        borderRadius: 6,
                                        maxBarThickness: 44,
                                        categoryPercentage: 0.65,
                                        barPercentage: 0.85,
                                        stack: 'combined'
                                    }
                                ]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                layout: {
                                    padding: { top: 4, right: 4, bottom: 0, left: 0 }
                                },
                                plugins: {
                                    legend: { display: false },
                                    tooltip: {
                                        callbacks: {
                                            label: (ctx) => `${ctx.dataset.label}: Rp ${ctx.raw.toLocaleString('id-ID')}`
                                        }
                                    }
                                },
                                scales: {
                                    x: {
                                        grid: { display: false },
                                        border: { display: false }
                                    },
                                    y: {
                                        beginAtZero: true,
                                        border: { display: false },
                                        grid: { color: 'rgba(148, 163, 184, 0.15)' },
                                        ticks: {
                                            maxTicksLimit: 6,
                                            callback: (val) => {
                                                if (val === 0) return 'Rp 0';
                                                return 'Rp ' + (val >= 1000000 ? (val / 1000000).toFixed(1) + 'jt' : (val / 1000) + 'k');
                                            }
                                        }
                                    }
                                }
                            }
                        });
                    }
                 }">
                <canvas x-ref="canvas"></canvas>
            </div>
        </div>

        <!-- Attention / Quick Actions Card -->
        <div class="bg-white rounded-2xl p-5 sm:p-6 border border-slate-200/80 shadow-xs flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900 tracking-tight">Perlu Perhatian</h2>
                        <p class="text-xs text-rose-500 font-medium mt-0.5">{{ $metrics['billings']['overdue'] }} pelanggan jatuh tempo lewat</p>
                    </div>
                    <a href="{{ route('billings.index', ['status' => 'OVERDUE']) }}" class="text-xs font-semibold text-blue-600 hover:text-blue-700">
                        Lihat Semua
                    </a>
                </div>

                <!-- Urgent Overdue List -->
                <div class="mt-4 space-y-3">
                    @forelse($urgentBillings as $billing)
                        <div class="p-3 rounded-xl bg-slate-50 hover:bg-slate-100/80 border border-slate-100 transition-colors flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <div class="font-semibold text-sm text-slate-900 truncate">
                                    {{ $billing->customer->name ?? 'Pelanggan' }}
                                </div>
                                <div class="text-xs text-slate-500 truncate flex items-center gap-1.5 mt-0.5">
                                    <span>{{ $billing->customer->customer_code }}</span>
                                    <span>·</span>
                                    <span class="text-rose-600 font-medium">JT: {{ $billing->due_date->format('d M') }}</span>
                                </div>
                            </div>
                            
                            <div class="text-right shrink-0">
                                <div class="font-bold text-sm text-slate-900">
                                    Rp {{ number_format($billing->remaining_amount, 0, ',', '.') }}
                                </div>
                                <a href="{{ route('billings.index', ['search' => $billing->customer->customer_code]) }}" 
                                   class="inline-flex items-center gap-1 text-[11px] font-semibold text-blue-600 hover:text-blue-700 mt-0.5">
                                    <span>Proses</span> &rarr;
                                </a>
                            </div>
                        </div>
                    @empty
                        <div class="py-8 text-center text-sm text-slate-400">
                            <svg class="w-8 h-8 mx-auto text-emerald-400 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            Tidak ada tagihan terlambat saat ini.
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- Quick Action CTA -->
            <div class="pt-4 mt-4 border-t border-slate-100">
                <a href="{{ route('billings.index', ['status' => 'UNPAID']) }}" class="w-full flex items-center justify-center gap-2 py-2.5 px-4 bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold rounded-xl shadow-xs transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    <span>Buka Daftar Tagihan ({{ $metrics['billings']['unpaid'] }})</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Recent Payments Table Section -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
            <div>
                <h2 class="text-base font-semibold text-slate-900 tracking-tight">Pembayaran Terbaru</h2>
                <p class="text-xs text-slate-400 mt-0.5">
                    @if($recentPayments->isEmpty())
                        Belum ada transaksi pembayaran yang tercatat
                    @else
                        Menampilkan {{ $recentPayments->count() }} transaksi pembayaran terbaru
                    @endif
                </p>
            </div>
            <a href="{{ route('payments.index') }}" class="text-xs font-semibold text-blue-600 hover:text-blue-700">
                Lihat Semua Pembayaran &rarr;
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-600">
                <thead class="bg-slate-50/75 text-[11px] font-semibold text-slate-400 uppercase tracking-wider border-b border-slate-100">
                    <tr>
                        <th class="px-5 py-3">Waktu</th>
                        <th class="px-5 py-3">Pelanggan</th>
                        <th class="px-5 py-3">Periode</th>
                        <th class="px-5 py-3">Metode</th>
                        <th class="px-5 py-3">Admin</th>
                        <th class="px-5 py-3 text-right">Nominal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($recentPayments as $payment)
                        <tr class="hover:bg-slate-50/50 transition-colors">
                            <td class="px-5 py-3.5 whitespace-nowrap text-xs text-slate-500">
                                {{ $payment->paid_at->format('d/m/Y H:i') }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <div class="font-semibold text-slate-900">
                                    {{ $payment->billing->customer->name ?? '-' }}
                                </div>
                                <div class="text-xs text-slate-400">
                                    {{ $payment->billing->customer->customer_code ?? '-' }}
                                </div>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-xs text-slate-600">
                                {{ $payment->billing->billing_period->translatedFormat('F Y') }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <x-badge :status="$payment->method->value" size="sm" />
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-xs text-slate-500">
                                {{ $payment->recorder->name ?? 'Admin' }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-right font-bold text-slate-900">
                                Rp {{ number_format($payment->amount, 0, ',', '.') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-8 text-center text-slate-400 text-sm">
                                Belum ada riwayat pembayaran yang tercatat.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-layouts.app>
