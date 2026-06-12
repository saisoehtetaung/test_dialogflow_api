<x-layouts.app>
    <x-partials.public-nav />

    <div class="grid grid-cols-1 lg:grid-cols-[minmax(0,1fr)_24rem]">
        {{-- LEFT: Form --}}
        <section class="bg-white dark:bg-gray-950 lg:border-r lg:border-gray-200 dark:lg:border-gray-800">
            <div class="border-b border-gray-200 px-6 py-7 dark:border-gray-800">
                <div class="mx-auto w-full max-w-3xl">
                    <p class="text-xs font-semibold uppercase tracking-wider text-indigo-600 dark:text-indigo-400">Registration</p>
                    <h1 class="mt-1 text-2xl font-semibold tracking-tight">Tell us about you</h1>
                    <p class="mt-1 max-w-2xl text-sm text-gray-600 dark:text-gray-400">
                        Fill in the form below. Fields marked with <span class="text-red-500" aria-hidden="true">*</span> are required.
                        The AI assistant on the right can help with any questions.
                    </p>
                </div>
            </div>

            <form method="POST" action="{{ route('register.store') }}" id="registration-form" class="mx-auto w-full max-w-3xl px-6 py-8">
                @csrf

                @if ($errors->any())
                    <div role="alert" class="mb-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-900/60 dark:bg-red-950/40 dark:text-red-200">
                        <p class="font-medium">Please fix the highlighted fields.</p>
                    </div>
                @endif

                @forelse ($fields as $field)
                    <div class="mb-5">
                        <x-partials.form-field
                            :type="$field->type"
                            :name="'data.'.$field->name"
                            :id="'field-'.$field->name"
                            :label="$field->label"
                            :required="$field->required"
                            :maxLength="$field->max_length"
                            :options="$field->normalizedOptions()"
                            :helpText="$field->help_text"
                            :errorKey="'data.'.$field->name"
                        />
                    </div>
                @empty
                    <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-6 text-sm text-amber-900 dark:border-amber-900/60 dark:bg-amber-950/40 dark:text-amber-200">
                        <p class="font-medium">No form fields are configured yet.</p>
                        <p class="mt-1">Ask an admin to add some in the <a href="{{ route('admin.form-fields.index') }}" class="font-medium underline">Form Fields</a> section.</p>
                    </div>
                @endforelse

                @if ($fields->isNotEmpty())
                    <div class="mt-10 flex flex-col-reverse items-stretch gap-3 border-t border-gray-200 pt-6 sm:flex-row sm:items-center sm:justify-end dark:border-gray-800">
                        <button type="reset" class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800">
                            Reset
                        </button>
                        <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-gray-950">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4">
                                <path d="M5 12l5 5L20 7"/>
                            </svg>
                            Submit registration
                        </button>
                    </div>
                @endif
            </form>
        </section>

        {{-- RIGHT: AI assistant --}}
        <x-partials.chat-panel
            mode="registration"
            header-title="AI Assistant"
            header-subtitle="Powered by Dialogflow CX"
            greeting="Hi! I can answer questions about the event and help you fill in the form. What would you like to know?"
        />
    </div>

    @push('scripts')
        <script type="module" src="{{ Vite::asset('resources/js/chat.js') }}"></script>
    @endpush
</x-layouts.app>
