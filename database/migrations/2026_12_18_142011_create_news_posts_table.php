<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('news_posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('news_category_id')->constrained('news_categories')->restrictOnDelete();
            $table->string('slug', 160);
            $table->string('issue', 16)->default('01');
            $table->json('title');
            $table->json('excerpt');
            $table->json('highlights')->nullable();
            $table->json('body');
            $table->json('tags');
            $table->string('visual_type', 32)->default('timeline');
            $table->string('visual_code', 32)->nullable();
            $table->unsignedTinyInteger('read_time_minutes')->default(3);
            $table->string('external_href', 500)->nullable();
            $table->boolean('is_published')->default(true);
            $table->timestamp('published_at')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['tenant_id', 'slug']);
            $table->index(['tenant_id', 'is_published', 'published_at'], 'news_tenant_pub_date_idx');
            $table->index(['tenant_id', 'news_category_id', 'is_published'], 'news_tenant_cat_pub_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('news_posts');
    }
};
