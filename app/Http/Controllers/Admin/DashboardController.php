<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booth;
use App\Models\Event;
use App\Models\FormField;
use App\Models\FormSubmission;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $stats = [
            'events' => Event::query()->count(),
            'booths' => Booth::query()->count(),
            'fields' => FormField::query()->count(),
            'active_fields' => FormField::query()->where('is_active', true)->count(),
            'submissions' => FormSubmission::query()->count(),
        ];

        $recentSubmissions = FormSubmission::query()
            ->latest()
            ->limit(5)
            ->get();

        return view('admin.dashboard', compact('stats', 'recentSubmissions'));
    }
}
