<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VisitorIntent extends Model
{
    protected $fillable = [
        'session_id',
        'top_interests',
        'interest_matrix_percentages',
        'visit_purpose',
        'buying_stage',
        'key_topics_inquired',
        'overall_summary',
    ];

    protected function casts(): array
    {
        return [
            'top_interests' => 'array',
            'interest_matrix_percentages' => 'array',
            'key_topics_inquired' => 'array',
        ];
    }
}
