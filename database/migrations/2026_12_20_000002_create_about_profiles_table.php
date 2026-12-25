<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('about_profiles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->unique()->constrained('tenants')->cascadeOnDelete();
            $table->json('badge')->nullable();
            $table->json('heading')->nullable();
            $table->json('bio')->nullable();
            $table->json('primary_cta')->nullable();
            $table->json('secondary_cta')->nullable();
            $table->json('trust_strip')->nullable();
            $table->json('stats')->nullable();
            $table->json('experience_title')->nullable();
            $table->json('experience')->nullable();
            $table->json('skills_title')->nullable();
            $table->json('skills')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('about_profiles');
    }
};
