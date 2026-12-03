<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Support\RegistrationFields;
use BaconQrCode\Renderer\GDLibRenderer;
use BaconQrCode\Writer;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RegistrationController extends Controller
{
    public function index(Company $company)
    {
        $events = $company->events()->whereNotNull('published_at')->latest('id')->paginate(15);

        return view('registration.index', compact('company', 'events'));
    }

    public function create(Company $company, Event $event)
    {
        abort_if($event->published_at === null, 404);

        return response()->view('registration.form', [
            'company' => $company,
            'event' => $event,
            'submissionKey' => bin2hex(random_bytes(16)),
            'preview' => false,
        ])->header('Cache-Control', 'no-store');
    }

    public function store(Request $request, Company $company, Event $event)
    {
        $request->merge(['registration_event' => $event->id]);
        $identity = $request->validate([
            'version' => ['required', 'integer', 'min:1'],
            'submission_key' => ['required', 'string', 'regex:/\A[0-9a-f]{32}\z/'],
        ]);

        $registration = DB::transaction(function () use ($request, $company, $event, $identity) {
            $current = $event->newQuery()->lockForUpdate()->findOrFail($event->id);
            $existing = $current->registrations()->where('submission_key', $identity['submission_key'])->first();
            if ($existing) {
                return $existing;
            }

            abort_if($current->published_at === null, 404);
            if ($current->version !== (int) $identity['version']) {
                throw new HttpResponseException(redirect()->route('registration.create', [$company, $event])
                    ->withErrors(['version' => 'The registration form changed. Please review the updated fields and submit again.']));
            }

            return $current->registrations()->create([
                ...RegistrationFields::answers($request, $current),
                'submission_key' => $identity['submission_key'],
                'reference' => bin2hex(random_bytes(16)),
            ]);
        }, attempts: 3);

        return redirect()->route('registration.pass', [$company, $event, $registration->reference], 303);
    }

    public function pass(Company $company, Event $event, string $reference)
    {
        $pass = $this->findPass($event, $reference);

        return response()->view('registration.pass', compact('company', 'event', 'pass'))
            ->header('Cache-Control', 'private, no-store')->header('Referrer-Policy', 'no-referrer');
    }

    public function qr(Company $company, Event $event, string $reference)
    {
        $pass = $this->findPass($event, $reference);
        $qrUrl = route('company.check-in.index', [$company, 'code' => $pass->reference]);

        return response((new Writer(new GDLibRenderer(420, 4)))->writeString($qrUrl), 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function findPass(Event $event, string $reference): EventRegistration
    {
        return $event->registrations()->where('reference', $reference)->firstOrFail();
    }
}
