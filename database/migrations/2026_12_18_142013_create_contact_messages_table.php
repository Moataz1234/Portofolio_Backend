<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contact_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('email', 180)->index();
            $table->string('phone', 40)->nullable();
            $table->string('company', 160)->nullable();
            $table->string('subject', 200)->nullable();
            $table->string('service_slug', 120)->nullable();
            $table->string('budget', 80)->nullable();
            $table->string('timeline', 80)->nullable();
            $table->boolean('include_nda')->default(false);
            $table->string('language', 8)->default('en');
            $table->text('message')->nullable();
            $table->string('message_mode', 16)->default('text');
            $table->string('status', 20)->default('new');
            $table->text('reply_note')->nullable();
            $table->foreignId('replied_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->string('attachment_path', 500)->nullable();
            $table->string('attachment_original_name', 255)->nullable();
            $table->string('attachment_mime', 100)->nullable();
            $table->string('voice_path', 500)->nullable();
            $table->string('voice_original_name', 255)->nullable();
            $table->string('voice_mime', 120)->nullable();
            $table->unsignedBigInteger('voice_size')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamp('replied_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['tenant_id', 'status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contact_messages');
    }
};
