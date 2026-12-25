<?php

namespace App\Actions\Projects;

use App\Models\Project;
use App\Support\TenantContext;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpsertProjectAction
{
    public function __construct(private readonly TenantContext $tenantContext) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function __invoke(array $data, ?Project $project = null, ?UploadedFile $thumbnail = null): Project
    {
        $tenant = $this->tenantContext->get();

        $saved = DB::transaction(function () use ($data, $project, $thumbnail, $tenant): Project {
            unset($data['thumbnail']);

            $wantsFeatured = array_key_exists('featured', $data)
                ? (bool) $data['featured']
                : (bool) ($project?->featured ?? false);

            if ($wantsFeatured && ! ($project?->featured ?? false) && $tenant) {
                $cap = $tenant->homeSwiperCap();
                $currentFeatured = Project::query()
                    ->where('featured', true)
                    ->when($project, fn ($q) => $q->whereKeyNot($project->id))
                    ->lockForUpdate()
                    ->count();

                if ($currentFeatured >= $cap) {
                    throw ValidationException::withMessages([
                        'featured' => ["Maximum of {$cap} featured projects allowed for Home Swiper."],
                    ]);
                }
            }

            if (isset($data['chapters']) && is_array($data['chapters'])) {
                usort($data['chapters'], fn ($a, $b) => ((int) ($a['order'] ?? 0)) <=> ((int) ($b['order'] ?? 0)));
                $data['chapters'] = array_values($data['chapters']);
            }

            if (isset($data['blocks']) && is_array($data['blocks'])) {
                usort($data['blocks'], fn ($a, $b) => ((int) ($a['order'] ?? 0)) <=> ((int) ($b['order'] ?? 0)));
                $data['blocks'] = array_values($data['blocks']);
            }

            if ($project) {
                $project->update($data);
            } else {
                $project = Project::create($data);
            }

            if ($thumbnail) {
                $project->addMedia($thumbnail)->toMediaCollection('thumbnail');
            }

            return $project->fresh(['category', 'media']);
        });

        $this->tenantContext->flushPublicCache($saved->tenant_id);

        return $saved;
    }
}
