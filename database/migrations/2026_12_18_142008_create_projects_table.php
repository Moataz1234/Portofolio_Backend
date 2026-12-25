<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('project_category_id')->constrained('project_categories')->restrictOnDelete();
            $table->string('slug', 140);
            $table->string('template_type', 32)->default('case_study');
            $table->json('category_label');
            $table->json('title');
            $table->json('description');
            $table->json('content')->nullable();
            $table->json('quote')->nullable();
            $table->string('quote_author', 120)->nullable();
            $table->json('quote_author_role')->nullable();
            $table->json('metrics')->nullable();
            $table->json('chapters')->nullable();
            $table->json('blocks')->nullable();
            $table->json('theme_settings')->nullable();
            $table->json('tags');
            $table->string('fallback_image', 500)->nullable();
            $table->json('client_name')->nullable();
            $table->string('project_year', 10)->nullable();
            $table->string('live_url', 500)->nullable();
            $table->string('github_url', 500)->nullable();
            $table->boolean('featured')->default(false);
            $table->boolean('is_published')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['tenant_id', 'slug']);
            $table->index(['tenant_id', 'template_type'], 'projects_tenant_template_idx');
            $table->index(['tenant_id', 'is_published', 'featured', 'sort_order'], 'projects_tenant_pub_feat_sort_idx');
            $table->index(['tenant_id', 'project_category_id', 'is_published'], 'projects_tenant_cat_pub_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
