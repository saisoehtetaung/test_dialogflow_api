<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('events')) {
            Schema::create('events', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('slug', 191)->unique();
                $table->text('description')->nullable();
                $table->string('venue')->nullable();
                $table->dateTime('starts_at')->nullable();
                $table->dateTime('ends_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('booths')) {
            Schema::create('booths', function (Blueprint $table) {
                $table->id();
                $table->foreignId('event_id')->constrained()->cascadeOnDelete();
                $table->string('name');
                $table->string('code')->nullable();
                $table->text('description')->nullable();
                $table->string('floor_zone')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('event_registrations')) {
            Schema::create('event_registrations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('event_id')->constrained()->cascadeOnDelete();
                $table->string('name');
                $table->string('email');
                $table->string('session_token', 40)->unique();
                $table->timestamp('registered_at');
                $table->timestamps();

                $table->unique(['event_id', 'email']);
            });
        }

        if (! Schema::hasTable('qa_messages')) {
            Schema::create('qa_messages', function (Blueprint $table) {
                $table->id();
                $table->foreignId('event_registration_id')->constrained()->cascadeOnDelete();
                $table->string('role', 16);
                $table->text('content');
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('qa_messages');
        Schema::dropIfExists('event_registrations');
        Schema::dropIfExists('booths');
        Schema::dropIfExists('events');
    }
};
