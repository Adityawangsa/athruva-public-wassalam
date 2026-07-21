<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('membership_packages', function (Blueprint $table) {
            $table->integer('duration_days')->default(30)->after('price_period');
            $table->integer('referral_bonus_percentage')->default(0)->after('duration_days');
            $table->boolean('is_recommended')->default(false)->after('referral_bonus_percentage');
        });
    }

    public function down(): void
    {
        Schema::table('membership_packages', function (Blueprint $table) {
            $table->dropColumn(['duration_days', 'referral_bonus_percentage', 'is_recommended']);
        });
    }
};
