<x-layouts.admin :title="'Edit: '.$booth->name">
    <form method="POST" action="{{ route('admin.booths.update', $booth) }}" class="max-w-2xl space-y-4">
        @csrf
        @method('PUT')

        <div>
            <label class="block text-sm font-medium">Event <span class="text-red-500">*</span></label>
            <select name="event_id" required
                    class="mt-1 block w-full rounded-md border-gray-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100">
                @foreach ($events as $event)
                    <option value="{{ $event->id }}" @selected(old('event_id', $preselectedEventId) == $event->id)>{{ $event->name }}</option>
                @endforeach
            </select>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label class="block text-sm font-medium">Code <span class="text-red-500">*</span></label>
                <input type="text" name="code" value="{{ old('code', $booth->code) }}" required
                       class="mt-1 block w-full rounded-md border-gray-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100">
            </div>
            <div>
                <label class="block text-sm font-medium">Status</label>
                <select name="status"
                        class="mt-1 block w-full rounded-md border-gray-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100">
                    @foreach (\App\Enums\BoothStatus::cases() as $status)
                        <option value="{{ $status->value }}" @selected(old('status', $booth->status->value) === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium">Name <span class="text-red-500">*</span></label>
            <input type="text" name="name" value="{{ old('name', $booth->name) }}" required
                   class="mt-1 block w-full rounded-md border-gray-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100">
        </div>

        <div>
            <label class="block text-sm font-medium">Description</label>
            <textarea name="description" rows="3"
                      class="mt-1 block w-full rounded-md border-gray-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100">{{ old('description', $booth->description) }}</textarea>
        </div>

        <div class="flex items-center justify-between pt-4">
            <form method="POST" action="{{ route('admin.booths.destroy', $booth) }}"
                  onsubmit="return confirm('Delete this booth?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="text-sm font-medium text-red-600 hover:underline">Delete</button>
            </form>
            <div class="flex items-center gap-3">
                <a href="{{ route('admin.booths.show', $booth) }}" class="text-sm font-medium text-gray-600 hover:underline">Cancel</a>
                <button type="submit" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">Save changes</button>
            </div>
        </div>
    </form>
</x-layouts.admin>
