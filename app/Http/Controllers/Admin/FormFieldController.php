<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreFormFieldRequest;
use App\Http\Requests\Admin\UpdateFormFieldRequest;
use App\Models\FormField;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class FormFieldController extends Controller
{
    public function index(): View
    {
        $fields = FormField::query()->ordered()->get();

        return view('admin.form-fields.index', compact('fields'));
    }

    public function create(): View
    {
        return view('admin.form-fields.create', [
            'field' => new FormField(['order' => FormField::query()->max('order') + 10]),
        ]);
    }

    public function store(StoreFormFieldRequest $request): RedirectResponse
    {
        $data = $this->prepare($request->validated());

        FormField::create($data);

        return redirect()
            ->route('admin.form-fields.index')
            ->with('status', 'Form field created.');
    }

    public function edit(FormField $formField): View
    {
        return view('admin.form-fields.edit', ['field' => $formField]);
    }

    public function show(FormField $formField): RedirectResponse
    {
        return redirect()->route('admin.form-fields.edit', $formField);
    }

    public function update(UpdateFormFieldRequest $request, FormField $formField): RedirectResponse
    {
        $formField->update($this->prepare($request->validated()));

        return redirect()
            ->route('admin.form-fields.index')
            ->with('status', 'Form field updated.');
    }

    public function destroy(FormField $formField): RedirectResponse
    {
        $formField->delete();

        return redirect()
            ->route('admin.form-fields.index')
            ->with('status', 'Form field deleted.');
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function prepare(array $data): array
    {
        $rawOptions = $data['options_text'] ?? $data['options'] ?? null;

        if (is_string($rawOptions)) {
            $options = array_values(array_filter(array_map(
                fn (string $line) => trim($line),
                preg_split('/\r\n|\r|\n/', $rawOptions) ?: []
            )));
        } elseif (is_array($rawOptions)) {
            $options = array_values(array_filter(array_map(
                fn ($opt) => is_string($opt) ? trim($opt) : null,
                $rawOptions
            )));
        } else {
            $options = [];
        }

        $data['options'] = $options === [] ? null : $options;
        unset($data['options_text']);
        $data['order'] = $data['order'] ?? FormField::query()->max('order') + 10;

        return $data;
    }
}
