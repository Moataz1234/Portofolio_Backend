<?php

namespace App\Http\Requests\Api\V1\Public;

use App\Models\Service;
use App\Models\ServiceForm;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

class StoreServiceFormSubmissionRequest extends FormRequest
{
    public const ALLOWED_AUDIO_MIMES = [
        'audio/webm',
        'audio/ogg',
        'audio/mp4',
        'audio/mpeg',
        'audio/wav',
        'audio/x-wav',
    ];

    public const ALLOWED_AUDIO_EXTENSIONS = [
        'webm',
        'ogg',
        'm4a',
        'mp3',
        'wav',
    ];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('answers'))) {
            $decoded = json_decode($this->input('answers'), true);
            if (is_array($decoded)) {
                $this->merge(['answers' => $decoded]);
            }
        }
    }

    public function rules(): array
    {
        $audioRules = $this->resolveFormAudioRules();
        $maxKb = $audioRules['max_file_mb'] * 1024;
        $maxSec = $audioRules['max_audio_seconds'];

        return [
            'name' => ['nullable', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:180'],
            'phone' => ['nullable', 'string', 'max:40'],
            'language' => ['nullable', 'string', Rule::in(config('tenancy.locales', ['en', 'ar']))],
            'answers' => ['required', 'array', 'min:1'],
            'voice_duration_sec' => ['nullable', 'integer', 'min:1', "max:{$maxSec}"],
            'voice_note' => [
                'nullable',
                'file',
                "max:{$maxKb}",
                function (string $attribute, mixed $value, \Closure $fail) use ($audioRules): void {
                    if (! $value instanceof UploadedFile) {
                        return;
                    }

                    if (! $audioRules['allow_voice_note']) {
                        $fail('Voice notes are disabled for this service form.');

                        return;
                    }

                    $clientMime = strtolower((string) $value->getClientMimeType());
                    $detectedMime = strtolower((string) $value->getMimeType());
                    $ext = strtolower((string) $value->getClientOriginalExtension());

                    // Strictly reject any image, video, SVG, PDF, or executable upload.
                    // Note: WebM audio-only recordings use the Matroska container which finfo may report as video/webm;
                    // only allow that when clientMime is explicitly audio/webm and extension is .webm.
                    $isWebmAudioContainer = $clientMime === 'audio/webm' && $ext === 'webm' && $detectedMime === 'video/webm';

                    $mimeAllowed = in_array($clientMime, self::ALLOWED_AUDIO_MIMES, true)
                        || in_array($detectedMime, self::ALLOWED_AUDIO_MIMES, true);

                    $isDisallowed = str_starts_with($clientMime, 'image/')
                        || str_starts_with($detectedMime, 'image/')
                        || str_starts_with($clientMime, 'video/')
                        || (str_starts_with($detectedMime, 'video/') && ! $isWebmAudioContainer)
                        || str_contains($clientMime, 'svg')
                        || str_contains($detectedMime, 'svg');

                    if ($isDisallowed || ! $mimeAllowed || ! in_array($ext, self::ALLOWED_AUDIO_EXTENSIONS, true)) {
                        $fail('Only audio voice recordings (webm, ogg, m4a, mp3, wav) are allowed.');
                    }
                },
            ],
            'website' => ['nullable', 'max:0'], // honeypot
        ];
    }

    /**
     * @return array{allow_voice_note: bool, max_audio_seconds: int, max_file_mb: int}
     */
    private function resolveFormAudioRules(): array
    {
        $slug = (string) $this->route('slug');
        $service = Service::query()->active()->where('slug', $slug)->with('form')->first();

        return $service?->form?->resolvedAudioRules() ?? ServiceForm::DEFAULT_AUDIO_RULES;
    }
}
