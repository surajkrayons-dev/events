<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Company;
use App\Models\User;
use App\Support\AccountInput;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class StaffController extends Controller
{
    public function index(Request $request, Company $company)
    {
        $manager = $request->user();
        $staff = $manager->staff()->orderBy('name')->orderBy('id')->paginate(15);
        $assignableEvents = $manager->accessibleEvents()->get();

        return view('company.staff', compact('company', 'staff', 'assignableEvents'));
    }

    public function store(Request $request, Company $company)
    {
        if (is_string($request->input('username'))) {
            $request->merge(['username' => AccountInput::username($request->input('username'))]);
        }

        DB::transaction(function () use ($request, $company) {
            $manager = $this->lockManager($request, $company);
            $data = $request->validate([
                ...AccountInput::rules($company->id),
                ...$this->accessRules($manager),
            ]);

            $staff = new User([
                'name' => $data['name'],
                'username' => $data['username'],
                'password' => $data['password'],
            ]);
            $staff->role = Role::Staff;
            $staff->entry_only = (bool) ($data['entry_only'] ?? false);
            $staff->company()->associate($company);
            $manager->staff()->save($staff);
            $staff->events()->sync($data['events'] ?? []);
        }, attempts: 3);

        return redirect()->route('company.staff.index', $company)->with('status', 'Staff account created.');
    }

    public function edit(Request $request, Company $company, string $staff)
    {
        $manager = $request->user();
        $member = $manager->staff()->findOrFail($staff);
        $assignableEvents = $manager->accessibleEvents()->get();

        return view('company.staff-edit', compact('company', 'member', 'assignableEvents'));
    }

    public function update(Request $request, Company $company, string $staff)
    {
        DB::transaction(function () use ($request, $company, $staff) {
            $manager = $this->lockManager($request, $company);
            $member = $manager->staff()->findOrFail($staff);
            $data = $request->validate($this->accessRules($manager));
            if (array_key_exists('entry_only', $data)) {
                $member->entry_only = (bool) $data['entry_only'];
                $member->save();
            }
            $member->events()->sync($data['events'] ?? []);
        }, attempts: 3);

        return redirect()->route('company.staff.index', $company)->with('status', 'Staff permissions updated.');
    }

    private function lockManager(Request $request, Company $company): User
    {
        return $company->admin()->whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
    }

    private function accessRules(User $manager): array
    {
        return [
            'entry_only' => ['sometimes', 'boolean'],
            'events' => ['sometimes', 'array', 'list'],
            'events.*' => ['required', 'integer', 'distinct', Rule::in($manager->accessibleEvents()->pluck('events.id')->all())],
        ];
    }
}
