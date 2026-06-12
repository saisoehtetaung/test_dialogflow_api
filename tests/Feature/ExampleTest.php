<?php

it('renders the home page with events and booths', function (): void {
    $event = \App\Models\Event::factory()->create(['name' => 'Test Expo']);
    \App\Models\Booth::factory()->for($event)->create(['code' => 'A-01', 'name' => 'Alpha Booth']);

    $this->get(route('home'))
        ->assertSuccessful()
        ->assertSee('Test Expo')
        ->assertSee('Alpha Booth')
        ->assertSee('Events & Booths')
        ->assertSee('Public form');
});
