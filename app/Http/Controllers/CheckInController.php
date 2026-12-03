<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\EventRegistration;
use Illuminate\Http\Request;

class CheckInController extends Controller
{
    public function index(Request $request, Company $company)
    {
        $event = $request->query('event');
        abort_if($event !== null && ! is_string($event), 404);
        $entryEvents = $request->user()->accessibleEvents()
            ->where('events.company_id', $company->id)->orderBy('events.title')->get(['events.id', 'events.title', 'events.slug']);
        $selectedEvent = $event === null ? null : $entryEvents->firstWhere('slug', $event);
        abort_if($event !== null && ! $selectedEvent, 404);
        $input = $request->query('code');
        $code = $this->passCode(is_string($input) ? $input : '');
        $pass = preg_match('/\A[0-9a-f]{32}\z/', $code)
            ? $this->passes($request, $company)->where('reference', $code)
                ->when($event, fn ($query) => $query->whereHas('event', fn ($query) => $query->where('slug', $event)))->first()
            : null;
        $prefix = $request->routeIs('platform.*') ? 'platform' : 'company';

        return response()->view('events.check-in', compact('company', 'input', 'pass', 'prefix', 'event', 'selectedEvent', 'entryEvents'))
            ->header('Referrer-Policy', 'no-referrer');
    }

    public function store(Request $request, Company $company)
    {
        $data = $request->validate([
            'reference' => ['required', 'string', 'max:800'],
            'event' => ['nullable', 'string', 'max:100'],
        ]);
        $reference = $this->passCode($data['reference']);
        $request->merge(['reference' => $reference]);
        $request->validate(['reference' => ['required', 'regex:/\A[0-9a-f]{32}\z/']]);

        $pass = $this->passes($request, $company)->where('reference', $reference)->firstOrFail();
        abort_if(isset($data['event']) && $pass->event->slug !== $data['event'], 404);
        $time = now();
        // The conditional update lets only one scanner grant entry for a pass.
        $checkedIn = $this->passes($request, $company)->whereKey($pass->id)->whereNull('checked_in_at')
            ->update(['checked_in_at' => $time]);
        $status = $checkedIn ? 'Entry granted' : 'Already checked in';
        if ($request->expectsJson()) {
            $registeredTime = $checkedIn ? $time : $this->passes($request, $company)->findOrFail($pass->id)->checked_in_at;

            return response()->json([
                'granted' => (bool) $checkedIn,
                'message' => $status,
                'attendee' => $pass->attendee_name,
                'event' => $pass->event->title,
                'time' => $registeredTime?->copy()->setTimezone($pass->event->timezone)->format('j M Y · g:i A T'),
            ]);
        }
        $route = $request->routeIs('platform.*') ? 'platform.check-in.index' : 'company.check-in.index';

        return redirect()->route($route, [$company, 'code' => $reference, 'event' => $data['event'] ?? null])
            ->with('status', $checkedIn ? 'Check-in recorded.' : 'This pass was already checked in.');
    }

    private function passes(Request $request, Company $company)
    {
        return EventRegistration::with('event')->whereHas('event', fn ($query) => $query->whereBelongsTo($company))
            ->whereIn('event_id', $request->user()->accessibleEvents()->select('events.id'));
    }

    private function passCode(string $input): string
    {
        $input = trim($input);
        // USB scanners may type the full QR URL. Read its code without opening the URL.
        if (filter_var($input, FILTER_VALIDATE_URL)) {
            parse_str((string) parse_url($input, PHP_URL_QUERY), $query);
            $input = is_string($query['code'] ?? null) ? $query['code'] : '';
        }

        return strtolower(trim($input));
    }
}
