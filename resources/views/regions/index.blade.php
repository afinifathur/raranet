<x-layouts.app title="Master Wilayah">
    <div x-data="{
        createModal: false,
        editModal: false,
        editRegion: { id: '', name: '' },
        openEdit(r) {
            this.editRegion = Object.assign({}, r);
            this.editModal = true;
        }
    }">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-slate-900">
                    Wilayah Operasional
                </h1>
                <p class="text-sm text-slate-500 mt-1">
                    Master pembagian area jangkauan WiFi untuk grouping dan rekap laporan
                </p>
            </div>

            <button type="button" 
                    @click="createModal = true"
                    class="inline-flex items-center gap-2 px-4 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-xl shadow-xs transition-colors self-start sm:self-auto">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                <span>Tambah Wilayah</span>
            </button>
        </div>

        <!-- Regions Table -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden mb-6">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-slate-600">
                    <thead class="bg-slate-50/90 text-[11px] font-semibold text-slate-500 uppercase tracking-wider border-b border-slate-200/80">
                        <tr>
                            <th class="px-4 py-2.5 w-16 text-center">No.</th>
                            <th class="px-4 py-2.5">Nama Wilayah / Area</th>
                            <th class="px-4 py-2.5 text-right">Pelanggan Aktif</th>
                            <th class="px-4 py-2.5 text-right">Total Terdaftar</th>
                            <th class="px-4 py-2.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($regions as $region)
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="px-4 py-2.5 whitespace-nowrap text-center">
                                    <span class="inline-flex items-center justify-center min-w-[28px] h-7 px-1.5 rounded-lg bg-slate-100 text-slate-700 font-bold text-xs tabular-nums">
                                        {{ $region->sort_order }}
                                    </span>
                                </td>
                                <td class="px-4 py-2.5 whitespace-nowrap">
                                    <div class="font-bold text-slate-900 text-sm">
                                        {{ $region->name }}
                                    </div>
                                </td>
                                <td class="px-4 py-2.5 whitespace-nowrap text-right">
                                    <span class="inline-flex items-center gap-1 font-semibold text-xs px-2 py-0.5 bg-emerald-50 text-emerald-700 rounded-full border border-emerald-200/70 tabular-nums">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        {{ $region->active_customers_count }}
                                    </span>
                                </td>
                                <td class="px-4 py-2.5 whitespace-nowrap text-right text-xs text-slate-500 font-medium tabular-nums">
                                    {{ $region->total_customers_count }} Pelanggan
                                </td>
                                <td class="px-4 py-2.5 whitespace-nowrap text-right">
                                    <div class="inline-flex items-center justify-end gap-1">
                                        <form method="POST" action="{{ route('regions.move', $region) }}" class="inline-block">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="direction" value="up">
                                            <button type="submit"
                                                    @disabled($loop->first)
                                                    title="Naikkan urutan"
                                                    class="p-1.5 rounded-lg border border-slate-200/80 text-slate-600 hover:bg-slate-100 disabled:opacity-35 disabled:cursor-not-allowed transition-colors">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7" />
                                                </svg>
                                            </button>
                                        </form>

                                        <form method="POST" action="{{ route('regions.move', $region) }}" class="inline-block">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="direction" value="down">
                                            <button type="submit"
                                                    @disabled($loop->last)
                                                    title="Turunkan urutan"
                                                    class="p-1.5 rounded-lg border border-slate-200/80 text-slate-600 hover:bg-slate-100 disabled:opacity-35 disabled:cursor-not-allowed transition-colors">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                                </svg>
                                            </button>
                                        </form>

                                        <button type="button" 
                                                @click="openEdit({{ json_encode($region) }})"
                                                class="inline-flex items-center gap-1 px-2.5 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-lg transition-colors ml-1">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                                            </svg>
                                            <span>Edit</span>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-12 text-center text-slate-400">
                                    <x-empty-state 
                                        title="Belum ada wilayah" 
                                        description="Tambahkan wilayah pertama Anda untuk mengelompokkan pelanggan." />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Create Region Modal -->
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
                    <h3 class="text-base font-bold text-slate-900 tracking-tight">Tambah Wilayah Baru</h3>
                    <button type="button" @click="createModal = false" class="p-1 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition-colors">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form method="POST" action="{{ route('regions.store') }}" class="p-5 sm:p-6 space-y-4">
                    @csrf
                    <div>
                        <label for="reg_name" class="block text-xs font-semibold text-slate-700 mb-1.5">
                            Nama Wilayah / Dusun / Desa <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" 
                               id="reg_name" 
                               name="name" 
                               required 
                               placeholder="Contoh: Curah Waru, Kepanjen, dll." 
                               class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all">
                    </div>

                    <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                        <button type="button" @click="createModal = false" class="px-4 py-2.5 text-sm font-semibold text-slate-600 hover:text-slate-900 bg-slate-100 hover:bg-slate-200 rounded-xl transition-colors">
                            Batal
                        </button>
                        <button type="submit" class="px-6 py-2.5 text-sm font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded-xl shadow-xs transition-colors">
                            Simpan Wilayah
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Edit Region Modal -->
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
                    <h3 class="text-base font-bold text-slate-900 tracking-tight">Edit Wilayah</h3>
                    <button type="button" @click="editModal = false" class="p-1 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition-colors">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form method="POST" :action="'/regions/' + editRegion.id" class="p-5 sm:p-6 space-y-4">
                    @csrf
                    @method('PUT')
                    <div>
                        <label for="edit_reg_name" class="block text-xs font-semibold text-slate-700 mb-1.5">
                            Nama Wilayah <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" 
                               id="edit_reg_name" 
                               name="name" 
                               x-model="editRegion.name"
                               required 
                               class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all">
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
