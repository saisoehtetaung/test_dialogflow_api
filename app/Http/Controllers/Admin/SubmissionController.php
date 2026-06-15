<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ChatMessage;
use App\Models\FormSubmission;
use Illuminate\View\View;

class SubmissionController extends Controller
{
    public function index(): View
    {
        $submissions = FormSubmission::query()
            ->withCount([
                'chatMessages as interview_message_count' => fn ($q) => $q->where('mode', 'interview'),
                'chatMessages as registration_message_count' => fn ($q) => $q->where('mode', 'registration'),
            ])
            ->latest('id')
            ->paginate(20);

        return view('admin.submissions.index', [
            'submissions' => $submissions,
        ]);
    }

    public function interview(FormSubmission $submission): View
    {
        $messages = ChatMessage::query()
            ->where('submission_id', $submission->id)
            ->where('mode', 'interview')
            ->orderBy('id')
            ->get();

        $registrationChat = ChatMessage::query()
            ->where('submission_id', $submission->id)
            ->where('mode', 'registration')
            ->orderBy('id')
            ->get();

        // Transcript stats shown in the summary bar and the top-intents chips.
        $assistantTurns = $messages->where('role.value', 'assistant');
        $userTurns = $messages->where('role.value', 'user');
        $confidences = $messages
            ->pluck('metadata')
            ->filter()
            ->map(fn ($m) => $m['match_confidence'] ?? null)
            ->filter(fn ($c) => $c !== null)
            ->values();
        $intents = $messages
            ->pluck('metadata')
            ->filter()
            ->map(fn ($m) => $m['intent'] ?? null)
            ->filter()
            ->unique()
            ->values();
        $stats = [
            'turns' => $messages->count(),
            'user_turns' => $userTurns->count(),
            'assistant_turns' => $assistantTurns->count(),
            'avg_confidence' => $confidences->isNotEmpty() ? (float) $confidences->average() : null,
            'intents' => $intents,
            'started_at' => $messages->first()?->created_at,
            'ended_at' => $messages->last()?->created_at,
        ];

        return view('admin.submissions.interview', [
            'submission' => $submission,
            'messages' => $messages,
            'registrationChat' => $registrationChat,
            'stats' => $stats,
        ]);
    }
}
