@php
    $initialRole = old('login_role', $defaultRole ?? 'admin_tenant');
    if (! in_array($initialRole, ['admin_tenant', 'super_admin'], true)) {
        $initialRole = 'admin_tenant';
    }
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Masuk Pengelola - {{ config('app.name', 'SimPel Digital') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/simpel-logo-transparent.png') }}" />

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="font-sans antialiased bg-white text-slate-900 selection:bg-[#556AF7]/20 selection:text-[#4356E8]">
    <div
        x-data="{
            role: @js($initialRole),
            showPassword: false,
            submitting: false,
            roles: {
                admin_tenant: {
                    label: 'Admin Bank',
                    action: @js(route('login.admin-bank.store')),
                    url: @js(route('login.admin-bank')),
                    heroTitle: 'Kelola tabungan sekolah lebih praktis',
                    heroSubtitle: 'Catat setoran, penarikan, data siswa, dan laporan bank sekolah dalam satu dashboard yang aman.',
                    subtitle: 'Silakan masuk ke akun Admin Bank Anda',
                    emailPlaceholder: 'Email Admin Bank (contoh: admin@sekolah.sch.id)',
                    buttonText: 'Masuk sebagai Admin Bank',
                    helperNote: 'Lupa password? Hubungi Super Admin'
                },
                super_admin: {
                    label: 'Super Admin',
                    action: @js(route('login.super-admin.store')),
                    url: @js(route('login.super-admin')),
                    heroTitle: 'Kendalikan ekosistem SimPel terpadu',
                    heroSubtitle: 'Kelola sekolah tenant, akun admin bank, tema aplikasi siswa, dan audit trail lintas platform.',
                    subtitle: 'Silakan masuk ke akun Super Admin Anda',
                    emailPlaceholder: 'Email Super Admin (contoh: superadmin@simpel.sch.id)',
                    buttonText: 'Masuk sebagai Super Admin',
                    helperNote: 'Akses terbatas pengelola utama'
                }
            },
            selectRole(nextRole) {
                this.role = nextRole;
                if (window.history && window.history.replaceState) {
                    window.history.replaceState(null, '', this.roles[nextRole].url);
                }
            }
        }"
        class="relative min-h-screen overflow-hidden flex items-center justify-center px-4 py-6 sm:px-6 lg:px-10"
    >
        <!-- Ambient glow matching reference -->
        <div aria-hidden="true" class="pointer-events-none fixed -top-28 -right-24 h-80 w-80 rounded-full bg-[#8090FF]/25 blur-3xl"></div>
        <div aria-hidden="true" class="pointer-events-none fixed -bottom-32 -left-24 h-72 w-72 rounded-full bg-[#556AF7]/10 blur-3xl"></div>

        <main class="relative z-10 w-full max-w-[1040px] grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-center">
            <!-- Left Hero Card -->
            <section
                aria-label="Informasi Platform SimPel"
                class="order-2 lg:order-1 lg:col-span-6 relative rounded-[32px] overflow-hidden shadow-[0_24px_60px_-15px_rgba(84,107,249,0.45)] flex flex-col justify-between"
                style="background: linear-gradient(180deg, #546BF9 0%, #546BF7 65%, #536AF4 100%);"
            >
                <div class="relative z-10 px-8 pt-8 sm:px-10 sm:pt-10">
                    <h2
                        x-text="roles[role].heroTitle"
                        class="text-[26px] sm:text-[32px] font-extrabold leading-[1.18] tracking-tight text-white max-w-[330px]"
                    ></h2>
                    <p
                        x-text="roles[role].heroSubtitle"
                        class="mt-3 text-sm sm:text-[15px] leading-relaxed text-white/85 max-w-[350px]"
                    ></p>
                </div>

                <!-- 3D Clay Illustration: full unclipped framing -->
                <div class="relative mt-2 px-3 pb-3 select-none pointer-events-none">
                    <div aria-hidden="true" class="absolute inset-x-0 top-0 h-4 bg-gradient-to-b from-[#546BF9] to-transparent z-10"></div>
                    <img
                        src="{{ asset('images/login-hero-3d.jpg') }}"
                        alt="Ilustrasi Administrator Dashboard SimPel"
                        class="w-full h-auto object-contain mx-auto block"
                    />
                    <div aria-hidden="true" class="absolute inset-x-0 bottom-0 h-5 bg-gradient-to-t from-[#536AF4] to-transparent z-10"></div>
                </div>
            </section>

            <!-- Right Login Form -->
            <section class="order-1 lg:order-2 lg:col-span-6 w-full max-w-[420px] mx-auto py-2 sm:py-4">
                <!-- Brand Header -->
                <div class="flex items-center justify-center gap-3.5">
                    <img
                        src="{{ asset('images/simpel-logo-transparent.png') }}"
                        alt="Logo SimPel"
                        class="h-14 w-14 shrink-0 object-contain"
                    />
                    <div class="text-left leading-tight">
                        <span class="block text-xl font-extrabold tracking-tight text-[#4A5FF5]">SimPel</span>
                        <span class="block text-[11px] font-medium text-slate-400">Simpanan Pelajar Digital</span>
                    </div>
                </div>

                <!-- Heading -->
                <div class="mt-5 text-center">
                    <h1 class="text-[28px] sm:text-[32px] font-extrabold tracking-tight text-slate-900 leading-tight">
                        Selamat Datang
                    </h1>
                    <p x-text="roles[role].subtitle" class="mt-1.5 text-sm text-slate-400 font-medium"></p>
                </div>

                <x-auth-session-status class="mt-5 rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-700" :status="session('status')" />

                @if ($errors->any())
                    <div role="alert" class="mt-5 rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-xs sm:text-sm text-rose-700">
                        <ul class="space-y-1">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form
                    method="POST"
                    :action="roles[role].action"
                    @submit="submitting = true"
                    class="mt-7 space-y-4"
                >
                    @csrf
                    <input type="hidden" name="login_role" :value="role" />

                    <!-- Email -->
                    <div>
                        <label for="email" class="sr-only">Email</label>
                        <input
                            id="email"
                            type="email"
                            name="email"
                            value="{{ old('email') }}"
                            required
                            autofocus
                            autocomplete="username"
                            :placeholder="roles[role].emailPlaceholder"
                            class="w-full rounded-xl bg-[#F4F5F7] border border-transparent px-4 py-3.5 text-sm text-slate-900 placeholder-slate-400 focus:bg-white focus:border-[#556AF7] focus:ring-4 focus:ring-[#556AF7]/10 transition outline-none"
                        />
                    </div>

                    <!-- Password -->
                    <div class="relative">
                        <label for="password" class="sr-only">Password</label>
                        <input
                            id="password"
                            :type="showPassword ? 'text' : 'password'"
                            name="password"
                            required
                            autocomplete="current-password"
                            placeholder="Password"
                            class="w-full rounded-xl bg-[#F4F5F7] border border-transparent px-4 py-3.5 pr-12 text-sm text-slate-900 placeholder-slate-400 focus:bg-white focus:border-[#556AF7] focus:ring-4 focus:ring-[#556AF7]/10 transition outline-none"
                        />
                        <button
                            type="button"
                            @click="showPassword = !showPassword"
                            :aria-label="showPassword ? 'Sembunyikan password' : 'Tampilkan password'"
                            class="absolute inset-y-0 right-0 flex items-center pr-4 text-slate-400 hover:text-slate-600 transition"
                        >
                            <svg x-show="!showPassword" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                            </svg>
                            <svg x-show="showPassword" x-cloak xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                            </svg>
                        </button>
                    </div>

                    <!-- Remember & Helper -->
                    <div class="flex items-center justify-between gap-2 pt-0.5 text-xs">
                        <label for="remember_me" class="inline-flex items-center gap-2 text-slate-500 cursor-pointer select-none">
                            <input
                                id="remember_me"
                                type="checkbox"
                                name="remember"
                                {{ old('remember') ? 'checked' : '' }}
                                class="h-4 w-4 rounded border-slate-300 text-[#556AF7] focus:ring-[#556AF7]"
                            />
                            <span>Ingat saya</span>
                        </label>
                        <span x-text="roles[role].helperNote" class="text-slate-400 text-right"></span>
                    </div>

                    <!-- Submit Button -->
                    <button
                        type="submit"
                        :disabled="submitting"
                        class="w-full rounded-xl bg-[#556AF7] hover:bg-[#4458E6] active:scale-[0.99] disabled:opacity-65 disabled:cursor-wait py-3.5 px-5 text-sm font-semibold text-white shadow-[0_12px_24px_-8px_rgba(85,106,247,0.55)] transition flex items-center justify-center gap-2"
                    >
                        <svg x-show="submitting" x-cloak class="h-4 w-4 animate-spin text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                        </svg>
                        <span x-text="submitting ? 'Memproses...' : roles[role].buttonText"></span>
                    </button>
                </form>

                <!-- Divider -->
                <div class="my-6 flex items-center gap-3">
                    <div class="h-px flex-1 bg-slate-200"></div>
                    <span class="text-xs font-medium text-slate-400">atau pilih peran masuk</span>
                    <div class="h-px flex-1 bg-slate-200"></div>
                </div>

                <!-- 2 Role Switcher Buttons matching bottom dual buttons in reference -->
                <div class="grid grid-cols-2 gap-3.5" role="tablist" aria-label="Pilih peran login">
                    <button
                        type="button"
                        role="tab"
                        :aria-selected="role === 'admin_tenant'"
                        @click="selectRole('admin_tenant')"
                        :class="role === 'admin_tenant'
                            ? 'border-[#556AF7] bg-[#556AF7]/[0.06] text-[#4356E8] ring-2 ring-[#556AF7]/15 shadow-sm'
                            : 'border-slate-200 bg-white text-slate-600 hover:border-slate-300 hover:bg-slate-50'"
                        class="flex items-center justify-center gap-2.5 rounded-xl border px-4 py-3 text-sm font-semibold transition"
                    >
                        <span
                            :class="role === 'admin_tenant' ? 'bg-emerald-500 text-white' : 'bg-emerald-50 text-emerald-600'"
                            class="inline-flex h-6 w-6 items-center justify-center rounded-full transition"
                        >
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="h-3.5 w-3.5" aria-hidden="true">
                                <path d="M11.584 2.376a.75.75 0 0 1 .832 0l9 6a.75.75 0 1 1-.832 1.248L12 3.901 3.416 9.624a.75.75 0 0 1-.832-1.248l9-6Z" />
                                <path fill-rule="evenodd" d="M20.25 10.332v9.918H21a.75.75 0 0 1 0 1.5H3a.75.75 0 0 1 0-1.5h.75v-9.918a.75.75 0 0 1 .634-.74A49.109 49.109 0 0 1 12 9c2.59 0 5.134.202 7.616.592a.75.75 0 0 1 .634.74Zm-7.5 2.418a.75.75 0 0 0-1.5 0v6.75a.75.75 0 0 0 1.5 0v-6.75Zm3-.75a.75.75 0 0 1 .75.75v6.75a.75.75 0 0 1-1.5 0v-6.75a.75.75 0 0 1 .75-.75ZM9 12.75a.75.75 0 0 0-1.5 0v6.75a.75.75 0 0 0 1.5 0v-6.75Z" clip-rule="evenodd" />
                            </svg>
                        </span>
                        <span>Admin Bank</span>
                    </button>

                    <button
                        type="button"
                        role="tab"
                        :aria-selected="role === 'super_admin'"
                        @click="selectRole('super_admin')"
                        :class="role === 'super_admin'
                            ? 'border-[#556AF7] bg-[#556AF7]/[0.06] text-[#4356E8] ring-2 ring-[#556AF7]/15 shadow-sm'
                            : 'border-slate-200 bg-white text-slate-600 hover:border-slate-300 hover:bg-slate-50'"
                        class="flex items-center justify-center gap-2.5 rounded-xl border px-4 py-3 text-sm font-semibold transition"
                    >
                        <span
                            :class="role === 'super_admin' ? 'bg-[#556AF7] text-white' : 'bg-[#556AF7]/10 text-[#556AF7]'"
                            class="inline-flex h-6 w-6 items-center justify-center rounded-full transition"
                        >
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="h-3.5 w-3.5" aria-hidden="true">
                                <path fill-rule="evenodd" d="M12.516 2.17a.75.75 0 0 0-1.032 0 11.209 11.209 0 0 1-7.877 3.08.75.75 0 0 0-.722.515A12.74 12.74 0 0 0 2.25 9.75c0 5.942 4.064 10.933 9.563 12.348a.749.749 0 0 0 .374 0c5.499-1.415 9.563-6.406 9.563-12.348 0-1.39-.223-2.73-.635-3.985a.75.75 0 0 0-.722-.516l-.143.001c-2.996 0-5.717-1.17-7.734-3.08Zm3.094 8.016a.75.75 0 1 0-1.22-.872l-3.236 4.53L9.53 12.22a.75.75 0 0 0-1.06 1.06l2.25 2.25a.75.75 0 0 0 1.14-.094l3.75-5.25Z" clip-rule="evenodd" />
                            </svg>
                        </span>
                        <span>Super Admin</span>
                    </button>
                </div>

                <p class="mt-6 text-center text-xs text-slate-400">
                    Siswa? Login melalui aplikasi mobile Android SimPel.
                </p>
            </section>
        </main>
    </div>
</body>
</html>
