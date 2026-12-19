<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\FlushesTenantCache;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Translatable\HasTranslations;

class ServiceForm extends Model
{
    use BelongsToTenant;
    use FlushesTenantCache;
    use HasTranslations;

    public const DEFAULT_THEME = [
        'primaryColor' => '#b6f04a',
        'surfaceColor' => '#11130e',
        'accentColor' => '#d9ff7a',
        'buttonRadius' => '12px',
    ];

    public const DEFAULT_AUDIO_RULES = [
        'allow_voice_note' => true,
        'max_audio_seconds' => 120,
        'max_file_mb' => 10,
    ];

    protected $fillable = [
        'tenant_id',
        'service_id',
        'title',
        'subtitle',
        'steps',
        'theme',
        'audio_rules',
        'is_active',
    ];

    public array $translatable = [
        'title',
        'subtitle',
    ];

    protected function casts(): array
    {
        return [
            'steps' => 'array',
            'theme' => 'array',
            'audio_rules' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(ServiceFormSubmission::class);
    }

    /**
     * @return array{allow_voice_note: bool, max_audio_seconds: int, max_file_mb: int}
     */
    public function resolvedAudioRules(): array
    {
        $rules = array_merge(self::DEFAULT_AUDIO_RULES, $this->audio_rules ?? []);

        return [
            'allow_voice_note' => (bool) $rules['allow_voice_note'],
            'max_audio_seconds' => max(5, min(600, (int) $rules['max_audio_seconds'])),
            'max_file_mb' => max(1, min(25, (int) $rules['max_file_mb'])),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function resolvedTheme(): array
    {
        return array_merge(self::DEFAULT_THEME, $this->theme ?? []);
    }
}
