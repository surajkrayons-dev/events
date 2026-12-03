<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Company;
use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EventWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_platform_builds_and_publishes_a_company_specific_form(): void
    {
        $company = $this->company('acme');
        $otherCompany = $this->company('other');
        $this->actingAs($this->platformAdmin());
        $this->get(route('platform.events.create', ['company' => $company->id]))->assertOk()->assertSee('Student event')->assertSee('Add custom field');

        $this->post(route('platform.events.store'), [
            ...$this->eventInput(), 'company_id' => $company->id, 'visibility' => 'draft',
        ])->assertRedirect();
        $event = $company->events()->sole();
        $this->assertSame('student-event', $event->type);
        $this->assertSame('2026-12-15 04:30:00', $event->starts_at->format('Y-m-d H:i:s'));
        $this->get(route('platform.events.edit', [$company, $event]))->assertOk()->assertSee('Registration fields');
        $this->get(route('platform.events.preview', [$company, $event]))->assertOk()->assertSee('Form preview')->assertSee('Student ID');
        $this->get(route('registration.create', [$company, $event]))->assertNotFound();
        $this->get(route('registration.index', $company))->assertOk()->assertDontSee('Career Day');

        $this->patch(route('platform.events.update', [$company, $event]), [
            ...$this->eventInput(), 'version' => 1,
        ])->assertRedirect(route('platform.events.edit', [$company, $event]));
        $this->get(route('platform.events.edit', [$company, $event]))->assertOk()->assertSee(route('registration.create', [$company, $event]));
        $this->get(route('registration.create', [$company, $event]))->assertOk()
            ->assertSee('Career Day')->assertSee('Student ID')->assertSee('Afternoon')->assertSee('10:00 AM');
        $this->get(route('registration.index', $company))->assertOk()->assertSee('Career Day');
        $this->get(route('registration.create', [$otherCompany, $event]))->assertNotFound();
        $this->get(route('platform.events.edit', [$otherCompany, $event]))->assertNotFound();
    }

    public function test_guest_registration_validates_fields_and_issues_one_printable_qr_pass(): void
    {
        $company = $this->company('acme');
        $event = $this->publish($company);
        $this->post(route('platform.logout'));
        $url = route('registration.store', [$company, $event]);
        $input = $this->submission();

        $this->post($url, [...$input, 'answers' => [1 => 'Unknown']])->assertSessionHasErrors(['answers.0', 'answers.1']);
        $this->assertDatabaseCount('event_registrations', 0);

        $response = $this->post($url, $input)->assertStatus(303);
        $pass = $event->registrations()->sole();
        $passUrl = route('registration.pass', [$company, $event, $pass->reference]);
        $response->assertRedirect($passUrl);
        $this->post($url, $input)->assertRedirect($passUrl);
        $this->assertDatabaseCount('event_registrations', 1);
        $this->assertSame([
            ['label' => 'Student ID', 'value' => 'STD-521'],
            ['label' => 'Time slot', 'value' => 'Afternoon'],
        ], $pass->answers);
        $this->get($passUrl)->assertOk()->assertSee('Acme')->assertSee('Prisha Kumar')
            ->assertSee('Print / Save PDF')->assertDontSee('STD-521');
        $qr = $this->get(route('registration.qr', [$company, $event, $pass->reference]))->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->assertStringStartsWith("\x89PNG\r\n\x1a\n", $qr->getContent());
        $this->get(route('registration.pass', [$this->company('other'), $event, $pass->reference]))->assertNotFound();
    }

    public function test_event_access_and_check_in_are_company_scoped_and_permission_gated(): void
    {
        $company = $this->company('acme');
        $otherCompany = $this->company('other');
        $event = $this->publish($company);
        $pass = $event->registrations()->create([
            'reference' => bin2hex(random_bytes(16)), 'submission_key' => bin2hex(random_bytes(16)),
            'attendee_name' => 'Prisha Kumar', 'answers' => [['label' => 'Student ID', 'value' => 'STD-521']],
        ]);
        $admin = $this->companyAdmin($company);
        $otherAdmin = $this->companyAdmin($otherCompany);
        $admin->events()->attach($event->id);

        $this->actingAs($admin)->get(route('company.events.index', [$company, 'attendees']))->assertOk()->assertSee('Career Day');
        $this->get(route('company.events.show', [$company, $event, 'attendees']))->assertOk()
            ->assertSee('STD-521')->assertDontSee($pass->reference);
        $this->get(route('company.events.show', [$company, $event, 'passes']))->assertOk();
        $this->get(route('company.check-in.index', $company))->assertOk();
        $this->actingAs($otherAdmin)->get(route('company.events.show', [$otherCompany, $event, 'attendees']))->assertNotFound();
        $this->post(route('company.check-in.store', $otherCompany), ['reference' => $pass->reference])->assertNotFound();
        $this->assertNull($pass->fresh()->checked_in_at);

        $admin->save();
        $this->post(route('company.logout', $otherCompany));
        $scan = route('company.check-in.index', [$company, 'code' => $pass->reference]);
        $this->get($scan)->assertRedirect(route('company.login', $company));
        $this->post(route('company.login.store', $company), ['username' => $admin->username, 'password' => 'TestPassword'])
            ->assertRedirect($scan);
        $this->get($scan)->assertOk()->assertSee('Prisha Kumar')->assertDontSee('STD-521');
        $this->postJson(route('company.check-in.store', $company), ['reference' => $scan, 'event' => $event->slug])
            ->assertOk()->assertJsonPath('granted', true)->assertJsonPath('attendee', 'Prisha Kumar');
        $checkedIn = $pass->fresh()->checked_in_at;
        $this->assertNotNull($checkedIn);
        $this->postJson(route('company.check-in.store', $company), ['reference' => $pass->reference])
            ->assertOk()->assertJsonPath('granted', false)->assertJsonPath('message', 'Already checked in');
        $this->assertEquals($checkedIn, $pass->fresh()->checked_in_at);
    }

    public function test_cover_editing_requires_an_assigned_sub_admin_and_updates_the_public_form(): void
    {
        Storage::fake('local');
        $company = $this->company('acme');
        $event = $this->publish($company);
        $admin = $this->companyAdmin($company);
        $url = route('company.events.cover', [$company, $event]);
        $this->actingAs($admin)->postJson($url)->assertForbidden();
        $admin->events()->attach($event->id);
        $this->post($url, ['cover' => UploadedFile::fake()->image('cover.png', 100, 90)], ['Accept' => 'application/json'])
            ->assertOk()->assertJsonPath('message', 'Cover updated.');
        $path = $event->fresh()->cover_path;
        Storage::disk('local')->assertExists($path);
        $this->get(route('registration.cover', [$company, $event]))->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->get(route('registration.create', [$company, $event]))->assertSee('event-hero-image');
        $this->postJson($url, ['remove' => '1'])->assertOk()->assertJsonPath('url', null);
        Storage::disk('local')->assertMissing($path);
    }

    public function test_stale_forms_do_not_save_answers_against_a_new_field_definition(): void
    {
        $company = $this->company('acme');
        $event = $this->publish($company);
        $input = [...$this->eventInput(), 'version' => 1, 'fields' => [['label' => 'Department', 'type' => 'text', 'required' => '1']]];
        $this->patch(route('platform.events.update', [$company, $event]), $input)->assertRedirect();
        $this->patch(route('platform.events.update', [$company, $event]), $input)->assertSessionHasErrors('version');
        $this->post(route('platform.logout'));
        $this->post(route('registration.store', [$company, $event]), $this->submission())->assertSessionHasErrors('version');
        $this->assertDatabaseCount('event_registrations', 0);
    }

    public function test_sub_admin_sees_two_company_events_and_staff_sees_only_assigned_events(): void
    {
        $company = $this->company('acme');
        $other = $this->company('other');
        $this->actingAs($this->platformAdmin());
        foreach (['Student Day' => 'student-event', 'IT Summit' => 'conference'] as $title => $type) {
            $this->post(route('platform.events.store'), [
                ...$this->eventInput(), 'company_id' => $company->id, 'title' => $title, 'type' => $type,
            ])->assertRedirect();
        }
        $this->post(route('platform.events.store'), [
            ...$this->eventInput(), 'company_id' => $other->id, 'title' => 'Other Event',
        ])->assertRedirect();

        $subAdmin = $this->companyAdmin($company);
        $subAdmin->events()->attach($company->events()->pluck('id'));
        $this->actingAs($subAdmin)->get(route('company.dashboard', $company))->assertOk()
            ->assertSee('2 events available')->assertSee('Student Day')->assertSee('IT Summit')
            ->assertDontSee('Other Event')->assertDontSee('Open passes');
        $this->withHeaders(['X-Workspace-Search' => '1'])
            ->get(route('company.dashboard', [$company, 'q' => 'IT']))
            ->assertOk()->assertSee('IT Summit')->assertDontSee('Student Day');

        $staff = User::factory()->make(['username' => 'limited-staff']);
        $staff->role = Role::Staff;
        $staff->company()->associate($company);
        $staff->manager()->associate($subAdmin);
        $staff->save();
        $this->withHeaders(['X-Workspace-Search' => '0'])
            ->actingAs($staff)->get(route('company.dashboard', $company))->assertOk()
            ->assertSee('0 events available')->assertDontSee('Student Day');
        $this->withHeaders(['X-Workspace-Search' => '1'])
            ->get(route('company.dashboard', $company))->assertOk()->assertDontSee('Student Day');
    }

    public function test_super_admin_and_sub_admin_assign_individual_events_and_revoke_them(): void
    {
        $company = $this->company('acme');
        $super = $this->platformAdmin();
        $admin = $this->companyAdmin($company);
        $this->actingAs($super);
        foreach (['Student Day', 'IT Summit'] as $title) {
            $this->post(route('platform.events.store'), [
                ...$this->eventInput(), 'company_id' => $company->id, 'title' => $title,
                'assign_sub_admin' => '0',
            ])->assertRedirect();
        }
        $student = $company->events()->where('title', 'Student Day')->firstOrFail();
        $it = $company->events()->where('title', 'IT Summit')->firstOrFail();

        $this->patch(route('platform.companies.events.update', $company), ['events' => [$student->id]])
            ->assertRedirect();
        $this->actingAs($admin)->get(route('company.dashboard', $company))
            ->assertSee('Student Day')->assertDontSee('IT Summit');
        $this->get(route('company.events.show', [$company, $it, 'events']))->assertForbidden();

        $this->post(route('company.staff.store', $company), [
            'name' => 'Crew', 'username' => 'crew', 'password' => 'TestPassword',
            'events' => [$it->id],
        ])->assertSessionHasErrors('events.0');
        $this->assertDatabaseMissing('users', ['username' => 'crew']);
        $this->post(route('company.staff.store', $company), [
            'name' => 'Crew', 'username' => 'crew', 'password' => 'TestPassword',
            'events' => [$student->id],
        ])->assertRedirect();
        $staff = $company->staff()->where('username', 'crew')->firstOrFail();
        $this->actingAs($staff)->get(route('company.dashboard', $company))
            ->assertSee('Student Day')->assertDontSee('IT Summit');
        $this->get(route('company.events.index', [$company, 'events']))
            ->assertSee('Student Day')->assertDontSee('IT Summit');

        $this->actingAs($super)->patch(route('platform.companies.events.update', $company), ['events' => [$it->id]])
            ->assertRedirect();
        $this->actingAs($admin)->get(route('company.dashboard', $company))
            ->assertSee('IT Summit')->assertDontSee('Student Day');
        $this->actingAs($staff)->get(route('company.dashboard', $company))
            ->assertDontSee('Student Day')->assertDontSee('IT Summit');
        $this->assertDatabaseMissing('event_access', ['user_id' => $staff->id, 'event_id' => $student->id]);
        $this->get(route('company.events.show', [$company, $student, 'attendees']))->assertForbidden();
    }

    public function test_entry_only_staff_can_scan_assigned_passes_and_cannot_open_event_management(): void
    {
        $company = $this->company('acme');
        $event = $this->publish($company);
        $otherEvent = $event->replicate()->fill(['title' => 'Private Event', 'slug' => 'private-event']);
        $company->events()->save($otherEvent);
        $admin = $this->companyAdmin($company);
        $admin->events()->attach([$event->id, $otherEvent->id]);
        $this->actingAs($admin)->post(route('company.staff.store', $company), [
            'name' => 'Gate Guard', 'username' => 'gate-guard', 'password' => 'Entry12!',
            'entry_only' => '1', 'events' => [$event->id],
        ])->assertRedirect();
        $staff = $admin->staff()->where('username', 'gate-guard')->firstOrFail();
        $this->assertTrue($staff->isEntryOnly());

        $scanner = route('company.check-in.index', $company);
        $this->post(route('company.logout', $company));
        $this->post(route('company.login.store', $company), ['username' => $staff->username, 'password' => 'Entry12!'])
            ->assertRedirect($scanner);
        $this->get($scanner)->assertOk()->assertSee('Entry only')->assertSee('Career Day')
            ->assertDontSee('Private Event')->assertDontSee(route('company.events.index', [$company, 'events']));
        $this->get(route('company.dashboard', $company))->assertRedirect($scanner);
        foreach (['events', 'attendees', 'passes'] as $section) {
            $this->get(route('company.events.index', [$company, $section]))->assertForbidden();
            $this->get(route('company.events.show', [$company, $event, $section]))->assertForbidden();
        }
        $this->get(route('company.staff.index', $company))->assertForbidden();
        $this->post(route('company.events.cover', [$company, $event]))->assertForbidden();
        $this->get(route('company.check-in.index', [$company, 'event' => $otherEvent->slug]))->assertNotFound();

        $pass = $event->registrations()->create([
            'reference' => bin2hex(random_bytes(16)), 'submission_key' => bin2hex(random_bytes(16)),
            'attendee_name' => 'Assigned Guest', 'answers' => [],
        ]);
        $otherPass = $otherEvent->registrations()->create([
            'reference' => bin2hex(random_bytes(16)), 'submission_key' => bin2hex(random_bytes(16)),
            'attendee_name' => 'Unassigned Guest', 'answers' => [],
        ]);
        $entry = route('company.check-in.store', $company);
        $this->postJson($entry, ['reference' => $otherPass->reference])->assertNotFound();
        $this->postJson($entry, ['reference' => route('company.check-in.index', [$company, 'code' => $pass->reference]), 'event' => $event->slug])
            ->assertOk()->assertJsonPath('granted', true)->assertJsonPath('attendee', 'Assigned Guest');
        $this->postJson($entry, ['reference' => $pass->reference])->assertOk()->assertJsonPath('granted', false);
        $this->assertNull($otherPass->fresh()->checked_in_at);

        $this->actingAs($admin)->patch(route('company.staff.update', [$company, $staff->id]), [
            'entry_only' => '0', 'events' => [$event->id],
        ])->assertRedirect();
        $this->actingAs($staff->refresh())->get(route('company.events.show', [$company, $event, 'attendees']))->assertOk();
    }

    private function eventInput(): array
    {
        return [
            'title' => 'Career Day', 'type' => 'student-event', 'format' => 'in_person',
            'starts_at' => '2026-12-15T10:00', 'timezone' => 'Asia/Kolkata', 'visibility' => 'published',
            'venue' => 'Main auditorium',
            'fields' => [
                ['label' => 'Student ID', 'type' => 'text', 'required' => '1'],
                ['label' => 'Time slot', 'type' => 'select', 'options' => "Morning\nAfternoon"],
            ],
        ];
    }

    private function submission(): array
    {
        return [
            'version' => 1, 'submission_key' => bin2hex(random_bytes(16)),
            'attendee_name' => 'Prisha Kumar', 'answers' => [0 => 'STD-521', 1 => 'Afternoon', 2 => 'Ignored'],
        ];
    }

    private function publish(Company $company): Event
    {
        $this->actingAs($this->platformAdmin())->post(route('platform.events.store'), [
            ...$this->eventInput(), 'company_id' => $company->id,
        ])->assertRedirect();

        return $company->events()->sole();
    }

    private function company(string $slug): Company
    {
        return Company::create(['name' => ucfirst($slug), 'slug' => $slug]);
    }

    private function platformAdmin(): User
    {
        $admin = User::factory()->make();
        $admin->role = Role::SuperAdmin;
        $admin->save();

        return $admin;
    }

    private function companyAdmin(Company $company): User
    {
        $admin = User::factory()->make(['username' => 'team-admin', 'password' => 'TestPassword']);
        $admin->role = Role::SubAdmin;
        $company->users()->save($admin);

        return $admin;
    }
}
