<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Event;
use App\Models\EventRegistration;
use Illuminate\Http\Request;

class WorkspaceController extends Controller
{
    public function platform()
    {
        return view('platform.dashboard', [
            'companyCount' => Company::count(),
            'eventCount' => Event::count(),
            'registrationCount' => EventRegistration::count(),
            'checkInCount' => EventRegistration::whereNotNull('checked_in_at')->count(),
            'events' => Event::with('company')->latest('id')->limit(5)->get(),
        ]);
    }

    public function show(Request $request, Company $company)
    {
        $user = $request->user();
        if ($user->isEntryOnly()) {
            abort_if($request->header('X-Workspace-Search') === '1', 403);

            return redirect()->route('company.check-in.index', $company);
        }
        $eventCount = $user->accessibleEvents()->count();
        $registrations = EventRegistration::whereIn('event_id', $user->accessibleEvents()->select('events.id'));
        $registrationCount = (clone $registrations)->count();
        $checkInCount = $registrations->whereNotNull('checked_in_at')->count();
        $input = $request->query('q', '');
        $search = is_string($input) ? mb_substr(trim($input), 0, 100) : '';
        $events = $user->accessibleEvents()
            ->when($search !== '', fn ($query) => $query->where('title', 'like', '%'.addcslashes($search, '%_\\').'%'))
            ->latest('events.id')->limit(12)->get();

        if ($request->header('X-Workspace-Search') === '1') {
            return response()->view('company.event-results', compact('company', 'events', 'eventCount'))
                ->header('Cache-Control', 'private, no-store');
        }

        return view('company.dashboard', [
            'company' => $company,
            'eventCount' => $eventCount,
            'registrationCount' => $registrationCount,
            'checkInCount' => $checkInCount,
            'events' => $events,
            'search' => $search,
        ]);
    }
}
