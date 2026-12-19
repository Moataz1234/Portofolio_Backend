<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stat_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('slot_key', 32);
            $table->unsignedInteger('value')->default(0);
            $table->string('suffix', 16)->nullable();
            $table->boolean('pad_zero')->default(false);
            $table->boolean('accent_value')->default(false);
            $table->json('title');
            $table->json('subtitle')->nullable();
            $table->json('tags')->nullable();
            $table->json('badge')->nullable();
            $table->json('footnote')->nullable();
            $table->string('cta_href', 255)->nullable();
            $table->json('cta_label')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['tenant_id', 'slot_key']);
            $table->index(['tenant_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stat_items');
    }
};
