<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreBoothRequest;
use App\Http\Requests\Admin\UpdateBoothRequest;
use App\Models\Booth;
use App\Models\Event;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class BoothController extends Controller
{
    public function index(): View
    {
        $booths = Booth::query()
            ->with('event:id,name,slug')
            ->latest()
            ->paginate(15);

        return view('admin.booths.index', compact('booths'));
    }

    public function create(): View
    {
        $events = Event::query()->orderBy('name')->get(['id', 'name']);
        $preselectedEventId = (int) request()->query('event_id');

        return view('admin.booths.create', [
            'events' => $events,
            'preselectedEventId' => $preselectedEventId ?: null,
        ]);
    }

    public function store(StoreBoothRequest $request): RedirectResponse
    {
        $booth = Booth::create($request->validated());

        return redirect()
            ->route('admin.booths.show', $booth)
            ->with('status', 'Booth created.');
    }

    public function show(Booth $booth): View
    {
        $booth->load('event:id,name,slug');

        return view('admin.booths.show', compact('booth'));
    }

    public function edit(Booth $booth): View
    {
        $events = Event::query()->orderBy('name')->get(['id', 'name']);
        $preselectedEventId = $booth->event_id;

        return view('admin.booths.edit', [
            'booth' => $booth,
            'events' => $events,
            'preselectedEventId' => $preselectedEventId,
        ]);
    }

    public function update(UpdateBoothRequest $request, Booth $booth): RedirectResponse
    {
        $booth->update($request->validated());

        return redirect()
            ->route('admin.booths.show', $booth)
            ->with('status', 'Booth updated.');
    }

    public function destroy(Booth $booth): RedirectResponse
    {
        $booth->delete();

        return redirect()
            ->route('admin.booths.index')
            ->with('status', 'Booth deleted.');
    }
}
