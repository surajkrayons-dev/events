<?php

use App\Enums\Role;
use App\Models\User;
use App\Support\AccountInput;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('accounts:create-super-admin', function (): int {
    $name = $this->ask('Name');
    $username = AccountInput::username((string) $this->ask('Username'));
    $password = $this->secret('Password ('.AccountInput::PASSWORD_MIN.' to '.AccountInput::PASSWORD_MAX.' characters)', false);
    $confirmation = $this->secret('Confirm password', false);

    $result = Cache::lock('events:create-super-admin', 30)->get(function () use ($name, $username, $password, $confirmation): int {
        $rules = AccountInput::rules();
        $rules['username'][] = Rule::unique('users', 'username')->whereNull('company_id');
        $rules['password'][] = 'confirmed';
        $validator = Validator::make([
            'name' => $name,
            'username' => $username,
            'password' => $password,
            'password_confirmation' => $confirmation,
        ], $rules);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return 1;
        }

        $admin = new User($validator->validated());
        $admin->role = Role::SuperAdmin;
        $admin->save();

        $this->info('Super Admin created.');

        return 0;
    });

    if ($result === false) {
        $this->error('Another Super Admin account is being created. Try again.');

        return 1;
    }

    return $result;
})->purpose('Create a platform Super Admin with a privately entered password');
