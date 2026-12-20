<x-layouts.app :title="'Edit ' . $customer->name">
    <div class="max-w-3xl mx-auto">
        <!-- Breadcrumb / Header -->
        <div class="mb-6 flex items-center justify-between">
            <div>
                <a href="{{ route('customers.show', $customer) }}" class="inline-flex items-center gap-1 text-xs font-semibold text-slate-500 hover:text-slate-800 mb-1 transition-colors">
                    &larr; Kembali ke Detail Pelanggan
                </a>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">
                    Edit Data Pelanggan
                </h1>
                <p class="text-xs text-slate-500 mt-0.5">Kode: <span class="font-mono font-bold text-blue-600">{{ $customer->customer_code }}</span></p>
            </div>
        </div>

        <!-- Form Card -->
        <div class="bg-white rounded-2xl p-6 sm:p-8 border border-slate-200/80 shadow-xs">
            <form method="POST" action="{{ route('customers.update', $customer) }}" class="space-y-6">
                @csrf
                @method('PUT')

                <!-- Section: Identitas & Kontak -->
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
                                   value="{{ old('name', $customer->name) }}" 
                                   required 
                                   class="w-full px-3.5 py-2.5 bg-slate-50 border @error('name') border-rose-300 @else border-slate-200 @enderror rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all">
                            @error('name')
                                <p class="mt-1 text-xs text-rose-500 font-medium">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Nomor HP -->
                        <div>
                            <label for="phone" class="block text-xs font-semibold text-slate-700 mb-1.5">
                                No. WhatsApp / HP <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" 
                                   id="phone" 
                                   name="phone" 
                                   value="{{ old('phone', $customer->phone) }}" 
                                   required 
                                   class="w-full px-3.5 py-2.5 bg-slate-50 border @error('phone') border-rose-300 @else border-slate-200 @enderror rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all">
                            @error('phone')
                                <p class="mt-1 text-xs text-rose-500 font-medium">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- NIK -->
                        <div>
                            <label for="nik" class="block text-xs font-semibold text-slate-700 mb-1.5">
                                NIK KTP <span class="text-xs text-slate-400 font-normal">(Opsional)</span>
                            </label>
                            <input type="text" 
                                   id="nik" 
                                   name="nik" 
                                   value="{{ old('nik', $customer->nik) }}" 
                                   class="w-full px-3.5 py-2.5 bg-slate-50 border @error('nik') border-rose-300 @else border-slate-200 @enderror rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all">
                            @error('nik')
                                <p class="mt-1 text-xs text-rose-500 font-medium">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Status -->
                        <div>
                            <label for="status" class="block text-xs font-semibold text-slate-700 mb-1.5">
                                Status Pelanggan <span class="text-rose-500">*</span>
                            </label>
                            <select id="status" 
                                    name="status" 
                                    class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all">
                                <option value="ACTIVE" {{ old('status', $customer->status->value) === 'ACTIVE' ? 'selected' : '' }}>Aktif</option>
                                <option value="INACTIVE" {{ old('status', $customer->status->value) === 'INACTIVE' ? 'selected' : '' }}>Nonaktif</option>
                            </select>
                        </div>

                        <!-- Alamat -->
                        <div class="sm:col-span-2">
                            <label for="address" class="block text-xs font-semibold text-slate-700 mb-1.5">
                                Alamat Pemasangan
                            </label>
                            <textarea id="address" 
                                      name="address" 
                                      rows="2" 
                                      class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all">{{ old('address', $customer->address) }}</textarea>
                            @error('address')
                                <p class="mt-1 text-xs text-rose-500 font-medium">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>

                <!-- Section: Layanan & Billing -->
                <div class="pt-4">
                    <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider mb-4 pb-2 border-b border-slate-100">
                        2. Layanan & Jatuh Tempo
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
                                    class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all">
                                @foreach($regions as $region)
                                    <option value="{{ $region->id }}" {{ old('region_id', $customer->region_id) == $region->id ? 'selected' : '' }}>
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
                                    class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all">
                                @foreach($packages as $pkg)
                                    <option value="{{ $pkg->id }}" {{ old('package_id', $customer->package_id) == $pkg->id ? 'selected' : '' }}>
                                        {{ $pkg->name }} — Rp {{ number_format($pkg->price, 0, ',', '.') }} {{ !$pkg->is_active ? '(Nonaktif)' : '' }}
                                    </option>
                                @endforeach
                            </select>
                            @error('package_id')
                                <p class="mt-1 text-xs text-rose-500 font-medium">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Tanggal Jatuh Tempo -->
                        <div>
                            <label for="billing_day" class="block text-xs font-semibold text-slate-700 mb-1.5">
                                Tanggal Jatuh Tempo (1–31) <span class="text-rose-500">*</span>
                            </label>
                            <input type="number" 
                                   id="billing_day" 
                                   name="billing_day" 
                                   min="1" 
                                   max="31" 
                                   value="{{ old('billing_day', $customer->billing_day) }}" 
                                   required 
                                   class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all">
                            @error('billing_day')
                                <p class="mt-1 text-xs text-rose-500 font-medium">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Tanggal Mulai -->
                        <div>
                            <label for="started_at" class="block text-xs font-semibold text-slate-700 mb-1.5">
                                Tanggal Pasang / Aktif <span class="text-rose-500">*</span>
                            </label>
                            <input type="date" 
                                   id="started_at" 
                                   name="started_at" 
                                   value="{{ old('started_at', $customer->started_at?->format('Y-m-d')) }}" 
                                   required 
                                   class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all">
                            @error('started_at')
                                <p class="mt-1 text-xs text-rose-500 font-medium">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Network Identifier -->
                        <div class="sm:col-span-2">
                            <label for="network_identifier" class="block text-xs font-semibold text-slate-700 mb-1.5">
                                PPPoE Username / IP Router
                            </label>
                            <input type="text" 
                                   id="network_identifier" 
                                   name="network_identifier" 
                                   value="{{ old('network_identifier', $customer->network_identifier) }}" 
                                   class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all font-mono text-xs">
                        </div>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="pt-6 border-t border-slate-100 flex items-center justify-end gap-3">
                    <a href="{{ route('customers.show', $customer) }}" class="px-4 py-2.5 text-sm font-semibold text-slate-600 hover:text-slate-900 bg-slate-100 hover:bg-slate-200 rounded-xl transition-colors">
                        Batal
                    </a>
                    <button type="submit" class="px-6 py-2.5 text-sm font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded-xl shadow-xs transition-colors">
                        Perbarui Data
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-layouts.app>
