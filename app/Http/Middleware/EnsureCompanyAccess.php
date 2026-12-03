<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCompanyAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $company = $request->route('company');
        $user = $request->user();

        if ($user === null) {
            $code = $request->query('code');
            if ($request->routeIs('company.check-in.index') && is_string($code) && preg_match('/\A[0-9a-f]{32}\z/', $code)) {
                $request->session()->put('pending_check_in', ['company_id' => $company->id, 'code' => $code]);
            }

            return redirect()->route('company.login', $company);
        }

        abort_unless($user->canAccessCompany($company), 403);

        return $next($request);
    }
}
