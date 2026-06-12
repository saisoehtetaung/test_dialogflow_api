<?php

use App\Enums\EventStatus;
use App\Models\Event;

use function Pest\Laravel\assertModelExists;
use function Pest\Laravel\assertModelMissing;

it('lists events on the index page', function (): void {
    Event::factory()->count(3)->create();

    $this->get(route('admin.events.index'))
        ->assertSuccessful()
        ->assertSee('Events');
});

it('shows the create form', function (): void {
    $this->get(route('admin.events.create'))->assertSuccessful();
});

it('creates an event with valid data', function (): void {
    $payload = Event::factory()->make([
        'name' => 'Trade Show 2026',
        'status' => EventStatus::Published->value,
    ])->toArray();

    $this->post(route('admin.events.store'), $payload)
        ->assertRedirect();

    assertModelExists(Event::query()->where('name', 'Trade Show 2026')->firstOrFail());
});

it('rejects an event without a name', function (): void {
    $this->post(route('admin.events.store'), ['name' => '', 'status' => 'draft'])
        ->assertSessionHasErrors('name');
});

it('updates an event', function (): void {
    $event = Event::factory()->create();

    $this->put(route('admin.events.update', $event), [
        'name' => 'Updated Name',
        'status' => EventStatus::Published->value,
    ])->assertRedirect();

    expect($event->fresh()->name)->toBe('Updated Name');
});

it('deletes an event', function (): void {
    $event = Event::factory()->create();

    $this->delete(route('admin.events.destroy', $event))->assertRedirect();

    assertModelMissing($event);
});
