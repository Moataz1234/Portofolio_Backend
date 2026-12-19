<?php

namespace App\Models;

use App\Enums\ContactMessageStatus;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ServiceFormSubmission extends Model
{
    use BelongsToTenant;
    use SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'service_id',
        'service_form_id',
        'name',
        'email',
        'phone',
        'language',
        'answers_json',
        'status',
        'reply_note',
        'voice_disk',
        'voice_path',
        'voice_original_name',
        'voice_mime',
        'voice_size',
        'voice_duration_sec',
        'ip_address',
        'user_agent',
    ];

    protected function casts(): array
    {
        return [
            'answers_json' => 'array',
            'status' => ContactMessageStatus::class,
            'voice_size' => 'integer',
            'voice_duration_sec' => 'integer',
        ];
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function form(): BelongsTo
    {
        return $this->belongsTo(ServiceForm::class, 'service_form_id');
    }
}
