<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="font-bold text-xl text-slate-900 dark:text-gray-100 leading-tight">Manajemen Tema</h2>
                <p class="text-xs text-slate-500 dark:text-gray-400 mt-0.5">Tema &amp; asset tampilan aplikasi mobile yang bisa dipilih admin bank</p>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @if (session('status'))
                <div class="mb-5 px-4 py-3 rounded-lg bg-emerald-50 dark:bg-emerald-900/40 border border-emerald-200 dark:border-emerald-800 text-sm text-emerald-700 dark:text-emerald-300">
                    {{ session('status') }}
                </div>
            @endif

            <div
                data-vue-component="ThemeManager"
                data-vue-props="{{ json_encode([
                    'themes' => $themes->map(fn ($t) => [
                        'id' => $t->id,
                        'name' => $t->name,
                        'slug' => $t->slug,
                        'description' => $t->description,
                        'image_url' => $t->imageUrl(),
                        'config' => $t->config,
                        'is_active' => (bool) $t->is_active,
                        'is_default' => (bool) $t->is_default,
                    ])->values(),
                    'routes' => [
                        'index' => route('super-admin.themes.index'),
                        'store' => route('super-admin.themes.store'),
                        'updateBase' => route('super-admin.themes.update', '__ID__'),
                        'destroyBase' => route('super-admin.themes.destroy', '__ID__'),
                        'setDefaultBase' => route('super-admin.themes.set-default', '__ID__'),
                    ],
                ]) }}"
            ></div>
        </div>
    </div>
</x-app-layout>