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
        Schema::create('member_memberships', function (Blueprint $table) {
            $table->id();
            
            // Hapus riwayat membership jika member dihapus
            $table->foreignId('member_id')
                  ->constrained('members')
                  ->cascadeOnDelete();
                  
            // Mencegah penghapusan master paket jika sedang digunakan
            $table->foreignId('package_id')
                  ->constrained('membership_packages')
                  ->restrictOnDelete();
                  
            // Status aktif/kadaluarsa/dibatalkan di-handle oleh Enum di level aplikasi
            $table->string('status', 20)->default('aktif');
            $table->date('valid_until');
            $table->boolean('auto_renewal')->default(true);
            
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('member_memberships');
    }
};
