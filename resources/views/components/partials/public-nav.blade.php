@props(['compact' => false])

<header class="sticky top-0 z-30 border-b border-gray-200 bg-white/80 backdrop-blur dark:border-gray-800 dark:bg-gray-950/80">
    <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-3 lg:px-6">
        <div class="flex items-center gap-3">
            <a href="{{ route('home') }}" class="flex items-center gap-2 text-base font-semibold tracking-tight">
                <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-gradient-to-br from-indigo-500 to-indigo-700 text-sm font-bold text-white shadow-sm">
                    {{ substr(config('app.name', 'L'), 0, 1) }}
                </span>
                {{ config('app.name', 'Laravel') }}
            </a>
        </div>

        <nav class="flex items-center gap-1 sm:gap-2">
            <a href="{{ route('home') }}"
               class="rounded-md px-3 py-1.5 text-sm font-medium text-gray-600 hover:bg-gray-100 hover:text-gray-900 dark:text-gray-300 dark:hover:bg-gray-800 dark:hover:text-white {{ request()->routeIs('home') ? 'bg-gray-100 text-gray-900 dark:bg-gray-800 dark:text-white' : '' }}">
                Dashboard
            </a>
            <a href="{{ route('admin.form-fields.index') }}"
               class="rounded-md px-3 py-1.5 text-sm font-medium text-gray-600 hover:bg-gray-100 hover:text-gray-900 dark:text-gray-300 dark:hover:bg-gray-800 dark:hover:text-white {{ request()->routeIs('admin.form-fields.*') ? 'bg-gray-100 text-gray-900 dark:bg-gray-800 dark:text-white' : '' }}">
                Form Fields
            </a>
            <a href="{{ route('register.show') }}"
               class="rounded-md bg-indigo-600 px-3 py-1.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 {{ request()->routeIs('register.*') ? 'ring-2 ring-indigo-300 dark:ring-indigo-800' : '' }}">
                Register
            </a>
            <x-partials.theme-toggle class="ml-1" />
        </nav>
    </div>
</header>
