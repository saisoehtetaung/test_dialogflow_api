<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRegistrationRequest;
use App\Models\FormField;
use App\Models\FormSubmission;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class RegistrationController extends Controller
{
    public function show(): View
    {
        $fields = FormField::query()->active()->ordered()->get();

        return view('registration.show', compact('fields'));
    }

    public function store(StoreRegistrationRequest $request): RedirectResponse
    {
        $data = $request->validated()['data'] ?? [];

        $submission = FormSubmission::create([
            'data' => $data,
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 512),
        ]);

        // Stash the most recent submission id in the session so the thanks page
        // (which has no path param) can offer the interview CTA without
        // embedding the id in the URL.
        session(['latest_submission_id' => $submission->id]);

        return redirect()->route('register.thanks');
    }

    public function thanks(): View
    {
        $submissionId = session()->pull('latest_submission_id');
        $submission = $submissionId ? FormSubmission::find($submissionId) : null;

        return view('registration.thanks', [
            'submission' => $submission,
        ]);
    }

    public function interview(int $submission): View
    {
        $submissionModel = FormSubmission::findOrFail($submission);

        return view('registration.interview', [
            'submission' => $submissionModel,
        ]);
    }
}
