<?php

use App\Enums\FieldType;
use App\Models\FormField;

use function Pest\Laravel\assertModelExists;
use function Pest\Laravel\assertModelMissing;

it('lists form fields', function (): void {
    FormField::factory()->count(3)->create();

    $this->get(route('admin.form-fields.index'))->assertSuccessful();
});

it('creates a text form field', function (): void {
    $this->post(route('admin.form-fields.store'), [
        'name' => 'phone',
        'label' => 'Phone',
        'type' => FieldType::Tel->value,
        'required' => true,
        'max_length' => 50,
        'is_active' => true,
        'order' => 10,
    ])->assertRedirect();

    assertModelExists(FormField::query()->where('name', 'phone')->firstOrFail());
});

it('rejects an invalid field name', function (): void {
    $this->post(route('admin.form-fields.store'), [
        'name' => 'Invalid-Name',
        'label' => 'Phone',
        'type' => FieldType::Tel->value,
    ])->assertSessionHasErrors('name');
});

it('requires options for select fields', function (): void {
    $this->post(route('admin.form-fields.store'), [
        'name' => 'color',
        'label' => 'Color',
        'type' => FieldType::Select->value,
    ])->assertSessionHasErrors('options_text');
});

it('creates a select field with options', function (): void {
    $this->post(route('admin.form-fields.store'), [
        'name' => 'color',
        'label' => 'Color',
        'type' => FieldType::Select->value,
        'options_text' => "Red\nGreen\nBlue",
    ])->assertRedirect();

    $field = FormField::query()->where('name', 'color')->firstOrFail();
    expect($field->options)->toBe(['Red', 'Green', 'Blue']);
});

it('updates a form field', function (): void {
    $field = FormField::factory()->create(['label' => 'Old']);

    $this->put(route('admin.form-fields.update', $field), [
        'name' => $field->name,
        'label' => 'New',
        'type' => $field->type->value,
        'required' => false,
        'is_active' => true,
    ])->assertRedirect();

    expect($field->fresh()->label)->toBe('New');
});

it('deletes a form field', function (): void {
    $field = FormField::factory()->create();

    $this->delete(route('admin.form-fields.destroy', $field))->assertRedirect();

    assertModelMissing($field);
});
