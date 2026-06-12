<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chat_messages', function (Blueprint $table): void {
            $table->foreignId('submission_id')
                ->nullable()
                ->after('session_id')
                ->constrained('form_submissions')
                ->cascadeOnDelete();

            $table->string('mode', 32)
                ->nullable()
                ->after('session_id');

            $table->index(['submission_id', 'mode']);
        });
    }

    public function down(): void
    {
        Schema::table('chat_messages', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('submission_id');
            $table->dropIndex(['submission_id', 'mode']);
            $table->dropColumn('mode');
        });
    }
};
