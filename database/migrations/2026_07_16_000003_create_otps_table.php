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
        Schema::create('otps', function (Blueprint $table) {
            $table->id();
            
            // Pencarian terpisah (decoupled) berbasis email
            $table->string('email', 100);
            $table->string('code', 6);
            $table->string('purpose', 20); // Contoh: 'verify_email', 'reset_password'
            
            // Mekanisme keamanan untuk mencegah brute-force
            $table->integer('attempts')->default(0);
            $table->timestamp('expires_at');
            $table->boolean('is_used')->default(false);
            
            // Sesuai schema, tabel otp biasanya hanya membutuhkan waktu pembuatan
            $table->timestamp('created_at')->useCurrent();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('otps');
    }
};
