<?php

namespace App\Enums;

enum Role: string
{
    case SuperAdmin = 'super_admin';
    case SubAdmin = 'sub_admin';
    case Staff = 'staff';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super Admin',
            self::SubAdmin => 'Admin',
            self::Staff => 'Staff',
        };
    }
}
