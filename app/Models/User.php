<?php

namespace App\Models;

use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'username',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'company_id' => 'integer',
            'entry_only' => 'boolean',
            'role' => Role::class,
            'permissions' => 'array',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(self::class, 'manager_id');
    }

    public function staff(): HasMany
    {
        return $this->hasMany(self::class, 'manager_id')
            ->where('company_id', $this->company_id)
            ->where('role', Role::Staff->value);
    }

    public function events(): BelongsToMany
    {
        return $this->belongsToMany(Event::class, 'event_access');
    }

    public function accessibleEvents()
    {
        if ($this->role === Role::SuperAdmin) {
            return Event::query();
        }

        $query = $this->events()->where('events.company_id', $this->company_id);
        if ($this->role === Role::Staff) {
            // A staff assignment is valid only while their manager can access that event.
            $managerId = $this->manager_id;
            $query->whereExists(function ($subquery) use ($managerId) {
                $subquery->selectRaw('1')->from('event_access as manager_access')
                    ->whereColumn('manager_access.event_id', 'events.id')
                    ->where('manager_access.user_id', $managerId);
            });
        }

        return $query;
    }

    public function isEntryOnly(): bool
    {
        return $this->role === Role::Staff && $this->entry_only === true;
    }

    public function canAccessEvent(Event $event): bool
    {
        if ($this->role === Role::SuperAdmin) {
            return true;
        }

        return $this->company_id === $event->company_id
            && $this->canAccessCompany($event->company)
            && $this->accessibleEvents()->where('events.id', $event->id)->exists();
    }

    public function canAccessCompany(Company $company): bool
    {
        if ($this->company_id !== $company->getKey()) {
            return false;
        }

        return match ($this->role) {
            Role::SubAdmin => true,
            Role::Staff => $this->hasCompanyManager(),
            default => false,
        };
    }

    private function hasCompanyManager(): bool
    {
        return $this->company_id !== null
            && $this->manager?->role === Role::SubAdmin
            && $this->manager->company_id === $this->company_id;
    }
}
