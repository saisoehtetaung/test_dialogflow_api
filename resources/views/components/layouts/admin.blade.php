<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Admin' }} — {{ config('app.name', 'Laravel') }}</title>

    <script>
        (function () {
            try {
                var t = localStorage.getItem('theme');
                if (t !== 'dark' && t !== 'light') {
                    t = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
                }
                if (t === 'dark') document.documentElement.classList.add('dark');
                document.documentElement.style.colorScheme = t;
            } catch (e) {}
        })();
    </script>

    @fonts

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
<body class="min-h-full bg-gray-50 text-gray-900 antialiased dark:bg-gray-950 dark:text-gray-100">
    <div class="min-h-screen lg:grid lg:grid-cols-[16rem_1fr]">
        <aside class="hidden border-r border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900 lg:block">
            <div class="flex h-16 items-center gap-2 border-b border-gray-200 px-6 dark:border-gray-800">
                <a href="{{ route('admin.dashboard') }}" class="text-lg font-semibold tracking-tight">
                    {{ config('app.name', 'Laravel') }}
                </a>
            </div>
            <nav class="flex flex-col gap-1 p-4 text-sm">
                @php
                    $links = [
                        ['route' => 'home', 'label' => 'Home'],
                        ['route' => 'admin.dashboard', 'label' => 'Dashboard'],
                        ['route' => 'admin.events.index', 'label' => 'Events'],
                        ['route' => 'admin.booths.index', 'label' => 'Booths'],
                        ['route' => 'admin.form-fields.index', 'label' => 'Form Fields'],
                        ['route' => 'admin.submissions.index', 'label' => 'Submissions'],
                    ];
                @endphp
                @foreach ($links as $link)
                    <a href="{{ route($link['route']) }}"
                       class="rounded-md px-3 py-2 font-medium hover:bg-gray-100 dark:hover:bg-gray-800
                              {{ request()->routeIs($link['route']) ? 'bg-gray-100 text-gray-900 dark:bg-gray-800 dark:text-white' : 'text-gray-700 dark:text-gray-300' }}">
                        {{ $link['label'] }}
                    </a>
                @endforeach
                <a href="{{ route('register.show') }}" target="_blank" rel="noopener noreferrer"
                   class="mt-2 rounded-md px-3 py-2 text-sm font-medium text-gray-500 hover:bg-gray-100 hover:text-gray-900 dark:hover:bg-gray-800">
                    Public registration ↗
                </a>
            </nav>
        </aside>

        <div class="flex min-h-screen flex-col">
            <header class="sticky top-0 z-20 flex h-16 items-center justify-between gap-3 border-b border-gray-200 bg-white/80 px-4 backdrop-blur dark:border-gray-800 dark:bg-gray-900/80 lg:px-8">
                <h1 class="text-lg font-semibold tracking-tight">{{ $title ?? 'Admin' }}</h1>
                <div class="flex items-center gap-2 text-sm sm:gap-4">
                    <a href="{{ route('home') }}" class="hidden font-medium text-gray-600 hover:text-gray-900 dark:text-gray-300 dark:hover:text-white sm:inline">Home</a>
                    <a href="{{ route('register.show') }}" target="_blank" rel="noopener noreferrer" class="hidden font-medium text-gray-600 hover:text-gray-900 dark:text-gray-300 dark:hover:text-white sm:inline">View public form ↗</a>
                    <x-partials.theme-toggle />
                </div>
            </header>

            <main class="flex-1 px-4 py-6 lg:px-8">
                @include('partials.flash')

                {{ $slot }}
            </main>
        </div>
    </div>
</body>
</html>
