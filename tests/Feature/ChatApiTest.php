<?php

use App\Enums\ChatRole;
use App\Enums\FieldType;
use App\Models\ChatMessage;
use App\Models\FormField;
use App\Models\FormSubmission;
use App\Services\DialogflowAgent;
use App\Services\DialogflowService;
use Google\ApiCore\ApiException;
use Google\ApiCore\ValidationException;
use Google\Cloud\Dialogflow\Cx\V3\DetectIntentResponse;
use Google\Cloud\Dialogflow\Cx\V3\Intent;
use Google\Cloud\Dialogflow\Cx\V3\QueryResult;
use Google\Cloud\Dialogflow\Cx\V3\ResponseMessage;
use Google\Cloud\Dialogflow\Cx\V3\ResponseMessage\Text;
use Google\Rpc\Status;
use Mockery as M;

function fakeDetectIntentResponse(string $reply, ?string $intentName = 'Greeting', float $confidence = 0.92): DetectIntentResponse
{
    $text = (new Text)->setText([$reply]);
    $message = (new ResponseMessage)->setText($text);

    $result = (new QueryResult)
        ->setResponseMessages([$message])
        ->setIntentDetectionConfidence($confidence)
        ->setIntent((new Intent)->setDisplayName($intentName ?? ''));

    return (new DetectIntentResponse)
        ->setQueryResult($result)
        ->setResponseId('fake-1');
}

beforeEach(function (): void {
    $this->fake = M::mock(DialogflowAgent::class);
    $this->app->instance(DialogflowAgent::class, $this->fake);

    // Create a readable temp credentials file so DialogflowService::isConfigured() returns true.
    $this->fakeKeyFile = tempnam(sys_get_temp_dir(), 'df-chat-test-');
    file_put_contents($this->fakeKeyFile, '{}');
});

afterEach(function (): void {
    if (isset($this->fakeKeyFile) && is_file($this->fakeKeyFile)) {
        @unlink($this->fakeKeyFile);
    }
});

it('returns a stub reply when Dialogflow is not configured', function (): void {
    config()->set('services.dialogflow.project_id', null);

    $this->fake->shouldNotReceive('detectIntent');

    $response = $this->postJson(route('api.chat.send'), [
        'session_id' => 'session-abc',
        'message' => 'Hello',
    ]);

    $response->assertSuccessful();
    expect($response->json('session_id'))->toBe('session-abc');
    expect($response->json('content'))->toContain('not configured');
});

it('returns the assistant reply from Dialogflow when configured', function (): void {
    config()->set('services.dialogflow.project_id', 'p');
    config()->set('services.dialogflow.agent_id', 'a');
    config()->set('services.dialogflow.credentials_path', $this->fakeKeyFile);

    $this->fake->shouldReceive('detectIntent')->once()->andReturn(
        fakeDetectIntentResponse('Hi! I am the assistant.', 'Welcome.Intent', 0.88)
    );
    $this->fake->shouldReceive('close')->once()->andReturnNull();

    $response = $this->postJson(route('api.chat.send'), [
        'session_id' => 'session-xyz',
        'message' => 'Help me',
    ]);

    $response->assertSuccessful();
    expect($response->json('content'))->toBe('Hi! I am the assistant.');
    expect($response->json('session_id'))->toBe('session-xyz');
    expect($response->json('intent'))->toBe('Welcome.Intent');
});

it('passes form context to the agent as session parameters', function (): void {
    config()->set('services.dialogflow.project_id', 'p');
    config()->set('services.dialogflow.agent_id', 'a');
    config()->set('services.dialogflow.credentials_path', $this->fakeKeyFile);
    FormField::factory()->create(['name' => 'full_name', 'type' => FieldType::Text, 'required' => true]);

    $captured = null;
    $this->fake->shouldReceive('detectIntent')->once()->andReturnUsing(
        function ($request) use (&$captured) {
            $captured = $request;

            return fakeDetectIntentResponse('ok');
        }
    );
    $this->fake->shouldReceive('close')->once()->andReturnNull();

    $this->postJson(route('api.chat.send'), [
        'session_id' => 's',
        'message' => 'hi',
    ])->assertSuccessful();

    expect($captured)->not->toBeNull();
    expect($captured->getQueryInput()->getText()->getText())->toBe('hi');

    $formStruct = $captured->getQueryParams()->getParameters()->getFields()['form'] ?? null;
    expect($formStruct)->not->toBeNull();
});

it('rejects an empty message', function (): void {
    $this->postJson(route('api.chat.send'), [
        'session_id' => 's',
        'message' => '',
    ])->assertStatus(422);
});

it('returns 502 when Dialogflow returns an API error', function (): void {
    config()->set('services.dialogflow.project_id', 'p');
    config()->set('services.dialogflow.agent_id', 'a');
    config()->set('services.dialogflow.credentials_path', $this->fakeKeyFile);

    $status = (new Status)->setCode(500)->setMessage('boom');
    $this->fake->shouldReceive('detectIntent')->once()
        ->andThrow(new ApiException('boom', 500, 'UNKNOWN'));
    $this->fake->shouldReceive('close')->once()->andReturnNull();

    $this->postJson(route('api.chat.send'), [
        'session_id' => 's',
        'message' => 'hi',
    ])->assertStatus(502);
});

it('returns 502 when Dialogflow raises a validation error', function (): void {
    config()->set('services.dialogflow.project_id', 'p');
    config()->set('services.dialogflow.agent_id', 'a');
    config()->set('services.dialogflow.credentials_path', $this->fakeKeyFile);

    $this->fake->shouldReceive('detectIntent')->once()
        ->andThrow(new ValidationException('bad'));

    $this->postJson(route('api.chat.send'), [
        'session_id' => 's',
        'message' => 'hi',
    ])->assertStatus(502);
});

it('returns history for a session id', function (): void {
    ChatMessage::factory()->count(3)->create(['session_id' => 'sess-1']);

    $this->getJson(route('api.chat.history', 'sess-1'))
        ->assertSuccessful()
        ->assertJsonCount(3, 'messages');
});

it('rejects the interview chat without a submission_id', function (): void {
    $this->postJson(route('api.chat.interview'), [
        'session_id' => 's',
        'message' => 'hi',
    ])->assertStatus(422)
        ->assertJsonPath('errors.submission_id.0', 'The submission_id field is required.');
});

it('rejects the interview chat when the submission_id does not exist', function (): void {
    $this->postJson(route('api.chat.interview'), [
        'session_id' => 's',
        'message' => 'hi',
        'submission_id' => 999999,
    ])->assertStatus(422)
        ->assertJsonValidationErrors('submission_id');
});

it('persists interview messages with their submission_id', function (): void {
    config()->set('services.dialogflow.project_id', 'p');
    config()->set('services.dialogflow.agent_id', 'a');
    config()->set('services.dialogflow.credentials_path', $this->fakeKeyFile);
    // The interview agent has its own config in services.dialogflow.interview;
    // set it explicitly so isConfigured() doesn't try to validate the real
    // keyfile baked into .env.
    config()->set('services.dialogflow.interview.project_id', 'p');
    config()->set('services.dialogflow.interview.agent_id', 'a');
    config()->set('services.dialogflow.interview.credentials_path', $this->fakeKeyFile);

    $this->fake->shouldReceive('detectIntent')->once()
        ->andReturn(fakeDetectIntentResponse('Welcome to the interview.'));
    $this->fake->shouldReceive('close')->once()->andReturnNull();

    $submission = FormSubmission::create(['data' => ['full_name' => 'Alice']]);

    $this->postJson(route('api.chat.interview'), [
        'session_id' => 'sess-A',
        'message' => 'hello',
        'submission_id' => $submission->id,
    ])->assertSuccessful();

    $messages = ChatMessage::query()
        ->where('session_id', 'sess-A')
        ->orderBy('id')
        ->get();

    expect($messages)->toHaveCount(2);
    expect($messages->first()->submission_id)->toBe($submission->id);
    expect($messages->first()->mode)->toBe('interview');
    expect($messages->last()->submission_id)->toBe($submission->id);
});

it('does not leak interview messages across submissions in history', function (): void {
    // Two submissions sharing a session id (the pre-fix bug): the chat panel
    // would hydrate both. The history endpoint must filter by submission_id
    // and mode when the client passes them, so a different submission's
    // transcript never appears in another submission's chat.
    $s1 = FormSubmission::create(['data' => ['full_name' => 'Alice']]);
    $s2 = FormSubmission::create(['data' => ['full_name' => 'Bob']]);

    ChatMessage::create([
        'session_id' => 'shared-session',
        'submission_id' => $s1->id,
        'mode' => 'interview',
        'role' => ChatRole::User,
        'content' => 'Alice message',
    ]);
    ChatMessage::create([
        'session_id' => 'shared-session',
        'submission_id' => $s2->id,
        'mode' => 'interview',
        'role' => ChatRole::User,
        'content' => 'Bob message',
    ]);

    // Asking for submission 1's interview history returns only Alice's.
    $this->getJson(route('api.chat.history', ['shared-session', 'submission_id' => $s1->id, 'mode' => 'interview']))
        ->assertSuccessful()
        ->assertJsonCount(1, 'messages')
        ->assertJsonPath('messages.0.content', 'Alice message');

    // Asking for submission 2's interview history returns only Bob's.
    $this->getJson(route('api.chat.history', ['shared-session', 'submission_id' => $s2->id, 'mode' => 'interview']))
        ->assertSuccessful()
        ->assertJsonCount(1, 'messages')
        ->assertJsonPath('messages.0.content', 'Bob message');
});

it('does not leak registration messages into an interview history request', function (): void {
    $submission = FormSubmission::create(['data' => ['full_name' => 'Alice']]);

    ChatMessage::create([
        'session_id' => 'sess-1',
        'submission_id' => null,
        'mode' => 'registration',
        'role' => ChatRole::User,
        'content' => 'pre-submit chat',
    ]);
    ChatMessage::create([
        'session_id' => 'sess-1',
        'submission_id' => $submission->id,
        'mode' => 'interview',
        'role' => ChatRole::User,
        'content' => 'interview message',
    ]);

    $this->getJson(route('api.chat.history', ['sess-1', 'submission_id' => $submission->id, 'mode' => 'interview']))
        ->assertSuccessful()
        ->assertJsonCount(1, 'messages')
        ->assertJsonPath('messages.0.content', 'interview message');
});

it('rejects an unknown mode on the history endpoint', function (): void {
    $this->getJson(route('api.chat.history', ['sess-1', 'mode' => 'something-else']))
        ->assertStatus(422)
        ->assertJsonValidationErrors('mode');
});
