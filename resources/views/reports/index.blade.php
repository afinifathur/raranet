@php
    $exportParams = match ($tab) {
        'receivables' => array_filter([
            'tab' => 'receivables',
            'receivables_scope' => $receivablesScope,
            'period' => $receivablesScope === 'period' ? $period : null,
            'region_id' => $regionId,
        ], static fn ($v) => $v !== null && $v !== ''),
        'collection' => array_filter([
            'tab' => 'collection',
            'period' => $period,
            'region_id' => $regionId,
            'status' => $status,
        ], static fn ($v) => $v !== null && $v !== ''),
        default => $mode === 'monthly'
            ? array_filter([
                'tab' => 'receipts',
                'mode' => 'monthly',
                'year' => $year,
                'region_id' => $regionId,
            ], static fn ($v) => $v !== null && $v !== '')
            : array_filter([
                'tab' => 'receipts',
                'mode' => $mode,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'region_id' => $regionId,
            ], static fn ($v) => $v !== null && $v !== ''),
    };

    $collectionPdfDisabled = $tab === 'collection' && $regionId === null;
@endphp

<x-layouts.app title="Rekap & Laporan">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-slate-900">
                Rekap & Laporan
            </h1>
            <p class="text-sm text-slate-500 mt-1">
                Laporan penerimaan kas, piutang tagihan, dan daftar penagihan lapangan
            </p>
        </div>

        <div class="flex flex-col items-start sm:items-end gap-1.5">
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('reports.export.xlsx', $exportParams) }}"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-xl shadow-xs transition-colors">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    <span>Export XLSX</span>
                </a>

                @if ($collectionPdfDisabled)
                    <button type="button"
                            disabled
                            title="Pilih wilayah terlebih dahulu untuk mencetak PDF."
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-slate-200 text-slate-400 text-xs font-semibold rounded-xl cursor-not-allowed">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        <span>Cetak PDF Lapangan</span>
                    </button>
                @else
                    <a href="{{ route('reports.export.pdf', $exportParams) }}"
                       class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold rounded-xl shadow-xs transition-colors">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        <span>{{ $tab === 'collection' ? 'Cetak PDF Lapangan' : 'Export PDF' }}</span>
                    </a>
                @endif
            </div>
            @if ($collectionPdfDisabled)
                <p class="text-[11px] text-amber-600 font-medium">
                    Pilih wilayah terlebih dahulu untuk mencetak PDF.
                </p>
            @endif
        </div>
    </div>

    @if ($errors->any())
        <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
            <ul class="list-disc list-inside space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Primary Tabs -->
    <div class="border-b border-slate-200 mb-6">
        <nav class="flex space-x-6 overflow-x-auto">
            <a href="{{ route('reports.index', ['tab' => 'receipts', 'mode' => $mode, 'date_from' => $dateFrom, 'date_to' => $dateTo, 'year' => $year, 'region_id' => $regionId]) }}"
               class="pb-3 text-sm font-semibold whitespace-nowrap border-b-2 transition-colors {{ $tab === 'receipts' ? 'border-blue-600 text-blue-600' : 'border-transparent text-slate-500 hover:text-slate-800 hover:border-slate-300' }}">
                Penerimaan Kas
            </a>
            <a href="{{ route('reports.index', ['tab' => 'receivables', 'receivables_scope' => $receivablesScope, 'period' => $period, 'region_id' => $regionId]) }}"
               class="pb-3 text-sm font-semibold whitespace-nowrap border-b-2 transition-colors {{ $tab === 'receivables' ? 'border-blue-600 text-blue-600' : 'border-transparent text-slate-500 hover:text-slate-800 hover:border-slate-300' }}">
                Laporan Piutang
            </a>
            <a href="{{ route('reports.index', ['tab' => 'collection', 'period' => $period, 'region_id' => $regionId, 'status' => $status]) }}"
               class="pb-3 text-sm font-semibold whitespace-nowrap border-b-2 transition-colors {{ $tab === 'collection' ? 'border-blue-600 text-blue-600' : 'border-transparent text-slate-500 hover:text-slate-800 hover:border-slate-300' }}">
                Daftar Penagihan Lapangan
            </a>
        </nav>
    </div>

    <!-- ====================================================================== -->
    <!-- TAB 1: PENERIMAAN KAS                                                  -->
    <!-- ====================================================================== -->
    @if ($tab === 'receipts')
        <!-- Filter & Export Bar -->
        <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/80 shadow-xs mb-6 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="inline-flex rounded-xl bg-slate-100 p-1">
                    <a href="{{ route('reports.index', ['tab' => 'receipts', 'mode' => 'daily', 'date_from' => $dateFrom, 'date_to' => $dateTo, 'region_id' => $regionId]) }}"
                       class="px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors {{ $mode === 'daily' ? 'bg-white text-slate-900 shadow-2xs' : 'text-slate-500 hover:text-slate-800' }}">
                        Rekap Harian
                    </a>
                    <a href="{{ route('reports.index', ['tab' => 'receipts', 'mode' => 'monthly', 'year' => $year, 'date_from' => $dateFrom, 'date_to' => $dateTo, 'region_id' => $regionId]) }}"
                       class="px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors {{ $mode === 'monthly' ? 'bg-white text-slate-900 shadow-2xs' : 'text-slate-500 hover:text-slate-800' }}">
                        Rekap Bulanan
                    </a>
                    <a href="{{ route('reports.index', ['tab' => 'receipts', 'mode' => 'region', 'date_from' => $dateFrom, 'date_to' => $dateTo, 'region_id' => $regionId]) }}"
                       class="px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors {{ $mode === 'region' ? 'bg-white text-slate-900 shadow-2xs' : 'text-slate-500 hover:text-slate-800' }}">
                        Rekap Per Wilayah
                    </a>
                </div>
            </div>

            <form method="GET" action="{{ route('reports.index') }}" class="flex flex-wrap items-end gap-3 pt-3 border-t border-slate-100">
                <input type="hidden" name="tab" value="receipts">
                <input type="hidden" name="mode" value="{{ $mode }}">

                @if ($mode === 'monthly')
                    <div>
                        <label for="year" class="block text-[11px] font-semibold text-slate-500 uppercase mb-1">Tahun</label>
                        <select id="year" name="year" class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-800">
                            @for ($y = now('Asia/Jakarta')->year + 1; $y >= 2020; $y--)
                                <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>{{ $y }}</option>
                            @endfor
                        </select>
                    </div>
                @endif

                <div>
                    <label for="date_from" class="block text-[11px] font-semibold text-slate-500 uppercase mb-1">Dari Tanggal</label>
                    <input type="date" id="date_from" name="date_from" value="{{ $dateFrom }}" class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium">
                </div>

                <div>
                    <label for="date_to" class="block text-[11px] font-semibold text-slate-500 uppercase mb-1">Sampai Tanggal</label>
                    <input type="date" id="date_to" name="date_to" value="{{ $dateTo }}" class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium">
                </div>

                <div>
                    <label for="receipt_region_id" class="block text-[11px] font-semibold text-slate-500 uppercase mb-1">Wilayah</label>
                    <select id="receipt_region_id" name="region_id" class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-700">
                        <option value="">Semua Wilayah</option>
                        @foreach ($regions as $r)
                            <option value="{{ $r->id }}" {{ $regionId == $r->id ? 'selected' : '' }}>{{ $r->name }}</option>
                        @endforeach
                    </select>
                </div>

                <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-xl transition-colors shadow-2xs">
                    Terapkan
                </button>
            </form>
        </div>

        <!-- KPI Cards -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 mb-6">
            <x-stat-card
                title="Total Penerimaan"
                :value="'Rp ' . number_format($receiptsSummary['total'], 0, ',', '.')"
                subtitle="Pembayaran aktual"
                color="emerald" />
            <x-stat-card
                title="Penerimaan Tunai"
                :value="'Rp ' . number_format($receiptsSummary['cash'], 0, ',', '.')"
                subtitle="Metode CASH"
                color="blue" />
            <x-stat-card
                title="Penerimaan Transfer"
                :value="'Rp ' . number_format($receiptsSummary['transfer'], 0, ',', '.')"
                subtitle="Metode TRANSFER"
                color="purple" />
            <x-stat-card
                title="Jumlah Transaksi"
                :value="$receiptsSummary['transactions']"
                subtitle="Record pembayaran"
                color="slate" />
        </div>

        @if ($mode === 'monthly')
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden mb-6">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-slate-600">
                        <thead class="bg-slate-50/75 text-[11px] font-semibold text-slate-400 uppercase tracking-wider border-b border-slate-100">
                            <tr>
                                <th class="px-5 py-3">Bulan / Periode</th>
                                <th class="px-5 py-3 text-center">Transaksi</th>
                                <th class="px-5 py-3 text-right">Kas (Tunai)</th>
                                <th class="px-5 py-3 text-right">Bank (Transfer)</th>
                                <th class="px-5 py-3 text-right">Total Penerimaan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($monthlyRecap as $m)
                                <tr class="hover:bg-slate-50/50 transition-colors">
                                    <td class="px-5 py-4 font-bold text-slate-900">{{ \Carbon\Carbon::parse($m->period . '-01')->translatedFormat('F Y') }}</td>
                                    <td class="px-5 py-4 text-center text-xs font-semibold text-slate-500">{{ $m->total_transactions }} bayar</td>
                                    <td class="px-5 py-4 text-right font-medium text-slate-700">Rp {{ number_format($m->cash, 0, ',', '.') }}</td>
                                    <td class="px-5 py-4 text-right font-medium text-slate-700">Rp {{ number_format($m->transfer, 0, ',', '.') }}</td>
                                    <td class="px-5 py-4 text-right font-extrabold text-emerald-600">Rp {{ number_format($m->total, 0, ',', '.') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-5 py-12 text-center text-slate-400"><x-empty-state title="Belum ada transaksi di tahun {{ $year }}" /></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @elseif ($mode === 'region')
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden mb-6">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-slate-600">
                        <thead class="bg-slate-50/75 text-[11px] font-semibold text-slate-400 uppercase tracking-wider border-b border-slate-100">
                            <tr>
                                <th class="px-5 py-3">Nama Wilayah</th>
                                <th class="px-5 py-3 text-center">Transaksi</th>
                                <th class="px-5 py-3 text-right">Kas (Tunai)</th>
                                <th class="px-5 py-3 text-right">Bank (Transfer)</th>
                                <th class="px-5 py-3 text-right">Total Pendapatan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($regionRecap as $reg)
                                <tr class="hover:bg-slate-50/50 transition-colors">
                                    <td class="px-5 py-4 font-bold text-slate-900">{{ $reg->region_name }}</td>
                                    <td class="px-5 py-4 text-center text-xs font-semibold text-slate-500">{{ $reg->total_payments }} bayar</td>
                                    <td class="px-5 py-4 text-right font-medium text-slate-700">Rp {{ number_format($reg->cash, 0, ',', '.') }}</td>
                                    <td class="px-5 py-4 text-right font-medium text-slate-700">Rp {{ number_format($reg->transfer, 0, ',', '.') }}</td>
                                    <td class="px-5 py-4 text-right font-extrabold text-emerald-600">Rp {{ number_format($reg->total, 0, ',', '.') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-5 py-12 text-center text-slate-400"><x-empty-state title="Tidak ada transaksi wilayah pada rentang tanggal ini" /></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @else
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden mb-6">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-slate-600">
                        <thead class="bg-slate-50/75 text-[11px] font-semibold text-slate-400 uppercase tracking-wider border-b border-slate-100">
                            <tr>
                                <th class="px-5 py-3">Tanggal</th>
                                <th class="px-5 py-3 text-center">Transaksi</th>
                                <th class="px-5 py-3 text-right">Kas (Tunai)</th>
                                <th class="px-5 py-3 text-right">Bank (Transfer)</th>
                                <th class="px-5 py-3 text-right">Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($dailyRecap as $d)
                                <tr class="hover:bg-slate-50/50 transition-colors">
                                    <td class="px-5 py-4 font-bold text-slate-900">{{ \Carbon\Carbon::parse($d->date)->translatedFormat('l, d F Y') }}</td>
                                    <td class="px-5 py-4 text-center text-xs font-semibold text-slate-500">{{ $d->total_transactions }} bayar</td>
                                    <td class="px-5 py-4 text-right font-medium text-slate-700">Rp {{ number_format($d->cash, 0, ',', '.') }}</td>
                                    <td class="px-5 py-4 text-right font-medium text-slate-700">Rp {{ number_format($d->transfer, 0, ',', '.') }}</td>
                                    <td class="px-5 py-4 text-right font-extrabold text-emerald-600">Rp {{ number_format($d->total, 0, ',', '.') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-5 py-12 text-center text-slate-400"><x-empty-state title="Tidak ada transaksi pada rentang tanggal ini" /></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

    <!-- ====================================================================== -->
    <!-- TAB 2: LAPORAN PIUTANG                                                 -->
    <!-- ====================================================================== -->
    @elseif ($tab === 'receivables')
        <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/80 shadow-xs mb-6 flex flex-wrap items-end justify-between gap-4">
            <form method="GET" action="{{ route('reports.index') }}" class="flex flex-wrap items-end gap-3">
                <input type="hidden" name="tab" value="receivables">

                <div>
                    <label for="receivables_scope" class="block text-[11px] font-semibold text-slate-500 uppercase mb-1">Cakupan</label>
                    <select id="receivables_scope" name="receivables_scope" class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-800">
                        <option value="all" {{ $receivablesScope === 'all' ? 'selected' : '' }}>Semua Periode (Saldo Terbuka)</option>
                        <option value="period" {{ $receivablesScope === 'period' ? 'selected' : '' }}>Periode Invoice Tertentu</option>
                    </select>
                </div>

                <div>
                    <label for="rec_period" class="block text-[11px] font-semibold text-slate-500 uppercase mb-1">Periode Invoice</label>
                    <input type="month" id="rec_period" name="period" value="{{ $period }}" class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium">
                </div>

                <div>
                    <label for="rec_region_id" class="block text-[11px] font-semibold text-slate-500 uppercase mb-1">Wilayah</label>
                    <select id="rec_region_id" name="region_id" class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-700">
                        <option value="">Semua Wilayah</option>
                        @foreach ($regions as $r)
                            <option value="{{ $r->id }}" {{ $regionId == $r->id ? 'selected' : '' }}>{{ $r->name }}</option>
                        @endforeach
                    </select>
                </div>

                <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-xl transition-colors shadow-2xs">
                    Terapkan
                </button>
            </form>
        </div>

        <!-- KPI Cards -->
        <div class="grid grid-cols-2 lg:grid-cols-5 gap-3 sm:gap-4 mb-6">
            <x-stat-card title="Total Tagihan" :value="'Rp ' . number_format($receivablesReport['kpi']['total_amount_due'], 0, ',', '.')" subtitle="Nominal invoice" color="slate" />
            <x-stat-card title="Sudah Dibayar" :value="'Rp ' . number_format($receivablesReport['kpi']['total_paid'], 0, ',', '.')" subtitle="Terbayar atas invoice" color="emerald" />
            <x-stat-card title="Sisa Piutang" :value="'Rp ' . number_format($receivablesReport['kpi']['total_outstanding'], 0, ',', '.')" subtitle="Belum tertagih" color="blue" />
            <x-stat-card title="Belum Lunas" :value="$receivablesReport['kpi']['unpaid_count']" subtitle="UNPAID & PARTIAL" color="amber" />
            <x-stat-card title="Terlambat" :value="$receivablesReport['kpi']['overdue_count']" subtitle="Lewat jatuh tempo" color="rose" />
        </div>

        <!-- Rekap Per Wilayah -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden mb-6">
            <div class="px-5 py-4 border-b border-slate-100">
                <h2 class="text-base font-semibold text-slate-900">Rekap Piutang Per Wilayah</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-slate-600">
                    <thead class="bg-slate-50/75 text-[11px] font-semibold text-slate-400 uppercase tracking-wider border-b border-slate-100">
                        <tr>
                            <th class="px-5 py-3">Wilayah</th>
                            <th class="px-5 py-3 text-center">Invoice</th>
                            <th class="px-5 py-3 text-center">Belum Lunas</th>
                            <th class="px-5 py-3 text-center">Terlambat</th>
                            <th class="px-5 py-3 text-right">Total Tagihan</th>
                            <th class="px-5 py-3 text-right">Sudah Dibayar</th>
                            <th class="px-5 py-3 text-right">Sisa Piutang</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($receivablesReport['by_region'] as $reg)
                            <tr class="hover:bg-slate-50/50 transition-colors">
                                <td class="px-5 py-3.5 font-bold text-slate-900">{{ $reg->region_name }}</td>
                                <td class="px-5 py-3.5 text-center text-xs">{{ $reg->total_invoices }}</td>
                                <td class="px-5 py-3.5 text-center text-xs font-semibold text-amber-700">{{ $reg->unpaid_count }}</td>
                                <td class="px-5 py-3.5 text-center text-xs font-semibold text-rose-600">{{ $reg->overdue_count }}</td>
                                <td class="px-5 py-3.5 text-right">Rp {{ number_format($reg->total_amount_due, 0, ',', '.') }}</td>
                                <td class="px-5 py-3.5 text-right text-emerald-600">Rp {{ number_format($reg->total_paid, 0, ',', '.') }}</td>
                                <td class="px-5 py-3.5 text-right font-extrabold text-slate-900">Rp {{ number_format($reg->total_outstanding, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-5 py-10 text-center text-slate-400"><x-empty-state title="Tidak ada data piutang" /></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Rekap Per Periode -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden mb-6">
            <div class="px-5 py-4 border-b border-slate-100">
                <h2 class="text-base font-semibold text-slate-900">Rekap Piutang Per Periode Invoice</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-slate-600">
                    <thead class="bg-slate-50/75 text-[11px] font-semibold text-slate-400 uppercase tracking-wider border-b border-slate-100">
                        <tr>
                            <th class="px-5 py-3">Periode Invoice</th>
                            <th class="px-5 py-3 text-center">Invoice</th>
                            <th class="px-5 py-3 text-center">Belum Lunas</th>
                            <th class="px-5 py-3 text-center">Terlambat</th>
                            <th class="px-5 py-3 text-right">Total Tagihan</th>
                            <th class="px-5 py-3 text-right">Sudah Dibayar</th>
                            <th class="px-5 py-3 text-right">Sisa Piutang</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($receivablesReport['by_period'] as $per)
                            <tr class="hover:bg-slate-50/50 transition-colors">
                                <td class="px-5 py-3.5 font-bold text-slate-900">{{ \Carbon\Carbon::parse($per->billing_period)->translatedFormat('F Y') }}</td>
                                <td class="px-5 py-3.5 text-center text-xs">{{ $per->total_invoices }}</td>
                                <td class="px-5 py-3.5 text-center text-xs font-semibold text-amber-700">{{ $per->unpaid_count }}</td>
                                <td class="px-5 py-3.5 text-center text-xs font-semibold text-rose-600">{{ $per->overdue_count }}</td>
                                <td class="px-5 py-3.5 text-right">Rp {{ number_format($per->total_amount_due, 0, ',', '.') }}</td>
                                <td class="px-5 py-3.5 text-right text-emerald-600">Rp {{ number_format($per->total_paid, 0, ',', '.') }}</td>
                                <td class="px-5 py-3.5 text-right font-extrabold text-slate-900">Rp {{ number_format($per->total_outstanding, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-5 py-10 text-center text-slate-400"><x-empty-state title="Tidak ada data piutang" /></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    <!-- ====================================================================== -->
    <!-- TAB 3: DAFTAR PENAGIHAN LAPANGAN                                       -->
    <!-- ====================================================================== -->
    @elseif ($tab === 'collection')
        <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/80 shadow-xs mb-6 space-y-3">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <form method="GET" action="{{ route('reports.index') }}" class="flex flex-wrap items-end gap-3">
                    <input type="hidden" name="tab" value="collection">

                    <div>
                        <label for="col_period" class="block text-[11px] font-semibold text-slate-500 uppercase mb-1">Periode Invoice</label>
                        <input type="month" id="col_period" name="period" value="{{ $period }}" class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium">
                    </div>

                    <div>
                        <label for="col_region_id" class="block text-[11px] font-semibold text-slate-500 uppercase mb-1">Wilayah</label>
                        <select id="col_region_id" name="region_id" class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-700">
                            <option value="">Semua Wilayah</option>
                            @foreach ($regions as $r)
                                <option value="{{ $r->id }}" {{ $regionId == $r->id ? 'selected' : '' }}>{{ $r->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="col_status" class="block text-[11px] font-semibold text-slate-500 uppercase mb-1">Status</label>
                        <select id="col_status" name="status" class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-700">
                            <option value="OPEN" {{ $status === 'OPEN' ? 'selected' : '' }}>Semua Belum Lunas</option>
                            <option value="UNPAID" {{ $status === 'UNPAID' ? 'selected' : '' }}>Belum Bayar (UNPAID)</option>
                            <option value="PARTIAL" {{ $status === 'PARTIAL' ? 'selected' : '' }}>Sebagian (PARTIAL)</option>
                            <option value="OVERDUE" {{ $status === 'OVERDUE' ? 'selected' : '' }}>Terlambat (OVERDUE)</option>
                        </select>
                    </div>

                    <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-xl transition-colors shadow-2xs">
                        Terapkan
                    </button>
                </form>
            </div>
            <p class="text-[11px] text-slate-400">
                Untuk cetak PDF lapangan, pilih Wilayah &amp; Periode terlebih dahulu (maksimal 500 baris per cetak). Gunakan Export XLSX untuk seluruh wilayah tanpa batas baris.
            </p>
        </div>

        <!-- Summary Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4 mb-6">
            <x-stat-card title="Jumlah Pelanggan" :value="$collectionSummary['customer_count']" subtitle="Memiliki saldo tagihan" color="blue" />
            <x-stat-card title="Jumlah Tagihan" :value="$collectionSummary['invoice_count']" subtitle="Invoice belum lunas" color="amber" />
            <x-stat-card title="Total Sisa Tagihan" :value="'Rp ' . number_format($collectionSummary['total_outstanding'], 0, ',', '.')" subtitle="Target penagihan" color="rose" />
        </div>

        <!-- Desktop Operational Table -->
        <div class="hidden md:block bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden mb-6">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-slate-600">
                    <thead class="bg-slate-50/75 text-[11px] font-semibold text-slate-400 uppercase tracking-wider border-b border-slate-100">
                        <tr>
                            <th class="px-4 py-3">No</th>
                            <th class="px-4 py-3">Pelanggan</th>
                            <th class="px-4 py-3">Alamat &amp; HP</th>
                            <th class="px-4 py-3">Wilayah &amp; Paket</th>
                            <th class="px-4 py-3 text-right">Tagihan</th>
                            <th class="px-4 py-3 text-right">Dibayar</th>
                            <th class="px-4 py-3 text-right">Sisa</th>
                            <th class="px-4 py-3">Jatuh Tempo</th>
                            <th class="px-4 py-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($collectionRows as $idx => $row)
                            <tr class="hover:bg-slate-50/50 transition-colors">
                                <td class="px-4 py-3 text-xs text-slate-400">{{ $collectionRows->firstItem() + $idx }}</td>
                                <td class="px-4 py-3">
                                    <div class="font-bold text-slate-900">{{ $row->customer_name }}</div>
                                    <div class="font-mono text-xs text-blue-600">{{ $row->customer_code }}</div>
                                </td>
                                <td class="px-4 py-3 text-xs">
                                    <div class="text-slate-700">{{ $row->customer_address ?: '-' }}</div>
                                    <div class="text-slate-400 mt-0.5">{{ $row->customer_phone ?: '-' }}</div>
                                </td>
                                <td class="px-4 py-3 text-xs">
                                    <div class="font-semibold text-slate-800">{{ $row->region_name }}</div>
                                    <div class="text-slate-400">{{ $row->package_name }}</div>
                                </td>
                                <td class="px-4 py-3 text-right text-xs">Rp {{ number_format($row->amount_due, 0, ',', '.') }}</td>
                                <td class="px-4 py-3 text-right text-xs text-emerald-600">Rp {{ number_format($row->paid_amount, 0, ',', '.') }}</td>
                                <td class="px-4 py-3 text-right font-bold text-slate-900">Rp {{ number_format($row->remaining_amount, 0, ',', '.') }}</td>
                                <td class="px-4 py-3 text-xs whitespace-nowrap">{{ \Carbon\Carbon::parse($row->due_date)->format('d/m/Y') }}</td>
                                <td class="px-4 py-3 whitespace-nowrap"><x-badge :status="$row->effective_status" size="sm" /></td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="px-5 py-12 text-center text-slate-400"><x-empty-state title="Tidak ada tagihan belum lunas pada filter ini" /></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Mobile Cards -->
        <div class="md:hidden space-y-3 mb-6">
            @forelse ($collectionRows as $row)
                <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs space-y-2">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <span class="font-mono text-[11px] font-semibold text-blue-600 bg-blue-50 px-1.5 py-0.5 rounded">{{ $row->customer_code }}</span>
                            <h3 class="font-bold text-slate-900 text-sm mt-1">{{ $row->customer_name }}</h3>
                            <p class="text-xs text-slate-400">{{ $row->region_name }} · {{ $row->package_name }}</p>
                        </div>
                        <x-badge :status="$row->effective_status" size="sm" />
                    </div>
                    <div class="text-xs text-slate-600">
                        <div>{{ $row->customer_address ?: '-' }}</div>
                        <div class="text-slate-400">{{ $row->customer_phone ?: '-' }}</div>
                    </div>
                    <div class="pt-2 border-t border-slate-100 flex items-center justify-between text-xs">
                        <span class="text-slate-400">JT: {{ \Carbon\Carbon::parse($row->due_date)->format('d/m/Y') }}</span>
                        <span class="font-extrabold text-rose-600">Sisa: Rp {{ number_format($row->remaining_amount, 0, ',', '.') }}</span>
                    </div>
                </div>
            @empty
                <x-empty-state title="Tidak ada tagihan belum lunas pada filter ini" />
            @endforelse
        </div>

        @if ($collectionRows->hasPages())
            <div class="mt-4">{{ $collectionRows->links() }}</div>
        @endif
    @endif
</x-layouts.app>
