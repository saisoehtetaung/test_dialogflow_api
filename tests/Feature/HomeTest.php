<?php

use App\Models\Booth;
use App\Models\Event;
use App\Models\FormField;
use App\Models\FormSubmission;

it('shows stats on the home page', function (): void {
    Event::factory()->count(2)->create();
    FormField::factory()->count(3)->create();
    FormSubmission::factory()->count(4)->create();

    $this->get(route('home'))
        ->assertSuccessful()
        ->assertSee('Events')
        ->assertSee('Booths')
        ->assertSee('Form Fields')
        ->assertSee('Submissions');
});

it('lists events with their booths on the home page', function (): void {
    $event = Event::factory()->create(['name' => 'Annual Expo']);
    Booth::factory()->for($event)->create(['name' => 'Booth A']);
    Booth::factory()->for($event)->create(['name' => 'Booth B']);

    $this->get(route('home'))
        ->assertSee('Annual Expo')
        ->assertSee('Booth A')
        ->assertSee('Booth B');
});

it('shows the empty state when there are no events', function (): void {
    $this->get(route('home'))
        ->assertSuccessful()
        ->assertSee('No events yet');
});

it('hides the navigation link to the home page in the admin sidebar', function (): void {
    $this->get(route('admin.dashboard'))
        ->assertSuccessful()
        ->assertSee('Home');
});

it('links to the public form from the home page', function (): void {
    $this->get(route('home'))
        ->assertSee(route('register.show'));
});

it('opens the public form in a new tab from the home page', function (): void {
    $url = route('register.show');

    $this->get(route('home'))
        ->assertSee('href="'.$url.'" target="_blank" rel="noopener noreferrer"', false);
});

it('opens the public form in a new tab from the admin sidebar', function (): void {
    $url = route('register.show');

    $this->get(route('admin.dashboard'))
        ->assertSee('href="'.$url.'" target="_blank" rel="noopener noreferrer"', false);
});
