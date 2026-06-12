@php
    use App\Enums\FieldType;

    $name = $attributes->get('name');
    $id = $attributes->get('id', 'field-'.$name);
    $label = $attributes->get('label', '');
    $type = $attributes->get('type') instanceof FieldType ? $attributes->get('type') : FieldType::tryFrom((string) $attributes->get('type', 'text')) ?? FieldType::Text;
    $required = (bool) $attributes->get('required', false);
    $maxLength = $attributes->get('maxLength') ?? $attributes->get('max_length');
    $helpText = $attributes->get('helpText') ?? $attributes->get('help_text');
    $options = $attributes->get('options', []);
    $placeholder = $attributes->get('placeholder');
    $errorKey = $attributes->get('errorKey') ?? $name;
    $error = $errors->first($errorKey);

    $base = 'block w-full rounded-lg border-gray-300 bg-white px-3.5 py-2.5 text-sm text-gray-900 shadow-sm transition placeholder:text-gray-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 dark:border-gray-700 dark:bg-gray-900/60 dark:text-gray-100 dark:placeholder:text-gray-500';
    $errorClass = $error ? 'border-red-400 focus:border-red-500 focus:ring-red-500/20 dark:border-red-500/60' : '';

    // For checkbox, the value defaults to old('data.field', false). For others, plain value.
    $oldValue = old($name);
    $value = $attributes->has('value') ? $attributes->get('value') : $oldValue;

    // Render HTML name with bracket notation so PHP parses form data as a nested array.
    // `data.full_name` -> `data[full_name]`. Keep the original dot-notation name for
    // old() lookups and $errors->first(), which expect dot notation.
    $parts = explode('.', $name);
    $htmlName = array_shift($parts).($parts ? '['.implode('][', $parts).']' : '');
@endphp

<div class="space-y-1.5">
    <label for="{{ $id }}" class="block text-sm font-medium text-gray-800 dark:text-gray-200">
        {{ $label }}
        @if ($required)
            <span class="text-red-500" aria-hidden="true">*</span>
        @endif
    </label>

    @switch($type->value)
        @case('textarea')
            <textarea name="{{ $htmlName }}" id="{{ $id }}" rows="4"
                      @if (!empty($maxLength)) maxlength="{{ $maxLength }}" @endif
                      @if (!empty($placeholder)) placeholder="{{ $placeholder }}" @endif
                      @if ($required) required @endif
                      class="{{ $base }} {{ $errorClass }}">{{ $value }}</textarea>
            @break

        @case('select')
            <select name="{{ $htmlName }}" id="{{ $id }}"
                    @if ($required) required @endif
                    class="{{ $base }} {{ $errorClass }}">
                <option value="">Select an option…</option>
                @foreach ((array) $options as $opt)
                    @php
                        $optValue = is_array($opt) ? ($opt['value'] ?? '') : $opt;
                        $optLabel = is_array($opt) ? ($opt['label'] ?? $optValue) : $opt;
                    @endphp
                    <option value="{{ $optValue }}" @selected((string) $optValue === (string) $value)>{{ $optLabel }}</option>
                @endforeach
            </select>
            @break

        @case('checkbox')
            <label class="inline-flex items-start gap-2.5 text-sm text-gray-700 dark:text-gray-300">
                <input type="hidden" name="{{ $htmlName }}" value="0">
                <input type="checkbox" name="{{ $htmlName }}" id="{{ $id }}" value="1"
                       @checked((bool) $value)
                       class="mt-0.5 h-4 w-4 rounded border-gray-300 text-indigo-600 focus:ring-2 focus:ring-indigo-500/20 dark:border-gray-600 dark:bg-gray-900">
                <span>{!! $helpText ?? 'Yes' !!}</span>
            </label>
            @break

        @default
            <input type="{{ $type->value }}" name="{{ $htmlName }}" id="{{ $id }}"
                   value="{{ $value }}"
                   @if (!empty($maxLength)) maxlength="{{ $maxLength }}" @endif
                   @if (!empty($placeholder)) placeholder="{{ $placeholder }}" @endif
                   @if ($required) required @endif
                   class="{{ $base }} {{ $errorClass }}">
    @endswitch

    @if (!empty($helpText) && $type->value !== 'checkbox')
        <p class="text-xs text-gray-500 dark:text-gray-400">{!! $helpText !!}</p>
    @endif

    @if ($error)
        <p class="text-xs text-red-600 dark:text-red-400">{{ $error }}</p>
    @endif
</div>
