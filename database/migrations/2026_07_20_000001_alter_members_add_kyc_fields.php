<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('members', function (Blueprint $table) {
            $table->string('nik', 16)->unique()->after('user_id')->nullable();
            $table->string('gender', 10)->nullable()->after('full_name');
            $table->date('date_of_birth')->nullable()->after('gender');
            $table->boolean('is_verified')->default(false)->after('photo_url');
        });
    }

    public function down(): void
    {
        Schema::table('members', function (Blueprint $table) {
            $table->dropColumn(['nik', 'gender', 'date_of_birth', 'is_verified']);
        });
    }
};
