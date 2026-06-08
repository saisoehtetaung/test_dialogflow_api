<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->string('short_name')->nullable()->after('name');
            $table->string('edition')->nullable()->after('short_name');
            $table->string('organizer')->nullable()->after('edition');
            $table->text('venue_address')->nullable()->after('venue');
            $table->string('opening_hours')->nullable()->after('venue_address');
            $table->string('contact_phone')->nullable()->after('opening_hours');
            $table->string('contact_email')->nullable()->after('contact_phone');
            $table->string('registration_url')->nullable()->after('contact_email');
            $table->string('vip_registration_url')->nullable()->after('registration_url');
            $table->string('seminar_url')->nullable()->after('vip_registration_url');
            $table->unsignedInteger('expected_exhibitors')->nullable()->after('seminar_url');
            $table->string('expected_products')->nullable()->after('expected_exhibitors');
            $table->string('participating_regions')->nullable()->after('expected_products');
        });

        Schema::table('booths', function (Blueprint $table) {
            $table->text('featured_products')->nullable()->after('description');
        });
    }

    public function down(): void
    {
        Schema::table('booths', function (Blueprint $table) {
            $table->dropColumn('featured_products');
        });

        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn([
                'short_name',
                'edition',
                'organizer',
                'venue_address',
                'opening_hours',
                'contact_phone',
                'contact_email',
                'registration_url',
                'vip_registration_url',
                'seminar_url',
                'expected_exhibitors',
                'expected_products',
                'participating_regions',
            ]);
        });
    }
};
