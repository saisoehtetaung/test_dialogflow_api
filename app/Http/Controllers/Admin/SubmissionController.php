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

        return view('admin.submissions.interview', [
            'submission' => $submission,
            'messages' => $messages,
            'registrationChat' => $registrationChat,
        ]);
    }
}
