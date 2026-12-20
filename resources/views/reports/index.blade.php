<x-layouts.app title="Rekap & Laporan">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-slate-900">
                Rekap & Laporan Keuangan
            </h1>
            <p class="text-sm text-slate-500 mt-1">
                Laporan penerimaan kas dan transfer berdasarkan bulan, tanggal, dan wilayah
            </p>
        </div>
    </div>

    <!-- Navigation Tabs -->
    <div class="border-b border-slate-200 mb-6">
        <nav class="flex space-x-6 overflow-x-auto">
            <a href="{{ route('reports.index', ['tab' => 'monthly', 'year' => $year]) }}" 
               class="pb-3 text-sm font-semibold whitespace-nowrap border-b-2 transition-colors {{ $tab === 'monthly' ? 'border-blue-600 text-blue-600' : 'border-transparent text-slate-500 hover:text-slate-800 hover:border-slate-300' }}">
                Rekap Bulanan (Tahun {{ $year }})
            </a>
            <a href="{{ route('reports.index', ['tab' => 'daily', 'daily_start' => $dailyStart, 'daily_end' => $dailyEnd]) }}" 
               class="pb-3 text-sm font-semibold whitespace-nowrap border-b-2 transition-colors {{ $tab === 'daily' ? 'border-blue-600 text-blue-600' : 'border-transparent text-slate-500 hover:text-slate-800 hover:border-slate-300' }}">
                Rekap Harian / Tanggal
            </a>
            <a href="{{ route('reports.index', ['tab' => 'region', 'region_start' => $regionStart, 'region_end' => $regionEnd]) }}" 
               class="pb-3 text-sm font-semibold whitespace-nowrap border-b-2 transition-colors {{ $tab === 'region' ? 'border-blue-600 text-blue-600' : 'border-transparent text-slate-500 hover:text-slate-800 hover:border-slate-300' }}">
                Rekap Per Wilayah
            </a>
        </nav>
    </div>

    <!-- TAB 1: REKAP BULANAN -->
    @if($tab === 'monthly')
        <!-- Filter Year -->
        <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/80 shadow-xs mb-6 flex items-center justify-between">
            <form method="GET" action="{{ route('reports.index') }}" class="flex items-center gap-3">
                <input type="hidden" name="tab" value="monthly">
                <label for="year" class="text-xs font-semibold text-slate-700">Tahun:</label>
                <select id="year" name="year" onchange="this.form.submit()" class="px-3.5 py-1.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-bold text-slate-800 focus:bg-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all">
                    @for($y = now()->year; $y >= now()->year - 3; $y--)
                        <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>{{ $y }}</option>
                    @endfor
                </select>
            </form>

            <div class="text-xs text-slate-400 font-medium">
                Total Penerimaan Tahun {{ $year }}: <strong class="text-slate-900 font-bold">Rp {{ number_format($monthlyRecap->sum('total'), 0, ',', '.') }}</strong>
            </div>
        </div>

        <!-- Monthly Table -->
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
                        @forelse($monthlyRecap as $m)
                            <tr class="hover:bg-slate-50/50 transition-colors">
                                <td class="px-5 py-4 font-bold text-slate-900">
                                    {{ \Carbon\Carbon::parse($m->period . '-01')->translatedFormat('F Y') }}
                                </td>
                                <td class="px-5 py-4 text-center text-xs font-semibold text-slate-500">
                                    {{ $m->total_transactions }} bayar
                                </td>
                                <td class="px-5 py-4 text-right font-medium text-slate-700">
                                    Rp {{ number_format($m->cash, 0, ',', '.') }}
                                </td>
                                <td class="px-5 py-4 text-right font-medium text-slate-700">
                                    Rp {{ number_format($m->transfer, 0, ',', '.') }}
                                </td>
                                <td class="px-5 py-4 text-right font-extrabold text-emerald-600">
                                    Rp {{ number_format($m->total, 0, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-12 text-center text-slate-400">
                                    <x-empty-state title="Belum ada transaksi di tahun {{ $year }}" />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if($monthlyRecap->isNotEmpty())
                        <tfoot class="bg-slate-50/80 font-bold text-slate-900 text-sm border-t border-slate-200">
                            <tr>
                                <td class="px-5 py-4">Total Keseluruhan</td>
                                <td class="px-5 py-4 text-center">{{ $monthlyRecap->sum('total_transactions') }}</td>
                                <td class="px-5 py-4 text-right">Rp {{ number_format($monthlyRecap->sum('cash'), 0, ',', '.') }}</td>
                                <td class="px-5 py-4 text-right">Rp {{ number_format($monthlyRecap->sum('transfer'), 0, ',', '.') }}</td>
                                <td class="px-5 py-4 text-right text-emerald-600 font-extrabold">Rp {{ number_format($monthlyRecap->sum('total'), 0, ',', '.') }}</td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>

    <!-- TAB 2: REKAP HARIAN -->
    @elseif($tab === 'daily')
        <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/80 shadow-xs mb-6">
            <form method="GET" action="{{ route('reports.index') }}" class="flex flex-wrap items-center gap-3">
                <input type="hidden" name="tab" value="daily">
                
                <div class="flex items-center gap-2">
                    <label for="daily_start" class="text-xs font-semibold text-slate-700">Dari:</label>
                    <input type="date" id="daily_start" name="daily_start" value="{{ $dailyStart }}" class="px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium">
                </div>

                <div class="flex items-center gap-2">
                    <label for="daily_end" class="text-xs font-semibold text-slate-700">Sampai:</label>
                    <input type="date" id="daily_end" name="daily_end" value="{{ $dailyEnd }}" class="px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium">
                </div>

                <button type="submit" class="px-4 py-1.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-xl transition-colors shadow-2xs">
                    Terapkan
                </button>
            </form>
        </div>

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
                        @forelse($dailyRecap as $d)
                            <tr class="hover:bg-slate-50/50 transition-colors">
                                <td class="px-5 py-4 font-bold text-slate-900">
                                    {{ \Carbon\Carbon::parse($d->date)->translatedFormat('l, d F Y') }}
                                </td>
                                <td class="px-5 py-4 text-center text-xs font-semibold text-slate-500">
                                    {{ $d->total_transactions }} bayar
                                </td>
                                <td class="px-5 py-4 text-right font-medium text-slate-700">
                                    Rp {{ number_format($d->cash, 0, ',', '.') }}
                                </td>
                                <td class="px-5 py-4 text-right font-medium text-slate-700">
                                    Rp {{ number_format($d->transfer, 0, ',', '.') }}
                                </td>
                                <td class="px-5 py-4 text-right font-extrabold text-emerald-600">
                                    Rp {{ number_format($d->total, 0, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-12 text-center text-slate-400">
                                    <x-empty-state title="Tidak ada transaksi pada rentang tanggal ini" />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if($dailyRecap->isNotEmpty())
                        <tfoot class="bg-slate-50/80 font-bold text-slate-900 text-sm border-t border-slate-200">
                            <tr>
                                <td class="px-5 py-4">Total Terpilih</td>
                                <td class="px-5 py-4 text-center">{{ $dailyRecap->sum('total_transactions') }}</td>
                                <td class="px-5 py-4 text-right">Rp {{ number_format($dailyRecap->sum('cash'), 0, ',', '.') }}</td>
                                <td class="px-5 py-4 text-right">Rp {{ number_format($dailyRecap->sum('transfer'), 0, ',', '.') }}</td>
                                <td class="px-5 py-4 text-right text-emerald-600 font-extrabold">Rp {{ number_format($dailyRecap->sum('total'), 0, ',', '.') }}</td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>

    <!-- TAB 3: REKAP PER WILAYAH -->
    @elseif($tab === 'region')
        <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/80 shadow-xs mb-6">
            <form method="GET" action="{{ route('reports.index') }}" class="flex flex-wrap items-center gap-3">
                <input type="hidden" name="tab" value="region">
                
                <div class="flex items-center gap-2">
                    <label for="region_start" class="text-xs font-semibold text-slate-700">Dari:</label>
                    <input type="date" id="region_start" name="region_start" value="{{ $regionStart }}" class="px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium">
                </div>

                <div class="flex items-center gap-2">
                    <label for="region_end" class="text-xs font-semibold text-slate-700">Sampai:</label>
                    <input type="date" id="region_end" name="region_end" value="{{ $regionEnd }}" class="px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium">
                </div>

                <button type="submit" class="px-4 py-1.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-xl transition-colors shadow-2xs">
                    Terapkan
                </button>
            </form>
        </div>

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
                        @forelse($regionRecap as $reg)
                            <tr class="hover:bg-slate-50/50 transition-colors">
                                <td class="px-5 py-4 font-bold text-slate-900">
                                    {{ $reg->region_name }}
                                </td>
                                <td class="px-5 py-4 text-center text-xs font-semibold text-slate-500">
                                    {{ $reg->total_payments }} bayar
                                </td>
                                <td class="px-5 py-4 text-right font-medium text-slate-700">
                                    Rp {{ number_format($reg->cash, 0, ',', '.') }}
                                </td>
                                <td class="px-5 py-4 text-right font-medium text-slate-700">
                                    Rp {{ number_format($reg->transfer, 0, ',', '.') }}
                                </td>
                                <td class="px-5 py-4 text-right font-extrabold text-emerald-600">
                                    Rp {{ number_format($reg->total, 0, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-12 text-center text-slate-400">
                                    <x-empty-state title="Tidak ada transaksi wilayah pada rentang tanggal ini" />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if($regionRecap->isNotEmpty())
                        <tfoot class="bg-slate-50/80 font-bold text-slate-900 text-sm border-t border-slate-200">
                            <tr>
                                <td class="px-5 py-4">Total Seluruh Wilayah</td>
                                <td class="px-5 py-4 text-center">{{ $regionRecap->sum('total_payments') }}</td>
                                <td class="px-5 py-4 text-right">Rp {{ number_format($regionRecap->sum('cash'), 0, ',', '.') }}</td>
                                <td class="px-5 py-4 text-right">Rp {{ number_format($regionRecap->sum('transfer'), 0, ',', '.') }}</td>
                                <td class="px-5 py-4 text-right text-emerald-600 font-extrabold">Rp {{ number_format($regionRecap->sum('total'), 0, ',', '.') }}</td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>
    @endif
</x-layouts.app>
