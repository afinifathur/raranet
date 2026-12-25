<x-layouts.app title="Kelola Tagihan">
    <div x-data="{
        paymentModal: false,
        activeBilling: null,
        openPay(billing) {
            this.activeBilling = billing;
            this.paymentModal = true;
        }
    }">
        <!-- Page Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-slate-900">
                    Kelola Tagihan
                </h1>
                <p class="text-sm text-slate-500 mt-1">
                    Periode <span class="font-semibold text-slate-800">{{ $targetPeriod->translatedFormat('F Y') }}</span> · {{ $totalCount }} total tagihan
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <!-- Period Selector -->
                <form method="GET" action="{{ route('billings.index') }}" class="flex items-center">
                    <input type="month" 
                           name="period" 
                           value="{{ $periodInput }}" 
                           onchange="this.form.submit()"
                           class="px-3.5 py-2 bg-white border border-slate-200 rounded-xl text-sm font-medium text-slate-700 shadow-2xs focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all">
                </form>

                <!-- Download Field Collection XLSX -->
                <a href="{{ route('billings.export-collection', array_filter([
                        'period' => $periodInput,
                        'region_id' => $regionId,
                        'status' => $status,
                        'search' => $search,
                    ], static fn ($v) => $v !== null && $v !== '')) }}"
                   class="inline-flex items-center gap-2 px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-xl shadow-xs transition-colors">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    <span>Download Daftar Penagihan</span>
                </a>

                <!-- Batch Generation Button -->
                <form method="POST" action="{{ route('billings.generate') }}" onsubmit="return confirm('Apakah Anda ingin memproses dan membuat tagihan untuk semua pelanggan aktif periode {{ $targetPeriod->translatedFormat('F Y') }}? Tagihan yang sudah ada tidak akan diduplikasi.');">
                    @csrf
                    <input type="hidden" name="period" value="{{ $periodInput }}">
                    <button type="submit" class="inline-flex items-center gap-2 px-4 py-2 bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold rounded-xl shadow-xs transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>
                        <span>Generate Tagihan Bulan Ini</span>
                    </button>
                </form>
            </div>
        </div>

        <!-- Summary Stat Cards -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 mb-6">
            <x-stat-card 
                title="Total Tagihan"
                :value="'Rp ' . number_format($totalAmountDue, 0, ',', '.')"
                :subtitle="$totalCount . ' tagihan tercatat'"
                color="slate" />

            <x-stat-card 
                title="Sudah Lunas"
                :value="$paidCount"
                :subtitle="'Rp ' . number_format($totalPaidAmount, 0, ',', '.') . ' terkumpul'"
                color="emerald" />

            <x-stat-card 
                title="Belum Bayar"
                :value="$unpaidCount + $partialCount"
                :subtitle="'Sisa: Rp ' . number_format($totalOutstanding, 0, ',', '.')"
                color="blue" />

            <x-stat-card 
                title="Terlambat"
                :value="$overdueCount"
                subtitle="Perlu diingatkan via WA"
                color="rose" />
        </div>

        <!-- Filter Bar -->
        <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/80 shadow-xs mb-4">
            <form method="GET" action="{{ route('billings.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
                <input type="hidden" name="period" value="{{ $periodInput }}">

                <!-- Search -->
                <div class="lg:col-span-2 relative">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </div>
                    <input type="text" 
                           name="search" 
                           value="{{ $search }}" 
                           placeholder="Cari nama atau kode pelanggan..." 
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

                <!-- Status Filter -->
                <div>
                    <select name="status" onchange="this.form.submit()" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-700 focus:bg-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all">
                        <option value="">Semua Status</option>
                        <option value="UNPAID" {{ $status === 'UNPAID' ? 'selected' : '' }}>Belum Bayar</option>
                        <option value="OVERDUE" {{ $status === 'OVERDUE' ? 'selected' : '' }}>Terlambat</option>
                        <option value="PARTIAL" {{ $status === 'PARTIAL' ? 'selected' : '' }}>Sebagian</option>
                        <option value="PAID" {{ $status === 'PAID' ? 'selected' : '' }}>Lunas</option>
                    </select>
                </div>

                <!-- WA Status Filter -->
                <div class="flex items-center gap-2">
                    <select name="wa_status" onchange="this.form.submit()" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-700 focus:bg-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all">
                        <option value="">Semua Status WA</option>
                        <option value="uncontacted" {{ $waStatus === 'uncontacted' ? 'selected' : '' }}>Belum WA</option>
                        <option value="contacted" {{ $waStatus === 'contacted' ? 'selected' : '' }}>Sudah WA</option>
                    </select>

                    @if($search || $regionId || $status || $waStatus)
                        <a href="{{ route('billings.index', ['period' => $periodInput]) }}" title="Reset" class="p-2 text-slate-400 hover:text-slate-600 hover:bg-slate-100 rounded-xl transition-colors shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </a>
                    @endif
                </div>

                <!-- Quick Filter Tabs -->
                <div class="flex items-center gap-1.5 overflow-x-auto">
                    <a href="{{ route('billings.index', ['period' => $periodInput, 'status' => 'UNPAID']) }}" 
                       class="px-2.5 py-2 text-xs font-semibold rounded-xl border transition-colors whitespace-nowrap {{ $status === 'UNPAID' ? 'bg-blue-600 text-white border-blue-600' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100' }}">
                        Belum Bayar ({{ $unpaidCount }})
                    </a>
                    <a href="{{ route('billings.index', ['period' => $periodInput, 'status' => 'OVERDUE']) }}" 
                       class="px-2.5 py-2 text-xs font-semibold rounded-xl border transition-colors whitespace-nowrap {{ $status === 'OVERDUE' ? 'bg-rose-600 text-white border-rose-600' : 'bg-slate-50 text-rose-600 border-slate-200 hover:bg-slate-100' }}">
                        Terlambat ({{ $overdueCount }})
                    </a>
                </div>
            </form>
        </div>

        <!-- WA Contact Tracking Summary Bar (excludes PAID billings) -->
        <div class="bg-white rounded-2xl px-4 py-3 border border-slate-200/80 shadow-xs mb-6 flex flex-wrap items-center justify-between gap-3 text-xs">
            <div class="flex flex-col gap-0.5 text-slate-600">
                <span class="font-semibold text-slate-800">Tracking Pengingat WA (Belum Lunas)</span>
                <span class="text-[11px] text-slate-500">Status tercatat ketika admin membuka percakapan WhatsApp melalui Rara.Net.</span>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 font-semibold">
                    Perlu Dihubungi: <span class="tabular-nums">{{ $waTargetCount }}</span>
                </span>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200/70 font-semibold">
                    Sudah WA: <span class="tabular-nums">{{ $waContactedCount }}</span>
                </span>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-amber-50 text-amber-700 border border-amber-200/70 font-semibold">
                    Belum WA: <span class="tabular-nums">{{ $waUncontactedCount }}</span>
                </span>
            </div>
        </div>

        <!-- Desktop Table -->
        <div class="hidden md:block bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden mb-6">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-slate-600">
                    <thead class="bg-slate-50/75 text-[11px] font-semibold text-slate-400 uppercase tracking-wider border-b border-slate-100">
                        <tr>
                            <th class="px-5 py-3">Pelanggan</th>
                            <th class="px-5 py-3">Wilayah</th>
                            <th class="px-5 py-3">Paket</th>
                            <th class="px-5 py-3">Jatuh Tempo</th>
                            <th class="px-5 py-3">Total Tagihan</th>
                            <th class="px-5 py-3">Sisa Tagihan</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3">Status WA</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($billings as $billing)
                            <tr class="hover:bg-slate-50/50 transition-colors">
                                <td class="px-5 py-4 whitespace-nowrap">
                                    <div class="font-semibold text-slate-900">
                                        {{ $billing->customer->name ?? '-' }}
                                    </div>
                                    <div class="text-xs text-slate-400">
                                        {{ $billing->customer->customer_code ?? '-' }}
                                    </div>
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-xs text-slate-600">
                                    {{ $billing->customer->region->name ?? '-' }}
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-xs">
                                    {{ $billing->customer->package->name ?? '-' }}
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-xs {{ $billing->isOverdue() ? 'text-rose-600 font-bold' : 'text-slate-600' }}">
                                    {{ $billing->due_date->format('d/m/Y') }}
                                    @if($billing->isOverdue())
                                        <span class="block text-[10px] text-rose-500 font-medium">Lewat JT</span>
                                    @endif
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-xs text-slate-700 font-medium">
                                    Rp {{ number_format($billing->amount_due, 0, ',', '.') }}
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap font-bold text-slate-900">
                                    @if($billing->remaining_amount > 0)
                                        <span class="{{ $billing->isOverdue() ? 'text-rose-600' : 'text-slate-900' }}">
                                            Rp {{ number_format($billing->remaining_amount, 0, ',', '.') }}
                                        </span>
                                    @else
                                        <span class="text-emerald-600 font-semibold text-xs">Lunas (Rp 0)</span>
                                    @endif
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap">
                                    <x-badge :status="$billing->isOverdue() ? 'OVERDUE' : $billing->status->value" size="sm" />
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap">
                                    @php
                                        $isPaidBilling = $billing->status->value === 'PAID' || $billing->remaining_amount <= 0;
                                    @endphp
                                    @if($billing->isWaContacted())
                                        <div class="flex flex-col items-start gap-1">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200/70">
                                                Sudah WA
                                            </span>
                                            <span class="text-[10px] text-slate-500">
                                                {{ $billing->wa_contacted_at->timezone('Asia/Jakarta')->format('d/m H:i') }}
                                                @if($billing->waContactedBy)
                                                    · {{ $billing->waContactedBy->name }}
                                                @endif
                                            </span>
                                            <form method="POST" action="{{ route('billings.wa-contact', $billing) }}" onsubmit="return confirm('Batalkan status Sudah WA untuk pelanggan ini?');">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="action" value="unmark">
                                                <button type="submit" class="text-[10px] font-medium text-slate-400 hover:text-rose-600 underline">
                                                    Batalkan
                                                </button>
                                            </form>
                                        </div>
                                    @elseif($isPaidBilling)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium bg-slate-100 text-slate-500">
                                            Lunas (Tanpa WA)
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700 border border-amber-200/70">
                                            Belum WA
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-right space-x-2">
                                    @if(! $isPaidBilling)
                                        <!-- One-click WhatsApp Button (records contact & opens WhatsApp) -->
                                        <form method="POST"
                                              action="{{ route('billings.open-whatsapp', $billing) }}"
                                              target="_blank"
                                              onsubmit="setTimeout(() => window.location.reload(), 800)"
                                              class="inline-block">
                                            @csrf
                                            <button type="submit"
                                                    title="Buka WhatsApp dan catat status kontak"
                                                    class="inline-flex items-center gap-1 px-2.5 py-1.5 text-xs font-semibold text-emerald-700 bg-emerald-50 hover:bg-emerald-100 rounded-lg transition-colors">
                                                <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 24 24">
                                                    <path d="M12.031 6.172c-3.181 0-5.767 2.586-5.768 5.766-.001 1.298.38 2.27 1.019 3.287l-.582 2.128 2.182-.573c.978.58 1.911.928 3.145.929 3.178 0 5.767-2.587 5.768-5.766.001-3.187-2.575-5.771-5.764-5.771zm3.392 8.244c-.144.405-.837.774-1.17.824-.299.045-.677.063-1.092-.069-.252-.08-.575-.187-.988-.365-1.739-.751-2.874-2.502-2.961-2.617-.087-.116-.708-.94-.708-1.793s.448-1.273.607-1.446c.159-.173.346-.217.462-.217l.332.006c.106.005.249-.04.39.298.144.347.491 1.2.534 1.287.043.087.072.188.014.304-.058.116-.087.188-.173.289l-.26.304c-.087.086-.177.18-.076.354.101.174.449.741.964 1.201.662.591 1.221.774 1.394.86s.275.072.376-.043c.101-.116.433-.506.549-.68.116-.173.231-.145.39-.087s1.011.477 1.184.564.289.13.332.202c.043.072.043.419-.101.824z" />
                                                </svg>
                                                <span>WA</span>
                                            </button>
                                        </form>
                                    @endif

                                    <!-- Pay Button -->
                                    @if(! $isPaidBilling)
                                        <button type="button" 
                                                @click="openPay({{ json_encode([
                                                    'id' => $billing->id,
                                                    'customer_name' => $billing->customer->name ?? '',
                                                    'customer_code' => $billing->customer->customer_code ?? '',
                                                    'amount_due' => $billing->amount_due,
                                                    'remaining' => $billing->remaining_amount,
                                                    'period' => $billing->billing_period->translatedFormat('F Y'),
                                                ]) }})"
                                                class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded-lg shadow-2xs transition-colors">
                                            <span>Bayar</span>
                                        </button>
                                    @else
                                        <span class="inline-flex items-center px-2 py-1 text-xs font-medium text-emerald-600 bg-emerald-50 rounded-lg">
                                            ✓ Selesai
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-5 py-12 text-center text-slate-400">
                                    <x-empty-state 
                                        title="Tidak ada tagihan ditemukan" 
                                        description="Tekan tombol 'Generate Tagihan Bulan Ini' untuk membuat tagihan otomatis seluruh pelanggan aktif." />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Mobile Cards List -->
        <div class="md:hidden space-y-3 mb-6">
            @forelse($billings as $billing)
                <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs flex flex-col justify-between">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="font-mono text-[11px] font-semibold text-blue-600 bg-blue-50 px-1.5 py-0.5 rounded">
                                    {{ $billing->customer->customer_code ?? '-' }}
                                </span>
                                <x-badge :status="$billing->isOverdue() ? 'OVERDUE' : $billing->status->value" size="sm" />
                            </div>
                            <h3 class="font-bold text-slate-900 text-base mt-1.5">
                                {{ $billing->customer->name ?? 'Pelanggan' }}
                            </h3>
                            <p class="text-xs text-slate-400 mt-0.5">{{ $billing->customer->package->name ?? '-' }} · {{ $billing->customer->region->name ?? '-' }}</p>
                        </div>

                        <div class="text-right">
                            <div class="text-sm font-extrabold {{ $billing->isOverdue() ? 'text-rose-600' : 'text-slate-900' }}">
                                Rp {{ number_format($billing->remaining_amount, 0, ',', '.') }}
                            </div>
                            <div class="text-[11px] text-slate-400 mt-0.5">
                                JT: {{ $billing->due_date->format('d/m') }}
                            </div>
                        </div>
                    </div>

                    @php
                        $isPaidBilling = $billing->status->value === 'PAID' || $billing->remaining_amount <= 0;
                    @endphp
                    <div class="mt-3 pt-2.5 border-t border-slate-100 flex items-center justify-between gap-2 text-xs">
                        @if($billing->isWaContacted())
                            <div>
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200/70">
                                    Sudah WA
                                </span>
                                <span class="text-[10px] text-slate-500 ml-1">
                                    {{ $billing->wa_contacted_at->timezone('Asia/Jakarta')->format('d/m H:i') }}
                                    @if($billing->waContactedBy)
                                        · {{ $billing->waContactedBy->name }}
                                    @endif
                                </span>
                            </div>
                            <form method="POST" action="{{ route('billings.wa-contact', $billing) }}" onsubmit="return confirm('Batalkan status Sudah WA untuk pelanggan ini?');">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="action" value="unmark">
                                <button type="submit" class="text-[11px] font-medium text-slate-400 hover:text-rose-600 underline">
                                    Batalkan
                                </button>
                            </form>
                        @elseif($isPaidBilling)
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium bg-slate-100 text-slate-500">
                                Lunas (Tanpa WA)
                            </span>
                        @else
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700 border border-amber-200/70">
                                Belum WA
                            </span>
                        @endif
                    </div>

                    @if(! $isPaidBilling)
                        <div class="mt-3 pt-3 border-t border-slate-100 flex items-center justify-between gap-2">
                            <form method="POST"
                                  action="{{ route('billings.open-whatsapp', $billing) }}"
                                  target="_blank"
                                  onsubmit="setTimeout(() => window.location.reload(), 800)"
                                  class="flex-1">
                                @csrf
                                <button type="submit"
                                        class="w-full inline-flex items-center justify-center gap-1.5 py-2 px-3 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-xs font-semibold rounded-xl transition-colors">
                                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                                        <path d="M12.031 6.172c-3.181 0-5.767 2.586-5.768 5.766-.001 1.298.38 2.27 1.019 3.287l-.582 2.128 2.182-.573c.978.58 1.911.928 3.145.929 3.178 0 5.767-2.587 5.768-5.766.001-3.187-2.575-5.771-5.764-5.771zm3.392 8.244c-.144.405-.837.774-1.17.824-.299.045-.677.063-1.092-.069-.252-.08-.575-.187-.988-.365-1.739-.751-2.874-2.502-2.961-2.617-.087-.116-.708-.94-.708-1.793s.448-1.273.607-1.446c.159-.173.346-.217.462-.217l.332.006c.106.005.249-.04.39.298.144.347.491 1.2.534 1.287.043.087.072.188.014.304-.058.116-.087.188-.173.289l-.26.304c-.087.086-.177.18-.076.354.101.174.449.741.964 1.201.662.591 1.221.774 1.394.86s.275.072.376-.043c.101-.116.433-.506.549-.68.116-.173.231-.145.39-.087s1.011.477 1.184.564.289.13.332.202c.043.072.043.419-.101.824z" />
                                    </svg>
                                    <span>Kirim WA</span>
                                </button>
                            </form>

                            <button type="button" 
                                    @click="openPay({{ json_encode([
                                        'id' => $billing->id,
                                        'customer_name' => $billing->customer->name ?? '',
                                        'customer_code' => $billing->customer->customer_code ?? '',
                                        'amount_due' => $billing->amount_due,
                                        'remaining' => $billing->remaining_amount,
                                        'period' => $billing->billing_period->translatedFormat('F Y'),
                                    ]) }})"
                                    class="flex-1 inline-flex items-center justify-center gap-1.5 py-2 px-3 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-xl shadow-xs transition-colors">
                                <span>Bayar Sekarang</span>
                            </button>
                        </div>
                    @endif
                </div>
            @empty
                <x-empty-state 
                    title="Tidak ada tagihan ditemukan" 
                    description="Gunakan tombol Generate Tagihan Bulan Ini untuk memproses tagihan." />
            @endforelse
        </div>

        <!-- Pagination -->
        @if($billings->hasPages())
            <div class="mt-6">
                {{ $billings->links() }}
            </div>
        @endif

        <!-- Payment Drawer / Modal Dialog -->
        <div x-show="paymentModal" 
             x-cloak 
             class="fixed inset-0 z-50 overflow-y-auto px-4 py-6 sm:px-0 flex items-center justify-center" 
             role="dialog" 
             aria-modal="true">
            
            <!-- Backdrop -->
            <div x-show="paymentModal" 
                 x-transition:enter="ease-out duration-200"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="ease-in duration-150"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 @click="paymentModal = false"
                 class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs transition-opacity"></div>

            <!-- Card -->
            <div x-show="paymentModal" 
                 x-transition:enter="ease-out duration-250"
                 x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                 x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                 x-transition:leave="ease-in duration-150"
                 x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                 x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                 class="relative bg-white rounded-2xl shadow-xl border border-slate-200/80 w-full max-w-lg overflow-hidden transform transition-all">
                
                <!-- Modal Header -->
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-bold text-slate-900 tracking-tight">Catat Pembayaran Tagihan</h3>
                        <p class="text-xs text-slate-400 mt-0.5" x-text="activeBilling?.period"></p>
                    </div>
                    <button type="button" @click="paymentModal = false" class="p-1 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition-colors">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- Modal Body Form -->
                <form method="POST" action="{{ route('payments.store') }}" class="p-5 sm:p-6 space-y-4">
                    @csrf
                    <input type="hidden" name="billing_id" :value="activeBilling?.id">

                    <!-- Customer Summary Banner -->
                    <div class="p-4 rounded-xl bg-slate-50 border border-slate-100 flex items-center justify-between">
                        <div>
                            <div class="font-bold text-sm text-slate-900" x-text="activeBilling?.customer_name"></div>
                            <div class="font-mono text-xs text-blue-600" x-text="activeBilling?.customer_code"></div>
                        </div>
                        <div class="text-right">
                            <div class="text-xs text-slate-400">Sisa Tagihan</div>
                            <div class="text-base font-extrabold text-slate-900">
                                Rp <span x-text="Number(activeBilling?.remaining).toLocaleString('id-ID')"></span>
                            </div>
                        </div>
                    </div>

                    <!-- Nominal Input -->
                    <div>
                        <label for="amount" class="block text-xs font-semibold text-slate-700 mb-1.5">
                            Nominal yang Dibayar (Rp) <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400 text-sm font-semibold">
                                Rp
                            </div>
                            <input type="number" 
                                   id="amount" 
                                   name="amount" 
                                   :value="activeBilling?.remaining"
                                   required 
                                   min="1" 
                                   :max="activeBilling?.remaining"
                                   class="w-full pl-11 pr-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-base font-bold text-slate-900 focus:bg-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all">
                        </div>
                    </div>

                    <!-- Payment Method -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                            Metode Pembayaran <span class="text-rose-500">*</span>
                        </label>
                        <div class="grid grid-cols-2 gap-3">
                            <label class="flex items-center gap-3 p-3 rounded-xl border border-slate-200 bg-slate-50 cursor-pointer hover:bg-slate-100 transition-colors has-checked:border-blue-600 has-checked:bg-blue-50/50">
                                <input type="radio" name="method" value="CASH" checked class="text-blue-600 focus:ring-blue-500">
                                <span class="text-sm font-semibold text-slate-800">Tunai (Cash)</span>
                            </label>

                            <label class="flex items-center gap-3 p-3 rounded-xl border border-slate-200 bg-slate-50 cursor-pointer hover:bg-slate-100 transition-colors has-checked:border-blue-600 has-checked:bg-blue-50/50">
                                <input type="radio" name="method" value="TRANSFER" class="text-blue-600 focus:ring-blue-500">
                                <span class="text-sm font-semibold text-slate-800">Transfer Bank</span>
                            </label>
                        </div>
                    </div>

                    <!-- Tanggal Pembayaran -->
                    <div>
                        <label for="paid_at" class="block text-xs font-semibold text-slate-700 mb-1.5">
                            Tanggal Pembayaran <span class="text-rose-500">*</span>
                        </label>
                        <input type="date" 
                               id="paid_at" 
                               name="paid_at" 
                               value="{{ now()->format('Y-m-d') }}" 
                               required 
                               class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all">
                    </div>

                    <!-- Catatan Opsional -->
                    <div>
                        <label for="notes" class="block text-xs font-semibold text-slate-700 mb-1.5">
                            Catatan <span class="text-xs text-slate-400 font-normal">(Opsional)</span>
                        </label>
                        <input type="text" 
                               id="notes" 
                               name="notes" 
                               placeholder="Contoh: Titip ke tetangga, transfer BCA, dll." 
                               class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all">
                    </div>

                    <!-- Submit Actions -->
                    <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                        <button type="button" @click="paymentModal = false" class="px-4 py-2.5 text-sm font-semibold text-slate-600 hover:text-slate-900 bg-slate-100 hover:bg-slate-200 rounded-xl transition-colors">
                            Batal
                        </button>
                        <button type="submit" class="px-6 py-2.5 text-sm font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded-xl shadow-xs transition-colors">
                            Simpan Pembayaran
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-layouts.app>
