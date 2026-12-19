<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->unique()->constrained('tenants')->cascadeOnDelete();
            $table->json('brand_name');
            $table->json('brand_short_name');
            $table->string('brand_initials', 5)->default('P');
            $table->json('brand_tagline')->nullable();
            $table->json('footer_description')->nullable();
            $table->json('availability_label')->nullable();
            $table->boolean('is_available')->default(true);
            $table->string('email', 180)->nullable();
            $table->string('phone', 40)->nullable();
            $table->json('location')->nullable();
            $table->json('footer_cta_label')->nullable();
            $table->string('footer_cta_href', 255)->default('/contact');
            $table->json('copyright')->nullable();
            $table->json('section_meta')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_settings');
    }
};
