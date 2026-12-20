<x-layouts.app title="Tambah Pelanggan">
    <div class="max-w-3xl mx-auto">
        <!-- Breadcrumb / Header -->
        <div class="mb-6 flex items-center justify-between">
            <div>
                <a href="{{ route('customers.index') }}" class="inline-flex items-center gap-1 text-xs font-semibold text-slate-500 hover:text-slate-800 mb-1 transition-colors">
                    &larr; Kembali ke Pelanggan
                </a>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">
                    Tambah Pelanggan Baru
                </h1>
            </div>
        </div>

        <!-- Form Card -->
        <div class="bg-white rounded-2xl p-6 sm:p-8 border border-slate-200/80 shadow-xs">
            <form method="POST" action="{{ route('customers.store') }}" class="space-y-6">
                @csrf

                <!-- Section: Informasi Utama -->
                <div>
                    <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider mb-4 pb-2 border-b border-slate-100">
                        1. Identitas & Kontak
                    </h2>
                    
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <!-- Nama Lengkap -->
                        <div>
                            <label for="name" class="block text-xs font-semibold text-slate-700 mb-1.5">
                                Nama Lengkap <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" 
                                   id="name" 
                                   name="name" 
                                   value="{{ old('name') }}" 
                                   required 
                                   placeholder="Contoh: Budi Santoso" 
                                   class="w-full px-3.5 py-2.5 bg-slate-50 border @error('name') border-rose-300 bg-rose-50/30 @else border-slate-200 @enderror rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all">
                            @error('name')
                                <p class="mt-1 text-xs text-rose-500 font-medium">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Nomor HP / WhatsApp -->
                        <div>
                            <label for="phone" class="block text-xs font-semibold text-slate-700 mb-1.5">
                                No. WhatsApp / HP <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" 
                                   id="phone" 
                                   name="phone" 
                                   value="{{ old('phone') }}" 
                                   required 
                                   placeholder="081234567890" 
                                   class="w-full px-3.5 py-2.5 bg-slate-50 border @error('phone') border-rose-300 bg-rose-50/30 @else border-slate-200 @enderror rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all">
                            @error('phone')
                                <p class="mt-1 text-xs text-rose-500 font-medium">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- NIK (Optional) -->
                        <div>
                            <label for="nik" class="block text-xs font-semibold text-slate-700 mb-1.5">
                                NIK KTP <span class="text-xs text-slate-400 font-normal">(Opsional)</span>
                            </label>
                            <input type="text" 
                                   id="nik" 
                                   name="nik" 
                                   value="{{ old('nik') }}" 
                                   placeholder="16 digit NIK" 
                                   class="w-full px-3.5 py-2.5 bg-slate-50 border @error('nik') border-rose-300 @else border-slate-200 @enderror rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all">
                            @error('nik')
                                <p class="mt-1 text-xs text-rose-500 font-medium">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Alamat -->
                        <div class="sm:col-span-2">
                            <label for="address" class="block text-xs font-semibold text-slate-700 mb-1.5">
                                Alamat Pemasangan <span class="text-xs text-slate-400 font-normal">(Opsional)</span>
                            </label>
                            <textarea id="address" 
                                      name="address" 
                                      rows="2" 
                                      placeholder="Nama jalan, RT/RW, gang, atau patokan rumah..." 
                                      class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all">{{ old('address') }}</textarea>
                            @error('address')
                                <p class="mt-1 text-xs text-rose-500 font-medium">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>

                <!-- Section: Layanan & Billing -->
                <div class="pt-4">
                    <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider mb-4 pb-2 border-b border-slate-100">
                        2. Paket & Tagihan
                    </h2>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <!-- Wilayah -->
                        <div>
                            <label for="region_id" class="block text-xs font-semibold text-slate-700 mb-1.5">
                                Wilayah / Area <span class="text-rose-500">*</span>
                            </label>
                            <select id="region_id" 
                                    name="region_id" 
                                    required 
                                    class="w-full px-3.5 py-2.5 bg-slate-50 border @error('region_id') border-rose-300 @else border-slate-200 @enderror rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all">
                                <option value="">Pilih Wilayah</option>
                                @foreach($regions as $region)
                                    <option value="{{ $region->id }}" {{ old('region_id') == $region->id ? 'selected' : '' }}>
                                        {{ $region->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('region_id')
                                <p class="mt-1 text-xs text-rose-500 font-medium">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Paket Internet -->
                        <div>
                            <label for="package_id" class="block text-xs font-semibold text-slate-700 mb-1.5">
                                Paket Langganan <span class="text-rose-500">*</span>
                            </label>
                            <select id="package_id" 
                                    name="package_id" 
                                    required 
                                    class="w-full px-3.5 py-2.5 bg-slate-50 border @error('package_id') border-rose-300 @else border-slate-200 @enderror rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all">
                                <option value="">Pilih Paket</option>
                                @foreach($packages as $pkg)
                                    <option value="{{ $pkg->id }}" {{ old('package_id') == $pkg->id ? 'selected' : '' }}>
                                        {{ $pkg->name }} — Rp {{ number_format($pkg->price, 0, ',', '.') }} {{ $pkg->speed_mbps ? "({$pkg->speed_mbps} Mbps)" : '' }}
                                    </option>
                                @endforeach
                            </select>
                            @error('package_id')
                                <p class="mt-1 text-xs text-rose-500 font-medium">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Tanggal Jatuh Tempo (1-31) -->
                        <div>
                            <label for="billing_day" class="block text-xs font-semibold text-slate-700 mb-1.5">
                                Tanggal Jatuh Tempo (1–31) <span class="text-rose-500">*</span>
                            </label>
                            <input type="number" 
                                   id="billing_day" 
                                   name="billing_day" 
                                   min="1" 
                                   max="31" 
                                   value="{{ old('billing_day', 4) }}" 
                                   required 
                                   class="w-full px-3.5 py-2.5 bg-slate-50 border @error('billing_day') border-rose-300 @else border-slate-200 @enderror rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all">
                            <p class="mt-1 text-[11px] text-slate-400">Contoh: 4 berarti jatuh tempo setiap tanggal 4 tiap bulan.</p>
                            @error('billing_day')
                                <p class="mt-1 text-xs text-rose-500 font-medium">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Tanggal Mulai Langganan -->
                        <div>
                            <label for="started_at" class="block text-xs font-semibold text-slate-700 mb-1.5">
                                Tanggal Pasang / Aktif <span class="text-rose-500">*</span>
                            </label>
                            <input type="date" 
                                   id="started_at" 
                                   name="started_at" 
                                   value="{{ old('started_at', now()->format('Y-m-d')) }}" 
                                   required 
                                   class="w-full px-3.5 py-2.5 bg-slate-50 border @error('started_at') border-rose-300 @else border-slate-200 @enderror rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all">
                            @error('started_at')
                                <p class="mt-1 text-xs text-rose-500 font-medium">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Network Identifier (Optional) -->
                        <div class="sm:col-span-2">
                            <label for="network_identifier" class="block text-xs font-semibold text-slate-700 mb-1.5">
                                PPPoE Username / IP Router <span class="text-xs text-slate-400 font-normal">(Opsional)</span>
                            </label>
                            <input type="text" 
                                   id="network_identifier" 
                                   name="network_identifier" 
                                   value="{{ old('network_identifier') }}" 
                                   placeholder="Contoh: pppoe-budi atau 192.168.10.25" 
                                   class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all font-mono text-xs">
                            @error('network_identifier')
                                <p class="mt-1 text-xs text-rose-500 font-medium">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="pt-6 border-t border-slate-100 flex items-center justify-end gap-3">
                    <a href="{{ route('customers.index') }}" class="px-4 py-2.5 text-sm font-semibold text-slate-600 hover:text-slate-900 bg-slate-100 hover:bg-slate-200 rounded-xl transition-colors">
                        Batal
                    </a>
                    <button type="submit" class="px-6 py-2.5 text-sm font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded-xl shadow-xs transition-colors">
                        Simpan Pelanggan
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-layouts.app>
