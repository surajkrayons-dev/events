<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Event;
use App\Support\EventCatalog;
use App\Support\RegistrationFields;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class EventAdminController extends Controller
{
    public function index(Request $request)
    {
        $filter = $request->query('company');
        $company = is_string($filter) ? Company::where('slug', $filter)->first() : null;
        $events = Event::with('company')->withCount('registrations')
            ->when($company, fn ($query) => $query->whereBelongsTo($company))
            ->latest('id')->paginate(15)->withQueryString();

        return view('events.index', ['section' => 'events', 'events' => $events, 'filterCompany' => $company, 'company' => null]);
    }

    public function create(Request $request)
    {
        return view('events.builder', [
            'company' => null,
            'event' => null,
            'companies' => Company::orderBy('name')->get(),
            'selectedCompany' => $request->query('company'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate(['company_id' => ['required', 'integer', 'exists:companies,id']]);
        $company = Company::findOrFail($data['company_id']);
        $details = $this->details($request);
        $slug = rtrim(Str::limit(Str::slug($details['title']), 72, ''), '-') ?: 'event';
        $assign = $request->boolean('assign_sub_admin', true);
        $event = DB::transaction(function () use ($company, $details, $slug, $assign) {
            $event = $company->events()->create([
                ...$details,
                'slug' => $slug.'-'.bin2hex(random_bytes(5)),
                'published_at' => $details['published_at'] ? now() : null,
            ]);

            if ($assign) {
                $company->admin?->events()->attach($event->id);
            }

            return $event;
        }, attempts: 3);

        return redirect()->route('platform.events.edit', [$company, $event])->with('status', 'Event created.');
    }

    public function edit(Company $company, Event $event)
    {
        return view('events.builder', compact('company', 'event'));
    }

    public function update(Request $request, Company $company, Event $event)
    {
        $version = (int) $request->validate(['version' => ['required', 'integer', 'min:1']])['version'];
        $details = $this->details($request);

        DB::transaction(function () use ($company, $event, $details, $version) {
            $current = $event->newQuery()->lockForUpdate()->findOrFail($event->id);

            if ($current->version !== $version) {
                throw new HttpResponseException(redirect()->route('platform.events.edit', [$company, $event])
                    ->withErrors(['version' => 'Another update was saved. Review the current event before making more changes.']));
            }

            $current->fill([
                ...$details,
                'published_at' => $details['published_at'] ? ($current->published_at ?? now()) : null,
                'version' => $current->version + 1,
            ])->save();
        }, attempts: 3);

        return redirect()->route('platform.events.edit', [$company, $event])->with('status', 'Event and registration form saved.');
    }

    public function preview(Company $company, Event $event)
    {
        return view('registration.form', ['company' => $company, 'event' => $event, 'preview' => true]);
    }

    private function details(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:140'],
            'type' => ['required', 'string', Rule::in(array_keys(EventCatalog::types()))],
            'custom_type' => ['exclude_unless:type,other', 'required', 'string', 'max:80'],
            'format' => ['required', 'string', Rule::in(array_keys(EventCatalog::FORMATS))],
            'description' => ['nullable', 'string', 'max:2400'],
            'venue' => ['nullable', 'string', 'max:180'],
            'starts_at' => ['nullable', 'date_format:Y-m-d\TH:i'],
            'timezone' => ['required', 'string', 'timezone'],
            'visibility' => ['required', Rule::in(['draft', 'published'])],
            ...RegistrationFields::definitionRules(),
        ]);

        return [
            'title' => $data['title'],
            'type' => $data['type'],
            'custom_type' => $data['custom_type'] ?? null,
            'format' => $data['format'],
            'description' => $data['description'] ?? null,
            'venue' => $data['venue'] ?? null,
            'starts_at' => isset($data['starts_at']) ? Carbon::createFromFormat('!Y-m-d\TH:i', $data['starts_at'], $data['timezone'])->utc() : null,
            'timezone' => $data['timezone'],
            'form_fields' => RegistrationFields::definition($data['fields'] ?? []),
            'published_at' => $data['visibility'] === 'published',
        ];
    }
}
