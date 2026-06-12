<?php

use App\Enums\FieldType;
use App\Models\FormField;
use App\Models\FormSubmission;

it('shows the registration form with configured fields', function (): void {
    FormField::query()->delete();
    FormField::factory()->create(['name' => 'full_name', 'label' => 'Full Name', 'type' => FieldType::Text, 'required' => true]);
    FormField::factory()->create(['name' => 'email', 'label' => 'Email', 'type' => FieldType::Email, 'required' => true]);

    $this->get(route('register.show'))
        ->assertSuccessful()
        ->assertSee('Full Name')
        ->assertSee('Email');
});

it('hides inactive fields', function (): void {
    FormField::query()->delete();
    FormField::factory()->create(['name' => 'visible_secret', 'is_active' => true]);
    FormField::factory()->create(['name' => 'invisible_secret', 'is_active' => false]);

    $this->get(route('register.show'))
        ->assertSee('name="data[visible_secret]"', false)
        ->assertDontSee('name="data[invisible_secret]"', false);
});

it('accepts a valid submission', function (): void {
    FormField::factory()->create(['name' => 'full_name', 'type' => FieldType::Text, 'required' => true, 'max_length' => 255]);
    FormField::factory()->create(['name' => 'email', 'type' => FieldType::Email, 'required' => true, 'max_length' => 255]);

    $this->post(route('register.store'), [
        'data' => [
            'full_name' => 'Alice Example',
            'email' => 'alice@example.com',
        ],
    ])->assertRedirect(route('register.thanks'));

    expect(FormSubmission::query()->count())->toBe(1);
    expect(FormSubmission::query()->first()->data)->toMatchArray([
        'full_name' => 'Alice Example',
        'email' => 'alice@example.com',
    ]);
});

it('accepts a real-browser submission with bracket-notation names', function (): void {
    FormField::query()->delete();
    FormField::factory()->create(['name' => 'full_name', 'label' => 'Full Name', 'type' => FieldType::Text, 'required' => true, 'max_length' => 255]);
    FormField::factory()->create(['name' => 'email', 'label' => 'Email', 'type' => FieldType::Email, 'required' => true, 'max_length' => 255]);
    FormField::factory()->create(['name' => 'password', 'label' => 'Password', 'type' => FieldType::Password, 'required' => true, 'max_length' => 255]);

    // Simulate exactly what a browser sends for `name="data[full_name]"`.
    $response = $this->call('POST', route('register.store'), [
        'data' => [
            'full_name' => 'minnaing',
            'email' => 'minnaing@example.com',
            'password' => 'secret123',
        ],
    ]);

    $response->assertRedirect(route('register.thanks'));
    expect(FormSubmission::query()->first()->data)->toMatchArray(['full_name' => 'minnaing']);
});

it('renders the form with bracket-notation input names', function (): void {
    FormField::query()->delete();
    FormField::factory()->create(['name' => 'full_name', 'label' => 'Full Name', 'type' => FieldType::Text]);

    $this->get(route('register.show'))
        ->assertSee('name="data[full_name]"', false)
        ->assertDontSee('name="data.full_name"', false);
});

it('rejects a submission with a missing required field', function (): void {
    FormField::factory()->create(['name' => 'full_name', 'type' => FieldType::Text, 'required' => true]);
    FormField::factory()->create(['name' => 'email', 'type' => FieldType::Email, 'required' => true]);

    $this->post(route('register.store'), [
        'data' => ['email' => 'alice@example.com'],
    ])->assertSessionHasErrors('data.full_name');
});

it('rejects an invalid email', function (): void {
    FormField::factory()->create(['name' => 'email', 'type' => FieldType::Email, 'required' => true]);

    $this->post(route('register.store'), [
        'data' => ['email' => 'not-an-email'],
    ])->assertSessionHasErrors('data.email');
});

it('enforces select field values', function (): void {
    FormField::query()->delete();
    FormField::factory()->create([
        'name' => 'color',
        'type' => FieldType::Select,
        'options' => ['Red', 'Green', 'Blue'],
    ]);

    $this->post(route('register.store'), [
        'data' => ['color' => 'Purple'],
    ])->assertSessionHasErrors('data.color');

    $this->post(route('register.store'), [
        'data' => ['color' => 'Red'],
    ])->assertRedirect(route('register.thanks'));
});

it('exposes the just-created submission on the thanks page', function (): void {
    FormField::query()->delete();
    FormField::factory()->create(['name' => 'full_name', 'type' => FieldType::Text, 'required' => true]);

    $response = $this->post(route('register.store'), [
        'data' => ['full_name' => 'Alice Example'],
    ])->assertRedirect(route('register.thanks'));

    $submission = FormSubmission::query()->latest('id')->first();
    $this->get($response->headers->get('Location'))
        ->assertSuccessful()
        ->assertSee('Thanks for registering!')
        ->assertSee('Continue to AI interview')
        ->assertSee(route('register.interview', $submission), false);
});

it('renders the interview page for a valid submission', function (): void {
    $submission = FormSubmission::create(['data' => ['full_name' => 'Bob']]);

    $this->get(route('register.interview', $submission))
        ->assertSuccessful()
        ->assertSee('Post-event interview')
        ->assertSee('data-submission-id="'.$submission->id.'"', false)
        ->assertSee(route('api.chat.interview'), false);
});

it('returns 404 for an unknown interview submission', function (): void {
    $this->get(route('register.interview', 999999))->assertNotFound();
});
