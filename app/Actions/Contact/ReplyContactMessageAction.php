<?php

namespace App\Actions\Contact;

use App\Actions\Audit\RecordAuditLogAction;
use App\Enums\ContactMessageStatus;
use App\Models\ContactMessage;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ReplyContactMessageAction
{
    public function __construct(private readonly RecordAuditLogAction $auditLog) {}

    public function __invoke(ContactMessage $message, User $actor, string $replyNote): ContactMessage
    {
        return DB::transaction(function () use ($message, $actor, $replyNote): ContactMessage {
            $message->update([
                'status' => ContactMessageStatus::REPLIED,
                'reply_note' => $replyNote,
                'replied_by' => $actor->id,
                'read_at' => $message->read_at ?? now('UTC'),
                'replied_at' => now('UTC'),
            ]);

            ($this->auditLog)('contact_message.replied', $message, [
                'email' => $message->email,
            ], $actor, (int) $message->tenant_id);

            return $message->fresh(['repliedBy']);
        });
    }
}
