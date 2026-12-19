<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->string('template_type', 32)->default('case_study')->after('slug');
            $table->json('chapters')->nullable()->after('content');

            $table->index(['tenant_id', 'template_type'], 'projects_tenant_template_idx');
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropIndex('projects_tenant_template_idx');
            $table->dropColumn(['template_type', 'chapters']);
        });
    }
};
