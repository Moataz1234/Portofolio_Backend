<?php

namespace App\Actions\Media;

use App\Actions\Audit\RecordAuditLogAction;
use App\Models\SiteSetting;
use App\Support\TenantContext;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class ReplaceSiteMediaAction
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly RecordAuditLogAction $auditLog,
    ) {}

    public function __invoke(SiteSetting $setting, string $collection, UploadedFile $file): Media
    {
        abort_if((int) $setting->tenant_id !== (int) $this->tenantContext->id(), 403, 'Tenant ownership mismatch.');

        return DB::transaction(function () use ($setting, $collection, $file): Media {
            $oldMediaPaths = $setting->getMedia($collection)
                ->map(fn (Media $m) => ['disk' => $m->disk, 'path' => $m->getPathRelativeToRoot()])
                ->all();

            $media = $setting
                ->addMedia($file)
                ->toMediaCollection($collection);

            ($this->auditLog)('site_media.uploaded', $setting, [
                'collection' => $collection,
                'media_id' => $media->id,
            ]);

            DB::afterCommit(function () use ($setting, $oldMediaPaths, $media): void {
                foreach ($oldMediaPaths as $old) {
                    if ($old['path'] !== $media->getPathRelativeToRoot()) {
                        Storage::disk($old['disk'])->delete($old['path']);
                    }
                }
                $this->tenantContext->flushPublicCache($setting->tenant_id);
            });

            return $media;
        });
    }

    public function delete(SiteSetting $setting, string $collection): void
    {
        abort_if((int) $setting->tenant_id !== (int) $this->tenantContext->id(), 403, 'Tenant ownership mismatch.');

        DB::transaction(function () use ($setting, $collection): void {
            $filesToDelete = $setting->getMedia($collection)
                ->map(fn (Media $m) => ['disk' => $m->disk, 'path' => $m->getPathRelativeToRoot()])
                ->all();

            $setting->media()->where('collection_name', $collection)->delete();

            ($this->auditLog)('site_media.deleted', $setting, [
                'collection' => $collection,
            ]);

            DB::afterCommit(function () use ($setting, $filesToDelete): void {
                foreach ($filesToDelete as $file) {
                    Storage::disk($file['disk'])->delete($file['path']);
                }
                $this->tenantContext->flushPublicCache($setting->tenant_id);
            });
        });
    }
}
