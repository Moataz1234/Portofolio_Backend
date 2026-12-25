<?php

namespace App\Http\Controllers\Api\V1\Public;

use App\Actions\Contact\SubmitContactMessageAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Public\StoreContactMessageRequest;
use Illuminate\Http\JsonResponse;

class ContactController extends Controller
{
    public function store(
        StoreContactMessageRequest $request,
        SubmitContactMessageAction $submitAction
    ): JsonResponse {
        $message = $submitAction(
            $request->validated(),
            $request,
            $request->file('attachment'),
            $request->voiceFile(),
        );

        return response()->json([
            'message' => 'Your message has been sent successfully.',
            'data' => [
                'id' => $message->id,
                'status' => $message->status->value,
                'messageMode' => $message->message_mode,
                'includeNda' => (bool) $message->include_nda,
                'hasAttachment' => ! empty($message->attachment_path),
                'hasVoiceNote' => ! empty($message->voice_path),
                'createdAt' => $message->created_at?->toISOString(),
            ],
        ], 201);
    }
}
