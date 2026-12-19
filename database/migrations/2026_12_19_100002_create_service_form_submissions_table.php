<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_form_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('service_id')->constrained('services')->cascadeOnDelete();
            $table->foreignId('service_form_id')->constrained('service_forms')->cascadeOnDelete();
            $table->string('name', 120)->nullable();
            $table->string('email', 180)->nullable()->index();
            $table->string('phone', 40)->nullable();
            $table->string('language', 8)->default('en');
            $table->json('answers_json');
            $table->string('status', 20)->default('new');
            $table->text('reply_note')->nullable();
            $table->string('voice_disk', 32)->nullable();
            $table->string('voice_path', 500)->nullable();
            $table->string('voice_original_name', 255)->nullable();
            $table->string('voice_mime', 100)->nullable();
            $table->unsignedBigInteger('voice_size')->nullable();
            $table->unsignedSmallInteger('voice_duration_sec')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['tenant_id', 'status', 'created_at'], 'sfs_tenant_status_created_idx');
            $table->index(['tenant_id', 'service_id', 'created_at'], 'sfs_tenant_service_created_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_form_submissions');
    }
};
