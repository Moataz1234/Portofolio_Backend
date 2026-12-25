<?php

namespace App\Http\Requests\Api\V1\Public;

use App\Support\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreContactMessageRequest extends FormRequest
{
    private const ALLOWED_AUDIO_MIMES = [
        'audio/webm',
        'audio/ogg',
        'audio/mp4',
        'audio/x-m4a',
        'audio/m4a',
        'audio/mpeg',
        'audio/mp3',
        'audio/wav',
        'audio/x-wav',
        'audio/wave',
    ];

    private const ALLOWED_AUDIO_EXTENSIONS = ['webm', 'ogg', 'mp4', 'm4a', 'mp3', 'wav'];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $merge = [];

        if (! $this->filled('name') && $this->filled('fullName')) {
            $merge['name'] = $this->input('fullName');
        }

        if (! $this->filled('subject') && $this->filled('projectType')) {
            $merge['subject'] = $this->input('projectType');
        }

        if (! $this->has('include_nda') && $this->has('includeNda')) {
            $merge['include_nda'] = $this->boolean('includeNda');
        } elseif ($this->has('include_nda')) {
            $merge['include_nda'] = $this->boolean('include_nda');
        }

        if (! $this->filled('message_mode') && $this->filled('messageMode')) {
            $merge['message_mode'] = $this->input('messageMode');
        }

        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    public function rules(): array
    {
        $tenantId = app(TenantContext::class)->id();
        $hasVoice = $this->hasFile('voiceNote') || $this->hasFile('voice_note');

        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:180'],
            'phone' => ['nullable', 'string', 'max:40'],
            'company' => ['nullable', 'string', 'max:160'],
            'subject' => ['nullable', 'string', 'max:200'],
            'serviceSlug' => [
                'nullable',
                'string',
                'max:120',
                Rule::exists('services', 'slug')->where('tenant_id', $tenantId),
            ],
            'budget' => ['nullable', 'string', 'max:80'],
            'timeline' => ['nullable', 'string', 'max:80'],
            'include_nda' => ['nullable', 'boolean'],
            'language' => ['nullable', 'string', Rule::in(config('tenancy.locales', ['en', 'ar']))],
            'message_mode' => ['nullable', 'string', Rule::in(['text', 'voice'])],
            'message' => $hasVoice
                ? ['nullable', 'string', 'max:5000']
                : ['required', 'string', 'min:10', 'max:5000'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,doc,docx,png,jpg,jpeg,webp', 'max:10240'],
            'voiceNote' => ['nullable', 'file', 'max:10240'],
            'voice_note' => ['nullable', 'file', 'max:10240'],
            'website' => ['nullable', 'max:0'], // honeypot
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $field = $this->hasFile('voiceNote')
                ? 'voiceNote'
                : ($this->hasFile('voice_note') ? 'voice_note' : null);

            if (! $field) {
                return;
            }

            $file = $this->file($field);
            if (! $file instanceof UploadedFile) {
                return;
            }

            $extension = strtolower($file->getClientOriginalExtension());
            $detectedMime = strtolower((string) $file->getMimeType());
            $clientMime = strtolower((string) $file->getClientMimeType());

            // Strip optional codec suffix e.g. "audio/webm;codecs=opus"
            $baseClientMime = trim(explode(';', $clientMime)[0]);

            $isWebmAudioContainer = $detectedMime === 'video/webm'
                && $baseClientMime === 'audio/webm'
                && $extension === 'webm';

            $isOctetStreamWebm = $detectedMime === 'application/octet-stream'
                && in_array($baseClientMime, self::ALLOWED_AUDIO_MIMES, true)
                && in_array($extension, self::ALLOWED_AUDIO_EXTENSIONS, true);

            $mimeAllowed = in_array($detectedMime, self::ALLOWED_AUDIO_MIMES, true)
                || $isWebmAudioContainer
                || $isOctetStreamWebm;

            $extAllowed = in_array($extension, self::ALLOWED_AUDIO_EXTENSIONS, true);

            if (! $mimeAllowed || ! $extAllowed) {
                $validator->errors()->add(
                    $field,
                    'Only audio recordings (webm, mp3, wav, ogg, m4a) are allowed for voice notes.'
                );
            }
        });
    }

    public function voiceFile(): ?UploadedFile
    {
        return $this->file('voiceNote') ?? $this->file('voice_note');
    }
}
