<?php

use App\Enums\ChatRole;
use App\Models\ChatMessage;
use App\Services\DialogflowAgent;
use App\Services\DialogflowService;
use Google\Cloud\Dialogflow\Cx\V3\DetectIntentResponse;
use Google\Cloud\Dialogflow\Cx\V3\Intent;
use Google\Cloud\Dialogflow\Cx\V3\QueryResult;
use Google\Cloud\Dialogflow\Cx\V3\ResponseMessage;
use Google\Cloud\Dialogflow\Cx\V3\ResponseMessage\Text;
use Mockery as M;

function dfFakeResponse(string $reply, ?string $intentName = 'Greeting'): DetectIntentResponse
{
    $text = (new Text())->setText([$reply]);
    $message = (new ResponseMessage())->setText($text);

    $result = (new QueryResult())
        ->setResponseMessages([$message])
        ->setIntentDetectionConfidence(0.9)
        ->setIntent((new Intent())->setDisplayName($intentName ?? ''));

    return (new DetectIntentResponse())
        ->setQueryResult($result)
        ->setResponseId('r-1');
}

it('persists user + assistant messages when unconfigured', function (): void {
    config()->set('services.dialogflow.project_id', null);

    $service = app(DialogflowService::class);
    $result = $service->chat('s1', 'hi there');

    expect($result['session_id'])->toBe('s1');
    expect($result['content'])->toContain('not configured');

    expect(ChatMessage::query()->where('session_id', 's1')->where('role', ChatRole::User)->count())->toBe(1);
    expect(ChatMessage::query()->where('session_id', 's1')->where('role', ChatRole::Assistant)->count())->toBe(1);
});

it('reports unconfigured state based on credentials', function (): void {
    config()->set('services.dialogflow.project_id', null);
    config()->set('services.dialogflow.agent_id', null);
    config()->set('services.dialogflow.credentials_path', null);
    expect(app(DialogflowService::class)->isConfigured())->toBeFalse();

    // create a real, readable temp file
    $tmp = tempnam(sys_get_temp_dir(), 'df-test-');
    file_put_contents($tmp, '{}');
    config()->set('services.dialogflow.credentials_path', $tmp);
    config()->set('services.dialogflow.project_id', 'p');
    config()->set('services.dialogflow.agent_id', 'a');
    expect(app(DialogflowService::class)->isConfigured())->toBeTrue();
    @unlink($tmp);
});

it('reports missing keyfile in configurationIssue()', function (): void {
    config()->set('services.dialogflow.project_id', 'p');
    config()->set('services.dialogflow.agent_id', 'a');
    config()->set('services.dialogflow.credentials_path', '/nonexistent/path.json');

    $issue = app(DialogflowService::class)->configurationIssue();

    expect($issue)->toContain('/nonexistent/path.json');
    expect($issue)->toContain('not readable');
});

it('resolves a relative credentials path against the project root', function (): void {
    // Drop a fake keyfile in the project root and reference it by name only.
    $root = base_path();
    $name = 'df-test-'.uniqid().'.json';
    $rel = $name;
    file_put_contents($root.DIRECTORY_SEPARATOR.$rel, '{}');
    try {
        config()->set('services.dialogflow.credentials_path', $rel);
        config()->set('services.dialogflow.project_id', 'p');
        config()->set('services.dialogflow.agent_id', 'a');
        expect(app(DialogflowService::class)->isConfigured())->toBeTrue();
    } finally {
        @unlink($root.DIRECTORY_SEPARATOR.$rel);
    }
});

it('uses the injected agent when calling the real API', function (): void {
    $mock = M::mock(DialogflowAgent::class);
    $mock->shouldReceive('detectIntent')->once()->andReturn(dfFakeResponse('Hello from CX', 'Greeting'));
    $mock->shouldReceive('close')->once()->andReturnNull();

    $fakeKeyFile = tempnam(sys_get_temp_dir(), 'df-service-test-');
    file_put_contents($fakeKeyFile, '{}');

    try {
        config()->set('services.dialogflow.project_id', 'p');
        config()->set('services.dialogflow.agent_id', 'a');
        config()->set('services.dialogflow.credentials_path', $fakeKeyFile);

        $service = new DialogflowService($mock);

        $result = $service->chat('sess-9', 'hi');

        expect($result['content'])->toBe('Hello from CX');
        expect($result['intent'])->toBe('Greeting');
    } finally {
        @unlink($fakeKeyFile);
    }
});
