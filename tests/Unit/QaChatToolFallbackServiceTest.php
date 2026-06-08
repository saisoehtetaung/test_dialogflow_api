<?php

namespace Tests\Unit;

use App\Services\QaChatToolFallbackService;
use Tests\TestCase;

class QaChatToolFallbackServiceTest extends TestCase
{
    public function test_detects_weak_playbook_answers(): void
    {
        $service = app(QaChatToolFallbackService::class);

        $this->assertTrue($service->isWeakAnswer("I'm sorry, I don't have information about any booths for this event."));
        $this->assertTrue($service->isWeakAnswer('တောင်းပန်ပါတယ်၊ Booth list ကို မရရှိသေးပါဘူး။'));
        $this->assertTrue($service->isWeakAnswer('Sorry something went wrong, can you repeat?'));
        $this->assertFalse($service->isWeakAnswer('Here are the booths at this event:'));
    }

    public function test_detects_booth_list_intent(): void
    {
        $service = app(QaChatToolFallbackService::class);

        $this->assertSame('list_booths', $service->detectIntent('booth list'));
        $this->assertSame('list_booths', $service->detectIntent('booth list တွေ ပြပေးပါ'));
    }

    public function test_detects_vip_as_event_info_intent(): void
    {
        $service = app(QaChatToolFallbackService::class);

        $this->assertSame(
            'event_info',
            $service->detectIntent('VIP လက်မှတ် ဆိုတာ ဘယ်လိုမျိုးလည်း'),
        );
    }

    public function test_should_replace_when_playbook_defers_tool_result(): void
    {
        $service = app(QaChatToolFallbackService::class);

        $this->assertTrue($service->shouldReplacePlaybookAnswer(
            'booth list တွေ ပြပေးပါ',
            'တောင်းပန်ပါတယ်၊ Booth list ကို မရရှိသေးပါဘူး။',
        ));

        $this->assertTrue($service->shouldReplacePlaybookAnswer(
            'booth list',
            'ပွဲထဲမှာရှိတဲ့ career နဲ့ ပတ်သက်တဲ့ ပြခန်းတွေကို ရှာဖွေပေးနေပါတယ်။ ခဏလေးစောင့်ပေးပါနော်။',
        ));

        $this->assertFalse($service->shouldReplacePlaybookAnswer(
            'booth list',
            "Here are the booths at this event:\n- Booth A (Hall A)\n- Booth B (Hall B)",
        ));
    }
}
