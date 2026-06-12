<x-layouts.admin :title="'Edit: '.$field->label">
    <form method="POST" action="{{ route('admin.form-fields.update', $field) }}" class="max-w-2xl space-y-4" x-data="{ type: @js(old('type', $field->type->value)) }">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label class="block text-sm font-medium">Label <span class="text-red-500">*</span></label>
                <input type="text" name="label" value="{{ old('label', $field->label) }}" required
                       class="mt-1 block w-full rounded-md border-gray-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100">
            </div>
            <div>
                <label class="block text-sm font-medium">Name (machine) <span class="text-red-500">*</span></label>
                <input type="text" name="name" value="{{ old('name', $field->name) }}" required pattern="[a-z][a-z0-9_]*"
                       class="mt-1 block w-full rounded-md border-gray-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100">
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div>
                <label class="block text-sm font-medium">Type <span class="text-red-500">*</span></label>
                <select name="type" x-model="type"
                        class="mt-1 block w-full rounded-md border-gray-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100">
                    @foreach (\App\Enums\FieldType::cases() as $type)
                        <option value="{{ $type->value }}">{{ $type->value }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium">Max length</label>
                <input type="number" name="max_length" value="{{ old('max_length', $field->max_length) }}" min="1" max="65535"
                       class="mt-1 block w-full rounded-md border-gray-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100">
            </div>
            <div>
                <label class="block text-sm font-medium">Order</label>
                <input type="number" name="order" value="{{ old('order', $field->order) }}" min="0"
                       class="mt-1 block w-full rounded-md border-gray-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100">
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium">Help text</label>
            <input type="text" name="help_text" value="{{ old('help_text', $field->help_text) }}"
                   class="mt-1 block w-full rounded-md border-gray-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100">
        </div>

        <div x-show="type === 'select'" x-cloak>
            <label class="block text-sm font-medium">Options <span class="text-red-500">*</span></label>
            <p class="mb-1 text-xs text-gray-500">One per line.</p>
            <textarea name="options_text" rows="5"
                      class="block w-full rounded-md border-gray-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100">{{ old('options_text', is_array($field->options) ? implode("\n", $field->options) : '') }}</textarea>
        </div>

        <div class="flex items-center gap-6">
            <label class="inline-flex items-center gap-2 text-sm">
                <input type="hidden" name="required" value="0">
                <input type="checkbox" name="required" value="1" @checked(old('required', $field->required))
                       class="h-4 w-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                Required
            </label>
            <label class="inline-flex items-center gap-2 text-sm">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $field->is_active))
                       class="h-4 w-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                Active
            </label>
        </div>

        <div class="flex items-center justify-between pt-4">
            <form method="POST" action="{{ route('admin.form-fields.destroy', $field) }}"
                  onsubmit="return confirm('Delete this field? Existing submissions keep their data.')">
                @csrf
                @method('DELETE')
                <button type="submit" class="text-sm font-medium text-red-600 hover:underline">Delete</button>
            </form>
            <div class="flex items-center gap-3">
                <a href="{{ route('admin.form-fields.index') }}" class="text-sm font-medium text-gray-600 hover:underline">Cancel</a>
                <button type="submit" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">Save changes</button>
            </div>
        </div>
    </form>
</x-layouts.admin>
