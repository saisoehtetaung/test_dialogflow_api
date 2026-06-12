<?php

use App\Enums\ChatRole;
use App\Models\ChatMessage;
use App\Models\FormSubmission;

it('lists submissions with chat message counts', function (): void {
    $s1 = FormSubmission::create(['data' => ['full_name' => 'Alice', 'email' => 'alice@example.com']]);
    $s2 = FormSubmission::create(['data' => ['full_name' => 'Bob', 'email' => 'bob@example.com']]);

    ChatMessage::create(['session_id' => 's-a', 'submission_id' => $s1->id, 'mode' => 'interview', 'role' => ChatRole::User, 'content' => 'hi']);
    ChatMessage::create(['session_id' => 's-a', 'submission_id' => $s1->id, 'mode' => 'interview', 'role' => ChatRole::Assistant, 'content' => 'hello']);
    ChatMessage::create(['session_id' => 's-b', 'submission_id' => $s2->id, 'mode' => 'registration', 'role' => ChatRole::User, 'content' => 'q']);

    $this->get(route('admin.submissions.index'))
        ->assertSuccessful()
        ->assertSee('Alice')
        ->assertSee('alice@example.com')
        ->assertSee('Bob')
        ->assertSee('Not started', false);
});

it('shows interview transcript with intent and metadata for a submission', function (): void {
    $submission = FormSubmission::create(['data' => ['full_name' => 'Carol', 'email' => 'carol@example.com']]);

    ChatMessage::create([
        'session_id' => 's-carol',
        'submission_id' => $submission->id,
        'mode' => 'interview',
        'role' => ChatRole::User,
        'content' => 'I came to learn about exporters.',
    ]);
    ChatMessage::create([
        'session_id' => 's-carol',
        'submission_id' => $submission->id,
        'mode' => 'interview',
        'role' => ChatRole::Assistant,
        'content' => 'Nice! What stood out to you?',
        'metadata' => ['intent' => 'AskRole.Intent', 'match_confidence' => 0.91],
    ]);

    $this->get(route('admin.submissions.interview', $submission))
        ->assertSuccessful()
        ->assertSee('Submission #'.$submission->id)
        ->assertSee('Carol')
        ->assertSee('I came to learn about exporters.')
        ->assertSee('Nice! What stood out to you?')
        ->assertSee('AskRole.Intent')
        ->assertSee('91%');
});

it('shows an empty state when the submission has no interview', function (): void {
    $submission = FormSubmission::create(['data' => ['full_name' => 'Dave']]);

    $this->get(route('admin.submissions.interview', $submission))
        ->assertSuccessful()
        ->assertSee('No interview yet');
});

it('returns 404 for an unknown submission', function (): void {
    $this->get(route('admin.submissions.interview', 999999))->assertNotFound();
});

it('links the dashboard submissions stat to the index', function (): void {
    $this->get(route('admin.dashboard'))
        ->assertSuccessful()
        ->assertSee(route('admin.submissions.index'), false);
});
