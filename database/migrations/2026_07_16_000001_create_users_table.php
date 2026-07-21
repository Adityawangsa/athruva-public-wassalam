<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id(); // Menghasilkan kolom id BIGSERIAL PRIMARY KEY
            
            // Kolom unik untuk otentikasi
            $table->string('username', 30)->unique();
            $table->string('email', 100)->unique();
            $table->string('phone', 20)->unique();
            
            $table->string('password', 255);
            
            // Role & Status di-handle menggunakan Laravel Backed Enum di level aplikasi
            $table->string('role', 20)->default('member');
            $table->string('status', 20)->default('active');
            
            $table->timestamp('email_verified_at')->nullable();
            $table->timestamps(); // Menghasilkan created_at dan updated_at
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
