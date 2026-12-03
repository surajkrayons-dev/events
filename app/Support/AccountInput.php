<?php

namespace App\Support;

use Illuminate\Validation\Rule;

class AccountInput
{
    public const PASSWORD_MIN = 6;

    public const PASSWORD_MAX = 12;

    public static function username(string $username): string
    {
        return strtolower(trim($username));
    }

    public static function rules(?int $companyId = null): array
    {
        $username = ['required', 'string', 'min:3', 'max:40', 'regex:/\A[a-z0-9][a-z0-9._-]*\z/'];

        if ($companyId !== null) {
            $username[] = Rule::unique('users', 'username')->where('company_id', $companyId);
        }

        return [
            'name' => ['required', 'string', 'max:120'],
            'username' => $username,
            'password' => ['required', 'string', 'between:'.self::PASSWORD_MIN.','.self::PASSWORD_MAX],
        ];
    }
}
