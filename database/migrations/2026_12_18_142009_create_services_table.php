<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('slug', 120);
            $table->string('number', 8)->default('01');
            $table->string('icon', 32)->default('code');
            $table->string('category_slug', 80)->nullable();
            $table->json('category')->nullable();
            $table->json('badge')->nullable();
            $table->json('title');
            $table->json('description');
            $table->json('tags')->nullable();
            $table->json('deliverables');
            $table->json('timeline')->nullable();
            $table->string('href', 255)->default('#contact');
            $table->boolean('featured')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['tenant_id', 'slug']);
            $table->index(['tenant_id', 'is_active', 'sort_order']);
            $table->index(['tenant_id', 'category_slug'], 'services_tenant_category_slug_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('services');
    }
};
