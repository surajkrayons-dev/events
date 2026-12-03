<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CompanyAccessTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'Test06';

    public function test_super_admin_can_create_independent_companies_and_share_their_login_urls(): void
    {
        $platformAdmin = $this->platformAdmin();
        $this->get(route('platform.companies.index'))->assertRedirect(route('login'));
        $this->post(route('login.store'), ['username' => 'PLATFORM', 'password' => self::PASSWORD])
            ->assertRedirect(route('platform.dashboard'));
        $this->assertAuthenticatedAs($platformAdmin);
        $this->get(route('platform.dashboard'))->assertOk()->assertSee('Recent events');

        $this->get(route('platform.companies.index'))->assertOk()->assertSee('Add company');

        foreach (['Short', 'LongerThan12!'] as $invalidPassword) {
            $this->post(route('platform.companies.store'), [
                'company_name' => 'Invalid Company', 'name' => 'Invalid Admin',
                'username' => 'invalid-admin', 'password' => $invalidPassword,
            ])->assertSessionHasErrors('password');
        }
        $this->assertDatabaseMissing('companies', ['name' => 'Invalid Company']);

        $alpha = $this->createCompany('Alpha Events');
        $beta = $this->createCompany('Beta Events');

        $this->assertNotSame($alpha->slug, $beta->slug);
        $this->assertSame('operations', $alpha->admin->username);
        $this->assertSame('operations', $beta->admin->username);
        $this->assertSame(Role::SubAdmin, $alpha->admin->role);
        $this->assertNotSame(self::PASSWORD, $alpha->admin->getRawOriginal('password'));
        $this->assertTrue(Hash::check(self::PASSWORD, $alpha->admin->password));
        $this->get(route('platform.companies.show', $alpha))->assertOk()
            ->assertSee(route('company.login', $alpha))
            ->assertDontSee(self::PASSWORD);

        $this->get(route('platform.companies.index'))->assertOk()
            ->assertSee('Alpha Events')
            ->assertSee('Beta Events');
        $this->post(route('platform.logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_company_credentials_and_sessions_are_scoped_to_the_login_url(): void
    {
        $admin = $this->platformAdmin();
        $alpha = $this->actingAs($admin)->createCompany('Alpha Events');
        $beta = $this->createCompany('Beta Events');
        $beta->admin->update(['password' => 'different-test-password']);
        $this->post(route('platform.logout'));

        $this->get(route('company.dashboard', $alpha))->assertRedirect(route('company.login', $alpha));
        $this->get(route('company.staff.index', $alpha))->assertRedirect(route('company.login', $alpha));
        $this->get(route('company.login', $alpha))->assertOk()
            ->assertSee('Alpha Events')->assertDontSee('Beta Events');

        $this->from(route('company.login', $beta))->post(route('company.login.store', $beta), [
            'username' => 'operations',
            'password' => self::PASSWORD,
        ])->assertRedirect(route('company.login', $beta))->assertSessionHasErrors('username');
        $this->post(route('login.store'), ['username' => 'operations', 'password' => self::PASSWORD])
            ->assertSessionHasErrors('username');
        $this->post(route('company.login.store', $alpha), ['username' => 'platform', 'password' => self::PASSWORD])
            ->assertSessionHasErrors('username');
        $this->assertGuest();

        $this->post(route('company.login.store', $alpha), ['username' => 'operations', 'password' => self::PASSWORD])
            ->assertRedirect(route('company.dashboard', $alpha));
        $this->assertAuthenticatedAs($alpha->admin);

        $this->get(route('company.dashboard', $alpha))->assertOk()
            ->assertSee('0 events available')
            ->assertDontSee('Beta Events');
        $this->get(route('company.dashboard', $beta))->assertForbidden();
        $this->get(route('platform.companies.index'))->assertForbidden();
        $this->post(route('platform.companies.store'), [])->assertForbidden();
        $this->post(route('company.logout', $alpha))->assertRedirect(route('company.login', $alpha));
        $this->assertGuest();
    }

    public function test_staff_access_is_limited_to_their_manager_and_company(): void
    {
        $admin = $this->platformAdmin();
        $alpha = $this->actingAs($admin)->createCompany('Alpha Events');
        $beta = $this->createCompany('Beta Events');
        $betaStaff = $this->actingAs($beta->admin)->createStaff($beta, 'Beta Staff');

        $this->actingAs($alpha->admin)->get(route('company.staff.index', $alpha))->assertOk()
            ->assertDontSee('Beta Staff');
        $this->post(route('company.staff.store', $alpha), [
            'name' => 'Denied Staff',
            'username' => 'denied',
            'password' => self::PASSWORD,
            'events' => [99999],
        ])->assertSessionHasErrors('events.0');
        $this->assertDatabaseMissing('users', ['username' => 'denied']);

        $member = $this->createStaff($alpha, 'Alpha Staff');
        $this->assertSame($alpha->admin->id, $member->manager_id);
        $this->assertSame(Role::Staff, $member->role);
        $this->get(route('company.staff.edit', [$alpha, $member->id]))->assertOk()->assertSee('Save event access');
        $this->get(route('company.staff.edit', [$alpha, $betaStaff->id]))->assertNotFound();
        $this->patch(route('company.staff.update', [$alpha, $betaStaff->id]), [])->assertNotFound();
        $this->patch(route('company.staff.update', [$alpha, $member->id]), [
            'events' => [99999],
        ])->assertSessionHasErrors('events.0');

        $this->post(route('company.logout', $alpha));
        $this->post(route('company.login.store', $alpha), ['username' => 'crew', 'password' => self::PASSWORD])
            ->assertRedirect(route('company.dashboard', $alpha));
        $this->assertAuthenticatedAs($member);
        $this->get(route('company.dashboard', $alpha))->assertOk()
            ->assertDontSee('Manage staff');
        $this->get(route('company.dashboard', $beta))->assertForbidden();
        $this->get(route('company.staff.index', $alpha))->assertForbidden();
        $this->post(route('company.staff.store', $alpha), [])->assertForbidden();
    }

    public function test_login_requests_are_rate_limited(): void
    {
        for ($attempt = 0; $attempt < 8; $attempt++) {
            $this->post(route('login.store'), ['username' => 'missing', 'password' => self::PASSWORD])
                ->assertSessionHasErrors('username');
        }

        $this->post(route('login.store'), ['username' => 'missing', 'password' => self::PASSWORD])
            ->assertTooManyRequests();
    }

    public function test_super_admin_setup_requires_a_unique_username_and_private_password_confirmation(): void
    {
        $this->artisan('accounts:create-super-admin')
            ->expectsQuestion('Name', 'Platform Operator')
            ->expectsQuestion('Username', 'NEW.ADMIN')
            ->expectsQuestion('Password (6 to 12 characters)', self::PASSWORD)
            ->expectsQuestion('Confirm password', self::PASSWORD)
            ->assertSuccessful();

        $admin = User::where('username', 'new.admin')->sole();
        $this->assertSame(Role::SuperAdmin, $admin->role);
        $this->assertNull($admin->company_id);
        $this->assertTrue(Hash::check(self::PASSWORD, $admin->password));

        $this->artisan('accounts:create-super-admin')
            ->expectsQuestion('Name', 'Duplicate')
            ->expectsQuestion('Username', 'new.admin')
            ->expectsQuestion('Password (6 to 12 characters)', self::PASSWORD)
            ->expectsQuestion('Confirm password', self::PASSWORD)
            ->assertFailed();
    }

    public function test_workspace_icons_are_independent_and_only_admins_can_change_them(): void
    {
        $platform = $this->platformAdmin();
        $alpha = $this->actingAs($platform)->createCompany('Alpha Events');
        $beta = $this->createCompany('Beta Events');
        $platformIcon = route('platform.branding.icon');
        $alphaIcon = route('company.branding.icon', $alpha);
        $betaIcon = route('company.branding.icon', $beta);
        $alphaSettings = route('company.branding.edit', $alpha);
        $alphaUpdate = route('company.branding.update', $alpha);
        $alphaReset = route('company.branding.destroy', $alpha);

        $this->get(route('platform.companies.show', $alpha))->assertSee($platformIcon)->assertDontSee($alphaIcon);
        $this->get(route('platform.branding.edit'))->assertOk()->assertSee('Default icon');
        $this->actingAs($platform)->post(route('platform.branding.update'), [
            'favicon' => new UploadedFile(public_path('favicon.ico'), 'favicon.ico', test: true),
        ])->assertRedirect()->assertSessionHas('status', 'Browser tab icon updated.');
        $this->get($platformIcon)->assertOk()->assertHeader('Content-Type', 'image/x-icon')
            ->assertContent(file_get_contents(public_path('favicon.ico')));
        $this->postJson($alphaUpdate)->assertForbidden();

        $this->actingAs($alpha->admin)->get($alphaSettings)->assertOk()->assertSee($alphaIcon)->assertDontSee('Sub Admin');
        $this->postJson(route('platform.branding.update'))->assertForbidden();
        $this->postJson(route('company.branding.update', $beta))->assertForbidden();
        $this->post($alphaUpdate, [
            'favicon' => UploadedFile::fake()->image('wide.png', 64, 32),
        ], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors('favicon');
        $this->post($alphaUpdate, [
            'favicon' => UploadedFile::fake()->image('company.png', 64, 64),
        ], ['Accept' => 'application/json'])->assertOk()->assertJsonPath('message', 'Browser tab icon updated.');
        $companyIcon = $this->get($alphaIcon)->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->assertSame([32, 32], array_slice(getimagesizefromstring($companyIcon->getContent()), 0, 2));
        $this->get($betaIcon)->assertHeader('Content-Type', 'image/x-icon');

        $staff = $this->createStaff($alpha, 'Alpha Staff');
        $this->actingAs($staff)->get(route('company.dashboard', $alpha))->assertOk()
            ->assertSee($alphaIcon)->assertDontSee('Branding');
        $this->get($alphaSettings)->assertForbidden();
        $this->postJson($alphaUpdate)->assertForbidden();
        $this->deleteJson($alphaReset)->assertForbidden();

        $this->post(route('company.logout', $alpha));
        $this->get(route('company.login', $alpha))->assertOk()->assertSee($alphaIcon);
        $this->get(route('registration.index', $alpha))->assertOk()->assertSee($alphaIcon);
        $this->get($alphaIcon)->assertContent($companyIcon->getContent());

        $this->actingAs($alpha->admin)->deleteJson($alphaReset)->assertOk()->assertJsonPath('image', null);
        $this->get($alphaIcon)->assertHeader('Content-Type', 'image/x-icon');
        $this->get($platformIcon)->assertContent(file_get_contents(public_path('favicon.ico')));
    }

    private function platformAdmin(): User
    {
        $user = User::factory()->make(['username' => 'platform', 'password' => self::PASSWORD]);
        $user->role = Role::SuperAdmin;
        $user->save();

        return $user;
    }

    private function createCompany(string $name): Company
    {
        $response = $this->post(route('platform.companies.store'), [
            'company_name' => $name,
            'name' => $name.' Admin',
            'username' => 'Operations',
            'password' => self::PASSWORD,
        ]);

        $company = Company::where('name', $name)->firstOrFail();
        $response->assertRedirect(route('platform.companies.show', $company));

        return $company;
    }

    private function createStaff(Company $company, string $name): User
    {
        $this->post(route('company.staff.store', $company), [
            'name' => $name,
            'username' => 'crew',
            'password' => self::PASSWORD,
        ])->assertRedirect(route('company.staff.index', $company));

        return $company->staff()->where('username', 'crew')->firstOrFail();
    }
}
