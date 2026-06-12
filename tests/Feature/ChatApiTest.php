<?php

use App\Services\DialogflowAgent;
use App\Services\DialogflowService;
use Google\ApiCore\ApiException;
use Google\Cloud\Dialogflow\Cx\V3\DetectIntentResponse;
use Google\Cloud\Dialogflow\Cx\V3\Intent;
use Google\Cloud\Dialogflow\Cx\V3\QueryResult;
use Google\Cloud\Dialogflow\Cx\V3\ResponseMessage;
use Google\Cloud\Dialogflow\Cx\V3\ResponseMessage\Text;
use Google\Rpc\Status;
use Mockery as M;

function fakeDetectIntentResponse(string $reply, ?string $intentName = 'Greeting', float $confidence = 0.92): DetectIntentResponse
{
    $text = (new Text())->setText([$reply]);
    $message = (new ResponseMessage())->setText($text);

    $result = (new QueryResult())
        ->setResponseMessages([$message])
        ->setIntentDetectionConfidence($confidence)
        ->setIntent((new Intent())->setDisplayName($intentName ?? ''));

    return (new DetectIntentResponse())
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
    \App\Models\FormField::factory()->create(['name' => 'full_name', 'type' => \App\Enums\FieldType::Text, 'required' => true]);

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

    $status = (new Status())->setCode(500)->setMessage('boom');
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
        ->andThrow(new \Google\ApiCore\ValidationException('bad'));

    $this->postJson(route('api.chat.send'), [
        'session_id' => 's',
        'message' => 'hi',
    ])->assertStatus(502);
});

it('returns history for a session id', function (): void {
    \App\Models\ChatMessage::factory()->count(3)->create(['session_id' => 'sess-1']);

    $this->getJson(route('api.chat.history', 'sess-1'))
        ->assertSuccessful()
        ->assertJsonCount(3, 'messages');
});
