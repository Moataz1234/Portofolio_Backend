<?php

namespace App\Models;

use App\Enums\TelemetryEventType;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class TelemetryEvent extends Model
{
    use BelongsToTenant;

    public const UPDATED_AT = null;

    protected $fillable = [
        'tenant_id',
        'event_type',
        'path',
        'subject_slug',
        'referrer',
        'locale',
        'ip_hash',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'event_type' => TelemetryEventType::class,
            'created_at' => 'datetime',
        ];
    }
}
