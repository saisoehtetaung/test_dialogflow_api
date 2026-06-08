<?php

namespace Tests\Unit;

use App\Dao\QaMessageDao;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\QaMessage;
use App\Services\VisitorProfileToolService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VisitorProfileToolServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_visitor_profile_with_recent_messages(): void
    {
        $event = Event::query()->create([
            'name' => 'JFEX SUMMER',
            'slug' => 'jfex-test',
            'description' => 'Test event',
        ]);

        $registration = EventRegistration::query()->create([
            'event_id' => $event->id,
            'name' => 'Aung',
            'email' => 'aung@example.com',
            'occupation' => 'student',
            'session_token' => 'token-abc',
            'registered_at' => now(),
        ]);

        QaMessage::query()->create([
            'event_registration_id' => $registration->id,
            'role' => 'agent',
            'content' => 'မင်္ဂလာပါ',
        ]);

        QaMessage::query()->create([
            'event_registration_id' => $registration->id,
            'role' => 'user',
            'content' => 'ပြပွဲ ဘယ်နေရာလဲ?',
        ]);

        $service = new VisitorProfileToolService(new QaMessageDao);
        $profile = $service->getVisitorProfile($event, $registration);

        $this->assertSame('Aung', $profile['visitor']['name']);
        $this->assertSame('student', $profile['visitor']['occupation']);
        $this->assertSame('JFEX SUMMER', $profile['event']['name']);
        $this->assertSame(2, $profile['message_count']);
        $this->assertFalse($profile['is_new_conversation']);
        $this->assertCount(2, $profile['recent_messages']);
        $this->assertSame('agent', $profile['recent_messages'][0]['role']);
        $this->assertSame('user', $profile['recent_messages'][1]['role']);
    }

    public function test_marks_new_conversation_when_no_messages(): void
    {
        $event = Event::query()->create([
            'name' => 'Demo Expo',
            'slug' => 'demo-expo',
            'description' => 'Test',
        ]);

        $registration = EventRegistration::query()->create([
            'event_id' => $event->id,
            'name' => 'May',
            'email' => 'may@example.com',
            'occupation' => 'Sole proprietor',
            'session_token' => 'token-def',
            'registered_at' => now(),
        ]);

        $service = new VisitorProfileToolService(new QaMessageDao);
        $profile = $service->getVisitorProfile($event, $registration);

        $this->assertSame(0, $profile['message_count']);
        $this->assertTrue($profile['is_new_conversation']);
        $this->assertSame([], $profile['recent_messages']);
    }
}
