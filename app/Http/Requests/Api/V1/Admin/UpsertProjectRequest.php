<?php

namespace App\Http\Requests\Api\V1\Admin;

use App\Enums\ProjectTemplateType;
use App\Support\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpsertProjectRequest extends FormRequest
{
    public const ALLOWED_BLOCK_TYPES = [
        'full_image',
        'split_media_text',
        'image_grid',
        'carousel',
        'heading_text',
        'video_embed',
        'prototype_embed',
        'color_palette',
        'metrics_strip',
        'divider',
    ];

    private const ALLOWED_EMBED_HOSTS = [
        'youtube.com',
        'www.youtube.com',
        'youtu.be',
        'player.vimeo.com',
        'vimeo.com',
        'figma.com',
        'www.figma.com',
    ];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $tenantId = app(TenantContext::class)->id();
        $projectId = $this->route('project')?->id ?? $this->route('project');

        return [
            'project_category_id' => [
                'required',
                'integer',
                Rule::exists('project_categories', 'id')->where('tenant_id', $tenantId),
            ],
            'slug' => [
                'required',
                'string',
                'alpha_dash',
                'max:140',
                Rule::unique('projects', 'slug')->where('tenant_id', $tenantId)->ignore($projectId),
            ],
            'template_type' => ['sometimes', Rule::enum(ProjectTemplateType::class)],
            'category_label' => ['required', 'array'],
            'category_label.en' => ['required', 'string', 'max:80'],
            'category_label.ar' => ['required', 'string', 'max:80'],
            'title' => ['required', 'array'],
            'title.en' => ['required', 'string', 'max:160'],
            'title.ar' => ['required', 'string', 'max:160'],
            'description' => ['required', 'array'],
            'description.en' => ['required', 'string', 'max:600'],
            'description.ar' => ['required', 'string', 'max:600'],
            'content' => ['nullable', 'array'],
            'content.en' => ['nullable', 'string'],
            'content.ar' => ['nullable', 'string'],

            // Editorial Swiper quote & metrics
            'quote' => ['nullable', 'array'],
            'quote.en' => ['nullable', 'string', 'max:800'],
            'quote.ar' => ['nullable', 'string', 'max:800'],
            'quote_author' => ['nullable', 'string', 'max:120'],
            'quote_author_role' => ['nullable', 'array'],
            'quote_author_role.en' => ['nullable', 'string', 'max:160'],
            'quote_author_role.ar' => ['nullable', 'string', 'max:160'],
            'metrics' => ['nullable', 'array'],
            'metrics.en' => ['nullable', 'array', 'max:8'],
            'metrics.en.*' => ['string', 'max:80'],
            'metrics.ar' => ['nullable', 'array', 'max:8'],
            'metrics.ar.*' => ['string', 'max:80'],

            // Legacy ordered bilingual chapters (preserved for backwards compatibility)
            'chapters' => ['nullable', 'array', 'max:25'],
            'chapters.*.id' => ['required_with:chapters', 'string', 'max:64'],
            'chapters.*.order' => ['required_with:chapters', 'integer', 'min:0'],
            'chapters.*.title' => ['required_with:chapters', 'array'],
            'chapters.*.title.en' => ['required_with:chapters', 'string', 'max:200'],
            'chapters.*.title.ar' => ['nullable', 'string', 'max:200'],
            'chapters.*.body' => ['required_with:chapters', 'array'],
            'chapters.*.body.en' => ['required_with:chapters', 'string'],
            'chapters.*.body.ar' => ['nullable', 'string'],
            'chapters.*.media' => ['nullable', 'array'],
            'chapters.*.media.*' => ['string', 'max:500'],

            // Behance-style modular blocks
            'blocks' => ['nullable', 'array', 'max:60'],
            'blocks.*.id' => ['required_with:blocks', 'string', 'max:64'],
            'blocks.*.type' => ['required_with:blocks', 'string', Rule::in(self::ALLOWED_BLOCK_TYPES)],
            'blocks.*.order' => ['required_with:blocks', 'integer', 'min:0'],
            'blocks.*.layout' => ['nullable', 'array'],
            'blocks.*.layout.width' => ['nullable', 'string', Rule::in(['full', 'contained'])],
            'blocks.*.layout.align' => ['nullable', 'string', Rule::in(['start', 'center', 'end'])],
            'blocks.*.layout.ratio' => ['nullable', 'string', Rule::in(['16/9', '4/5', '1/1', 'auto'])],
            'blocks.*.layout.gap' => ['nullable', 'string', Rule::in(['sm', 'md', 'lg'])],
            'blocks.*.layout.bgColor' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{3,8}$/'],
            'blocks.*.content' => ['nullable', 'array'],
            'blocks.*.content.en' => ['nullable', 'array'],
            'blocks.*.content.ar' => ['nullable', 'array'],
            'blocks.*.mediaIds' => ['nullable', 'array', 'max:20'],
            'blocks.*.mediaIds.*' => ['integer', 'min:1'],
            'blocks.*.embedUrl' => ['nullable', 'url', 'max:500'],

            // Cover & presentation settings
            'theme_settings' => ['nullable', 'array'],
            'theme_settings.accentColor' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{3,8}$/'],
            'theme_settings.coverOverlay' => ['nullable', 'numeric', 'min:0', 'max:1'],
            'theme_settings.showToc' => ['nullable', 'boolean'],

            'tags' => ['required', 'array'],
            'tags.en' => ['required', 'array', 'min:1'],
            'tags.en.*' => ['string', 'max:40'],
            'tags.ar' => ['required', 'array', 'min:1'],
            'tags.ar.*' => ['string', 'max:40'],
            'fallback_image' => ['nullable', 'string', 'max:500'],
            'client_name' => ['nullable', 'array'],
            'client_name.en' => ['nullable', 'string', 'max:120'],
            'client_name.ar' => ['nullable', 'string', 'max:120'],
            'project_year' => ['nullable', 'string', 'max:10'],
            'live_url' => ['nullable', 'url', 'max:500'],
            'github_url' => ['nullable', 'url', 'max:500'],
            'featured' => ['sometimes', 'boolean'],
            'is_published' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
            'thumbnail' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $blocks = $this->input('blocks');
            if (! is_array($blocks)) {
                return;
            }

            foreach ($blocks as $idx => $block) {
                if (! is_array($block)) {
                    continue;
                }

                // 1. Validate embedUrl allowlist (YouTube, Vimeo, Figma only; https required)
                $embedUrl = $block['embedUrl'] ?? ($block['content']['embedUrl'] ?? null);
                if (is_string($embedUrl) && $embedUrl !== '') {
                    $parts = parse_url($embedUrl);
                    $scheme = strtolower((string) ($parts['scheme'] ?? ''));
                    $host = strtolower((string) ($parts['host'] ?? ''));

                    if ($scheme !== 'https' || ! in_array($host, self::ALLOWED_EMBED_HOSTS, true)) {
                        $validator->errors()->add(
                            "blocks.{$idx}.embedUrl",
                            'Embed URL must use HTTPS and point to YouTube, Vimeo, or Figma.'
                        );
                    }
                }

                // 2. Reject raw HTML / script / SVG payloads anywhere inside block content
                $this->scanForUnsafeHtml($block['content'] ?? null, "blocks.{$idx}.content", $validator);
            }
        });
    }

    private function scanForUnsafeHtml(mixed $value, string $path, Validator $validator): void
    {
        if (is_array($value)) {
            foreach ($value as $k => $v) {
                $this->scanForUnsafeHtml($v, "{$path}.{$k}", $validator);
            }

            return;
        }

        if (! is_string($value)) {
            return;
        }

        if (preg_match('/<\s*(script|iframe|svg|object|embed|style|img|link|meta)\b|javascript\s*:|on[a-z]+\s*=/i', $value)) {
            $validator->errors()->add(
                $path,
                'Raw HTML tags, SVG markup, or inline event handlers are not allowed in project blocks.'
            );
        }
    }
}
