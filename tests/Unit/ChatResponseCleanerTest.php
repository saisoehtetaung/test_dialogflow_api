<?php

namespace Tests\Unit;

use App\Support\ChatResponseCleaner;
use Tests\TestCase;

class ChatResponseCleanerTest extends TestCase
{
    public function test_strips_context_prefix_from_agent_answer(): void
    {
        $raw = '[context df_session_key=reg-4 event_id=3 occupation="Sole proprietor" visitor_name="SSHA" message_count=3] '
            .'[context df_session_key=reg-4 event_id=3 occupation="Sole proprietor" visitor_name="SSHA" message_count=3] '
            .'မင်္ဂလာပါ! ပြပွဲအကြောင်း မေးပါ။';

        $clean = ChatResponseCleaner::stripInternalContext($raw);

        $this->assertSame('မင်္ဂလာပါ! ပြပွဲအကြောင်း မေးပါ။', $clean);
    }

    public function test_strips_recent_history_block(): void
    {
        $raw = "[context df_session_key=reg-1 event_id=1]\n"
            ."[recent_history]\nagent: hello\nuser: hi\n[/recent_history]\n"
            .'ဖြေကြားချက်';

        $clean = ChatResponseCleaner::stripInternalContext($raw);

        $this->assertSame('ဖြေကြားချက်', $clean);
    }

    public function test_strips_echoed_user_query(): void
    {
        $answer = "career နဲ့ ပတ်သတ်တဲ့ booth တွေ\nမင်္ဂလာပါ ssha!";

        $clean = ChatResponseCleaner::stripEchoedUserQuery($answer, 'career နဲ့ ပတ်သတ်တဲ့ booth တွေ');

        $this->assertSame('မင်္ဂလာပါ ssha!', $clean);
    }
}
