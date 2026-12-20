<x-layouts.app title="Master Paket Internet">
    <div x-data="{
        createModal: false,
        editModal: false,
        editPkg: { id: '', name: '', speed_mbps: '', price: '', is_active: true },
        openEdit(pkg) {
            this.editPkg = Object.assign({}, pkg);
            this.editModal = true;
        }
    }">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-slate-900">
                    Paket Internet
                </h1>
                <p class="text-sm text-slate-500 mt-1">
                    Master daftar paket bandwidth dan harga berlangganan bulanan
                </p>
            </div>

            <button type="button" 
                    @click="createModal = true"
                    class="inline-flex items-center gap-2 px-4 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-xl shadow-xs transition-colors self-start sm:self-auto">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                <span>Tambah Paket</span>
            </button>
        </div>

        <!-- Package Grid Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5 mb-8">
            @forelse($packages as $pkg)
                <div class="bg-white rounded-2xl p-5 sm:p-6 border border-slate-200/80 shadow-xs flex flex-col justify-between transition-all hover:border-slate-300 {{ !$pkg->is_active ? 'opacity-70 bg-slate-50/50' : '' }}">
                    <div>
                        <div class="flex items-start justify-between gap-2">
                            <h3 class="text-lg font-bold text-slate-900 tracking-tight">
                                {{ $pkg->name }}
                            </h3>
                            <x-badge :status="$pkg->is_active ? 'ACTIVE' : 'INACTIVE'" size="sm" />
                        </div>

                        <div class="mt-4 flex items-baseline gap-1">
                            <span class="text-3xl font-extrabold tracking-tight text-slate-900">
                                Rp {{ number_format($pkg->price, 0, ',', '.') }}
                            </span>
                            <span class="text-xs text-slate-400 font-medium">/bulan</span>
                        </div>

                        <div class="mt-4 space-y-2 text-xs text-slate-600">
                            <div class="flex items-center gap-2">
                                <svg class="w-4 h-4 text-blue-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                                </svg>
                                <span>Kecepatan: <strong class="text-slate-800">{{ $pkg->speed_mbps ? "{$pkg->speed_mbps} Mbps" : 'Kecepatan Standar' }}</strong></span>
                            </div>
                            <div class="flex items-center gap-2">
                                <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                                </svg>
                                <span>{{ $pkg->customers_count }} Pelanggan Menggunakan</span>
                            </div>
                        </div>
                    </div>

                    <!-- Card Actions -->
                    <div class="mt-6 pt-4 border-t border-slate-100 flex items-center justify-between gap-2">
                        <form method="POST" action="{{ route('packages.toggle-status', $pkg) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="text-xs font-semibold text-slate-500 hover:text-slate-800 transition-colors">
                                {{ $pkg->is_active ? 'Nonaktifkan' : 'Aktifkan Kembali' }}
                            </button>
                        </form>

                        <button type="button" 
                                @click="openEdit({{ json_encode($pkg) }})"
                                class="inline-flex items-center gap-1 px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-lg transition-colors">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                            </svg>
                            <span>Edit</span>
                        </button>
                    </div>
                </div>
            @empty
                <div class="md:col-span-3">
                    <x-empty-state 
                        title="Belum ada paket internet" 
                        description="Tambahkan paket pertama Anda untuk memulai pendaftaran pelanggan." />
                </div>
            @endforelse
        </div>

        <!-- Create Package Modal -->
        <div x-show="createModal" 
             x-cloak 
             class="fixed inset-0 z-50 overflow-y-auto px-4 py-6 sm:px-0 flex items-center justify-center" 
             role="dialog" 
             aria-modal="true">
            
            <div x-show="createModal" 
                 x-transition:enter="ease-out duration-200"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="ease-in duration-150"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 @click="createModal = false"
                 class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs transition-opacity"></div>

            <div x-show="createModal" 
                 x-transition:enter="ease-out duration-250"
                 x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                 x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                 x-transition:leave="ease-in duration-150"
                 x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                 x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                 class="relative bg-white rounded-2xl shadow-xl border border-slate-200/80 w-full max-w-md overflow-hidden transform transition-all">
                
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="text-base font-bold text-slate-900 tracking-tight">Tambah Paket Baru</h3>
                    <button type="button" @click="createModal = false" class="p-1 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition-colors">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form method="POST" action="{{ route('packages.store') }}" class="p-5 sm:p-6 space-y-4">
                    @csrf
                    <div>
                        <label for="new_name" class="block text-xs font-semibold text-slate-700 mb-1.5">
                            Nama Paket <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" 
                               id="new_name" 
                               name="name" 
                               required 
                               placeholder="Contoh: Paket Family 10M" 
                               class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all">
                    </div>

                    <div>
                        <label for="new_speed" class="block text-xs font-semibold text-slate-700 mb-1.5">
                            Kecepatan (Mbps) <span class="text-xs text-slate-400 font-normal">(Opsional)</span>
                        </label>
                        <input type="number" 
                               id="new_speed" 
                               name="speed_mbps" 
                               min="1" 
                               placeholder="10" 
                               class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all">
                    </div>

                    <div>
                        <label for="new_price" class="block text-xs font-semibold text-slate-700 mb-1.5">
                            Harga Bulanan (Rp) <span class="text-rose-500">*</span>
                        </label>
                        <input type="number" 
                               id="new_price" 
                               name="price" 
                               required 
                               min="0" 
                               placeholder="150000" 
                               class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-bold text-slate-900 focus:bg-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all">
                    </div>

                    <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                        <button type="button" @click="createModal = false" class="px-4 py-2.5 text-sm font-semibold text-slate-600 hover:text-slate-900 bg-slate-100 hover:bg-slate-200 rounded-xl transition-colors">
                            Batal
                        </button>
                        <button type="submit" class="px-6 py-2.5 text-sm font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded-xl shadow-xs transition-colors">
                            Simpan Paket
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Edit Package Modal -->
        <div x-show="editModal" 
             x-cloak 
             class="fixed inset-0 z-50 overflow-y-auto px-4 py-6 sm:px-0 flex items-center justify-center" 
             role="dialog" 
             aria-modal="true">
            
            <div x-show="editModal" 
                 x-transition:enter="ease-out duration-200"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="ease-in duration-150"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 @click="editModal = false"
                 class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs transition-opacity"></div>

            <div x-show="editModal" 
                 x-transition:enter="ease-out duration-250"
                 x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                 x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                 x-transition:leave="ease-in duration-150"
                 x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                 x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                 class="relative bg-white rounded-2xl shadow-xl border border-slate-200/80 w-full max-w-md overflow-hidden transform transition-all">
                
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="text-base font-bold text-slate-900 tracking-tight">Edit Paket Internet</h3>
                    <button type="button" @click="editModal = false" class="p-1 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition-colors">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form method="POST" :action="'/packages/' + editPkg.id" class="p-5 sm:p-6 space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="edit_name" class="block text-xs font-semibold text-slate-700 mb-1.5">
                            Nama Paket <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" 
                               id="edit_name" 
                               name="name" 
                               x-model="editPkg.name" 
                               required 
                               class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all">
                    </div>

                    <div>
                        <label for="edit_speed" class="block text-xs font-semibold text-slate-700 mb-1.5">
                            Kecepatan (Mbps)
                        </label>
                        <input type="number" 
                               id="edit_speed" 
                               name="speed_mbps" 
                               x-model="editPkg.speed_mbps" 
                               min="1" 
                               class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all">
                    </div>

                    <div>
                        <label for="edit_price" class="block text-xs font-semibold text-slate-700 mb-1.5">
                            Harga Bulanan (Rp) <span class="text-rose-500">*</span>
                        </label>
                        <input type="number" 
                               id="edit_price" 
                               name="price" 
                               x-model="editPkg.price" 
                               required 
                               min="0" 
                               class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-bold text-slate-900 focus:bg-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all">
                    </div>

                    <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                        <button type="button" @click="editModal = false" class="px-4 py-2.5 text-sm font-semibold text-slate-600 hover:text-slate-900 bg-slate-100 hover:bg-slate-200 rounded-xl transition-colors">
                            Batal
                        </button>
                        <button type="submit" class="px-6 py-2.5 text-sm font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded-xl shadow-xs transition-colors">
                            Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-layouts.app>
