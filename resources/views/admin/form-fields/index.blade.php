<x-layouts.admin title="Form fields">
    <div class="mb-4 flex items-center justify-between">
        <p class="text-sm text-gray-600 dark:text-gray-400">
            Fields drive the public registration form. Drag-free ordering by editing the <code class="rounded bg-gray-100 px-1 dark:bg-gray-800">order</code> value.
        </p>
        <a href="{{ route('admin.form-fields.create') }}"
           class="inline-flex items-center rounded-md bg-indigo-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">
            New field
        </a>
    </div>

    <div class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">
        <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-800">
            <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wider text-gray-500 dark:bg-gray-950 dark:text-gray-400">
                <tr>
                    <th class="px-4 py-3">Order</th>
                    <th class="px-4 py-3">Label</th>
                    <th class="px-4 py-3">Name</th>
                    <th class="px-4 py-3">Type</th>
                    <th class="px-4 py-3">Required</th>
                    <th class="px-4 py-3">Active</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                @forelse ($fields as $field)
                    <tr>
                        <td class="px-4 py-3 font-mono text-xs">{{ $field->order }}</td>
                        <td class="px-4 py-3 font-medium">{{ $field->label }}</td>
                        <td class="px-4 py-3 font-mono text-xs text-gray-500">{{ $field->name }}</td>
                        <td class="px-4 py-3">{{ $field->type->value }}</td>
                        <td class="px-4 py-3">{{ $field->required ? 'Yes' : 'No' }}</td>
                        <td class="px-4 py-3">{{ $field->is_active ? 'Yes' : 'No' }}</td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('admin.form-fields.edit', $field) }}" class="text-indigo-600 hover:underline">Edit</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-8 text-center text-gray-500">No form fields yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-layouts.admin>
