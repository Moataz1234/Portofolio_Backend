<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hero_sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->unique()->constrained('tenants')->cascadeOnDelete();
            $table->json('typewriter_prefix');
            $table->json('typewriter_words');
            $table->json('primary_cta_label');
            $table->string('primary_cta_href', 255)->default('#portfolio');
            $table->json('secondary_cta_label');
            $table->string('secondary_cta_href', 255)->default('#contact');
            $table->json('intro_top_prefix');
            $table->json('intro_top_highlight');
            $table->json('intro_main_word');
            $table->json('intro_bottom_accent');
            $table->json('intro_vertical_list');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hero_sections');
    }
};
