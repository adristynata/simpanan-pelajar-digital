<nav x-data="{ open: false }" class="bg-white dark:bg-gray-800 border-b border-slate-200 dark:border-gray-700">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex">
                <div class="shrink-0 flex items-center">
                    <a href="{{ route('dashboard') }}" class="group flex items-center gap-2.5">
                        <span class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-indigo-50 dark:bg-slate-700/80 p-1 ring-1 ring-indigo-100 dark:ring-slate-600 group-hover:scale-105 transition">
                            <img src="{{ asset('images/simpel-logo.png') }}" alt="Logo SimPel" class="h-full w-full object-contain" />
                        </span>
                        <span class="font-extrabold tracking-tight text-slate-900 dark:text-white text-lg">SimPel</span>
                    </a>
                </div>

                <div class="hidden space-x-6 sm:-my-px sm:ms-10 sm:flex">
                    <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard') || request()->routeIs('super-admin.dashboard')">
                        Dashboard
                    </x-nav-link>

                    @if(Auth::user()->isSuperAdmin())
                        <x-nav-link :href="route('super-admin.tenants.index')" :active="request()->routeIs('super-admin.tenants.*')">
                            Sekolah
                        </x-nav-link>
                        <x-nav-link :href="route('super-admin.audit-logs.index')" :active="request()->routeIs('super-admin.audit-logs.*')">
                            Audit Trail
                        </x-nav-link>
                        <x-nav-link :href="route('super-admin.themes.index')" :active="request()->routeIs('super-admin.themes.*')">
                            Tema
                        </x-nav-link>
                    @endif

                    @if(Auth::user()->isAdminTenant())
                        <x-nav-link :href="route('tenant.students.index')" :active="request()->routeIs('tenant.students.*')">
                            Siswa
                        </x-nav-link>
                        <x-nav-link :href="route('tenant.classes.index')" :active="request()->routeIs('tenant.classes.*')">
                            Kelas
                        </x-nav-link>
                        <x-nav-link :href="route('tenant.transactions.index')" :active="request()->routeIs('tenant.transactions.*')">
                            Transaksi
                        </x-nav-link>
                    @endif
                </div>
            </div>

            <div class="hidden sm:flex sm:items-center sm:ms-6 gap-3">
                @if(Auth::user()->isSuperAdmin())
                    <button
                        type="button"
                        x-data
                        @click="document.documentElement.classList.toggle('dark'); localStorage.setItem('simpel-theme', document.documentElement.classList.contains('dark') ? 'dark' : 'light')"
                        class="p-2 rounded-lg text-slate-500 hover:text-slate-700 hover:bg-slate-100 dark:text-gray-400 dark:hover:text-gray-200 dark:hover:bg-gray-700 transition"
                        aria-label="Ganti mode terang/gelap"
                    >
                        <svg class="h-5 w-5 dark:hidden" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 256 256" fill="currentColor">
                            <path d="M233.54,142.23a8,8,0,0,0-8-2,88.08,88.08,0,0,1-109.8-109.8,8,8,0,0,0-10-10,104.84,104.84,0,0,0-52.91,37A104,104,0,0,0,136,224a103.09,103.09,0,0,0,62.52-20.88,104.84,104.84,0,0,0,37-52.91A8,8,0,0,0,233.54,142.23ZM188.9,190.34A88,88,0,0,1,65.66,67.11a89,89,0,0,1,31.4-26A106,106,0,0,0,96,56,104.11,104.11,0,0,0,200,160a106,106,0,0,0,14.92-1.06A89,89,0,0,1,188.9,190.34Z"></path>
                        </svg>
                        <svg class="h-5 w-5 hidden dark:block" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 256 256" fill="currentColor">
                            <path d="M235.54,150.21a104.84,104.84,0,0,1-37,52.91A104,104,0,0,1,32,120,103.09,103.09,0,0,1,52.88,57.48a104.84,104.84,0,0,1,52.91-37,8,8,0,0,1,10,10,88.08,88.08,0,0,0,109.8,109.8,8,8,0,0,1,10,10Z"></path>
                        </svg>
                    </button>
                @endif

                <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-700 dark:bg-gray-700 dark:text-gray-200">
                    {{ Auth::user()->role?->label() }}
                    @if(Auth::user()->tenant)
                        • {{ Auth::user()->tenant->school_code }}
                    @endif
                </span>
                <x-dropdown align="right" width="48" :content-classes="'py-1 bg-white dark:bg-gray-800'">
                    <x-slot name="trigger">
                        <button class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-slate-600 dark:text-gray-300 bg-white dark:bg-gray-800 hover:text-slate-900 dark:hover:text-gray-100 focus:outline-none transition">
                            <div>{{ Auth::user()->name }}</div>
                            <div class="ms-1">
                                <svg class="fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                </svg>
                            </div>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <x-dropdown-link :href="route('profile.edit')">
                            {{ __('Profile') }}
                        </x-dropdown-link>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <x-dropdown-link :href="route('logout')" onclick="event.preventDefault(); this.closest('form').submit();">
                                {{ __('Log Out') }}
                            </x-dropdown-link>
                        </form>
                    </x-slot>
                </x-dropdown>
            </div>

            <div class="-me-2 flex items-center sm:hidden">
                <button @click="open = ! open" class="inline-flex items-center justify-center p-2 rounded-md text-gray-400 dark:text-gray-300 hover:text-gray-500 hover:bg-gray-100 dark:hover:text-gray-200 dark:hover:bg-gray-700 focus:outline-none transition">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <div :class="{'block': open, 'hidden': ! open}" class="hidden sm:hidden">
        <div class="pt-2 pb-3 space-y-1">
            <x-responsive-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                Dashboard
            </x-responsive-nav-link>
            @if(Auth::user()->isSuperAdmin())
                <x-responsive-nav-link :href="route('super-admin.tenants.index')">Sekolah Tenant</x-responsive-nav-link>
                <x-responsive-nav-link :href="route('super-admin.audit-logs.index')">Audit Trail</x-responsive-nav-link>
                <x-responsive-nav-link :href="route('super-admin.themes.index')">Tema</x-responsive-nav-link>
            @endif
            @if(Auth::user()->isAdminTenant())
                <x-responsive-nav-link :href="route('tenant.students.index')" :active="request()->routeIs('tenant.students.*')">Siswa</x-responsive-nav-link>
                <x-responsive-nav-link :href="route('tenant.classes.index')" :active="request()->routeIs('tenant.classes.*')">Kelas</x-responsive-nav-link>
                <x-responsive-nav-link :href="route('tenant.transactions.index')" :active="request()->routeIs('tenant.transactions.*')">Transaksi</x-responsive-nav-link>
            @endif
        </div>
        <div class="pt-4 pb-1 border-t border-gray-200 dark:border-gray-700">
            <div class="px-4">
                <div class="font-medium text-base text-gray-800 dark:text-gray-100">{{ Auth::user()->name }}</div>
                <div class="font-medium text-sm text-gray-500 dark:text-gray-400">{{ Auth::user()->email }}</div>
            </div>
            <div class="mt-3 space-y-1">
                <x-responsive-nav-link :href="route('profile.edit')">{{ __('Profile') }}</x-responsive-nav-link>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <x-responsive-nav-link :href="route('logout')" onclick="event.preventDefault(); this.closest('form').submit();">
                        {{ __('Log Out') }}
                    </x-responsive-nav-link>
                </form>
            </div>
        </div>
    </div>
</nav>