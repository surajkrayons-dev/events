<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Company;
use App\Models\User;
use App\Support\AccountInput;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CompanyController extends Controller
{
    public function index()
    {
        $companies = Company::with('admin')->withCount('staff')->orderBy('name')->orderBy('id')->paginate(15);

        return view('platform.companies', compact('companies'));
    }

    public function store(Request $request)
    {
        if (is_string($request->input('username'))) {
            $request->merge(['username' => AccountInput::username($request->input('username'))]);
        }

        $data = $request->validate([
            'company_name' => ['required', 'string', 'max:120'],
            ...AccountInput::rules(),
        ]);

        $company = DB::transaction(function () use ($data) {
            $slug = rtrim(Str::limit(Str::slug($data['company_name']), 70, ''), '-') ?: 'company';
            $company = Company::create([
                'name' => $data['company_name'],
                'slug' => $slug.'-'.strtolower(Str::random(10)),
            ]);

            $admin = new User([
                'name' => $data['name'],
                'username' => $data['username'],
                'password' => $data['password'],
            ]);
            $admin->role = Role::SubAdmin;
            $company->users()->save($admin);

            return $company;
        });

        return redirect()->route('platform.companies.show', $company)
            ->with('status', 'Company and Admin account created.');
    }

    public function show(Company $company)
    {
        $company->load('admin');
        $company->load(['events' => fn ($query) => $query->latest('id')->withCount('registrations')]);
        $staff = $company->staff()->with('manager')->orderBy('name')->orderBy('id')->paginate(15);

        return view('platform.company', compact('company', 'staff'));
    }

    public function updateEvents(Request $request, Company $company)
    {
        $data = $request->validate([
            'events' => ['sometimes', 'array', 'list'],
            'events.*' => ['required', 'integer', 'distinct', Rule::exists('events', 'id')->where('company_id', $company->id)],
        ]);

        DB::transaction(function () use ($company, $data) {
            $admin = $company->admin()->lockForUpdate()->firstOrFail();
            $assigned = $data['events'] ?? [];
            $revoked = array_diff($admin->events()->pluck('events.id')->all(), $assigned);
            $admin->events()->sync($assigned);

            if ($revoked !== []) {
                DB::table('event_access')
                    ->whereIn('user_id', $admin->staff()->select('users.id'))
                    ->whereIn('event_id', $revoked)
                    ->delete();
            }
        }, attempts: 3);

        return redirect()->route('platform.companies.show', $company)->with('status', 'Admin event access updated.');
    }
}
