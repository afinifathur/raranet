<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? 'Dashboard' }} · {{ config('app.name', 'Rara.Net') }}</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full text-slate-800 antialiased font-sans flex flex-col"
      x-data="{
          sidebarCollapsed: localStorage.getItem('raranet_sidebar') === 'true',
          mobileDrawer: false,
          toggleSidebar() {
              this.sidebarCollapsed = !this.sidebarCollapsed;
              localStorage.setItem('raranet_sidebar', this.sidebarCollapsed);
          }
      }">

    <!-- Toast Notification Container -->
    <x-toast />

    <!-- Mobile Drawer (Backdrop + Slide-over) -->
    <div x-show="mobileDrawer" 
         x-cloak 
         class="fixed inset-0 z-50 lg:hidden" 
         role="dialog" 
         aria-modal="true">
        <!-- Backdrop -->
        <div x-show="mobileDrawer" 
             x-transition:enter="transition-opacity ease-linear duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition-opacity ease-linear duration-200"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             @click="mobileDrawer = false"
             class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs"></div>

        <!-- Drawer Content -->
        <div x-show="mobileDrawer" 
             x-transition:enter="transition ease-in-out duration-250 transform"
             x-transition:enter-start="-translate-x-full"
             x-transition:enter-end="translate-x-0"
             x-transition:leave="transition ease-in-out duration-200 transform"
             x-transition:leave-start="translate-x-0"
             x-transition:leave-end="-translate-x-full"
             class="relative flex w-full max-w-xs flex-1 flex-col bg-[#123B70] pt-5 pb-4 shadow-xl h-full">
            
            <!-- Close Button & Logo -->
            <div class="flex items-center justify-between px-5 pb-4 border-b border-[#1E4D82]">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-[#2563EB] text-white flex items-center justify-center font-bold text-base shadow-sm">
                        R
                    </div>
                    <div>
                        <div class="font-bold text-white text-lg leading-tight">Rara.Net</div>
                        <div class="text-xs text-[#9DB5D5] font-medium">Mikro WiFi Billing</div>
                    </div>
                </div>
                <button type="button" @click="mobileDrawer = false" class="p-2 rounded-lg text-[#D4E2F5] hover:text-white hover:bg-[#1E4D82] transition-colors">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <!-- Mobile Navigation Links -->
            <nav class="mt-4 flex-1 px-3 space-y-1 overflow-y-auto">
                <a href="{{ route('dashboard') }}" 
                   @click="mobileDrawer = false"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-colors {{ request()->routeIs('dashboard') ? 'bg-white text-[#2563EB] font-semibold shadow-xs' : 'text-[#E5EDF8] hover:bg-[#1E4D82] hover:text-white' }}">
                    <svg class="w-5 h-5 {{ request()->routeIs('dashboard') ? 'text-[#2563EB]' : 'text-[#D4E2F5]' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                    </svg>
                    Dashboard
                </a>

                <div class="pt-4 pb-1 px-3 text-xs font-semibold text-[#9DB5D5] uppercase tracking-wider">Operasional</div>

                <a href="{{ route('customers.index') }}" 
                   @click="mobileDrawer = false"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-colors {{ request()->routeIs('customers.*') ? 'bg-white text-[#2563EB] font-semibold shadow-xs' : 'text-[#E5EDF8] hover:bg-[#1E4D82] hover:text-white' }}">
                    <svg class="w-5 h-5 {{ request()->routeIs('customers.*') ? 'text-[#2563EB]' : 'text-[#D4E2F5]' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                    </svg>
                    Pelanggan
                </a>

                <a href="{{ route('billings.index') }}" 
                   @click="mobileDrawer = false"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-colors {{ request()->routeIs('billings.*') ? 'bg-white text-[#2563EB] font-semibold shadow-xs' : 'text-[#E5EDF8] hover:bg-[#1E4D82] hover:text-white' }}">
                    <svg class="w-5 h-5 {{ request()->routeIs('billings.*') ? 'text-[#2563EB]' : 'text-[#D4E2F5]' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    Tagihan
                </a>

                <a href="{{ route('billing-calendar.index') }}" 
                   @click="mobileDrawer = false"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-colors {{ request()->routeIs('billing-calendar.*') ? 'bg-white text-[#2563EB] font-semibold shadow-xs' : 'text-[#E5EDF8] hover:bg-[#1E4D82] hover:text-white' }}">
                    <svg class="w-5 h-5 {{ request()->routeIs('billing-calendar.*') ? 'text-[#2563EB]' : 'text-[#D4E2F5]' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                    Kalender Tagihan
                </a>

                <a href="{{ route('payments.index') }}" 
                   @click="mobileDrawer = false"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-colors {{ request()->routeIs('payments.*') ? 'bg-white text-[#2563EB] font-semibold shadow-xs' : 'text-[#E5EDF8] hover:bg-[#1E4D82] hover:text-white' }}">
                    <svg class="w-5 h-5 {{ request()->routeIs('payments.*') ? 'text-[#2563EB]' : 'text-[#D4E2F5]' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    Pembayaran
                </a>

                <div class="pt-4 pb-1 px-3 text-xs font-semibold text-[#9DB5D5] uppercase tracking-wider">Master & Laporan</div>

                @can('packages.manage')
                <a href="{{ route('packages.index') }}" 
                   @click="mobileDrawer = false"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-colors {{ request()->routeIs('packages.*') ? 'bg-white text-[#2563EB] font-semibold shadow-xs' : 'text-[#E5EDF8] hover:bg-[#1E4D82] hover:text-white' }}">
                    <svg class="w-5 h-5 {{ request()->routeIs('packages.*') ? 'text-[#2563EB]' : 'text-[#D4E2F5]' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                    </svg>
                    Paket Internet
                </a>
                @endcan

                @can('regions.manage')
                <a href="{{ route('regions.index') }}" 
                   @click="mobileDrawer = false"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-colors {{ request()->routeIs('regions.*') ? 'bg-white text-[#2563EB] font-semibold shadow-xs' : 'text-[#E5EDF8] hover:bg-[#1E4D82] hover:text-white' }}">
                    <svg class="w-5 h-5 {{ request()->routeIs('regions.*') ? 'text-[#2563EB]' : 'text-[#D4E2F5]' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                    Wilayah
                </a>
                @endcan

                @can('users.manage')
                <a href="{{ route('users.index') }}" 
                   @click="mobileDrawer = false"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-colors {{ request()->routeIs('users.*') ? 'bg-white text-[#2563EB] font-semibold shadow-xs' : 'text-[#E5EDF8] hover:bg-[#1E4D82] hover:text-white' }}">
                    <svg class="w-5 h-5 {{ request()->routeIs('users.*') ? 'text-[#2563EB]' : 'text-[#D4E2F5]' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                    </svg>
                    Manajemen Akun
                </a>
                @endcan

                <a href="{{ route('reports.index') }}" 
                   @click="mobileDrawer = false"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-colors {{ request()->routeIs('reports.*') ? 'bg-white text-[#2563EB] font-semibold shadow-xs' : 'text-[#E5EDF8] hover:bg-[#1E4D82] hover:text-white' }}">
                    <svg class="w-5 h-5 {{ request()->routeIs('reports.*') ? 'text-[#2563EB]' : 'text-[#D4E2F5]' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                    </svg>
                    Rekap & Laporan
                </a>

                <div class="pt-4 pb-1 px-3 text-xs font-semibold text-[#9DB5D5] uppercase tracking-wider">Manajemen</div>

                <a href="{{ route('employees.index') }}" 
                   @click="mobileDrawer = false"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-colors {{ request()->routeIs('employees.*') ? 'bg-white text-[#2563EB] font-semibold shadow-xs' : 'text-[#E5EDF8] hover:bg-[#1E4D82] hover:text-white' }}">
                    <svg class="w-5 h-5 {{ request()->routeIs('employees.*') ? 'text-[#2563EB]' : 'text-[#D4E2F5]' }}" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                        <path d="M18 21a8 8 0 0 0-16 0" />
                        <circle cx="10" cy="8" r="5" />
                        <path d="M22 20c0-3.37-2-6.5-4-8a5 5 0 0 0-.45-8.3" />
                    </svg>
                    Karyawan
                </a>

                <a href="{{ route('inventories.index') }}" 
                   @click="mobileDrawer = false"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-colors {{ request()->routeIs('inventories.*') ? 'bg-white text-[#2563EB] font-semibold shadow-xs' : 'text-[#E5EDF8] hover:bg-[#1E4D82] hover:text-white' }}">
                    <svg class="w-5 h-5 {{ request()->routeIs('inventories.*') ? 'text-[#2563EB]' : 'text-[#D4E2F5]' }}" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                        <path d="M11 21.73a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73z" />
                        <path d="M12 22V12" />
                        <polyline points="3.29 7 12 12 20.71 7" />
                        <path d="m7.5 4.27 9 5.15" />
                    </svg>
                    Inventaris
                </a>
            </nav>

            <!-- Admin Profile Footbar -->
            <div class="px-4 pt-3 border-t border-[#1E4D82] flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 truncate">
                    <div class="w-8 h-8 rounded-full bg-[#2563EB] text-white font-semibold text-xs flex items-center justify-center shrink-0">
                        {{ strtoupper(substr(auth()->user()?->name ?? 'AD', 0, 2)) }}
                    </div>
                    <div class="text-xs truncate">
                        <div class="font-medium text-white truncate">{{ auth()->user()?->name ?? 'Pengguna' }}</div>
                        <div class="text-[#9DB5D5] font-medium">
                            {{ auth()->user()?->role?->label() ?? 'Staff' }}
                        </div>
                    </div>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" 
                            title="Keluar / Logout" 
                            class="p-2 text-[#D4E2F5] hover:text-white hover:bg-rose-500/20 rounded-lg transition-colors cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                        </svg>
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Desktop Shell Layout -->
    <div class="flex flex-1 min-h-screen">
        
        <!-- Desktop Sidebar (Collapsible) -->
        <aside class="hidden lg:flex flex-col border-r border-[#1E4D82] bg-[#123B70] transition-all duration-300 ease-in-out shrink-0 select-none z-20"
               :class="sidebarCollapsed ? 'w-20' : 'w-64'">
            
            <!-- Brand Header -->
            <div class="h-16 flex items-center px-4 border-b border-[#1E4D82] justify-between">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-3 overflow-hidden">
                    <div class="w-10 h-10 rounded-xl bg-[#2563EB] text-white flex items-center justify-center font-bold text-lg shadow-xs shrink-0">
                        R
                    </div>
                    <div x-show="!sidebarCollapsed" x-transition.opacity.duration.200ms class="truncate">
                        <div class="font-bold text-white text-lg leading-tight tracking-tight">Rara.Net</div>
                        <div class="text-[11px] text-[#9DB5D5] font-medium">WiFi Billing System</div>
                    </div>
                </a>

                <button type="button" 
                        @click="toggleSidebar()" 
                        class="p-1.5 rounded-lg text-[#D4E2F5] hover:text-white hover:bg-[#1E4D82] transition-colors"
                        :title="sidebarCollapsed ? 'Perluas Menu' : 'Perkecil Menu'">
                    <svg class="w-4 h-4 transition-transform duration-300" :class="sidebarCollapsed ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 19l-7-7 7-7m8 14l-7-7 7-7" />
                    </svg>
                </button>
            </div>

            <!-- Navigation Items -->
            <nav class="flex-1 px-3 py-4 space-y-1.5 overflow-y-auto">
                <a href="{{ route('dashboard') }}" 
                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all group relative {{ request()->routeIs('dashboard') ? 'bg-white text-[#2563EB] font-semibold shadow-xs' : 'text-[#E5EDF8] hover:bg-[#1E4D82] hover:text-white' }}">
                    <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('dashboard') ? 'text-[#2563EB]' : 'text-[#D4E2F5] group-hover:text-white' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                    </svg>
                    <span x-show="!sidebarCollapsed" x-transition.opacity.duration.150ms class="truncate">Dashboard</span>
                    <!-- Tooltip when collapsed -->
                    <span x-show="sidebarCollapsed" class="absolute left-full ml-3 px-2 py-1 bg-slate-900 text-white text-xs rounded-md shadow-md whitespace-nowrap opacity-0 group-hover:opacity-100 transition-opacity z-50 pointer-events-none">Dashboard</span>
                </a>

                <div x-show="!sidebarCollapsed" class="pt-4 pb-1 px-3 text-[11px] font-bold text-[#9DB5D5] uppercase tracking-wider">Operasional</div>

                <a href="{{ route('customers.index') }}" 
                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all group relative {{ request()->routeIs('customers.*') ? 'bg-white text-[#2563EB] font-semibold shadow-xs' : 'text-[#E5EDF8] hover:bg-[#1E4D82] hover:text-white' }}">
                    <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('customers.*') ? 'text-[#2563EB]' : 'text-[#D4E2F5] group-hover:text-white' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                    </svg>
                    <span x-show="!sidebarCollapsed" x-transition.opacity.duration.150ms class="truncate">Pelanggan</span>
                    <span x-show="sidebarCollapsed" class="absolute left-full ml-3 px-2 py-1 bg-slate-900 text-white text-xs rounded-md shadow-md whitespace-nowrap opacity-0 group-hover:opacity-100 transition-opacity z-50 pointer-events-none">Pelanggan</span>
                </a>

                <a href="{{ route('billings.index') }}" 
                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all group relative {{ request()->routeIs('billings.*') ? 'bg-white text-[#2563EB] font-semibold shadow-xs' : 'text-[#E5EDF8] hover:bg-[#1E4D82] hover:text-white' }}">
                    <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('billings.*') ? 'text-[#2563EB]' : 'text-[#D4E2F5] group-hover:text-white' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    <span x-show="!sidebarCollapsed" x-transition.opacity.duration.150ms class="truncate">Tagihan</span>
                    <span x-show="sidebarCollapsed" class="absolute left-full ml-3 px-2 py-1 bg-slate-900 text-white text-xs rounded-md shadow-md whitespace-nowrap opacity-0 group-hover:opacity-100 transition-opacity z-50 pointer-events-none">Tagihan</span>
                </a>

                <a href="{{ route('billing-calendar.index') }}" 
                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all group relative {{ request()->routeIs('billing-calendar.*') ? 'bg-white text-[#2563EB] font-semibold shadow-xs' : 'text-[#E5EDF8] hover:bg-[#1E4D82] hover:text-white' }}">
                    <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('billing-calendar.*') ? 'text-[#2563EB]' : 'text-[#D4E2F5] group-hover:text-white' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                    <span x-show="!sidebarCollapsed" x-transition.opacity.duration.150ms class="truncate">Kalender Tagihan</span>
                    <span x-show="sidebarCollapsed" class="absolute left-full ml-3 px-2 py-1 bg-slate-900 text-white text-xs rounded-md shadow-md whitespace-nowrap opacity-0 group-hover:opacity-100 transition-opacity z-50 pointer-events-none">Kalender Tagihan</span>
                </a>

                <a href="{{ route('payments.index') }}" 
                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all group relative {{ request()->routeIs('payments.*') ? 'bg-white text-[#2563EB] font-semibold shadow-xs' : 'text-[#E5EDF8] hover:bg-[#1E4D82] hover:text-white' }}">
                    <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('payments.*') ? 'text-[#2563EB]' : 'text-[#D4E2F5] group-hover:text-white' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span x-show="!sidebarCollapsed" x-transition.opacity.duration.150ms class="truncate">Pembayaran</span>
                    <span x-show="sidebarCollapsed" class="absolute left-full ml-3 px-2 py-1 bg-slate-900 text-white text-xs rounded-md shadow-md whitespace-nowrap opacity-0 group-hover:opacity-100 transition-opacity z-50 pointer-events-none">Pembayaran</span>
                </a>

                <div x-show="!sidebarCollapsed" class="pt-4 pb-1 px-3 text-[11px] font-bold text-[#9DB5D5] uppercase tracking-wider">Master & Laporan</div>

                @can('packages.manage')
                <a href="{{ route('packages.index') }}" 
                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all group relative {{ request()->routeIs('packages.*') ? 'bg-white text-[#2563EB] font-semibold shadow-xs' : 'text-[#E5EDF8] hover:bg-[#1E4D82] hover:text-white' }}">
                    <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('packages.*') ? 'text-[#2563EB]' : 'text-[#D4E2F5] group-hover:text-white' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                    </svg>
                    <span x-show="!sidebarCollapsed" x-transition.opacity.duration.150ms class="truncate">Paket Internet</span>
                    <span x-show="sidebarCollapsed" class="absolute left-full ml-3 px-2 py-1 bg-slate-900 text-white text-xs rounded-md shadow-md whitespace-nowrap opacity-0 group-hover:opacity-100 transition-opacity z-50 pointer-events-none">Paket Internet</span>
                </a>
                @endcan

                @can('regions.manage')
                <a href="{{ route('regions.index') }}" 
                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all group relative {{ request()->routeIs('regions.*') ? 'bg-white text-[#2563EB] font-semibold shadow-xs' : 'text-[#E5EDF8] hover:bg-[#1E4D82] hover:text-white' }}">
                    <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('regions.*') ? 'text-[#2563EB]' : 'text-[#D4E2F5] group-hover:text-white' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                    <span x-show="!sidebarCollapsed" x-transition.opacity.duration.150ms class="truncate">Wilayah</span>
                    <span x-show="sidebarCollapsed" class="absolute left-full ml-3 px-2 py-1 bg-slate-900 text-white text-xs rounded-md shadow-md whitespace-nowrap opacity-0 group-hover:opacity-100 transition-opacity z-50 pointer-events-none">Wilayah</span>
                </a>
                @endcan

                @can('users.manage')
                <a href="{{ route('users.index') }}" 
                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all group relative {{ request()->routeIs('users.*') ? 'bg-white text-[#2563EB] font-semibold shadow-xs' : 'text-[#E5EDF8] hover:bg-[#1E4D82] hover:text-white' }}">
                    <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('users.*') ? 'text-[#2563EB]' : 'text-[#D4E2F5] group-hover:text-white' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                    </svg>
                    <span x-show="!sidebarCollapsed" x-transition.opacity.duration.150ms class="truncate">Manajemen Akun</span>
                    <span x-show="sidebarCollapsed" class="absolute left-full ml-3 px-2 py-1 bg-slate-900 text-white text-xs rounded-md shadow-md whitespace-nowrap opacity-0 group-hover:opacity-100 transition-opacity z-50 pointer-events-none">Manajemen Akun</span>
                </a>
                @endcan

                <a href="{{ route('reports.index') }}" 
                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all group relative {{ request()->routeIs('reports.*') ? 'bg-white text-[#2563EB] font-semibold shadow-xs' : 'text-[#E5EDF8] hover:bg-[#1E4D82] hover:text-white' }}">
                    <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('reports.*') ? 'text-[#2563EB]' : 'text-[#D4E2F5] group-hover:text-white' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                    </svg>
                    <span x-show="!sidebarCollapsed" x-transition.opacity.duration.150ms class="truncate">Rekap & Laporan</span>
                    <span x-show="sidebarCollapsed" class="absolute left-full ml-3 px-2 py-1 bg-slate-900 text-white text-xs rounded-md shadow-md whitespace-nowrap opacity-0 group-hover:opacity-100 transition-opacity z-50 pointer-events-none">Rekap & Laporan</span>
                </a>

                <div x-show="!sidebarCollapsed" class="pt-4 pb-1 px-3 text-[11px] font-bold text-[#9DB5D5] uppercase tracking-wider">Manajemen</div>

                <a href="{{ route('employees.index') }}" 
                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all group relative {{ request()->routeIs('employees.*') ? 'bg-white text-[#2563EB] font-semibold shadow-xs' : 'text-[#E5EDF8] hover:bg-[#1E4D82] hover:text-white' }}">
                    <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('employees.*') ? 'text-[#2563EB]' : 'text-[#D4E2F5] group-hover:text-white' }}" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                        <path d="M18 21a8 8 0 0 0-16 0" />
                        <circle cx="10" cy="8" r="5" />
                        <path d="M22 20c0-3.37-2-6.5-4-8a5 5 0 0 0-.45-8.3" />
                    </svg>
                    <span x-show="!sidebarCollapsed" x-transition.opacity.duration.150ms class="truncate">Karyawan</span>
                    <span x-show="sidebarCollapsed" class="absolute left-full ml-3 px-2 py-1 bg-slate-900 text-white text-xs rounded-md shadow-md whitespace-nowrap opacity-0 group-hover:opacity-100 transition-opacity z-50 pointer-events-none">Karyawan</span>
                </a>

                <a href="{{ route('inventories.index') }}" 
                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all group relative {{ request()->routeIs('inventories.*') ? 'bg-white text-[#2563EB] font-semibold shadow-xs' : 'text-[#E5EDF8] hover:bg-[#1E4D82] hover:text-white' }}">
                    <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('inventories.*') ? 'text-[#2563EB]' : 'text-[#D4E2F5] group-hover:text-white' }}" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                        <path d="M11 21.73a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73z" />
                        <path d="M12 22V12" />
                        <polyline points="3.29 7 12 12 20.71 7" />
                        <path d="m7.5 4.27 9 5.15" />
                    </svg>
                    <span x-show="!sidebarCollapsed" x-transition.opacity.duration.150ms class="truncate">Inventaris</span>
                    <span x-show="sidebarCollapsed" class="absolute left-full ml-3 px-2 py-1 bg-slate-900 text-white text-xs rounded-md shadow-md whitespace-nowrap opacity-0 group-hover:opacity-100 transition-opacity z-50 pointer-events-none">Inventaris</span>
                </a>
            </nav>

            <!-- Bottom User Bar -->
            <div class="p-3 border-t border-[#1E4D82]">
                <div class="flex items-center justify-between px-2 py-1.5 rounded-xl bg-[#1E4D82]/60">
                    <div class="flex items-center gap-3 truncate">
                        <div class="w-8 h-8 rounded-lg bg-[#2563EB] text-white font-semibold text-xs flex items-center justify-center shrink-0">
                            {{ strtoupper(substr(auth()->user()?->name ?? 'AD', 0, 2)) }}
                        </div>
                        <div x-show="!sidebarCollapsed" class="text-xs truncate">
                            <div class="font-medium text-white truncate">{{ auth()->user()?->name ?? 'Pengguna' }}</div>
                            <div class="text-[11px] text-[#9DB5D5] font-medium">
                                {{ auth()->user()?->role?->label() ?? 'Staff' }}
                            </div>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('logout') }}" x-show="!sidebarCollapsed">
                        @csrf
                        <button type="submit" 
                                title="Keluar / Logout" 
                                class="p-1.5 text-[#D4E2F5] hover:text-white hover:bg-rose-500/20 rounded-lg transition-colors cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                            </svg>
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <!-- Main Wrapper -->
        <div class="flex-1 flex flex-col min-w-0 overflow-hidden">
            
            <!-- Mobile Header Topbar -->
            <header class="h-16 bg-white border-b border-slate-200/80 px-4 flex items-center justify-between lg:hidden sticky top-0 z-30">
                <div class="flex items-center gap-3">
                    <button type="button" 
                            @click="mobileDrawer = true" 
                            class="p-2 -ml-1 text-slate-600 hover:text-slate-900 hover:bg-slate-100 rounded-xl transition-colors"
                            aria-label="Buka Menu">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                    <div class="flex items-center gap-2">
                        <div class="w-7 h-7 rounded-lg bg-blue-600 text-white flex items-center justify-center font-bold text-xs">
                            R
                        </div>
                        <span class="font-bold text-slate-900 text-base">Rara.Net</span>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <a href="{{ route('customers.create') }}" 
                       class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-lg transition-colors shadow-xs">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                        </svg>
                        <span>Pelanggan</span>
                    </a>
                </div>
            </header>

            <!-- Main Content Area -->
            <main class="flex-1 overflow-y-auto pb-20 lg:pb-10">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
                    {{ $slot }}
                </div>
            </main>

            <!-- Mobile Bottom Bar (Sticky Quick Action Navigation) -->
            <nav class="lg:hidden fixed bottom-0 inset-x-0 bg-white/95 backdrop-blur-md border-t border-slate-200/80 px-2 py-1.5 z-40 flex items-center justify-around">
                <a href="{{ route('dashboard') }}" 
                   class="flex flex-col items-center py-1 px-3 rounded-lg text-[10px] font-medium transition-colors {{ request()->routeIs('dashboard') ? 'text-blue-600 font-bold' : 'text-slate-500 hover:text-slate-800' }}">
                    <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                    </svg>
                    <span>Dashboard</span>
                </a>

                <a href="{{ route('customers.index') }}" 
                   class="flex flex-col items-center py-1 px-3 rounded-lg text-[10px] font-medium transition-colors {{ request()->routeIs('customers.*') ? 'text-blue-600 font-bold' : 'text-slate-500 hover:text-slate-800' }}">
                    <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                    </svg>
                    <span>Pelanggan</span>
                </a>

                <a href="{{ route('billings.index', ['status' => 'UNPAID']) }}" 
                   class="flex flex-col items-center py-1 px-3 rounded-lg text-[10px] font-medium transition-colors {{ request()->routeIs('billings.*') ? 'text-blue-600 font-bold' : 'text-slate-500 hover:text-slate-800' }}">
                    <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    <span>Tagihan</span>
                </a>

                <a href="{{ route('payments.index') }}" 
                   class="flex flex-col items-center py-1 px-3 rounded-lg text-[10px] font-medium transition-colors {{ request()->routeIs('payments.*') ? 'text-blue-600 font-bold' : 'text-slate-500 hover:text-slate-800' }}">
                    <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span>Bayar</span>
                </a>
            </nav>
        </div>
    </div>
</body>
</html>
