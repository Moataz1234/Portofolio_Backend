<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('telemetry_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('event_type', 32);
            $table->string('path', 255)->nullable();
            $table->string('subject_slug', 160)->nullable();
            $table->string('referrer', 500)->nullable();
            $table->string('locale', 8)->default('en');
            $table->string('ip_hash', 64)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['tenant_id', 'event_type', 'created_at'], 'telemetry_tenant_type_created_idx');
            $table->index(['tenant_id', 'created_at'], 'telemetry_tenant_created_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('telemetry_events');
    }
};
