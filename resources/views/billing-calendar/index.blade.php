<x-layouts.app title="Kalender Tagihan">
    <div x-data="{
        detailModal: {{ $selectedDate ? 'true' : 'false' }},
        loading: false,
        selectedDate: {{ json_encode($selectedDate) }},
        formattedDate: {{ json_encode($selectedDate ? \Carbon\Carbon::parse($selectedDate, 'Asia/Jakarta')->translatedFormat('l, d F Y') : '') }},
        dayBillings: {{ json_encode($selectedDayBillings->values()) }},
        waSummary: { contacted: 0, uncontacted: 0 },
        period: {{ json_encode($periodInput) }},
        regionId: {{ json_encode($regionId) }},
        status: {{ json_encode($status) }},
        dayEndpoint: {{ json_encode(route('billing-calendar.day')) }},
        async openDay(date) {
            this.selectedDate = date;
            this.detailModal = true;
            this.loading = true;
            const params = new URLSearchParams({ period: this.period, date: date });
            if (this.regionId) params.set('region_id', this.regionId);
            if (this.status) params.set('status', this.status);

            try {
                const res = await fetch(`${this.dayEndpoint}?${params.toString()}`, {
                    headers: { 'Accept': 'application/json' }
                });
                const data = await res.json();
                this.formattedDate = data.formatted_date || date;
                this.dayBillings = data.billings || [];
                this.waSummary = data.wa_summary || { contacted: 0, uncontacted: 0 };
            } catch (e) {
                this.dayBillings = [];
                this.waSummary = { contacted: 0, uncontacted: 0 };
                if (window.showToast) window.showToast('Gagal memuat detail tanggal.', 'error');
            } finally {
                this.loading = false;
            }
        },
        formatRp(val) {
            return 'Rp ' + Number(val || 0).toLocaleString('id-ID');
        },
        statusClass(s) {
            if (s === 'PAID') return 'bg-emerald-50 text-emerald-700 border-emerald-200/70';
            if (s === 'OVERDUE') return 'bg-rose-50 text-rose-700 border-rose-200/70';
            if (s === 'PARTIAL') return 'bg-amber-50 text-amber-700 border-amber-200/70';
            return 'bg-blue-50 text-blue-700 border-blue-200/70';
        }
    }">
        <!-- Header & Month Navigation -->
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3 mb-4">
            <div>
                <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-slate-900">
                    Kalender Tagihan
                </h1>
                <p class="text-sm text-slate-500 mt-0.5">
                    Jadwal jatuh tempo dan status tagihan periode <span class="font-semibold text-slate-800">{{ $targetPeriod->translatedFormat('F Y') }}</span>
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('billing-calendar.index', array_filter(['period' => $prevPeriod, 'region_id' => $regionId, 'status' => $status])) }}"
                   title="Bulan Sebelumnya"
                   class="p-2 bg-white hover:bg-slate-50 border border-slate-200 rounded-xl text-slate-600 shadow-2xs transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                    </svg>
                </a>

                <form method="GET" action="{{ route('billing-calendar.index') }}" class="flex items-center">
                    @if ($regionId)
                        <input type="hidden" name="region_id" value="{{ $regionId }}">
                    @endif
                    @if ($status)
                        <input type="hidden" name="status" value="{{ $status }}">
                    @endif
                    <input type="month"
                           name="period"
                           value="{{ $periodInput }}"
                           onchange="this.form.submit()"
                           class="px-3 py-1.5 bg-white border border-slate-200 rounded-xl text-sm font-semibold text-slate-800 shadow-2xs focus:ring-2 focus:ring-blue-500">
                </form>

                <a href="{{ route('billing-calendar.index', array_filter(['period' => $nextPeriod, 'region_id' => $regionId, 'status' => $status])) }}"
                   title="Bulan Berikutnya"
                   class="p-2 bg-white hover:bg-slate-50 border border-slate-200 rounded-xl text-slate-600 shadow-2xs transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                    </svg>
                </a>

                <a href="{{ route('billing-calendar.index', array_filter(['period' => $currentPeriod, 'region_id' => $regionId, 'status' => $status])) }}"
                   class="px-3.5 py-2 bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold rounded-xl shadow-xs transition-colors">
                    Hari Ini
                </a>
            </div>
        </div>

        <!-- 4 Summary Cards -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-4">
            <x-stat-card
                title="Total Tagihan"
                :value="$summary['total']"
                subtitle="Invoice periode ini"
                color="slate" />
            <x-stat-card
                title="Sudah Lunas"
                :value="$summary['paid']"
                subtitle="Sisa tagihan Rp 0"
                color="emerald" />
            <x-stat-card
                title="Belum Lunas"
                :value="$summary['open']"
                subtitle="UNPAID & PARTIAL"
                color="blue" />
            <x-stat-card
                title="Terlambat"
                :value="$summary['overdue']"
                subtitle="Lewat jatuh tempo"
                color="rose" />
        </div>

        <!-- Filter Bar & Color Legend -->
        <div class="bg-white rounded-2xl p-3 sm:p-3.5 border border-slate-200/80 shadow-xs mb-4 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
            <form method="GET" action="{{ route('billing-calendar.index') }}" class="flex flex-wrap items-center gap-2.5">
                <input type="hidden" name="period" value="{{ $periodInput }}">

                <select name="region_id" onchange="this.form.submit()" class="px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-700">
                    <option value="">Semua Wilayah</option>
                    @foreach ($regions as $r)
                        <option value="{{ $r->id }}" {{ $regionId == $r->id ? 'selected' : '' }}>{{ $r->name }}</option>
                    @endforeach
                </select>

                <select name="status" onchange="this.form.submit()" class="px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-700">
                    <option value="">Semua Status</option>
                    <option value="PAID" {{ $status === 'PAID' ? 'selected' : '' }}>Lunas (PAID)</option>
                    <option value="UNPAID" {{ $status === 'UNPAID' ? 'selected' : '' }}>Belum Bayar (UNPAID)</option>
                    <option value="PARTIAL" {{ $status === 'PARTIAL' ? 'selected' : '' }}>Sebagian (PARTIAL)</option>
                    <option value="OVERDUE" {{ $status === 'OVERDUE' ? 'selected' : '' }}>Terlambat (OVERDUE)</option>
                </select>

                @if ($regionId || $status)
                    <a href="{{ route('billing-calendar.index', ['period' => $periodInput]) }}" class="text-xs font-semibold text-slate-500 hover:text-slate-800 px-2 py-1">
                        Reset Filter
                    </a>
                @endif
            </form>

            <div class="flex flex-wrap items-center gap-3 text-[11px] font-medium text-slate-600">
                <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span> Lunas</span>
                <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-blue-500"></span> Belum Lunas</span>
                <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-rose-500"></span> Terlambat</span>
                <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-slate-300"></span> Kosong</span>
            </div>
        </div>

        <!-- 7-Column Calendar Grid (Mon - Sun) -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-2 sm:p-3">
            <!-- Weekday Headers -->
            <div style="display: grid; grid-template-columns: repeat(7, minmax(0, 1fr));"
                 class="grid grid-cols-7 gap-1 sm:gap-2 pb-2 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                <div class="py-1"><span class="hidden sm:inline">Senin</span><span class="sm:hidden">Sen</span></div>
                <div class="py-1"><span class="hidden sm:inline">Selasa</span><span class="sm:hidden">Sel</span></div>
                <div class="py-1"><span class="hidden sm:inline">Rabu</span><span class="sm:hidden">Rab</span></div>
                <div class="py-1"><span class="hidden sm:inline">Kamis</span><span class="sm:hidden">Kam</span></div>
                <div class="py-1"><span class="hidden sm:inline">Jumat</span><span class="sm:hidden">Jum</span></div>
                <div class="py-1"><span class="hidden sm:inline">Sabtu</span><span class="sm:hidden">Sab</span></div>
                <div class="py-1"><span class="hidden sm:inline">Minggu</span><span class="sm:hidden">Min</span></div>
            </div>

            <!-- Calendar Cells -->
            <div style="display: grid; grid-template-columns: repeat(7, minmax(0, 1fr));"
                 class="grid grid-cols-7 gap-1 sm:gap-2">
                @foreach ($weeks as $week)
                    @foreach ($week as $cell)
                        @php
                            $cellStyle = !$cell['in_month']
                                ? 'bg-slate-50/80 border-slate-100 text-slate-300 cursor-default'
                                : ($cell['is_today']
                                    ? 'bg-blue-50/60 border-blue-400 hover:bg-blue-50/90 text-slate-900 cursor-pointer ring-1 ring-blue-200/80'
                                    : 'bg-white border-slate-200/90 hover:bg-slate-50/80 hover:border-slate-300 text-slate-800 cursor-pointer');

                            $tooltip = $cell['in_month'] && $cell['total'] > 0
                                ? "Total: {$cell['total']} | Lunas: {$cell['paid']} | Belum Lunas: {$cell['open']} (Terlambat: {$cell['overdue']})"
                                : '';
                        @endphp
                        <button type="button"
                                @if ($cell['in_month'])
                                    @click="openDay('{{ $cell['date'] }}')"
                                    @if ($tooltip) title="{{ $tooltip }}" @endif
                                @else
                                    disabled
                                @endif
                                class="min-w-0 h-[76px] sm:h-[96px] rounded-lg sm:rounded-xl border p-1.5 sm:p-2 text-left flex flex-col justify-between transition-colors focus:outline-none focus:ring-2 focus:ring-blue-500 {{ $cellStyle }}">
                            <!-- Top Row: Date & Daily Total -->
                            <div class="flex items-center justify-between gap-1 w-full">
                                <span class="inline-flex items-center justify-center w-5 h-5 sm:w-6 sm:h-6 text-[11px] sm:text-xs font-bold rounded-full {{ $cell['is_today'] && $cell['in_month'] ? 'bg-blue-600 text-white' : '' }}">
                                    {{ $cell['day'] }}
                                </span>

                                @if ($cell['in_month'] && $cell['total'] > 0)
                                    <span class="text-[9px] sm:text-[10px] font-semibold text-slate-500 tabular-nums">
                                        <span class="hidden md:inline">{{ $cell['total'] }} tagihan</span>
                                        <span class="md:hidden">{{ $cell['total'] }}</span>
                                    </span>
                                @endif
                            </div>

                            <!-- Bottom Row: Compact Status Badges -->
                            @if ($cell['in_month'] && $cell['total'] > 0)
                                <div class="flex flex-wrap items-center gap-0.5 sm:gap-1 mt-1">
                                    @if ($cell['paid'] > 0)
                                        <span class="inline-flex items-center px-1 sm:px-1.5 py-0.5 rounded text-[9px] sm:text-[10px] leading-none font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200/80">
                                            {{ $cell['paid'] }}<span class="hidden sm:inline">&nbsp;Lunas</span>
                                        </span>
                                    @endif
                                    @if ($cell['open'] > 0)
                                        <span class="inline-flex items-center px-1 sm:px-1.5 py-0.5 rounded text-[9px] sm:text-[10px] leading-none font-semibold bg-blue-50 text-blue-700 border border-blue-200/80">
                                            {{ $cell['open'] }}<span class="hidden sm:inline">&nbsp;Belum</span>
                                        </span>
                                    @endif
                                    @if ($cell['overdue'] > 0)
                                        <span class="inline-flex items-center px-1 sm:px-1.5 py-0.5 rounded text-[9px] sm:text-[10px] leading-none font-semibold bg-rose-50 text-rose-700 border border-rose-200/80">
                                            {{ $cell['overdue'] }}<span class="hidden sm:inline">&nbsp;Telat</span>
                                        </span>
                                    @endif
                                </div>
                            @elseif ($cell['in_month'])
                                <div class="text-[10px] text-slate-300 leading-none">&ndash;</div>
                            @endif
                        </button>
                    @endforeach
                @endforeach
            </div>
        </div>

        <!-- Day Detail Modal -->
        <div x-show="detailModal"
             x-cloak
             class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-slate-900/50 backdrop-blur-xs"
             role="dialog"
             aria-modal="true">
            <div @click.away="detailModal = false"
                 class="bg-white w-full sm:max-w-5xl max-h-[88vh] rounded-t-2xl sm:rounded-2xl shadow-xl flex flex-col overflow-hidden">
                <!-- Modal Header -->
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between gap-4">
                    <div>
                        <h2 class="text-base sm:text-lg font-bold text-slate-900">
                            Tagihan Jatuh Tempo: <span x-text="formattedDate"></span>
                        </h2>
                        <p class="text-xs text-slate-500 mt-0.5 flex flex-wrap items-center gap-2">
                            <span><span x-text="dayBillings.length"></span> tagihan ditemukan sesuai filter aktif</span>
                            <template x-if="dayBillings.length > 0">
                                <span class="inline-flex items-center gap-1.5">
                                    <span class="px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 font-semibold" x-text="'Sudah WA: ' + waSummary.contacted"></span>
                                    <span class="px-1.5 py-0.5 rounded bg-amber-50 text-amber-700 font-semibold" x-text="'Belum WA: ' + waSummary.uncontacted"></span>
                                </span>
                            </template>
                        </p>
                    </div>
                    <div class="flex items-center gap-2">
                        <a href="{{ route('billings.index', array_filter(['period' => $periodInput, 'region_id' => $regionId, 'status' => $status])) }}"
                           class="hidden sm:inline-flex items-center px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-lg transition-colors">
                            Buka Kelola Tagihan
                        </a>
                        <button type="button" @click="detailModal = false" class="p-2 text-slate-400 hover:text-slate-700 hover:bg-slate-100 rounded-lg">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                </div>

                <!-- Modal Body -->
                <div class="flex-1 overflow-y-auto p-4 sm:p-5">
                    <template x-if="loading">
                        <div class="py-12 text-center text-sm text-slate-400">Memuat daftar tagihan...</div>
                    </template>

                    <template x-if="!loading && dayBillings.length === 0">
                        <div class="py-12 text-center">
                            <div class="text-sm font-semibold text-slate-700">Tidak ada tagihan jatuh tempo</div>
                            <div class="text-xs text-slate-400 mt-1">Tidak ada tagihan pada tanggal ini sesuai filter yang dipilih.</div>
                        </div>
                    </template>

                    <template x-if="!loading && dayBillings.length > 0">
                        <div>
                            <!-- Desktop Table -->
                            <div class="hidden md:block overflow-x-auto border border-slate-200/80 rounded-xl">
                                <table class="w-full text-left text-xs text-slate-600">
                                    <thead class="bg-slate-50 text-[11px] font-semibold text-slate-500 uppercase border-b border-slate-200/80">
                                        <tr>
                                            <th class="px-3.5 py-2.5">Pelanggan</th>
                                            <th class="px-3.5 py-2.5">Wilayah</th>
                                            <th class="px-3.5 py-2.5">Paket</th>
                                            <th class="px-3.5 py-2.5 text-right">Tagihan</th>
                                            <th class="px-3.5 py-2.5 text-right">Dibayar</th>
                                            <th class="px-3.5 py-2.5 text-right">Sisa</th>
                                            <th class="px-3.5 py-2.5 text-center">Status</th>
                                            <th class="px-3.5 py-2.5 text-center">WA</th>
                                            <th class="px-3.5 py-2.5 text-right">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        <template x-for="item in dayBillings" :key="item.billing_id">
                                            <tr class="hover:bg-slate-50/70">
                                                <td class="px-3.5 py-2.5">
                                                    <div class="font-bold text-slate-900" x-text="item.customer_name"></div>
                                                    <div class="font-mono text-[11px] text-blue-600" x-text="item.customer_code"></div>
                                                </td>
                                                <td class="px-3.5 py-2.5" x-text="item.region_name"></td>
                                                <td class="px-3.5 py-2.5" x-text="item.package_name"></td>
                                                <td class="px-3.5 py-2.5 text-right font-medium" x-text="formatRp(item.amount_due)"></td>
                                                <td class="px-3.5 py-2.5 text-right text-emerald-600 font-medium" x-text="formatRp(item.paid_amount)"></td>
                                                <td class="px-3.5 py-2.5 text-right font-bold text-slate-900" x-text="formatRp(item.remaining_amount)"></td>
                                                <td class="px-3.5 py-2.5 text-center">
                                                    <span class="inline-flex px-2 py-0.5 rounded-full border text-[10px] font-bold"
                                                          :class="statusClass(item.effective_status)"
                                                          x-text="item.effective_status"></span>
                                                </td>
                                                <td class="px-3.5 py-2.5 text-center">
                                                    <template x-if="item.wa_contacted">
                                                        <span class="inline-flex px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200/70 text-[10px] font-semibold"
                                                              :title="item.wa_contacted_at_label + (item.wa_contacted_by_name ? ' oleh ' + item.wa_contacted_by_name : '')"
                                                              x-text="'Sudah WA'"></span>
                                                    </template>
                                                    <template x-if="!item.wa_contacted">
                                                        <span class="inline-flex px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 border border-amber-200/70 text-[10px] font-semibold">Belum WA</span>
                                                    </template>
                                                </td>
                                                <td class="px-3.5 py-2.5 text-right">
                                                    <a :href="item.detail_url" class="text-blue-600 hover:underline font-semibold">Detail &rarr;</a>
                                                </td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                            </div>

                            <!-- Mobile Card List -->
                            <div class="md:hidden space-y-2.5">
                                <template x-for="item in dayBillings" :key="item.billing_id">
                                    <div class="p-3.5 rounded-xl border border-slate-200/80 bg-slate-50/50 space-y-2">
                                        <div class="flex items-start justify-between gap-2">
                                            <div>
                                                <span class="font-mono text-[10px] font-semibold text-blue-600" x-text="item.customer_code"></span>
                                                <div class="font-bold text-sm text-slate-900" x-text="item.customer_name"></div>
                                                <div class="text-[11px] text-slate-500" x-text="item.region_name + ' · ' + item.package_name"></div>
                                            </div>
                                            <span class="inline-flex px-2 py-0.5 rounded-full border text-[10px] font-bold"
                                                  :class="statusClass(item.effective_status)"
                                                  x-text="item.effective_status"></span>
                                        </div>
                                        <div class="grid grid-cols-3 gap-2 pt-2 border-t border-slate-200/60 text-[11px]">
                                            <div><span class="text-slate-400 block">Tagihan</span><strong x-text="formatRp(item.amount_due)"></strong></div>
                                            <div><span class="text-slate-400 block">Dibayar</span><strong class="text-emerald-600" x-text="formatRp(item.paid_amount)"></strong></div>
                                            <div class="text-right"><span class="text-slate-400 block">Sisa</span><strong class="text-rose-600" x-text="formatRp(item.remaining_amount)"></strong></div>
                                        </div>
                                        <div class="pt-1 text-right">
                                            <a :href="item.detail_url" class="text-xs font-semibold text-blue-600">Buka Detail Tagihan &rarr;</a>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>
