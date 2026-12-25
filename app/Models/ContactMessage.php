<?php

namespace App\Models;

use App\Enums\ContactMessageStatus;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ContactMessage extends Model
{
    use BelongsToTenant;
    use SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'name',
        'email',
        'phone',
        'company',
        'subject',
        'service_slug',
        'budget',
        'timeline',
        'include_nda',
        'language',
        'message',
        'message_mode',
        'status',
        'reply_note',
        'replied_by',
        'ip_address',
        'user_agent',
        'attachment_path',
        'attachment_original_name',
        'attachment_mime',
        'voice_path',
        'voice_original_name',
        'voice_mime',
        'voice_size',
        'read_at',
        'replied_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => ContactMessageStatus::class,
            'include_nda' => 'boolean',
            'voice_size' => 'integer',
            'read_at' => 'datetime',
            'replied_at' => 'datetime',
        ];
    }

    public function repliedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'replied_by');
    }
}
