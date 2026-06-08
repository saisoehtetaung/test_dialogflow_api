<?php

namespace App\Support;

class ChatResponseCleaner
{
    /**
     * Dialogflow သို့ ပို့သော internal context/history ကို user-facing စာသားထဲမှ ဖယ်ရှားသည်။
     */
    public static function stripInternalContext(string $text): string
    {
        $text = preg_replace('/\[context[^\]]*\]\s*/u', '', $text) ?? $text;
        $text = preg_replace('/\[mode=(?:start|continue)\]\s*/u', '', $text) ?? $text;
        $text = preg_replace('/\[recent_history\][\s\S]*?\[\/recent_history\]\s*/u', '', $text) ?? $text;
        $text = str_replace('__conversation_start__', '', $text);
        $text = preg_replace("/\n{3,}/", "\n\n", $text) ?? $text;

        return trim($text);
    }

    /**
     * Playbook က user query ကို response bubble ထဲ ပြန်ထည့်တာကို ဖယ်ရှားသည်။
     */
    public static function stripEchoedUserQuery(string $text, string $userQuery): string
    {
        $text = trim($text);
        $userQuery = trim($userQuery);

        if ($userQuery === '' || $userQuery === '__conversation_start__') {
            return $text;
        }

        if (str_starts_with($text, $userQuery)) {
            $text = trim(substr($text, strlen($userQuery)));
        }

        $lines = explode("\n", $text);
        if ($lines !== [] && trim($lines[0]) === $userQuery) {
            array_shift($lines);
            $text = trim(implode("\n", $lines));
        }

        return trim($text);
    }
}
