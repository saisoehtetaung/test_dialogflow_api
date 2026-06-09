<?php

namespace App\Dao;

use App\Models\VisitorIntent;

class VisitorIntentDao
{
    /**
     * @param  array{
     *     top_interests: array<int, string>,
     *     interest_matrix_percentages: array<string, int|float>,
     *     visit_purpose: string,
     *     buying_stage: string,
     *     key_topics_inquired: array<int, string>,
     *     overall_summary: string
     * }  $data
     */
    public function upsertBySessionId(string $sessionId, array $data): VisitorIntent
    {
        return VisitorIntent::query()->updateOrCreate(
            ['session_id' => $sessionId],
            [
                'top_interests' => $data['top_interests'],
                'interest_matrix_percentages' => $data['interest_matrix_percentages'],
                'visit_purpose' => $data['visit_purpose'],
                'buying_stage' => $data['buying_stage'],
                'key_topics_inquired' => $data['key_topics_inquired'],
                'overall_summary' => $data['overall_summary'],
            ],
        );
    }
}
