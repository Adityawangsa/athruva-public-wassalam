<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('members', function (Blueprint $table) {
            $table->id();
            
            // Relasi One-to-One dengan tabel users, set CASCADE jika user dihapus
            $table->foreignId('user_id')
                  ->unique()
                  ->constrained('users')
                  ->cascadeOnDelete();
                  
            $table->string('full_name', 100);
            $table->string('sponsor_code', 20)->nullable(); // Kode sponsor pendaftar (jika ada)
            $table->string('referral_code', 20)->unique();  // Kode unik milik member ini
            
            $table->string('address', 255)->nullable();
            $table->string('province', 100)->nullable();
            $table->string('city', 100)->nullable();
            $table->string('postal_code', 10)->nullable();
            $table->text('photo_url')->nullable();
            
            // Default join_date menggunakan tanggal hari ini (DB layer)
            $table->date('join_date')->default(DB::raw('CURRENT_DATE'));
            
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('members');
    }
};
