<?php

namespace App\Enums;

enum Permission: string
{
    case Events = 'events';
    case Attendees = 'attendees';
    case Passes = 'passes';
    case CheckIn = 'check_in';

    public function label(): string
    {
        return match ($this) {
            self::Events => 'Events',
            self::Attendees => 'Attendees',
            self::Passes => 'Passes',
            self::CheckIn => 'Check-in',
        };
    }
}
