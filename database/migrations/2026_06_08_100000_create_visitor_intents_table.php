<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('visitor_intents', function (Blueprint $table) {
            $table->id();
            $table->string('session_id', 36)->unique();
            $table->json('top_interests');
            $table->json('interest_matrix_percentages');
            $table->string('visit_purpose');
            $table->string('buying_stage');
            $table->json('key_topics_inquired');
            $table->text('overall_summary');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visitor_intents');
    }
};
