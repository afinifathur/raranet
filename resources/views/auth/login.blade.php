<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Masuk · {{ config('app.name', 'Rara.Net') }}</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full text-slate-800 antialiased font-sans flex flex-col justify-center py-12 sm:px-6 lg:px-8 bg-slate-50/50"
      x-data="{
          email: '{{ old('email', '') }}',
          password: '',
          showPassword: false
          @if (app()->environment(['local', 'development']))
          , fillAccount(email, role) {
              this.email = email;
              this.password = 'password123';
          }
          @endif
      }">

    <!-- Top decorative accent -->
    <div class="sm:mx-auto sm:w-full sm:max-w-md px-4">
        <!-- Logo & Header -->
        <div class="text-center">
            <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-blue-600 text-white font-bold text-2xl shadow-md shadow-blue-500/20 mb-4 ring-4 ring-blue-50">
                R
            </div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">
                Rara.Net
            </h1>
            <p class="mt-1 text-sm text-slate-500">
                Sistem Manajemen Billing & Pelanggan Mikro WiFi
            </p>
        </div>
    </div>

    <div class="mt-8 sm:mx-auto sm:w-full sm:max-w-md px-4">
        <div class="bg-white py-8 px-5 sm:px-10 shadow-sm sm:shadow-md sm:shadow-slate-200/50 border border-slate-200/80 rounded-2xl">
            
            <!-- Session Status or Flash Alert -->
            @if (session('status'))
                <div class="mb-5 rounded-xl bg-blue-50 border border-blue-200 p-3.5 text-sm text-blue-700 font-medium flex items-center gap-2">
                    <svg class="w-5 h-5 text-blue-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span>{{ session('status') }}</span>
                </div>
            @endif

            <!-- Error Summary Alert -->
            @if ($errors->any())
                <div class="mb-5 rounded-xl bg-red-50 border border-red-200 p-3.5 text-sm text-red-700">
                    <div class="flex items-center gap-2 font-semibold mb-1">
                        <svg class="w-5 h-5 text-red-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                        <span>Gagal Masuk</span>
                    </div>
                    <p class="text-xs text-red-600">
                        {{ $errors->first() }}
                    </p>
                </div>
            @endif

            <!-- Login Form -->
            <form method="POST" action="{{ route('login') }}" class="space-y-5">
                @csrf

                <!-- Email Input -->
                <div>
                    <label for="email" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                        Alamat Email
                    </label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 12a4 4 0 10-8 0 4 4 0 008 0zm0 0v1.5a2.5 2.5 0 005 0V12a9 9 0 10-9 9m4.5-1.206a8.959 8.959 0 01-4.5 1.207" />
                            </svg>
                        </div>
                        <input id="email" 
                               name="email" 
                               type="email" 
                               autocomplete="email" 
                               required 
                               autofocus
                               x-model="email"
                               placeholder="nama@rara.net"
                               class="block w-full pl-10 pr-3 py-2.5 text-sm rounded-xl border {{ $errors->has('email') ? 'border-red-300 focus:ring-red-500 focus:border-red-500' : 'border-slate-300 focus:ring-blue-500 focus:border-blue-500' }} shadow-xs placeholder:text-slate-400 focus:outline-none focus:ring-2 transition-all text-slate-900 bg-white">
                    </div>
                </div>

                <!-- Password Input -->
                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="password" class="block text-xs font-semibold uppercase tracking-wider text-slate-700">
                            Kata Sandi
                        </label>
                    </div>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                            </svg>
                        </div>
                        <input id="password" 
                               name="password" 
                               :type="showPassword ? 'text' : 'password'" 
                               autocomplete="current-password" 
                               required 
                               x-model="password"
                               placeholder="••••••••"
                               class="block w-full pl-10 pr-10 py-2.5 text-sm rounded-xl border {{ $errors->has('password') ? 'border-red-300 focus:ring-red-500 focus:border-red-500' : 'border-slate-300 focus:ring-blue-500 focus:border-blue-500' }} shadow-xs placeholder:text-slate-400 focus:outline-none focus:ring-2 transition-all text-slate-900 bg-white">
                        
                        <button type="button" 
                                @click="showPassword = !showPassword"
                                class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600 focus:outline-none"
                                :title="showPassword ? 'Sembunyikan sandi' : 'Lihat sandi'"
                                tabindex="-1">
                            <svg x-show="!showPassword" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                            </svg>
                            <svg x-show="showPassword" x-cloak class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18" />
                            </svg>
                        </button>
                    </div>
                </div>

                <!-- Remember Me -->
                <div class="flex items-center justify-between">
                    <label class="flex items-center gap-2 cursor-pointer select-none">
                        <input id="remember" 
                               name="remember" 
                               type="checkbox" 
                               class="w-4 h-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500 transition-colors">
                        <span class="text-xs text-slate-600 font-medium">Ingat Saya</span>
                    </label>
                </div>

                <!-- Submit Button -->
                <div>
                    <button type="submit" 
                            class="w-full flex justify-center items-center gap-2 py-2.5 px-4 border border-transparent rounded-xl shadow-xs text-sm font-semibold text-white bg-blue-600 hover:bg-blue-700 active:bg-blue-800 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition-all cursor-pointer">
                        <span>Masuk ke Sistem</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                        </svg>
                    </button>
                </div>
            </form>

            @if (app()->environment(['local', 'development']))
            <!-- Quick Testing & Development Credential Box -->
            <div class="mt-6 pt-5 border-t border-slate-100">
                <div class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider mb-2 text-center">
                    Akun Pengembangan (Dev Accounts)
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <button type="button" 
                            @click="fillAccount('sohib@rara.net', 'OWNER')"
                            class="p-2 rounded-xl bg-slate-50 hover:bg-blue-50 hover:border-blue-200 border border-slate-200/80 text-left transition-all group cursor-pointer">
                        <div class="flex items-center justify-between mb-0.5">
                            <span class="text-xs font-semibold text-slate-800 group-hover:text-blue-700">Owner</span>
                            <span class="text-[10px] bg-blue-100 text-blue-700 font-bold px-1.5 py-0.2 rounded">Sohib</span>
                        </div>
                        <div class="text-[11px] text-slate-500 font-mono truncate">sohib@rara.net</div>
                    </button>

                    <button type="button" 
                            @click="fillAccount('admin@rara.net', 'ADMIN')"
                            class="p-2 rounded-xl bg-slate-50 hover:bg-blue-50 hover:border-blue-200 border border-slate-200/80 text-left transition-all group cursor-pointer">
                        <div class="flex items-center justify-between mb-0.5">
                            <span class="text-xs font-semibold text-slate-800 group-hover:text-blue-700">Admin</span>
                            <span class="text-[10px] bg-emerald-100 text-emerald-700 font-bold px-1.5 py-0.2 rounded">Staff</span>
                        </div>
                        <div class="text-[11px] text-slate-500 font-mono truncate">admin@rara.net</div>
                    </button>
                </div>
                <div class="mt-2 text-center text-[11px] text-slate-400">
                    Password dev: <code class="font-mono text-slate-600 bg-slate-100 px-1 py-0.5 rounded">password123</code>
                </div>
            </div>
            @endif

        </div>

        <!-- Footer Notice -->
        <p class="mt-6 text-center text-xs text-slate-400">
            &copy; {{ date('Y') }} Rara.Net · Sistem Billing WiFi Komunitas
        </p>
    </div>

</body>
</html>
