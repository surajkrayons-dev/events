<?php

namespace App\Models;

use App\Support\EventCatalog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Event extends Model
{
    protected $fillable = [
        'title', 'slug', 'type', 'custom_type', 'format', 'description', 'venue',
        'starts_at', 'timezone', 'form_fields', 'published_at', 'version',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'immutable_datetime',
            'form_fields' => 'array',
            'published_at' => 'immutable_datetime',
            'version' => 'integer',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(EventRegistration::class);
    }

    public function typeLabel(): string
    {
        return $this->custom_type ?: EventCatalog::types()[$this->type];
    }

    public function formatLabel(): string
    {
        return EventCatalog::FORMATS[$this->format];
    }

    public function schedule(): ?string
    {
        return $this->starts_at?->setTimezone($this->timezone)->format('D, j M Y · g:i A T');
    }
}
