<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->json('author_name');
            $table->json('author_role');
            $table->string('company', 160)->nullable();
            $table->json('tag')->nullable();
            $table->unsignedTinyInteger('rating')->default(5);
            $table->json('quote');
            $table->string('avatar_path', 500)->nullable();
            $table->string('source', 40)->default('client');
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_published')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['tenant_id', 'is_published', 'is_featured', 'sort_order'], 'reviews_tenant_pub_feat_sort_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};
