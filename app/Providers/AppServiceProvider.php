<?php

namespace App\Providers;

use App\Enums\Role;
use App\Models\Company;
use App\Models\User;
use App\Support\AccountInput;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::define('manage-companies', fn (User $user) => $user->role === Role::SuperAdmin);
        Gate::define('manage-staff', fn (User $user) => $user->role === Role::SubAdmin);
        Gate::define('view-event-workspace', fn (User $user) => ! $user->isEntryOnly());

        RateLimiter::for('sign-in', function (Request $request) {
            $company = $request->route('company');
            $scope = $company instanceof Company ? $company->slug : ($company ?? 'platform');
            $input = $request->input('username');
            $username = is_string($input) ? AccountInput::username(substr($input, 0, 40)) : '';

            return [
                Limit::perMinute(30)->by('ip:'.$request->ip()),
                Limit::perMinute(8)->by($scope.':'.$username.':'.$request->ip()),
            ];
        });
    }
}
