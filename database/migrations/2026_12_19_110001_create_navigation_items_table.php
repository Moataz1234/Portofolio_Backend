<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('navigation_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('location', 16)->default('header');
            $table->json('label');
            $table->string('href', 255);
            $table->boolean('is_external')->default(false);
            $table->boolean('is_enabled')->default(true);
            $table->string('group_key', 64)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['tenant_id', 'location', 'is_enabled', 'sort_order'], 'nav_tenant_loc_enabled_sort_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('navigation_items');
    }
};
