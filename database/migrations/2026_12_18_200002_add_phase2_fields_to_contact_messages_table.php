<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contact_messages', function (Blueprint $table) {
            $table->string('timeline', 80)->nullable()->after('budget');
            $table->string('language', 8)->default('en')->after('timeline');
            $table->text('reply_note')->nullable()->after('status');
            $table->foreignId('replied_by')->nullable()->after('reply_note')->constrained('users')->nullOnDelete();
            $table->string('attachment_path', 500)->nullable()->after('user_agent');
            $table->string('attachment_original_name', 255)->nullable()->after('attachment_path');
            $table->string('attachment_mime', 100)->nullable()->after('attachment_original_name');
        });
    }

    public function down(): void
    {
        Schema::table('contact_messages', function (Blueprint $table) {
            $table->dropForeign(['replied_by']);
            $table->dropColumn([
                'timeline',
                'language',
                'reply_note',
                'replied_by',
                'attachment_path',
                'attachment_original_name',
                'attachment_mime',
            ]);
        });
    }
};
