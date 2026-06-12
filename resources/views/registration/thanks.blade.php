<x-layouts.app>
    <x-partials.public-nav />

    <div class="flex min-h-[calc(100vh-57px)] items-center justify-center bg-gray-50 px-4 py-12 dark:bg-gray-950">
        <div class="max-w-md rounded-2xl border border-gray-200 bg-white p-8 text-center shadow-sm dark:border-gray-800 dark:bg-gray-900">
            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-emerald-100 text-emerald-700 dark:bg-emerald-900 dark:text-emerald-200">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-6 w-6">
                    <path d="M5 12l5 5L20 7"/>
                </svg>
            </div>
            <h1 class="mt-4 text-2xl font-semibold">Thanks for registering!</h1>
            <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">
                Your registration has been received. We will contact you with further details.
            </p>

            @if ($submission)
                <a href="{{ route('register.interview', $submission) }}"
                   class="mt-6 inline-flex w-full items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500">
                    Continue to AI interview
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4">
                        <path d="M5 12h14M13 5l7 7-7 7"/>
                    </svg>
                </a>
                <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">Takes about 2 minutes · helps us improve</p>
            @endif

            <div class="mt-4 border-t border-gray-200 pt-4 dark:border-gray-800">
                <a href="{{ route('register.show') }}" class="text-sm font-medium text-gray-600 hover:underline dark:text-gray-300">Register another person</a>
            </div>
        </div>
    </div>
</x-layouts.app>
