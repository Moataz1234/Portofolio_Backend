<?php

namespace App\Models;

use App\Enums\TenantStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Tenant extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'custom_domain',
        'status',
        'plan',
        'settings',
    ];

    protected function casts(): array
    {
        return [
            'status' => TenantStatus::class,
            'settings' => 'array',
        ];
    }

    public function isSuspended(): bool
    {
        return $this->status === TenantStatus::SUSPENDED;
    }

    public function homeSwiperCap(): int
    {
        $configured = data_get($this->settings, 'home_swiper_cap');

        return is_numeric($configured) && (int) $configured > 0
            ? (int) $configured
            : (int) config('tenancy.home_swiper_cap', 6);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function siteSetting(): HasOne
    {
        return $this->hasOne(SiteSetting::class);
    }

    public function heroSection(): HasOne
    {
        return $this->hasOne(HeroSection::class);
    }

    public function socialLinks(): HasMany
    {
        return $this->hasMany(SocialLink::class);
    }

    public function statItems(): HasMany
    {
        return $this->hasMany(StatItem::class);
    }

    public function projectCategories(): HasMany
    {
        return $this->hasMany(ProjectCategory::class);
    }

    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }

    public function services(): HasMany
    {
        return $this->hasMany(Service::class);
    }

    public function newsCategories(): HasMany
    {
        return $this->hasMany(NewsCategory::class);
    }

    public function newsPosts(): HasMany
    {
        return $this->hasMany(NewsPost::class);
    }

    public function aboutChapters(): HasMany
    {
        return $this->hasMany(AboutChapter::class);
    }

    public function contactMessages(): HasMany
    {
        return $this->hasMany(ContactMessage::class);
    }
}
