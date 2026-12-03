<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Event;
use Illuminate\Http\Request;

class EventWorkspaceController extends Controller
{
    public function index(Request $request, Company $company, string $section)
    {
        $query = $request->user()->accessibleEvents()->latest('events.id');
        if ($section !== 'events') {
            $query->withCount('registrations');
        }
        $events = $query->paginate(15);

        return view('events.index', compact('company', 'section', 'events'));
    }

    public function show(Request $request, Company $company, Event $event, string $section)
    {
        abort_unless($request->user()->canAccessEvent($event), 403);
        $registrations = $section === 'events' ? null : $event->registrations()->latest('id')->paginate(20);

        return view('events.detail', [
            'company' => $company,
            'section' => $section,
            'event' => $event,
            'registrations' => $registrations,
            'platform' => $request->routeIs('platform.*'),
        ]);
    }
}
