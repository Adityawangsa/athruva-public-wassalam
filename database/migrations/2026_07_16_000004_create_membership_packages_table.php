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
        Schema::create('membership_packages', function (Blueprint $table) {
            $table->id();
            
            // Kode unik (misal: 'silver', 'gold', 'platinum') sebagai identifier URL-friendly
            $table->string('code', 50)->unique();
            $table->string('name', 50);
            
            // Hierarki level dan syarat akumulasi poin (diatur untuk fase berikutnya)
            $table->integer('level_number');
            $table->integer('required_points')->default(0);
            
            $table->decimal('price', 15, 2);
            $table->string('price_period', 20); // Contoh: '/bln', '/thn'
            
            $table->text('description')->nullable();
            
            // Penggunaan JSONB untuk performa yang optimal di PostgreSQL saat query fitur dinamis
            $table->jsonb('features');
            
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('membership_packages');
    }
};
