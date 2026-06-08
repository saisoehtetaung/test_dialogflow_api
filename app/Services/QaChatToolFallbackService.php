<?php

namespace App\Services;

use App\Models\Event;

/**
 * Dialogflow Playbook က tool data ကို answer ထဲ မသုံးတတ်သေးသောအခါ local tool fallback။
 * Playbook က tool ကို response ပြီးမှ ခေါ်သောအခါ (post-response tool) လည်း DB ကနေ ချက်ချင်း ဖြေသည်။
 */
class QaChatToolFallbackService
{
    public function __construct(
        private readonly BoothToolService $boothToolService,
        private readonly EventToolService $eventToolService,
    ) {}

    public function isWeakAnswer(string $answer): bool
    {
        $normalized = strtolower(trim($answer));

        if ($normalized === '') {
            return true;
        }

        $patterns = [
            "don't have",
            'do not have',
            'cannot access',
            'can not access',
            'no information',
            'not readily available',
            'provide the event id',
            'without knowing the event',
            'something went wrong',
            'sorry something went wrong',
            'can you repeat',
            // Burmese — playbook က tool မရေးဘဲ ပြန်တဲ့ pattern များ
            'မရရှိ',
            'မရှိပါ',
            'မသိပါ',
            'တောင်းပန်',
            'ခဏလေး',
            'စောင့်ပေး',
            'ရှာဖွေပေးနေ',
        ];

        foreach ($patterns as $pattern) {
            if (str_contains($normalized, strtolower($pattern)) || mb_stripos($answer, $pattern) !== false) {
                return true;
            }
        }

        return false;
    }

    /**
     * Playbook answer ကို local DB tool result နဲ့ အစားထိုးသင့်လား။
     * Tool က response ပြီးမှ ခေါ်သောအခါ (post-response) မှာလည်း true ဖြစ်နိုင်သည်။
     */
    public function shouldReplacePlaybookAnswer(string $question, string $answer): bool
    {
        $intent = $this->detectIntent($question);

        if ($intent === 'unknown') {
            return false;
        }

        if ($this->isWeakAnswer($answer) || $this->isDeferredAnswer($answer)) {
            return true;
        }

        return ! $this->answerSatisfiesIntent($answer, $intent);
    }

    public function resolveAnswer(Event $event, string $question): ?string
    {
        $intent = $this->detectIntent($question);

        return match ($intent) {
            'list_booths' => $this->formatBoothList(
                $this->boothToolService->listBooths($event),
            ),
            'event_info' => $this->formatEventInfo(
                $this->eventToolService->getEventInfo($event),
            ),
            'search_booth' => $this->formatBoothSearch(
                $this->boothToolService->searchBooths($event, $this->extractSearchQuery($question)),
            ),
            default => null,
        };
    }

    public function detectIntent(string $question): string
    {
        $q = strtolower(trim($question));

        if (preg_match('/\b(booth list|list booth|all booth|exhibitor|booth directory)\b/u', $q)) {
            return 'list_booths';
        }

        if (preg_match('/(booth|ပြခန်း).*(စာရင်း|list|ပြပေး)/u', $question)) {
            return 'list_booths';
        }

        if (preg_match('/\b(event info|venue|schedule|when does|what event|about this event|event detail)\b/u', $q)) {
            return 'event_info';
        }

        if (preg_match('/(ပြပွဲ|event).*(နေရာ|venue|location|ဘယ်နေရာ|အချိန်|ရက်စွဲ)/u', $question)) {
            return 'event_info';
        }

        if (preg_match('/(vip|လက်မှတ်|seminar|ဆွေးနွေးပွဲ|register|မှတ်ပုံတင်|b2b)/ui', $question)) {
            return 'event_info';
        }

        if (preg_match('/\b(where is|find booth|locate|which hall|booth location)\b/u', $q)) {
            return 'search_booth';
        }

        if (preg_match('/(career|product|technology|sake|matcha|whisky|logistics).*(booth|ပြခန်း)/ui', $question)) {
            return 'search_booth';
        }

        if (str_contains($q, 'booth') || str_contains($question, 'ပြခန်း')) {
            return 'search_booth';
        }

        return 'unknown';
    }

    private function isDeferredAnswer(string $answer): bool
    {
        $markers = [
            'ရှာဖွေပေးနေ',
            'ခဏလေးစောင့်',
            'ခဏစောင့်',
            'စောင့်ပေးပါ',
            'မရရှိသေးပါ',
            'still searching',
            'let me find',
            'looking for',
        ];

        foreach ($markers as $marker) {
            if (mb_stripos($answer, $marker) !== false) {
                return true;
            }
        }

        return false;
    }

    private function answerSatisfiesIntent(string $answer, string $intent): bool
    {
        return match ($intent) {
            'list_booths' => $this->looksLikeBoothList($answer),
            'event_info' => preg_match('/venue:|starts:|ends:|description:|နေရာ|ရက်စွဲ|tokyo|big sight/i', $answer) === 1,
            'search_booth' => preg_match('/booth code|is at |floor_zone|PS-|JFE-|IFL-|zone/i', $answer) === 1
                || preg_match('/\b[A-Z]{2,}-\d{2}\b/', $answer) === 1,
            default => true,
        };
    }

    private function looksLikeBoothList(string $answer): bool
    {
        if (preg_match('/^-\s/m', $answer) === 1) {
            return true;
        }

        if (substr_count($answer, "\n- ") >= 2) {
            return true;
        }

        return preg_match('/here are the booths|booth code|PS-\d|JFE-\d|IFL-\d/i', $answer) === 1;
    }

    private function extractSearchQuery(string $question): string
    {
        $query = preg_replace(
            '/\b(where is|find|locate|the|a|an|booth|booths|please|\?)\b/ui',
            ' ',
            $question,
        );

        $query = preg_replace(
            '/(ပြခန်း|ပြပေး|အကြောင်း|နဲ့|နှင့်|တွေ|ကို|ပြပေးပါ|ပြောပြပေးပါ)/u',
            ' ',
            (string) $query,
        );

        $query = trim(preg_replace('/\s+/', ' ', (string) $query));

        return $query !== '' ? $query : $question;
    }

    /**
     * @param  array{booths: list<array<string, mixed>>}  $data
     */
    private function formatBoothList(array $data): string
    {
        $booths = $data['booths'] ?? [];

        if ($booths === []) {
            return 'No booths are listed for this event.';
        }

        $lines = ['Here are the booths at this event:'];

        foreach ($booths as $booth) {
            $location = trim(($booth['floor_zone'] ?? '').' '.($booth['code'] ?? ''));
            $lines[] = sprintf(
                '- %s%s',
                $booth['name'] ?? 'Unknown',
                $location !== '' ? " ({$location})" : '',
            );
        }

        return implode("\n", $lines);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function formatEventInfo(array $data): string
    {
        $parts = [($data['name'] ?? 'This event').' details:'];

        if (! empty($data['venue'])) {
            $parts[] = 'Venue: '.$data['venue'];
        }

        if (! empty($data['starts_at'])) {
            $parts[] = 'Starts: '.$data['starts_at'];
        }

        if (! empty($data['ends_at'])) {
            $parts[] = 'Ends: '.$data['ends_at'];
        }

        if (! empty($data['description'])) {
            $parts[] = 'Description: '.$data['description'];
        }

        if (! empty($data['vip_registration_url'])) {
            $parts[] = 'VIP registration: '.$data['vip_registration_url'];
        }

        if (! empty($data['registration_url'])) {
            $parts[] = 'Visitor registration: '.$data['registration_url'];
        }

        if (! empty($data['seminar_url'])) {
            $parts[] = 'Seminars: '.$data['seminar_url'];
        }

        return implode("\n", $parts);
    }

    /**
     * @param  array{count: int, booths: list<array<string, mixed>>, query: string}  $data
     */
    private function formatBoothSearch(array $data): string
    {
        if (($data['count'] ?? 0) === 0 || ($data['booths'] ?? []) === []) {
            return 'I could not find a matching booth for "'.$data['query'].'".';
        }

        $lines = [];

        foreach ($data['booths'] as $booth) {
            $zone = $booth['floor_zone'] ?? 'unknown area';
            $code = $booth['code'] ?? 'N/A';
            $lines[] = sprintf(
                '%s is at %s, booth code %s.',
                $booth['name'] ?? 'The booth',
                $zone,
                $code,
            );
        }

        return implode("\n", $lines);
    }
}
