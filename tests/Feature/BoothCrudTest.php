<?php

use App\Enums\BoothStatus;
use App\Models\Booth;
use App\Models\Event;

use function Pest\Laravel\assertModelExists;

it('lists booths on the index page', function (): void {
    $event = Event::factory()->create();
    Booth::factory()->for($event)->count(2)->create();

    $this->get(route('admin.booths.index'))->assertSuccessful();
});

it('shows the create form with events in the dropdown', function (): void {
    $event = Event::factory()->create(['name' => 'Expo A']);

    $this->get(route('admin.booths.create'))
        ->assertSuccessful()
        ->assertSee('Expo A');
});

it('creates a booth with valid data', function (): void {
    $event = Event::factory()->create();

    $this->post(route('admin.booths.store'), [
        'event_id' => $event->id,
        'code' => 'A-01',
        'name' => 'Booth Alpha',
        'status' => BoothStatus::Available->value,
    ])->assertRedirect();

    assertModelExists(Booth::query()->where('code', 'A-01')->where('event_id', $event->id)->firstOrFail());
});

it('enforces unique booth code per event', function (): void {
    $event = Event::factory()->create();
    Booth::factory()->for($event)->create(['code' => 'A-01']);

    $this->post(route('admin.booths.store'), [
        'event_id' => $event->id,
        'code' => 'A-01',
        'name' => 'Duplicate',
        'status' => BoothStatus::Available->value,
    ])->assertSessionHasErrors('code');
});

it('updates a booth', function (): void {
    $booth = Booth::factory()->create(['name' => 'Old']);

    $this->put(route('admin.booths.update', $booth), [
        'event_id' => $booth->event_id,
        'code' => $booth->code,
        'name' => 'New',
        'status' => $booth->status->value,
    ])->assertRedirect();

    expect($booth->fresh()->name)->toBe('New');
});
